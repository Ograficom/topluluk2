{{-- Shared campaign widget: reserve the same layout whether or not the creative can load. --}}
@php
    $widgetCanDeliver = \App\Support\AdContentSafety::allowsCampaign($widgetAd, $widgetPlacement);
@endphp
@if ($widgetAd)
    <section id="{{ $widgetId }}" class="kutu reklam card sidebar-ad-widget" aria-label="{{ $widgetLabel }}" style="box-sizing:border-box;width:100%;min-width:0;max-width:100%;margin:8px 0;padding:16px;border:0;border-radius:var(--r-card,20px);background:var(--card,var(--card-bg,#fff));color:var(--ink,var(--text-color,#212529))">
        <div class="r6-ad-head" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 12px;min-height:24px">
            <div style="display:flex;align-items:center;gap:8px;font:500 11px/16px var(--font,system-ui);text-transform:uppercase">
                <span style="color:var(--muted,#777)">Reklam</span>
                @if (preg_match('~adsbygoogle|googlesyndication\.com|googleadservices\.com|doubleclick\.net~i', (string) ($widgetAd?->html_code ?? '')) !== 1)<span style="color:var(--accent,var(--color-primary,#1769ff))">Kampanya</span>@endif
            </div>
            <div style="display:flex;align-items:center;gap:8px">
                <span class="acilir sag-ac" style="position:relative;display:inline-flex">
                    <button type="button" aria-expanded="false" aria-haspopup="menu" aria-label="Reklam seçenekleri" data-recommendations-menu style="display:grid;place-items:center;width:24px;height:24px;border:0;background:transparent;color:var(--muted,#777);cursor:pointer"><x-redesign.icon name="ellipsis" style="width:16px;height:16px" /></button>
                    <span class="menu-k" id="{{ $widgetId }}-options" role="menu" hidden style="position:absolute;top:100%;right:0;z-index:10;min-width:180px">
                        <button type="button" data-ad-pro-open>Reklamları kaldır</button>
                        <button type="button" data-recommendations-advertiser>Reklamveren hakkında</button>
                    </span>
                </span>
                <button type="button" aria-label="Reklamı kapat" onclick="this.closest('section').style.display = 'none'" style="display:grid;place-items:center;width:24px;height:24px;border:0;border-radius:50%;background:var(--chip,#eee);color:var(--ink,#222);cursor:pointer"><x-redesign.icon name="x" style="width:16px;height:16px" /></button>
            </div>
        </div>
        <div style="min-height:110px;min-width:0;overflow-wrap:anywhere">
            @if ($widgetCanDeliver)
                @if (filled($widgetAd->html_code))
                    @include('advertisements._html-creative', ['creativeAd' => $widgetAd, 'creativeHeight' => 110])
                @elseif ($widgetAd->imageUrl())
                    <a href="{{ route('advertisements.click', $widgetAd) }}" rel="sponsored nofollow" style="display:block;margin:0 0 12px">
                        <img src="{{ $widgetAd->imageUrl() }}" alt="{{ $widgetAd->title }}" loading="lazy" style="display:block;width:100%;height:auto;max-height:250px;object-fit:contain;border-radius:12px">
                    </a>
                @endif
                @if (filled($widgetAd->title))<b>{{ $widgetAd->title }}</b>@endif
                @if (filled($widgetAd->description))<p>{{ \Illuminate\Support\Str::limit($widgetAd->description, 150) }}</p>@endif
                @if (filled($widgetAd->button_text) && filled($widgetAd->target_url))
                    <a class="mavi tam" href="{{ route('advertisements.click', $widgetAd) }}" rel="sponsored nofollow">{{ $widgetAd->button_text }}</a>
                @endif
            @endif
        </div>
        <dialog id="{{ $widgetId }}-advertiser-dialog" class="r6-advertiser-dialog" aria-labelledby="{{ $widgetId }}-advertiser-title">
            <div class="r6-advertiser-header">
                <h2 id="{{ $widgetId }}-advertiser-title">Reklamveren hakkında</h2>
                <button type="button" aria-label="Kapat" onclick="this.closest('dialog').close()"><x-redesign.icon name="x" /></button>
            </div>
            @include('advertisements._advertiser-info', ['ad' => $widgetAd])
        </dialog>
    </section>
    <script>
    (() => {
        const card = document.getElementById(@json($widgetId));
        if (!card) return;
        const button = card.querySelector('[data-recommendations-menu]');
        const menu = document.getElementById(@json($widgetId.'-options'));
        const close = () => { menu.hidden = true; button.setAttribute('aria-expanded', 'false'); };
        button.addEventListener('click', () => {
            menu.hidden = !menu.hidden;
            button.setAttribute('aria-expanded', String(!menu.hidden));
        });
        document.addEventListener('click', event => { if (!card.contains(event.target)) close(); });
        card.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
        card.querySelector('[data-recommendations-advertiser]').addEventListener('click', () => {
            close();
            card.querySelector('dialog').showModal();
        });
        @if ($widgetCanDeliver && !\App\Support\AdContentSafety::isGoogle($widgetAd) && (filled($widgetAd->html_code) || $widgetAd->imageUrl() || filled($widgetAd->title) || filled($widgetAd->description)))
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver(entries => {
                    if (!entries.some(entry => entry.isIntersecting)) return;
                    observer.disconnect();
                    fetch(@json(route('advertisements.impression', $widgetAd)), {
                        method: 'POST', credentials: 'same-origin',
                        headers: {'X-CSRF-TOKEN': @json(csrf_token()), 'Accept':'application/json'}
                    }).catch(() => {});
                }, {threshold: 0.5});
                observer.observe(card);
            }
        @endif
    })();
    </script>
@endif
