<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReadMarker extends Model
{
    protected $fillable = [
        'user_id',
        'channel_id',
        'chat_room_id',
        'last_read_message_id'
    ];
}
