<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\ChatRoom;
use App\Models\Message;
use App\Services\MessageService;
use App\Services\UnreadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    private const DEFAULT_PAGE_LIMIT = 50;

    private const MAX_ATTACHMENT_KILOBYTES = 10240;

    private const ALLOWED_MIMES = 'jpg,jpeg,png,gif,webp,mp4,webm,mp3,wav,ogg,pdf,zip,txt,doc,docx';

    public function __construct(
        private readonly MessageService $messageService,
        private readonly UnreadService $unreadService
    ) {
    }

    public function indexChannel(Request $request, Channel $channel): JsonResponse
    {
        Gate::authorize('view', $channel);

        return $this->fetchTargetPage($request, 'channel', $channel->id);
    }

    public function indexChatRoom(Request $request, ChatRoom $chatRoom): JsonResponse
    {
        Gate::authorize('view', $chatRoom);

        return $this->fetchTargetPage($request, 'chat_room', $chatRoom->id);
    }

    public function pinnedChannel(Request $request, Channel $channel): JsonResponse
    {
        Gate::authorize('view', $channel);

        $messages = $this->messageService->fetchPinned(
            'channel_id',
            $channel->id,
            $request->user()
        );

        return response()->json(['messages' => $messages]);
    }

    public function pinnedChatRoom(Request $request, ChatRoom $chatRoom): JsonResponse
    {
        Gate::authorize('view', $chatRoom);
        $messages = $this->messageService->fetchPinned(
            'chat_room_id',
            $chatRoom->id,
            $request->user()
        );

        return response()->json(['messages' => $messages]);
    }

    public function storeChannel(Request $request, Channel $channel): JsonResponse
    {
        Gate::authorize('view', $channel);

        $input = $this->parseMessageInput($request, 'channel_id', $channel->id);

        if ($input instanceof JsonResponse) {
            return $input;
        }

        $payload = $this->messageService->sendToChannel(
            $channel,
            $request->user(),
            $input['content'],
            $input['reply_id'],
            $input['files'],
            $input['nonce']
        );
        $this->unreadService->markRead($request->user(), 'channel_id', $channel->id);

        return response()->json([
            'message' => $payload,
            'nonce' => $input['nonce']
        ], 201);
    }

    public function storeChatRoom(Request $request, ChatRoom $chatRoom): JsonResponse
    {
        Gate::authorize('sendMessage', $chatRoom);

        $input = $this->parseMessageInput($request, 'chat_room_id', $chatRoom->id);

        if ($input instanceof JsonResponse) {
            return $input;
        }

        $payload = $this->messageService->sendToChatRoom(
            $chatRoom,
            $request->user(),
            $input['content'],
            $input['reply_id'],
            $input['files'],
            $input['nonce']
        );
        $this->unreadService->markRead($request->user(), 'chat_room_id', $chatRoom->id);

        return response()->json([
            'message' => $payload,
            'nonce' => $input['nonce']
        ], 201);
    }

    public function markChannelRead(Request $request, Channel $channel): JsonResponse
    {
        Gate::authorize('view', $channel);

        $this->unreadService->markRead($request->user(), 'channel_id', $channel->id);

        return response()->json(['read' => true]);
    }

    public function markChatRoomRead(Request $request, ChatRoom $chatRoom): JsonResponse
    {
        Gate::authorize('view', $chatRoom);

        $this->unreadService->markRead($request->user(), 'chat_room_id', $chatRoom->id);

        return response()->json(['read' => true]);
    }

    public function update(Request $request, Message $message): JsonResponse
    {
        Gate::authorize('update', $message);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:4000']
        ]);

        $updated = $this->messageService->updateMessage($message, $validated['content']);

        return response()->json($updated);
    }

    public function togglePin(Message $message): JsonResponse
    {
        Gate::authorize('pin', $message);

        return response()->json($this->messageService->togglePin($message));
    }

    public function destroy(Message $message): JsonResponse
    {
        Gate::authorize('delete', $message);

        $this->messageService->deleteMessage($message);

        return response()->json(['deleted' => true]);
    }

    private function fetchTargetPage(
        Request $request,
        string $targetType,
        int $targetId
    ): JsonResponse {
        $limit = $request->integer('limit', self::DEFAULT_PAGE_LIMIT);
        $beforeId = null;
        $aroundId = null;

        if ($request->filled('before')) {
            $beforeId = $request->integer('before');
        }

        if ($request->filled('around')) {
            $aroundId = $request->integer('around');
        }

        $page = $this->messageService->fetchCursorPage(
            $targetType,
            $targetId,
            $request->user(),
            $limit,
            $beforeId,
            $aroundId
        );

        if ($beforeId === null) {
            $targetColumn = $targetType === 'channel' ? 'channel_id' : 'chat_room_id';
            $this->unreadService->markRead($request->user(), $targetColumn, $targetId);
        }

        return response()->json($page);
    }

    private function parseMessageInput(
        Request $request,
        string $scopeColumn,
        int $scopeId
    ): array|JsonResponse {
        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:4000'],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:messages,id'],
            'nonce' => ['nullable', 'string', 'max:64'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => [
                'file',
                'max:' . self::MAX_ATTACHMENT_KILOBYTES,
                'mimes:' . self::ALLOWED_MIMES
            ]
        ], [
            'attachments.*.max' => __('chat.validation.file_too_large'),
            'attachments.*.mimes' => __('chat.validation.file_type_unsupported')
        ]);

        $content = $validated['content'] ?? null;
        $files = $request->file('attachments', []);

        if ((! is_string($content) || trim($content) === '') && count($files) === 0) {
            return response()->json([
                'error' => [
                    'code' => 'EMPTY_MESSAGE',
                    'message' => __('chat.validation.empty_message'),
                    'details' => []
                ]
            ], 422);
        }

        $replyId = $this->resolveReplyId($validated, $scopeColumn, $scopeId);

        return [
            'content' => $content,
            'reply_id' => $replyId,
            'files' => $files,
            'nonce' => $validated['nonce'] ?? null,
        ];
    }

    private function resolveReplyId(array $validated, string $scopeColumn, int $scopeId): ?int
    {
        if (! isset($validated['reply_to_message_id'])) {
            return null;
        }

        $candidateId = (int) $validated['reply_to_message_id'];
        $belongsToScope = Message::query()
            ->where('id', $candidateId)
            ->where($scopeColumn, $scopeId)
            ->exists();

        if (! $belongsToScope) {
            return null;
        }

        return $candidateId;
    }
}
