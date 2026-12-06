{{-- Sağ sütun (320 px): reklam, son yorumlar (dtf gibi iki tane), popüler yazılar, popüler yazarlar, etiketler. Ekrandan
     uzunsa sayfayla birlikte kayar ve alt ucu görününce durur (redesign.js, "sağ sütun"). Bir sayfa @section('r6-sag') ile
     kutuların yerine kendi kutularını koyabilir. Telif ve mağaza bağlantıları sol sütunun altında. --}}
@php
    $widgetStates = \App\Support\SidebarWidgets::states($seoSettings ?? null);
    $r6CommentReactions = \App\Support\Reactions::forComments($sidebarComments->pluck('id'));
    $r6FollowingIds = auth()->check()
        ? auth()->user()->following()->whereIn('users.id', $sidebarAuthors->pluck('id'))->pluck('users.id')->all()
        : [];
@endphp
<aside class="sag" aria-label="Sağ sütun">
    @hasSection('r6-sag')
        {{-- Sayfanın kendi sağ sütunu (@section('r6-sag')), ör. reklam oluştur ve düzenle: önizleme ve "Nasıl işler?". --}}
        @yield('r6-sag')
    @else
    @if (! $widgetStates['advertisement'] || auth()->user()?->isPro())
        {{-- Ayarlar > Pro abonelik: Pro okur yan sütunda reklam görmez. Yönetici, reklam alanını denetleyebilsin diye görür. --}}
    @elseif ($sidebarAdvertisement && (filled($sidebarAdvertisement->html_code) || $sidebarAdvertisement->imageUrl() || filled($sidebarAdvertisement->title) || filled($sidebarAdvertisement->description) || filled($sidebarAdvertisement->button_text)))
        <section class="kutu reklam sidebar-ad-widget" data-ad-impression="{{ route('advertisements.impression', $sidebarAdvertisement) }}" data-sidebar-campaign="{{ $sidebarAdvertisement->id }}" data-ad-refresh-at="{{ min($sidebarAdvertisement->ends_at->timestamp, $sidebarAdvertisementNextStartAt ? \Illuminate\Support\Carbon::parse($sidebarAdvertisementNextStartAt)->timestamp : PHP_INT_MAX) * 1000 }}">
            <div class="r6-ad-head" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 12px;min-height:24px">
                <div style="display:flex;align-items:center;gap:8px;font:500 11px/16px var(--font);text-transform:uppercase">
                    <span style="color:var(--muted)">Reklam</span>
                    <span style="color:var(--accent)">Kampanya</span>
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                    <span class="acilir sag-ac" style="display:inline-flex">
                        <button type="button" data-r6-ac="r6AdOptions" aria-expanded="false" aria-haspopup="menu" aria-label="Reklam seçenekleri" style="display:grid;place-items:center;width:24px;height:24px;border:0;background:transparent;color:var(--muted);cursor:pointer"><x-redesign.icon name="ellipsis" style="width:16px;height:16px" /></button>
                        <span class="menu-k" id="r6AdOptions" role="menu" hidden>
                            <button type="button" data-ad-pro-open>Reklamları kaldır</button>
                            <button type="button" onclick="this.closest('.menu-k').hidden = true; this.closest('.acilir').querySelector('button[data-r6-ac]').setAttribute('aria-expanded','false'); document.getElementById('r6AdvertiserDialog').showModal()">Reklamveren hakkında</button>
                        </span>
                    </span>
                    <button type="button" aria-label="Kapat" data-ad-pro-open style="display:grid;place-items:center;width:24px;height:24px;border:0;border-radius:50%;background:var(--chip);color:var(--ink);cursor:pointer"><x-redesign.icon name="x" style="width:16px;height:16px" /></button>
                </div>
            </div>
            <div data-sidebar-ad-creative>
            @if (filled($sidebarAdvertisement->html_code))
            @include('advertisements._html-creative', ['creativeAd' => $sidebarAdvertisement, 'creativeHeight' => 110])
        @elseif ($sidebarAdvertisement->imageUrl())
                <a class="medya" href="{{ route('advertisements.show', ['advertisement' => $sidebarAdvertisement, 'source' => 'sidebar']) }}" style="margin:0 0 12px">
                    <img src="{{ $sidebarAdvertisement->imageUrl() }}" alt="{{ $sidebarAdvertisement->title }}" loading="lazy">
                </a>
            @endif
            @if (filled($sidebarAdvertisement->title))<b>{{ $sidebarAdvertisement->title }}</b>@endif
            @if (filled($sidebarAdvertisement->description))<p>{{ \Illuminate\Support\Str::limit($sidebarAdvertisement->description, 150) }}</p>@endif
            @if (filled($sidebarAdvertisement->button_text))
                <a class="mavi tam" href="{{ route('advertisements.click', $sidebarAdvertisement) }}" rel="sponsored nofollow">{{ $sidebarAdvertisement->button_text }}</a>
            @endif
            </div>
            <div data-sidebar-ad-fallback hidden>
                <b>Markanı {{ $brandName }} topluluğuna tanıt</b>
                <p>Reklamını yayınla, daha fazla kişiye ulaş.</p>
                <a class="mavi tam" href="{{ route('advertisements.create') }}">Reklam ver</a>
            </div>
        </section>
    @else
        <section class="kutu reklam" data-r6-reklam-bos @if ($sidebarAdvertisementNextStartAt) data-ad-refresh-at="{{ \Illuminate\Support\Carbon::parse($sidebarAdvertisementNextStartAt)->timestamp * 1000 }}" @endif>
            <div class="r6-ad-head" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 12px;min-height:24px">
                <div style="display:flex;align-items:center;gap:8px;font:500 11px/16px var(--font);text-transform:uppercase">
                    <span style="color:var(--muted)">Reklam</span>
                    <span style="color:var(--accent)">Kampanya</span>
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                    <span class="acilir sag-ac" style="display:inline-flex">
                        <button type="button" data-r6-ac="r6AdOptions" aria-expanded="false" aria-haspopup="menu" aria-label="Reklam seçenekleri" style="display:grid;place-items:center;width:24px;height:24px;border:0;background:transparent;color:var(--muted);cursor:pointer"><x-redesign.icon name="ellipsis" style="width:16px;height:16px" /></button>
                        <span class="menu-k" id="r6AdOptions" role="menu" hidden>
                            <button type="button" data-ad-pro-open>Reklamları kaldır</button>
                            <button type="button" onclick="this.closest('.menu-k').hidden = true; this.closest('.acilir').querySelector('button[data-r6-ac]').setAttribute('aria-expanded','false'); document.getElementById('r6AdvertiserDialog').showModal()">Reklamveren hakkında</button>
                        </span>
                    </span>
                    <button type="button" aria-label="Kapat" data-ad-pro-open style="display:grid;place-items:center;width:24px;height:24px;border:0;border-radius:50%;background:var(--chip);color:var(--ink);cursor:pointer"><x-redesign.icon name="x" style="width:16px;height:16px" /></button>
                </div>
            </div>
            <b>Markanı {{ $brandName }} topluluğuna tanıt</b>
            <p>Reklamını yayınla, daha fazla kişiye ulaş.</p>
            <a class="mavi tam" href="{{ route('advertisements.create') }}">Reklam ver</a>
        </section>
    @endif

    @if ($widgetStates['comments'] && $sidebarComments->isNotEmpty())
        <section class="kutu">
            <h3>Son yorumlar<a href="{{ route('comments.latest') }}">Tümü</a></h3>
            @foreach ($sidebarComments->take(2) as $comment)
                @php($summary = $r6CommentReactions[$comment->id] ?? [])
                <a class="syorum" href="{{ $comment->post ? route('posts.show', $comment->post).'#comments' : '#' }}">
                    <div class="k">
                        <x-redesign.avatar :user="$comment->user" :size="36" :name="$comment->user ? null : 'OgraFi kullanıcısı'" />
                        <b>{{ $comment->user?->displayName() ?? 'OgraFi kullanıcısı' }}<span>yazıda</span></b>
                        <em>{{ \Illuminate\Support\Str::limit($comment->post?->title ?? '', 48) }}</em>
                    </div>
                    <p>{{ $comment->body }}</p>
                    @if ($summary)
                        <div class="r">@foreach (array_slice($summary, 0, 2) as $item)<i class="emo emo-k">{{ $item['emoji'] }}</i>@endforeach{{ \App\Support\CompactNumber::format(array_sum(array_column($summary, 'count'))) }} tepki</div>
                    @endif
                </a>
            @endforeach
        </section>
    @endif

    {{-- Ayarlar > Akış: gizlenen kanal ve kelimeler yan sütunun popüler yazılarında da görünmez. --}}
    @php($r6SidebarPosts = auth()->check() ? $sidebarPosts->reject(fn ($p) => \App\Support\FeedFilters::hides($p, auth()->user())) : $sidebarPosts)
    @if ($widgetStates['posts'] && $r6SidebarPosts->isNotEmpty())
        <section class="kutu">
            <h3>Popüler yazılar<a href="{{ route('posts.index', ['sort' => 'views']) }}">Tümü</a></h3>
            @foreach ($r6SidebarPosts as $post)
                <a class="pop" href="{{ route('posts.show', $post) }}">
                    <div><b>{{ $post->title }}</b><span><x-redesign.icon name="eye" />{{ \App\Support\CompactNumber::format($post->views) }}</span></div>
                    @if ($post->coverImageUrl())
                        <img src="{{ $post->coverImageUrl() }}" alt="" loading="lazy">
                    @endif
                </a>
            @endforeach
        </section>
    @endif

    @if ($widgetStates['authors'] && $sidebarAuthors->isNotEmpty())
        <section class="kutu">
            <h3>Popüler yazarlar<a href="{{ route('members.index') }}">Üye sıralaması</a></h3>
            @foreach ($sidebarAuthors as $author)
                <div class="yzr-s">
                    <a href="{{ route('profiles.show', $author) }}" tabindex="-1"><x-redesign.avatar :user="$author" :size="36" /></a>
                    <div>
                        <b><a href="{{ route('profiles.show', $author) }}">{{ $author->displayName() }}</a><x-redesign.dogrulama :user="$author" /></b>
                        <span>{{ number_format($author->posts_count, 0, ',', '.') }} yazı</span>
                    </div>
                    @auth
                        @if (! auth()->user()->is($author))
                            @php($r6Follows = in_array($author->id, $r6FollowingIds, true))
                            <form action="{{ route('users.follow', $author) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6Follows ? '1' : '0' }}" data-r6-acik="Takiptesin" data-r6-kapali="Takip et">
                                @csrf
                                <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Follows]) aria-pressed="{{ $r6Follows ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $r6Follows ? 'Takiptesin' : 'Takip et' }}</span></button>
                            </form>
                        @endif
                    @endauth
                </div>
            @endforeach
        </section>
    @endif

    @if ($widgetStates['tags'] && $popularTags->isNotEmpty())
        <section class="kutu">
            <h3>Etiketler<a href="{{ route('tags.index') }}">Tümü</a></h3>
            <div class="cipler">
                @foreach ($popularTags as $tag => $count)
                    <a href="{{ route('tags.show', $tag) }}">#{{ $tag }}<small>{{ \App\Support\CompactNumber::format($count) }}</small></a>
                @endforeach
            </div>
        </section>
    @endif

    @endif
