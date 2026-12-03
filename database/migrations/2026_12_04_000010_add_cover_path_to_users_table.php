<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Profilin kapak fotoğrafı (Ayarlar > Blog ayarları'nda yüklenir, profilin üstünde görünür). Boş başlar; var olan hiçbir
| sütun değişmez. Dosya, profil fotoğrafı gibi public diskte durur (covers/).
*/
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'cover_path')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('cover_path')->nullable()->after('avatar_path');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'cover_path')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('cover_path');
            });
        }
    }
};
