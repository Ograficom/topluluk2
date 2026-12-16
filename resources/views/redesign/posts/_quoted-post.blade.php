{{-- Yorumla yeniden paylaşılan yazının önizlemesi. --}}
<aside class="alinti-k" aria-label="Alıntılanan gönderi">
    @if ($source)
        <a href="{{ route('posts.show', $source) }}">
            <div class="g">
                <span class="kim-a"><x-redesign.avatar :user="$source->user" :size="20" :name="$source->user ? null : 'OgraFi yazarı'" />{{ $source->user?->displayName() ?? 'OgraFi yazarı' }}</span>
                <b>{!! \App\Support\SpamWordMask::render($source->title) !!}</b>
                @if (filled($source->excerpt))<p>{!! \App\Support\SpamWordMask::render($source->excerpt) !!}</p>@endif
            </div>
            @if ($sourceImage = $source->socialPreviewImageUrl())
                <img src="{{ \App\Support\ListeGorseli::url($sourceImage) }}" alt="" loading="lazy">
            @endif
        </a>
    @else
        <p class="bos-a">Orijinal gönderi artık görüntülenemiyor.</p>
    @endif
</aside>
