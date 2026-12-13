<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * NetGSM WhatsApp Business API ayarları (tek satır). Şifre Laravel şifrelemesiyle saklanır.
 * Yönetim paneli: Ayarlar > WhatsApp OTP (App\Filament\Pages\WhatsAppOtpSettings).
 */
class WhatsAppOtpSetting extends Model
{
    protected $table = 'whatsapp_otp_settings';

    protected $fillable = [
        'enabled',
        'require_for_pro',
        'allow_password_reset',
        'username',
        'password',
        'from_number',
        'template',
        'language',
        'send_button_parameter',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'require_for_pro' => 'boolean',
            'allow_password_reset' => 'boolean',
            'send_button_parameter' => 'boolean',
            'password' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'enabled' => false,
            'require_for_pro' => true,
            'allow_password_reset' => true,
            'template' => 'netgsm_verify_code',
            'language' => 'tr',
            'send_button_parameter' => true,
        ]);
    }

    /** Gönderim için gereken bilgiler kayıtlı mı? */
    public function isConfigured(): bool
    {
        return filled($this->username) && filled($this->password) && filled($this->template);
    }

    /** OTP açık ve gönderime hazır mı? */
    public function isActive(): bool
    {
        return $this->enabled && $this->isConfigured();
    }

    public function requiredForPro(): bool
    {
        return $this->isActive() && $this->require_for_pro;
    }

    public function passwordResetAvailable(): bool
    {
        return $this->isActive() && $this->allow_password_reset;
    }
}
