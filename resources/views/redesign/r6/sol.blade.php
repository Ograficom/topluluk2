{{-- Sol menü (220 px, yapışkan): akış, mesajlar, keşfet; kanallar; bloglar; Ografi; alt bağlantılar. --}}
@php
    // Ayarlar > Akış: sıralama verilmemişse kullanıcının varsayılan akışı geçerlidir.
    $r6Sort = request('sort') ?? (auth()->user()?->feed_default === 'popular' ? 'popular' : 'latest');
    $r6YeniSort = auth()->user()?->feed_default ? 'latest' : null;
    $r6Feed = request()->routeIs('posts.index', 'legacy.home') && ! request()->filled('q');
    $r6UnreadMessages = 0;
    if (auth()->check()) {
        $r6Viewer = auth()->user();
        $r6UnreadMessages = \App\Models\Message::query()
            ->whereIn('conversation_id', $r6Viewer->conversations()->select('conversations.id'))
            ->where('user_id', '<>', $r6Viewer->id)
            ->whereNull('read_at')
            ->count();
    }
@endphp
<aside class="sol" aria-label="Gezinme">
    <nav class="nav" aria-label="Akış">
        <a href="{{ route('posts.index', ['sort' => 'popular']) }}" @class(['aktif' => $r6Feed && $r6Sort === 'popular']) @if ($r6Feed && $r6Sort === 'popular') aria-current="page" @endif><x-redesign.icon name="flame" /><span>Popüler</span></a>
        <a href="{{ route('posts.index', array_filter(['sort' => $r6YeniSort])) }}" @class(['aktif' => $r6Feed && ! in_array($r6Sort, ['popular', 'views'], true)]) @if ($r6Feed && ! in_array($r6Sort, ['popular', 'views'], true)) aria-current="page" @endif><x-redesign.icon name="clock" /><span>Yeni</span></a>
        <a href="{{ auth()->check() ? route('community.following') : route('login') }}" @class(['aktif' => request()->routeIs('community.following')])><x-redesign.icon name="users" /><span>Abonelikler</span></a>
        <a href="{{ auth()->check() ? route('messenger.index') : route('login') }}" @class(['aktif' => request()->routeIs('messenger.*')])><x-redesign.icon name="message-circle" /><span>Mesajlar</span>@if ($r6UnreadMessages)<span class="say">{{ $r6UnreadMessages > 99 ? '99+' : $r6UnreadMessages }}</span>@endif</a>
        <a href="{{ route('channels.index') }}" @class(['aktif' => request()->routeIs('channels.index', 'legacy.channels')])><x-redesign.icon name="compass" /><span>Keşfet</span></a>
    </nav>

    @php
        // Kanalların hepsi; ilk $r6KanalIlk tanesi görünür, kalanı "Tümünü göster" ile açılır. Açık olan kanal gizli kısımdaysa liste açık başlar.
        $r6Kanallar = \App\Support\RedesignData::navigationChannels();
        $r6KanalIlk = 7;
        $r6AcikKanal = request()->routeIs('channels.show', 'legacy.channel') && request()->route('channel') instanceof \App\Models\Channel ? request()->route('channel') : null;
        $r6KanalAcik = $r6AcikKanal && $r6Kanallar->search(fn ($c) => $c->is($r6AcikKanal)) >= $r6KanalIlk;
    @endphp
    @if ($r6Kanallar->isNotEmpty())
        <div class="nav-bas">Kanallar<x-redesign.icon name="chevron-down" /></div>
        <nav class="nav" aria-label="Kanallar" id="r6Kanallar" @if ($r6Kanallar->count() > $r6KanalIlk) data-r6-tumu-k @endif>
            @foreach ($r6Kanallar as $i => $channel)
                <a href="{{ route('channels.show', $channel) }}" @class(['kanal', 'aktif' => $r6AcikKanal?->is($channel)]) @if ($i >= $r6KanalIlk) data-r6-fazla @unless ($r6KanalAcik) hidden @endunless @endif>
                    <x-redesign.channel-icon :channel="$channel" /><span>{{ $channel->name }}</span>
                </a>
            @endforeach
            @if ($r6Kanallar->count() > $r6KanalIlk)
                <button type="button" class="tumu-g" data-r6-tumu aria-controls="r6Kanallar" aria-expanded="{{ $r6KanalAcik ? 'true' : 'false' }}">
                    <x-redesign.icon name="chevron-down" /><span data-r6-tumu-ac @if ($r6KanalAcik) hidden @endif>Tümünü göster</span><span data-r6-tumu-kapa @unless ($r6KanalAcik) hidden @endunless>Daha az göster</span>
                </button>
                {{-- Açık bırakılan liste sayfa çizilmeden açılsın (titreme olmasın). --}}
                <script>try { if (localStorage.getItem('r6-kanallar') === 'acik') { var k = document.getElementById('r6Kanallar'); k.querySelectorAll('[data-r6-fazla]').forEach(function (a) { a.hidden = false; }); var b = k.querySelector('[data-r6-tumu]'); b.setAttribute('aria-expanded', 'true'); b.querySelector('[data-r6-tumu-ac]').hidden = true; b.querySelector('[data-r6-tumu-kapa]').hidden = false; } } catch (e) {}</script>
            @endif
        </nav>
    @endif

    @if ($sidebarAuthors->isNotEmpty())
        <div class="nav-bas">Bloglar<x-redesign.icon name="chevron-down" /></div>
        <nav class="nav" aria-label="Bloglar">
            @foreach ($sidebarAuthors as $author)
                <a class="kanal" href="{{ route('profiles.show', $author) }}">
                    <x-redesign.avatar :user="$author" :size="28" class="kav" /><span>{{ $author->displayName() }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="nav-bas">{{ $brandName }}<x-redesign.icon name="chevron-down" /></div>
    <nav class="nav" aria-label="{{ $brandName }}">
        <a href="{{ route('tags.index') }}" @class(['aktif' => request()->routeIs('tags.*')])><x-redesign.icon name="hash" /><span>Etiketler</span></a>
        <a href="{{ route('members.index') }}" @class(['aktif' => request()->routeIs('members.index')])><x-redesign.icon name="users-round" /><span>Üyeler</span></a>
        <a href="{{ route('stats.index') }}" @class(['aktif' => request()->routeIs('stats.index')])><x-redesign.icon name="chart-column" /><span>İstatistikler</span></a>
        <a href="{{ route('advertisements.create') }}" @class(['aktif' => request()->routeIs('advertisements.*')])><x-redesign.icon name="megaphone" /><span>Reklam ver</span></a>
    </nav>

    @include('layouts._footer')
</aside>
