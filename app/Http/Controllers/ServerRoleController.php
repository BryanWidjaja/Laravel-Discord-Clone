<?php

namespace App\Http\Controllers;

use App\Enums\ServerPermission;
use App\Events\ServerChanged;
use App\Models\Server;
use App\Models\ServerRole;
use App\Services\RealtimeBroadcaster;
use App\Services\ServerRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ServerRoleController extends Controller
{
    public function __construct(
        private readonly ServerRoleService $roleService,
        private readonly RealtimeBroadcaster $realtimeBroadcaster
    ) {
    }

    public function store(Request $request, Server $server): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageRoles', $server);
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);

        $this->roleService->create($server, $validated['name']);

        return $this->respond($request, $server, __('servers.messages.role_created'));
    }

    public function update(
        Request $request,
        Server $server,
        ServerRole $role
    ): RedirectResponse|JsonResponse {
        $this->authorizeRole($server, $role);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_hoisted' => ['nullable', 'boolean'],
            'is_mentionable' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['distinct', Rule::enum(ServerPermission::class)]
        ]);

        $this->roleService->update($server, $role, $request->user(), [
            'name' => trim($validated['name']),
            'color' => strtolower($validated['color']),
            'is_hoisted' => $request->boolean('is_hoisted'),
            'is_mentionable' => $request->boolean('is_mentionable'),
            'permissions' => (int) array_sum($validated['permissions'] ?? [])
        ]);

        return $this->respond($request, $server, __('servers.messages.role_saved'));
    }

    public function destroy(
        Request $request,
        Server $server,
        ServerRole $role
    ): RedirectResponse|JsonResponse {
        $this->authorizeRole($server, $role);

        $this->roleService->delete($server, $role, $request->user());

        return $this->respond($request, $server, __('servers.messages.role_deleted'));
    }

    public function move(
        Request $request,
        Server $server,
        ServerRole $role
    ): RedirectResponse|JsonResponse {
        $this->authorizeRole($server, $role);
        $validated = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        $step = $validated['direction'] === 'up' ? 1 : -1;
        $this->roleService->move($server, $role, $request->user(), $step);

        return $this->respond($request, $server, __('servers.messages.role_order_saved'));
    }

    private function authorizeRole(Server $server, ServerRole $role): void
    {
        Gate::authorize('manageRoles', $server);

        abort_if((int) $role->server_id !== (int) $server->id, 404);
    }

    private function respond(
        Request $request,
        Server $server,
        string $message
    ): RedirectResponse|JsonResponse {
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message)->with('settings_tab', 'roles');
    }
}
