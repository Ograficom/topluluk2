<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reels yorumlarına yanıt, videolu yanıt, sabitleme ve beğeni. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reel_comment_likes')) {
            Schema::create('reel_comment_likes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reel_comment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['reel_comment_id', 'user_id']);
            });
        }

        if (! Schema::hasColumn('reel_comments', 'video_path')) {
            Schema::table('reel_comments', function (Blueprint $table): void {
                $table->foreignId('parent_id')->nullable()->constrained('reel_comments')->cascadeOnDelete();
                $table->timestamp('pinned_at')->nullable();
                $table->string('video_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reel_comments', 'video_path')) {
            Schema::table('reel_comments', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('parent_id');
                $table->dropColumn(['pinned_at', 'video_path']);
            });
        }
        Schema::dropIfExists('reel_comment_likes');
    }
};
