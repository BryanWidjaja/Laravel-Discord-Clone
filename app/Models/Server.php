<?php

namespace App\Models;

use App\Enums\ServerCategory;
use App\Enums\ServerPermission;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Server extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'category',
        'icon_path',
        'banner_path'
    ];

    protected function casts(): array
    {
        return [
            'category' => ServerCategory::class
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ServerMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'server_members')
            ->withTimestamps();
    }

    public function roles(): HasMany
    {
        return $this->hasMany(ServerRole::class)->orderByDesc('position');
    }

    public function channels(): HasMany
    {
        return $this->hasMany(Channel::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(ServerInvite::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id;
    }

    public function membershipFor(User $user): ?ServerMember
    {
        return $this->members()
            ->with('roles')
            ->where('user_id', $user->id)
            ->first();
    }

    public function permissionBitsFor(User $user): int
    {
        if ($this->isOwnedBy($user)) {
            return ServerPermission::Administrator->value;
        }

        return $this->membershipFor($user)?->permissionBits() ?? 0;
    }

    public function hasPermission(User $user, ServerPermission $permission): bool
    {
        return $permission->isGrantedBy($this->permissionBitsFor($user));
    }

    public function highestRolePositionFor(User $user): int
    {
        if ($this->isOwnedBy($user)) {
            return PHP_INT_MAX;
        }

        return $this->membershipFor($user)?->highestRolePosition() ?? 0;
    }

    public function iconUrl(): ?string
    {
        if (! is_string($this->icon_path) || $this->icon_path === '') {
            return null;
        }

        if (preg_match('#^https?://#', $this->icon_path) === 1) {
            return $this->icon_path;
        }

        return Storage::disk('public')->url($this->icon_path);
    }

    public function bannerUrl(): ?string
    {
        if (! is_string($this->banner_path) || $this->banner_path === '') {
            return null;
        }

        if (preg_match('#^https?://#', $this->banner_path) === 1) {
            return $this->banner_path;
        }

        return Storage::disk('public')->url($this->banner_path);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name));

        if (! is_array($words)) {
            $words = [];
        }

        $initials = '';

        foreach ($words as $word) {
            if ($word !== '') {
                $initials .= strtoupper(substr($word, 0, 1));
            }

            if (strlen($initials) >= 3) {
                break;
            }
        }

        if ($initials === '') {
            return 'SV';
        }

        return $initials;
    }
}
