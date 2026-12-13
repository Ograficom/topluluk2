<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp OTP (NetGSM, 0850 numarası): yönetici ayarları ve kullanıcıların doğrulanmış telefonu.
 * Telefon "90" ile başlayan 12 haneli biçimde saklanır (ör. 905321234567).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_otp_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->boolean('require_for_pro')->default(true);
            $table->boolean('allow_password_reset')->default(true);
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('from_number', 20)->nullable();
            $table->string('template')->default('netgsm_verify_code');
            $table->string('language', 10)->default('tr');
            $table->boolean('send_button_parameter')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at']);
        });

        Schema::dropIfExists('whatsapp_otp_settings');
    }
};
