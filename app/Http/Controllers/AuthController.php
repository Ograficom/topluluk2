<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserNotificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View { return view('auth.register'); }

    public function checkUsername(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:30'],
        ]);

        $available = ! User::query()
            ->where('username', $validated['username'])
            ->exists();

        return response()->json([
            'available' => $available,
            'message' => $available ? 'Kullanıcı adı kullanılabilir.' : 'Bu kullanıcı adı zaten alınmış.',
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'agree_rules' => ['accepted'],
        ]);

        app(\App\Services\PendingRegistration::class)->start($request, $validated);

        return redirect()->route('register.confirm');
    }

    public function showRegistrationConfirmation(Request $request): View|RedirectResponse
    {
        $email = app(\App\Services\PendingRegistration::class)->pendingEmail($request);
        if (!$email) return redirect()->route('register')->withErrors(['email' => 'Yeni bir kayıt kodu iste.']);

        return view('auth.register-confirm', compact('email'));
    }

    public function confirmRegistration(Request $request): RedirectResponse
    {
        $data = $request->validate(['verification_code' => ['required', 'string', 'regex:/^[0-9]{6}$/D']]);
        $user = app(\App\Services\PendingRegistration::class)->confirm($request, $data['verification_code']);
        app(\App\Services\GoogleAnalyticsMeasurement::class)->record($request, 'sign_up');
        event(new Registered($user));
        event(new \Illuminate\Auth\Events\Verified($user));
        \App\Mail\WelcomeMail::sendAfterResponse($user);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('posts.index')->with('status', 'E-posta adresin doğrulandı. OgraFi hesabın oluşturuldu.');
    }

    public function showLogin(): View { return view('auth.login'); }

    private function accountStamp(User $user): string
    {
        return hash_hmac('sha256', json_encode([$user->getAuthPassword(), $user->two_factor_confirmed_at?->getTimestamp(), $user->two_factor_secret, $user->getRememberToken()]), (string) config('app.key'));
    }

    private function savedAccounts(Request $request): array
    {
        $saved = $request->session()->get('ografi_accounts', []);
        $current = $request->user();
        $accounts = [];
        foreach ($saved as $id => $stamp) {
            $user = User::query()->find($id);
            if ($user && $user->hasVerifiedEmail() && is_string($stamp) && hash_equals($this->accountStamp($user), $stamp)) {
                $accounts[$user->id] = $stamp;
            }
        }
        if ($current && $current->hasVerifiedEmail()) {
            $accounts[$current->id] = $this->accountStamp($current);
        }
        return $accounts;
    }

    public function otherAccountAvatar(Request $request): \Illuminate\Http\JsonResponse
    {
        $avatar = null;
        $accountId = null;
        try {
            if ($request->user() && $request->hasSession()) {
                foreach (array_reverse(array_keys($this->savedAccounts($request))) as $id) {
                    if ((int) $id !== (int) $request->user()->id) {
                        $profile = User::query()->find($id);
                        $avatar = $profile?->avatarUrl();
                        $accountId = $profile?->id;
                        break;
                    }
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json(['avatar' => $avatar, 'account_id' => $accountId])->header('Cache-Control', 'private, no-store');
    }

    private function activateAccount(Request $request, User $user, array $accounts): RedirectResponse
    {
        // Clear account-specific state without destroying the session before the guard logs in.
        $session = $request->session();
        $session->flush();
        Auth::guard('web')->login($user, false);
        $session->regenerateToken();
        $accounts[$user->id] = $this->accountStamp($user);
        $session->put('ografi_accounts', $accounts);
        // A persistent cookie for the previous user must not restore that identity.
        \Illuminate\Support\Facades\Cookie::queue(
            \Illuminate\Support\Facades\Cookie::forget(Auth::guard('web')->getRecallerName())
        );
        return redirect()->route('posts.index');
    }

    public function addAccount(Request $request): RedirectResponse
    {
        $data = $request->validate(['login_name' => 'required|string|max:255', 'password' => 'required|string', 'code' => 'nullable|string|max:20']);
        $accounts = $this->savedAccounts($request);
        $key = 'login:'.mb_strtolower($data['login_name']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['login_name' => 'Çok fazla deneme. Bir dakika sonra tekrar deneyin.'])->onlyInput('login_name');
        }
        $user = User::query()->where('email', $data['login_name'])->orWhere('username', $data['login_name'])->first();
        if (! $user || ! \Illuminate\Support\Facades\Hash::check($data['password'], $user->getAuthPassword())) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['login_name' => 'Giriş bilgileri eşleşmiyor.'])->onlyInput('login_name');
        }
        if (! $user->hasVerifiedEmail()) {
            return back()->withErrors(['login_name' => 'Önce hesabının e-posta adresini doğrula.'])->onlyInput('login_name');
        }
        if (! isset($accounts[$user->id]) && count($accounts) >= 2) {
            return back()->withErrors(['login_name' => 'En fazla iki hesap ekleyebilirsin.'])->onlyInput('login_name');
        }
        if ($user->two_factor_confirmed_at && ! $this->consumeTwoFactorCode($user, $data['code'] ?? '')) {
            if (! empty($data['code'])) RateLimiter::hit($key, 60);
            return back()->with('account_two_factor_required', true)->withErrors(['code' => 'İki aşamalı doğrulama kodunu gir.'])->onlyInput('login_name');
        }
        RateLimiter::clear($key);
        return $this->activateAccount($request, $user, $accounts);
    }

    public function completeSocialAccount(Request $request, User $user): RedirectResponse
    {
        $accounts = $this->savedAccounts($request);
        if (! $user->hasVerifiedEmail() || $user->two_factor_confirmed_at) {
            return redirect()->route('accounts.login')->withErrors(['social' => 'Bu hesabı eklemek için şifre ve varsa iki aşamalı doğrulama kodunu kullan.']);
        }
        if (! isset($accounts[$user->id]) && count($accounts) >= 2) {
            return redirect()->route('accounts.login')->withErrors(['social' => 'En fazla iki hesap ekleyebilirsin.']);
        }
        return $this->activateAccount($request, $user, $accounts);
    }

    public function switchAccount(Request $request): RedirectResponse
    {
        $data = $request->validate(['account_id' => 'required|integer']);
        $accounts = $this->savedAccounts($request);
        abort_unless(isset($accounts[$data['account_id']]), 403);
        $user = User::query()->findOrFail($data['account_id']);
        return $this->activateAccount($request, $user, $accounts);
    }

    public function removeAccount(Request $request): RedirectResponse
    {
        $data = $request->validate(['account_id' => 'required|integer']);
        $accounts = $this->savedAccounts($request);
        abort_if((int) $data['account_id'] === (int) $request->user()->id, 422);
        unset($accounts[$data['account_id']]);
        $request->session()->put('ografi_accounts', $accounts);
        return redirect()->route('accounts.login');
    }

    public function showAccountLogin(Request $request): View
    {
        $accounts = $this->savedAccounts($request);
        $request->session()->put('ografi_accounts', $accounts);
        return view('auth.login', ['accountLogin' => true, 'savedProfiles' => User::query()->whereIn('id', array_keys($accounts))->get()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login_name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $key = mb_strtolower($validated['login_name']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts('login:'.$key, 5)) {
            return back()->withErrors(['login_name' => 'Çok fazla giriş denemesi yapıldı. Lütfen bir dakika sonra tekrar deneyin.'])->onlyInput('login_name');
        }

        $user = User::query()->where('email', $validated['login_name'])->orWhere('username', $validated['login_name'])->first();
        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $validated['password']], $request->boolean('remember'))) {
            RateLimiter::hit('login:'.$key, 60);
            return back()->withErrors(['login_name' => 'Giriş bilgileri eşleşmiyor.'])->onlyInput('login_name');
        }

        RateLimiter::clear('login:'.$key);
        if ($user->two_factor_confirmed_at) {
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->put([
                'two_factor_login_user_id' => $user->id,
                'two_factor_login_remember' => $request->boolean('remember'),
                'two_factor_login_started_at' => now()->timestamp,
            ]);
            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Hesabın açık. E-posta adresini doğrulayana veya yönetici onaylayana kadar doğrulama ekranında kalacaksın.');
        }

        UserNotificationService::send(
            $user,
            'security',
            'Yeni hesap girişi',
            'OgraFi hesabına yeni bir oturum açıldı.',
            route('settings.edit', ['tab' => 'security']),
        );

        return redirect()->intended(route('posts.index'));
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor_login_user_id')) return redirect()->route('login');
        if (now()->timestamp - (int) $request->session()->get('two_factor_login_started_at', 0) > 600) {
            $request->session()->forget(['two_factor_login_user_id', 'two_factor_login_remember', 'two_factor_login_started_at']);
            return redirect()->route('login')->withErrors(['login_name' => 'Doğrulama oturumunun süresi doldu. Yeniden giriş yapın.']);
        }
        return view('auth.two-factor-challenge');
    }

    public function verifyTwoFactorChallenge(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $userId = $request->session()->get('two_factor_login_user_id');
        if (! $userId || now()->timestamp - (int) $request->session()->get('two_factor_login_started_at', 0) > 600) {
            $request->session()->forget(['two_factor_login_user_id', 'two_factor_login_remember', 'two_factor_login_started_at']);
            return redirect()->route('login')->withErrors(['login_name' => 'Doğrulama oturumunun süresi doldu. Yeniden giriş yapın.']);
        }

        $user = User::query()->find($userId);
        if (! $user || ! $user->two_factor_confirmed_at || ! $this->consumeTwoFactorCode($user, $validated['code'])) {
            return back()->withErrors(['code' => 'Doğrulama kodu geçersiz.']);
        }

        $remember = (bool) $request->session()->get('two_factor_login_remember');
        $request->session()->forget(['two_factor_login_user_id', 'two_factor_login_remember', 'two_factor_login_started_at']);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        UserNotificationService::send(
            $user,
            'security',
            'Yeni hesap girişi',
            'İki aşamalı doğrulama tamamlandı ve hesabına giriş yapıldı.',
            route('settings.edit', ['tab' => 'security']),
        );

        return redirect()->intended(route('posts.index'));
    }

    private function consumeTwoFactorCode(User $user, string $code): bool
    {
        if ($user->two_factor_secret && \App\Support\Totp::verify($user->two_factor_secret, $code)) return true;
        $codes = $user->two_factor_recovery_codes ?? [];
        $normalized = strtoupper(str_replace([' ', '-'], '', $code));
        foreach ($codes as $index => $recoveryCode) {
            if (hash_equals($recoveryCode, $normalized)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                return true;
            }
        }
        return false;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('posts.index');
    }
}
