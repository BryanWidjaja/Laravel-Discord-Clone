<?php

namespace App\Models;

use App\Enums\FriendshipStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Friendship extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_one_id',
        'user_two_id',
        'requester_id',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'status' => FriendshipStatus::class
        ];
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function otherUserFor(User $currentUser): User
    {
        if ((int) $this->user_one_id === (int) $currentUser->id) {
            return $this->userTwo;
        }

        return $this->userOne;
    }

    public static function orderedPair(int $firstUserId, int $secondUserId): array
    {
        if ($firstUserId < $secondUserId) {
            return [$firstUserId, $secondUserId];
        }

        return [$secondUserId, $firstUserId];
    }
}
