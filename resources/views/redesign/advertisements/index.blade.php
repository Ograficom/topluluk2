@extends('layouts.app')

{{--
    Reklam yöneticisi (yeni tasarım). Veriler AdvertisementController@index'ten: kullanıcının reklamları (15'erli sayfa) ve
    her reklamın analytics'i (gösterim, tıklama, okuma, kitle, son 14 gün). Eski sayfadaki gibi istatistikler yalnız onaylı ve
    yayın tarihleri içindeki reklamda dolar ve açılıp kapanır (sayfanın ilk reklamında açık başlar); akıştaki önizleme
    advertisements._card ile (preview).
--}}

@php
    $r6Aylar = ['01' => 'Oca', '02' => 'Şub', '03' => 'Mar', '04' => 'Nis', '05' => 'May', '06' => 'Haz', '07' => 'Tem', '08' => 'Ağu', '09' => 'Eyl', '10' => 'Eki', '11' => 'Kas', '12' => 'Ara'];
    $r6Sayi = fn ($deger) => number_format((float) $deger, 0, ',', '.');
    $r6Tl = fn ($tutar) => number_format((float) $tutar, fmod((float) $tutar, 1.0) == 0.0 ? 0 : 2, ',', '.').' ₺';
    // Denetleyicinin "d.m" gün etiketi ("19.11") tasarımdaki gibi "19 Kas" olur.
    $r6GunAy = function (string $gunAy) use ($r6Aylar): string {
        [$gun, $ay] = array_pad(explode('.', $gunAy), 2, '');
        return ltrim($gun, '0').' '.($r6Aylar[$ay] ?? $ay);
    };
    // Grafiğin dikey ölçeği: en büyük değeri aşan, 1, 2 ya da 5 ile başlayan üç eşit adım.
    $r6Adim = function (int $enCok): int {
        if ($enCok <= 0) {
            return 1;
        }
        $ham = $enCok / 3;
        $us = 10 ** floor(log10($ham));
        $kat = $ham / $us;
        return (int) max(1, round(($kat <= 1 ? 1 : ($kat <= 2 ? 2 : ($kat <= 5 ? 5 : 10))) * $us));
    };
    $r6Sure = function (int $saniye): string {
        if ($saniye < 60) {
            return $saniye.' sn';
        }
        $saat = intdiv($saniye, 3600);
        $dakika = intdiv($saniye % 3600, 60);
        return $saat > 0 ? $saat.' sa'.($dakika ? ' '.$dakika.' dk' : '') : $dakika.' dk'.($saniye % 60 ? ' '.($saniye % 60).' sn' : '');
    };
    $r6Tarihler = function ($baslangic, $bitis): string {
        $bas = $baslangic->copy()->timezone('Europe/Istanbul')->locale('tr');
        $bit = $bitis->copy()->timezone('Europe/Istanbul')->locale('tr');
        return $bas->translatedFormat($bas->year === $bit->year ? 'j F H:i' : 'j F Y H:i').' – '.$bit->translatedFormat('j F Y H:i');
    };
    // Durum: eski sayfanın etiketleri; "Yayında" yalnız reklam gerçekten gösterilirken (ödeme ve bütçe, AdvertisementController@click'teki koşul).
    $r6Durum = function ($ad): array {
        $gosteriliyor = $ad->status === 'approved' && $ad->starts_at->isPast() && $ad->ends_at->isFuture()
            && ($ad->billing_type === 'free' || ($ad->payment_status === 'paid' && (float) $ad->spent_amount < (float) $ad->total_budget));
        return match (true) {
            $ad->status === 'pending' => ['Onay bekliyor', null, 'hourglass'],
            $ad->status === 'approved' && $ad->ends_at->isPast() => ['Süresi doldu', null, 'clock'],
            $ad->status === 'approved' && $gosteriliyor => ['Yayında', 'yesil', 'circle-check'],
            $ad->status === 'approved' => ['Onaylandı', 'mavi-c', 'circle-check'],
            $ad->status === 'rejected' => ['Reddedildi', 'kirmizi', 'circle-x'],
            $ad->status === 'paused' => ['Durduruldu', null, 'ban'],
            default => [(string) $ad->status, null, 'info'],
        };
    };
