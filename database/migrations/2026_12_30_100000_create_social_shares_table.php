<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Yayınlanan yazıların Facebook ve X'te paylaşım kaydı; aynı yazı aynı ağda bir kez paylaşılır. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('social_shares')) return;
        Schema::create('social_shares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('network', 20);
            $table->string('status', 20)->default('sending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('external_id')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
            $table->unique(['post_id', 'network']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_shares');
    }
};
