{{-- Bir ayar bölümünün başı: geri bağlantısı, başlık, kısa açıklama. $ust: geri dönülecek bölüm (yoksa ayarların listesi). --}}
@php
    $r6Geri = isset($ust) ? route('settings.section', $ust) : route('settings.edit');
@endphp
<a class="geri-l" href="{{ $r6Geri }}"><x-redesign.icon name="arrow-left" />{{ isset($ust) ? $r6Bolumler[$ust]['baslik'] : 'Ayarlar' }}</a>
<h1>{{ $baslik }}</h1>
@if (filled($aciklama ?? null))
    <p class="acik">{{ $aciklama }}</p>
@endif
