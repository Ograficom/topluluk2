{{-- Sağ sütun (320 px, yapışkan): reklam, son yorumlar, popüler yazılar, popüler yazarlar, etiketler. Bir sayfa
     @section('r6-sag') ile kutuların yerine kendi kutularını koyabilir; alt bilgi kalır. --}}
@php
    $r6CommentReactions = \App\Support\Reactions::forComments($sidebarComments->pluck('id'));
    $r6FollowingIds = auth()->check()
        ? auth()->user()->following()->whereIn('users.id', $sidebarAuthors->pluck('id'))->pluck('users.id')->all()
        : [];
@endphp
<aside class="sag" aria-label="Sağ sütun">
    @hasSection('r6-sag')
        {{-- Sayfanın kendi sağ sütunu (@section('r6-sag')), ör. reklam oluştur ve düzenle: önizleme ve "Nasıl işler?". --}}
        @yield('r6-sag')
    @else
    @if (auth()->user()?->isPro())
        {{-- Ayarlar > Pro abonelik: Pro okur yan sütunda reklam görmez. --}}
    @elseif ($sidebarAdvertisement)
        <section class="kutu reklam sidebar-ad-widget" data-ad-impression="{{ route('advertisements.impression', $sidebarAdvertisement) }}">
            <h3>Sponsorlu içerik<span class="cip-d">Reklam</span></h3>
            @if ($sidebarAdvertisement->imageUrl())
                <a class="medya" href="{{ route('advertisements.show', ['advertisement' => $sidebarAdvertisement, 'source' => 'sidebar']) }}" style="margin:0 0 12px">
                    <img src="{{ $sidebarAdvertisement->imageUrl() }}" alt="{{ $sidebarAdvertisement->title }}" loading="lazy">
                </a>
            @endif
            <b>{{ $sidebarAdvertisement->title }}</b>
            <p>{{ \Illuminate\Support\Str::limit($sidebarAdvertisement->description, 150) }}</p>
            <a class="mavi tam" href="{{ route('advertisements.click', $sidebarAdvertisement) }}" rel="sponsored nofollow">{{ $sidebarAdvertisement->button_text ?: 'Daha fazla bilgi al' }}</a>
        </section>
    @else
        <section class="kutu reklam" data-r6-reklam-bos>
            <h3>Reklam alanı<button type="button" class="kapat" aria-label="Kapat" onclick="this.closest('section').hidden = true"><x-redesign.icon name="x" /></button></h3>
            <b>Markanı {{ $brandName }} topluluğuna tanıt</b>
            <p>Reklamını yayınla, daha fazla kişiye ulaş.</p>
            <a class="mavi tam" href="{{ route('advertisements.create') }}">Reklam ver</a>
        </section>
    @endif

    @if ($sidebarComments->isNotEmpty())
        <section class="kutu">
            <h3>Son yorumlar<a href="{{ route('comments.latest') }}">Tümü</a></h3>
            @foreach ($sidebarComments as $comment)
                @php($summary = $r6CommentReactions[$comment->id] ?? [])
                <a class="syorum" href="{{ $comment->post ? route('posts.show', $comment->post).'#comments' : '#' }}">
                    <div class="k">
                        <x-redesign.avatar :user="$comment->user" :size="36" :name="$comment->user ? null : 'OgraFi kullanıcısı'" />
                        <b>{{ $comment->user?->displayName() ?? 'OgraFi kullanıcısı' }}<span>yazıda</span></b>
                        <em>{{ \Illuminate\Support\Str::limit($comment->post?->title ?? '', 48) }}</em>
                    </div>
                    <p>{{ $comment->body }}</p>
                    @if ($summary)
                        <div class="r">@foreach (array_slice($summary, 0, 2) as $item)<i class="emo emo-k">{{ $item['emoji'] }}</i>@endforeach{{ \App\Support\CompactNumber::format(array_sum(array_column($summary, 'count'))) }} tepki</div>
                    @endif
                </a>
            @endforeach
        </section>
    @endif

    {{-- Ayarlar > Akış: gizlenen kanal ve kelimeler yan sütunun popüler yazılarında da görünmez. --}}
    @php($r6SidebarPosts = auth()->check() ? $sidebarPosts->reject(fn ($p) => \App\Support\FeedFilters::hides($p, auth()->user())) : $sidebarPosts)
    @if ($r6SidebarPosts->isNotEmpty())
        <section class="kutu">
            <h3>Popüler yazılar<a href="{{ route('posts.index', ['sort' => 'views']) }}">Tümü</a></h3>
            @foreach ($r6SidebarPosts as $post)
                <a class="pop" href="{{ route('posts.show', $post) }}">
                    <div><b>{{ $post->title }}</b><span><x-redesign.icon name="eye" />{{ \App\Support\CompactNumber::format($post->views) }}</span></div>
                    @if ($post->coverImageUrl())
                        <img src="{{ $post->coverImageUrl() }}" alt="" loading="lazy">
                    @endif
                </a>
            @endforeach
        </section>
    @endif

    @if ($sidebarAuthors->isNotEmpty())
        <section class="kutu">
            <h3>Popüler yazarlar<a href="{{ route('members.index') }}">Üye sıralaması</a></h3>
            @foreach ($sidebarAuthors as $author)
                <div class="yzr-s">
                    <a href="{{ route('profiles.show', $author) }}" tabindex="-1"><x-redesign.avatar :user="$author" :size="36" /></a>
                    <div>
                        <b><a href="{{ route('profiles.show', $author) }}">{{ $author->displayName() }}</a>@if ($author->hasVerifiedBadge() || $author->hasVerifiedCompanyBadge())<x-redesign.icon name="badge-check" />@endif</b>
                        <span>{{ number_format($author->posts_count, 0, ',', '.') }} yazı</span>
                    </div>
                    @auth
                        @if (! auth()->user()->is($author))
                            @php($r6Follows = in_array($author->id, $r6FollowingIds, true))
                            <form action="{{ route('users.follow', $author) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6Follows ? '1' : '0' }}" data-r6-acik="Takiptesin" data-r6-kapali="Takip et">
                                @csrf
                                <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Follows]) aria-pressed="{{ $r6Follows ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $r6Follows ? 'Takiptesin' : 'Takip et' }}</span></button>
                            </form>
                        @endif
                    @endauth
                </div>
            @endforeach
        </section>
    @endif

    @if ($popularTags->isNotEmpty())
        <section class="kutu">
            <h3>Etiketler<a href="{{ route('tags.index') }}">Tümü</a></h3>
            <div class="cipler">
                @foreach ($popularTags as $tag => $count)
                    <a href="{{ route('tags.show', $tag) }}">#{{ $tag }}<small>{{ \App\Support\CompactNumber::format($count) }}</small></a>
                @endforeach
            </div>
        </section>
    @endif

    @endif

    <div class="sag-alt">{{ $brandName }} © {{ now()->year }} · <a href="https://play.google.com/store/apps/details?id=com.ografi.twa" target="_blank" rel="noopener noreferrer">Google Play</a> · <a href="https://www.apple.com/app-store/" target="_blank" rel="noopener noreferrer">App Store</a></div>
</aside>
