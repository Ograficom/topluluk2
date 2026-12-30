<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kaydedilen reels de favori klasörlerine konabilir. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reel_bookmarks') || Schema::hasColumn('reel_bookmarks', 'bookmark_folder_id')) return;
        Schema::table('reel_bookmarks', fn (Blueprint $table) => $table->foreignId('bookmark_folder_id')->nullable()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        if (Schema::hasColumn('reel_bookmarks', 'bookmark_folder_id')) Schema::table('reel_bookmarks', fn (Blueprint $table) => $table->dropConstrainedForeignId('bookmark_folder_id'));
    }
};
