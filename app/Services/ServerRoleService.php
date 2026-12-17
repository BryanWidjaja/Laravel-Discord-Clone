<?php

namespace App\Services;

use App\Enums\ServerPermission;
use App\Models\Server;
use App\Models\ServerMember;
use App\Models\ServerRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServerRoleService
{
    public function create(Server $server, string $name): ServerRole
    {
        return DB::transaction(function () use ($server, $name) {
            ServerRole::query()->where('server_id', $server->id)->increment('position');

            return ServerRole::create([
                'server_id' => $server->id,
                'name' => trim($name),
                'color' => ServerRole::DEFAULT_COLOR,
                'position' => 1,
                'permissions' => 0
            ]);
        });
    }

    public function update(Server $server, ServerRole $role, User $actor, array $attributes): void
    {
        $this->assertCanManage($server, $actor, $role);
        $this->assertCanGrant($server, $actor, $attributes['permissions'] & ~$role->permissions);

        $role->update($attributes);
    }

    public function delete(Server $server, ServerRole $role, User $actor): void
    {
        $this->assertCanManage($server, $actor, $role);

        DB::transaction(function () use ($server, $role) {
            $role->delete();
            ServerRole::query()
                ->where('server_id', $server->id)
                ->where('position', '>', $role->position)
                ->decrement('position');
        });
    }

    public function move(Server $server, ServerRole $role, User $actor, int $step): void
    {
        $this->assertCanManage($server, $actor, $role);

        $neighbor = ServerRole::query()
            ->where('server_id', $server->id)
            ->where('position', $role->position + $step)
            ->first();

        if ($neighbor === null) {
            return;
        }

        $this->assertCanManage($server, $actor, $neighbor);

        DB::transaction(function () use ($role, $neighbor) {
            $originalPosition = $role->position;
            $role->update(['position' => $neighbor->position]);
            $neighbor->update(['position' => $originalPosition]);
        });
    }

    public function syncMemberRoles(
        Server $server,
        ServerMember $member,
        User $actor,
        array $roleIds
    ): void {
        $requestedRoles = ServerRole::query()
            ->where('server_id', $server->id)
            ->whereIn('id', $roleIds)
            ->get();

        if ($requestedRoles->count() !== count(array_unique($roleIds))) {
            throw ValidationException::withMessages([
                'role_ids' => __('servers.messages.roles_must_belong')
            ]);
        }

        $currentRoles = $member->roles()->get();
        $addedRoles = $requestedRoles->diff($currentRoles);
        $removedRoles = $currentRoles->diff($requestedRoles);

        foreach ($addedRoles->concat($removedRoles) as $role) {
            $this->assertCanManage($server, $actor, $role);
        }

        $member->roles()->sync($requestedRoles->modelKeys());
    }

    private function assertCanManage(Server $server, User $actor, ServerRole $role): void
    {
        abort_if(
            $role->position >= $server->highestRolePositionFor($actor),
            403,
            __('servers.messages.manage_lower_roles_only')
        );
    }

    private function assertCanGrant(Server $server, User $actor, int $addedBits): void
    {
        $actorBits = $server->permissionBitsFor($actor);

        if (ServerPermission::Administrator->isGrantedBy($actorBits)) {
            return;
        }

        abort_if(
            ($addedBits & ~$actorBits) !== 0,
            403,
            __('servers.messages.grant_own_permissions_only')
        );
    }
}
