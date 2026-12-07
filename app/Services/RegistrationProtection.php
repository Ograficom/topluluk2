<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

final class RegistrationProtection
{
    private const DISPOSABLE = [
        'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'sharklasers.com',
        'grr.la', 'yopmail.com', 'yopmail.fr', 'tempmail.com', 'temp-mail.org',
        '10minutemail.com', '10minutemail.net', 'throwawaymail.com', 'getnada.com',
        'dispostable.com', 'maildrop.cc', 'trashmail.com', 'fakeinbox.com',
    ];

    public function email(string $email): void
    {
        $domain = mb_strtolower(rtrim(substr(strrchr($email, '@') ?: '', 1), '.'));
        $extra = array_map(fn ($value) => mb_strtolower(trim($value)), explode(',', (string) config('registration.extra_blocked_domains')));
        foreach (array_filter(array_merge(self::DISPOSABLE, $extra)) as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.'.$blocked)) {
                $this->reject('email', 'Geçici e-posta adresleriyle hesap oluşturulamaz.', 'disposable_email');
            }
        }
    }

    public function start(Request $request, string $email): void
    {
        $ip = hash('sha256', (string) $request->ip());
        if (RateLimiter::hit('signup:requests:'.$ip, 3600) > (int) config('registration.requests_per_hour', 8)) {
            $this->reject('email', 'Çok fazla kayıt isteği. Daha sonra tekrar dene.', 'request_limit');
        }
        if ($request->filled('company_website')) {
            $this->reject('email', 'Kayıt güvenlik kontrolünden geçemedi.', 'honeypot');
        }
        $this->email($email);
        $this->turnstile($request);
        $emailKey = hash('sha256', mb_strtolower($email));
        if (RateLimiter::tooManyAttempts('signup:email:'.$emailKey, 3)) {
            $this->reject('email', 'Bu e-posta için kod gönderme sınırına ulaşıldı.', 'email_limit');
        }
        if (RateLimiter::hit('signup:cooldown:'.$emailKey, 60) > 1) {
            $this->reject('email', 'Yeni kod istemeden önce 60 saniye bekle.', 'email_cooldown');
        }
        if (RateLimiter::hit('signup:email:'.$emailKey, 3600) > 3) {
            $this->reject('email', 'Bu e-posta için kod gönderme sınırına ulaşıldı.', 'email_limit');
        }
    }

    // Reserve a bounded creation slot before inserting a new account.
    // Existing sign-ins do not consume these limits, including social sign-ins.
    public function reserveAccount(Request $request): void
    {
        $ip = hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts('signup:created-hour:'.$ip, (int) config('registration.accounts_per_hour', 5))
            || RateLimiter::tooManyAttempts('signup:created-day:'.$ip, (int) config('registration.accounts_per_day', 15))) {
            $this->reject('email', 'Bu bağlantıdan çok fazla hesap oluşturuldu. Daha sonra tekrar dene.', 'creation_limit');
        }
        if (RateLimiter::hit('signup:created-hour:'.$ip, 3600) > (int) config('registration.accounts_per_hour', 5)
            || RateLimiter::hit('signup:created-day:'.$ip, 86400) > (int) config('registration.accounts_per_day', 15)) {
            $this->reject('email', 'Bu bağlantıdan çok fazla hesap oluşturuldu. Daha sonra tekrar dene.', 'creation_limit');
        }
    }

    private function turnstile(Request $request): void
    {
        $site = config('services.turnstile.site_key');
        $secret = config('services.turnstile.secret_key');
        if (blank($site) && blank($secret) && !config('registration.require_turnstile')) return;
        $token = $request->input('cf-turnstile-response');
        if (blank($site) || blank($secret) || !is_string($token) || trim($token) === '' || strlen($token) > 2048) {
            $this->reject('captcha', 'Güvenlik doğrulamasını tamamla. Açılmıyorsa daha sonra tekrar dene.', 'captcha_missing');
        }
        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', ['secret' => $secret, 'response' => $token]);
        } catch (Throwable) {
            $this->reject('captcha', 'Güvenlik doğrulaması kullanılamıyor. Tekrar dene.', 'captcha_unavailable');
        }
        if (!$response->successful() || $response->json('success') !== true
            || $response->json('action') !== 'signup'
            || $response->json('hostname') !== config('services.turnstile.hostname')) {
            $this->reject('captcha', 'Güvenlik doğrulaması başarısız. Tekrar dene.', 'captcha_invalid');
        }
    }

    private function reject(string $field, string $message, string $reason): never
    {
        Log::notice('Registration protection rejected request', ['reason' => $reason]);
        throw ValidationException::withMessages([$field => $message]);
    }
}
