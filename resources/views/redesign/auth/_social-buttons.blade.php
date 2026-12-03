@php($oauthSettings = \App\Models\SiteSetting::current())
@if ($oauthSettings?->isGoogleLoginEnabled() || $oauthSettings?->isYandexLoginEnabled())
    <div class="sosyal">
        @if ($oauthSettings?->isGoogleLoginEnabled())
            <a href="{{ route('oauth.redirect', ['provider' => 'google']) }}"><span class="mk" style="background:#4285F4">G</span>Google ile devam et</a>
        @endif
        @if ($oauthSettings?->isYandexLoginEnabled())
            <a href="{{ route('oauth.redirect', ['provider' => 'yandex']) }}"><span class="mk" style="background:#FC3F1D">Я</span>Yandex ile devam et</a>
        @endif
    </div>
    <div class="ayrac">ya da</div>
@endif
