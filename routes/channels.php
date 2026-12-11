<?php

use App\Models\Channel;
use App\Models\ChatRoomParticipant;
use App\Models\ServerMember;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('user.{userId}', function (User $user, int $userId) {
    return $user->id === $userId;
});

Broadcast::channel('channel.{channelId}', function (User $user, int $channelId) {
    $channel = Channel::query()->select(['id', 'server_id'])->find($channelId);

    if ($channel === null) {
        return false;
    }

    return ServerMember::query()
        ->where('server_id', $channel->server_id)
        ->where('user_id', $user->id)
        ->exists();
});

Broadcast::channel('chat-room.{roomId}', function (User $user, int $roomId) {
    return ChatRoomParticipant::query()
        ->where('chat_room_id', $roomId)
        ->where('user_id', $user->id)
        ->exists();
});

Broadcast::channel('server.{serverId}', function (User $user, int $serverId) {
    $isMember = ServerMember::query()
        ->where('server_id', $serverId)
        ->where('user_id', $user->id)
        ->exists();

    if (! $isMember) {
        return false;
    }

    return [
        'id' => $user->id,
        'username' => $user->username,
        'display_name' => $user->effectiveDisplayName(),
        'presence_status' => $user->presence_status->value
    ];
});