</aside>

@unless (! $widgetStates['advertisement'] || auth()->user()?->isPro() || $__env->hasSection('r6-sag'))
    <dialog id="r6AdvertiserDialog" class="r6-advertiser-dialog" aria-labelledby="r6AdvertiserTitle" onclick="if(event.target===this)this.close()">
        <div class="r6-advertiser-header">
            <h2 id="r6AdvertiserTitle">Reklamveren hakkında</h2>
            <button type="button" aria-label="Kapat" onclick="this.closest('dialog').close()"><x-redesign.icon name="x" /></button>
        </div>
        <p>{{ $sidebarAdvertisement ? ($sidebarAdvertisement->advertiser_company_name ?: 'Resmi şirket adı henüz belirtilmemiş.') : $brandName }}</p>
    </dialog>
@endunless

<script>
(() => {
    const init = () => {
        document.querySelectorAll('.sag [data-ad-refresh-at]').forEach(card => {
            const at = Number(card.dataset.adRefreshAt);
            if (!Number.isFinite(at) || at <= Date.now()) return;
            const expire = () => {
                if (Date.now() < at) return;
                const creative = card.querySelector('[data-sidebar-ad-creative]');
                const fallback = card.querySelector('[data-sidebar-ad-fallback]');
                if (creative && fallback) { creative.hidden = true; fallback.hidden = false; card.removeAttribute('data-ad-impression'); }
            };
            window.setTimeout(expire, Math.min(at-Date.now()+100,2147483647));
            document.addEventListener('visibilitychange',()=>{if(!document.hidden)expire();});
        });
        document.querySelectorAll('[data-sidebar-campaign]').forEach(card => {
            const creative = card.querySelector('[data-sidebar-ad-creative]');
            const fallback = card.querySelector('[data-sidebar-ad-fallback]');
            if (!creative || !fallback) return;
            const units = [...creative.querySelectorAll('ins[data-ografi-adsense]')];
            const hasOwnContent = () => [...creative.querySelectorAll('b,p,a')].some(el=>el.textContent.trim()) || Boolean(creative.querySelector('img,iframe[data-ografi-creative]'));
            const check = () => {
                const filled = units.some(unit => unit.getAttribute('data-ad-status') === 'filled');
                const pending = units.some(unit => !unit.getAttribute('data-ad-status'));
                const showCreative = hasOwnContent() || filled || (pending && fallback.hidden);
                creative.hidden = !showCreative;
                fallback.hidden = showCreative;
            };
            const observer = new MutationObserver(check);
            units.forEach(unit => observer.observe(unit,{attributes:true,attributeFilter:['data-ad-status']}));
            check();
            // A blocked or unanswered third-party request must not leave a header-only card.
            if (units.length && !hasOwnContent()) {
                window.setTimeout(() => {
                    if (!units.some(unit => unit.getAttribute('data-ad-status') === 'filled') && !hasOwnContent()) {
                        // Keep pending units in the DOM; do not re-request or refresh the ad.
                        fallback.hidden = false;
                        creative.hidden = units.every(unit => unit.getAttribute('data-ad-status') === 'unfilled');
                    }
                }, 5000);
            }
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true}); else init();
})();
</script>
