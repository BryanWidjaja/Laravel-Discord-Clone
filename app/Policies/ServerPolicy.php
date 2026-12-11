<?php

namespace App\Policies;

use App\Enums\ServerPermission;
use App\Models\Server;
use App\Models\ServerMember;
use App\Models\User;

class ServerPolicy
{
    public function view(User $user, Server $server): bool
    {
        if ($server->isOwnedBy($user)) {
            return true;
        }

        return ServerMember::query()
            ->where('server_id', $server->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function manageServer(User $user, Server $server): bool
    {
        return $server->hasPermission($user, ServerPermission::ManageServer);
    }

    public function manageChannels(User $user, Server $server): bool
    {
        return $server->hasPermission($user, ServerPermission::ManageChannels);
    }

    public function manageRoles(User $user, Server $server): bool
    {
        return $server->hasPermission($user, ServerPermission::ManageRoles);
    }

    public function kickMembers(User $user, Server $server): bool
    {
        return $server->hasPermission($user, ServerPermission::KickMembers);
    }

    public function createInvite(User $user, Server $server): bool
    {
        return $server->hasPermission($user, ServerPermission::CreateInvite);
    }

    public function delete(User $user, Server $server): bool
    {
        return $server->isOwnedBy($user);
    }

    public function transferOwnership(User $user, Server $server): bool
    {
        return $server->isOwnedBy($user);
    }
}
