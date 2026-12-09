@php
    $recommendationAd = request()->routeIs('posts.show') && !auth()->user()?->isPro()
        ? \App\Support\AdContentSafety::placementCampaigns('recommendations')->first()
        : null;
    $recommendationCanDeliver = $recommendationAd
        && \App\Support\AdContentSafety::allowsCampaign($recommendationAd, 'recommendations');
@endphp
@if ($recommendationAd)
    <section id="recommendations-ad" class="kutu reklam card sidebar-ad-widget" aria-label="Öneriler kutusu üstü reklam" style="box-sizing:border-box;width:100%;min-width:0;max-width:100%;margin:12px 0 8px;padding:16px;border:0;border-radius:var(--r-card,20px);background:var(--card,var(--card-bg,#fff));color:var(--ink,var(--text-color,#212529))">
        <div class="r6-ad-head" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 12px;min-height:24px">
            <div style="display:flex;align-items:center;gap:8px;font:500 11px/16px var(--font,system-ui);text-transform:uppercase">
                <span style="color:var(--muted,#777)">Reklam</span>
                <span style="color:var(--accent,var(--color-primary,#1769ff))">Kampanya</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px">
                <span class="acilir sag-ac" style="position:relative;display:inline-flex">
                    <button type="button" aria-expanded="false" aria-haspopup="menu" aria-label="Reklam seçenekleri" data-recommendations-menu style="display:grid;place-items:center;width:24px;height:24px;border:0;background:transparent;color:var(--muted,#777);cursor:pointer"><x-redesign.icon name="ellipsis" style="width:16px;height:16px" /></button>
                    <span class="menu-k" id="recommendations-ad-options" role="menu" hidden style="position:absolute;top:100%;right:0;z-index:10;min-width:180px">
                        <button type="button" data-ad-pro-open>Reklamları kaldır</button>
                        <button type="button" data-recommendations-advertiser>Reklamveren hakkında</button>
                    </span>
                </span>
                <button type="button" aria-label="Kapat" data-ad-pro-open style="display:grid;place-items:center;width:24px;height:24px;border:0;border-radius:50%;background:var(--chip,#eee);color:var(--ink,#222);cursor:pointer"><x-redesign.icon name="x" style="width:16px;height:16px" /></button>
            </div>
        </div>
        <div style="min-height:110px;min-width:0;overflow-wrap:anywhere">
            @if ($recommendationCanDeliver)
                @if (filled($recommendationAd->html_code))
                    @include('advertisements._html-creative', ['creativeAd' => $recommendationAd, 'creativeHeight' => 110])
                @elseif ($recommendationAd->imageUrl())
                    <a href="{{ route('advertisements.click', $recommendationAd) }}" rel="sponsored nofollow" style="display:block;margin:0 0 12px">
                        <img src="{{ $recommendationAd->imageUrl() }}" alt="{{ $recommendationAd->title }}" loading="lazy" style="display:block;width:100%;height:auto;max-height:250px;object-fit:contain;border-radius:12px">
                    </a>
                @endif
                @if (filled($recommendationAd->title))<b>{{ $recommendationAd->title }}</b>@endif
                @if (filled($recommendationAd->description))<p>{{ \Illuminate\Support\Str::limit($recommendationAd->description, 150) }}</p>@endif
                @if (filled($recommendationAd->button_text) && filled($recommendationAd->target_url))
                    <a class="mavi tam" href="{{ route('advertisements.click', $recommendationAd) }}" rel="sponsored nofollow">{{ $recommendationAd->button_text }}</a>
                @endif
            @endif
        </div>
        <dialog id="recommendations-advertiser-dialog" class="r6-advertiser-dialog" aria-labelledby="recommendations-advertiser-title">
            <div class="r6-advertiser-header">
                <h2 id="recommendations-advertiser-title">Reklamveren hakkında</h2>
                <button type="button" aria-label="Kapat" onclick="this.closest('dialog').close()"><x-redesign.icon name="x" /></button>
            </div>
            <p>{{ $recommendationAd->advertiser_company_name ?: 'Resmi şirket adı henüz belirtilmemiş.' }}</p>
        </dialog>
    </section>
    <script>
    (() => {
        const card = document.getElementById('recommendations-ad');
        if (!card) return;
        const button = card.querySelector('[data-recommendations-menu]');
        const menu = card.querySelector('#recommendations-ad-options');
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
        @if ($recommendationCanDeliver && !\App\Support\AdContentSafety::isGoogle($recommendationAd) && (filled($recommendationAd->html_code) || $recommendationAd->imageUrl() || filled($recommendationAd->title) || filled($recommendationAd->description)))
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver(entries => {
                    if (!entries.some(entry => entry.isIntersecting)) return;
                    observer.disconnect();
                    fetch(@json(route('advertisements.impression', $recommendationAd)), {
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
