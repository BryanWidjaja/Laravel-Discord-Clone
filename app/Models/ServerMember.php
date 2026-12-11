<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ServerMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'server_id',
        'user_id'
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(ServerRole::class, 'server_member_role');
    }

    public function permissionBits(): int
    {
        return $this->roles->reduce(
            fn (int $bits, ServerRole $role) => $bits | $role->permissions,
            0
        );
    }

    public function highestRolePosition(): int
    {
        return (int) $this->roles->max('position');
    }
}
