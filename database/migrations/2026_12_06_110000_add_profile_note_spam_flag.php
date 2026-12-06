<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('profile_note_is_spam')->default(false);
        });
        \App\Models\User::query()->whereNotNull('profile_note')->eachById(function ($user): void {
            if (app(\App\Services\ProfileNoteSpamFilter::class)->shouldFlag($user->profile_note)) {
                $user->forceFill(['profile_note_is_spam' => true])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('profile_note_is_spam'));
    }
};
