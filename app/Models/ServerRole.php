<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ServerRole extends Model
{
    public const DEFAULT_COLOR = '#99aab5';

    protected $fillable = [
        'server_id',
        'name',
        'color',
        'is_hoisted',
        'is_mentionable',
        'position',
        'permissions'
    ];

    protected function casts(): array
    {
        return [
            'is_hoisted' => 'boolean',
            'is_mentionable' => 'boolean',
            'position' => 'integer',
            'permissions' => 'integer'
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(ServerMember::class, 'server_member_role');
    }

    public function displayColor(): ?string
    {
        return $this->color === self::DEFAULT_COLOR ? null : $this->color;
    }
}
