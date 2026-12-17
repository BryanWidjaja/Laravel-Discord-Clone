<?php

namespace App\Http\Controllers;

use App\Enums\ServerCategory;
use App\Enums\ServerPermission;
use App\Events\ServerChanged;
use App\Models\Channel;
use App\Models\Message;
use App\Models\Server;
use App\Models\User;
use App\Services\RealtimeBroadcaster;
use App\Services\ServerService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServerController extends Controller
{
    private const SEARCH_RESULT_LIMIT = 25;

    public function __construct(
        private readonly ServerService $serverService,
        private readonly RealtimeBroadcaster $realtimeBroadcaster
    ) {
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['required', 'string', 'min:3', 'max:1000'],
            'category' => ['required', 'string', Rule::in(ServerCategory::values())],
            'cropped_icon' => ['nullable', 'string'],
            'cropped_banner' => ['nullable', 'string']
        ]);

        $server = $this->serverService->createServer($request->user(), $validated);

        if ($request->expectsJson()) {
            return response()->json([
                'server_id' => $server->id,
                'url' => route('servers.show', $server)
            ], 201);
        }

        return redirect()
            ->route('servers.show', $server)
            ->with('status', __('servers.messages.server_created', ['name' => $server->name]));
    }

    public function show(Request $request, Server $server): View|RedirectResponse
    {
        Gate::authorize('view', $server);

        $firstChannel = $server->channels()->orderBy('id')->firstOrFail();

        return $this->renderChannelView($request, $server, $firstChannel);
    }

    public function showChannel(
        Request $request,
        Server $server,
        Channel $channel
    ): View|JsonResponse {
        Gate::authorize('view', $server);

        if ((int) $channel->server_id !== (int) $server->id) {
            abort(404);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'channel' => [
                    'id' => $channel->id,
                    'name' => $channel->name,
                    'server_id' => $server->id,
                    'url' => route('servers.channels.show', [$server, $channel])
                ]
            ]);
        }

        return $this->renderChannelView($request, $server, $channel);
    }

    public function update(Request $request, Server $server): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageServer', $server);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['required', 'string', 'min:3', 'max:1000'],
            'category' => ['required', 'string', Rule::in(ServerCategory::values())],
            'cropped_icon' => ['nullable', 'string'],
            'cropped_banner' => ['nullable', 'string'],
            'remove_icon' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean']
        ]);

        $updatedServer = $this->serverService->updateServer($server, $validated);
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('servers.messages.server_profile_updated'),
                'server' => [
                    'id' => $updatedServer->id,
                    'name' => $updatedServer->name,
                    'description' => $updatedServer->description,
                    'category' => $updatedServer->category->value
                ]
            ]);
        }

        return back()->with('status', __('servers.messages.server_settings_saved'));
    }

    public function destroy(Request $request, Server $server): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $server);

        $request->validate([
            'confirm_name' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($server) {
                    if ($value !== $server->name) {
                        $fail(__('servers.messages.confirm_name_mismatch'));
                    }
                }
            ]
        ]);

        $otherMemberCount = $server->members()
            ->where('user_id', '!=', $server->owner_id)
            ->count();

        if ($otherMemberCount > 0 && ! $request->boolean('confirm_force_delete')) {
            return back()->withErrors([
                'delete_server' => __('servers.messages.confirm_delete_required')
            ]);
        }

        $serverName = $server->name;
        $this->serverService->deleteServer($server);
        $this->realtimeBroadcaster->send(new ServerChanged($server->id, isDeleted: true));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('servers.messages.server_deleted')
            ]);
        }

        return redirect()
            ->route('home')
            ->with('status', __('servers.messages.server_deleted_flash', ['name' => $serverName]));
    }

    public function leave(Request $request, Server $server): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $server);

        $outcome = $this->serverService->leaveServer($server, $request->user());
        $this->realtimeBroadcaster->send(new ServerChanged(
            $server->id,
            isDeleted: $outcome === 'deleted',
            removedUserId: $request->user()->id
        ));

        if ($request->expectsJson()) {
            return response()->json([
                'outcome' => $outcome,
                'redirect_url' => route('home')
            ]);
        }

        $notice = __('servers.messages.server_left');

        if ($outcome === 'deleted') {
            $notice = __('servers.messages.server_left_and_deleted');
        }

        return redirect()
            ->route('home')
            ->with('status', $notice);
    }

    public function search(Request $request, Server $server): JsonResponse
    {
        Gate::authorize('view', $server);

        $queryText = trim((string) $request->query('q', ''));

        if ($queryText === '') {
            return response()->json(['results' => []]);
        }

        $channelIds = $server->channels()->pluck('id');

        $messages = Message::query()
            ->with(['user:id,username,discriminator,display_name,avatar_path', 'channel:id,name'])
            ->whereIn('channel_id', $channelIds)
            ->where('content', 'like', '%' . addcslashes($queryText, '\\%_') . '%')
            ->latest('id')
            ->limit(self::SEARCH_RESULT_LIMIT)
            ->get();

        $results = $messages->map(function (Message $message) use ($server) {
            $authorName = $message->user?->effectiveDisplayName() ?? User::DELETED_DISPLAY_NAME;
            $channelUrl = route('servers.channels.show', [$server, $message->channel_id]);

            return [
                'id' => $message->id,
                'channel_id' => $message->channel_id,
                'channel_name' => $message->channel->name,
                'content' => $message->content,
                'created_at_iso' => $message->created_at?->toIso8601String(),
                'author' => [
                    'id' => $message->user?->id,
                    'display_name' => $authorName,
                    'avatar_url' => $message->user?->avatarUrl() ?? User::defaultAvatarUrl()
                ],
                'jump_url' => $channelUrl . '?around=' . $message->id
            ];
        })->values();

        return response()->json(['results' => $results]);
    }

    private function renderChannelView(
        Request $request,
        Server $server,
        Channel $activeChannel
    ): View {
        $user = $request->user();
        $servers = $user->servers()->orderBy('server_members.id')->get();
        $channels = $server->channels()->orderBy('id')->get();
        $membersList = $server->members()
            ->with(['user', 'roles'])
            ->orderBy('id')
            ->get();

        $participants = $this->serverService->groupedParticipants($server, $membersList);
        $latestInvite = $server->invites()->latest('id')->first();
        $permissionBits = $server->permissionBitsFor($user);
        $permissions = [];

        foreach (ServerPermission::cases() as $permission) {
            $permissions[$permission->name] = $permission->isGrantedBy($permissionBits);
        }

        $isOwner = $server->isOwnedBy($user);

        return view('servers.show', [
            'servers' => $servers,
            'activeServer' => $server,
            'activeChannel' => $activeChannel,
            'channels' => $channels,
            'participants' => $participants,
            'membersList' => $membersList,
            'latestInvite' => $latestInvite,
            'can' => $permissions,
            'serverRoles' => $server->roles()->withCount('members')->get(),
            'actorPosition' => $server->highestRolePositionFor($user),
            'isOwner' => $isOwner,
            'categories' => ServerCategory::values()
        ]);
    }
}
