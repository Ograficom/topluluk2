@extends('layouts.app')

{{--
    2026 yıl özeti (yeni tasarım; 2026-12-14 sade sürüm): ana sayfa gibi üç sütun (sol menü, orta içerik, sağ kutular)
    ve sitenin kendi kart stilleri. Metinler yönetim panelinin yeni yıl ayarlarından gelir ($review: review_title,
    review_intro, review_stats, review_milestones, review_closing). Topluluk ve kişisel rakamlar veritabanındaki gerçek
    sayılardır (App\Support\YearReviewStats).
--}}

@section('r6', '1')
@section('title', $review['review_title'])
@section('description', \Illuminate\Support\Str::limit($review['review_intro'], 155))

@push('head')
<style>
    /* 2026 yıl özeti, sade: sitenin kart, renk ve yazı değişkenleriyle */
    .yil-sade{display:grid;gap:12px}
    .yil-sade .kart{padding:20px}
    .yil-sade-bas{display:grid;gap:8px}
    .yil-sade-etiket{display:inline-flex;align-items:center;gap:6px;justify-self:start;padding:4px 10px;border-radius:14px;background:var(--unread);color:var(--accent);font:500 13px/18px var(--font)}
    .yil-sade-etiket svg{width:15px;height:15px}
    .yil-sade-bas h1{font:600 24px/30px var(--font);color:var(--ink)}
    .yil-sade-bas p,.yil-sade-k > p,.yil-sade-davet p{font:400 16px/24px var(--font);color:var(--muted)}
    .yil-sade-k{display:grid;gap:14px}
    .yil-sade-k h2{font:600 18px/24px var(--font);color:var(--ink)}
    .yil-sade-kisi{display:flex;align-items:center;gap:12px}
    .yil-sade-kisi .yav{flex:none;width:48px;height:48px;border-radius:50%;object-fit:cover}
    .yil-sade-kisi p{margin-top:2px;font:400 14px/20px var(--font);color:var(--muted)}
    .yil-sade-kisi p b{font-weight:600;color:var(--accent)}
    .yil-sade-sayilar{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
    .yil-sade-sayilar > div{position:relative;overflow:hidden;display:grid;align-content:start;gap:2px;min-height:96px;padding:12px 14px 34px;border-radius:14px;background:var(--chip)}
    .yil-sade-sayilar b,.yil-sade-sayilar span{position:relative;z-index:1}
    .yil-iz{position:absolute;left:0;right:0;bottom:6px;width:100%;height:30px}
    .yil-iz-cizgi{fill:none;stroke:var(--muted);stroke-opacity:.75;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round;vector-effect:non-scaling-stroke}
    .yil-iz-dolgu{fill:var(--muted);fill-opacity:.07}
    .yil-sade-sayilar b{font:600 22px/28px var(--font);color:var(--ink);font-variant-numeric:tabular-nums}
    .yil-sade-sayilar span{font:400 13px/18px var(--font);color:var(--muted)}
    .yil-sade-liste{display:grid;margin:0;padding:0;list-style:none}
    .yil-sade-liste li{display:grid;gap:2px;padding:10px 0}
    .yil-sade-liste li + li{box-shadow:inset 0 1px 0 var(--line)}
    .yil-sade-liste span{font:400 13px/18px var(--font);color:var(--muted)}
    .yil-sade-liste a,.yil-sade-liste b{font:500 15px/22px var(--font);color:var(--ink)}
    .yil-sade-liste a:hover{color:var(--accent)}
    .yil-sade-liste em{font:400 13px/18px var(--font);font-style:normal;color:var(--muted)}
    .yil-sade-davet{grid-template-columns:1fr auto;align-items:center}
    .yil-sade-olaylar{display:grid;margin:0;padding:0;list-style:none}
    .yil-sade-olaylar li{display:grid;gap:2px;padding:12px 0}
    .yil-sade-olaylar li + li{box-shadow:inset 0 1px 0 var(--line)}
    .yil-sade-olaylar time{font:500 13px/18px var(--font);color:var(--accent)}
    .yil-sade-olaylar b{font:500 16px/22px var(--font);color:var(--ink)}
    .yil-sade-olaylar p{font:400 15px/22px var(--font);color:var(--muted)}
    .yil-sade-son{justify-items:start}
    .yil-grafik{display:grid;gap:6px}
    .yil-grafik svg{display:block;width:100%;height:150px;overflow:visible}
    .yil-grafik-izgara{stroke:var(--line);stroke-width:1;stroke-dasharray:3 4;vector-effect:non-scaling-stroke}
    .yil-grafik-aylar{display:flex;justify-content:space-between;font:400 11px/14px var(--font);color:var(--muted)}
    .yil-grafik-aylar span{width:0;display:flex;justify-content:center;white-space:nowrap}
    .yil-grafik-aylar span:first-child{justify-content:flex-start}
    .yil-grafik-aylar span:last-child{justify-content:flex-end}
    .yil-grafik-lejant{display:flex;flex-wrap:wrap;gap:6px 16px;font:400 13px/18px var(--font);color:var(--muted)}
    .yil-grafik-lejant span{display:inline-flex;align-items:center;gap:6px}
    .yil-grafik-lejant i{width:10px;height:10px;border-radius:50%}
    .yil-grafik-lejant b{font-weight:600;color:var(--ink)}
    .yil-sade-alt{font:500 14px/20px var(--font);color:var(--ink)}
    @media (max-width:700px){
        .yil-sade .kart{padding:16px}
        .yil-sade-sayilar{grid-template-columns:repeat(2,minmax(0,1fr))}
        .yil-sade-davet{grid-template-columns:1fr}
        .yil-grafik svg{height:120px}
        .yil-grafik-aylar{font-size:10px}
    }
</style>
@endpush

@section('content')
    @php
        $r6Rakamlar = collect($review['review_stats'] ?? [])->filter(fn ($stat) => is_array($stat) && (filled($stat['value'] ?? null) || filled($stat['label'] ?? null)))->values();
        $r6Gelismeler = collect($review['review_milestones'] ?? [])->filter(fn ($item) => is_array($item))->values();
        $r6Site = \App\Support\YearReviewStats::site();
        $r6Ben = auth()->user();
        $r6Benim = $r6Ben ? \App\Support\YearReviewStats::forUser($r6Ben) : [];
        [$r6Unvan, $r6UnvanAciklama] = \App\Support\YearReviewStats::title($r6Benim);
        $r6Sayi = fn ($n) => number_format((int) $n, 0, ',', '.');
        $r6SiteKart = array_values(array_filter([
            ['Yazı', $r6Site['posts'] ?? 0, $r6Site['posts_monthly'] ?? []],
            ['Okunma', $r6Site['views'] ?? 0, $r6Site['views_monthly'] ?? []],
            ['Yorum', $r6Site['comments'] ?? 0, $r6Site['comments_monthly'] ?? []],
            ['Tepki', $r6Site['reactions'] ?? 0, $r6Site['reactions_monthly'] ?? []],
            ['Yeni üye', $r6Site['members'] ?? 0, $r6Site['members_monthly'] ?? []],
        ], fn ($row) => (int) $row[1] > 0));
    @endphp

    <div class="yil-sade">
        <section class="kart yil-sade-bas">
            <span class="yil-sade-etiket"><x-redesign.icon name="sparkles" />Ografi · 2026</span>
            <h1>{{ $review['review_title'] }}</h1>
            <p>{{ $review['review_intro'] }}</p>
        </section>

        @if ($r6Ben)
            <section class="kart yil-sade-k" aria-labelledby="yil-sade-sen">
                <div class="yil-sade-kisi">
                    <x-redesign.avatar :user="$r6Ben" :size="48" />
                    <div>
                        <h2 id="yil-sade-sen">Senin 2026’n</h2>
                        <p><b>{{ $r6Unvan }}</b> · {{ $r6UnvanAciklama }}</p>
                    </div>
                </div>
                <div class="yil-sade-sayilar">
                    @foreach ([
                        ['posts', 'Yazı'],
                        ['views', 'Okunma'],
                        ['reactions_received', 'Aldığın tepki'],
                        ['comments', 'Yorum'],
                        ['followers', 'Yeni takipçi'],
                        ['reactions_given', 'Verdiğin tepki'],
                    ] as [$r6Anahtar, $r6Ad])
                        <div><b>{{ $r6Sayi($r6Benim[$r6Anahtar] ?? 0) }}</b><span>{{ $r6Ad }}</span>@include('pages._yil-iz', ['veri' => $r6Benim[$r6Anahtar.'_monthly'] ?? []])</div>
                    @endforeach
                </div>
                @if (array_sum($r6Benim['posts_monthly'] ?? []) + array_sum($r6Benim['comments_monthly'] ?? []) > 0)
                    <div class="yil-sade-alt">Aylara göre hareketin</div>
                    @include('pages._yil-grafik', ['id' => 'yil-ben', 'seriler' => array_values(array_filter([
                        ['Yazı', $r6Benim['posts_monthly'] ?? array_fill(0, 12, 0), '#F5A524'],
                        ['Yorum', $r6Benim['comments_monthly'] ?? array_fill(0, 12, 0), 'var(--accent)'],
                    ], fn ($s) => array_sum($s[1]) > 0))])
                @endif
                @if (($r6Benim['top_post'] ?? null) || ($r6Benim['busiest_month'] ?? null))
                    <ul class="yil-sade-liste">
                        @if ($r6Benim['top_post'] ?? null)
                            <li><span>En çok okunan yazın</span><a href="{{ $r6Benim['top_post']['url'] }}">{{ $r6Benim['top_post']['title'] }}</a><em>{{ $r6Sayi($r6Benim['top_post']['views']) }} okunma</em></li>
                        @endif
                        @if ($r6Benim['busiest_month'] ?? null)
                            <li><span>En hareketli ayın</span><b>{{ $r6Benim['busiest_month'] }}</b></li>
                        @endif
                    </ul>
                @endif
            </section>
        @else
            <section class="kart yil-sade-k yil-sade-davet">
                <div>
                    <h2>Senin 2026’n</h2>
                    <p>Giriş yap; yazıların, okunmaların ve aldığın tepkiler burada görünsün.</p>
                </div>
                <a class="mavi b" href="{{ route('login') }}">Kendi yılını gör</a>
            </section>
        @endif

        @if ($r6SiteKart || $r6Rakamlar->isNotEmpty())
            <section class="kart yil-sade-k" aria-labelledby="yil-sade-rakam">
                <h2 id="yil-sade-rakam">Rakamlarla 2026</h2>
                <div class="yil-sade-sayilar">
                    @foreach ($r6SiteKart as [$r6Ad, $r6Deger, $r6Aylik])
                        <div><b>{{ $r6Sayi($r6Deger) }}</b><span>{{ $r6Ad }}</span>@include('pages._yil-iz', ['veri' => $r6Aylik])</div>
                    @endforeach
                    @foreach ($r6Rakamlar as $stat)
                        <div><b>{{ $stat['value'] ?? '' }}</b><span>{{ $stat['label'] ?? '' }}</span></div>
                    @endforeach
                </div>
                @if (array_sum($r6Site['posts_monthly'] ?? []) + array_sum($r6Site['comments_monthly'] ?? []) > 0)
                    <div class="yil-sade-alt">Aylara göre topluluk</div>
                    @include('pages._yil-grafik', ['id' => 'yil-site', 'seriler' => array_values(array_filter([
                        ['Yazı', $r6Site['posts_monthly'] ?? array_fill(0, 12, 0), '#F5A524'],
                        ['Yorum', $r6Site['comments_monthly'] ?? array_fill(0, 12, 0), 'var(--accent)'],
                    ], fn ($s) => array_sum($s[1]) > 0))])
                @endif
            </section>
        @endif

        @if ($r6Gelismeler->isNotEmpty())
            <section class="kart yil-sade-k" aria-labelledby="yil-sade-olay">
                <h2 id="yil-sade-olay">Yılın öne çıkan gelişmeleri</h2>
                <ol class="yil-sade-olaylar">
                    @foreach ($r6Gelismeler as $milestone)
                        <li>
                            @if (filled($milestone['date'] ?? null))
                                <time datetime="{{ $milestone['date'] }}">{{ \Carbon\CarbonImmutable::parse($milestone['date'])->locale('tr')->isoFormat('D MMMM') }}</time>
                            @elseif (filled($milestone['period'] ?? null))
                                <time>{{ $milestone['period'] }}</time>
                            @endif
                            <b>{{ $milestone['title'] ?? '' }}</b>
                            @if (filled($milestone['description'] ?? null))<p>{{ $milestone['description'] }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <section class="kart yil-sade-k yil-sade-son">
            <h2>2027’ye birlikte</h2>
            <p>{{ $review['review_closing'] }}</p>
            <a class="mavi b" href="{{ route('posts.index') }}">Ografi’yi keşfet</a>
        </section>
    </div>
@endsection
