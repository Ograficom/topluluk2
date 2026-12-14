<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRO profil fotoğrafı çerçevesi (2026-12-14): null = varsayılan (buz mavisi), "tema" = vurgu rengi,
 * "kapali" = çerçevesiz, "#RRGGBB" = seçilen renk. Yalnız sütun ekler.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'avatar_frame')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('avatar_frame', 16)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'avatar_frame')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('avatar_frame');
            });
        }
    }
};
