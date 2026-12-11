<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setEmojiCollation('utf8mb4_bin');
    }

    public function down(): void
    {
        $this->setEmojiCollation('utf8mb4_unicode_ci');
    }

    private function setEmojiCollation(string $collation): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        Schema::table('message_reactions', function (Blueprint $table) use ($collation) {
            $table->string('emoji', 32)->collation($collation)->change();
        });
    }
};
