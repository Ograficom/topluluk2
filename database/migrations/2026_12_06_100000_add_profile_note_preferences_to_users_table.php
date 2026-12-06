<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('profile_note_color', 16)->default('theme');
            $table->string('profile_note_audience', 16)->default('public');
            $table->unsignedTinyInteger('profile_note_days')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['profile_note_color', 'profile_note_audience', 'profile_note_days']);
        });
    }
};
