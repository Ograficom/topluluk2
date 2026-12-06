<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_message_usage', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('usage_day');
            $table->unsignedInteger('sent_count')->default(0);
            $table->primary(['user_id', 'usage_day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_message_usage');
    }
};
