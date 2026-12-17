<?php

namespace App\Services;

use App\Enums\AttachmentKind;
use App\Enums\MessageType;
use App\Events\MentionReceived;
use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Events\ReactionToggled;
use App\Models\Channel;
use App\Models\ChatRoom;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageReaction;
use App\Models\User;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageService
{
    private const MAX_PAGE_LIMIT = 50;

    private const REPLY_PREVIEW_LIMIT = 90;

    private const MENTION_SNIPPET_LIMIT = 80;

    private const MESSAGE_RELATIONS = [
        'user:id,username,discriminator,display_name,avatar_path',
        'replyTo.user:id,username,display_name',
        'attachments',
        'reactions.user:id,username,display_name'
    ];

    public function __construct(
        private readonly RealtimeBroadcaster $realtimeBroadcaster,
        private readonly MentionService $mentionService
    ) {
    }

    public function fetchCursorPage(
        string $targetType,
        int $targetId,
        User $viewer,
        int $limit = self::MAX_PAGE_LIMIT,
        ?int $beforeId = null,
        ?int $aroundId = null
    ): array {
        $safeLimit = max(1, min(self::MAX_PAGE_LIMIT, $limit));

        if ($targetType === 'channel') {
            $columnName = 'channel_id';
        } else {
            $columnName = 'chat_room_id';
        }

        if ($aroundId !== null && $aroundId > 0) {
            return $this->fetchAroundPage($columnName, $targetId, $viewer, $safeLimit, $aroundId);
        }

        return $this->fetchBeforePage($columnName, $targetId, $viewer, $safeLimit, $beforeId);
    }

    private function fetchAroundPage(
        string $columnName,
        int $targetId,
        User $viewer,
        int $safeLimit,
        int $aroundId
    ): array {
        $halfLimit = (int) floor($safeLimit / 2);

        $beforeMessages = Message::query()
            ->with(self::MESSAGE_RELATIONS)
            ->where($columnName, $targetId)
            ->where('id', '<=', $aroundId)
            ->orderByDesc('id')
            ->limit($halfLimit + 2)
            ->get();

        $hasMoreBefore = $beforeMessages->count() > ($halfLimit + 1);
        $beforeSlice = $beforeMessages->take($halfLimit + 1)->reverse()->values();

        $afterMessages = Message::query()
            ->with(self::MESSAGE_RELATIONS)
            ->where($columnName, $targetId)
            ->where('id', '>', $aroundId)
            ->orderBy('id')
            ->limit($halfLimit + 1)
            ->get();

        $hasMoreAfter = $afterMessages->count() > $halfLimit;
        $afterSlice = $afterMessages->take($halfLimit)->values();

        $combined = $beforeSlice->concat($afterSlice)->values();

        return [
            'messages' => $this->formatCollection($combined, $viewer),
            'has_more_before' => $hasMoreBefore,
            'has_more_after' => $hasMoreAfter,
        ];
    }

    private function fetchBeforePage(
        string $columnName,
        int $targetId,
        User $viewer,
        int $safeLimit,
        ?int $beforeId
    ): array {
        $query = Message::query()
            ->with(self::MESSAGE_RELATIONS)
            ->where($columnName, $targetId)
            ->orderByDesc('id');

        if ($beforeId !== null && $beforeId > 0) {
            $query->where('id', '<', $beforeId);
        }

        $fetched = $query->limit($safeLimit + 1)->get();
        $hasMoreBefore = $fetched->count() > $safeLimit;
        $ordered = $fetched->take($safeLimit)->reverse()->values();

        return [
            'messages' => $this->formatCollection($ordered, $viewer),
            'has_more_before' => $hasMoreBefore,
            'has_more_after' => false,
        ];
    }

    public function fetchPinned(string $targetColumn, int $targetId, User $viewer): array
    {
        $messages = Message::query()
            ->with(self::MESSAGE_RELATIONS)
            ->where($targetColumn, $targetId)
            ->whereNotNull('pinned_at')
            ->orderByDesc('pinned_at')
            ->get();

        return $this->formatCollection($messages, $viewer);
    }

    public function sendToChannel(
        Channel $channel,
        User $sender,
        ?string $content,
        ?int $replyToMessageId,
        array $uploadedFiles,
        ?string $nonce = null,
        MessageType $messageType = MessageType::Text
    ): array {
        $message = $this->persistMessage(
            $sender,
            $channel->id,
            null,
            $content,
            $replyToMessageId,
            $uploadedFiles,
            $messageType
        );

        $payload = $this->formatMessage($message, $sender);
        $broadcastChannels = [
            new PrivateChannel('channel.' . $channel->id),
            new PresenceChannel('server.' . $channel->server_id)
        ];
        $this->realtimeBroadcaster->send(new MessageSent($broadcastChannels, $payload, $nonce));

        $channelUrl = route('servers.channels.show', [$channel->server_id, $channel->id]);
        $this->notifyMentioned($message, $channelUrl . '?around=' . $message->id);

        return $payload;
    }

    public function sendToChatRoom(
        ChatRoom $chatRoom,
        User $sender,
        ?string $content,
        ?int $replyToMessageId,
        array $uploadedFiles,
        ?string $nonce = null
    ): array {
        $message = $this->persistMessage(
            $sender,
            null,
            $chatRoom->id,
            $content,
            $replyToMessageId,
            $uploadedFiles,
            MessageType::Text
        );

        $chatRoom->touch();
        $payload = $this->formatMessage($message, $sender);
        $broadcastChannels = [new PrivateChannel('chat-room.' . $chatRoom->id)];
        $otherParticipantIds = $chatRoom->participants()
            ->where('users.id', '!=', $sender->id)
            ->pluck('users.id');

        foreach ($otherParticipantIds as $participantId) {
            $broadcastChannels[] = new PrivateChannel('user.' . $participantId);
        }

        $this->realtimeBroadcaster->send(new MessageSent($broadcastChannels, $payload, $nonce));

        $roomUrl = route('chat-rooms.show', $chatRoom->id);
        $this->notifyMentioned($message, $roomUrl . '?around=' . $message->id);

        return $payload;
    }

    public function updateMessage(Message $message, string $newContent): array
    {
        $message->update([
            'content' => trim($newContent),
            'edited_at' => now()
        ]);
        $this->saveMentions($message);

        return $this->broadcastUpdate($message);
    }

    public function togglePin(Message $message): array
    {
        $pinnedAt = $message->pinned_at === null ? now() : null;
        $message->update(['pinned_at' => $pinnedAt]);

        return $this->broadcastUpdate($message);
    }

    public function deleteMessage(Message $message): void
    {
        $channelName = $this->broadcastChannelFor($message);
        $messageId = $message->id;
        $attachments = $message->attachments()->get();

        foreach ($attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $message->delete();

        $this->realtimeBroadcaster->send(new MessageDeleted($channelName, $messageId));
    }

    public function toggleReaction(Message $message, User $user, string $emoji): array
    {
        $trimmedEmoji = trim($emoji);

        return DB::transaction(function () use ($message, $user, $trimmedEmoji) {
            Message::query()->whereKey($message->id)->lockForUpdate()->first();

            $existing = MessageReaction::query()
                ->where('message_id', $message->id)
                ->where('user_id', $user->id)
                ->where('emoji', $trimmedEmoji)
                ->first();

            if ($existing !== null) {
                $existing->delete();
            } else {
                MessageReaction::create([
                    'message_id' => $message->id,
                    'user_id' => $user->id,
                    'emoji' => $trimmedEmoji
                ]);
            }

            $message->load('reactions.user:id,username,display_name');
            $aggregated = $this->aggregateReactions($message->reactions, $user->id);

            $this->realtimeBroadcaster->send(
                new ReactionToggled($this->broadcastChannelFor($message), $message->id, $aggregated)
            );

            return $aggregated;
        });
    }

    public function formatCollection(Collection $messages, User $viewer): array
    {
        return $messages->map(function (Message $message) use ($viewer) {
            return $this->formatMessage($message, $viewer);
        })->values()->all();
    }

    public function formatMessage(Message $message, User $viewer): array
    {
        $replyPayload = $this->formatReply($message);

        $attachments = $message->attachments->map(function (MessageAttachment $attachment) {
            return [
                'id' => $attachment->id,
                'url' => $attachment->publicUrl(),
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size_bytes' => $attachment->size_bytes,
                'formatted_size' => $attachment->formattedSize(),
                'attachment_kind' => $attachment->attachment_kind->value
            ];
        })->values()->all();

        return [
            'id' => $message->id,
            'channel_id' => $message->channel_id,
            'chat_room_id' => $message->chat_room_id,
            'content' => $message->content ?? '',
            'message_type' => $message->message_type->value,
            'created_at_iso' => $message->created_at?->toIso8601String(),
            'created_at_ts' => $message->created_at?->getTimestamp() ?? 0,
            'micro_time' => $message->created_at?->format('H:i') ?? '',
            'edited_at' => $message->edited_at?->toIso8601String(),
            'is_pinned' => $message->pinned_at !== null,
            'mentioned_user_ids' => $message->mentioned_user_ids,
            'reply_to' => $replyPayload,
            'attachments' => $attachments,
            'reactions' => $this->aggregateReactions($message->reactions, $viewer->id),
            'author' => $this->formatAuthor($message->user)
        ];
    }

    private function formatReply(Message $message): ?array
    {
        if ($message->replyTo === null) {
            return null;
        }

        $replyAuthorName = $message->replyTo->user?->effectiveDisplayName();

        return [
            'id' => $message->replyTo->id,
            'author_name' => $replyAuthorName ?? User::DELETED_DISPLAY_NAME,
            'content' => Str::limit((string) $message->replyTo->content, self::REPLY_PREVIEW_LIMIT),
        ];
    }

    public function formatAuthor(?User $author): array
    {
        if ($author === null) {
            $deletedUserLabel = User::DELETED_DISPLAY_NAME;

            return [
                'id' => null,
                'username' => $deletedUserLabel,
                'handle' => $deletedUserLabel,
                'display_name' => $deletedUserLabel,
                'avatar_url' => User::defaultAvatarUrl()
            ];
        }

        return [
            'id' => $author->id,
            'username' => $author->username,
            'handle' => $author->handle(),
            'display_name' => $author->effectiveDisplayName(),
            'avatar_url' => $author->avatarUrl()
        ];
    }

    private function persistMessage(
        User $sender,
        ?int $channelId,
        ?int $chatRoomId,
        ?string $content,
        ?int $replyToMessageId,
        array $uploadedFiles,
        MessageType $messageType
    ): Message {
        return DB::transaction(function () use (
            $sender,
            $channelId,
            $chatRoomId,
            $content,
            $replyToMessageId,
            $uploadedFiles,
            $messageType
        ) {
            $cleanContent = null;

            if (is_string($content) && trim($content) !== '') {
                $cleanContent = trim($content);
            }

            $message = Message::create([
                'user_id' => $sender->id,
                'channel_id' => $channelId,
                'chat_room_id' => $chatRoomId,
                'reply_to_message_id' => $replyToMessageId,
                'content' => $cleanContent,
                'message_type' => $messageType
            ]);

            foreach ($uploadedFiles as $uploadedFile) {
                if ($uploadedFile instanceof UploadedFile) {
                    $this->storeAttachment($message, $uploadedFile);
                }
            }

            $message->load(self::MESSAGE_RELATIONS);

            if ($messageType === MessageType::Text) {
                $this->saveMentions($message);
            }

            return $message;
        });
    }

    private function storeAttachment(Message $message, UploadedFile $uploadedFile): void
    {
        $extension = $uploadedFile->extension();
        $filename = Str::uuid()->toString();

        if ($extension !== '') {
            $filename .= '.' . $extension;
        }

        $storedPath = $uploadedFile->storeAs('attachments', $filename, 'public');
        $mimeType = (string) ($uploadedFile->getMimeType() ?? 'application/octet-stream');

        MessageAttachment::create([
            'message_id' => $message->id,
            'file_path' => $storedPath,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $mimeType,
            'size_bytes' => (int) $uploadedFile->getSize(),
            'attachment_kind' => $this->classifyAttachmentKind($mimeType),
        ]);
    }

    private function saveMentions(Message $message): void
    {
        $message->update([
            'mentioned_user_ids' => $this->mentionService->resolveUserIds($message)
        ]);
    }

    private function aggregateReactions(Collection $reactions, int $viewerId): array
    {
        $grouped = [];

        foreach ($reactions as $reaction) {
            $emoji = $reaction->emoji;

            if (! isset($grouped[$emoji])) {
                $grouped[$emoji] = [
                    'emoji' => $emoji,
                    'count' => 0,
                    'has_reacted' => false,
                    'reactors' => [],
                    'reactor_ids' => []
                ];
            }

            $grouped[$emoji]['count'] += 1;
            $grouped[$emoji]['reactor_ids'][] = (int) $reaction->user_id;

            if ((int) $reaction->user_id === $viewerId) {
                $grouped[$emoji]['has_reacted'] = true;
            }

            if ($reaction->user !== null) {
                $grouped[$emoji]['reactors'][] = $reaction->user->username;
            }
        }

        return array_values($grouped);
    }

    private function classifyAttachmentKind(string $mimeType): AttachmentKind
    {
        if (str_starts_with($mimeType, 'image/')) {
            return AttachmentKind::Image;
        }

        if (str_starts_with($mimeType, 'video/')) {
            return AttachmentKind::Video;
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return AttachmentKind::Audio;
        }

        return AttachmentKind::File;
    }

    private function broadcastUpdate(Message $message): array
    {
        $payload = [
            'message_id' => $message->id,
            'content' => $message->content,
            'edited_at' => $message->edited_at?->toIso8601String(),
            'is_pinned' => $message->pinned_at !== null,
            'mentioned_user_ids' => $message->mentioned_user_ids
        ];

        $this->realtimeBroadcaster->send(
            new MessageUpdated($this->broadcastChannelFor($message), $payload)
        );

        return $payload;
    }

    private function broadcastChannelFor(Message $message): string
    {
        if ($message->channel_id !== null) {
            return 'channel.' . $message->channel_id;
        }

        return 'chat-room.' . $message->chat_room_id;
    }

    private function notifyMentioned(Message $message, string $jumpUrl): void
    {
        $recipientIds = array_diff($message->mentioned_user_ids ?? [], [(int) $message->user_id]);

        foreach ($recipientIds as $recipientId) {
            $this->realtimeBroadcaster->send(new MentionReceived($recipientId, [
                'message_id' => $message->id,
                'sender_name' => $message->user->effectiveDisplayName(),
                'snippet' => Str::limit($message->content, self::MENTION_SNIPPET_LIMIT),
                'jump_url' => $jumpUrl
            ]));
        }
    }
}
