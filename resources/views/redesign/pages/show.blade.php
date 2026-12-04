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
        .r6-site-page-tabs{display:flex;align-items:stretch;gap:18px;height:56px;min-width:0;max-width:100%;padding:0 20px;margin:0;background:var(--card);border-radius:14px;box-shadow:inset 0 -1px 0 var(--line);overflow-x:auto;overflow-y:hidden;scrollbar-width:none}
        .r6-site-page-tabs-wrap{position:relative;min-width:0;margin-bottom:8px;border-radius:14px;overflow:hidden}
        .r6-site-page-tabs::-webkit-scrollbar{display:none}
        .r6-site-page-tabs-scroll::before,.r6-site-page-tabs-scroll::after{content:"";position:absolute;top:0;bottom:1px;width:32px;z-index:2;pointer-events:none;opacity:0;transition:opacity .18s ease}
        .r6-site-page-tabs-scroll::before{left:0;background:linear-gradient(to right,var(--card),transparent)}
        .r6-site-page-tabs-scroll::after{right:0;background:linear-gradient(to left,var(--card),transparent)}
        .r6-site-page-tabs-scroll.has-left::before,.r6-site-page-tabs-scroll.has-right::after{opacity:1}
        .r6-site-page-tabs a{position:relative;display:flex;align-items:center;flex:none;white-space:nowrap;font:400 15px/22px var(--font);color:var(--muted);text-decoration:none}
        .r6-site-page-tabs a.aktif{color:var(--ink)}
        .r6-site-page-tabs a.aktif::after{content:"";position:absolute;left:0;right:0;bottom:0;height:2px;border-radius:2px;background:var(--accent)}
        .r6-site-page-tabs a:hover{color:var(--ink)}
        .r6-site-page-tabs a:focus-visible{outline:2px solid var(--accent);outline-offset:-3px}
        @media(max-width:700px){.r6-site-page-tabs{padding:0 16px;gap:16px;border-radius:0}.r6-site-page-tabs-wrap{border-radius:0}.r6-site-page-tabs-scroll::before,.r6-site-page-tabs-scroll::after{width:24px}}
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
        .r6-policy-search{flex:none;border:0;background:var(--card);color:var(--ink);width:44px;cursor:pointer;display:grid;place-items:center}
        .r6-policy-search-panel{position:absolute;right:0;top:calc(100% + 7px);z-index:15;width:min(320px,100%);box-sizing:border-box;background:var(--card);padding:8px;border:1px solid var(--line);border-radius:12px;box-shadow:0 8px 28px #0002;transform-origin:top right;animation:r6-policy-pop .16s ease-out}
        @keyframes r6-policy-pop{from{opacity:0;transform:translateY(-4px) scale(.98)}to{opacity:1;transform:none}}
        @media(prefers-reduced-motion:reduce){.r6-policy-search-panel{animation:none}}
        .r6-policy-results{max-height:240px;overflow:auto;scrollbar-width:thin;margin-top:5px}
        .r6-policy-search[aria-expanded=true]{color:var(--accent)}
        .r6-policy-search-panel input{width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink)}
        .r6-policy-results a{display:block;padding:9px 10px;border-radius:7px;color:var(--ink);font:400 14px/20px var(--font)}
        .r6-policy-results a:hover,.r6-policy-results a:focus-visible{background:var(--chip);color:var(--accent)}
        .r6-policy-shade{position:fixed;z-index:9999;background:rgba(20,25,35,.16);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);touch-action:none;overscroll-behavior:contain}
        html.r6-policy-locked,html.r6-policy-locked body{overflow:hidden!important;overscroll-behavior:none!important}
        .r6-policy-tour{position:fixed;z-index:10000;width:320px;max-width:calc(100vw - 24px);box-sizing:border-box;padding:16px;background:#1a73e8;color:white;border-radius:8px;font:14px/1.5 system-ui,sans-serif}
        .r6-policy-tour[hidden],.r6-policy-search-panel[hidden],.r6-policy-results a[hidden]{display:none}
        .r6-policy-tour:before{content:"";position:absolute;left:var(--tip,24px);top:-8px;border-left:8px solid transparent;border-right:8px solid transparent;border-bottom:8px solid #1a73e8}
        .r6-policy-tour.above:before{top:auto;bottom:-8px;border-bottom:0;border-top:8px solid #1a73e8}
        .r6-policy-tour strong{font-size:16px;display:block;color:white}
        .r6-policy-tour p{margin:8px 0 14px;color:white}
        .r6-policy-tour-actions{display:flex;align-items:center;gap:12px}
        .r6-policy-tour-actions span{margin-right:auto}
        .r6-policy-tour-actions button{border:0;background:transparent;color:white;padding:8px 10px;cursor:pointer;font:inherit}
        .r6-policy-tour-actions .next{background:white;color:#1a73e8;border-radius:4px;font-weight:600}
        .r6-site-page-tabs-wrap{display:flex;gap:8px;border-radius:0;overflow:visible;align-items:stretch}
        .r6-site-page-tabs-scroll{position:relative;flex:1;min-width:0;border-radius:8px;overflow:hidden}
        .r6-site-page-tabs{border-radius:8px;box-sizing:border-box;width:100%;height:48px;padding:0 16px;gap:16px;cursor:grab;user-select:none;-webkit-user-select:none}
        .r6-site-page-tabs a{cursor:inherit;-webkit-user-drag:none}
        .r6-site-page-tabs.is-dragging,.r6-site-page-tabs.is-dragging a{cursor:grabbing}
        .r6-site-page-tabs-wrap{width:100%;max-width:100%;box-sizing:border-box}
        .r6-policy-search{width:48px;min-height:48px;border-radius:8px;flex:none}
        .r6-policy-search:hover{color:var(--accent)}
        @media(max-width:700px){.r6-site-page-tabs-wrap{gap:6px}.r6-policy-search{width:44px}}
    </style>
    <div class="r6-policy-tour" id="policy-tour" role="region" aria-label="Sayfa öğreticisi" hidden>
        <strong id="policy-tour-title"></strong>
        <p id="policy-tour-text" aria-live="polite"></p>
        <div class="r6-policy-tour-actions">
            <span id="policy-tour-count"></span>
            <button type="button" id="policy-tour-back">Atla</button>
            <button type="button" class="next" id="policy-tour-next">İleri</button>
        </div>
    </div>
    <script>
        (() => {
            const tabs = document.querySelector('.r6-site-page-tabs');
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
            const key = 'ografi-policy-tour-v1';
            try { if (localStorage.getItem('ografi-tutorials-repeat') === '0' && localStorage.getItem(key)) return; } catch {}
            const tour = document.getElementById('policy-tour');
            document.body.appendChild(tour);
            const shades = Array.from({length:4}, () => {
                const el = document.createElement('div');
                el.className = 'r6-policy-shade';
                el.setAttribute('aria-hidden','true');
                document.body.appendChild(el);
                return el;
            });
            const headerBottom = () => {
                let bottom = 0;
                document.querySelectorAll('header, [role="banner"], .site-header').forEach(el => {
                    const r = el.getBoundingClientRect(), p = getComputedStyle(el).position;
                    if (r.top < 100 && r.bottom > 0 && (p === 'fixed' || p === 'sticky' || r.top >= 0)) bottom = Math.max(bottom,r.bottom);
                });
                return Math.min(bottom, window.innerHeight / 3);
            };
            const scrollY = window.scrollY;
            if (tabs.getBoundingClientRect().top < headerBottom() + 12 || tabs.getBoundingClientRect().bottom > window.innerHeight - 200) {
                window.scrollTo({top:Math.max(0,scrollY + tabs.getBoundingClientRect().top - headerBottom() - 16),behavior:'instant'});
            }
            const lockedY = window.scrollY;
            const lockedX = window.scrollX;
            document.documentElement.classList.add('r6-policy-locked');
            const preventScroll = e => { if (!tour.contains(e.target)) e.preventDefault(); };
            const keepPosition = () => { if (window.scrollY !== lockedY || window.scrollX !== lockedX) window.scrollTo(lockedX,lockedY); };
            window.addEventListener('wheel',preventScroll,{passive:false});
            window.addEventListener('touchmove',preventScroll,{passive:false});
            window.addEventListener('scroll',keepPosition);
            const shadeRect = (el,x,y,w,h) => Object.assign(el.style,{left:x+'px',top:y+'px',width:Math.max(0,w)+'px',height:Math.max(0,h)+'px'});

            const back = document.getElementById('policy-tour-back');
            const next = document.getElementById('policy-tour-next');
            const steps = [
                ['Yeni menü konumu','Tüm politikalarımıza ve topluluk kurallarımıza artık buradan ulaşabilirsiniz.'],
                ['Devamı için kaydırın','Menüyü sağa veya sola kaydırarak diğer sayfalara ulaşabilirsiniz.'],
                ['Arama yapabilirsiniz','Aradığınız sayfayı bulmak için arama özelliğini kullanabilirsiniz.']
            ];
            let step = 0;
            const position = () => {
                if (tour.hidden) return;
                const r = (step === 2 ? search : tabs).getBoundingClientRect();
                const vw = window.innerWidth, vh = window.innerHeight;
                const x1 = Math.max(0,r.left-3), x2 = Math.min(vw,r.right+3);
                const y1 = Math.max(headerBottom(),r.top-3), y2 = Math.max(y1,Math.min(vh,r.bottom+3));
                shadeRect(shades[0],0,0,vw,y1);
                shadeRect(shades[1],0,y2,vw,vh-y2);
                shadeRect(shades[2],0,y1,x1,y2-y1);
                shadeRect(shades[3],x2,y1,vw-x2,y2-y1);
                const anchor = step === 0 ? r.left + 28 : step === 1 ? r.right - 20 : r.left + r.width / 2;
                const width = tour.offsetWidth, height = tour.offsetHeight;
                const left = Math.max(12, Math.min(anchor - 28, window.innerWidth - width - 12));
                const above = r.bottom + height + 12 > window.innerHeight && r.top - headerBottom() > height + 12;
                tour.classList.toggle('above', above);
                tour.style.left = left + 'px';
                tour.style.top = Math.max(headerBottom()+12, Math.min(above ? r.top - height - 10 : r.bottom + 10, window.innerHeight - height - 8)) + 'px';
                tour.style.setProperty('--tip', Math.max(8, Math.min(width - 24, anchor - left - 8)) + 'px');
                tour.style.visibility = r.bottom < 0 || r.top > window.innerHeight ? 'hidden' : 'visible';
            };
            const render = () => {
                document.getElementById('policy-tour-title').textContent = steps[step][0];
                document.getElementById('policy-tour-text').textContent = steps[step][1];
                document.getElementById('policy-tour-count').textContent = (step + 1) + '/3';
                back.textContent = step ? 'Geri' : 'Atla';
                next.textContent = step === 2 ? 'Anladım' : 'İleri';
                tour.hidden = false;
                position();
            };
            const finish = () => {
                tour.hidden = true;
                shades.forEach(el => el.remove());
                document.documentElement.classList.remove('r6-policy-locked');
                window.removeEventListener('wheel',preventScroll);
                window.removeEventListener('touchmove',preventScroll);
                window.removeEventListener('scroll',keepPosition);
                try { localStorage.setItem(key, '1'); } catch {}
                window.removeEventListener('resize', position);
                window.removeEventListener('scroll', position, true);
                document.removeEventListener('keydown', escapeTour);
            };
            const escapeTour = e => { if (e.key === 'Escape') finish(); };
            back.addEventListener('click', () => { if (step === 0) finish(); else { step--; render(); } });
            next.addEventListener('click', () => { if (step === 2) finish(); else { step++; render(); } });
            window.addEventListener('resize', position);
            window.addEventListener('scroll', position, true);
            document.addEventListener('keydown', escapeTour);
            requestAnimationFrame(render);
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
