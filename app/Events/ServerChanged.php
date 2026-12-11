<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServerChanged implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly int $serverId,
        public readonly bool $isDeleted = false,
        public readonly ?int $removedUserId = null
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('server.' . $this->serverId)
        ];
    }

    public function broadcastAs(): string
    {
        return 'server.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'server_id' => $this->serverId,
            'is_deleted' => $this->isDeleted,
            'removed_user_id' => $this->removedUserId
        ];
    }
}
