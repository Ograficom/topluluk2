{{-- Boş durum kartı. --}}
<section class="kart bos">
    @if (filled($gorsel ?? null))
        <img src="{{ asset($gorsel) }}" alt="" width="96" height="96" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:96px;height:96px;max-width:100%;object-fit:contain;flex-shrink:0;border-radius:50%;margin:0 auto 4px;">
    @else
        <x-redesign.icon :name="$ikon ?? 'inbox'" />
    @endif
    <b>{{ $baslik }}</b>
    @if (filled($aciklama ?? null))<p>{{ $aciklama }}</p>@endif
    @if (filled($dugme ?? null) && filled($url ?? null))<a class="mavi" href="{{ $url }}">{{ $dugme }}</a>@endif
</section>
