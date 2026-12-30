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
    // Ortak yazarlı yazı (2026-12-08): üst üste en çok üç yüz (dört ve fazlasında iki yüz ve +N), köşede kanal resmi, tek
    // satır ad ("A ve B", üç ve fazlasında "A ve N kişi daha"); yüzlere ya da ada dokununca "Yazarlar" listesi açılır
    // (public/assets/redesign/ortak-yazar.js): herkes PRO ve doğrulama rozetiyle, her birinin kendi Abone ol düğmesiyle.
    $r6Authors = $coauthorList->isNotEmpty() ? collect([$r6Author])->filter()->concat($coauthorList)->unique('id')->values() : collect();
    $r6Faces = $r6Authors->count() > 3 ? $r6Authors->take(2) : $r6Authors;
    $r6MoreFaces = $r6Authors->count() > 3 ? $r6Authors->count() - 2 : 0;
@endphp
<div @class(['yazar', 'r6-ortak' => $r6Authors->count() > 1])>
    @if ($r6Authors->count() > 1)
        <button type="button" class="r6-ortak-yigin" data-r6-ortak-ac aria-haspopup="dialog" aria-label="Yazarlar: {{ $r6Authors->map(fn ($r6Person) => $r6Person->displayName())->implode(', ') }}">
            @foreach ($r6Faces as $r6Face)<x-redesign.avatar :user="$r6Face" :size="40" />@endforeach
            @if ($r6MoreFaces)<span class="r6-ortak-fazla" aria-hidden="true">+{{ $r6MoreFaces }}</span>@endif
            @if ($r6Channel)<x-redesign.channel-icon :channel="$r6Channel" class="r6-ortak-kanal" />@endif
        </button>
    @else
    <a class="yavk" style="width:46px;height:46px" href="{{ $r6Author ? route('profiles.show', $r6Author) : route('posts.index') }}" aria-label="{{ $r6Author?->displayName() ?? 'OgraFi yazarı' }}">
        <x-redesign.avatar :user="$r6Author" :size="46" :name="$r6Author ? null : 'OgraFi yazarı'" />
        @if ($r6Channel)<x-redesign.channel-icon :channel="$r6Channel" class="mini" style="left:29px;top:23px;width:24px;height:24px" />@endif
    </a>
    @endif
    <div class="ad">
        <b style="gap:0">
            @if ($r6Authors->count() > 1)
                <button type="button" class="r6-ortak-adlar" data-r6-ortak-ac aria-haspopup="dialog">
                    <span class="isim">{{ $r6Authors[0]->displayName() }}</span><x-redesign.dogrulama :user="$r6Authors[0]" :size="15" />
                    @if ($r6Authors->count() === 2)
                        <span class="ve">ve</span> <span class="isim">{{ $r6Authors[1]->displayName() }}</span><x-redesign.dogrulama :user="$r6Authors[1]" :size="15" />
                    @else
                        <span class="ve">ve {{ $r6Authors->count() - 1 }} kişi daha</span>
                    @endif
                    <x-redesign.icon name="chevron-down" class="ok" />
                </button>
            @else
            <a href="{{ $r6Author ? route('profiles.show', $r6Author) : route('posts.index') }}" style="font-size:18px;line-height:24px">{{ $r6Author?->displayName() ?? 'OgraFi yazarı' }}</a>
            <x-redesign.dogrulama :user="$r6Author" />
            @if ($r6Author?->isPro())<span class="pro-r" style="margin-left:4px" title="Pro üye">PRO</span>@endif
            @endif
        </b>
        <span>
            @if ($r6Channel)<em style="font-size:15px;line-height:20px"><a href="{{ route('channels.show', $r6Channel) }}">{{ $r6Channel->name }}</a></em>@endif
            <time datetime="{{ $r6Time?->toAtomString() }}">{{ $r6Time?->diffForHumans() }}</time>
            @if (! $post->advertisement_id && ($r6ReadingLabel = \App\Support\ReadingTime::label($post)))<button type="button" class="r6-okuma-suresi" data-r6-okuma-ac aria-expanded="false" aria-label="Okuma süresi: {{ $r6ReadingLabel }}" title="Okuma süresi"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path fill="currentColor" d="M11 2v2.06c-4.49.5-8 4.32-8 8.94c0 4.96 4.04 9 9 9s9-4.04 9-9c0-2.12-.74-4.07-1.98-5.61l1.46-1.46l-1.41-1.41l-1.46 1.46A9 9 0 0 0 13 4.06V2zm8 11c0 3.86-3.14 7-7 7s-7-3.14-7-7s3.14-7 7-7s7 3.14 7 7"/><path fill="currentColor" d="M11 8h2v6h-2z"/></svg><span hidden>{{ $r6ReadingLabel }}</span></button>@endif
            @if ($post->ai_generated)<button type="button" class="r6-okuma-suresi r6-yz" data-r6-okuma-ac aria-expanded="false" aria-label="Yapay zekâ içeriği hakkında bilgi" title="Yapay zekâ içeriği"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.5" d="M3.16 11.2C5.53 10.32 6.72 9.88 7.69 9.14C8.23 8.72 8.72 8.23 9.14 7.69C9.88 6.72 10.32 5.53 11.2 3.16C11.47 2.42 11.61 2.05 11.82 1.97C11.94 1.93 12.06 1.93 12.18 1.97C12.39 2.05 12.53 2.42 12.8 3.16C13.68 5.53 14.12 6.72 14.86 7.69C15.28 8.23 15.77 8.72 16.31 9.14C17.28 9.88 18.47 10.32 20.84 11.2C21.58 11.47 21.95 11.61 22.03 11.82C22.07 11.94 22.07 12.06 22.03 12.18C21.95 12.39 21.58 12.53 20.84 12.8C18.47 13.68 17.28 14.12 16.31 14.86C15.77 15.28 15.28 15.77 14.86 16.31C14.12 17.28 13.68 18.47 12.8 20.84C12.53 21.58 12.39 21.95 12.18 22.03C12.06 22.07 11.94 22.07 11.82 22.03C11.61 21.95 11.47 21.58 11.2 20.84C10.32 18.47 9.88 17.28 9.14 16.31C8.72 15.77 8.23 15.28 7.69 14.86C6.72 14.12 5.53 13.68 3.16 12.8C2.42 12.53 2.05 12.39 1.97 12.18C1.93 12.06 1.93 11.94 1.97 11.82C2.05 11.61 2.42 11.47 3.16 11.2Z"/></svg><span role="status" hidden>Bu içerik yapay zekâ verileri içerir. Hata olabilir, önemli bilgileri kaynağından kontrol et.</span></button>@endif
            @if ($post->profile_is_pinned && request()->routeIs('profiles.show'))
                <span class="r6-post-meta-icons" style="display:inline-flex;align-items:center;gap:0;flex:none;overflow:visible">
                    @include('posts._edit-history', ['post' => $post])
                    <span role="img" title="Profile sabitlendi" aria-label="Profile sabitlendi" style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;flex:none;color:var(--muted)"><x-redesign.icon name="pin" :size="14" style="width:14px;height:14px" /></span>
                </span>
            @else
                @include('posts._edit-history', ['post' => $post])
            @endif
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
        // Yazı sayfasında "Çevrimdışı kaydet" seçeneği olan menü her okura görünür.
        $r6CevrimdisiMenu = ($r6Menu ?? false) && $post->is_published && $post->audience === 'public' && ! $post->is_adult && ! $post->isProOnly() && ! $post->advertisement_id;
        $r6FollowOnly = ! $r6CevrimdisiMenu && ! auth()->user()->is_admin && ! ($r6Author && auth()->user()->is($r6Author)) && ! $post->canEdit(auth()->user()) && ! $post->canPin(auth()->user());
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
    @if ($r6Authors->count() > 1)
        <template data-r6-ortak-liste>
            <div class="r6-ortak-bas"><b>Yazarlar</b><small>{{ $r6Authors->count() }} kişi</small><button type="button" class="r6-ortak-kapat" data-r6-ortak-kapat aria-label="Kapat"><x-redesign.icon name="x" /></button></div>
            @foreach ($r6Authors as $r6Person)
                <div class="r6-ortak-satir">
                    <a class="r6-ortak-yuz" href="{{ route('profiles.show', $r6Person) }}" tabindex="-1" aria-hidden="true"><x-redesign.avatar :user="$r6Person" :size="40" /></a>
                    <span class="ki">
                        <b><a href="{{ route('profiles.show', $r6Person) }}">{{ $r6Person->displayName() }}</a>@if ($r6Person->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif<x-redesign.dogrulama :user="$r6Person" :size="15" /></b>
                        <small>{{ $r6Author && $r6Person->is($r6Author) ? 'Yazar' : 'Ortak yazar' }}</small>
                    </span>
                    @auth
                        @unless (auth()->user()->is($r6Person))
                            @php $r6PersonSub = in_array((int) $r6Person->id, \App\Support\ViewerState::followingIds(), true); @endphp
                            <form action="{{ route('users.follow', $r6Person) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6PersonSub ? '1' : '0' }}" data-r6-acik="Abonelikten çık" data-r6-kapali="Abone ol">
                                @csrf
                                <button type="submit" @class(['hap', 'abone', 'oldu' => $r6PersonSub]) aria-pressed="{{ $r6PersonSub ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><span class="yazi-t">{{ $r6PersonSub ? 'Abonelikten çık' : 'Abone ol' }}</span></button>
                            </form>
                        @endunless
                    @else
                        <a class="hap abone" href="{{ route('login') }}"><x-redesign.icon name="plus" /><span class="yazi-t">Abone ol</span></a>
                    @endauth
                </div>
            @endforeach
        </template>
    @endif
</div>
