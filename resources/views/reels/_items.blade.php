@foreach ($items as $item)
    @php($r6Platform = \App\Support\ReelLink::PLATFORMS[$item['platform'] ?? ''] ?? null)
    <article @class(['reel', 'yatay' => $item['landscape']]) data-reel="{{ $item['key'] }}" data-tur="{{ $item['platform'] ?? 'site' }}" @if ($item['landscape']) style="--oran:1.7778" @endif @if ($item['video']) data-video="{{ $item['video'] }}" @endif @if ($item['sound']['replaced'] ?? false) data-ses="{{ $item['sound']['url'] }}" @endif @if ($item['embed']) data-gomulu="{{ $item['embed'] }}" @endif aria-label="{{ $item['title'] ?: 'Video' }}">
        <div class="reel-sahne" data-reel-sahne>
            @if ($item['poster'])<img class="reel-kapak" src="{{ $item['poster'] }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()">@endif
        </div>
        <div class="reel-eylem">
            @if ($item['like_url'])
                @include('reels._tepki', ['item' => $item])
                @if ($item['comments_url'] ?? null)
                    <button type="button" data-reel-yorum="{{ $item['comments_url'] }}" aria-expanded="false" aria-label="Yorumlar"><x-redesign.icon name="message-circle" /><small>{{ $item['comments'] ? number_format($item['comments'], 0, ',', '.') : '' }}</small></button>
                @else
                    <a href="{{ $item['url'] }}#comments" aria-label="{{ $item['comments'] }} yorum"><x-redesign.icon name="message-circle" /><small>{{ $item['comments'] ? number_format($item['comments'], 0, ',', '.') : '' }}</small></a>
                @endif
            @endif
            <button type="button" data-reel-paylas="{{ $item['internal'] ? $item['url'] : route('reels.index', ['r' => $item['key']]) }}" aria-label="Paylaş"><x-redesign.icon name="reply" class="paylas-i" /></button>
            @if ($item['save_url'] ?? null)
                @auth
                    <form class="reel-kaydet" action="{{ $item['save_url'] }}" method="POST" data-r6-gecis data-r6-alan="bookmarked" data-r6-durum="{{ $item['saved'] ? '1' : '0' }}" data-r6-acik="Favorilerden çıkar" data-r6-kapali="Favorilere ekle" data-r6-dolu @if (\App\Support\ViewerState::hasBookmarkFolders() && ($item['folder_url'] ?? null)) data-r6-klasorler="{{ $item['folder_choices'] }}" data-r6-tasi="{{ $item['folder_url'] }}" @endif>
                        @csrf
                        <button type="submit" aria-pressed="{{ $item['saved'] ? 'true' : 'false' }}" aria-label="{{ $item['saved'] ? 'Favorilerden çıkar' : 'Favorilere ekle' }}"><x-redesign.icon name="bookmark" @class(['kayitli' => $item['saved']]) /></button>
                    </form>
                @else
                    <a class="reel-kaydet" href="{{ route('login') }}" aria-label="Favorilere eklemek için giriş yap"><x-redesign.icon name="bookmark" /></a>
                @endauth
            @endif
            @php($r6Ses = $item['sound'] ?? null)
            <div class="reel-ses" data-reel-ses-alan data-ad="{{ $r6Ses['name'] ?? 'Özgün ses · '.($item['author'] ?: $r6Platform) }}" @if ($r6Ses['page'] ?? null) data-sayfa="{{ $r6Ses['page'] }}" data-kullan="{{ $r6Ses['reusable'] ? 'Bu sesi kullan' : 'Bu sesin videoları' }}" @endif data-kaynak="{{ $r6Platform }}">
                <button type="button" data-reel-ses aria-pressed="false" aria-label="Sesi aç">
                    <span class="reel-plak">@if ($item['poster'])<img src="{{ $item['poster'] }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()">@elseif ($item['user'])<x-redesign.avatar :user="$item['user']" :size="28" />@endif<x-redesign.icon name="music" class="plak-nota" /></span>
                    <x-redesign.icon name="volume-x" class="ses-kapali" />
                </button>
                <span class="reel-notalar" aria-hidden="true"><x-redesign.icon name="music" /><x-redesign.icon name="music" /></span>
            </div>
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
        @if ($loop->first && ($acilis ?? false))@include('reels._iskelet')@endif
    </article>
@endforeach
