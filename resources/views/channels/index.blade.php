@extends('layouts.app')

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
            'breadcrumb' => ['@type' => 'BreadcrumbList', 'name' => 'Forum kanalları – sayfa yolu', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Ana Sayfa', 'item' => route('posts.index')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Forum Kanalları', 'item' => route('channels.index')],
            ]],
            'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => collect($channels->items())->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => ($channels->firstItem() ?? 1) + $i, 'url' => route('channels.show', $c), 'name' => $c->name,
            ])->all()],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush


@section('content')
    <section class="subscriptions__section card card-body">
        <h1 class="h3">Kanallar</h1>
        <ul class="subscriptions__channels">
            @forelse ($channels as $channel)
                <li>
                    <article class="subchannel">
                        <a href="{{ route('channels.show', $channel) }}" class="subchannel__icon" aria-label="{{ $channel->name }} kanalı" title="{{ $channel->name }}">
                            @if ($channel->image_path)
                                <img src="{{ asset('storage/'.$channel->image_path) }}" alt="{{ $channel->name }} kanalı logosu" width="50" height="50" loading="lazy" decoding="async">
                            @else
                                <x-repost-icon name="image" size="18" />
                            @endif
                        </a>
                        <a href="{{ route('channels.show', $channel) }}" class="subchannel__name">{{ $channel->name }}</a>
                        <div class="subchannel__count">
                            {{ number_format($channel->subscribers_count ?? 0) }} {{ ($channel->subscribers_count ?? 0) === 1 ? 'abone' : 'abone' }}
                        </div>

                        @auth
                            <form id="channel-subscribe-{{ $channel->id }}" action="{{ route('channels.subscribe', $channel) }}" method="POST" hidden>
                                @csrf
                            </form>
                            <button form="channel-subscribe-{{ $channel->id }}" class="btn {{ ($channel->is_subscribed ?? false) ? 'btn-secondary' : 'btn-primary' }} btn-sm btn-rounded" type="submit">
                                {{ ($channel->is_subscribed ?? false) ? 'Abonelikten çık' : 'Abone ol' }}
                            </button>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm btn-rounded">Abone ol</a>
                        @endauth
                    </article>
                </li>
            @empty
                <li class="subscriptions__none">Henüz kanal bulunmuyor.</li>
            @endforelse
        </ul>

        @if (auth()->user()?->is_admin)
            <div class="subscriptions__action">
                <a href="{{ route('channels.create') }}" class="link-accent">Kanal oluştur</a>
            </div>
        @endif

        @include('layouts._pagination', ['paginator' => $channels])
    </section>
@endsection
