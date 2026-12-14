<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class ContactEmailVerification
{
    public function __construct(private ContactSpamProtection $protection) {}

    public function send(Request $request, array $validated): void
    {
        $email = $this->protection->validateSender($request, $validated);
        if (blank($email)) {
            $this->reject('Geçerli bir e-posta adresi gerekli.');
        }

        // Limit requests before contacting the CAPTCHA service, and limit mail per recipient.
        $ipKey = 'contact-code:ip:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::hit($ipKey, 3600) > 10) {
            $this->reject('Çok fazla kod isteği gönderdin. Daha sonra tekrar dene.');
        }

        $this->protection->verifyTurnstile($request);

        $emailHash = hash('sha256', $email);
        if (RateLimiter::hit('contact-code:cooldown:'.$emailHash, 60) > 1) {
            $this->reject('Yeni kod istemeden önce 60 saniye bekle.');
        }
        if (RateLimiter::hit('contact-code:email:'.$emailHash, 3600) > 3) {
            $this->reject('Bu e-posta adresi için kod gönderme sınırına ulaşıldı.');
        }

        $key = $this->key($request, $email);
        try {
            Cache::lock($key.':lock', 120)->block(3, function () use ($key, $email): void {
                $code = (string) random_int(100000, 999999);
                try {
                    Mail::send(['html' => 'emails.code', 'text' => 'emails.code-text'], [
                        'code' => $code,
                        'heading' => 'İletişim formu doğrulama kodun',
                        'lead' => 'Mesajını gönderebilmemiz için e-posta adresini doğrulaman gerekiyor. Aşağıdaki kodu iletişim formuna yaz.',
                        'eyebrow' => 'İletişim formu',
                        'expiresText' => '10 dakika geçerli',
                    ], fn ($mail) => $mail->to($email)->subject('Ografi – E-posta doğrulama kodu'));
                } catch (Throwable $exception) {
                    // Never report a mail exception that may include the verification code.
                    $this->reject('Doğrulama e-postası gönderilemedi. Lütfen daha sonra tekrar dene.');
                }

                Cache::put($key, [
                    'hash' => $this->digest($key, $code),
                    'attempts' => 0,
                    'expires' => now()->timestamp + 600,
                ], 600);
            });
        } catch (LockTimeoutException $exception) {
            $this->reject('Bir kod işlemi devam ediyor. Lütfen tekrar dene.');
        }
    }

    public function verify(Request $request, array $validated): void
    {
        $email = $this->protection->validateSender($request, $validated);
        $key = $this->key($request, $email);

        try {
            Cache::lock($key.':lock', 120)->block(3, function () use ($key, $validated): void {
                $record = Cache::get($key);
                $remaining = is_array($record) ? (int) $record['expires'] - now()->timestamp : 0;
                if ($remaining <= 0 || empty($record['hash'])) {
                    $this->reject('Geçerli bir doğrulama kodu yok. Yeni kod iste.');
                }
                if (! hash_equals($record['hash'], $this->digest($key, (string) ($validated['verification_code'] ?? '')))) {
                    $record['attempts']++;
                    if ($record['attempts'] >= 5) {
                        Cache::forget($key);
                        $this->reject('Çok fazla yanlış kod girdin. Yeni kod iste.');
                    }
                    Cache::put($key, $record, $remaining);
                    $this->reject('Doğrulama kodu yanlış.');
                }

                // Consume the code now; the verified session/email can submit once within 10 minutes.
                Cache::put($key, ['verified' => true, 'expires' => now()->timestamp + 600], 600);
            });
        } catch (LockTimeoutException $exception) {
            $this->reject('Bir kod işlemi devam ediyor. Lütfen tekrar dene.');
        }
    }

    public function requiresCode(Request $request): bool
    {
        return ! ($request->user()?->hasVerifiedEmail() ?? false);
    }

    public function consume(Request $request, array $validated, Closure $beforeConsume): void
    {
        $email = $this->protection->validateSender($request, $validated);
        if (! $this->requiresCode($request)) {
            $beforeConsume();
            return;
        }
        $key = $this->key($request, $email);

        try {
            Cache::lock($key.':lock', 120)->block(3, function () use ($key, $beforeConsume): void {
                $record = Cache::get($key);
                if (!is_array($record) || empty($record['verified']) || (int) $record['expires'] <= now()->timestamp) {
                    $this->reject('Önce e-posta adresini doğrula. Süren dolduysa yeni kod iste.');
                }
                // Preserve verification if a separate form security check fails.
                $beforeConsume();
                Cache::forget($key);
            });
        } catch (LockTimeoutException $exception) {
            $this->reject('Bir kod işlemi devam ediyor. Lütfen tekrar dene.');
        }
    }

    private function currentRecord(Request $request, string $email): ?array
    {
        $email = mb_strtolower(trim($email));
        if ($email === '') return null;
        $record = Cache::get($this->key($request, $email));
        return is_array($record) && (int) $record['expires'] > now()->timestamp ? $record : null;
    }

    public function hasPendingCode(Request $request, string $email): bool
    {
        return !empty($this->currentRecord($request, $email)['hash']);
    }

    public function isVerified(Request $request, string $email): bool
    {
        return !empty($this->currentRecord($request, $email)['verified']);
    }
    
    private function key(Request $request, string $email): string
    {
        return 'contact-verification:'.hash('sha256', $request->session()->getId().'|'.($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$email);
    }

    private function digest(string $key, string $code): string
    {
        return hash_hmac('sha256', $key.'|'.$code, (string) config('app.key'));
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['verification_code' => $message]);
    }
}
