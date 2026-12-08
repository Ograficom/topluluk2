@extends('layouts.app')

@section('r6', '1')
@section('title', 'Forum Kanalları ve Kategoriler')
@section('description', 'OgraFi forum kanallarını keşfedin. İlgi alanınıza göre teknoloji, gündem, yaşam ve diğer topluluk kategorilerindeki güncel yazıları inceleyin.')
@section('canonical', route('channels.index'))
@section('og_type', 'website')
@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'OgraFi Forum Kanalları',
            'description' => 'OgraFi topluluk forumundaki ilgi alanı kanalları ve kategoriler.',
            'url' => route('channels.index'),
            'isPartOf' => ['@type' => 'WebSite', 'name' => 'OgraFi', 'url' => url('/')],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    @php
        $popularTags = \App\Support\RedesignData::popularTags(10);
        $sidebarAuthors = \App\Support\RedesignData::popularAuthors(5);
    @endphp
    {{-- Keşfet (tasarım 6): arama, popüler etiketler, kanallar, popüler yazarlar. Kanal listesi sitenin kanallar sayfasının verisi. --}}
    <section class="kart" data-r6-directory-skeleton="discover">
        <div class="sayfa-bas"><h1>Keşfet</h1></div>
        <form action="{{ route('posts.index') }}" method="GET" role="search">
            <label class="ara-k girdi" style="width:auto"><x-redesign.icon name="search" /><input type="search" name="q" placeholder="Yazılarda ara" aria-label="Yazılarda ara" minlength="3" required></label>
        </form>
        @if ($popularTags->isNotEmpty())
            <div class="liste" style="padding-top:16px">
                <div class="cipler">
                    @foreach ($popularTags as $tag => $count)
                        <a href="{{ route('tags.show', $tag) }}">#{{ $tag }}<small>{{ \App\Support\CompactNumber::format($count) }}</small></a>
                    @endforeach
                </div>
            </div>
        @else
            <div style="height:16px"></div>
        @endif
    </section>

    <section class="kart" data-r6-directory-skeleton="channels">
        <div class="sayfa-bas"><h1>Kanallar</h1>@if (auth()->user()?->is_admin)<a href="{{ route('channels.create') }}">Kanal oluştur</a>@endif</div>
        <div class="liste">
            @forelse ($channels as $channel)
                @php($r6Sub = (bool) ($channel->is_subscribed ?? false))
                <div class="kanal-s">
                    <a href="{{ route('channels.show', $channel) }}" tabindex="-1"><x-redesign.channel-icon :channel="$channel" /></a>
                    <div>
                        <b><a href="{{ route('channels.show', $channel) }}">{{ $channel->name }}</a></b>
                        <span>{{ number_format($channel->subscribers_count ?? 0, 0, ',', '.') }} abone · {{ number_format($channel->posts_count ?? 0, 0, ',', '.') }} yazı</span>
                    </div>
                    @auth
                        <form action="{{ route('channels.subscribe', $channel) }}" method="POST" data-r6-gecis data-r6-alan="subscribed" data-r6-durum="{{ $r6Sub ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                            @csrf
                            <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Sub]) aria-pressed="{{ $r6Sub ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $r6Sub ? 'Abonesin' : 'Abone ol' }}</span></button>
                        </form>
                    @else
                        <a class="hap abone" href="{{ route('login') }}"><x-redesign.icon name="plus" /><span class="yazi-t">Abone ol</span></a>
                    @endauth
                </div>
            @empty
                <p style="padding:8px 0;color:var(--muted)">Henüz kanal bulunmuyor.</p>
            @endforelse
        </div>
    </section>
    @include('layouts._pagination', ['paginator' => $channels])

    @if ($sidebarAuthors->isNotEmpty())
        <section class="kart" data-r6-directory-skeleton="authors">
            <div class="sayfa-bas"><h1>Popüler yazarlar</h1><a href="{{ route('members.index') }}">Üye sıralaması</a></div>
            <div class="liste">
                @foreach ($sidebarAuthors as $author)
                    <a class="kanal-s" href="{{ route('profiles.show', $author) }}">
                        <span class="no">{{ $loop->iteration }}</span>
                        <span class="r6-directory-avatar"><x-redesign.avatar :user="$author" :size="40" class="kav" /></span>
                        <div><b>{{ $author->displayName() }}</b><span>{{ number_format($author->posts_count, 0, ',', '.') }} yazı</span></div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
