<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    use HasFactory;

    protected $fillable = [
        'server_id',
        'name'
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public static function normalizeName(string $rawName): string
    {
        $trimmed = strtolower(trim($rawName));
        $hyphenated = preg_replace('/\s+/', '-', $trimmed);
        $cleaned = preg_replace('/[^a-z0-9\-_]/', '', (string) $hyphenated);
        $collapsed = preg_replace('/-+/', '-', (string) $cleaned);

        return trim((string) $collapsed, '-');
    }
}
