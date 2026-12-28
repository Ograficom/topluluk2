<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dışarıdan gelen reels'te de emoji tepkisi. Boşsa eski beğenidir (❤️). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reel_likes') || Schema::hasColumn('reel_likes', 'emoji')) return;
        Schema::table('reel_likes', fn (Blueprint $table) => $table->string('emoji', 32)->nullable()->after('user_id'));
    }

    public function down(): void
    {
        if (Schema::hasColumn('reel_likes', 'emoji')) Schema::table('reel_likes', fn (Blueprint $table) => $table->dropColumn('emoji'));
    }
};
