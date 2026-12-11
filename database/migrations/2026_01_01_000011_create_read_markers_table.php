<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('read_markers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('channel_id')->nullable()->constrained('channels')->cascadeOnDelete();
            $table->foreignId('chat_room_id')->nullable()->constrained('chat_rooms')->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id');
            $table->timestamps();

            $table->unique(['user_id', 'channel_id']);
            $table->unique(['user_id', 'chat_room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('read_markers');
    }
};
