<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reel_sources')) {
            Schema::create('reel_sources', function (Blueprint $table): void {
                $table->id();
                $table->string('platform', 20);
                $table->string('handle', 150);
                $table->string('external_id', 100)->nullable();
                // Aşağıdaki dört alan modelde şifreli tutulur.
                $table->text('access_token')->nullable();
                $table->text('refresh_token')->nullable();
                $table->text('client_key')->nullable();
                $table->text('client_secret')->nullable();
                $table->timestamp('token_expires_at')->nullable();
                $table->string('cursor', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_fetched_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
                $table->unique(['platform', 'handle']);
            });
        }

        if (! Schema::hasTable('reels')) {
            Schema::create('reels', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reel_source_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('platform', 20);
                $table->string('external_id', 100);
                $table->text('url');
                $table->string('title', 500)->nullable();
                $table->string('author_name', 255)->nullable();
                $table->text('thumbnail_url')->nullable();
                // Platformun verdiği doğrudan video adresi; süresi dolabilir, o zaman gömülü oynatıcıya düşülür.
                $table->text('video_url')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['platform', 'external_id']);
                $table->index(['is_active', 'published_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reels');
        Schema::dropIfExists('reel_sources');
    }
};
