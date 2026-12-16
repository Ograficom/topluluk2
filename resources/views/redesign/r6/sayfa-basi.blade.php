{{-- Sayfa başlığı kartı (tasarımın .bas-k): simge, başlık, açıklama, sağda isteğe bağlı bağlantı. --}}
<section class="kart bas-k">
    @if (filled($ikon ?? null))<span class="ikon-k"><x-redesign.icon :name="$ikon" /></span>@endif
    <div class="bk-ic"><h1>{{ $baslik }}</h1>@if (filled($aciklama ?? null))<p>{{ $aciklama }}</p>@endif</div>
    @if (filled($sagMetin ?? null) && filled($sagUrl ?? null))<a class="gri" href="{{ $sagUrl }}">{{ $sagMetin }}</a>@endif
</section>
