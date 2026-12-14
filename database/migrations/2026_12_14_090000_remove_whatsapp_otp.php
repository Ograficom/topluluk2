<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp OTP (NetGSM) entegrasyonu kaldırıldı: ayar tablosu ve kullanıcıların telefon alanları silinir.
 * Önceki kurulum migration'ı çalışmamış veritabanlarında hiçbir şey yapmaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('whatsapp_otp_settings');

        if (Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function ($table): void {
                $table->dropUnique(['phone']);
            });
            Schema::table('users', function ($table): void {
                $table->dropColumn(['phone', 'phone_verified_at']);
            });
        }
    }

    public function down(): void
    {
        // Kaldırılan özellik geri getirilmez.
    }
};
