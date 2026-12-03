@extends('layouts.app')

@section('r6', '1')
@section('title', filled($search) ? 'Arama sonuçları' : ($seoSettings?->home_seo_title ?: 'OgraFi Forum'))
@section('description', filled($search)
    ? 'OgraFi üzerinde aradığınız konularla ilgili topluluk yazılarını keşfedin.'
    : ($seoSettings?->home_seo_description ?: 'OgraFi forumunda teknoloji, gündem, yaşam ve ilgi alanlarında konuları keşfedin; fikirlerinizi paylaşın, topluluğa katılın.'))
@section('canonical', route('posts.index'))
@section('robots', request()->filled('q') || request()->filled('sort') || request()->filled('period') ? 'noindex,follow' : 'index,follow')
@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $brandName,
            'url' => route('posts.index'),
            'description' => $seoSettings?->home_seo_description ?: 'OgraFi topluluk platformu.',
            'inLanguage' => 'tr-TR',
            'publisher' => ['@type' => 'Organization', 'name' => $brandName, 'url' => route('posts.index')],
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
        <a href="{{ route('posts.index', array_filter(['sort' => $r6YeniSort])) }}" @class(['aktif' => $sort === 'latest'])>Yeni</a>
        <a href="{{ auth()->check() ? route('community.following') : route('login') }}">Abonelikler</a>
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

    @if (filled($search))
        <section class="kart bas-k">
            <span class="ikon-k"><x-redesign.icon name="search" /></span>
            <div class="bk-ic"><h1>“{{ $search }}”</h1><p>{{ $posts->total() }} yazı bulundu</p></div>
            <a class="gri" href="{{ route('posts.index') }}">Aramayı temizle</a>
        </section>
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

        @if (isset($adPositions[$loop->iteration]))
            @include('advertisements._card', ['ad' => $feedAds->get($adPositions[$loop->iteration])])
        @endif
    @empty
        <section class="kart bos">
            <x-redesign.icon name="{{ filled($search) ? 'search-x' : 'newspaper' }}" />
            <b>{{ filled($search) ? 'Aramanla eşleşen yazı yok' : 'Henüz yayınlanmış yazı yok' }}</b>
            <p>{{ filled($search) ? 'Başka sözcüklerle aramayı dene.' : 'İlk yazılar yayınlandığında burada görünecek.' }}</p>
            @if (filled($search))<a class="mavi" href="{{ route('posts.index') }}">Akışa dön</a>@endif
        </section>
    @endforelse

    @include('layouts._pagination', ['paginator' => $posts])
@endsection
