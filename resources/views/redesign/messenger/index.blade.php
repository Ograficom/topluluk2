@extends('layouts.app')

{{--
    Mesajlar (yeni tasarım): konuşma listesi. Veriler CommunityController@messenger'dan gelir: conversations (karşıdaki kişi,
    son mesaj, okunmamış sayısı; 20'şer), messageUsageCount, messageUsagePercent.
    "Kişi ya da mesaj ara" ve "Sadece okunmamışlar" bu sayfadaki konuşmaları tarayıcıda süzer. Satırın ⋯ menüsü (fareyle
    üstüne gelince ya da klavyeyle) eski sayfadaki formların aynısı: messenger.conversations.action, action = read | unread | delete.
    Dokunmatik ekranda satırda menü yok: sohbeti açmak okundu sayar; "Okunmamış olarak işaretle" ve "Konuşmayı sil" sohbetin ⋮ menüsünde.
--}}

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Mesajlar')

@push('head')
    <style id="ografi-messenger-skeleton-styles">
        [data-messenger-skeleton] {
            --pm-sk-base: #e3e3e3;
            --pm-sk-shine: rgba(255,255,255,.58);
        }
        html[data-theme="dark"] [data-messenger-skeleton] {
            --pm-sk-base: #37393c;
            --pm-sk-shine: rgba(255,255,255,.075);
        }
        /* Short lists stay natural; only the conversation rows scroll, not the header or quota. */
        [data-messenger-skeleton] .kon-liste {
            max-height: 576px;
            max-height: clamp(216px, 58dvh, 576px);
            overflow-y: auto;
            overscroll-behavior-y: contain;
            scrollbar-width: thin;
            scrollbar-color: var(--line) transparent;
        }
        [data-messenger-skeleton] .konusma .avk { width: 48px; height: 48px; }
        [data-messenger-skeleton] .konusma .kon-ac { min-width: 0; }
        /* Keep the hover surface inside the card without moving the row or its hit area. */
        [data-messenger-skeleton] .kon-liste > .konusma {
            isolation: isolate;
            box-shadow: none;
            border: 0;
        }
        [data-messenger-skeleton] .kon-liste > .konusma:is(:hover, :focus-within, :has(.kon-menu [aria-expanded="true"])) {
            background: transparent;
        }
        [data-messenger-skeleton] .kon-liste > .konusma::before {
            content: "";
            position: absolute;
            inset: 3px 8px;
            z-index: -1;
            pointer-events: none;
            border-radius: 14px;
            background-color: transparent;
            transition: background-color .15s ease;
        }
        @media (hover: hover) and (pointer: fine) {
            html:not(.ografi-messenger-loading) [data-messenger-skeleton] .kon-liste > .konusma:hover::before {
                background-color: var(--chip);
            }
        }
        html:not(.ografi-messenger-loading) [data-messenger-skeleton] .kon-liste > .konusma:has(:focus-visible, .kon-menu [aria-expanded="true"])::before {
            background-color: var(--chip);
        }
        @media (prefers-reduced-motion: reduce) {
            [data-messenger-skeleton] .kon-liste > .konusma::before { transition: none; }
        }
        [data-messenger-skeleton] .kon-liste:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: -2px;
        }
        /* Fixed positioning keeps the action menu outside the scrolling list's clipping box. */
        [data-messenger-skeleton] .kon-menu > .menu-k {
            position: fixed;
            inset: auto;
            width: min(260px, calc(100vw - 16px));
        }
        [data-messenger-skeleton] .konusma:has(.kon-menu [aria-expanded="true"]) { z-index: 5; }
        [data-messenger-skeleton] .pm-empty-art {
            display: block; width: 96px; height: 96px; max-width: 100%;
            flex-shrink: 0; margin: 0 auto 4px;
        }
        @media (max-width: 700px) {
            [data-messenger-skeleton] .kon-liste { max-height: clamp(216px, 52dvh, 432px); }
        }

        @keyframes ografi-messenger-shimmer {
            from { background-position: 150% 0; }
            to { background-position: -150% 0; }
        }
        @keyframes ografi-messenger-reveal {
            from { opacity: .8; }
            to { opacity: 1; }
        }
        .ografi-messenger-loading [data-messenger-skeleton] :is(
            .sayfa-bas > h1, .sayfa-bas > a, .ara-k, .suz-s > span,
            .suz-s .anah .g > b, .suz-s .anahtar, .konusma .avk,
            .konusma .s1 > b, .konusma .s1 > time, .konusma .s2 > p,
            .konusma .say-r, .kon-bos > :is(.pm-empty-art,b,p,a),
            .kullanim > :is(span,b)
        ) {
            position: relative;
            visibility: hidden;
            pointer-events: none;
        }
        .ografi-messenger-loading [data-messenger-skeleton] :is(
            .sayfa-bas > h1, .sayfa-bas > a, .ara-k, .suz-s > span,
            .suz-s .anah .g > b, .suz-s .anahtar, .konusma .avk,
            .konusma .s1 > b, .konusma .s1 > time, .konusma .s2 > p,
            .konusma .say-r, .kon-bos > :is(.pm-empty-art,b,p,a),
            .kullanim > :is(span,b)
        )::after {
            content: ""; position: absolute; inset: 0; z-index: 2;
            visibility: visible; pointer-events: none; border-radius: 999px;
            background: var(--pm-sk-base) linear-gradient(90deg,transparent 30%,var(--pm-sk-shine) 50%,transparent 70%);
            background-size: 220% 100%;
            animation: ografi-messenger-shimmer 1.7s linear infinite;
        }
        .ografi-messenger-loading [data-messenger-skeleton] :is(
            .sayfa-bas > h1, .suz-s > span, .suz-s .anah .g > b,
            .konusma .s1 > b, .konusma .s1 > time, .konusma .s2 > p,
            .kon-bos > :is(b,p), .kullanim > :is(span:not(.cubuk),b)
        )::after {
            top: 50%; bottom: auto; right: auto; width: 100%;
            height: 11px; transform: translateY(-50%);
        }
        .ografi-messenger-loading [data-messenger-skeleton] .sayfa-bas > h1::after { height: 15px; }
        .ografi-messenger-loading [data-messenger-skeleton] .konusma .s1 > b::after { width: 46%; max-width: 146px; }
        .ografi-messenger-loading [data-messenger-skeleton] .konusma .s2 > p::after { width: 72%; max-width: 246px; }
        .ografi-messenger-loading [data-messenger-skeleton] .konusma:nth-child(even) .s1 > b::after { width: 34%; }
        .ografi-messenger-loading [data-messenger-skeleton] .konusma:nth-child(even) .s2 > p::after { width: 58%; }
        .ografi-messenger-loading [data-messenger-skeleton] .kon-bos > .pm-empty-art::after { border-radius: 20px; }
        .ografi-messenger-loading [data-messenger-skeleton] .kon-menu { visibility: hidden; pointer-events: none; }
        .ografi-messenger-loading [data-messenger-skeleton] .konusma { box-shadow: none; pointer-events: none; }
        .ografi-messenger-ready [data-messenger-skeleton] { animation: ografi-messenger-reveal .18s ease-out both; }
        @media (prefers-reduced-motion: reduce) {
            .ografi-messenger-loading [data-messenger-skeleton] *::after,
            .ografi-messenger-ready [data-messenger-skeleton] { animation: none !important; }
        }
        /* Dokunma efekti: basınca hemen (80 ms) tepki, tarayıcının tıklama gecikmesi yok */
        [data-messenger-skeleton] :is(.kon-ac,.sayfa-bas > a,.ara-k,.anah,.kon-menu button,.kon-menu .menu-k :is(a,button)) {
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        [data-messenger-skeleton] .kon-liste > .konusma::before { transition-duration: .08s; }
        html:not(.ografi-messenger-loading) [data-messenger-skeleton] .kon-liste > .konusma:has(.kon-ac:active)::before {
            background-color: var(--chip);
            transition-duration: 0s;
        }
        [data-messenger-skeleton] .konusma .avk { transition: transform .08s ease-out; }
        [data-messenger-skeleton] .konusma:has(.kon-ac:active) .avk { transform: scale(.94); }
        [data-messenger-skeleton] .sayfa-bas > a { transition: transform .08s ease-out, filter .08s ease-out; }
        [data-messenger-skeleton] .sayfa-bas > a:active { transform: scale(.95); filter: brightness(.9); }
        [data-messenger-skeleton] .ara-k { transition: filter .08s ease-out; }
        [data-messenger-skeleton] .ara-k:active:not(:focus-within) { filter: brightness(.95); }
        [data-messenger-skeleton] .anah { transition: opacity .08s ease-out; }
        [data-messenger-skeleton] .anah:active { opacity: .7; }
        [data-messenger-skeleton] .kon-menu .menu-k :is(a,button):active { background: var(--chip); }
        @media (prefers-reduced-motion: reduce) {
            [data-messenger-skeleton] :is(.konusma .avk,.sayfa-bas > a) { transform: none !important; transition: none; }
        }
    </style>
    <script>
        (() => {
            const root = document.documentElement;
            const loading = 'ografi-messenger-loading';
            const ready = 'ografi-messenger-ready';
            let watchdog;
            const reveal = () => {
                clearTimeout(watchdog);
                if (!root.classList.contains(loading)) return;
                root.classList.remove(loading);
                root.classList.add(ready);
                setTimeout(() => root.classList.remove(ready), 220);
            };
            root.classList.add(loading);
            // iOS'ta :active dokunma efektleri ancak bir dokunma dinleyicisiyle çalışır
            document.addEventListener('touchstart', () => {}, {passive: true});
            watchdog = setTimeout(reveal, 3000);
            const loaded = () => {
                const art = document.querySelector('[data-messenger-skeleton] .pm-empty-art img');
                if (!art || art.complete) return reveal();
                art.addEventListener('load', reveal, {once:true});
                art.addEventListener('error', reveal, {once:true});
                if (art.complete) reveal();
            };
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', loaded, {once:true});
            else loaded();
            window.addEventListener('pageshow', event => { if (event.persisted) reveal(); });
            document.addEventListener('focusin', event => {
                if (event.target.closest?.('[data-messenger-skeleton]')) reveal();
            });
        })();
    </script>
@endpush

@section('content')
    @php
        $r6Ben = auth()->user();
        // Saatler: kullanıcının seçtiği saat dilimi (Ayarlar), seçmemişse Türkiye saati (sitenin öteki saatleri gibi).
        $r6Tz = filled($r6Ben?->timezone) && $r6Ben->timezone !== 'UTC' && in_array($r6Ben->timezone, timezone_identifiers_list(), true)
            ? $r6Ben->timezone
            : 'Europe/Istanbul';
        $r6Simdi = now($r6Tz);
        $r6Gunler = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
        $r6Aylar = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
        $r6Zaman = function ($t) use ($r6Tz, $r6Simdi, $r6Gunler, $r6Aylar): string {
            $t = $t->copy()->timezone($r6Tz);
            if ($t->isSameDay($r6Simdi)) {
                return $t->format('H:i');
            }
            if ($t->isSameDay($r6Simdi->copy()->subDay())) {
                return 'Dün';
            }
            if ($t->greaterThanOrEqualTo($r6Simdi->copy()->subDays(6)->startOfDay())) {
                return $r6Gunler[$t->dayOfWeek];
            }

            return $t->year === $r6Simdi->year ? $t->day.' '.$r6Aylar[$t->month - 1] : $t->format('d.m.Y');
        };
        // Son mesajın önizlemesi: alıntı satırları ("> ") atlanır; yazısız mesajda dosya ya da GIF söylenir.
        $r6Onizleme = function ($m): string {
            if (! $m) {
                return 'Henüz mesaj gönderilmedi';
            }
            if (filled($m->body)) {
                $satirlar = preg_split('/\R/u', (string) $m->body);
                $yanit = array_filter($satirlar, fn ($s) => ! str_starts_with(ltrim($s), '>'));
                $metin = trim(implode(' ', $yanit !== [] ? $yanit : array_map(fn ($s) => ltrim(ltrim($s), '> '), $satirlar)));

                return \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $metin), 110);
            }
            if ($m->attachment_path) {
                $tur = (string) $m->attachment_mime;

                return str_starts_with($tur, 'image/') ? 'Fotoğraf' : (str_starts_with($tur, 'video/') ? 'Video' : ($m->attachment_name ?: 'Dosya'));
            }

            return filled($m->gif_url) ? 'GIF' : 'Henüz mesaj gönderilmedi';
        };
    @endphp

    <section class="kart mesaj-liste" data-konusma-liste data-messenger-skeleton>
        <div class="sayfa-bas">
            <h1>Mesajlar</h1>
            <a class="mavi" href="{{ route('members.index') }}"><x-redesign.icon name="square-pen" />Yeni mesaj</a>
        </div>
        <label class="ara-k">
            <x-redesign.icon name="search" />
            <input type="search" placeholder="Kişi ya da mesaj ara" aria-label="Kişi ya da mesaj ara" autocomplete="off" data-mesaj-ara>
        </label>
        <div class="suz-s">
            <span>Özel mesajlar</span>
            <label class="anah">
                <span class="g"><b>Sadece okunmamışlar</b></span>
                <input type="checkbox" role="switch" aria-label="Sadece okunmamış mesajları göster" data-pm-unread-filter>
                <i class="anahtar"></i>
            </label>
        </div>

        @if ($conversations->isNotEmpty())
            <div class="kon-liste" data-messenger-scroll tabindex="0" role="region" aria-label="Konuşma listesi">
                @foreach ($conversations as $conversation)
                    @php
                        $person = $conversation->participants->first();
                        $last = $conversation->latestMessage;
                        $unread = (int) $conversation->unread_count;
                        $own = $last && (int) $last->user_id === (int) $r6Ben->id;
                        $menuId = 'r6Kon'.$conversation->id;
                    @endphp
                    <div @class(['konusma', 'okunmamis' => $unread > 0]) data-konusma data-pm-id="{{ $conversation->id }}" data-kullanici="{{ $person?->publicUsername() }}">
                        <a class="kon-ac" href="{{ route('messenger.show', $conversation) }}">
                            <span class="avk">
                                <x-redesign.avatar :user="$person" :size="48" :name="$person ? null : 'OgraFi üyesi'" />
                                @if ($person?->isOnline())<i class="cevrim" title="Çevrimiçi"></i>@endif
                            </span>
                            <div class="g">
                                <div class="s1">
                                    <b>{{ $person?->displayName() ?? 'OgraFi üyesi' }}</b>
                                    @if ($last)
                                        <time datetime="{{ $last->created_at->toAtomString() }}" title="{{ $last->created_at->copy()->timezone($r6Tz)->format('d.m.Y, H:i') }}">{{ $r6Zaman($last->created_at) }}</time>
                                    @endif
                                </div>
                                <div class="s2">
                                    <p>@if ($own)Sen: @endif{{ $r6Onizleme($last) }}</p>
                                    @if ($unread > 0)
                                        <span class="say-r">{{ $unread > 99 ? '99+' : $unread }}<span class="sr"> okunmamış mesaj</span></span>
                                    @endif
                                </div>
                            </div>
                        </a>
                        <span class="acilir sag-ac kon-menu">
                            <button type="button" class="idug" data-r6-ac="{{ $menuId }}" aria-expanded="false" aria-haspopup="menu" aria-controls="{{ $menuId }}" aria-label="{{ $person?->displayName() ?? 'OgraFi üyesi' }}: konuşma seçenekleri"><x-redesign.icon name="ellipsis" /></button>
                            <span class="menu-k" id="{{ $menuId }}" role="menu" hidden>
                                <form action="{{ route('messenger.conversations.action', $conversation) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="action" value="{{ $unread > 0 ? 'read' : 'unread' }}">
                                    <button type="submit" role="menuitem"><x-redesign.icon :name="$unread > 0 ? 'mail-open' : 'mail'" />{{ $unread > 0 ? 'Okundu olarak işaretle' : 'Okunmamış olarak işaretle' }}</button>
                                </form>
                                <form action="{{ route('messenger.conversations.action', $conversation) }}" method="POST" data-delete-conversation>
                                    @csrf
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" role="menuitem" class="kirmizi"><x-redesign.icon name="trash-2" />Konuşmayı sil</button>
                                </form>
                            </span>
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="bos kon-bos" data-pm-empty hidden>
                <span class="pm-empty-art" aria-hidden="true" style="width:64px;height:64px;">
                    <img src="{{ asset('assets/redesign/empty-unread.svg') }}?v=1" alt="" width="64" height="64" decoding="async" draggable="false" style="display:block;width:64px;height:64px;max-width:100%;object-fit:contain;">
                </span>
                <b>Okunmamış mesaj yok</b>
                <p>Bu sayfadaki bütün konuşmaları okumuşsun.</p>
            </div>
            <div class="bos kon-bos" data-ara-bos hidden>
                <x-redesign.icon name="search-x" />
                <b>Sonuç bulunamadı</b>
                <p>Bu sayfadaki konuşmalarda eşleşen kişi ya da mesaj yok.</p>
            </div>
        @else
            <div class="bos kon-bos">
                <span class="pm-empty-art" aria-hidden="true">
                    <img src="{{ asset('assets/redesign/empty-conversations.svg') }}?v=1" alt="" width="96" height="96" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:96px;height:96px;max-width:100%;object-fit:contain;">
                </span>
                <b>Henüz konuşman yok</b>
                <p>Bir üyenin profilinden ona mesaj gönderebilirsin.</p>
                <a class="mavi" href="{{ route('members.index') }}">Üyeleri keşfet</a>
            </div>
        @endif

        @if (auth()->user()->isPro())
                <div class="kullanim"><span>Mesaj kullanımı</span><b>Sınırsız · Pro</b></div>
            @else
                <div class="kullanim">
            <span>Günlük mesaj kullanımı</span>
            <span class="cubuk" role="progressbar" aria-label="Mesaj kullanım oranı" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $messageUsagePercent }}"><i style="width:{{ $messageUsagePercent }}%"></i></span>
            <b>{{ $messageUsageCount }} / 50 mesaj</b>
        </div>
            @endif
    </section>
    @include('layouts._pagination', ['paginator' => $conversations])
