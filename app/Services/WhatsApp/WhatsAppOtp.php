<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use SensitiveParameter;

/**
 * WhatsApp ile tek kullanımlık kod (OTP): üretir, NetGSM üzerinden gönderir ve doğrular.
 *
 * Kod önbellekte yalnız HMAC özetiyle durur; 10 dakika geçerli, 5 yanlış denemede düşer, doğru girilince silinir.
 * Aynı numaraya 60 saniyede bir ve saatte en çok 3 kod gider (amaçtan bağımsız). IP sınırları rotalardadır.
 */
class WhatsAppOtp
{
    public const PURPOSE_PASSWORD_RESET = 'password-reset';
    public const PURPOSE_PHONE_VERIFY = 'phone-verify';

    public const TTL_SECONDS = 600;
    public const MAX_ATTEMPTS = 5;
    public const COOLDOWN_SECONDS = 60;
    public const MAX_PER_HOUR = 3;

    public function __construct(private readonly NetgsmWhatsAppClient $client)
    {
    }

    /**
     * Türkiye cep numarasını 905XXXXXXXXX biçimine getirir; geçersizse null döner.
     * Kabul edilenler: 0532 123 45 67, 532 123 45 67, +90 532 123 45 67, 905321234567.
     */
    public static function normalizePhone(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input) ?? '';

        if (str_starts_with($digits, '90') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^5\d{9}$/', $digits) ? '90'.$digits : null;
    }

    /** Ekranda gösterim için: +90 532 *** ** 67 */
    public static function maskPhone(string $phone): string
    {
        return '+90 '.substr($phone, 2, 3).' *** ** '.substr($phone, -2);
    }

    /**
     * Yeni kod üretip WhatsApp ile gönderir. $context, doğrulamada geri verilir (ör. kullanıcı kimliği).
     *
     * @throws WhatsAppOtpException Sınır aşıldığında ya da gönderim başarısız olduğunda (kullanıcıya gösterilebilir mesajla).
     */
    public function send(string $purpose, string $phone, array $context = []): void
    {
        $cooldownKey = 'wa-otp:cooldown:'.$phone;
        $hourKey = 'wa-otp:hour:'.$phone;

        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            throw new WhatsAppOtpException('Yeni kod için '.RateLimiter::availableIn($cooldownKey).' saniye bekle.');
        }
        if (RateLimiter::tooManyAttempts($hourKey, self::MAX_PER_HOUR)) {
            throw new WhatsAppOtpException('Bu numaraya çok fazla kod gönderildi. Biraz sonra yeniden dene.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $this->client->sendOtp($phone, $code);
        } catch (RuntimeException $exception) {
            report($exception);

            throw new WhatsAppOtpException('WhatsApp kodu şu anda gönderilemedi. Biraz sonra yeniden dene.');
        }

        RateLimiter::hit($cooldownKey, self::COOLDOWN_SECONDS);
        RateLimiter::hit($hourKey, 3600);

        Cache::put($this->key($purpose, $phone), [
            'hash' => $this->hash($purpose, $phone, $code),
            'attempts' => 0,
            'context' => $context,
        ], self::TTL_SECONDS);
    }

    /**
     * Kodu doğrular. Doğruysa kod silinir ve gönderimdeki $context döner.
     *
     * @throws WhatsAppOtpException Kod yanlış, süresi dolmuş ya da deneme hakkı bitmişse.
     */
    public function verify(string $purpose, string $phone, #[SensitiveParameter] string $code): array
    {
        $key = $this->key($purpose, $phone);
        $entry = Cache::get($key);

        if (! is_array($entry)) {
            throw new WhatsAppOtpException('Kodun süresi dolmuş. Yeni kod iste.');
        }

        $code = preg_replace('/\D+/', '', $code) ?? '';

        if (strlen($code) === 6 && hash_equals($entry['hash'], $this->hash($purpose, $phone, $code))) {
            Cache::forget($key);

            return $entry['context'] ?? [];
        }

        $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            throw new WhatsAppOtpException('Çok fazla yanlış deneme. Yeni kod iste.');
        }

        Cache::put($key, $entry, self::TTL_SECONDS);

        throw new WhatsAppOtpException('Kod hatalı. '.(self::MAX_ATTEMPTS - $entry['attempts']).' deneme hakkın kaldı.');
    }

    private function key(string $purpose, string $phone): string
    {
        return 'wa-otp:'.$purpose.':'.$phone;
    }

    private function hash(string $purpose, string $phone, string $code): string
    {
        return hash_hmac('sha256', $purpose.'|'.$phone.'|'.$code, (string) config('app.key'));
    }
}
