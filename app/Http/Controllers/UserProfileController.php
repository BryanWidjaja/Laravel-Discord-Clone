<?php

namespace App\Http\Controllers;

use App\Models\Server;
use App\Models\ServerMember;
use App\Models\User;
use App\Services\FriendService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class UserProfileController extends Controller
{
    public function __construct(private readonly FriendService $friendService)
    {
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $viewer = $request->user();
        $serverRole = $this->serverRoleNames($request, $viewer, $user);
        $mutualServers = $this->mutualServers($viewer, $user);
        $mutualFriends = $this->mutualFriends($viewer, $user);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'discriminator' => $user->discriminator,
                'handle' => $user->handle(),
                'display_name' => $user->effectiveDisplayName(),
                'bio' => $user->bio ?? '',
                'avatar_url' => $user->avatarUrl(),
                'banner_url' => $user->bannerUrl(),
                'presence_status' => $user->presence_status->value,
                'member_since' => $user->created_at?->translatedFormat('M d, Y') ?? ''
            ],
            'server_role' => $serverRole,
            'mutual_servers' => $mutualServers,
            'mutual_friends' => $mutualFriends
        ]);
    }

    private function serverRoleNames(Request $request, User $viewer, User $user): ?string
    {
        $serverId = $request->integer('server_id');

        if ($serverId <= 0) {
            return null;
        }

        $server = Server::query()->find($serverId);

        if ($server === null) {
            return null;
        }

        $viewerIsMember = ServerMember::query()
            ->where('server_id', $server->id)
            ->where('user_id', $viewer->id)
            ->exists();

        if (! $viewerIsMember) {
            return null;
        }

        $rankedRoles = $server->membershipFor($user)?->roles->sortByDesc('position');

        return $rankedRoles?->implode('name', ', ');
    }

    private function mutualServers(User $viewer, User $user): Collection
    {
        $viewerServerIds = ServerMember::query()
            ->where('user_id', $viewer->id)
            ->pluck('server_id')
            ->all();

        $targetServerIds = ServerMember::query()
            ->where('user_id', $user->id)
            ->pluck('server_id')
            ->all();

        $sharedServerIds = array_values(array_intersect($viewerServerIds, $targetServerIds));

        return Server::query()
            ->whereIn('id', $sharedServerIds)
            ->orderBy('id')
            ->get()
            ->map(function (Server $server) {
                return [
                    'id' => $server->id,
                    'name' => $server->name,
                    'icon_url' => $server->iconUrl(),
                    'initials' => $server->initials(),
                    'url' => route('servers.show', $server),
                ];
            })
            ->values();
    }

    private function mutualFriends(User $viewer, User $user): Collection
    {
        $viewerFriendIds = $this->friendService->acceptedFriendIdsFor($viewer->id);
        $targetFriendIds = $this->friendService->acceptedFriendIdsFor($user->id);
        $sharedFriendIds = array_values(array_intersect($viewerFriendIds, $targetFriendIds));

        return User::query()
            ->whereIn('id', $sharedFriendIds)
            ->orderBy('username')
            ->get()
            ->map(function (User $friend) {
                return [
                    'id' => $friend->id,
                    'username' => $friend->username,
                    'discriminator' => $friend->discriminator,
                    'handle' => $friend->handle(),
                    'display_name' => $friend->effectiveDisplayName(),
                    'avatar_url' => $friend->avatarUrl(),
                    'presence_status' => $friend->presence_status->value,
                ];
            })
            ->values();
    }
}
