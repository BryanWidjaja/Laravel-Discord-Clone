<?php

namespace App\Services;

use App\Enums\FriendshipStatus;
use App\Events\FriendRequestUpdated;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class FriendService
{
    public function __construct(private readonly RealtimeBroadcaster $realtimeBroadcaster)
    {
    }

    public function categorizedFor(User $currentUser, string $searchQuery = ''): array
    {
        $friendships = Friendship::query()
            ->with(['userOne', 'userTwo', 'requester'])
            ->where(function ($query) use ($currentUser) {
                $query->where('user_one_id', $currentUser->id)
                    ->orWhere('user_two_id', $currentUser->id);
            })
            ->latest('updated_at')
            ->get();

        $normalizedSearch = strtolower(trim($searchQuery));
        $onlineFriends = collect();
        $allFriends = collect();
        $incomingRequests = collect();
        $outgoingRequests = collect();

        foreach ($friendships as $friendship) {
            $otherUser = $friendship->otherUserFor($currentUser);

            if ($normalizedSearch !== '') {
                $searchableNames = [
                    $otherUser->username,
                    $otherUser->effectiveDisplayName(),
                    $otherUser->handle()
                ];
                $haystack = strtolower(implode(' ', $searchableNames));

                if (! str_contains($haystack, $normalizedSearch)) {
                    continue;
                }
            }

            $item = [
                'friendship_id' => $friendship->id,
                'status' => $friendship->status->value,
                'user' => $otherUser
            ];

            if ($friendship->status === FriendshipStatus::Accepted) {
                $allFriends->push($item);

                if ($otherUser->presence_status->isActive()) {
                    $onlineFriends->push($item);
                }
            } else {
                if ((int) $friendship->requester_id === (int) $currentUser->id) {
                    $outgoingRequests->push($item);
                } else {
                    $incomingRequests->push($item);
                }
            }
        }

        return [
            'online' => $onlineFriends,
            'all' => $allFriends,
            'incoming' => $incomingRequests,
            'outgoing' => $outgoingRequests
        ];
    }

    public function acceptedFriendsFor(User $currentUser): Collection
    {
        $categorized = $this->categorizedFor($currentUser);

        return $categorized['all']->map(function (array $entry) {
            return $entry['user'];
        });
    }

    public function acceptedFriendIdsFor(int $userId): array
    {
        $friendships = Friendship::query()
            ->where('status', FriendshipStatus::Accepted->value)
            ->where(function ($query) use ($userId) {
                $query->where('user_one_id', $userId)
                    ->orWhere('user_two_id', $userId);
            })
            ->get(['user_one_id', 'user_two_id']);

        $friendIds = [];

        foreach ($friendships as $friendship) {
            if ((int) $friendship->user_one_id === $userId) {
                $friendIds[] = (int) $friendship->user_two_id;
            } else {
                $friendIds[] = (int) $friendship->user_one_id;
            }
        }

        return $friendIds;
    }

    public function areFriends(int $userId, int $otherUserId): bool
    {
        [$lowId, $highId] = Friendship::orderedPair($userId, $otherUserId);

        return Friendship::query()
            ->where('user_one_id', $lowId)
            ->where('user_two_id', $highId)
            ->where('status', FriendshipStatus::Accepted->value)
            ->exists();
    }

    public function sendRequestByHandle(User $sender, string $handle): Friendship
    {
        $trimmedHandle = trim($handle);

        if (! str_contains($trimmedHandle, '#')) {
            throw ValidationException::withMessages([
                'handle' => __('workspace.friends.errors.invalid_handle_example')
            ]);
        }

        $parts = explode('#', $trimmedHandle);

        if (count($parts) !== 2) {
            throw ValidationException::withMessages([
                'handle' => __('workspace.friends.errors.invalid_handle')
            ]);
        }

        $targetUsername = trim($parts[0]);
        $targetDiscriminator = trim($parts[1]);

        $targetUser = User::query()
            ->where('username', $targetUsername)
            ->where('discriminator', $targetDiscriminator)
            ->first();

        if ($targetUser === null) {
            throw ValidationException::withMessages([
                'handle' => __('workspace.friends.errors.user_not_found')
            ]);
        }

        if ((int) $targetUser->id === (int) $sender->id) {
            throw ValidationException::withMessages([
                'handle' => __('workspace.friends.errors.cannot_add_self')
            ]);
        }

        [$lowId, $highId] = Friendship::orderedPair($sender->id, $targetUser->id);

        $existing = Friendship::query()
            ->where('user_one_id', $lowId)
            ->where('user_two_id', $highId)
            ->first();

        if ($existing !== null) {
            if ($existing->status === FriendshipStatus::Accepted) {
                throw ValidationException::withMessages([
                    'handle' => __('workspace.friends.errors.already_friends', [
                        'handle' => $targetUser->handle()
                    ])
                ]);
            }

            throw ValidationException::withMessages([
                'handle' => __('workspace.friends.errors.already_pending', [
                    'handle' => $targetUser->handle()
                ])
            ]);
        }

        $friendship = Friendship::create([
            'user_one_id' => $lowId,
            'user_two_id' => $highId,
            'requester_id' => $sender->id,
            'status' => FriendshipStatus::Pending
        ]);

        $this->realtimeBroadcaster->send(new FriendRequestUpdated($targetUser->id, [
            'action' => 'received',
            'friendship_id' => $friendship->id,
            'from_handle' => $sender->handle(),
            'from_display_name' => $sender->effectiveDisplayName()
        ]));

        return $friendship;
    }

    public function acceptRequest(User $currentUser, Friendship $friendship): Friendship
    {
        $isParticipant = (int) $friendship->user_one_id === (int) $currentUser->id
            || (int) $friendship->user_two_id === (int) $currentUser->id;

        if (! $isParticipant || (int) $friendship->requester_id === (int) $currentUser->id) {
            abort(403, __('workspace.friends.errors.cannot_accept'));
        }

        $friendship->update([
            'status' => FriendshipStatus::Accepted
        ]);

        $this->realtimeBroadcaster->send(new FriendRequestUpdated((int) $friendship->requester_id, [
            'action' => 'accepted',
            'friendship_id' => $friendship->id,
            'by_handle' => $currentUser->handle(),
            'by_display_name' => $currentUser->effectiveDisplayName()
        ]));

        return $friendship;
    }

    public function removeOrCancel(User $currentUser, Friendship $friendship): void
    {
        $isParticipant = (int) $friendship->user_one_id === (int) $currentUser->id
            || (int) $friendship->user_two_id === (int) $currentUser->id;

        if (! $isParticipant) {
            abort(403, __('workspace.friends.errors.cannot_modify'));
        }

        if ((int) $friendship->user_one_id === (int) $currentUser->id) {
            $otherUserId = (int) $friendship->user_two_id;
        } else {
            $otherUserId = (int) $friendship->user_one_id;
        }

        $friendship->delete();

        $this->realtimeBroadcaster->send(new FriendRequestUpdated($otherUserId, [
            'action' => 'removed',
            'friendship_id' => $friendship->id
        ]));
    }
}
