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
    private const PROVIDERS = ['google', 'yandex', 'facebook'];

    private const PROVIDER_NAMES = ['google' => 'Google', 'yandex' => 'Yandex', 'facebook' => 'Facebook'];

    public function linkRedirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $settings = SiteSetting::current();

        if (! $settings?->isSocialLoginEnabled($provider)) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Bu bağlantı yöntemi şu anda kullanılamıyor.']);
        }

        $state = Str::random(48);
        $request->session()->put('oauth_link_state_'.$provider, $state);

        return redirect()->away($this->authorizeUrl($provider, $settings, $state));
    }

    public function linkCallback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $settings = SiteSetting::current();
        $enabled = (bool) $settings?->isSocialLoginEnabled($provider);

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
            $identity = $this->fetchIdentity($provider, $settings, (string) $request->query('code'));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->withErrors(['social' => 'Sağlayıcıdan hesap bilgileri alınamadı. Daha sonra tekrar deneyin.']);
        }

        $providerUserId = $identity['id'];
        $providerEmail = $identity['email'];
        $providerAvatarUrl = $identity['avatar'];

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
                ->withErrors(['social' => 'Önce mevcut '.self::PROVIDER_NAMES[$provider].' bağlantısını kaldırın.']);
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
            ->with('status', self::PROVIDER_NAMES[$provider].' hesabınız OgraFi hesabınıza bağlandı.');
    }

    public function unlink(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $account = $request->user()->socialAccounts()->where('provider', $provider)->first();

        if (! $account) {
            return redirect()->route('settings.edit', ['tab' => 'security'])
                ->with('activeTab', 'security')
                ->with('status', 'Bu sağlayıcıya bağlı bir hesap bulunmuyor.');
        }

        $account->delete();

        return redirect()->route('settings.edit', ['tab' => 'security'])
            ->with('activeTab', 'security')
            ->with('status', self::PROVIDER_NAMES[$provider].' bağlantısı kaldırıldı.');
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
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $settings = SiteSetting::current();

        if (! $settings?->isSocialLoginEnabled($provider)) {
            return redirect()->route('login')->withErrors(['social' => 'Bu giriş yöntemi şu anda kullanılamıyor.']);
        }

        $state = $this->signedState($provider);
        $request->session()->put('oauth_state_'.$provider, $state);

        return redirect()->away($this->authorizeUrl($provider, $settings, $state));
    }

    /** İmzalı state: nonce.süre.imza. Dönüş başka tarayıcıda açılıp oturum kaybolsa da doğrulanabilir. */
    private function signedState(string $provider): string
    {
        $nonce = Str::random(32);
        $expires = (string) now()->addMinutes(10)->timestamp;

        return $nonce.'.'.$expires.'.'.hash_hmac('sha256', $provider.'|'.$nonce.'|'.$expires, (string) config('app.key'));
    }

    private function validSignedState(string $provider, string $state): bool
    {
        $parts = explode('.', $state);
        if (count($parts) !== 3 || ! ctype_digit($parts[1]) || (int) $parts[1] < time()) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $provider.'|'.$parts[0].'|'.$parts[1], (string) config('app.key')), $parts[2]);
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if ($request->session()->has('oauth_link_state_'.$provider)) {
            return $this->linkCallback($request, $provider);
        }

        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $addingUser = $request->session()->pull('oauth_add_account_'.$provider);
        $expectedState = (string) $request->session()->pull('oauth_state_'.$provider);
        $receivedState = (string) $request->query('state');

        // Oturum varsa birebir eşleşme şart. Oturum yoksa (uygulama içi tarayıcıdan dışarı çıkıp dönüldüyse)
        // yalnızca normal giriş için imzalı ve süresi geçmemiş state kabul edilir.
        $stateOk = $expectedState !== ''
            ? ($receivedState !== '' && hash_equals($expectedState, $receivedState))
            : ($addingUser === null && $this->validSignedState($provider, $receivedState));

        if (! $stateOk) {
            return redirect()->route('login')->withErrors(['social' => 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.']);
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('login')->withErrors(['social' => 'Giriş işlemi iptal edildi veya sağlayıcı tarafından reddedildi.']);
        }

        $settings = SiteSetting::current();

        if (! $settings?->isSocialLoginEnabled($provider)) {
            return redirect()->route('login')->withErrors(['social' => 'Bu giriş yöntemi şu anda devre dışı.']);
        }

        try {
            $identity = $this->fetchIdentityOnce($provider, $settings, (string) $request->query('code'));
        } catch (Throwable $exception) {
            report($exception);

            $detail = $this->providerErrorDetail($exception);

            return redirect()->route('login')->withErrors(['social' => 'Kimlik sağlayıcısından kullanıcı bilgileri alınamadı. Daha sonra tekrar deneyin.'.($detail !== '' ? ' ('.$detail.')' : '')]);
        }

        $hasEmail = filled($identity['email']) && filter_var($identity['email'], FILTER_VALIDATE_EMAIL);
        $alreadyLinked = filled($identity['id']) && SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $identity['id'])
            ->exists();

        // Daha önce bağlanmış hesap e-posta gelmese de giriş yapabilir; yeni hesap için e-posta şart.
        if (! filled($identity['id']) || (! $hasEmail && ! $alreadyLinked)) {
            if ($provider === 'facebook') {
                $message = ($identity['email_declined'] ?? false)
                    ? 'Facebook girişinde e-posta iznini kapattın. Tekrar "Facebook ile devam et"e bas, izin ekranında "Düzenle" kısmından e-posta iznini açık bırak.'
                    : 'Facebook hesabında doğrulanmış bir e-posta adresi yok. Facebook\'ta Hesap Merkezi > Kişisel bilgiler > İletişim bilgileri bölümünden e-posta ekleyip doğrula, sonra tekrar dene ya da e-posta ile kayıt ol.';
            } else {
                $message = 'Sağlayıcı doğrulanmış bir e-posta adresi döndürmedi. E-posta ile kayıt olup tekrar deneyin.';
            }

            return redirect()->route('login')->withErrors(['social' => $message]);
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

    /** Sağlayıcının izin ekranı adresi. Giriş ve hesap bağlama aynı geri dönüş adresini (oauth.callback) kullanır. */
    private function authorizeUrl(string $provider, SiteSetting $settings, string $state): string
    {
        $query = [
            'client_id' => $this->clientId($provider, $settings),
            'redirect_uri' => route('oauth.callback', ['provider' => $provider]),
            'response_type' => 'code',
            'state' => $state,
        ];

        if ($provider === 'google') {
            $query['scope'] = 'openid email profile';
            $query['prompt'] = 'select_account';

            return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($query);
        }

        if ($provider === 'facebook') {
            $query['scope'] = 'email,public_profile';
            // Daha önce e-posta izni reddedildiyse Facebook tekrar sormaz; rerequest izni yeniden ister.
            $query['auth_type'] = 'rerequest';

            return 'https://www.facebook.com/'.$this->facebookGraphVersion().'/dialog/oauth?'.http_build_query($query);
        }

        $query['scope'] = 'login:email login:info';

        return 'https://oauth.yandex.com/authorize?'.http_build_query($query);
    }

    /**
     * Yetki kodunu erişim anahtarına çevirip profili okur.
     *
     * @return array{id: ?string, email: ?string, name: ?string, username: ?string, avatar: ?string}
     */
    private function fetchIdentity(string $provider, SiteSetting $settings, string $code): array
    {
        $redirectUri = route('oauth.callback', ['provider' => $provider]);
        $clientId = $this->clientId($provider, $settings);
        $clientSecret = $this->clientSecret($provider, $settings);

        if ($provider === 'facebook') {
            $graph = 'https://graph.facebook.com/'.$this->facebookGraphVersion();
            $token = Http::acceptJson()->get($graph.'/oauth/access_token', [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'code' => $code,
            ])->throw()->json();

            $accessToken = (string) ($token['access_token'] ?? '');
            $profile = Http::acceptJson()->get($graph.'/me', [
                'fields' => 'id,name,email,picture.width(200).height(200)',
                'access_token' => $accessToken,
                'appsecret_proof' => hash_hmac('sha256', $accessToken, (string) $clientSecret),
            ])->throw()->json();

            $emailDeclined = false;
            if (empty($profile['email'])) {
                try {
                    $permissions = Http::acceptJson()->get($graph.'/me/permissions', [
                        'access_token' => $accessToken,
                        'appsecret_proof' => hash_hmac('sha256', $accessToken, (string) $clientSecret),
                    ])->json('data') ?? [];
                    $emailDeclined = collect($permissions)->contains(fn ($p) => ($p['permission'] ?? null) === 'email' && ($p['status'] ?? null) !== 'granted');
                } catch (Throwable) {
                }
            }

            // Facebook yalnızca onaylanmış e-posta adresini döndürür.
            return [
                'id' => isset($profile['id']) ? (string) $profile['id'] : null,
                'email' => $profile['email'] ?? null,
                'email_declined' => $emailDeclined,
                'name' => $profile['name'] ?? null,
                'username' => $profile['email'] ?? null,
                'avatar' => data_get($profile, 'picture.data.is_silhouette') ? null : data_get($profile, 'picture.data.url'),
            ];
        }

        $token = Http::asForm()->acceptJson()->post(
            $provider === 'google' ? 'https://oauth2.googleapis.com/token' : 'https://oauth.yandex.com/token',
            [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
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

        return $provider === 'google'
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
    }

    /**
     * Aynı yetki kodu ile callback ikinci kez çağrılırsa (uygulama içi tarayıcı + Chrome, yenileme vb.)
     * sağlayıcı "kod kullanıldı" der. İlk sonucu kısa süre saklayıp tekrar eden çağrıda onu kullan.
     */
    private function fetchIdentityOnce(string $provider, SiteSetting $settings, string $code): array
    {
        $key = 'oauth_identity:'.$provider.':'.hash('sha256', $code);

        return \Illuminate\Support\Facades\Cache::lock($key.':lock', 20)->block(15, function () use ($key, $provider, $settings, $code): array {
            $cached = \Illuminate\Support\Facades\Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }

            $identity = $this->fetchIdentity($provider, $settings, $code);
            \Illuminate\Support\Facades\Cache::put($key, $identity, now()->addMinutes(5));

            return $identity;
        });
    }

    /** Sağlayıcının döndürdüğü kısa hata açıklaması (ör. Facebook Graph error.message). Gizli bilgi içermez. */
    private function providerErrorDetail(Throwable $exception): string
    {
        if (! $exception instanceof \Illuminate\Http\Client\RequestException) {
            return '';
        }

        $json = $exception->response->json();
        $message = data_get($json, 'error.message') ?? data_get($json, 'error_description') ?? (is_string(data_get($json, 'error')) ? data_get($json, 'error') : null);

        return is_string($message) ? Str::limit(strip_tags($message), 160) : 'HTTP '.$exception->response->status();
    }

    private function clientId(string $provider, SiteSetting $settings): ?string
    {
        return $settings->getAttribute($provider.'_client_id');
    }

    private function clientSecret(string $provider, SiteSetting $settings): ?string
    {
        return $settings->getAttribute($provider.'_client_secret');
    }

    private function facebookGraphVersion(): string
    {
        $version = (string) config('services.facebook.graph_version', 'v27.0');

        return preg_match('/\Av\d+\.\d+\z/', $version) ? $version : 'v27.0';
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
                'provider_email' => $identity['email'] ?: $social->provider_email,
                'provider_avatar_url' => $identity['avatar'],
            ])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($createdNewUser) {
            \App\Mail\WelcomeMail::sendAfterResponse($user);
            app(\App\Services\GoogleAnalyticsMeasurement::class)->record($request, 'sign_up');
            return redirect()->route('settings.edit', ['tab' => 'profile', 'choose_username' => 1])
                ->with('status', 'Hesabın oluşturuldu. Profilinde kullanacağın kullanıcı adını şimdi kendin belirle.');
        }

        return redirect()->intended(route('posts.index'));
    }
}
