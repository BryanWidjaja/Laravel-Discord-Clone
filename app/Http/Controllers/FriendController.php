<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Services\FriendService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FriendController extends Controller
{
    public function __construct(private readonly FriendService $friendService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $searchQuery = (string) $request->query('search', '');
        $categorized = $this->friendService->categorizedFor($request->user(), $searchQuery);

        $formatList = function ($items) {
            return $items->map(function (array $entry) {
                $targetUser = $entry['user'];

                return [
                    'friendship_id' => $entry['friendship_id'],
                    'status' => $entry['status'],
                    'user' => [
                        'id' => $targetUser->id,
                        'username' => $targetUser->username,
                        'discriminator' => $targetUser->discriminator,
                        'handle' => $targetUser->handle(),
                        'display_name' => $targetUser->effectiveDisplayName(),
                        'avatar_url' => $targetUser->avatarUrl(),
                        'presence_status' => $targetUser->presence_status->value,
                        'presence_label' => $targetUser->presence_status->label()
                    ]
                ];
            })->values();
        };

        return response()->json([
            'online' => $formatList($categorized['online']),
            'all' => $formatList($categorized['all']),
            'incoming' => $formatList($categorized['incoming']),
            'outgoing' => $formatList($categorized['outgoing'])
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'handle' => ['required', 'string', 'max:80']
        ]);

        $friendship = $this->friendService->sendRequestByHandle(
            $request->user(),
            $validated['handle']
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Friend request sent.',
                'friendship_id' => $friendship->id
            ], 201);
        }

        return back()->with('status', 'Friend request sent!');
    }

    public function accept(Request $request, Friendship $friendship): JsonResponse|RedirectResponse
    {
        $this->friendService->acceptRequest($request->user(), $friendship);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Friend request accepted.'
            ]);
        }

        return back()->with('status', 'Friend request accepted!');
    }

    public function destroy(Request $request, Friendship $friendship): JsonResponse|RedirectResponse
    {
        $this->friendService->removeOrCancel($request->user(), $friendship);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Friendship updated.'
            ]);
        }

        return back()->with('status', 'Friend list updated.');
    }
}
