@extends('layouts.app')

{{--
    Sponsorlu içerik (yeni tasarım): reklamın ayrıntı sayfası (AdvertisementController@show). Eski sayfadaki gibi: tam açıklama
    paragraf paragraf, yazının görseli / galerisi / videosu ya da reklam görseli, dış bağlantı düğmesi yalnız bağlantı varsa
    (advertisements.click, sponsored nofollow), sahibi ve yöneticiye "Reklamı düzenle", 15 saniyelik okuma sayımı.
    Akış kartı (advertisements._card) burada kullanılmaz: gösterim ve kart tıklaması sayardı.
--}}

@php
    $r6Hedef = filled($advertisement->target_url) ? parse_url($advertisement->target_url, PHP_URL_HOST) : null;
    $r6Post = $advertisement->post;
    $r6PostMedya = $r6Post && ($r6Post->coverImageUrl() || count($r6Post->galleryImageUrls()) > 0 || filled($r6Post->video_url));
    $r6Duzenler = auth()->check() && (auth()->user()->is($advertisement->user) || auth()->user()->is_admin);
@endphp

@section('r6', '1')
@section('title', $advertisement->title ?: 'Sponsorlu içerik')
@section('description', $advertisement->description)

@section('content')
    <article class="kart yazi sponsor r6f-sponsor">
        <div class="s-ust2">
            @if ($advertisement->user)
                <a href="{{ route('profiles.show', $advertisement->user) }}" tabindex="-1"><x-redesign.avatar :user="$advertisement->user" :size="40" class="kav" /></a>
            @else
                <span class="kav yok" style="width:40px;height:40px"><x-redesign.icon name="megaphone" /></span>
            @endif
            <div class="g">
                <b>
                    @if ($advertisement->user)
                        <a href="{{ route('profiles.show', $advertisement->user) }}">{{ $advertisement->user->displayName() }}</a>
                    @else
                        OgraFi reklamvereni
                    @endif
                </b>
                <span>Sponsorlu içerik · <time datetime="{{ $advertisement->created_at?->toAtomString() }}">{{ $advertisement->created_at?->diffForHumans() }}</time></span>
            </div>
            @if ($r6Duzenler)
                <a class="gri" href="{{ route('advertisements.edit', $advertisement) }}"><x-redesign.icon name="pencil" />Reklamı düzenle</a>
            @endif
        </div>

        @if (filled($advertisement->title))<h1>{{ $advertisement->title }}</h1>@endif
        @foreach (preg_split('/\R{2,}/', trim((string) $advertisement->description)) ?: [] as $paragraph)
            @if (filled($paragraph))<p class="ozet">{!! nl2br(e($paragraph)) !!}</p>@endif
        @endforeach

        @if (filled($advertisement->html_code))
            @include('advertisements._html-creative', ['creativeAd' => $advertisement, 'creativeHeight' => 360])
        @elseif ($r6PostMedya)
            @include('posts._media', ['post' => $r6Post, 'listeGorseli' => true])
        @elseif ($advertisement->imageUrl())
            <div class="medya-k"><div class="medya"><img src="{{ $advertisement->imageUrl() }}" alt="{{ $advertisement->title }}"></div></div>
        @endif

        <div class="cta">
            <div>{{ $r6Hedef ?: ($brandName ?? 'OgraFi') }}<span>Sponsorlu içerik</span></div>
            @if (filled($advertisement->target_url))
                <a class="mavi b" href="{{ route('advertisements.click', $advertisement) }}" rel="sponsored nofollow">{{ $advertisement->button_text ?: 'Daha fazla bilgi al' }}<x-redesign.icon name="arrow-up-right" /></a>
            @endif
        </div>
    </article>
@endsection

@push('scripts')
<script>
(() => {
    let activeMilliseconds = 0;
    let lastTick = Date.now();
    let sent = false;

    const accountTime = () => {
        const now = Date.now();
        if (document.visibilityState === 'visible') {
            activeMilliseconds += now - lastTick;
        }
        lastTick = now;
    };

    const sendRead = () => {
        accountTime();
        if (sent || activeMilliseconds < 15000) return;
        sent = true;

        fetch(@json(route('advertisements.read', $advertisement)), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ seconds: Math.floor(activeMilliseconds / 1000) })
        }).catch(() => { sent = false; });
    };

    window.setInterval(sendRead, 1000);
    document.addEventListener('visibilitychange', () => {
        accountTime();
        lastTick = Date.now();
    });
})();
</script>
@endpush
