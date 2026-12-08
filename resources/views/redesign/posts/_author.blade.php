{{-- Yazının yazar satırı: avatar (kanal simgesi köşesinde), ad, kanal, zaman, abone ol / takip et. --}}
@php
    $r6Author = $post->user;
    $r6Channel = $post->channel;
    $r6Time = $post->published_at ?? $post->created_at;
@endphp
@php
    $coauthorList = $post->advertisement_id ? collect() : $post->coauthors;
    if (auth()->check() && $coauthorList->isNotEmpty()) {
        $coauthorList = $coauthorList->reject(fn ($coauthor) => \App\Services\PostCollaboration::blocked(auth()->user(), $coauthor));
    }
@endphp
<div @class(['yazar', 'r6-coauthor-header' => $coauthorList->isNotEmpty()])>
    @if ($coauthorList->isNotEmpty())
        <span class="post-coauthor-avatar-stack" style="display:inline-flex;align-items:center;flex:none;isolation:isolate;vertical-align:middle">
    @endif
    <a class="yavk" href="{{ $r6Author ? route('profiles.show', $r6Author) : route('posts.index') }}" aria-label="{{ $r6Author?->displayName() ?? 'OgraFi yazarı' }}">
        <x-redesign.avatar :user="$r6Author" :size="40" :name="$r6Author ? null : 'OgraFi yazarı'" />
        @if ($r6Channel && $coauthorList->isEmpty())<x-redesign.channel-icon :channel="$r6Channel" class="mini" />@endif
    </a>
    @if ($coauthorList->isNotEmpty())
            @include('posts._coauthors', ['post' => $post, 'coauthorList' => $coauthorList, 'avatarsOnly' => true])
        </span>
    @endif
    <div class="ad">
        <b @if ($coauthorList->isNotEmpty()) style="flex-wrap:wrap" @endif>
            @if ($coauthorList->isNotEmpty())<span class="r6-primary-author-name">@endif
            <a href="{{ $r6Author ? route('profiles.show', $r6Author) : route('posts.index') }}">{{ $r6Author?->displayName() ?? 'OgraFi yazarı' }}</a>
            @if ($r6Author?->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif
            <x-redesign.dogrulama :user="$r6Author" />
            @if ($coauthorList->isNotEmpty())</span>@endif
            @include('posts._coauthors', ['post' => $post, 'coauthorList' => $coauthorList])
        </b>
        <span>
            @if ($r6Channel)<em><a href="{{ route('channels.show', $r6Channel) }}">{{ $r6Channel->name }}</a></em>@endif
            <time datetime="{{ $r6Time?->toAtomString() }}">{{ $r6Time?->diffForHumans() }}</time>
            @include('posts._edit-history', ['post' => $post])
            @if ($post->pinned_at && request()->routeIs('profiles.show'))<span title="Profile sabitlendi" aria-label="Profile sabitlendi"><x-redesign.icon name="pin" /> Sabitlendi</span>@endif
        </span>
    </div>
    <div class="r6-post-header-actions" @auth data-member-post-actions @else data-guest-post-actions @endauth>
    @if (! $post->advertisement_id && ! $post->is_spam && $post->is_published && (! $post->is_adult || auth()->user()?->show_adult_content) && \App\Support\PostSummaryText::isLong(\App\Support\PostSummaryText::plain((string) $post->body)))
        @if (auth()->user()?->isPro())
            <button type="button" class="hap r6-summary-trigger" aria-label="Kısaca" data-post-summary="{{ route('posts.summary', $post) }}" style="display:inline-flex;align-items:center;gap:4px;white-space:nowrap;flex-shrink:0" aria-haspopup="dialog" aria-expanded="false"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 3L7.5 7.5L12 9L7.5 10.5L6 15L4.5 10.5L0 9L4.5 7.5Z"/><path d="M13 4H23V6H13ZM13 10H23V12H13ZM7 17H23V19H7Z"/><path d="M1 17H4V19H1Z"/></svg><span class="r6-summary-trigger-label">Kısaca</span></button>
        @else
            <button type="button" class="hap r6-summary-trigger" data-ad-pro-open aria-haspopup="dialog" aria-controls="r6AdProDialog" style="display:inline-flex;align-items:center;gap:4px;white-space:nowrap;flex-shrink:0" aria-label="Kısaca — PRO üyelik"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 3L7.5 7.5L12 9L7.5 10.5L6 15L4.5 10.5L0 9L4.5 7.5Z"/><path d="M13 4H23V6H13ZM13 10H23V12H13ZM7 17H23V19H7Z"/><path d="M1 17H4V19H1Z"/></svg><span class="r6-summary-trigger-label">Kısaca</span></button>
        @endif
    @endif
    @auth
        @if ($r6Author && ! auth()->user()->is($r6Author))
            @php
                $r6SubscriptionUrl = route('users.follow', $r6Author);
                $r6SubscriptionField = 'following';
                $r6SubscriptionId = (int) $r6Author->id;
                $r6Sub = in_array($r6SubscriptionId, \App\Support\ViewerState::followingIds(), true);
                $r6MutedKey = 'muted_authors';
                $r6Notify = ! in_array($r6SubscriptionId, array_map('intval', (array) data_get(auth()->user()->notification_preferences, $r6MutedKey, [])), true);
            @endphp
            <div class="r6-card-subscription" data-card-subscription>
                <form action="{{ $r6SubscriptionUrl }}" method="POST" data-r6-gecis data-r6-alan="{{ $r6SubscriptionField }}" data-r6-durum="{{ $r6Sub ? '1' : '0' }}" data-r6-acik="Abonelikten çık" data-r6-kapali="Abone ol">
                    @csrf
                    <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Sub]) aria-pressed="{{ $r6Sub ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><span class="r6-mobile-unsubscribe" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 12h12"/></svg></span><span class="yazi-t">{{ $r6Sub ? 'Abonelikten çık' : 'Abone ol' }}</span></button>
                </form>
                <button type="button" class="hap r6-sub-bell" data-card-sub-bell aria-pressed="{{ $r6Notify ? 'true' : 'false' }}" aria-label="{{ $r6Notify ? 'Bildirimleri kapat' : 'Bildirimleri aç' }}">
                    <x-redesign.icon name="bell" class="r6-bell-on" /><x-redesign.icon name="bell-off" class="r6-bell-off" />
                </button>
            </div>
        @endif
    @else
        @if ($r6Author)
            <a class="hap abone r6-guest-subscribe" href="{{ route('login') }}" aria-label="Abone olmak için giriş yap">Abone</a>
        @endif
    @endauth
    @auth
    @php
        $r6FollowOnly = ! auth()->user()->is_admin && ! ($r6Author && auth()->user()->is($r6Author)) && ! $post->canEdit(auth()->user());
        $r6MenuHidden = $r6FollowOnly && ! ($r6Sub ?? false);
    @endphp
    @if ($r6Menu ?? false)
        @include('posts._post-menu', ['post' => $post, 'r6FollowOnly' => $r6FollowOnly, 'r6MenuHidden' => $r6MenuHidden])
    @else
        <details class="r6-card-sub-menu r6-owner-post-menu r6-post-card-menu" data-member-post-menu="true" @if ($r6FollowOnly) data-follow-only @endif @if ($r6MenuHidden) hidden @endif>
            <summary class="idug" aria-label="Gönderi seçenekleri"><x-redesign.icon name="ellipsis" /></summary>
            <ul class="r6-card-sub-options r6-owner-post-options">
                @include('redesign.posts._post-menu-items', ['post' => $post, 'r6Menu' => false])
                @if (auth()->check() && $r6Author && !auth()->user()->is($r6Author))
                    <li data-card-unsubscribe-item @unless ($r6Sub ?? false) hidden @endunless><button type="button" data-card-unsubscribe><x-redesign.icon name="user-minus" />Abonelikten çık</button></li>
                    <li><button type="button" data-card-dialog="report"><x-redesign.icon name="flag" />Şikâyet et</button></li>
                    <li><button type="button" data-card-dialog="hide"><x-redesign.icon name="eye-off" />Gizle</button></li>
                @endif
            </ul>
            @include('redesign.posts._post-reaction-template', ['post' => $post])
            @if (auth()->check() && $r6Author && !auth()->user()->is($r6Author))
                        <template data-card-dialog-template="hide">
                            <form method="POST" action="{{ route('posts.hide', $post) }}">
                                @csrf
                                <label><input type="radio" name="scope" value="post" checked> Bu gönderiyi gizle</label>
                                @if ($r6Author && ! auth()->user()->is($r6Author))<label><input type="radio" name="scope" value="author"> Yazarı engelle</label>@endif
                                @if ($r6Channel)<label><input type="radio" name="scope" value="channel"> Bu kanaldaki tüm gönderiler</label>@endif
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
            @endif
        </details>
    @endif
    @endauth
    </div>
</div>
