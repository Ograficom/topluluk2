<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('slug', 160)->unique();
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('series_id')->nullable()->constrained('post_series')->nullOnDelete();
            $table->unsignedSmallInteger('series_position')->nullable();
            $table->index(['series_id', 'series_position']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropIndex(['series_id', 'series_position']);
            $table->dropConstrainedForeignId('series_id');
            $table->dropColumn('series_position');
        });
        Schema::dropIfExists('post_series');
    }
};
