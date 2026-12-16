@if (($preview ?? false) || \App\Support\AdContentSafety::allowsCampaign($ad, 'feed'))
{{-- Sponsored feed card. Count an impression once the card becomes visible. --}}
@php
    $preview = $preview ?? false;
    $post = $ad->post;
    $detailUrl = $preview ? null : route('advertisements.show', ['advertisement' => $ad, 'source' => 'feed']);
    $isOwner = ! $preview && auth()->check() && auth()->id() === $ad->user_id;
    $r6Target = $ad->target_url ? parse_url($ad->target_url, PHP_URL_HOST) : null;
@endphp
<article class="kart yazi sponsor r6-promotion" @if ($post) data-post-id="{{ $post->id }}" @endif @unless ($preview) data-ad-impression-url="{{ route('advertisements.impression', $ad) }}" @endunless>
    <div class="yazar">
        @if ($ad->user)
            @if ($preview)
                <span class="yavk"><x-redesign.avatar :user="$ad->user" :size="40" /></span>
            @else
                <a class="yavk" href="{{ route('profiles.show', $ad->user) }}" aria-label="{{ $ad->user->displayName() ?: $ad->user->username ?: 'OgraFi' }}"><x-redesign.avatar :user="$ad->user" :size="40" /></a>
            @endif
        @else
            <span class="kav yok" style="width:40px;height:40px"><x-redesign.icon name="megaphone" /></span>
        @endif
        <div class="ad">
            <b>{{ $ad->user?->displayName() ?? 'OgraFi reklamvereni' }}</b>
            <span>{{ preg_match('~adsbygoogle|googlesyndication\.com|googleadservices\.com|doubleclick\.net~i', (string) $ad->html_code) === 1 ? 'Reklam' : 'Tanıtım' }}</span>
        </div>
        @unless ($preview)
            @if ($isOwner)
                <a class="hap" href="{{ route('advertisements.edit', $ad) }}" aria-label="Reklamı düzenle"><x-redesign.icon name="pencil" /></a>
            @elseif ($ad->user)
                @auth
                    @php($r6FollowAd = in_array((int) $ad->user_id, \App\Support\ViewerState::followingIds(), true))
                    <form action="{{ route('users.follow', $ad->user) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6FollowAd ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                        @csrf
                        <button type="submit" @class(['hap', 'abone', 'oldu' => $r6FollowAd]) aria-pressed="{{ $r6FollowAd ? 'true' : 'false' }}"><span class="yazi-t">{{ $r6FollowAd ? 'Abonesin' : 'Abone ol' }}</span></button>
                    </form>
                @else
                    <a class="hap" href="{{ route('login') }}">Abone ol</a>
                @endauth
            @endif
            @php($promotionMenuId = 'promotionMenu'.$ad->id)
            <span class="acilir sag-ac">
                <button type="button" class="r6-promotion-icon" data-r6-ac="{{ $promotionMenuId }}" aria-expanded="false" aria-haspopup="menu" aria-label="Tanıtım seçenekleri"><x-redesign.icon name="ellipsis" /></button>
                <span class="menu-k" id="{{ $promotionMenuId }}" role="menu" hidden>
                    <button type="button" data-ad-pro-open>Reklamları kaldır</button>
                    <button type="button" onclick="this.closest('.menu-k').hidden=true;this.closest('.acilir').querySelector('button[data-r6-ac]').setAttribute('aria-expanded','false');this.closest('article').querySelector('dialog').showModal()">Reklamveren hakkında</button>
                </span>
            </span>
            <button type="button" class="r6-promotion-icon" aria-label="Tanıtımı kapat" onclick="this.closest('article').style.display = 'none'"><x-redesign.icon name="x" /></button>
        @endunless
    </div>
    @if (filled($ad->title))
        <h2>@if ($preview){{ $ad->title }}@else<a href="{{ $detailUrl }}">{{ $ad->title }}</a>@endif</h2>
    @endif
    @if (filled($ad->description))<p class="ozet">{{ $ad->description }}</p>@endif
    @if (filled($ad->html_code))
        @include('advertisements._html-creative', ['creativeAd' => $ad, 'creativeHeight' => 320])
    @elseif ($post && ($post->coverImageUrl() || count($post->galleryImageUrls()) > 0 || filled($post->video_url)))
        @include('posts._media', ['post' => $post, 'listeGorseli' => true])
    @elseif ($ad->imageUrl())
        <div class="medya-k"><a class="medya" href="{{ $detailUrl ?? '#' }}"><img src="{{ $ad->imageUrl() }}" alt="{{ $ad->title ?: $ad->advertiser_company_name ?: 'Reklam' }}" loading="lazy"></a></div>
    @endif
    @unless ($preview)
        <a class="devam" href="{{ $detailUrl }}">Devamını oku</a>
        @if ($post)
            @php($post->loadCount('comments'))
            @include('posts._reactions', ['post' => $post])
            @include('posts._interactions', ['post' => $post, 'r6ShareSuffix' => '-promotion-'.$ad->id])
        @endif
        <dialog class="r6-advertiser-dialog" aria-label="Reklamveren hakkında" onclick="if(event.target===this)this.close()">
            <div class="r6-advertiser-header"><h2>Reklamveren hakkında</h2><button type="button" aria-label="Kapat" onclick="this.closest('dialog').close()"><x-redesign.icon name="x" /></button></div>
            @include('advertisements._advertiser-info', ['ad' => $ad])
        </dialog>
    @endunless
</article>
@if (! $preview)
    @push('scripts')
    <script>
    (() => {
        if (window.__ografiAdImpressionsBound) return;
        window.__ografiAdImpressionsBound = true;
        const observeAds = () => {
            const cards = document.querySelectorAll('[data-ad-impression-url]:not([data-ad-impression-sent])');
            const sendImpression = (card) => {
                if (card.dataset.adImpressionSent) return;
                card.dataset.adImpressionSent = '1';
                fetch(card.dataset.adImpressionUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                }).catch(() => { delete card.dataset.adImpressionSent; });
            };
            if (!('IntersectionObserver' in window)) {
                cards.forEach(sendImpression);
                return;
            }
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    sendImpression(entry.target);
                    observer.unobserve(entry.target);
                });
            }, { threshold: 0.5 });
            cards.forEach((card) => observer.observe(card));
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', observeAds, { once: true });
        else observeAds();
    })();
    </script>
    @endpush
@endif

@endif
