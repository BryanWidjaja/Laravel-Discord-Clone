<?php

namespace App\Services;

use App\Models\Message;
use App\Models\ReadMarker;
use App\Models\User;
use Illuminate\Support\Collection;

class UnreadService
{
    public function keysFor(User $user): array
    {
        $readMarkers = ReadMarker::query()->where('user_id', $user->id)->get();
        $channelMarkers = $readMarkers->whereNotNull('channel_id');
        $roomMarkers = $readMarkers->whereNotNull('chat_room_id');
        $channelReads = $channelMarkers->pluck('last_read_message_id', 'channel_id');
        $roomReads = $roomMarkers->pluck('last_read_message_id', 'chat_room_id');
        $unreadKeys = [];

        foreach ($this->latestChannelMessages($user) as $latest) {
            if ($latest->latest_id > ($channelReads[$latest->channel_id] ?? 0)) {
                $unreadKeys[] = 'server:' . $latest->server_id . ':channel:' . $latest->channel_id;
            }
        }

        foreach ($this->latestRoomMessages($user) as $latest) {
            if ($latest->latest_id > ($roomReads[$latest->chat_room_id] ?? 0)) {
                $unreadKeys[] = 'room:' . $latest->chat_room_id;
            }
        }

        return $unreadKeys;
    }

    public function markRead(User $user, string $targetColumn, int $targetId): void
    {
        $latestMessageId = Message::query()->where($targetColumn, $targetId)->max('id');

        if ($latestMessageId === null) {
            return;
        }

        ReadMarker::query()->updateOrCreate(
            ['user_id' => $user->id, $targetColumn => $targetId],
            ['last_read_message_id' => $latestMessageId]
        );
    }

    private function latestChannelMessages(User $user): Collection
    {
        return Message::query()
            ->join('channels', 'channels.id', '=', 'messages.channel_id')
            ->join('server_members', 'server_members.server_id', '=', 'channels.server_id')
            ->where('server_members.user_id', $user->id)
            ->groupBy('messages.channel_id', 'channels.server_id')
            ->selectRaw('messages.channel_id, channels.server_id, MAX(messages.id) AS latest_id')
            ->toBase()
            ->get();
    }

    private function latestRoomMessages(User $user): Collection
    {
        return Message::query()
            ->join(
                'chat_room_participants',
                'chat_room_participants.chat_room_id',
                '=',
                'messages.chat_room_id'
            )
            ->where('chat_room_participants.user_id', $user->id)
            ->groupBy('messages.chat_room_id')
            ->selectRaw('messages.chat_room_id, MAX(messages.id) AS latest_id')
            ->toBase()
            ->get();
    }
}