@endphp

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Reklam yöneticisi')

@section('content')
    <section class="kart bas-k">
        <span class="ikon-k"><x-redesign.icon name="megaphone" /></span>
        <div class="bk-ic"><h1>Reklam yöneticisi</h1><p>Yayınlanan reklamlarının erişimini, etkileşimini ve hedef kitlesini takip et.</p></div>
        @if (\App\Models\SiteSetting::advertisementCreationEnabled())
        <a class="mavi" href="{{ route('advertisements.create') }}"><x-redesign.icon name="plus" />Reklam oluştur</a>
        @endif
    </section>

    @forelse ($ads as $ad)
        @php
            $stats = $ad->analytics;
            $r6Canli = $ad->status === 'approved' && $ad->starts_at->isPast() && $ad->ends_at->isFuture();
            [$r6DurumYazi, $r6DurumRenk, $r6DurumIkon] = $r6Durum($ad);
            $r6Resim = $ad->imageUrl() ?? $ad->post?->coverImageUrl();
            $r6Kitle = $stats['members'] + $stats['visitors'];
            $r6UyeYuzde = $r6Kitle > 0 ? (int) round($stats['members'] / $r6Kitle * 100) : 0;
            $r6Tiklayan = $stats['member_clicks'] + $stats['visitor_clicks'];
            $r6UyeTikYuzde = $r6Tiklayan > 0 ? (int) round($stats['member_clicks'] / $r6Tiklayan * 100) : 0;
            $r6Butce = (float) $ad->total_budget;
            $r6Harcanan = (float) $ad->spent_amount;
            $r6Seriler = [];
            foreach ([['Gösterim', 'impressions', 'gösterim', 130], ['Tıklama', 'clicks', 'tıklama', 110]] as [$r6Ad, $r6Alan, $r6Birim, $r6Boy]) {
                $r6Degerler = $stats['timeline']->map(fn ($gun) => ['etiket' => $r6GunAy((string) $gun['date']), 'deger' => (int) $gun[$r6Alan]])->values();
                $r6Basamak = $r6Adim((int) $r6Degerler->max('deger'));
                $r6Seriler[] = ['ad' => $r6Ad, 'birim' => $r6Birim, 'boy' => $r6Boy, 'gunler' => $r6Degerler, 'adim' => $r6Basamak, 'tavan' => $r6Basamak * 3, 'toplam' => $r6Degerler->sum('deger')];
            }
        @endphp

        <section class="r6f-reklam" aria-label="{{ $ad->title }}">
            <section class="kart bolum-k">
                <div class="ust-e">Reklam performansı</div>
                <div class="reklam-s">
                    @if ($r6Resim)
                        <img src="{{ \App\Support\ListeGorseli::url($r6Resim) }}" alt="" loading="lazy">
                    @else
                        <span class="r6f-resim-yok" aria-hidden="true"><x-redesign.icon name="megaphone" /></span>
                    @endif
                    <div class="g">
                        <b>{{ $ad->title }}</b>
                        <span><span @class(['cip-d', $r6DurumRenk])><x-redesign.icon :name="$r6DurumIkon" />{{ $r6DurumYazi }}</span>Yayın: {{ $r6Tarihler($ad->starts_at, $ad->ends_at) }}</span>
                    </div>
                    <a class="gri" href="{{ route('advertisements.edit', $ad) }}"><x-redesign.icon name="pencil" />Reklamı düzenle</a>
                </div>
                @if ($ad->rejection_reason)
                    <p class="hata-m"><x-redesign.icon name="circle-alert" />Ret nedeni: {{ $ad->rejection_reason }}</p>
                @endif
            </section>

            <details class="r6f-ist" @if ($loop->first) open @endif>
                <summary class="kart"><x-redesign.icon name="chart-column" />İstatistikler ve önizleme<x-redesign.icon name="chevron-down" class="ok" /></summary>

                @if ($r6Canli)
                    <div class="kpi-s">
                        <div class="kpi"><span><x-redesign.icon name="eye" />Gösterim</span><b>{{ $r6Sayi($stats['impressions']) }}</b><small class="notr">toplam</small></div>
                        <div class="kpi"><span><x-redesign.icon name="mouse-pointer-click" />Tıklama</span><b>{{ $r6Sayi($stats['clicks']) }}</b><small class="notr">toplam</small></div>
                        <div class="kpi"><span><x-redesign.icon name="percent" />Tıklama oranı</span><b>%{{ number_format($stats['ctr'], 2, ',', '.') }}</b><small class="notr">tıklama / gösterim</small></div>
                    </div>

                    <section class="kart grafik-k r6f-grafik">
                        <div class="gb"><div><h2>Son 14 gün</h2><p>Gösterim ve tıklama değişimi</p></div></div>
                        @foreach ($r6Seriler as $r6Seri)
                            <h3>{{ $r6Seri['ad'] }}</h3>
                            @if ($r6Seri['toplam'] === 0)
                                <p class="r6f-bos-g">Son 14 günde henüz {{ $r6Seri['birim'] }} yok.</p>
                            @else
                                <div class="cgr" role="img" aria-label="Günlük {{ $r6Seri['birim'] }}, son 14 gün" style="--h:{{ $r6Seri['boy'] }}px">
                                    <div class="ey">
                                        @for ($r6i = 0; $r6i <= 3; $r6i++)
                                            <span style="bottom:{{ number_format($r6i * 100 / 3, 2, '.', '') }}%">{{ $r6Sayi($r6Seri['adim'] * $r6i) }}</span>
                                        @endfor
                                    </div>
                                    <div class="al">
                                        @for ($r6i = 0; $r6i <= 3; $r6i++)
                                            <i style="bottom:{{ number_format($r6i * 100 / 3, 2, '.', '') }}%"></i>
                                        @endfor
                                        @foreach ($r6Seri['gunler'] as $r6Gun)
                                            <div class="sut" title="{{ $r6Gun['etiket'] }}: {{ $r6Sayi($r6Gun['deger']) }} {{ $r6Seri['birim'] }}"><b style="height:{{ number_format($r6Gun['deger'] / $r6Seri['tavan'] * 100, 2, '.', '') }}%">@if ($loop->last)<em>{{ $r6Sayi($r6Gun['deger']) }}</em>@endif</b></div>
                                        @endforeach
                                    </div>
                                    <div></div>
                                    <div class="ex">
                                        @foreach ($r6Seri['gunler'] as $r6Gun)
                                            <span @class(['g' => $loop->index % 3 !== 0])>{{ $r6Gun['etiket'] }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </section>

                    <section class="kart bolum-k">
                        <h2>Erişim ve etkileşim</h2>
                        <p class="acik">Reklamın ayrıntılı performansı</p>
                        <div class="r6f-satirlar">
                            <div class="bilgi-s"><span>Ayrıntı görüntüleme</span><b>{{ $r6Sayi($stats['detail_views']) }}</b></div>
                            <div class="bilgi-s"><span>Dış bağlantı tıklaması</span><b>{{ $r6Sayi($stats['outbound_clicks']) }}</b></div>
                            <div class="bilgi-s"><span>Okuma (15 sn+)</span><b>{{ $r6Sayi($stats['reads']) }}</b></div>
                            <div class="bilgi-s"><span>Toplam okuma süresi</span><b>{{ $r6Sure((int) $stats['read_seconds']) }}</b></div>
                            <div class="bilgi-s"><span>Geri dönüş</span><b>{{ $r6Sayi($stats['returns']) }}</b></div>
                        </div>
                    </section>

                    <section class="kart bolum-k">
                        <h2>Reklamı kimler gördü?</h2>
                        <p class="acik">Tekil oturumlara göre · {{ $r6Sayi($stats['members']) }} üye, {{ $r6Sayi($stats['visitors']) }} ziyaretçi</p>
                        @if ($r6Kitle > 0)
                            <div class="r6f-cubuklar">
                                <div class="hbar"><span>Üyeler</span><span class="hiz"><i style="width:{{ $r6UyeYuzde }}%"></i></span><b>%{{ $r6UyeYuzde }}</b></div>
                                <div class="hbar"><span>Ziyaretçiler</span><span class="hiz"><i style="width:{{ 100 - $r6UyeYuzde }}%"></i></span><b>%{{ 100 - $r6UyeYuzde }}</b></div>
                            </div>
                        @else
                            <p class="r6f-bos-g">Henüz gösterim verisi yok.</p>
                        @endif
                        <h2 class="r6f-ikinci">Tıklayan kitle</h2>
                        <p class="acik">Reklam bağlantısına tıklayanlar · {{ $r6Sayi($stats['member_clicks']) }} üye, {{ $r6Sayi($stats['visitor_clicks']) }} ziyaretçi</p>
                        @if ($r6Tiklayan > 0)
                            <div class="r6f-cubuklar">
                                <div class="hbar"><span>Üyeler</span><span class="hiz"><i style="width:{{ $r6UyeTikYuzde }}%"></i></span><b>%{{ $r6UyeTikYuzde }}</b></div>
                                <div class="hbar"><span>Ziyaretçiler</span><span class="hiz"><i style="width:{{ 100 - $r6UyeTikYuzde }}%"></i></span><b>%{{ 100 - $r6UyeTikYuzde }}</b></div>
                            </div>
                        @else
                            <p class="r6f-bos-g">Henüz tıklama verisi yok.</p>
                        @endif
                    </section>

                    <section class="kart bolum-k">
                        <h2>Reklam bütçesi</h2>
                        <div class="bilgi-s r6f-satirlar"><span>Harcanan</span><b>{{ $r6Tl($r6Harcanan) }} / {{ $r6Tl($r6Butce) }}</b></div>
                        <div class="ilerleme r6f-butce-cubuk"><i style="width:{{ $r6Butce > 0 ? number_format(min(100, $r6Harcanan / $r6Butce * 100), 2, '.', '') : 0 }}%"></i></div>
                        <div class="bilgi-s"><span>Kalan bütçe</span><b>{{ $r6Tl(max(0, $r6Butce - $r6Harcanan)) }}</b></div>
                        <div class="bilgi-s"><span>Günlük reklam ücreti</span><b>{{ $r6Tl($ad->daily_budget) }}</b></div>
                        <div class="bilgi-s"><span>Kalan süre</span><b>{{ max(1, (int) ceil(now()->diffInMinutes($ad->ends_at) / 1440)) }} gün</b></div>
                    </section>
                @else
                    <section class="kart bolum-k">
                        <h2>İstatistikler henüz hazır değil</h2>
                        <p class="acik">Gösterim, tıklama, okuma ve hedef kitle verileri reklam yayınlandığında burada toplanmaya başlayacak.</p>
                    </section>
                @endif

                <div class="r6f-onizleme">
                    <p class="ust-e">Akıştaki önizleme</p>
                    @include('advertisements._card', ['ad' => $ad, 'preview' => true])
                </div>
            </details>
        </section>
    @empty
        @if (\App\Models\SiteSetting::advertisementCreationEnabled())
        @include('r6.bos', ['ikon' => 'megaphone', 'baslik' => 'Henüz reklamın yok', 'aciklama' => 'İlk reklamını oluştur, onaylandığında istatistikleri burada görünür.', 'dugme' => 'Reklam oluştur', 'url' => route('advertisements.create')])
        @else
            @include('r6.bos', ['ikon' => 'megaphone', 'baslik' => 'Henüz reklamın yok', 'aciklama' => 'Yeni reklam başvuruları şu anda kapalı.'])
        @endif
    @endforelse

    @include('layouts._pagination', ['paginator' => $ads])
@endsection
