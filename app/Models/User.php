<?php

namespace App\Models;

use App\Enums\PresenceStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public const DELETED_DISPLAY_NAME = 'Deleted User';

    private const PRESENCE_STALE_SECONDS = 180;

    private const DEFAULT_AVATAR_COUNT = 6;

    protected $fillable = [
        'username',
        'discriminator',
        'display_name',
        'email',
        'password',
        'google_id',
        'avatar_path',
        'banner_path',
        'bio',
        'security_question',
        'security_answer_hash',
        'presence_status',
        'locale',
        'last_active_at'
    ];

    protected $hidden = [
        'password',
        'security_answer_hash',
        'remember_token'
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_active_at' => 'datetime'
        ];
    }

    protected function presenceStatus(): Attribute
    {
        return Attribute::make(
            get: function (?string $storedStatus, array $attributes): PresenceStatus {
                $lastActiveAt = $attributes['last_active_at'] ?? null;
                $staleBefore = now()->subSeconds(self::PRESENCE_STALE_SECONDS);

                if ($lastActiveAt === null || Carbon::parse($lastActiveAt)->lt($staleBefore)) {
                    return PresenceStatus::Offline;
                }

                return PresenceStatus::from($storedStatus ?? PresenceStatus::Offline->value);
            },
            set: function (PresenceStatus|string $status): string {
                if ($status instanceof PresenceStatus) {
                    return $status->value;
                }

                return $status;
            }
        )->withoutObjectCaching();
    }

    public function ownedServers(): HasMany
    {
        return $this->hasMany(Server::class, 'owner_id');
    }

    public function serverMemberships(): HasMany
    {
        return $this->hasMany(ServerMember::class);
    }

    public function servers(): BelongsToMany
    {
        return $this->belongsToMany(Server::class, 'server_members')
            ->withTimestamps();
    }

    public function chatRooms(): BelongsToMany
    {
        return $this->belongsToMany(ChatRoom::class, 'chat_room_participants')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function handle(): string
    {
        return $this->username . '#' . $this->discriminator;
    }

    public function effectiveDisplayName(): string
    {
        if (is_string($this->display_name) && trim($this->display_name) !== '') {
            return $this->display_name;
        }

        return $this->username;
    }

    public function avatarUrl(): string
    {
        if (is_string($this->avatar_path) && $this->avatar_path !== '') {
            if (preg_match('#^https?://#', $this->avatar_path) === 1) {
                return $this->avatar_path;
            }

            if (str_starts_with($this->avatar_path, '/')) {
                return $this->avatar_path;
            }

            return Storage::disk('public')->url($this->avatar_path);
        }

        return self::defaultAvatarUrl((int) $this->id);
    }

    public static function defaultAvatarUrl(int $seed = 0): string
    {
        $avatarIndex = $seed % self::DEFAULT_AVATAR_COUNT;

        return asset('assets/common/default-avatar-' . $avatarIndex . '.svg');
    }

    public function bannerUrl(): ?string
    {
        if (! is_string($this->banner_path) || $this->banner_path === '') {
            return null;
        }

        if (preg_match('#^https?://#', $this->banner_path) === 1) {
            return $this->banner_path;
        }

        if (str_starts_with($this->banner_path, '/')) {
            return $this->banner_path;
        }

        return Storage::disk('public')->url($this->banner_path);
    }

    public function maskedEmail(): string
    {
        $parts = explode('@', $this->email);

        if (count($parts) !== 2) {
            return '***';
        }

        $localPart = $parts[0];
        $domainPart = $parts[1];
        $visibleCount = min(2, strlen($localPart));
        $maskLength = max(4, strlen($localPart) - $visibleCount);
        $maskedLocal = substr($localPart, 0, $visibleCount) . str_repeat('*', $maskLength);

        return $maskedLocal . '@' . $domainPart;
    }
}
