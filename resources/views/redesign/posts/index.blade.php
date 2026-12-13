@extends('layouts.app')

@section('r6', '1')
@section('title', filled($search) ? 'Arama sonuçları' : ($seoSettings?->home_seo_title ?: config('seo.home_title')))
@section('description', filled($search)
    ? 'OgraFi üzerinde aradığınız konularla ilgili topluluk yazılarını keşfedin.'
    : ($seoSettings?->home_seo_description ?: config('seo.home_description')))
@section('canonical', route('posts.index'))
@section('robots', request()->filled('q') || request()->filled('sort') || request()->filled('period') ? 'noindex,follow' : 'index,follow')
@push('head')
    @php
        $r6Logo = $brandLogoUrl ?? null;
        $r6Logo = $r6Logo ? (filter_var($r6Logo, FILTER_VALIDATE_URL) ? $r6Logo : url($r6Logo)) : null;
        $r6AnaSayfa = \App\Support\CanonicalUrl::normalize(route('posts.index'));
    @endphp
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Organization',
                    '@id' => $r6AnaSayfa.'#organization',
                    'name' => $brandName,
                    'url' => $r6AnaSayfa,
                    'logo' => $r6Logo ? ['@type' => 'ImageObject', 'url' => $r6Logo] : null,
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => $r6AnaSayfa.'#website',
                    'name' => $brandName,
                    'url' => $r6AnaSayfa,
                    'description' => $seoSettings?->home_seo_description ?: config('seo.home_description'),
                    'inLanguage' => 'tr-TR',
                    'publisher' => ['@id' => $r6AnaSayfa.'#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $r6AnaSayfa.'?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush
@if (filled($seoSettings?->home_seo_keywords))
    @section('seo_keywords', $seoSettings->home_seo_keywords)
@endif

@section('content')
    @php
        \App\Support\ViewerState::prime($posts->pluck('id'));
        $r6Periods = ['day' => 'Son 24 saat', 'week' => 'Bu hafta', 'month' => 'Bu ay'];
        $r6PeriodLabel = $r6Periods[$period] ?? 'Tüm zamanlar';
        $r6SortLabel = ['latest' => 'Yeni', 'popular' => 'Popüler', 'views' => 'En çok okunan'][$sort] ?? 'Yeni';
        // Ayarlar > Akış'ta başka bir varsayılan seçen için "Yeni" bağlantıları sıralamayı açıkça söyler.
        $r6YeniSort = auth()->user()?->feed_default ? 'latest' : null;
        // Ayarlar > Pro abonelik: Pro okur akışta reklam görmez.
        $feedAds = auth()->user()?->isPro() ? collect() : ($ads ?? collect())->values();
        $feedAdCount = $feedAds->count();
        $postCount = $posts->count();
        $adPositions = [];
        foreach ($feedAds as $adIndex => $feedAd) {
            $adPositions[(int) ceil(($postCount * ($adIndex + 1)) / ($feedAdCount + 1))] = $adIndex;
        }
    @endphp

    <div class="tel-sekme" role="navigation" aria-label="Akış">
        <a href="{{ route('posts.index', ['sort' => 'popular']) }}" @class(['aktif' => $sort === 'popular'])>Popüler</a>
        <a href="{{ route('posts.index', array_filter(['sort' => $r6YeniSort])) }}" @class(['aktif' => $sort === 'latest']) data-r6-latest-tab>Yeni<span class="r6-latest-dot" hidden aria-label="Yeni paylaşım var"></span></a>
        @auth
            <a href="{{ route('community.following') }}">Abonelikler</a>
        @endauth
        <span class="acilir sag-ac" style="margin-left:auto">
            <button type="button" class="idug" data-r6-ac="r6DonemTel" aria-expanded="false" aria-haspopup="menu" aria-label="Zaman aralığı: {{ $r6PeriodLabel }}"><x-redesign.icon name="arrow-up-down" /></button>
            <span class="menu-k" id="r6DonemTel" role="menu" hidden>
                <a href="{{ route('posts.index', array_filter(['sort' => $sort !== 'latest' ? $sort : $r6YeniSort])) }}" @class(['secili-m' => blank($period)])>Tüm zamanlar</a>
                @foreach ($r6Periods as $key => $label)
                    <a href="{{ route('posts.index', array_filter(['sort' => $sort !== 'latest' ? $sort : $r6YeniSort, 'period' => $key])) }}" @class(['secili-m' => $period === $key])>{{ $label }}</a>
                @endforeach
            </span>
        </span>
    </div>

    <script>
    (() => {
        const dot = document.querySelector('.r6-latest-dot');
        if (!dot || !matchMedia('(max-width:700px)').matches) return;
        const key = 'ografi-latest-seen-v1-{{ auth()->id() ?? "guest" }}';
        const endpoint = @json(route('posts.latest-indicator'));
        const viewingLatest = @json($sort === 'latest' && blank($period) && blank($search) && $posts->onFirstPage());
        const rendered = @json($posts->first() && $sort === 'latest' && blank($period) && blank($search) && $posts->onFirstPage() ? ['time' => $posts->first()->published_at?->getTimestamp() ?? 0, 'id' => $posts->first()->id] : null);
        let seen = null;
        try { seen = JSON.parse(localStorage.getItem(key)); } catch (_) {}
        const newer = (a,b) => a.time > b.time || (a.time === b.time && a.id > b.id);
        const save = value => {
            seen = value;
            try { localStorage.setItem(key, JSON.stringify(value)); } catch (_) {}
        };
        if (viewingLatest && rendered && (!seen || newer(rendered, seen))) save(rendered);
        let busy = false;
        const check = async () => {
            if (busy || document.hidden) return;
            busy = true;
            try {
                const response = await fetch(endpoint, {cache:'no-store', credentials:'same-origin', headers:{Accept:'application/json'}});
                if (!response.ok) return;
                const latest = await response.json();
                if (!Number.isFinite(latest.time) || !Number.isFinite(latest.id)) return;
                try { const stored = JSON.parse(localStorage.getItem(key)); if (stored && (!seen || newer(stored,seen))) seen = stored; } catch (_) {}
                if (!seen) save(latest);
                dot.hidden = !newer(latest,seen);
            } catch (_) {} finally { busy = false; }
        };
        check();
        setInterval(check, 30000);
        document.addEventListener('visibilitychange', check);
        window.addEventListener('pageshow', check);
    })();
    </script>

    <div class="siralama">
        <span class="acilir">
            <button type="button" class="siralama-d" data-r6-ac="r6Donem" aria-expanded="false" aria-haspopup="menu">{{ $r6SortLabel }} · {{ $r6PeriodLabel }}<x-redesign.icon name="chevron-down" /></button>
            <span class="menu-k" id="r6Donem" role="menu" hidden>
                <a href="{{ route('posts.index', array_filter(['sort' => $r6YeniSort, 'period' => $period])) }}" @class(['secili-m' => $sort === 'latest'])><x-redesign.icon name="clock" />Yeni</a>
                <a href="{{ route('posts.index', array_filter(['sort' => 'popular', 'period' => $period])) }}" @class(['secili-m' => $sort === 'popular'])><x-redesign.icon name="flame" />Popüler</a>
                <a href="{{ route('posts.index', array_filter(['sort' => 'views', 'period' => $period])) }}" @class(['secili-m' => $sort === 'views'])><x-redesign.icon name="eye" />En çok okunan</a>
                <hr>
                <a href="{{ route('posts.index', array_filter(['sort' => $sort !== 'latest' ? $sort : $r6YeniSort])) }}" @class(['secili-m' => blank($period)])><x-redesign.icon name="calendar" />Tüm zamanlar</a>
                @foreach ($r6Periods as $key => $label)
                    <a href="{{ route('posts.index', array_filter(['sort' => $sort !== 'latest' ? $sort : $r6YeniSort, 'period' => $key])) }}" @class(['secili-m' => $period === $key])><x-redesign.icon name="calendar-days" />{{ $label }}</a>
                @endforeach
            </span>
        </span>
    </div>

    {{-- Konu kümeleri: arama motorlarının da gördüğü düz HTML bağlantılar (yalnız filtresiz ilk sayfada). --}}
    @if (blank($search) && blank($period) && $posts->onFirstPage())
        @php
            $r6AnaKonular = \App\Support\TopicLinks::homeChannels();
        @endphp
        @if ($r6AnaKonular->isNotEmpty())
            <nav class="r6-konu-serit" aria-label="Konular">
                <span class="r6-konu-baslik">Konular</span>
                @foreach ($r6AnaKonular as $r6Konu)
                    <a href="{{ $r6Konu['url'] }}">{{ $r6Konu['name'] }}</a>
                @endforeach
                <a class="tumu" href="{{ route('channels.index') }}">Tüm kanallar</a>
            </nav>
        @endif
    @endif

    @if (filled($search))
        <section class="kart ara-sonuc-kart" aria-label="Arama sonuçları">
            <form class="ara-sonuc-form" id="r6-ara-form" action="{{ route('posts.index') }}" method="GET" role="search" data-r6-results-search>
                <div class="girdi ara-sonuc-girdi">
                    <button type="submit" class="ara-sonuc-icon" aria-label="Ara"><x-redesign.icon name="search" /></button>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Yazılarda ara" aria-label="Yazılarda ara" minlength="3" maxlength="100" autocomplete="off" required>
                    <button type="button" class="ara-sonuc-icon" data-r6-results-clear aria-label="Arama metnini temizle"><x-redesign.icon name="x" /></button>
                </div>
                <a class="ara-sonuc-iptal" href="{{ route('posts.index') }}">İptal et</a>
            </form>
            @php $r6FiltreAcik = filled($searchAuthor ?? '') || filled($searchTag ?? '') || filled($period) || $sort !== 'latest'; @endphp
            <details class="r6-ara-filtre" @if ($r6FiltreAcik) open @endif>
                <summary><x-redesign.icon name="sliders-horizontal" />Filtreler @if ($r6FiltreAcik)<span class="r6-ara-filtre-nokta" aria-label="etkin"></span>@endif</summary>
                <div class="r6-ara-filtre-alan">
                    <label><span>Tarih</span>
                        <select name="period" form="r6-ara-form">
                            <option value="">Tüm zamanlar</option>
                            <option value="day" @selected($period === 'day')>Son 24 saat</option>
                            <option value="week" @selected($period === 'week')>Bu hafta</option>
                            <option value="month" @selected($period === 'month')>Bu ay</option>
                            <option value="year" @selected($period === 'year')>Bu yıl</option>
                        </select>
                    </label>
                    <label><span>Sıralama</span>
                        <select name="sort" form="r6-ara-form">
                            <option value="latest" @selected($sort === 'latest')>En yeni</option>
                            <option value="popular" @selected($sort === 'popular')>Popüler</option>
                            <option value="views" @selected($sort === 'views')>En çok okunan</option>
                        </select>
                    </label>
                    <label><span>Yazar</span><input type="text" name="yazar" form="r6-ara-form" value="{{ $searchAuthor ?? '' }}" maxlength="30" placeholder="@kullanıcıadı" autocomplete="off" autocapitalize="none" spellcheck="false"></label>
                    <label><span>Etiket</span><input type="text" name="etiket" form="r6-ara-form" value="{{ $searchTag ?? '' }}" maxlength="60" placeholder="#etiket" autocomplete="off" autocapitalize="none" spellcheck="false"></label>
                    <button type="submit" class="mavi" form="r6-ara-form">Uygula</button>
                </div>
            </details>
            <div class="ara-sonuc-bilgi">
                <x-redesign.icon name="search" />
                <span>{{ number_format($posts->total(), 0, ',', '.') }} yazı bulundu</span>
            </div>
            @if (filled($searchSuggestion ?? null))
                <p class="r6-ara-oneri">Bunu mu demek istediniz: <a href="{{ route('posts.index', array_filter(['q' => $searchSuggestion, 'period' => $period, 'sort' => $sort !== 'latest' ? $sort : null])) }}">{{ $searchSuggestion }}</a></p>
            @endif
        </section>
        @include('redesign.search._directory-results')
    @elseif ($posts->count() > 1 && $posts->onFirstPage())
        <section class="kart haber gundem" data-r6-daha-k>
            @foreach ($posts->take(10) as $digestPost)
                <a href="{{ route('posts.show', $digestPost) }}" @if ($loop->iteration > 5) hidden data-r6-gizli @endif>{{ $digestPost->title }}<span class="ys"><x-redesign.icon name="message-circle" />{{ number_format($digestPost->comments_count ?? 0) }}</span></a>
            @endforeach
            @if ($posts->count() > 5)
                <button type="button" class="daha" data-r6-daha>Daha fazla göster<x-redesign.icon name="chevron-down" /></button>
            @endif
        </section>
    @endif

    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif

        @if (isset($adPositions[$loop->iteration]))
            @php($placementAd = $feedAds->get($adPositions[$loop->iteration]))
            @if (filled($placementAd->html_code) || !\App\Support\AdContentSafety::allowsCampaign($placementAd, 'feed'))
                @include('advertisements._placement-widget', [
                    'widgetAd' => $placementAd,
                    'widgetPlacement' => 'feed',
                    'widgetId' => 'feed-ad-'.$placementAd->id.'-'.$loop->iteration,
                    'widgetLabel' => 'Reklam alanı',
                ])
            @else
                @include('advertisements._card', ['ad' => $placementAd])
            @endif
        @endif
    @empty
        @if (filled($search))
            @if (($searchMembers ?? collect())->isEmpty() && ($searchChannels ?? collect())->isEmpty())
                <section class="kart">@include('redesign.search._empty')</section>
            @endif
        @else
            <section class="kart bos">
                <img src="{{ asset('assets/redesign/empty-folder.svg') }}?v=flat-1" alt="" width="80" height="67" decoding="async" style="display:block;width:80px;max-width:100%;height:auto;object-fit:contain;margin-inline:auto;">
                <b>Henüz yayınlanmış yazı yok</b>
                <p>İlk yazılar yayınlandığında burada görünecek.</p>
            </section>
        @endif
    @endforelse

    @include('layouts._pagination', ['paginator' => $posts])
@endsection
