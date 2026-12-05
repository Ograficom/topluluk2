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
                    <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Sub]) aria-pressed="{{ $r6Sub ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><span class="r6-mobile-unsubscribe" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 12h12"/></svg></span><span class="yazi-t">{{ $r6Sub ? 'Abonelikten çık' : 'Abone ol' }}</span></button>
                </form>
                <button type="button" class="hap r6-sub-bell" data-card-sub-bell aria-pressed="{{ $r6Notify ? 'true' : 'false' }}" aria-label="{{ $r6Notify ? 'Kanal bildirimlerini kapat' : 'Kanal bildirimlerini aç' }}">
                    <x-redesign.icon name="bell" class="r6-bell-on" /><x-redesign.icon name="bell-off" class="r6-bell-off" />
                </button>
                @unless ($r6Menu ?? false)
                    <details class="r6-card-sub-menu">
                        <summary class="hap r6-sub-more" aria-label="Abonelik seçenekleri"><x-redesign.icon name="ellipsis" /></summary>
                        <div class="r6-card-sub-options">
                            <button type="button" data-card-unsubscribe><x-redesign.icon name="user-minus" /><span>Abonelikten çık</span></button>
                            <button type="button" data-card-dialog="reactions"><x-redesign.icon name="heart" /><span>Tepkiler</span></button>
                            <button type="button" data-card-dialog="report"><x-redesign.icon name="flag" /><span>Şikâyet et</span></button>
                            <button type="button" data-card-dialog="hide"><x-redesign.icon name="eye-off" /><span>Gizle</span></button>
                        </div>
                        <template data-card-dialog-template="hide">
                            <form method="POST" action="{{ route('posts.hide', $post) }}">
                                @csrf
                                <label><input type="radio" name="scope" value="post" checked> Bu gönderiyi gizle</label>
                                @if ($r6Author && ! auth()->user()->is($r6Author))<label><input type="radio" name="scope" value="author"> Yazarı engelle</label>@endif
                                <label><input type="radio" name="scope" value="channel"> Bu kanaldaki tüm gönderiler</label>
                                <footer><button type="submit">Hazır</button></footer>
                            </form>
                        </template>
                        <template data-card-dialog-template="report">
                            <form method="POST" action="{{ route('posts.report', $post) }}">
                                @csrf
                                <p>Bir neden seçin</p>
                                @foreach (['spam'=>'Spam / istenmeyen içerik','harassment'=>'Hakaret veya taciz','inappropriate'=>'Uygunsuz içerik','copyright'=>'Telif hakkı','misinformation'=>'Yanlış bilgi','other'=>'Diğer'] as $value => $label)
                                    <label><input type="radio" name="reason" value="{{ $value }}" @checked($loop->first)> {{ $label }}</label>
                                @endforeach
                                <footer><button type="submit">Gönder</button></footer>
                            </form>
                        </template>
                        <template data-card-dialog-template="reactions">
                            @if (auth()->user()->isPro())
                                <div data-card-reaction-list data-url="{{ route('posts.reaction-viewers', $post) }}"><p>Yükleniyor…</p></div>
                            @else
                                <p>Tepki veren kişilerin listesi PRO üyelerine özeldir.</p><a class="r6-card-pro-link" href="{{ route('pro.index') }}">PRO ayrıcalıklarını keşfet</a>
                            @endif
                        </template>

                    </details>
                @endunless
            </div>
        @elseif ($r6Author && ! auth()->user()->is($r6Author))
            @php
                $r6Sub = in_array((int) $r6Author->id, \App\Support\ViewerState::followingIds(), true);
                $r6Notify = ! in_array((int) $r6Author->id, array_map('intval', (array) data_get(auth()->user()->notification_preferences, 'muted_authors', [])), true);
            @endphp
            <div class="r6-card-subscription" data-card-subscription>
                <form action="{{ route('users.follow', $r6Author) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6Sub ? '1' : '0' }}" data-r6-acik="Abonelikten çık" data-r6-kapali="Abone ol">
                    @csrf
                    <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Sub]) aria-pressed="{{ $r6Sub ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><span class="r6-mobile-unsubscribe" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 12h12"/></svg></span><span class="yazi-t">{{ $r6Sub ? 'Abonelikten çık' : 'Abone ol' }}</span></button>
                </form>
                <button type="button" class="hap r6-sub-bell" data-card-sub-bell aria-pressed="{{ $r6Notify ? 'true' : 'false' }}" aria-label="{{ $r6Notify ? 'Yazar bildirimlerini kapat' : 'Yazar bildirimlerini aç' }}">
                    <x-redesign.icon name="bell" class="r6-bell-on" /><x-redesign.icon name="bell-off" class="r6-bell-off" />
                </button>
                @unless ($r6Menu ?? false)
                    <details class="r6-card-sub-menu">
                        <summary class="hap r6-sub-more" aria-label="Abonelik seçenekleri"><x-redesign.icon name="ellipsis" /></summary>
                        <div class="r6-card-sub-options">
                            <button type="button" data-card-unsubscribe><x-redesign.icon name="user-minus" /><span>Abonelikten çık</span></button>
                            <button type="button" data-card-dialog="reactions"><x-redesign.icon name="heart" /><span>Tepkiler</span></button>
                            <button type="button" data-card-dialog="report"><x-redesign.icon name="flag" /><span>Şikâyet et</span></button>
                            <button type="button" data-card-dialog="hide"><x-redesign.icon name="eye-off" /><span>Gizle</span></button>
                        </div>
                        <template data-card-dialog-template="hide">
                            <form method="POST" action="{{ route('posts.hide', $post) }}">
                                @csrf
                                <label><input type="radio" name="scope" value="post" checked> Bu gönderiyi gizle</label>
                                @if ($r6Author && ! auth()->user()->is($r6Author))<label><input type="radio" name="scope" value="author"> Yazarı engelle</label>@endif
                                    <footer><button type="submit">Hazır</button></footer>
                            </form>
                        </template>
                        <template data-card-dialog-template="report">
                            <form method="POST" action="{{ route('posts.report', $post) }}">
                                @csrf
                                <p>Bir neden seçin</p>
                                @foreach (['spam'=>'Spam / istenmeyen içerik','harassment'=>'Hakaret veya taciz','inappropriate'=>'Uygunsuz içerik','copyright'=>'Telif hakkı','misinformation'=>'Yanlış bilgi','other'=>'Diğer'] as $value => $label)
                                    <label><input type="radio" name="reason" value="{{ $value }}" @checked($loop->first)> {{ $label }}</label>
                                @endforeach
                                <footer><button type="submit">Gönder</button></footer>
                            </form>
                        </template>
                        <template data-card-dialog-template="reactions">
                            @if (auth()->user()->isPro())
                                <div data-card-reaction-list data-url="{{ route('posts.reaction-viewers', $post) }}"><p>Yükleniyor…</p></div>
                            @else
                                <p>Tepki veren kişilerin listesi PRO üyelerine özeldir.</p><a class="r6-card-pro-link" href="{{ route('pro.index') }}">PRO ayrıcalıklarını keşfet</a>
                            @endif
                        </template>

                    </details>
                @endunless
            </div>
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
