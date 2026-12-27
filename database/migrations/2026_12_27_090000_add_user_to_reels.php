<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dışarıdan gelen reels, seçilen Ografi profilinin adı ve fotoğrafıyla görünür. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['reel_sources', 'reels'] as $name) {
            if (! Schema::hasTable($name) || Schema::hasColumn($name, 'user_id')) continue;
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete());
        }
    }

    public function down(): void
    {
        foreach (['reel_sources', 'reels'] as $name) {
            if (Schema::hasColumn($name, 'user_id')) Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        }
    }
};
