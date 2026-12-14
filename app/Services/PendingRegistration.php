<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PendingRegistration
{
    public function __construct(private RegistrationProtection $protection) {}

    private function key(Request $request): string
    {
        return 'signup:pending:'.hash('sha256', $request->session()->getId());
    }

    private function digest(string $key, string $code, string $nonce): string
    {
        return hash_hmac('sha256', $key.'|'.$nonce.'|'.$code, (string) config('app.key'));
    }

    public function start(Request $request, array $data): void
    {
        $this->protection->start($request, $data['email']);
        $key = $this->key($request);
        try {
            Cache::lock($key.':lock', 120)->block(3, function () use ($key, $data): void {
                $code = (string) random_int(100000, 999999);
                $nonce = Str::random(48);
                $record = [
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'nonce' => $nonce, 'hash' => $this->digest($key, $code, $nonce),
                    'attempts' => 0, 'expires' => now()->timestamp + 600,
                ];
                try {
                    Mail::send(['html' => 'emails.code', 'text' => 'emails.code-text'], [
                        'code' => $code,
                        'heading' => 'Hesabını oluşturmak için kodun',
                        'lead' => 'OgraFi’ye hoş geldin! Kaydını tamamlamak için aşağıdaki kodu kayıt sayfasına yaz.',
                        'eyebrow' => 'Kayıt doğrulama',
                        'expiresText' => '10 dakika geçerli',
                    ], fn ($mail) => $mail->to($data['email'])->subject('OgraFi – Kayıt doğrulama kodu'));
                } catch (Throwable) {
                    throw ValidationException::withMessages(['email' => 'Doğrulama e-postası gönderilemedi. Daha sonra tekrar dene.']);
                }
                $record['expires'] = now()->timestamp + 600;
                Cache::put($key, $record, 600);
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['email' => 'Bir kayıt işlemi devam ediyor. Tekrar dene.']);
        }
    }

    public function pendingEmail(Request $request): ?string
    {
        $record = Cache::get($this->key($request));
        return is_array($record) && $record['expires'] > now()->timestamp ? $record['email'] : null;
    }

    public function confirm(Request $request, string $code): User
    {
        $key = $this->key($request);
        try {
            return Cache::lock($key.':lock', 120)->block(3, function () use ($request, $key, $code): User {
                $record = Cache::get($key);
                $remaining = is_array($record) ? $record['expires'] - now()->timestamp : 0;
                if ($remaining <= 0) $this->reject('Kodun süresi doldu. Yeni kayıt kodu iste.');
                if (!hash_equals($record['hash'], $this->digest($key, $code, $record['nonce']))) {
                    if (++$record['attempts'] >= 5) {
                        Cache::forget($key);
                        $this->reject('Çok fazla yanlış kod. Yeniden kayıt ol.');
                    }
                    Cache::put($key, $record, $remaining);
                    $this->reject('Doğrulama kodu yanlış.');
                }

                // Unique constraints still protect against simultaneous registrations.
                if (User::withTrashed()->where('email', $record['email'])->exists()) {
                    Cache::forget($key);
                    $this->reject('E-posta veya hesap bilgileri artık kullanılamıyor. Yeniden kayıt ol.');
                }
                $this->protection->email($record['email']);
                $this->protection->reserveAccount($request);
                // Never derive a public username from the private email address.
                do {
                    $username = 'user'.bin2hex(random_bytes(6));
                } while (User::withTrashed()->where('username', $username)->exists());

                $user = new User([
                    'name' => $username, 'username' => $username,
                    'email' => $record['email'], 'verification_status' => 'unverified',
                ]);
                $user->forceFill(['password' => $record['password'], 'email_verified_at' => now()])->save();
                Cache::forget($key);
                return $user;
            });
        } catch (LockTimeoutException) {
            $this->reject('Bir kayıt işlemi devam ediyor. Tekrar dene.');
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            Cache::forget($key);
            $this->reject('E-posta veya hesap bilgileri artık kullanılamıyor. Yeniden kayıt ol.');
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['verification_code' => $message]);
    }
}
