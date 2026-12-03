{{-- Akıştaki sponsorlu içerik kartı (yeni tasarım). Gösterim, görünür olunca bir kez sayılır. --}}
@php
    $preview = $preview ?? false;
    $post = $ad->post;
    $detailUrl = $preview ? null : route('advertisements.show', ['advertisement' => $ad, 'source' => 'feed']);
    $isOwner = ! $preview && auth()->check() && auth()->id() === $ad->user_id;
    $r6Target = $ad->target_url ? parse_url($ad->target_url, PHP_URL_HOST) : null;
@endphp
<article class="kart yazi sponsor" style="padding-bottom:20px" @unless ($preview) data-ad-impression-url="{{ route('advertisements.impression', $ad) }}" @endunless>
    <div class="s-ust2">
        @if ($ad->user)
            <a href="{{ $preview ? '#' : route('profiles.show', $ad->user) }}" tabindex="-1"><x-redesign.avatar :user="$ad->user" :size="40" class="kav" /></a>
        @else
            <span class="kav yok" style="width:40px;height:40px"><x-redesign.icon name="megaphone" /></span>
        @endif
        <div class="g"><b>{{ $ad->user?->displayName() ?? 'OgraFi reklamvereni' }}</b><span>Sponsorlu içerik · <time datetime="{{ $ad->created_at?->toAtomString() }}">{{ $ad->created_at?->diffForHumans() }}</time></span></div>
        @if ($isOwner)
            <a class="gri" href="{{ route('advertisements.edit', $ad) }}"><x-redesign.icon name="pencil" />Reklamı düzenle</a>
        @endif
    </div>
    @if (filled($ad->title))
<h2 style="margin-top:16px">
        @if ($preview){{ $ad->title }}@else<a href="{{ $detailUrl }}">{{ $ad->title }}</a>@endif
    </h2>
@endif
    @if (filled($ad->description))<p class="ozet">{{ $ad->description }}</p>@endif
    @if (filled($ad->html_code))
            @include('advertisements._html-creative', ['creativeAd' => $ad, 'creativeHeight' => 320])
        @elseif ($post && ($post->coverImageUrl() || count($post->galleryImageUrls()) > 0 || filled($post->video_url)))
        @include('posts._media', ['post' => $post])
    @elseif ($ad->imageUrl())
        <div class="medya-k"><a class="medya" href="{{ $detailUrl ?? '#' }}"><img src="{{ $ad->imageUrl() }}" alt="{{ $ad->title }}" loading="lazy"></a></div>
    @endif
    <div class="cta">
        <div>{{ $r6Target ?: $brandName ?? 'OgraFi' }}<span>Sponsorlu içerik</span></div>
        @if ($preview)
            <span class="mavi b">{{ $ad->button_text ?: 'Daha fazla bilgi al' }}<x-redesign.icon name="arrow-up-right" /></span>
        @else
            <a class="mavi b" href="{{ route('advertisements.click', $ad) }}" rel="sponsored nofollow">{{ $ad->button_text ?: 'Daha fazla bilgi al' }}<x-redesign.icon name="arrow-up-right" /></a>
        @endif
    </div>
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
