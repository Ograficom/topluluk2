<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sosyal medyadan gelen reels'i favorilere kaydetme (siteye yüklenen videolar post_bookmarks tablosundadır). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reel_bookmarks')) return;
        Schema::create('reel_bookmarks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['reel_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reel_bookmarks');
    }
};
