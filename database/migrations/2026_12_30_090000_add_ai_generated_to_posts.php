<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('posts', 'ai_generated')) return;
        Schema::table('posts', fn (Blueprint $table) => $table->boolean('ai_generated')->default(false));
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'ai_generated')) {
            Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('ai_generated'));
        }
    }
};
