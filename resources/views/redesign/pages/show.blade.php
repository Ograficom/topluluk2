@extends('layouts.app')

@section('r6', '1')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: $page->title.' — OgraFi hakkında bilgiler, topluluk politikaları ve site içerikleri.')
@section('canonical', $page->canonical_url ?: route('pages.show', $page->slug))
@section('robots', ($page->robots_index ?? true) ? 'index,follow' : 'noindex,follow')
@section('og_type', 'article')
@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description ?: $page->title,
            'url' => $page->canonical_url ?: route('pages.show', $page->slug),
            'inLanguage' => 'tr-TR',
            'isPartOf' => ['@type' => 'WebSite', 'name' => $brandName ?? 'OgraFi', 'url' => route('posts.index')],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush
@if (filled($page->meta_keywords))
    @section('seo_keywords', $page->meta_keywords)
@endif
@if (filled($page->og_image))
    @section('seo_image', $page->og_image)
@endif

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/site-page-feedback.css') }}?v=2">
@endpush
@push('scripts')
    <script src="{{ asset('assets/js/site-page-feedback.js') }}?v=2" defer></script>
@endpush

@section('content')
    @php
        $r6SitePages = \App\Models\SitePage::query()->published()
            ->orderByRaw("CASE WHEN slug = ? THEN 0 ELSE 1 END", ['rules'])
            ->orderBy('footer_sort_order')->orderBy('id')->get(['title', 'slug']);
    @endphp
    <nav class="r6-site-page-tabs" aria-label="Site sayfaları">
        @foreach ($r6SitePages as $siteTab)
            <a href="{{ route('pages.show', $siteTab->slug) }}" @class(['aktif' => $siteTab->slug === $page->slug]) @if ($siteTab->slug === $page->slug) aria-current="page" @endif>{{ $siteTab->title }}</a>
        @endforeach
    </nav>
    <style>
        .r6-site-page-tabs{display:flex;align-items:stretch;gap:18px;height:56px;min-width:0;max-width:100%;padding:0 20px;margin:0 0 8px;background:var(--card);border-radius:14px;box-shadow:inset 0 -1px 0 var(--line);overflow-x:auto;overflow-y:hidden;scrollbar-width:thin;scrollbar-color:var(--line) transparent}
        .r6-site-page-tabs a{position:relative;display:flex;align-items:center;flex:none;white-space:nowrap;font:400 15px/22px var(--font);color:var(--muted);text-decoration:none}
        .r6-site-page-tabs a.aktif{color:var(--ink)}
        .r6-site-page-tabs a.aktif::after{content:"";position:absolute;left:0;right:0;bottom:0;height:2px;border-radius:2px;background:var(--accent)}
        .r6-site-page-tabs a:hover{color:var(--ink)}
        .r6-site-page-tabs a:focus-visible{outline:2px solid var(--accent);outline-offset:-3px}
        @media(max-width:700px){.r6-site-page-tabs{padding:0 16px;gap:16px;border-radius:0}}
    </style>
    <script>
        (() => {
            const tabs = document.querySelector('.r6-site-page-tabs');
            const current = tabs?.querySelector('[aria-current="page"]');
            if (current) tabs.scrollLeft = Math.max(0, current.offsetLeft - tabs.offsetLeft - 16);
        })();
    </script>
    <article class="kart makale sayfa-m">
        <h1>{{ $page->title }}</h1>
        <div class="metin editor">
            {!! $page->content !!}
        </div>
        <footer class="sayfa-alt">
            <span class="adug"><i><x-redesign.icon name="clock" /></i><time datetime="{{ ($page->published_at ?? $page->created_at)->toAtomString() }}">{{ ($page->published_at ?? $page->created_at)->translatedFormat('d F Y') }}</time></span>
            <span class="adug"><i><x-redesign.icon name="eye" /></i>{{ \App\Support\CompactNumber::format($page->views ?? 0) }}</span>
            <span class="site-feedback-actions" style="margin-left:auto;display:flex;gap:8px;align-items:center">
                @if (auth()->check() && auth()->user()->is_admin)
                    <a class="gri" href="{{ \App\Filament\Resources\SitePages\SitePageResource::getUrl('edit', ['record' => $page]) }}"><x-redesign.icon name="pencil" />Düzenle</a>
                @endif
                @include('pages._feedback-trigger')
            </span>
        </footer>
        @include('pages._feedback-panel')
    </article>
@endsection
