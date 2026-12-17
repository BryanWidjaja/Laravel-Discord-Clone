<?php

namespace App\Events;

use App\Events\Concerns\LimitsBroadcastSize;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use LimitsBroadcastSize;
    use SerializesModels;

    public function __construct(
        private readonly array $channels,
        public readonly array $messagePayload,
        public readonly ?string $nonce = null
    ) {
    }

    public function broadcastOn(): array
    {
        return $this->channels;
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => $this->withinBroadcastLimit($this->messagePayload),
            'nonce' => $this->nonce
        ];
    }
}
