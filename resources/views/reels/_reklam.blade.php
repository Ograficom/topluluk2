{{-- Reels içi reklam kutusu. reels.js bunu belirli aralıklarla açık videonun yazar bilgisinin üstüne koyar. --}}
<aside class="rr" data-reel-reklam="{{ route('advertisements.impression', $ad) }}" aria-label="Reklam">
    <a class="rr-gorsel" href="{{ route('advertisements.click', $ad) }}" target="_blank" rel="sponsored nofollow noopener" tabindex="-1" aria-hidden="true"><img src="{{ $ad->imageUrl() }}" alt=""></a>
    <div class="rr-ic">
        <span class="rr-etiket">Reklam{{ filled($ad->advertiser_company_name) ? ' · '.$ad->advertiser_company_name : '' }}</span>
        <b class="rr-baslik">{{ $ad->title ?: ($ad->advertiser_company_name ?: 'Sponsorlu içerik') }}</b>
        <a class="rr-dug" href="{{ route('advertisements.click', $ad) }}" target="_blank" rel="sponsored nofollow noopener">{{ $ad->button_text ?: 'İncele' }}</a>
    </div>
    <button type="button" class="rr-kapat" data-reel-reklam-kapat aria-label="Reklamı kapat"><x-redesign.icon name="x" /></button>
</aside>
