<?php

namespace App\Events;

use App\Events\Concerns\LimitsBroadcastSize;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use LimitsBroadcastSize;
    use SerializesModels;

    public function __construct(
        private readonly string $channelName,
        public readonly array $payload
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel($this->channelName)
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.updated';
    }

    public function broadcastWith(): array
    {
        return $this->withinBroadcastLimit($this->payload);
    }
}
