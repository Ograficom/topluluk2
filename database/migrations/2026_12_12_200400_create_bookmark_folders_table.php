<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmark_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 80);
            $table->boolean('is_public')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'slug']);
        });

        Schema::table('post_bookmarks', function (Blueprint $table): void {
            $table->foreignId('bookmark_folder_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('post_bookmarks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('bookmark_folder_id');
        });
        Schema::dropIfExists('bookmark_folders');
    }
};
