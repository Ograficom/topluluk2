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
    <script src="{{ asset('assets/js/site-page-feedback.js') }}?v=3" defer></script>
@endpush

@section('content')
    @php
        $r6SitePages = \App\Models\SitePage::query()->published()
            ->orderByRaw("CASE WHEN slug = ? THEN 0 ELSE 1 END", ['rules'])
            ->orderBy('footer_sort_order')->orderBy('id')->get(['title', 'slug']);
    @endphp
    <div class="r6-site-page-tabs-wrap">
    <div class="r6-site-page-tabs-scroll">
    <nav class="r6-site-page-tabs" aria-label="Site sayfaları">
        @foreach ($r6SitePages as $siteTab)
            <a href="{{ route('pages.show', $siteTab->slug) }}" @class(['aktif' => $siteTab->slug === $page->slug]) @if ($siteTab->slug === $page->slug) aria-current="page" @endif>{{ $siteTab->title }}</a>
        @endforeach
    </nav>
    </div>
    <button type="button" class="r6-policy-search" id="policy-search-toggle" aria-label="Sayfalarda ara" aria-expanded="false" aria-controls="policy-search-panel"><x-redesign.icon name="search" /></button>
    <div class="r6-policy-search-panel" id="policy-search-panel" hidden>
        <input type="search" aria-label="Sayfalarda ara" placeholder="Sayfalarda ara" id="policy-search-input">
        <div class="r6-policy-results">
            @foreach ($r6SitePages as $siteTab)
                <a href="{{ route('pages.show', $siteTab->slug) }}">{{ $siteTab->title }}</a>
            @endforeach
            <p id="policy-search-empty" hidden>Sonuç bulunamadı.</p>
        </div>
    </div>
    </div>
    <style>
        .r6-site-page-tabs-wrap{position:sticky;top:60px;z-index:19;display:flex;align-items:stretch;gap:8px;width:100%;max-width:100%;min-width:0;box-sizing:border-box;margin:-4px 0 4px;padding:4px 0;background:var(--page)}
        .r6-site-page-tabs-scroll{position:relative;flex:1;min-width:0;border-radius:11px;overflow:hidden}
        .r6-site-page-tabs{display:flex;align-items:center;gap:2px;width:100%;height:32px;min-width:0;max-width:100%;box-sizing:border-box;padding:2px;margin:0;background:var(--card);border:1px solid var(--line);border-radius:11px;overflow-x:auto;overflow-y:hidden;scrollbar-width:none;cursor:grab;user-select:none;-webkit-user-select:none}
        .r6-site-page-tabs::-webkit-scrollbar{display:none}
        .r6-site-page-tabs-scroll::before,.r6-site-page-tabs-scroll::after{content:"";position:absolute;top:1px;bottom:1px;width:24px;z-index:2;pointer-events:none;opacity:0;transition:opacity .18s ease}
        .r6-site-page-tabs-scroll::before{left:1px;border-radius:12px 0 0 12px;background:linear-gradient(to right,var(--card),transparent)}
        .r6-site-page-tabs-scroll::after{right:1px;border-radius:0 12px 12px 0;background:linear-gradient(to left,var(--card),transparent)}
        .r6-site-page-tabs-scroll.has-left::before,.r6-site-page-tabs-scroll.has-right::after{opacity:1}
        .r6-site-page-tabs a{display:flex;align-items:center;justify-content:center;flex:none;height:100%;box-sizing:border-box;padding:0 9px;border-radius:8px;white-space:nowrap;font:400 12px/16px var(--font);color:var(--muted);text-decoration:none;cursor:pointer;-webkit-user-drag:none}
        .r6-site-page-tabs a.aktif{background:var(--chip);color:var(--ink)}
        .r6-site-page-tabs a:hover{background:var(--chip);color:var(--ink)}
        .r6-site-page-tabs a:focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
        .r6-site-page-tabs.is-dragging,.r6-site-page-tabs.is-dragging a{cursor:grabbing}
        @media(max-width:700px){.r6-site-page-tabs-wrap{top:56px;gap:6px}.r6-site-page-tabs-scroll::before,.r6-site-page-tabs-scroll::after{width:18px}}
        @media(prefers-reduced-motion:reduce){.r6-site-page-tabs-scroll::before,.r6-site-page-tabs-scroll::after{transition:none}}
    </style>
    <script>
        (() => {
            const tabs = document.querySelector('.r6-site-page-tabs');
            const current = tabs?.querySelector('[aria-current="page"]');
            if (!tabs) return;
            const wrap = tabs.parentElement;
            const update = () => {
                wrap.classList.toggle('has-left', tabs.scrollLeft > 2);
                wrap.classList.toggle('has-right', tabs.scrollWidth - tabs.clientWidth - tabs.scrollLeft > 2);
            };
            if (current) tabs.scrollLeft = Math.max(0, current.getBoundingClientRect().left - tabs.getBoundingClientRect().left + tabs.scrollLeft - 16);
            let drag = null;
            let suppressClick = false;
            tabs.addEventListener('pointerdown', e => {
                if (e.pointerType !== 'mouse' || e.button !== 0 || tabs.scrollWidth <= tabs.clientWidth) return;
                suppressClick = false;
                drag = {id:e.pointerId,x:e.clientX,left:tabs.scrollLeft,moved:false};
            });
            tabs.addEventListener('dragstart', e => e.preventDefault());
            window.addEventListener('pointermove', e => {
                if (!drag || e.pointerId !== drag.id) return;
                if (!(e.buttons & 1)) { finishDrag(e); return; }
                const dx = e.clientX - drag.x;
                if (!drag.moved && Math.abs(dx) < 5) return;
                if (!drag.moved) {
                    drag.moved = true;
                    tabs.classList.add('is-dragging');
                    tabs.setPointerCapture(e.pointerId);
                }
                e.preventDefault();
                tabs.scrollLeft = drag.left - dx;
            }, {passive:false});
            function finishDrag(e) {
                if (!drag || e.pointerId !== drag.id) return;
                suppressClick = drag.moved;
                drag = null;
                tabs.classList.remove('is-dragging');
                if (tabs.hasPointerCapture(e.pointerId)) tabs.releasePointerCapture(e.pointerId);
                if (suppressClick) setTimeout(() => { suppressClick = false; }, 0);
            }
            window.addEventListener('pointerup', finishDrag);
            window.addEventListener('pointercancel', finishDrag);
            tabs.addEventListener('click', e => {
                if (suppressClick) { e.preventDefault(); e.stopImmediatePropagation(); suppressClick = false; }
            }, true);
            tabs.addEventListener('scroll', update, {passive:true});
            window.addEventListener('resize', update);
            if (typeof ResizeObserver !== 'undefined') new ResizeObserver(update).observe(tabs);
            document.fonts?.ready.then(update);
            update();
        })();
    </script>
    <style>
        .r6-policy-search{flex:none;box-sizing:border-box;width:32px;height:32px;min-height:32px;padding:0;border:1px solid var(--line);border-radius:11px;background:var(--card);color:var(--ink);cursor:pointer;display:grid;place-items:center}
        .r6-policy-search svg{width:16px;height:16px}
        .r6-policy-search-panel{position:absolute;right:0;top:calc(100% + 7px);z-index:15;width:min(320px,100%);box-sizing:border-box;background:var(--card);padding:8px;border:1px solid var(--line);border-radius:12px;box-shadow:0 8px 28px #0002;transform-origin:top right;animation:r6-policy-pop .16s ease-out}
        @keyframes r6-policy-pop{from{opacity:0;transform:translateY(-4px) scale(.98)}to{opacity:1;transform:none}}
        @media(prefers-reduced-motion:reduce){.r6-policy-search-panel{animation:none}}
        .r6-policy-results{max-height:240px;overflow:auto;scrollbar-width:thin;margin-top:5px}
        .r6-policy-search[aria-expanded=true]{color:var(--accent)}
        .r6-policy-search-panel input{width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink)}
        .r6-policy-results a{display:block;padding:9px 10px;border-radius:7px;color:var(--ink);font:400 14px/20px var(--font)}
        .r6-policy-results a:hover,.r6-policy-results a:focus-visible{background:var(--chip);color:var(--accent)}
        .r6-policy-search-panel[hidden],.r6-policy-results a[hidden]{display:none}
        .r6-policy-search:hover{color:var(--accent)}
    </style>
    <script>
        (() => {
            const search = document.getElementById('policy-search-toggle');
            const panel = document.getElementById('policy-search-panel');
            const input = document.getElementById('policy-search-input');
            const links = [...panel.querySelectorAll('a')];
            const closeSearch = (restoreFocus = false) => {
                panel.hidden = true;
                search.setAttribute('aria-expanded','false');
                if (restoreFocus) search.focus({preventScroll:true});
            };
            search.addEventListener('click', () => {
                if (!panel.hidden) { closeSearch(); return; }
                panel.hidden = false;
                search.setAttribute('aria-expanded','true');
                input.focus({preventScroll:true});
            });
            document.addEventListener('pointerdown', e => {
                if (!panel.hidden && !panel.contains(e.target) && !search.contains(e.target)) closeSearch();
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && !panel.hidden) { e.preventDefault(); closeSearch(true); }
            });
            input.addEventListener('input', () => {
                const q = input.value.trim().toLocaleLowerCase('tr-TR');
                links.forEach(a => { a.hidden = !a.textContent.toLocaleLowerCase('tr-TR').includes(q); });
                document.getElementById('policy-search-empty').hidden = links.some(a => !a.hidden);
            });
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
