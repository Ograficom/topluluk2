@foreach ($items as $item)
    @php($r6Platform = \App\Support\ReelLink::PLATFORMS[$item['platform'] ?? ''] ?? null)
    <article class="reel" data-reel="{{ $item['key'] }}" data-tur="{{ $item['platform'] ?? 'site' }}" @if ($item['video']) data-video="{{ $item['video'] }}" @endif @if ($item['embed']) data-gomulu="{{ $item['embed'] }}" @endif aria-label="{{ $item['title'] ?: 'Video' }}">
        <div class="reel-kutu">
            <div class="reel-sahne" data-reel-sahne>
                @if ($item['poster'])<img class="reel-kapak" src="{{ $item['poster'] }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()">@endif
            </div>
            <div class="reel-bilgi">
                @if ($item['user'])<a class="reel-yazar-av" href="{{ $item['author_url'] }}" tabindex="-1" aria-hidden="true"><x-redesign.avatar :user="$item['user']" :size="36" /></a>@endif
                <div class="reel-metin">
                    <div class="reel-yazar">
                        @if ($item['author_url'])<a href="{{ $item['author_url'] }}">{{ $item['author'] }}</a>@elseif ($item['author'])<b>{{ $item['author'] }}</b>@endif
                        @if ($r6Platform)<span>{{ $r6Platform }}</span>@endif
                    </div>
                    @if ($item['title'])<a class="reel-ad" href="{{ $item['url'] }}" @unless ($item['user']) target="_blank" rel="noopener nofollow" @endunless>{{ $item['title'] }}</a>@endif
                </div>
                <div class="reel-eylem">
                    @if ($item['video'] || in_array($item['platform'], ['youtube', 'tiktok', 'facebook'], true))
                        <button type="button" data-reel-ses aria-pressed="false" aria-label="Sesi aç"><x-redesign.icon name="volume-x" class="ses-kapali" /><x-redesign.icon name="volume-2" class="ses-acik" /></button>
                    @endif
                    @if ($item['comments'] !== null)
                        <a href="{{ $item['url'] }}#comments" aria-label="{{ $item['comments'] }} yorum"><x-redesign.icon name="message-circle" />@if ($item['comments'])<small>{{ $item['comments'] }}</small>@endif</a>
                    @else
                        <a href="{{ $item['url'] }}" target="_blank" rel="noopener nofollow" aria-label="{{ $r6Platform }} üzerinde aç"><x-redesign.icon name="external-link" /></a>
                    @endif
                    <button type="button" data-reel-paylas="{{ $item['user'] ? $item['url'] : route('reels.index', ['r' => $item['key']]) }}" aria-label="Paylaş"><x-redesign.icon name="send" /></button>
                </div>
            </div>
        </div>
    </article>
@endforeach
