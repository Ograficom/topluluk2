<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SocialAuthController extends Controller
{

    public function linkRedirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'yandex'], true), 404);

        $settings = SiteSetting::current();
        $enabled = $provider === 'google'
            ? $settings?->isGoogleLoginEnabled()
            : $settings?->isYandexLoginEnabled();

        if (! $enabled) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Bu bağlantı yöntemi şu anda kullanılamıyor.']);
        }

        $state = Str::random(48);
        $request->session()->put('oauth_link_state_'.$provider, $state);

        $query = [
            'client_id' => $provider === 'google' ? $settings->google_client_id : $settings->yandex_client_id,
            'redirect_uri' => route('oauth.callback', ['provider' => $provider]),
            'response_type' => 'code',
            'state' => $state,
        ];

        if ($provider === 'google') {
            $query['scope'] = 'openid email profile';
            $query['prompt'] = 'select_account';

            return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($query));
        }

        $query['scope'] = 'login:email login:info';

        return redirect()->away('https://oauth.yandex.com/authorize?'.http_build_query($query));
    }

    public function linkCallback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'yandex'], true), 404);

        $settings = SiteSetting::current();
        $enabled = $provider === 'google'
            ? $settings?->isGoogleLoginEnabled()
            : $settings?->isYandexLoginEnabled();

        $expectedState = (string) $request->session()->pull('oauth_link_state_'.$provider);
        $receivedState = (string) $request->query('state');

        if (! $enabled || $expectedState === '' || $receivedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Sosyal hesap bağlantısı doğrulanamadı. Lütfen tekrar deneyin.']);
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Hesap bağlama işlemi iptal edildi.']);
        }

        try {
            $token = Http::asForm()->acceptJson()->post(
                $provider === 'google' ? 'https://oauth2.googleapis.com/token' : 'https://oauth.yandex.com/token',
                [
                    'grant_type' => 'authorization_code',
                    'code' => $request->query('code'),
                    'client_id' => $provider === 'google' ? $settings->google_client_id : $settings->yandex_client_id,
                    'client_secret' => $provider === 'google' ? $settings->google_client_secret : $settings->yandex_client_secret,
                    'redirect_uri' => route('oauth.link.callback', ['provider' => $provider]),
                ],
            )->throw()->json();

            $profileRequest = $provider === 'google'
                ? Http::withToken($token['access_token'] ?? '')
                : Http::withHeaders(['Authorization' => 'OAuth '.($token['access_token'] ?? '')]);

            $profile = $profileRequest->acceptJson()->get(
                $provider === 'google'
                    ? 'https://openidconnect.googleapis.com/v1/userinfo'
                    : 'https://login.yandex.ru/info?format=json'
            )->throw()->json();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Sağlayıcıdan hesap bilgileri alınamadı. Daha sonra tekrar deneyin.']);
        }

        $providerUserId = $provider === 'google' ? ($profile['sub'] ?? null) : ($profile['id'] ?? null);
        $providerEmail = $provider === 'google'
            ? (($profile['email_verified'] ?? false) ? ($profile['email'] ?? null) : null)
            : ($profile['default_email'] ?? null);
        $providerAvatarUrl = $provider === 'google'
            ? ($profile['picture'] ?? null)
            : (filled($profile['default_avatar_id'] ?? null)
                ? 'https://avatars.yandex.net/get-yapic/'.$profile['default_avatar_id'].'/islands-200'
                : null);

        if (! filled($providerUserId)) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Sağlayıcı geçerli bir hesap kimliği döndürmedi.']);
        }

        $existing = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $providerUserId)
            ->first();

        if ($existing && $existing->user_id !== $request->user()->id) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Bu sosyal hesap başka bir OgraFi hesabına bağlı.']);
        }

        $alreadyLinked = $request->user()->socialAccounts()->where('provider', $provider)->first();
        if ($alreadyLinked && (string) $alreadyLinked->provider_user_id !== (string) $providerUserId) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Önce mevcut '.$provider.' bağlantısını kaldırın.']);
        }

        if (! $existing) {
            SocialAccount::create([
                'user_id' => $request->user()->id,
                'provider' => $provider,
                'provider_user_id' => (string) $providerUserId,
                'provider_email' => $providerEmail,
                'provider_avatar_url' => $providerAvatarUrl,
            ]);
        } else {
            $existing->forceFill([
                'provider_email' => $providerEmail,
                'provider_avatar_url' => $providerAvatarUrl,
            ])->save();
        }

        return redirect()->route('settings.edit', ['tab' => 'security'])
            ->with('activeTab', 'security')
            ->with('status', ucfirst($provider).' hesabınız OgraFi hesabınıza bağlandı.');
    }

    public function unlink(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'yandex'], true), 404);

        $account = $request->user()->socialAccounts()->where('provider', $provider)->first();

        if (! $account) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->with('status', 'Bu sağlayıcıya bağlı bir hesap bulunmuyor.');
        }

        $account->delete();

        return redirect()->route('settings.edit', ['tab' => 'security'])
            ->with('activeTab', 'security')
            ->with('status', ucfirst($provider).' bağlantısı kaldırıldı.');
    }

    public function accountRedirect(Request $request, string $provider): RedirectResponse
    {
        $response = $this->redirect($request, $provider);
        if ($request->session()->has('oauth_state_'.$provider)) {
            $request->session()->put('oauth_add_account_'.$provider, $request->user()->id);
        }
        return $response;
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'yandex'], true), 404);

        $settings = SiteSetting::current();
        $enabled = $provider === 'google'
            ? $settings?->isGoogleLoginEnabled()
            : $settings?->isYandexLoginEnabled();

        if (! $enabled) {
            return redirect()->route('login')->withErrors(['social' => 'Bu giriş yöntemi şu anda kullanılamıyor.']);
        }

        $state = Str::random(48);
        $request->session()->put('oauth_state_'.$provider, $state);
        $query = [
            'client_id' => $provider === 'google' ? $settings->google_client_id : $settings->yandex_client_id,
            'redirect_uri' => route('oauth.callback', ['provider' => $provider]),
            'response_type' => 'code',
            'state' => $state,
        ];

        if ($provider === 'google') {
            $query['scope'] = 'openid email profile';
            $query['prompt'] = 'select_account';

            return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($query));
        }

        $query['scope'] = 'login:email login:info';

        return redirect()->away('https://oauth.yandex.com/authorize?'.http_build_query($query));
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if ($request->session()->has('oauth_link_state_'.$provider)) {
            return $this->linkCallback($request, $provider);
        }

        abort_unless(in_array($provider, ['google', 'yandex'], true), 404);

        $addingUser = $request->session()->pull('oauth_add_account_'.$provider);
        $expectedState = (string) $request->session()->pull('oauth_state_'.$provider);
        $receivedState = (string) $request->query('state');

        if ($expectedState === '' || $receivedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect()->route('login')->withErrors(['social' => 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.']);
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('login')->withErrors(['social' => 'Giriş işlemi iptal edildi veya sağlayıcı tarafından reddedildi.']);
        }

        $settings = SiteSetting::current();
        $enabled = $provider === 'google'
            ? $settings?->isGoogleLoginEnabled()
            : $settings?->isYandexLoginEnabled();

        if (! $enabled) {
            return redirect()->route('login')->withErrors(['social' => 'Bu giriş yöntemi şu anda devre dışı.']);
        }

        $clientId = $provider === 'google' ? $settings->google_client_id : $settings->yandex_client_id;
        $clientSecret = $provider === 'google' ? $settings->google_client_secret : $settings->yandex_client_secret;

        try {
            $token = Http::asForm()->acceptJson()->post(
                $provider === 'google' ? 'https://oauth2.googleapis.com/token' : 'https://oauth.yandex.com/token',
                [
                    'grant_type' => 'authorization_code',
                    'code' => $request->query('code'),
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => route('oauth.callback', ['provider' => $provider]),
                ],
            )->throw()->json();

            $profileRequest = $provider === 'google'
                ? Http::withToken($token['access_token'] ?? '')
                : Http::withHeaders(['Authorization' => 'OAuth '.($token['access_token'] ?? '')]);

            $profile = $profileRequest
                ->acceptJson()
                ->get($provider === 'google'
                    ? 'https://openidconnect.googleapis.com/v1/userinfo'
                    : 'https://login.yandex.ru/info?format=json')
                ->throw()
                ->json();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors(['social' => 'Kimlik sağlayıcısından kullanıcı bilgileri alınamadı. Daha sonra tekrar deneyin.']);
        }

        $identity = $provider === 'google'
            ? [
                'id' => $profile['sub'] ?? null,
                'email' => ($profile['email_verified'] ?? false) ? ($profile['email'] ?? null) : null,
                'name' => $profile['name'] ?? $profile['given_name'] ?? null,
                'username' => $profile['email'] ?? null,
                'avatar' => $profile['picture'] ?? null,
            ]
            : [
                'id' => $profile['id'] ?? null,
                'email' => $profile['default_email'] ?? null,
                'name' => $profile['display_name'] ?? $profile['real_name'] ?? $profile['login'] ?? null,
                'username' => $profile['login'] ?? null,
                'avatar' => filled($profile['default_avatar_id'] ?? null)
                    ? 'https://avatars.yandex.net/get-yapic/'.$profile['default_avatar_id'].'/islands-200'
                    : null,
            ];

        if (! filled($identity['id']) || ! filled($identity['email']) || ! filter_var($identity['email'], FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('login')->withErrors(['social' => 'Sağlayıcı doğrulanmış bir e-posta adresi döndürmedi. E-posta ile kayıt olup tekrar deneyin.']);
        }

        if ($addingUser !== null) {
            abort_unless($request->user() && (int) $request->user()->id === (int) $addingUser, 403);
            $social = SocialAccount::query()->where('provider', $provider)->where('provider_user_id', (string) $identity['id'])->first();
            if (! $social || ! $social->user) {
                return redirect()->route('accounts.login')->withErrors(['social' => 'Bu sosyal hesap henüz bir Ografi hesabına bağlı değil. Önce ilgili hesabın güvenlik ayarlarından bağlantı kur.']);
            }
            return app(AuthController::class)->completeSocialAccount($request, $social->user);
        }
        return $this->finishLogin($request, $provider, $identity);
    }

    public function oneTapChallenge(Request $request): \Illuminate\Http\JsonResponse
    {
        abort_unless(SiteSetting::current()?->isGoogleLoginEnabled(), 404);
        $nonce = Str::random(64);
        $request->session()->put('google_one_tap_nonce', $nonce);
        $request->session()->put('google_one_tap_expires', now()->addMinutes(10)->timestamp);
        return response()->json(['nonce' => $nonce])->header('Cache-Control', 'no-store, private');
    }

    public function oneTap(Request $request): RedirectResponse
    {
        $settings = SiteSetting::current();
        abort_unless($settings?->isGoogleLoginEnabled(), 404);
        $validated = $request->validate(['credential' => ['required','string','max:12000']]);
        $nonce = $request->session()->pull('google_one_tap_nonce');
        $expires = $request->session()->pull('google_one_tap_expires');
        if (! is_string($nonce) || (int) $expires < time()) {
            return redirect()->route('login')->withErrors(['social'=>'Google giriş oturumu sona erdi. Tekrar dene.']);
        }
        try {
            $profile = app(\App\Support\GoogleIdentityToken::class)->verify($validated['credential'], $settings->google_client_id, $nonce);
        } catch (Throwable $exception) {
            return redirect()->route('login')->withErrors(['social'=>'Google kimliği doğrulanamadı. Normal Google girişini kullanabilirsin.']);
        }
        $identity = [
            'id'=>$profile['sub'], 'email'=>$profile['email'],
            'name'=>$profile['name'] ?? null, 'username'=>$profile['email'],
            'avatar'=>$profile['picture'] ?? null,
        ];
        // Do not automatically attach an unlinked third-party email to an existing account.
        $linked = SocialAccount::query()->where('provider','google')->where('provider_user_id',$identity['id'])->exists();
        if (! $linked && User::query()->where('email',$identity['email'])->exists()) {
            return redirect()->route('login')->withErrors(['social'=>'Bu e-posta ile mevcut hesabın var. Önce giriş yap ve güvenlik ayarlarından Google hesabını bağla.']);
        }
        return $this->finishLogin($request, 'google', $identity, false);
    }

    private function finishLogin(Request $request, string $provider, array $identity, bool $allowEmailLink = true): RedirectResponse
    {
        $social = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $identity['id'])
            ->first();

        $createdNewUser = false;

        if ($social) {
            $user = $social->user;
        } else {
            $user = User::query()->where('email', $identity['email'])->first();

            if ($user && ! $allowEmailLink) {
                return redirect()->route('login')->withErrors(['social'=>'Önce mevcut hesabına giriş yapıp Google hesabını bağla.']);
            }

            if (! $user) {
                try {
                    $protection = app(\App\Services\RegistrationProtection::class);
                    $protection->email($identity['email']);
                    $protection->reserveAccount($request);
                } catch (\Illuminate\Validation\ValidationException $exception) {
                    return redirect()->route('login')->withErrors(['social' => $exception->validator->errors()->first()]);
                }
                $usernameNumber = 1;

                do {
                    $username = 'user'.$usernameNumber;
                    $usernameNumber++;
                } while (User::query()->where('username', $username)->exists());

                $user = User::create([
                    'name' => filled($identity['name']) ? $identity['name'] : 'OgraFi kullanıcısı',
                    'username' => $username,
                    'email' => $identity['email'],
                    'email_verified_at' => now(),
                    'password' => Str::random(64),
                    'verification_status' => 'unverified',
                ]);
                $createdNewUser = true;
            }

            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => (string) $identity['id'],
                'provider_email' => $identity['email'],
                'provider_avatar_url' => $identity['avatar'],
            ]);
        }

        if ($social) {
            $social->forceFill([
                'provider_email' => $identity['email'],
                'provider_avatar_url' => $identity['avatar'],
            ])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($createdNewUser) {
            app(\App\Services\GoogleAnalyticsMeasurement::class)->record($request, 'sign_up');
            return redirect()->route('settings.edit', ['tab' => 'profile', 'choose_username' => 1])
                ->with('status', 'Hesabın oluşturuldu. Profilinde kullanacağın kullanıcı adını şimdi kendin belirle.');
        }

        return redirect()->intended(route('posts.index'));
    }
}
