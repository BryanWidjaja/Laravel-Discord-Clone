<?php

namespace App\Policies;

use App\Enums\ChatRoomType;
use App\Models\ChatRoom;
use App\Models\ChatRoomParticipant;
use App\Models\User;
use App\Services\FriendService;
use Illuminate\Auth\Access\Response;

class ChatRoomPolicy
{
    public function __construct(private readonly FriendService $friendService)
    {
    }

    public function view(User $user, ChatRoom $chatRoom): bool
    {
        return ChatRoomParticipant::query()
            ->where('chat_room_id', $chatRoom->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function sendMessage(User $user, ChatRoom $chatRoom): Response
    {
        if (! $this->view($user, $chatRoom)) {
            return Response::deny(__('workspace.dm.not_participant'));
        }

        if ($chatRoom->type === ChatRoomType::Group) {
            return Response::allow();
        }

        $otherParticipantId = ChatRoomParticipant::query()
            ->where('chat_room_id', $chatRoom->id)
            ->where('user_id', '!=', $user->id)
            ->value('user_id');

        $isFriend = $otherParticipantId !== null
            && $this->friendService->areFriends($user->id, (int) $otherParticipantId);

        if (! $isFriend) {
            return Response::deny(__('workspace.dm.friends_only_dm'));
        }

        return Response::allow();
    }

    public function manage(User $user, ChatRoom $chatRoom): bool
    {
        return $chatRoom->type === ChatRoomType::Group && $this->view($user, $chatRoom);
    }
}
