<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sosyal medyadan gelen reels'in sitedeki beğenileri ve yorumları. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reel_likes')) {
            Schema::create('reel_likes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reel_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['reel_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('reel_comments')) {
            Schema::create('reel_comments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reel_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();
                $table->index(['reel_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reel_comments');
        Schema::dropIfExists('reel_likes');
    }
};
