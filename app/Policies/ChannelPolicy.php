<?php

namespace App\Policies;

use App\Enums\ServerPermission;
use App\Models\Channel;
use App\Models\ServerMember;
use App\Models\User;

class ChannelPolicy
{
    public function view(User $user, Channel $channel): bool
    {
        return ServerMember::query()
            ->where('server_id', $channel->server_id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function manage(User $user, Channel $channel): bool
    {
        return $channel->server->hasPermission($user, ServerPermission::ManageChannels);
    }
}
