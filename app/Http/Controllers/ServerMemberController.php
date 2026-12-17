<?php

namespace App\Http\Controllers;

use App\Events\ServerChanged;
use App\Models\Server;
use App\Models\ServerMember;
use App\Models\User;
use App\Services\RealtimeBroadcaster;
use App\Services\ServerOwnershipService;
use App\Services\ServerRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ServerMemberController extends Controller
{
    public function __construct(
        private readonly ServerOwnershipService $ownershipService,
        private readonly ServerRoleService $roleService,
        private readonly RealtimeBroadcaster $realtimeBroadcaster
    ) {
    }

    public function index(Request $request, Server $server): JsonResponse
    {
        Gate::authorize('view', $server);

        $search = strtolower(trim((string) $request->query('q', '')));

        $members = $server->members()
            ->with(['user', 'roles'])
            ->get()
            ->map(function (ServerMember $member) {
                return [
                    'id' => $member->id,
                    'user_id' => $member->user_id,
                    'roles' => $member->roles->pluck('name')->all(),
                    'username' => $member->user->username,
                    'handle' => $member->user->handle(),
                    'display_name' => $member->user->effectiveDisplayName(),
                    'avatar_url' => $member->user->avatarUrl(),
                    'presence_status' => $member->user->presence_status->value
                ];
            })
            ->filter(function (array $entry) use ($search) {
                if ($search !== '') {
                    $searchableNames = [
                        $entry['username'],
                        $entry['display_name'],
                        $entry['handle']
                    ];
                    $haystack = strtolower(implode(' ', $searchableNames));

                    return str_contains($haystack, $search);
                }

                return true;
            })
            ->values();

        return response()->json(['members' => $members]);
    }

    public function updateRoles(
        Request $request,
        Server $server,
        ServerMember $member
    ): RedirectResponse|JsonResponse {
        Gate::authorize('manageRoles', $server);
        abort_if((int) $member->server_id !== (int) $server->id, 404);

        $validated = $request->validate([
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer']
        ]);

        $this->roleService->syncMemberRoles(
            $server,
            $member,
            $request->user(),
            $validated['role_ids'] ?? []
        );
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json(['message' => __('servers.messages.member_roles_updated')]);
        }

        return back()
            ->with('status', __('servers.messages.member_roles_updated'))
            ->with('settings_tab', 'members');
    }

    public function destroy(
        Request $request,
        Server $server,
        ServerMember $member
    ): RedirectResponse|JsonResponse {
        Gate::authorize('kickMembers', $server);

        if ((int) $member->server_id !== (int) $server->id) {
            abort(404);
        }

        if ((int) $member->user_id === (int) $server->owner_id) {
            abort(403, __('servers.messages.cannot_kick_owner'));
        }

        if ((int) $member->user_id === (int) $request->user()->id) {
            abort(403, __('servers.messages.use_leave_server'));
        }

        abort_if(
            ! $server->isOwnedBy($request->user())
                && $member->highestRolePosition() >= $server->highestRolePositionFor($request->user()),
            403,
            __('servers.messages.cannot_kick_higher')
        );

        $member->delete();
        $this->realtimeBroadcaster->send(
            new ServerChanged($server->id, removedUserId: (int) $member->user_id)
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => __('servers.messages.member_removed_json')]);
        }

        return back()->with('status', __('servers.messages.member_kicked_flash'));
    }

    public function transferOwnership(
        Request $request,
        Server $server
    ): RedirectResponse|JsonResponse {
        Gate::authorize('transferOwnership', $server);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id']
        ]);

        $targetUser = User::query()->findOrFail((int) $validated['user_id']);
        $this->ownershipService->transfer($server, $request->user(), $targetUser);
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('servers.messages.ownership_transferred', [
                    'name' => $targetUser->handle()
                ])
            ]);
        }

        $newOwnerName = $targetUser->effectiveDisplayName();

        return back()->with(
            'status',
            __('servers.messages.ownership_transferred', ['name' => $newOwnerName])
        );
    }
}
