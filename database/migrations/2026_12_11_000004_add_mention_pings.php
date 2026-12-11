<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->json('mentioned_user_ids')->nullable();
        });

        Schema::table('server_roles', function (Blueprint $table) {
            $table->boolean('is_mentionable')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('mentioned_user_ids');
        });

        Schema::table('server_roles', function (Blueprint $table) {
            $table->dropColumn('is_mentionable');
        });
    }
};
