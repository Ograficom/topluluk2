<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppOtpSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use SensitiveParameter;

/**
 * NetGSM WhatsApp Business API v1 istemcisi: yalnız onaylı şablon (authentication/OTP) gönderir.
 *
 * Uç nokta: POST https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp/messages/template
 * Kimlik: NetGSM abone numarası (kullanıcı kodu) ve API şifresi, HTTP Basic.
 * Gövde: {to, template, language, components, from}. "from" 0850 numarasıdır (ör. 908501234567);
 * hesaba birden çok WhatsApp numarası bağlıysa hangisinden gönderileceğini belirler.
 */
class NetgsmWhatsAppClient
{
    public const BASE_URL = 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp';

    public function __construct(private readonly WhatsAppOtpSetting $settings)
    {
    }

    public static function fromSettings(): self
    {
        return new self(WhatsAppOtpSetting::current());
    }

    /**
     * Doğrulama kodunu onaylı şablonla gönderir; NetGSM'in döndürdüğü mesaj kimliğini verir (varsa).
     *
     * @throws RuntimeException Gönderim başarısız olduğunda (ayrıntı günlüğe yazılır, kod ve şifre yazılmaz).
     */
    public function sendOtp(string $to, #[SensitiveParameter] string $code): ?string
    {
        if (! $this->settings->isConfigured()) {
            throw new RuntimeException('NetGSM WhatsApp ayarları eksik.');
        }

        $components = [[
            'type' => 'body',
            'parameters' => [['type' => 'text', 'text' => $code]],
        ]];

        // Meta'nın "kodu kopyala" düğmeli authentication şablonları düğme için de kodu ister.
        if ($this->settings->send_button_parameter) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => 0,
                'parameters' => [['type' => 'text', 'text' => $code]],
            ];
        }

        $payload = [
            'to' => $to,
            'template' => $this->settings->template,
            'language' => $this->settings->language ?: 'tr',
            'components' => $components,
        ];

        if (filled($this->settings->from_number)) {
            $payload['from'] = $this->settings->from_number;
        }

        try {
            $response = Http::withBasicAuth((string) $this->settings->username, (string) $this->settings->password)
                ->acceptJson()
                ->asJson()
                ->timeout(10)
                ->withoutRedirecting()
                ->post(self::BASE_URL.'/messages/template', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('NetGSM WhatsApp bağlantı hatası.', ['error' => $exception->getMessage()]);

            throw new RuntimeException('NetGSM WhatsApp servisine bağlanılamadı.', 0, $exception);
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];

        if (! $response->successful() || $this->isEnvelopeFailure($body)) {
            $errorCode = data_get($body, 'code') ?? data_get($body, 'error.code') ?? data_get($body, 'data.error.code');
            $errorCode = is_scalar($errorCode) ? (string) $errorCode : null;
            $errorMessage = data_get($body, 'message') ?? data_get($body, 'error.message') ?? data_get($body, 'data.error.message')
                ?? (is_string($body['error'] ?? null) ? $body['error'] : null);
            $errorMessage = $this->scrub(is_scalar($errorMessage) ? (string) $errorMessage : mb_substr($response->body(), 0, 300), $code);

            Log::warning('NetGSM WhatsApp gönderimi reddedildi.', [
                'status' => $response->status(),
                'code' => $errorCode,
                'message' => $errorMessage,
            ]);

            // Bu metin yalnız yönetici test bildiriminde ve günlükte görünür; kullanıcılar genel bir mesaj görür (WhatsAppOtp).
            $detail = trim(($errorCode !== null ? '['.$errorCode.'] ' : '').$errorMessage);

            throw new RuntimeException('NetGSM WhatsApp mesajı gönderilemedi (HTTP '.$response->status().')'.($detail !== '' ? ': '.$detail : '').'.');
        }

        $id = data_get($body, 'data.id') ?? data_get($body, 'data.messages.0.id') ?? data_get($body, 'id');

        return is_scalar($id) ? (string) $id : null;
    }

    /** NetGSM bazı hataları 200 ile döndürür: status/success false ya da dolu bir "error" alanı. */
    private function isEnvelopeFailure(array $body): bool
    {
        foreach (['status', 'success'] as $flag) {
            if (! array_key_exists($flag, $body)) {
                continue;
            }
            $value = $body[$flag];
            if ($value === false || $value === 0 || (is_string($value) && in_array(strtolower(trim($value)), ['false', '0', 'error', 'failed'], true))) {
                return true;
            }
        }

        foreach ([$body['error'] ?? null, data_get($body, 'data.error')] as $error) {
            if ((is_string($error) && trim($error) !== '') || (is_array($error) && $error !== [])) {
                return true;
            }
        }

        return false;
    }

    private function scrub(string $text, string $code): string
    {
        return mb_substr(str_replace([$code, (string) $this->settings->password], '***', $text), 0, 300);
    }
}