@endsection

@push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-delete-conversation]').forEach((form) => {
                Object.assign(form.dataset, { confirm: 'Bu konuşma mesaj listenden kaldırılacak.', confirmTitle: 'Konuşma kaldırılsın mı?', confirmOk: 'Kaldır', confirmDanger: '' });
            });

            // Arama ve "Sadece okunmamışlar": bu sayfadaki satırlar süzülür.
            const box = document.querySelector('[data-konusma-liste]');
            const rows = Array.from(box?.querySelectorAll('[data-konusma]') || []);
            if (!rows.length) return;
            const scrollList = box?.querySelector('[data-messenger-scroll]');
            if (scrollList) {
                const closeRowMenus = () => {
                    scrollList.querySelectorAll('.kon-menu button[aria-expanded="true"]').forEach(button => button.click());
                };
                const positionMenu = (menu) => {
                    if (menu.hidden) return;
                    const opener = menu.parentElement.querySelector('[data-r6-ac]');
                    if (!opener) return;
                    const rect = opener.getBoundingClientRect();
                    const bounds = menu.getBoundingClientRect();
                    const header = document.querySelector('header.ust')?.getBoundingClientRect();
                    const top = Math.max(8, (header?.bottom || 0) + 8);
                    const bottom = window.innerHeight - 8;
                    const down = rect.bottom + 6;
                    const y = down + bounds.height <= bottom ? down : Math.max(top, rect.top - bounds.height - 6);
                    menu.style.left = Math.max(8, Math.min(rect.right - bounds.width, window.innerWidth - bounds.width - 8)) + 'px';
                    menu.style.top = y + 'px';
                };
                const observer = new MutationObserver(records => {
                    records.forEach(record => positionMenu(record.target));
                });
                scrollList.querySelectorAll('.kon-menu > .menu-k').forEach(menu => {
                    observer.observe(menu, {attributes:true, attributeFilter:['hidden']});
                });
                scrollList.addEventListener('scroll', closeRowMenus, {passive:true});
                window.addEventListener('scroll', closeRowMenus, {passive:true});
                window.addEventListener('resize', closeRowMenus);
                box.querySelector('[data-mesaj-ara]')?.addEventListener('input', closeRowMenus);
                box.querySelector('[data-pm-unread-filter]')?.addEventListener('change', closeRowMenus);
            }
            const filter = box.querySelector('[data-pm-unread-filter]');
            const search = box.querySelector('[data-mesaj-ara]');
            const emptyUnread = box.querySelector('[data-pm-empty]');
            const emptySearch = box.querySelector('[data-ara-bos]');
            const fold = (text) => String(text || '').toLocaleLowerCase('tr-TR').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ı/g, 'i');
            const texts = new Map(rows.map((row) => [row, fold([
                row.querySelector('.s1 b')?.textContent,
                row.dataset.kullanici,
                row.querySelector('.s2 p')?.textContent,
            ].join(' '))]));

            const apply = () => {
                const query = fold(search?.value.trim());
                let visible = 0;
                rows.forEach((row) => {
                    const show = (!filter?.checked || row.classList.contains('okunmamis')) && (!query || texts.get(row).includes(query));
                    row.hidden = !show;
                    row.classList.toggle('ilk', show && visible === 0);
                    if (show) visible++;
                });
                if (emptySearch) emptySearch.hidden = !(query && visible === 0);
                if (emptyUnread) emptyUnread.hidden = !(!query && filter?.checked && visible === 0);
            };
            filter?.addEventListener('change', apply);
            search?.addEventListener('input', apply);
            apply();
        })();
    </script>
@endpush
