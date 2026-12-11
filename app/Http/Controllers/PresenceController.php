<?php

namespace App\Http\Controllers;

use App\Enums\PresenceStatus;
use App\Events\PresenceUpdated;
use App\Services\FriendService;
use App\Services\RealtimeBroadcaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PresenceController extends Controller
{
    public function __construct(
        private readonly RealtimeBroadcaster $realtimeBroadcaster,
        private readonly FriendService $friendService
    ) {
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    PresenceStatus::Online->value,
                    PresenceStatus::Away->value,
                    PresenceStatus::Offline->value
                ])
            ]
        ]);

        $user = $request->user();
        $nextStatus = PresenceStatus::from($validated['status']);
        $previousStatus = $user->presence_status;

        $user->update([
            'presence_status' => $nextStatus,
            'last_active_at' => now()
        ]);

        if ($previousStatus === $nextStatus) {
            return $this->statusResponse($nextStatus);
        }

        $serverIds = $user->serverMemberships()->pluck('server_id')->all();
        $friendIds = $this->friendService->acceptedFriendIdsFor($user->id);
        $presenceEvent = new PresenceUpdated($user, $serverIds, $friendIds);
        $presenceEvent->dontBroadcastToCurrentUser();
        $this->realtimeBroadcaster->send($presenceEvent);

        return $this->statusResponse($nextStatus);
    }

    private function statusResponse(PresenceStatus $status): JsonResponse
    {
        return response()->json([
            'presence_status' => $status->value,
            'presence_label' => $status->label()
        ]);
    }
}
