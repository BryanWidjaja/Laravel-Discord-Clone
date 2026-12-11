<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatRoomsChanged implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        private readonly array $userIds,
        public readonly int $chatRoomId
    ) {
    }

    public function broadcastOn(): array
    {
        $channels = [];

        foreach ($this->userIds as $userId) {
            $channels[] = new PrivateChannel('user.' . $userId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'chat-rooms.changed';
    }

    public function broadcastWith(): array
    {
        return ['chat_room_id' => $this->chatRoomId];
    }
}
