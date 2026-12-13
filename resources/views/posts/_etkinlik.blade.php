{{-- Etkinlik / canlı tartışma (2026-12-13): başlangıç saati olan yazıda geri sayım, "Canlı" rozeti ve canlıyken yorumların
     kendiliğinden yenilenmesi (topluluk.js). Değişken: $post --}}
@php
    $r6EtkinlikDurum = $post->eventState();
    $r6EtkinlikBas = $post->event_starts_at;
    $r6EtkinlikBit = $post->event_ends_at ?? $r6EtkinlikBas?->copy()->addHours(2);
    $r6EtkinlikDilim = auth()->user()?->timezone ?: config('app.timezone');
@endphp
@if ($r6EtkinlikDurum && $r6EtkinlikBas)
    <div @class(['r6-etkinlik', 'canli' => $r6EtkinlikDurum === 'live', 'bitti' => $r6EtkinlikDurum === 'ended'])
         data-r6-etkinlik data-baslangic="{{ $r6EtkinlikBas->toIso8601String() }}" data-bitis="{{ $r6EtkinlikBit->toIso8601String() }}"
         data-yorumlar="{{ route('posts.show', $post) }}">
        <span class="r6-etkinlik-ikon" aria-hidden="true"><x-redesign.icon name="{{ $r6EtkinlikDurum === 'live' ? 'radio' : 'calendar' }}" /></span>
        <div class="r6-etkinlik-metin">
            <b data-r6-etkinlik-baslik>
                @if ($r6EtkinlikDurum === 'live') Canlı tartışma sürüyor
                @elseif ($r6EtkinlikDurum === 'upcoming') Canlı tartışma yakında
                @else Etkinlik sona erdi
                @endif
            </b>
            <span>
                <time datetime="{{ $r6EtkinlikBas->toIso8601String() }}">{{ $r6EtkinlikBas->copy()->setTimezone($r6EtkinlikDilim)->locale('tr')->translatedFormat('j F, H:i') }}</time>
                – <time datetime="{{ $r6EtkinlikBit->toIso8601String() }}">{{ $r6EtkinlikBit->copy()->setTimezone($r6EtkinlikDilim)->format('H:i') }}</time>
                <span data-r6-etkinlik-sayac aria-live="polite"></span>
            </span>
        </div>
        @if ($r6EtkinlikDurum !== 'ended')
            <a class="r6-etkinlik-dug" href="#comments">{{ $r6EtkinlikDurum === 'live' ? 'Katıl' : 'Yorumlar' }}</a>
        @endif
    </div>
@endif
