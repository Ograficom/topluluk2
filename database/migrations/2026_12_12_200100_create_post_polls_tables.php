<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            // Akış kartlarında anketi ek sorgu olmadan tanımak için.
            $table->boolean('has_poll')->default(false);
        });

        Schema::create('post_polls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('question', 200)->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->unsignedInteger('votes_count')->default(0);
            $table->timestamps();
        });

        Schema::create('post_poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_poll_id')->constrained()->cascadeOnDelete();
            $table->string('text', 80);
            $table->unsignedTinyInteger('position')->default(0);
            $table->unsignedInteger('votes_count')->default(0);
            $table->timestamps();
        });

        Schema::create('post_poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            // Kişi başına tek oy.
            $table->unique(['post_poll_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_poll_votes');
        Schema::dropIfExists('post_poll_options');
        Schema::dropIfExists('post_polls');
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('has_poll');
        });
    }
};
