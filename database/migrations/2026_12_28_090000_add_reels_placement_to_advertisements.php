<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('advertisements', 'show_in_reels')) return;
        Schema::table('advertisements', function (Blueprint $table): void {
            $table->boolean('show_in_reels')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('advertisements', fn (Blueprint $table) => $table->dropColumn('show_in_reels'));
    }
};
