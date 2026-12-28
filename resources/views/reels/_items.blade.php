@foreach ($items as $item)
    @php($r6Platform = \App\Support\ReelLink::PLATFORMS[$item['platform'] ?? ''] ?? null)
    <article @class(['reel', 'yatay' => $item['landscape']]) data-reel="{{ $item['key'] }}" data-tur="{{ $item['platform'] ?? 'site' }}" @if ($item['landscape']) style="--oran:1.7778" @endif @if ($item['video']) data-video="{{ $item['video'] }}" @endif @if ($item['embed']) data-gomulu="{{ $item['embed'] }}" @endif aria-label="{{ $item['title'] ?: 'Video' }}">
        <div class="reel-sahne" data-reel-sahne>
            @if ($item['poster'])<img class="reel-kapak" src="{{ $item['poster'] }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()">@endif
        </div>
        <div class="reel-eylem">
            @if ($item['like_url'])
                @auth
                    <button type="button" data-reel-begen="{{ $item['like_url'] }}" aria-pressed="{{ $item['liked'] ? 'true' : 'false' }}" aria-label="{{ $item['liked'] ? 'Beğeniyi geri al' : 'Beğen' }}"><x-redesign.icon name="heart" /><small data-sayi="{{ $item['likes'] }}">{{ $item['likes'] ? number_format($item['likes'], 0, ',', '.') : '' }}</small></button>
                @else
                    <a href="{{ route('login') }}" aria-label="Beğenmek için giriş yap"><x-redesign.icon name="heart" /><small>{{ $item['likes'] ? number_format($item['likes'], 0, ',', '.') : '' }}</small></a>
                @endauth
                @if ($item['comments_url'] ?? null)
                    <button type="button" data-reel-yorum="{{ $item['comments_url'] }}" aria-expanded="false" aria-label="Yorumlar"><x-redesign.icon name="message-circle" /><small>{{ $item['comments'] ? number_format($item['comments'], 0, ',', '.') : '' }}</small></button>
                @else
                    <a href="{{ $item['url'] }}#comments" aria-label="{{ $item['comments'] }} yorum"><x-redesign.icon name="message-circle" /><small>{{ $item['comments'] ? number_format($item['comments'], 0, ',', '.') : '' }}</small></a>
                @endif
            @endif
            <button type="button" data-reel-paylas="{{ $item['internal'] ? $item['url'] : route('reels.index', ['r' => $item['key']]) }}" aria-label="Paylaş"><x-redesign.icon name="reply" class="paylas-i" /></button>
        </div>
        <div class="reel-bilgi">
            <div class="reel-yazar">
                @if ($item['user'])
                    <a href="{{ $item['author_url'] }}" tabindex="-1" aria-hidden="true"><x-redesign.avatar :user="$item['user']" :size="42" /></a>
                @else
                    <span class="reel-av" aria-hidden="true"><x-redesign.icon name="square-play" /></span>
                @endif
                <div class="reel-ad">
                    <div class="reel-ad-ust">
                        @if ($item['author_url'])<a href="{{ $item['author_url'] }}">{{ $item['author'] }}</a>@else<b>{{ $item['author'] ?: $r6Platform }}</b>@endif
                        @if ($item['user'])@include('reels._rozetler', ['user' => $item['user']])@endif
                    </div>
                    @if ($item['place'] && ($item['user'] || $item['author']))<span class="reel-yer">{{ $item['place'] }}</span>@endif
                </div>
                @if ($item['user'])
                    @guest
                        <a class="reel-abone" href="{{ route('login') }}">Abone ol</a>
                    @elseif (! auth()->user()->is($item['user']))
                        @php($r6Sub = in_array((int) $item['user']->id, \App\Support\ViewerState::followingIds(), true))
                        <form action="{{ route('users.follow', $item['user']) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6Sub ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                            @csrf
                            <button type="submit" @class(['reel-abone', 'oldu' => $r6Sub]) aria-pressed="{{ $r6Sub ? 'true' : 'false' }}"><span class="yazi-t">{{ $r6Sub ? 'Abonesin' : 'Abone ol' }}</span></button>
                        </form>
                    @endguest
                @endif
            </div>
            @if ($item['title'])<p class="reel-baslik">{{ $item['title'] }}</p>@endif
            <a class="reel-ac" href="{{ $item['url'] }}" @unless ($item['internal']) target="_blank" rel="noopener nofollow" @endunless>{{ $item['internal'] ? 'Yazıyı aç' : $r6Platform.' üzerinde aç' }}</a>
        </div>
    </article>
@endforeach
