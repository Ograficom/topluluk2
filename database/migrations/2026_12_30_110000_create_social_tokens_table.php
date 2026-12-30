<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** X hesabının yenilenen erişim anahtarları (şifreli saklanır). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('social_tokens')) return;
        Schema::create('social_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('network', 20)->unique();
            $table->string('state', 64)->nullable();
            $table->text('verifier')->nullable();
            $table->timestamp('state_expires_at')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_tokens');
    }
};
