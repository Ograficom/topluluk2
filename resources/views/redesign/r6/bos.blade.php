{{-- Boş durum kartı. --}}
<section class="kart bos">
    @if (filled($gorsel ?? null))
        <img src="{{ asset($gorsel) }}" alt="" width="104" height="104" decoding="async" draggable="false" style="display:block;width:104px;height:104px;max-width:100%;object-fit:contain;border-radius:50%;margin-bottom:4px">
    @else
        <x-redesign.icon :name="$ikon ?? 'inbox'" />
    @endif
    <b>{{ $baslik }}</b>
    @if (filled($aciklama ?? null))<p>{{ $aciklama }}</p>@endif
    @if (filled($dugme ?? null) && filled($url ?? null))<a class="mavi" href="{{ $url }}">{{ $dugme }}</a>@endif
</section>
