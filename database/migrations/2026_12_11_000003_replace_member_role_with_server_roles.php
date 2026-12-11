<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('server_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('servers')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('color', 7);
            $table->boolean('is_hoisted')->default(false);
            $table->unsignedInteger('position');
            $table->unsignedBigInteger('permissions')->default(0);
            $table->timestamps();

            $table->index(['server_id', 'position']);
        });

        Schema::create('server_member_role', function (Blueprint $table) {
            $table->foreignId('server_member_id')->constrained('server_members')->cascadeOnDelete();
            $table->foreignId('server_role_id')->constrained('server_roles')->cascadeOnDelete();

            $table->primary(['server_member_id', 'server_role_id']);
        });

        Schema::table('server_members', function (Blueprint $table) {
            $table->dropIndex(['server_id', 'role']);
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('server_members', function (Blueprint $table) {
            $table->string('role', 20)->default('member');
            $table->index(['server_id', 'role']);
        });

        Schema::dropIfExists('server_member_role');
        Schema::dropIfExists('server_roles');
    }
};
