@extends('layouts.app')

@section('r6', '1')
@section('title', 'Abonelikler')

@section('content')
    @include('r6.sayfa-basi', ['ikon' => 'users', 'baslik' => 'Abonelikler', 'aciklama' => 'Abone olduğun kanallar, takip ettiğin yazarlar ve etiketler.'])
    <section class="kart">
        <div class="sayfa-bas"><h1>Kanallar <span style="color:var(--muted);font-weight:400">{{ $channels->count() }}</span></h1><a href="{{ route('channels.index') }}">Tüm kanalları keşfet</a></div>
        <div class="liste">
            @forelse ($channels as $channel)
                <div class="kanal-s">
                    <a href="{{ route('channels.show', $channel) }}" tabindex="-1"><x-redesign.channel-icon :channel="$channel" /></a>
                    <div><b><a href="{{ route('channels.show', $channel) }}">{{ $channel->name }}</a></b><span>{{ number_format($channel->subscribers_count ?? 0, 0, ',', '.') }} abone</span></div>
                    <form action="{{ route('channels.subscribe', $channel) }}" method="POST" data-r6-gecis data-r6-alan="subscribed" data-r6-durum="1" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                        @csrf
                        <button type="submit" class="hap abone oldu" aria-pressed="true"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">Abonesin</span></button>
                    </form>
                </div>
            @empty
                <p style="padding:4px 0 8px;color:var(--muted)">Henüz bir kanala abone değilsin.</p>
            @endforelse
        </div>
    </section>
    <section class="kart">
        <div class="sayfa-bas"><h1>Yazarlar <span style="color:var(--muted);font-weight:400">{{ $authors->count() }}</span></h1><a href="{{ route('members.index') }}">Yazarları keşfet</a></div>
        <div class="liste">
            @forelse ($authors as $author)
                <div class="kanal-s">
                    <a href="{{ route('profiles.show', $author) }}" tabindex="-1"><x-redesign.avatar :user="$author" :size="40" /></a>
                    <div><b><a href="{{ route('profiles.show', $author) }}">{{ $author->displayName() }}</a> <x-redesign.dogrulama :user="$author" /></b><span>{{ number_format($author->posts_count ?? 0, 0, ',', '.') }} yazı</span></div>
                    <form action="{{ route('users.follow', $author) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="1" data-r6-acik="Takiptesin" data-r6-kapali="Takip et">
                        @csrf
                        <button type="submit" class="hap abone oldu" aria-pressed="true"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">Takiptesin</span></button>
                    </form>
                </div>
            @empty
                <p style="padding:4px 0 8px;color:var(--muted)">Henüz bir yazarı takip etmiyorsun.</p>
            @endforelse
        </div>
    </section>
    <section class="kart">
        <div class="sayfa-bas"><h1>Etiketler <span style="color:var(--muted);font-weight:400">{{ $tags->count() }}</span></h1><a href="{{ route('tags.index') }}">Etiketleri keşfet</a></div>
        <div class="liste">
            @forelse ($tags as $tag)
                <div class="kanal-s">
                    <a href="{{ route('tags.show', ['tag' => $tag->slug]) }}" tabindex="-1" class="r6-etiket-rozet" aria-hidden="true"><x-redesign.icon name="hash" /></a>
                    <div><b><a href="{{ route('tags.show', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a></b><span>{{ number_format($tag->posts_count ?? 0, 0, ',', '.') }} yazı</span></div>
                    <form action="{{ route('tags.follow', ['tag' => $tag->slug]) }}" method="POST" data-r6-gecis data-r6-alan="tag_following" data-r6-durum="1" data-r6-acik="Takiptesin" data-r6-kapali="Takip et">
                        @csrf
                        <button type="submit" class="hap abone oldu" aria-pressed="true"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">Takiptesin</span></button>
                    </form>
                </div>
            @empty
                <p style="padding:4px 0 8px;color:var(--muted)">Henüz bir etiketi takip etmiyorsun. Etiket sayfalarındaki "Takip et" düğmesiyle ekleyebilirsin.</p>
            @endforelse
        </div>
    </section>
@endsection
