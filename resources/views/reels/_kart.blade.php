{{--
    Reels içi reklam kutusu; reels.js her videoda yazar bilgisinin üstüne koyar. Reklam engelleyiciler adında "reklam" ya da
    "advertisement" geçen dosya ve adresleri kestiği için kendi reklamlarımız burada düz adlarla sunulur. "Reklam" yazısı kalmalı.
--}}
<aside class="rr" data-reel-kart="{{ route('reels.card.seen', $ad) }}" data-no="{{ $ad->id }}" aria-label="Tanıtım">
    <a class="rr-gorsel" href="{{ route('reels.card.open', $ad) }}" target="_blank" rel="sponsored nofollow noopener" tabindex="-1" aria-hidden="true"><img src="{{ route('reels.card.image', ['advertisement' => $ad, 'v' => $ad->updated_at?->getTimestamp()]) }}" alt=""></a>
    <div class="rr-ic">
        <span class="rr-etiket">Reklam{{ filled($ad->advertiser_company_name) ? ' · '.$ad->advertiser_company_name : '' }}</span>
        <b class="rr-baslik">{{ $ad->title ?: ($ad->advertiser_company_name ?: 'Sponsorlu içerik') }}</b>
        <a class="rr-dug" href="{{ route('reels.card.open', $ad) }}" target="_blank" rel="sponsored nofollow noopener">{{ $ad->button_text ?: 'İncele' }}</a>
    </div>
    <button type="button" class="rr-kapat" data-reel-kart-kapat aria-label="Kapat"><x-redesign.icon name="x" /></button>
</aside>
