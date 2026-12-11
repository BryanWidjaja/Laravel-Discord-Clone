<?php

namespace App\Models;

use App\Enums\AttachmentKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MessageAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'file_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'attachment_kind'
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'attachment_kind' => AttachmentKind::class
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function publicUrl(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    public function formattedSize(): string
    {
        if ($this->size_bytes >= 1048576) {
            return number_format($this->size_bytes / 1048576, 2) . ' MB';
        }

        if ($this->size_bytes >= 1024) {
            return number_format($this->size_bytes / 1024, 1) . ' KB';
        }

        return $this->size_bytes . ' B';
    }
}
