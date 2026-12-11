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
            return response()->json(['message' => 'Member roles updated.']);
        }

        return back()->with('status', 'Member roles updated.')->with('settings_tab', 'members');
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
            abort(403, 'Cannot kick the server owner.');
        }

        if ((int) $member->user_id === (int) $request->user()->id) {
            abort(403, 'Use Leave Server to exit this server.');
        }

        abort_if(
            ! $server->isOwnedBy($request->user())
                && $member->highestRolePosition() >= $server->highestRolePositionFor($request->user()),
            403,
            'You can only kick members ranked below you.'
        );

        $member->delete();
        $this->realtimeBroadcaster->send(
            new ServerChanged($server->id, removedUserId: (int) $member->user_id)
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Member removed from server.']);
        }

        return back()->with('status', 'Member kicked from server.');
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
                'message' => 'Ownership transferred to ' . $targetUser->handle() . '.'
            ]);
        }

        $newOwnerName = $targetUser->effectiveDisplayName();

        return back()->with('status', 'Ownership transferred to ' . $newOwnerName . '.');
    }
}
