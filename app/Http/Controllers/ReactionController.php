<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReactionController extends Controller
{
    public function __construct(private readonly MessageService $messageService)
    {
    }

    public function toggle(Request $request, Message $message): JsonResponse
    {
        if ($message->channel_id !== null) {
            Gate::authorize('view', $message->channel);
        } elseif ($message->chat_room_id !== null) {
            Gate::authorize('view', $message->chatRoom);
        }

        $validated = $request->validate([
            'emoji' => ['required', 'string', 'max:32']
        ]);

        $reactions = $this->messageService->toggleReaction(
            $message,
            $request->user(),
            $validated['emoji']
        );

        return response()->json([
            'message_id' => $message->id,
            'reactions' => $reactions
        ]);
    }
}
