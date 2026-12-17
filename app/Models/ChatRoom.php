<?php

namespace App\Models;

use App\Enums\ChatRoomType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ChatRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'dm_key',
        'name',
        'image_path',
        'creator_id'
    ];

    protected function casts(): array
    {
        return [
            'type' => ChatRoomType::class
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function participantLinks(): HasMany
    {
        return $this->hasMany(ChatRoomParticipant::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_room_participants')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public static function buildDmKey(int $firstUserId, int $secondUserId): string
    {
        if ($firstUserId < $secondUserId) {
            return $firstUserId . ':' . $secondUserId;
        }

        return $secondUserId . ':' . $firstUserId;
    }

    public function displayTitleFor(User $viewer): string
    {
        if ($this->type === ChatRoomType::Group) {
            if (is_string($this->name) && trim($this->name) !== '') {
                return $this->name;
            }

            return __('workspace.dm.fallback_group');
        }

        $otherUser = $this->participants
            ->first(function (User $participant) use ($viewer) {
                return (int) $participant->id !== (int) $viewer->id;
            });

        if ($otherUser !== null) {
            return $otherUser->effectiveDisplayName();
        }

        return __('workspace.dm.fallback_dm');
    }

    public function imageUrlFor(User $viewer): string
    {
        if ($this->type === ChatRoomType::Group) {
            if (is_string($this->image_path) && $this->image_path !== '') {
                return Storage::disk('public')->url($this->image_path);
            }

            return User::defaultAvatarUrl((int) $this->id);
        }

        $otherUser = $this->participants
            ->first(function (User $participant) use ($viewer) {
                return (int) $participant->id !== (int) $viewer->id;
            });

        if ($otherUser !== null) {
            return $otherUser->avatarUrl();
        }

        return User::defaultAvatarUrl((int) $this->id);
    }
}
