@php($oauthSettings = \App\Models\SiteSetting::current())
@if ($oauthSettings?->isGoogleLoginEnabled() || $oauthSettings?->isYandexLoginEnabled() || $oauthSettings?->isFacebookLoginEnabled())
    <div class="sosyal giris-sosyal">
        @if ($oauthSettings?->isGoogleLoginEnabled())
            <a href="{{ route(!empty($accountLogin) ? 'accounts.oauth' : 'oauth.redirect', ['provider' => 'google']) }}"><x-repost-icon name="google" size="22" />Google ile devam et</a>
        @endif
        @if ($oauthSettings?->isFacebookLoginEnabled())
            <a href="{{ route(!empty($accountLogin) ? 'accounts.oauth' : 'oauth.redirect', ['provider' => 'facebook']) }}"><x-repost-icon name="facebook" size="22" />Facebook ile devam et</a>
        @endif
        @if ($oauthSettings?->isYandexLoginEnabled())
            <a href="{{ route(!empty($accountLogin) ? 'accounts.oauth' : 'oauth.redirect', ['provider' => 'yandex']) }}"><x-repost-icon name="yandex" size="22" />Yandex ile devam et</a>
        @endif
    </div>
    <div class="ayrac">ya da</div>
@endif
