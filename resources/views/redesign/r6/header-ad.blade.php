@if (! request()->routeIs('messenger.*', 'settings.*') && ! auth()->user()?->isPro())
    @php
        $headerAd = \Illuminate\Support\Facades\Schema::hasColumn('advertisements', 'show_above_header')
            ? \App\Support\AdContentSafety::placementCampaigns('header')->first()
            : null;
    @endphp
    @if ($headerAd)
        @php($headerCanDeliver = \App\Support\AdContentSafety::allowsCampaign($headerAd, 'header'))
        <section id="r6HeaderAd" aria-label="Reklam" @if ($headerCanDeliver && ! \App\Support\AdContentSafety::isGoogle($headerAd)) data-ad-url="{{ route('advertisements.impression', $headerAd) }}" @endif data-ad-id="{{ $headerAd->id }}">
            <div class="r6-header-ad-inner">
                <span class="r6-header-ad-label">Reklam</span>
                <button type="button" class="r6-header-ad-close" onclick="this.closest('#r6HeaderAd').style.display = 'none'" aria-label="Reklamı kapat"><x-redesign.icon name="x" /></button>
                <div class="r6-header-ad-content">
                    @if (! $headerCanDeliver)
                        {{-- Reserved placement: no creative or impression when delivery is unavailable. --}}
                    @elseif (filled($headerAd->html_code))
                        @include('advertisements._html-creative', ['creativeAd' => $headerAd, 'creativeHeight' => 250])
                    @elseif ($headerAd->imageUrl())
                        <a href="{{ route('advertisements.click', $headerAd) }}" rel="sponsored nofollow" aria-label="{{ $headerAd->title ?: 'Reklamı incele' }}"><img src="{{ $headerAd->imageUrl() }}" alt="{{ $headerAd->title }}" fetchpriority="low"></a>
                    @else
                        <a href="{{ route('advertisements.click', $headerAd) }}" rel="sponsored nofollow" class="r6-header-ad-text"><strong>{{ $headerAd->title }}</strong><span>{{ $headerAd->description }}</span><span>{{ $headerAd->button_text ?: 'İncele' }}</span></a>
                    @endif
                </div>
            </div>
        </section>
        <style>
            #r6HeaderAd{background:var(--card);color:var(--ink);border-bottom:1px solid var(--line)}
            #r6HeaderAd[hidden]{display:none!important}
            .r6-header-ad-inner{position:relative;max-width:1320px;margin:0 auto;height:262px;display:flex;align-items:center;justify-content:center;padding:12px 42px;box-sizing:border-box}
            .r6-header-ad-label{position:absolute;top:10px;left:12px;font-size:11px;color:var(--muted)}
            .r6-header-ad-close{position:absolute;right:8px;top:10px;display:grid;place-items:center;width:28px;height:28px;border:1px solid var(--line);border-radius:50%;background:var(--card);color:var(--ink);cursor:pointer;z-index:2}
            .r6-header-ad-close svg{width:16px;height:16px}
            .r6-header-ad-content{display:flex;align-items:center;justify-content:center;width:100%;max-height:250px;overflow:hidden}
            .r6-header-ad-content iframe:not([popover]){max-height:250px;margin:0!important}
            .r6-header-ad-content img{display:block;max-width:100%;max-height:238px;object-fit:contain}
            .r6-header-ad-text{display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;color:var(--ink)}
            @@media(max-width:900px){
                .r6-header-ad-inner{height:210px;padding:36px 12px 10px}
                .r6-header-ad-content{max-height:164px;min-width:0}
                .r6-header-ad-content iframe:not([popover]){max-height:164px;width:100%}
                .r6-header-ad-content img{max-height:164px;width:auto;height:auto;object-fit:contain}
                .r6-header-ad-label{top:12px}
                .r6-header-ad-close{top:6px;right:10px}
            }
        </style>
        <script>
            (() => {
                const ad = document.getElementById('r6HeaderAd');

                let counted = false;

                const update = () => {
                    ad.hidden = false;
                    if (!ad.hidden && !counted && ad.dataset.adUrl) {
                        counted = true;
                        fetch(ad.dataset.adUrl, {method:'POST',credentials:'same-origin',headers:{'X-CSRF-TOKEN':@json(csrf_token()),'Accept':'application/json'}}).catch(() => {});
                    }
                };

                update();
            })();
        </script>
    @endif
@endif
