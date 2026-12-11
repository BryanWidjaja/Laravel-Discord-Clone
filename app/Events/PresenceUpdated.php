<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PresenceUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public array $payload;

    public function __construct(
        User $user,
        private readonly array $serverIds,
        private readonly array $friendIds
    ) {
        $this->payload = [
            'user_id' => $user->id,
            'username' => $user->username,
            'display_name' => $user->effectiveDisplayName(),
            'presence_status' => $user->presence_status->value,
            'presence_label' => $user->presence_status->label()
        ];
    }

    public function broadcastOn(): array
    {
        $channels = [];

        foreach ($this->serverIds as $serverId) {
            $channels[] = new PresenceChannel('server.' . $serverId);
        }

        foreach ($this->friendIds as $friendId) {
            $channels[] = new PrivateChannel('user.' . $friendId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'presence.updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
