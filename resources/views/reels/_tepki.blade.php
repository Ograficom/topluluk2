{{--
    Reels'in tepki düğmesi. Tepki kutusu ve gönderme sitenin ortak kodudur (redesign.js, yorumlardaki .ye düzeni): düğme kutuyu açar;
    kendi tepkin, yoksa en çok verilen tepki toplam sayıyla görünür. Hiç tepki yoksa kalp simgesi durur.
--}}
@php
    $r6Ozet = $item['reactions'] ?? [];
    $r6Benim = $item['mine'] ?? '';
    $r6Ust = $r6Benim ?: ($r6Ozet[0]['emoji'] ?? \App\Support\Reactions::display(null));
    $r6Toplam = array_sum(array_column($r6Ozet, 'count'));
@endphp
<div class="ye reel-tepki" data-r6-tepki data-r6-benim="{{ $r6Benim }}" data-r6-ozet='@json($r6Ozet)'>
    @auth
        <form action="{{ $item['like_url'] }}" method="POST">@csrf
            <button type="button" @class(['ye-t', 'ekle', 'ye-tepki', 'secili' => $r6Benim !== '']) data-emo="{{ $r6Ust }}" aria-haspopup="dialog" aria-pressed="{{ $r6Benim !== '' ? 'true' : 'false' }}" aria-label="Tepki ver"><x-redesign.icon name="heart" class="tepki-kalp" />@include('posts._reaction-symbol', ['emoji' => $r6Ust])<span class="say">{{ $r6Toplam ? \App\Support\CompactNumber::format($r6Toplam) : '' }}</span></button>
        </form>
    @else
        <a class="ye-t ye-tepki" href="{{ route('login') }}" aria-label="Tepki vermek için giriş yap"><x-redesign.icon name="heart" class="tepki-kalp" />@include('posts._reaction-symbol', ['emoji' => $r6Ust])<span class="say">{{ $r6Toplam ? \App\Support\CompactNumber::format($r6Toplam) : '' }}</span></a>
    @endauth
</div>
