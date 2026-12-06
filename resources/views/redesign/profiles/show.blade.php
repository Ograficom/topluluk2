@extends('layouts.app')

@section('r6', '1')
@section('title', $user->displayName())
@section('description', \Illuminate\Support\Str::limit(trim(strip_tags($user->bio ?: $user->signature ?: ($user->displayName().' — OgraFi '.($user->editorialRoleLabel() ?: 'topluluk üyesi').'. Yazılarını ve profilini keşfedin.'))), 160, ''))
@section('canonical', route('profiles.show', $user))
@section('og_type', 'profile')
@section('seo_image', $user->avatarUrl())


@section('content')
    @php
        \App\Support\ViewerState::prime($posts->pluck('id'));
        $joinedAt = $user->created_at->copy()->timezone('Europe/Istanbul')->startOfDay();
        $today = now('Europe/Istanbul')->startOfDay();
        $membershipDays = max(0, (int) $joinedAt->diffInDays($today, false));
        $r6Since = $today->gte($joinedAt->copy()->addMonthNoOverflow())
            ? $joinedAt->locale('tr')->translatedFormat('F Y').'’den beri'
            : ($membershipDays === 0 ? 'bugün katıldı' : $membershipDays.' gün önce katıldı');
        $r6ShowScore = ! (\App\Models\ReputationSetting::current()->exclude_company_accounts && $user->is_company);
        $r6Me = auth()->check() && auth()->id() === $user->id;
        $r6Tab = in_array(request('sekme'), ['yazilar', 'yorumlar', 'hakkinda'], true) ? request('sekme') : (request()->has('comments_page') ? 'yorumlar' : 'yazilar');
    @endphp

    @if ($r6Me && ($errors->has('avatar') || $errors->has('cover')))
        <div class="kart" style="padding:12px 16px;color:var(--red)">{{ $errors->first('avatar') ?: $errors->first('cover') }}</div>
    @endif
    <section class="kart profil">
        {{-- Kapak fotoğrafı: Ayarlar > Blog ayarları (users.cover_path); yoksa düz bant --}}
        <div @class(['kapak', 'resimli' => $user->coverUrl()]) @if ($user->coverUrl()) style="background-image:url('{{ $user->coverUrl() }}')" @endif>
            @if ($r6Me)
                <form class="r6-cover-upload" method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="full_name" value="{{ $user->full_name ?: $user->displayName() }}">
                    <label class="r6-cover-edit"><x-redesign.icon name="image-plus" />{{ $user->coverUrl() ? 'Kapağı değiştir' : 'Kapak ekle' }}<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" aria-label="Kapak fotoğrafı seç" onchange="if(this.files.length)this.form.requestSubmit()"></label>
                </form>
            @endif
        </div>
        <div class="ust3">
            <span @class(['buyuk-k', 'cevrimici' => $user->isOnline()])><x-redesign.avatar :user="$user" :size="90" class="buyuk" />
                @if ($r6Me)
                    <form class="r6-avatar-upload" method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="full_name" value="{{ $user->full_name ?: $user->displayName() }}">
                        <label class="r6-avatar-edit" title="{{ $user->isPro() ? 'Profil fotoğrafı veya 5 saniyelik video/GIF yükle' : 'Profil fotoğrafını değiştir' }}"><x-redesign.icon name="image-plus" /><input type="file" name="avatar" accept="{{ $user->isPro() ? 'image/jpeg,image/png,image/gif,video/mp4,video/quicktime,video/webm' : 'image/jpeg,image/png' }}" aria-label="Profil fotoğrafını değiştir" onchange="if(this.files.length)this.form.requestSubmit()"></label>
                    </form>
                @endif
            </span>
            <div class="dug">
                @auth
                    @if (! $r6Me && ! $isBlocked)
                        <form action="{{ route('users.follow', $user) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $isFollowing ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                            @csrf
                            <button type="submit" @class(['mavi', 'abone', 'oldu' => $isFollowing]) aria-pressed="{{ $isFollowing ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $isFollowing ? 'Abonesin' : 'Abone ol' }}</span></button>
                        </form>
                        <form action="{{ route('messenger.start', $user) }}" method="POST">
                            @csrf
                            <button class="yuv" type="submit" aria-label="{{ $user->displayName() }} kullanıcısına mesaj gönder" title="Mesaj gönder"><x-redesign.icon name="message-circle" /></button>
                        </form>
                    @endif
                    <span class="acilir sag-ac">
                        <button class="yuv" type="button" data-r6-ac="r6ProfilMenu" aria-expanded="false" aria-haspopup="menu" aria-label="Profil menüsü"><x-redesign.icon name="ellipsis" /></button>
                        <span class="menu-k" id="r6ProfilMenu" role="menu" hidden>
                            @if ($r6Me)
                                <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" />Ayarlar</a>
                                <a href="{{ route('posts.create') }}" data-post-composer-trigger><x-redesign.icon name="square-pen" />Yeni yazı</a>
                                <a href="{{ route('members.index') }}"><x-redesign.icon name="trophy" />Üye sıralaması</a>
                            @else
                                <button type="button" data-r6-kopyala="{{ route('profiles.show', $user) }}"><x-redesign.icon name="link" /><span>Profil bağlantısını kopyala</span></button>
                                @unless ($isBlocked)
                                    <form action="{{ route('users.block', $user) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="kirmizi"><x-redesign.icon name="ban" />Kullanıcıyı engelle</button>
                                    </form>
                                @endunless
                            @endif
                        </span>
                    </span>
                @else
                    @unless ($isBlocked)
                        <a class="mavi abone" href="{{ route('login') }}"><x-redesign.icon name="plus" />Abone ol</a>
                    @endunless
                @endauth
            </div>
            <h1>{{ $user->displayName() }}<x-redesign.dogrulama :user="$user" :size="22" /> @if ($user->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif</h1>
            <div class="tut">
                    @if ($user->editorialRoleLabel())
                        <span title="Ografi tarafından atanan editoryal rol" style="display:inline-flex;align-items:center;padding:3px 8px;border:1px solid currentColor;border-radius:8px;font-size:12px;font-weight:600;">{{ $user->editorialRoleLabel() }}</span>
                    @endif
                @if ($r6ShowScore)<b>+{{ number_format($reputationScore, 0, ',', '.') }}</b>@endif
                @if ($publicUsername = $user->publicUsername())<span>{{ '@'.$publicUsername }}</span>@endif
                <span>{{ $r6Since }}</span>
                @if ($topPosition)<a href="{{ route('members.index') }}" class="cip-d mavi-c"><x-redesign.icon name="trophy" />Top {{ $topPosition }}</a>@endif
            </div>
            @if ($user->signature)
                <p class="bio">{{ $user->signature }}</p>
            @endif
            <div class="sayi">
                <span><b>{{ number_format($followersCount, 0, ',', '.') }}</b> abone</span>
                <span><b>{{ number_format($followingCount, 0, ',', '.') }}</b> abonelik</span>
                <span><b>{{ number_format($posts->total(), 0, ',', '.') }}</b> yazı</span>
            </div>
            @if ($earnedRewardBadges->isNotEmpty() || ! empty($reputationBadge['image']))
                @php
                    $r6BadgeItems = collect();
                    if (!empty($reputationBadge['image'])) $r6BadgeItems->push($reputationBadge);
                    $r6BadgeItems = $r6BadgeItems->concat($earnedRewardBadges)->unique(fn ($b) => ($b['name'] ?? '').'|'.($b['image'] ?? ''))->values();
                @endphp
                <div class="rozet" aria-label="Rozetler">
                    @foreach ($r6BadgeItems->take(4) as $item)
                        <button type="button" class="r6-badge-trigger" data-r6-badge-index="{{ $loop->index }}" aria-label="{{ $item['name'] ?? 'Rozet' }}" aria-haspopup="dialog">
                            @if (filled($item['image'] ?? null))
                                <img class="kav" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item['image']) }}" alt="{{ $item['name'] ?? 'Rozet' }}">
                            @else
                                <span class="kav yok"><x-redesign.icon name="trophy" /></span>
                            @endif
                        </button>
                    @endforeach
                    @if ($r6BadgeItems->count() > 4)<a class="hap r6-badge-trigger" data-r6-badge-count href="{{ route('collection.user', $user) }}" aria-label="Koleksiyon sayfasını aç">+{{ $r6BadgeItems->count() - 4 }}</a>@endif
                </div>
                @include('r6.rozet-3d', ['r6BadgeItems' => $r6BadgeItems])
            @endif
        </div>
    </section>

    <section class="kart psekme-k" data-r6-sekmeler>
        <div class="psekme" role="tablist">
            <a href="?sekme=yazilar" role="tab" data-r6-sekme="yazilar" @class(['aktif' => $r6Tab === 'yazilar']) aria-selected="{{ $r6Tab === 'yazilar' ? 'true' : 'false' }}">Yazılar</a>
            <a href="?sekme=yorumlar" role="tab" data-r6-sekme="yorumlar" @class(['aktif' => $r6Tab === 'yorumlar']) aria-selected="{{ $r6Tab === 'yorumlar' ? 'true' : 'false' }}">Yorumlar</a>
            <a href="?sekme=hakkinda" role="tab" data-r6-sekme="hakkinda" @class(['aktif' => $r6Tab === 'hakkinda']) aria-selected="{{ $r6Tab === 'hakkinda' ? 'true' : 'false' }}">Hakkında</a>
        </div>
    </section>

    <div data-r6-panel="yazilar" role="tabpanel" @if ($r6Tab !== 'yazilar') hidden @endif>
        @forelse ($posts as $post)
            @if ($post->advertisement && $post->advertisement->status === 'approved')
                @include('advertisements._card', ['ad' => $post->advertisement])
            @elseif (! $post->advertisement)
                @include('posts._card', ['post' => $post])
            @elseif ($r6Me)
                <article class="kart yazi sponsor" style="padding-bottom:20px">
                    <div class="s-ust2">
                        <x-redesign.avatar :user="$user" :size="40" class="kav" />
                        <div class="g"><b>{{ $user->displayName() }}</b><span>Sponsorlu içerik · Yayın onayı bekleniyor</span></div>
                        <a class="gri" href="{{ route('advertisements.edit', $post->advertisement) }}"><x-redesign.icon name="pencil" />Reklamı düzenle</a>
                    </div>
                    <h2 style="margin-top:16px">{{ $post->title }}</h2>
                    @if ($post->excerpt)<p class="ozet">{{ $post->excerpt }}</p>@endif
                </article>
            @endif
        @empty
            <section class="kart bos"><x-redesign.icon name="file-text" /><b>Henüz yazı yok</b><p>{{ $r6Me ? 'İlk yazını yazdığında burada görünecek.' : 'Yazdığında burada görünecek.' }}</p>@if ($r6Me)<a class="mavi" href="{{ route('posts.create') }}" data-post-composer-trigger>Yazı yaz</a>@endif</section>
        @endforelse
        @include('layouts._pagination', ['paginator' => $posts])
    </div>

    <div data-r6-panel="yorumlar" role="tabpanel" @if ($r6Tab !== 'yorumlar') hidden @endif>
        @if ($comments->isNotEmpty())
            <section class="kart">
                @foreach ($comments as $comment)
                    <div class="yrm">
                        <x-redesign.avatar :user="$user" :size="36" />
                        <div class="g">
                            <div class="ust-y"><b>{{ $user->displayName() }}</b><time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->diffForHumans() }}</time></div>
                            @if ($comment->post)
                                <a class="hedef" href="{{ route('posts.show', $comment->post) }}#comment-{{ $comment->id }}"><x-redesign.icon name="file-text" /><span>{{ $comment->post->title }}</span></a>
                            @endif
                            <p>{{ $comment->body }}</p>
                        </div>
                    </div>
                @endforeach
            </section>
        @else
            <section class="kart bos"><x-redesign.icon name="message-circle" /><b>Henüz yorum yok</b><p>Yorumları burada görünecek.</p></section>
        @endif
        @include('layouts._pagination', ['paginator' => $comments])
    </div>

    <div data-r6-panel="hakkinda" role="tabpanel" @if ($r6Tab !== 'hakkinda') hidden @endif>
        <section class="kart hakkinda-k">
            <h3>Hakkında</h3>
            @if ($user->bio)<p class="bio-u">{{ $user->bio }}</p>@endif
            @if ($user->website)
                <a class="hk" href="{{ $user->website }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="link" />{{ parse_url($user->website, PHP_URL_HOST) ?: $user->website }}</a>
            @endif
            @if ($user->instagram)<a class="hk" href="https://instagram.com/{{ rawurlencode(ltrim($user->instagram, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="instagram" />{{ '@'.ltrim($user->instagram, '@') }}</a>@endif
            @if ($user->telegram)<a class="hk" href="https://t.me/{{ rawurlencode(ltrim($user->telegram, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="send" />{{ '@'.ltrim($user->telegram, '@') }}</a>@endif
            @if ($user->threads)<a class="hk" href="https://threads.net/@{{ rawurlencode(ltrim($user->threads, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="at-sign" />{{ '@'.ltrim($user->threads, '@') }}</a>@endif
            @if ($user->youtube)<a class="hk" href="https://youtube.com/@{{ rawurlencode(ltrim($user->youtube, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="youtube" />{{ '@'.ltrim($user->youtube, '@') }}</a>@endif
            <div class="hk"><x-redesign.icon name="calendar" />{{ $r6Since }}</div>
            @if (! $user->bio && ! $user->website && ! $user->instagram && ! $user->telegram && ! $user->threads && ! $user->youtube)
                <p class="bio-u" style="color:var(--muted)">{{ $r6Me ? 'Ayarlardan kendini tanıtan birkaç cümle ekleyebilirsin.' : 'Henüz bir şey yazmamış.' }}</p>
            @endif
        </section>
        <section class="kart hakkinda-k">
            <h3>{{ number_format($followersCount, 0, ',', '.') }} abone</h3>
            @forelse ($allProfileFollowers as $follower)
                <a class="kanal-s" href="{{ route('profiles.show', $follower) }}">
                    <x-redesign.avatar :user="$follower" :size="40" class="kav" />
                    <div><b>{{ $follower->displayName() }}</b><span>{{ number_format($follower->posts_count ?? 0, 0, ',', '.') }} yazı</span></div>
                </a>
            @empty
                <p class="bio-u" style="color:var(--muted)">Henüz abone yok.</p>
            @endforelse
            @if ($followersCount > $allProfileFollowers->count())<p class="bio-u" style="color:var(--muted)">İlk 100 abone gösteriliyor.</p>@endif
        </section>
    </div>
@endsection
