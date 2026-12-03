{{-- Boş durum kartı. --}}
<section class="kart bos">
    <x-redesign.icon :name="$ikon ?? 'inbox'" />
    <b>{{ $baslik }}</b>
    @if (filled($aciklama ?? null))<p>{{ $aciklama }}</p>@endif
    @if (filled($dugme ?? null) && filled($url ?? null))<a class="mavi" href="{{ $url }}">{{ $dugme }}</a>@endif
</section>
