{{-- Yazının yazar satırı: avatar (kanal simgesi köşesinde), ad, kanal, zaman, abone ol / takip et. --}}
@php
    $r6Author = $post->user;
    $r6Channel = $post->channel;
    $r6Time = $post->published_at ?? $post->created_at;
@endphp
<div class="yazar">
    <a class="yavk" href="{{ $r6Author ? route('profiles.show', $r6Author) : route('posts.index') }}" aria-label="{{ $r6Author?->displayName() ?? 'OgraFi yazarı' }}">
        <x-redesign.avatar :user="$r6Author" :size="40" :name="$r6Author ? null : 'OgraFi yazarı'" />
        @if ($r6Channel)<x-redesign.channel-icon :channel="$r6Channel" class="mini" />@endif
    </a>
    <div class="ad">
        <b>
            <a href="{{ $r6Author ? route('profiles.show', $r6Author) : route('posts.index') }}">{{ $r6Author?->displayName() ?? 'OgraFi yazarı' }}</a>
            @if ($r6Author?->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif
            <x-redesign.dogrulama :user="$r6Author" />
        </b>
        <span>
            @if ($r6Channel)<em><a href="{{ route('channels.show', $r6Channel) }}">{{ $r6Channel->name }}</a></em>@endif
            <time datetime="{{ $r6Time?->toAtomString() }}">{{ $r6Time?->diffForHumans() }}</time>
            @include('posts._edit-history', ['post' => $post])
        </span>
    </div>
    @auth
        @if ($r6Channel)
            @php($r6Sub = in_array((int) $r6Channel->id, \App\Support\ViewerState::channelIds(), true))
            @php($r6Notify = ! in_array((int) $r6Channel->id, array_map('intval', (array) data_get(auth()->user()->notification_preferences, 'muted_channels', [])), true))
            <div class="r6-card-subscription" data-card-subscription>
                <form action="{{ route('channels.subscribe', $r6Channel) }}" method="POST" data-r6-gecis data-r6-alan="subscribed" data-r6-durum="{{ $r6Sub ? '1' : '0' }}" data-r6-acik="Abonelikten çık" data-r6-kapali="Abone ol">
                    @csrf
                    <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Sub]) aria-pressed="{{ $r6Sub ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><span class="yazi-t">{{ $r6Sub ? 'Abonelikten çık' : 'Abone ol' }}</span></button>
                </form>
                <button type="button" class="hap r6-sub-bell" data-card-sub-bell aria-pressed="{{ $r6Notify ? 'true' : 'false' }}" aria-label="{{ $r6Notify ? 'Kanal bildirimlerini kapat' : 'Kanal bildirimlerini aç' }}">
                    <x-redesign.icon name="bell" class="r6-bell-on" /><x-redesign.icon name="bell-off" class="r6-bell-off" />
                </button>
                @unless ($r6Menu ?? false)
                    <details class="r6-card-sub-menu">
                        <summary class="hap r6-sub-more" aria-label="Abonelik seçenekleri"><x-redesign.icon name="ellipsis" /></summary>
                        <div class="r6-card-sub-options">
                            <a href="{{ route('channels.show', $r6Channel) }}"><x-redesign.icon name="layers" /><span>Kanalı görüntüle</span></a>
                            <a href="{{ route('posts.show', $post) }}"><x-redesign.icon name="file-text" /><span>Gönderiyi görüntüle</span></a>
                            <a href="{{ route('subscriptions.index') }}"><x-redesign.icon name="settings" /><span>Abonelikleri yönet</span></a>
                        </div>
                    </details>
                @endunless
            </div>
        @elseif ($r6Author && ! auth()->user()->is($r6Author))
            @php($r6Follow = in_array((int) $r6Author->id, \App\Support\ViewerState::followingIds(), true))
            <form action="{{ route('users.follow', $r6Author) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6Follow ? '1' : '0' }}" data-r6-acik="Takiptesin" data-r6-kapali="Takip et">
                @csrf
                <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Follow]) aria-pressed="{{ $r6Follow ? 'true' : 'false' }}" aria-label="{{ $r6Follow ? 'Takiptesin' : 'Takip et' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $r6Follow ? 'Takiptesin' : 'Takip et' }}</span></button>
            </form>
        @endif
    @else
        @if ($r6Channel)
            <a class="hap abone" href="{{ route('login') }}" aria-label="Abone olmak için giriş yap"><x-redesign.icon name="plus" /><span class="yazi-t">Abone ol</span></a>
        @endif
    @endauth
    @if ($r6Menu ?? false)
        @include('posts._post-menu', ['post' => $post])
    @endif
</div>
