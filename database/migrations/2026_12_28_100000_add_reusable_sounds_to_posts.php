<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('posts', 'sound_post_id')) return;
        Schema::table('posts', function (Blueprint $table): void {
            // Bilerek yabancı anahtar değil: asıl video silinince kayıt kalır, videonun kendi gizli sesi ortaya çıkmaz.
            $table->unsignedBigInteger('sound_post_id')->nullable()->index();
            $table->boolean('allow_sound_reuse')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropIndex(['sound_post_id']);
            $table->dropColumn(['sound_post_id', 'allow_sound_reuse']);
        });
    }
};
