{{-- İstatistiklerim (AuthorStatisticsController): dönem seçimi, özet kutuları, günlük görüntülenme/okunma grafiği,
     trafik kaynakları ve yazı tablosu. Grafik saf CSS ile çizilir (kütüphane yok), açık/koyu temada aynı görünür. --}}
@extends('layouts.app')
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', 'İstatistiklerim')
@section('robots', 'noindex,nofollow')

@php
    $r6Sayi = fn ($value) => number_format((int) $value, 0, ',', '.');
    $r6Degisim = $previousViews > 0 ? (int) round(($periodViews - $previousViews) / $previousViews * 100) : null;
    $r6OkumaOrani = $periodViews > 0 ? (int) round($periodReads / $periodViews * 100) : null;
@endphp

@section('content')
    <section class="kart bas-k r6-ist-bas">
        <span class="ikon-k"><x-redesign.icon name="chart-column" /></span>
        <div class="bk-ic">
            <h1>İstatistiklerim</h1>
            <p>Yazılarının son {{ $days }} gündeki performansı.</p>
        </div>
        <nav class="seg" aria-label="Dönem">
            @foreach ($ranges as $range)
                <a href="{{ route('author-statistics.index', ['gun' => $range]) }}" @class(['aktif' => $days === $range]) @if ($days === $range) aria-current="page" @endif>{{ $range }} gün</a>
            @endforeach
        </nav>
    </section>

    <div class="kpi-s r6-ist-kpi">
        <div class="kpi">
            <span><x-redesign.icon name="eye" />Görüntülenme</span>
            <b>{{ $r6Sayi($periodViews) }}</b>
            @if ($r6Degisim !== null)
                <small @class(['r6-ist-dusus' => $r6Degisim < 0])><x-redesign.icon :name="$r6Degisim < 0 ? 'trending-down' : 'trending-up'" />%{{ abs($r6Degisim) }} önceki {{ $days }} güne göre</small>
            @else
                <small class="r6-ist-notr">Toplam {{ $r6Sayi($totalViews) }}</small>
            @endif
        </div>
        <div class="kpi">
            <span><x-redesign.icon name="book-open" />Okunma oranı</span>
            <b>{{ $r6OkumaOrani !== null ? '%'.$r6OkumaOrani : '—' }}</b>
            <small class="r6-ist-notr">{{ $r6Sayi($periodReads) }} kez sonuna kadar okundu</small>
        </div>
        <div class="kpi">
            <span><x-redesign.icon name="users" />Takipçi</span>
            <b>{{ $r6Sayi($followers) }}</b>
            <small @class(['r6-ist-notr' => $newFollowers === 0])>@if ($newFollowers > 0)<x-redesign.icon name="trending-up" />+{{ $r6Sayi($newFollowers) }} bu dönemde @else Bu dönemde yeni takipçi yok @endif</small>
        </div>
    </div>
    <div class="kpi-s r6-ist-kpi">
        <div class="kpi"><span><x-redesign.icon name="smile" />Tepki</span><b>{{ $r6Sayi($reactions) }}</b><small class="r6-ist-notr">Bu dönemde</small></div>
        <div class="kpi"><span><x-redesign.icon name="message-circle" />Yorum</span><b>{{ $r6Sayi($comments) }}</b><small class="r6-ist-notr">Bu dönemde</small></div>
        <div class="kpi"><span><x-redesign.icon name="bookmark" />Kaydetme</span><b>{{ $r6Sayi($bookmarks) }}</b><small class="r6-ist-notr">Bu dönemde</small></div>
    </div>

    <section class="kart grafik-k">
        <div class="gb">
            <div>
                <h2>Günlük görüntülenme</h2>
                <p>Koyu sütun görüntülenme, açık sütun sonuna kadar okunma.</p>
            </div>
            <span class="r6-ist-lejant" aria-hidden="true"><i class="g"></i>Görüntülenme<i class="o"></i>Okunma</span>
        </div>
        @if ($periodViews > 0)
            <div class="r6-ist-grafik" role="img" aria-label="Son {{ $days }} günde toplam {{ $r6Sayi($periodViews) }} görüntülenme, {{ $r6Sayi($periodReads) }} okunma" style="--r6-gun: {{ count($series) }}">
                @foreach ($series as $r6Gun)
                    <div class="r6-ist-sutun" title="{{ $r6Gun['label'] }}: {{ $r6Sayi($r6Gun['views']) }} görüntülenme, {{ $r6Sayi($r6Gun['reads']) }} okunma">
                        <span class="g" style="height: {{ round($r6Gun['views'] / $maxDaily * 100, 2) }}%"></span>
                        <span class="o" style="height: {{ round(min($r6Gun['reads'], $r6Gun['views']) / $maxDaily * 100, 2) }}%"></span>
                    </div>
                @endforeach
            </div>
            <div class="r6-ist-eksen" aria-hidden="true">
                <span>{{ $series[0]['label'] }}</span>
                <span>{{ $series[intdiv(count($series), 2)]['label'] }}</span>
                <span>{{ $series[count($series) - 1]['label'] }}</span>
            </div>
        @else
            <p class="r6-ist-bos">Bu dönemde henüz görüntülenme kaydı yok.@if (! $trackingSince) Günlük veriler, yazıların bundan sonra aldığı ziyaretlerle birikmeye başlar.@endif</p>
        @endif
        @if ($trackingSince)<p class="r6-ist-not">Günlük veriler {{ $trackingSince }} tarihinden beri tutuluyor. Botlar ve kendi ziyaretlerin sayılmaz.</p>@endif
    </section>

    <section class="kart grafik-k">
        <div class="gb"><div><h2>Trafik kaynakları</h2><p>Okurların yazılarına nereden geldiği.</p></div></div>
        <ul class="r6-ist-kaynak" role="list">
            @foreach ($sources as $r6Kaynak)
                @php($r6Oran = (int) round($r6Kaynak['count'] / $sourceTotal * 100))
                <li style="--r6-oran: {{ $sources->sum('count') > 0 ? $r6Oran : 0 }}%">
                    <span class="r6-ist-kaynak-ikon"><x-redesign.icon :name="$r6Kaynak['icon']" /></span>
                    <span class="r6-ist-kaynak-ad"><b>{{ $r6Kaynak['label'] }}</b><small>{{ $r6Kaynak['hint'] }}</small></span>
                    <span class="r6-ist-kaynak-sayi"><b>{{ $sources->sum('count') > 0 ? '%'.$r6Oran : '—' }}</b><small>{{ $r6Sayi($r6Kaynak['count']) }}</small></span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="kart grafik-k">
        <div class="gb"><div><h2>Yazıların</h2><p>Bu dönemde en çok görüntülenenler önce. Toplam {{ $r6Sayi($postCount) }} yazı.</p></div></div>
        @if ($posts->isEmpty())
            @include('redesign.r6.bos', ['ikon' => 'file-text', 'baslik' => 'Henüz yayında yazın yok', 'dugme' => 'Yazı yaz', 'url' => route('posts.create')])
        @else
            <div class="r6-ist-tablo-k">
                <table class="r6-ist-tablo">
                    <thead>
                        <tr>
                            <th scope="col">Yazı</th>
                            <th scope="col" class="s">Dönemde</th>
                            <th scope="col" class="s">Toplam</th>
                            <th scope="col" class="s">Okunma</th>
                            <th scope="col" class="s">Tepki</th>
                            <th scope="col" class="s">Yorum</th>
                            <th scope="col" class="s">Kayıt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $r6Yazi)
                            <tr>
                                <th scope="row">
                                    <a href="{{ route('posts.show', $r6Yazi) }}">{{ $r6Yazi->title }}</a>
                                    <small>{{ $r6Yazi->published_at?->copy()->setTimezone($timezone)->locale('tr')->translatedFormat('j M Y') }}</small>
                                </th>
                                <td class="s">{{ $r6Sayi($r6Yazi->period_views) }}</td>
                                <td class="s">{{ $r6Sayi($r6Yazi->views) }}</td>
                                <td class="s">{{ $r6Yazi->period_views > 0 ? '%'.min(100, (int) round($r6Yazi->period_reads / $r6Yazi->period_views * 100)) : '—' }}</td>
                                <td class="s">{{ $r6Sayi($r6Yazi->reactions_count) }}</td>
                                <td class="s">{{ $r6Sayi($r6Yazi->comments_count) }}</td>
                                <td class="s">{{ $r6Sayi($r6Yazi->bookmarks_count) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
