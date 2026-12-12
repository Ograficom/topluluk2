<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yazar istatistikleri: yazı başına günlük görüntülenme, okunma ve trafik kaynağı.
        Schema::create('post_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('completed_reads')->default(0);
            $table->unsignedInteger('src_direct')->default(0);
            $table->unsignedInteger('src_search')->default(0);
            $table->unsignedInteger('src_social')->default(0);
            $table->unsignedInteger('src_internal')->default(0);
            $table->unsignedInteger('src_other')->default(0);
            $table->unique(['post_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_daily_stats');
    }
};
