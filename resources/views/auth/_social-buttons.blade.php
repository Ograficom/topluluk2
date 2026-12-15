@php($oauthSettings = \App\Models\SiteSetting::current())
@if ($oauthSettings?->isGoogleLoginEnabled() || $oauthSettings?->isYandexLoginEnabled() || $oauthSettings?->isFacebookLoginEnabled())
    @if ($oauthSettings?->isGoogleLoginEnabled())
        <a class="btn btn-secondary btn-lg btn-full" href="{{ route(!empty($accountLogin) ? 'accounts.oauth' : 'oauth.redirect', ['provider' => 'google']) }}">
            <x-repost-icon name="google" size="20" />
            <span>Google ile devam et</span>
        </a>
    @endif

    @if ($oauthSettings?->isFacebookLoginEnabled())
        <a class="btn btn-secondary btn-lg btn-full" href="{{ route(!empty($accountLogin) ? 'accounts.oauth' : 'oauth.redirect', ['provider' => 'facebook']) }}">
            <x-repost-icon name="facebook" size="20" />
            <span>Facebook ile devam et</span>
        </a>
    @endif

    @if ($oauthSettings?->isYandexLoginEnabled())
        <a class="btn btn-secondary btn-lg btn-full" href="{{ route(!empty($accountLogin) ? 'accounts.oauth' : 'oauth.redirect', ['provider' => 'yandex']) }}">
            <x-repost-icon name="yandex" size="20" />
            <span>Yandex ile devam et</span>
        </a>
    @endif
@endif
