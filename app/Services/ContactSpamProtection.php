<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class ContactSpamProtection
{
    public function validateSubmission(Request $request, array $validated): void
    {
        $email = $this->validateSender($request, $validated);
        $ip = (string) $request->ip();

        // Use Laravel's resolved IP, never a client-supplied forwarding header.
        $ipKey = 'contact:ip:'.hash('sha256', $ip);
        if (RateLimiter::hit($ipKey, 600) > 3) {
            $this->reject('Çok fazla mesaj gönderdin. Lütfen 10 dakika sonra tekrar dene.');
        }

        $this->verifyTurnstile($request);

        $emailKey = 'contact:email:'.hash('sha256', $email);
        if (RateLimiter::hit($emailKey, 3600) > 3) {
            $this->reject('Bu e-posta adresi için mesaj sınırına ulaşıldı. Lütfen daha sonra tekrar dene.');
        }

        // The sender is deliberately omitted to catch identical campaigns across addresses.
        // Normalize case and whitespace without stripping meaningful punctuation.
        $body = preg_replace('/\s+/u', ' ', mb_strtolower(trim($validated['message'])));
        $fingerprint = hash('sha256', (string) $body);
        if (! Cache::add('contact:duplicate:'.$fingerprint, true, 900)) {
            $this->reject('Bu mesaj kısa süre önce gönderildi. Lütfen tekrar göndermeden önce bekle.');
        }
    }

    public function validateSender(Request $request, array $validated): string
    {
        $ip = (string) $request->ip();
        $email = mb_strtolower(trim((string) ($request->user()?->email ?? $validated['email'] ?? '')));

        // Never accept the site's own mailboxes as a contact sender.
        if (preg_match('/@(?:[a-z0-9-]+\.)*ografi\.com\.?$/iD', $email)) {
            throw ValidationException::withMessages([
                $request->user() ? 'contact_security' : 'email' => 'Ografi alan adına ait e-posta adresleri bu formda kullanılamaz. Başka bir e-posta adresi kullan.',
            ]);
        }

        if ($request->filled('company_website')
            || in_array($ip, $this->configuredList('blocked_ips'), true)
            || in_array($email, $this->configuredList('blocked_emails'), true)) {
            $this->reject('Mesaj güvenlik kontrolünden geçemedi.');
        }

        return $email;
    }

    public function verifyTurnstile(Request $request): void
    {
        $siteKey = config('services.turnstile.site_key');
        $secret = config('services.turnstile.secret_key');

        // No keys: local protections still operate. Partial configuration must not bypass verification.
        if (blank($siteKey) && blank($secret)) {
            return;
        }

        $token = $request->input('cf-turnstile-response');
        if (blank($siteKey) || blank($secret) || ! is_string($token) || trim($token) === '' || strlen($token) > 2048) {
            $this->reject('Güvenlik doğrulamasını tamamlayıp tekrar dene.');
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (Throwable $exception) {
            // Do not log HTTP request bodies containing the private key.
            $this->reject('Güvenlik doğrulaması şu anda kullanılamıyor. Lütfen tekrar dene.');
        }

        if (! $response->successful()
            || $response->json('success') !== true
            || $response->json('action') !== 'contact'
            || $response->json('hostname') !== config('services.turnstile.hostname')) {
            $this->reject('Güvenlik doğrulaması başarısız oldu. Lütfen tekrar dene.');
        }
    }

    public function isSuspicious(array $validated): bool
    {
        // Quarantine link-heavy messages, not ordinary single-link bug reports.
        $text = $validated['subject'].' '.$validated['message'];
        return preg_match_all('~(?:https?://|www\.)[^\s<>]+~iu', $text) >= 4;
    }

    private function configuredList(string $key): array
    {
        return array_values(array_filter(array_map(
            static fn (string $value): string => mb_strtolower(trim($value)),
            explode(',', (string) config('services.contact_spam.'.$key, ''))
        )));
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['contact_security' => $message]);
    }
}
