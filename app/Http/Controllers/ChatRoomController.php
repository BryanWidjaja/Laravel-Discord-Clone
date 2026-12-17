<?php

namespace App\Http\Controllers;

use App\Enums\ChatRoomType;
use App\Events\ChatRoomsChanged;
use App\Models\ChatRoom;
use App\Models\ChatRoomParticipant;
use App\Models\User;
use App\Services\FileCleanupService;
use App\Services\FriendService;
use App\Services\RealtimeBroadcaster;
use App\Services\ServerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChatRoomController extends Controller
{
    public function __construct(
        private readonly FriendService $friendService,
        private readonly ServerService $serverService,
        private readonly RealtimeBroadcaster $realtimeBroadcaster,
        private readonly FileCleanupService $fileCleanupService
    ) {
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'friend_ids' => ['required', 'array', 'min:1'],
            'friend_ids.*' => ['integer', 'exists:users,id'],
            'name' => ['nullable', 'string', 'max:100'],
            'cropped_image' => ['nullable', 'string']
        ]);

        $currentUser = $request->user();
        $validFriendIds = $this->selectedAcceptedFriendIds($currentUser, $validated['friend_ids']);

        if (count($validFriendIds) === 0) {
            return back()->withErrors([
                'friend_ids' => __('workspace.dm.select_friend_error'),
            ]);
        }

        if (count($validFriendIds) === 1) {
            $chatRoom = $this->findOrCreateDirectRoom($currentUser, $validFriendIds[0]);
        } else {
            $chatRoom = $this->createGroupRoom($currentUser, $validFriendIds, $validated);
        }

        $this->notifyParticipants($chatRoom, $currentUser->id);

        if ($request->expectsJson()) {
            return response()->json([
                'chat_room_id' => $chatRoom->id,
                'url' => route('chat-rooms.show', $chatRoom)
            ], 201);
        }

        return redirect()->route('chat-rooms.show', $chatRoom);
    }

    private function selectedAcceptedFriendIds(User $currentUser, array $requestedIds): array
    {
        $acceptedFriendIds = $this->friendService->acceptedFriendsFor($currentUser)
            ->pluck('id')
            ->map(function ($identifier) {
                return (int) $identifier;
            })
            ->all();

        $selectedIds = array_map('intval', $requestedIds);
        $selectedFriendIds = array_values(array_unique($selectedIds));

        return array_values(array_intersect($selectedFriendIds, $acceptedFriendIds));
    }

    private function findOrCreateDirectRoom(User $currentUser, int $targetFriendId): ChatRoom
    {
        $dmKey = ChatRoom::buildDmKey($currentUser->id, $targetFriendId);

        return DB::transaction(function () use ($currentUser, $targetFriendId, $dmKey) {
            $existingRoom = ChatRoom::query()->where('dm_key', $dmKey)->first();

            if ($existingRoom !== null) {
                return $existingRoom;
            }

            $createdRoom = ChatRoom::create([
                'type' => ChatRoomType::Dm,
                'dm_key' => $dmKey,
                'creator_id' => $currentUser->id,
            ]);

            ChatRoomParticipant::create([
                'chat_room_id' => $createdRoom->id,
                'user_id' => $currentUser->id,
            ]);

            ChatRoomParticipant::create([
                'chat_room_id' => $createdRoom->id,
                'user_id' => $targetFriendId,
            ]);

            return $createdRoom;
        });
    }

    private function createGroupRoom(
        User $currentUser,
        array $friendIds,
        array $validated
    ): ChatRoom {
        $groupName = trim((string) ($validated['name'] ?? ''));

        if ($groupName === '') {
            $groupName = __('workspace.dm.default_group_name', [
                'name' => $currentUser->effectiveDisplayName(),
            ]);
        }

        $imagePath = $this->serverService->storeBase64Image(
            $validated['cropped_image'] ?? null,
            'group-icons'
        );

        return DB::transaction(function () use ($currentUser, $friendIds, $groupName, $imagePath) {
            $createdRoom = ChatRoom::create([
                'type' => ChatRoomType::Group,
                'name' => $groupName,
                'image_path' => $imagePath,
                'creator_id' => $currentUser->id,
            ]);

            $allParticipantIds = array_merge([$currentUser->id], $friendIds);
            $participantIds = array_values(array_unique($allParticipantIds));

            foreach ($participantIds as $participantId) {
                ChatRoomParticipant::create([
                    'chat_room_id' => $createdRoom->id,
                    'user_id' => $participantId,
                ]);
            }

            return $createdRoom;
        });
    }

    public function show(Request $request, ChatRoom $chatRoom): View
    {
        Gate::authorize('view', $chatRoom);

        $user = $request->user();
        $servers = $user->servers()->orderBy('server_members.id')->get();
        $chatRooms = $user->chatRooms()
            ->with('participants')
            ->orderByDesc('chat_rooms.updated_at')
            ->get();

        $chatRoom->load('participants');
        $acceptedFriends = $this->friendService->acceptedFriendsFor($user);

        return view('home.chat-room', [
            'servers' => $servers,
            'chatRooms' => $chatRooms,
            'activeRoom' => $chatRoom,
            'acceptedFriends' => $acceptedFriends
        ]);
    }

    public function update(Request $request, ChatRoom $chatRoom): RedirectResponse
    {
        Gate::authorize('manage', $chatRoom);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'friend_ids' => ['nullable', 'array'],
            'friend_ids.*' => ['integer']
        ]);

        $currentUser = $request->user();
        $acceptedFriendIds = $this->friendService->acceptedFriendIdsFor($currentUser->id);
        $selectedFriendIds = array_map('intval', $validated['friend_ids'] ?? []);
        $newMemberIds = array_values(array_intersect($selectedFriendIds, $acceptedFriendIds));

        $chatRoom->update(['name' => trim($validated['name'])]);
        $chatRoom->participants()->syncWithoutDetaching($newMemberIds);
        $this->notifyParticipants($chatRoom, $currentUser->id);

        return back()->with('status', __('workspace.dm.group_updated'));
    }

    public function leave(Request $request, ChatRoom $chatRoom): RedirectResponse
    {
        Gate::authorize('manage', $chatRoom);

        $chatRoom->participants()->detach($request->user()->id);

        if ($chatRoom->participants()->doesntExist()) {
            $this->fileCleanupService->deleteMessageAttachments($chatRoom->messages()->getQuery());
            $this->fileCleanupService->deleteStoredImages([$chatRoom->image_path]);
            $chatRoom->delete();
        } else {
            $this->notifyParticipants($chatRoom, $request->user()->id);
        }

        return redirect()
            ->route('home')
            ->with('status', __('workspace.dm.group_left'));
    }

    private function notifyParticipants(ChatRoom $chatRoom, int $actingUserId): void
    {
        $recipientIds = $chatRoom->participants()
            ->where('users.id', '!=', $actingUserId)
            ->pluck('users.id')
            ->all();

        $this->realtimeBroadcaster->send(new ChatRoomsChanged($recipientIds, $chatRoom->id));
    }
}
