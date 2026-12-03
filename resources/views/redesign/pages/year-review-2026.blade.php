@extends('layouts.app')

{{--
    2026'da neler yaptık? (yeni tasarım, tasarım 6'nın yil.html'i). Bütün metinler, rakamlar ve gelişmeler eskisi gibi yönetim
    panelinin yeni yıl ayarlarından gelir ($review: review_title, review_intro, review_stats, review_milestones, review_closing).
    Büyük "2026" yalnız görünüştür; sayfanın başlığı (h1) yine yöneticinin yazdığı başlıktır.
--}}

@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', $review['review_title'])
@section('description', \Illuminate\Support\Str::limit($review['review_intro'], 155))

@section('content')
    @php
        $r6Logo = \App\Models\SiteSetting::current()?->brandLogoUrl() ?: asset('assets/img/meta/logo.svg');
        $r6Rakamlar = collect($review['review_stats'] ?? [])->filter(fn ($stat) => is_array($stat) && (filled($stat['value'] ?? null) || filled($stat['label'] ?? null)))->values();
        $r6Gelismeler = collect($review['review_milestones'] ?? [])->filter(fn ($item) => is_array($item))->values();
        $r6Sutun = $r6Rakamlar->count() >= 4 && $r6Rakamlar->count() % 3 !== 0 ? 4 : max(1, min(3, $r6Rakamlar->count()));
    @endphp

    <div class="yil-s">
        <section class="kart yil-hero">
            <a class="geri-l" href="{{ route('posts.index') }}"><x-redesign.icon name="arrow-left" />Ana sayfaya dön</a>
            <div class="g">
                <div class="ust-e">Ografi · Bir yılın hikâyesi</div>
                <h1><span class="yil-no" aria-hidden="true">2026</span><span class="yil-ad">{{ $review['review_title'] }}</span></h1>
                <p>{{ $review['review_intro'] }}</p>
            </div>
            <img class="isaret-b" src="{{ $r6Logo }}" alt="" onerror="this.remove()">
        </section>

        @if ($r6Rakamlar->isNotEmpty())
            <h2 class="bolum-bas">Rakamlarla 2026</h2>
            <div @class(['kpi-s', 'dort' => $r6Sutun === 4]) @if ($r6Sutun < 3) style="grid-template-columns:repeat({{ $r6Sutun }},1fr)" @endif>
                @foreach ($r6Rakamlar as $stat)
                    <div class="kpi"><span>{{ $stat['label'] ?? '' }}</span><b>{{ $stat['value'] ?? '' }}</b></div>
                @endforeach
            </div>
        @endif

        @if ($r6Gelismeler->isNotEmpty())
            <section class="kart bolum-k">
                <h2>Yılın öne çıkan gelişmeleri</h2>
                <div class="olay-l">
                    @foreach ($r6Gelismeler as $milestone)
                        <div class="olay">
                            @if (filled($milestone['date'] ?? null))
                                <time datetime="{{ $milestone['date'] }}">{{ \Carbon\CarbonImmutable::parse($milestone['date'])->locale('tr')->isoFormat('D MMMM') }}</time>
                            @elseif (filled($milestone['period'] ?? null))
                                <span class="donem">{{ $milestone['period'] }}</span>
                            @else
                                <span class="donem"></span>
                            @endif
                            <div><b>{{ $milestone['title'] ?? '' }}</b><p>{{ $milestone['description'] ?? '' }}</p></div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="kart son-k">
            <span class="ikon-k"><x-redesign.icon name="party-popper" /></span>
            <h2>2027’ye birlikte</h2>
            <p>{{ $review['review_closing'] }}</p>
            <a class="mavi b" href="{{ route('posts.index') }}">Ografi’yi keşfet</a>
        </section>
    </div>
@endsection
