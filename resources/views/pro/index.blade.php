{{--
    Ografi PRO tanıtım sayfası. Ana sayfa gibi üç sütunlu yeni tasarım düzeninde (sol menü, orta akış, sağ sütun)
    ve yalnızca sitenin kendi bileşen sınıflarıyla (kart, bas-k, bolum-k, pro-fayda, plan-k, kisa-b, bilgi-s, kutu, mavi/gri)
    kurulur; ayrı stil dosyası yüklemez. Sağ sütun @section('r6-sag') ile sayfaya özel kutuları gösterir.
--}}
@extends('layouts.app')
@section('r6', '1')
@section('title', 'Ografi PRO')
@section('description', 'Ografi PRO ile reklamsız okuma, yapay zekâ destekli gönderi özetleme, sesli özet ve günlük mesaj kotası olmadan mesajlaşma ayrıcalıklarını keşfet.')
@section('canonical', route('pro.index'))
@php
    $prices = config('redesign.pro.prices', []);
    $monthly = (float) ($prices['monthly'] ?? 0);
    $yearly = (float) ($prices['yearly'] ?? 0);
    $saving = $monthly > 0 ? max(0, (int) round(100 * (1 - $yearly / ($monthly * 12)))) : 0;
    $freeMonths = $monthly > 0 ? max(0, (int) round(12 - $yearly / $monthly)) : 0;
    $money = fn ($n) => number_format($n, floor($n) == $n ? 0 : 2, ',', '.').' TL';
    $r6ProAktif = (bool) auth()->user()?->isPro();
    $r6ProBitis = $r6ProAktif ? auth()->user()->pro_until : null;
    $features = [
        ['eye-off', 'Reklamsız deneyim', 'Ana akışta ve sağ sütunda reklam olmadan içerikleri keşfet.'],
        ['badge-check', 'PRO profil rozeti', 'Profilinde ve gönderilerinde PRO üyeliğini göster.'],
        ['smile', 'Özel tepkiler', 'Özel emoji ve GIF tepkilerini kullan, tepki verenleri gör.'],
        ['at-sign', 'Özel kullanıcı adı', 'Kullanılabilir bir kullanıcı adıyla profil adresini kişiselleştir.'],
        ['circle-user', 'Özel profil çerçevesi', 'Profil fotoğrafına hazır renklerden ya da kendi seçtiğin iki renkten degrade çerçeve ekle.'],
        ['folder-plus', 'Sınırsız favori klasörü', 'Favorilerini istediğin kadar klasörde (koleksiyonda) topla (ücretsizde 30).'],
        ['file-text', 'Gönderi özetleme', 'Uzun gönderileri yapay zekâyla özetle, dilersen sesli dinle.'],
        ['messages-square', 'Sınırsız mesajlaşma', 'Günlük 50 mesaj kotasına takılmadan yazış.'],
        ['headphones', 'Premium sesler', 'Gönderileri premium ses seçenekleriyle dinle.'],
        ['palette', 'Kendi temanı oluştur', 'Renklerini seç, Ografi’yi zevkine göre kur.'],
        ['pin', '3 gönderi sabitleme', 'Profilinde 3 gönderiyi öne çıkar (ücretsizde 1).'],
        ['users-round', 'Çoklu yazar desteği', 'Bir gönderiye 4 ortak yazar ekle (ücretsizde 1).'],
        ['video', 'Videolu profil resmi', 'Profil resminin yerine video kullan.'],
        ['smartphone', 'Özel uygulama simgesi', 'Desteklenen cihazlarda uygulama simgeni seç.'],
        ['users', 'Çoklu hesap kullanımı', 'İki hesap arasında şifresiz geçiş yap (herkese açık).'],
        ['heart', 'Ografi’ye destek', 'Topluluğun gelişimine ve sunucu giderlerine katkıda bulun.'],
    ];
    // Karşılaştırma: [simge, özellik, ücretsiz, pro]; true = var, false = yok, metin = değer.
    $compare = [
        ['book-open', 'Okuma, yazma ve paylaşma', true, true],
        ['eye-off', 'Reklamsız okuma', false, true],
        ['messages-square', 'Günlük mesaj hakkı', '50', 'Sınırsız'],
        ['pin', 'Sabitlenen gönderi', '1', '3'],
        ['users-round', 'Ortak yazar', '1', '4'],
        ['folder-plus', 'Favori klasörü', '30', 'Sınırsız'],
        ['file-text', 'Yapay zekâ özeti', false, true],
        ['headphones', 'Premium sesler', false, true],
        ['smile', 'Özel tepkiler', false, true],
        ['palette', 'Kendi temanı oluştur', false, true],
        ['badge-check', 'PRO rozeti', false, true],
        ['circle-user', 'Özel profil çerçevesi', false, true],
        ['at-sign', 'Özel kullanıcı adı', false, true],
    ];
    $faq = [
        ['PRO üyeliğim ne zaman başlar?', 'Ödemen yönetici tarafından onaylandığında üyelik süren başlar ve sana bildirim gelir.'],
        ['Üyeliğimi nereden yönetebilirim?', 'Ayarlar › Pro abonelik bölümünden ödeme taleplerini ve üyelik süreni takip edebilirsin.'],
        ['PRO ile mesaj sınırı kalkıyor mu?', 'Evet. Normal üyelerin günlük 50 mesaj hakkı gece 00.00’da yenilenir; aktif PRO üyelerinde günlük kota yoktur. Spam önlemleri herkes için geçerlidir.'],
        ['Hesap açmam gerekiyor mu?', 'Planları herkes görebilir. PRO üyeliği başlatmak için hesabına giriş yapman gerekir.'],
    ];
@endphp

@section('content')
    @include('pro._skeleton')
    {{-- 1. Sayfa başlığı --}}
    <section class="kart bas-k" data-pro-sk>
        <div class="bk-ic">
            <h1>Ografi PRO</h1>
            <p>Ografi’nin en iyi hâli: reklamsız, sınırsız ve tamamen sana göre.</p>
        </div>
        <a class="mavi" href="#pro-planlar" data-modal-btn="pro-plan">{{ $r6ProAktif ? 'Üyeliğini uzat' : "PRO'ya geç" }}</a>
    </section>

    {{-- 2. Tanıtım --}}
    <section class="kart bolum-k" data-pro-sk>
        <h2>Okumayı, yazmayı ve paylaşmayı bir üst seviyeye taşı.</h2>
        <p class="acik">Reklamsız oku, yapay zekâyla özetle, sınırsız yazış; profilini ve temanı kendine göre kur. Üstelik Ografi’nin büyümesine destek ol.</p>
        @if ($r6ProAktif)
            <div class="kisa-b pro-durum"><x-redesign.icon name="badge-check" /><div class="g"><b>PRO üyeliğin aktif. Teşekkürler!</b>@if ($r6ProBitis)<span>{{ $r6ProBitis->locale('tr')->translatedFormat('j F Y') }} tarihine kadar</span>@endif</div><a class="gri" href="{{ route('settings.section', 'pro') }}">Yönet</a></div>
        @endif
        <div class="alan">
            <div class="bilgi-s"><span>Ayrıcalık</span><b>{{ count($features) }} özellik</b></div>
            <div class="bilgi-s"><span>Reklam</span><b>0</b></div>
            <div class="bilgi-s"><span>Günlük mesaj</span><b>Sınırsız</b></div>
            <div class="bilgi-s"><span>Başlangıç fiyatı</span><b>{{ $money($monthly) }} / ay</b></div>
        </div>
        <div class="dug-sira">
            <a class="gri b ilk" href="#ozellikler">Ayrıcalıkları gör</a>
            <a class="mavi b" href="#pro-planlar" data-modal-btn="pro-plan">{{ $r6ProAktif ? 'Üyeliğini uzat' : "PRO'ya geç" }}<x-redesign.icon name="arrow-right" /></a>
        </div>
    </section>

    {{-- 3. Ayrıcalıklar --}}
    <section class="kart bolum-k" id="ozellikler" data-pro-sk aria-labelledby="pro-ozellik-baslik">
        <h2 id="pro-ozellik-baslik">PRO ayrıcalıkları</h2>
        <p class="acik">Üyeliğinle açılan tüm özellikler, tek pakette.</p>
        {{-- İlk 4 özellik açık gelir; düğmeye her basışta 4 tane daha açılır. --}}
        <ul class="pro-fayda" id="pro-fayda-liste">
            @foreach ($features as [$icon, $title, $desc])
                <li @if ($loop->index >= 4) hidden @endif><x-redesign.icon :name="$icon" /><span class="g"><b>{{ $title }}</b><span>{{ $desc }}</span></span></li>
            @endforeach
        </ul>
        @if (count($features) > 4)
            <div class="dug-sira"><button type="button" class="gri tam" data-pro-daha aria-controls="pro-fayda-liste">Daha fazla göster<x-redesign.icon name="chevron-down" /></button></div>
        @endif
    </section>

    {{-- 5. Karşılaştırma: iki sütunlu, ikonlu tablo --}}
    @php($r6Hucre = 'display:inline-flex;justify-content:center;width:84px;flex:none')
    <section class="kart bolum-k" aria-labelledby="pro-fark-baslik" data-pro-sk>
        <h2 id="pro-fark-baslik">Ücretsiz ve PRO</h2>
        <p class="acik">Ücretsiz üyelik her zaman var; PRO, üstüne gelenler.</p>
        <div class="alan" role="table" aria-label="Ücretsiz ve PRO karşılaştırması">
            <div class="bilgi-s" role="row">
                <span role="columnheader">Özellik</span>
                <b style="display:flex;gap:8px">
                    <span role="columnheader" style="{{ $r6Hucre }}"><span class="cip-d">Ücretsiz</span></span>
                    <span role="columnheader" style="{{ $r6Hucre }}"><span class="cip-d mavi-c"><x-redesign.icon name="badge-check" />PRO</span></span>
                </b>
            </div>
            @foreach ($compare as [$icon, $label, $free, $pro])
                <div class="bilgi-s" role="row">
                    <span role="rowheader" style="display:flex;align-items:center;gap:10px;color:var(--ink)"><span style="display:inline-flex;color:var(--accent)"><x-redesign.icon :name="$icon" /></span>{{ $label }}</span>
                    <b style="display:flex;gap:8px">
                        @foreach ([[$free, false], [$pro, true]] as [$value, $isPro])
                            <span role="cell" style="{{ $r6Hucre }}">
                                @if ($value === true)
                                    <span class="cip-d yesil" aria-label="Var"><x-redesign.icon name="check" /></span>
                                @elseif ($value === false)
                                    <span class="cip-d" aria-label="Yok"><x-redesign.icon name="minus" /></span>
                                @else
                                    <span @class(['cip-d', 'mavi-c' => $isPro])>{{ $value }}</span>
                                @endif
                            </span>
                        @endforeach
                    </b>
                </div>
            @endforeach
            <div class="bilgi-s" role="row">
                <span role="rowheader" style="display:flex;align-items:center;gap:10px;color:var(--ink);font-weight:500"><span style="display:inline-flex;color:var(--accent)"><x-redesign.icon name="wallet" /></span>Fiyat</span>
                <b style="display:flex;gap:8px">
                    <span role="cell" style="{{ $r6Hucre }}"><span class="cip-d">Ücretsiz</span></span>
                    <span role="cell" style="{{ $r6Hucre }}"><span class="cip-d mavi-c">{{ $money($monthly) }}/ay</span></span>
                </b>
            </div>
        </div>
        <div class="dug-sira">
            <a class="mavi b" href="#pro-planlar" data-modal-btn="pro-plan">{{ $r6ProAktif ? 'Üyeliğini uzat' : "PRO'ya geç" }}<x-redesign.icon name="arrow-right" /></a>
        </div>
    </section>

    {{-- 6. Sık sorulanlar --}}
    <section class="kart bolum-k" aria-labelledby="pro-sss-baslik" data-pro-sk>
        <h2 id="pro-sss-baslik">Merak edilenler</h2>
        @foreach ($faq as [$q, $a])
            <div class="kisa-b"><x-redesign.icon name="circle-help" /><div class="g"><b>{{ $q }}</b><span>{{ $a }}</span></div></div>
        @endforeach
        <div class="dug-sira">
            <a class="gri b ilk" href="{{ route('contacts') }}">Yardım al</a>
            <a class="gri b" href="{{ route('posts.index') }}">Ücretsiz devam et</a>
        </div>
    </section>

{{-- Plan seçimi penceresi: "PRO'ya geç" düğmeleri açar (data-modal-btn="pro-plan", app.js modal sistemi).
     Adres #pro-planlar ile gelinirse sayfa açılınca kendiliğinden açılır. --}}
<div class="modal r6-modal" id="pro-planlar" data-modal="pro-plan" role="dialog" aria-modal="true" aria-labelledby="pro-plan-baslik" aria-hidden="true">
    <div class="modal-content" tabindex="-1" style="width:560px">
        <button type="button" class="idug modal-close" data-modal-close aria-label="Kapat"><x-redesign.icon name="x" /></button>
        <h2 class="modal-title" id="pro-plan-baslik">Sana uyanı seç</h2>
        <p class="acik">İki seçenek, aynı ayrıcalıklar. Fark yalnızca ödeme dönemi.</p>
        <form action="{{ route('settings.section', 'pro') }}" method="GET">
            <div class="plan-sec">
                <label class="plan-k">
                    <input type="radio" name="plan" value="monthly">
                    <span class="ic">
                        <span class="ust-s"><b>Aylık</b></span>
                        <span class="fiyat">{{ $money($monthly) }}<small> / ay</small></span>
                    </span>
                </label>
                <label class="plan-k">
                    <input type="radio" name="plan" value="yearly" checked>
                    <span class="ic">
                        <span class="ust-s"><b>Yıllık</b>@if ($freeMonths > 0)<span class="cip-d yesil">{{ $freeMonths }} ay bedava</span>@elseif ($saving > 0)<span class="cip-d yesil">%{{ $saving }} avantaj</span>@endif</span>
                        <span class="fiyat">{{ $money($yearly) }}<small> / yıl · aylık&nbsp;{{ str_replace(' ', "\u{00A0}", $money($yearly / 12)) }}</small></span>
                    </span>
                </label>
            </div>
            <div class="kisa-b"><x-redesign.icon name="shield-check" /><div class="g"><b>Havale / EFT ile güvenli ödeme</b><span>Üyeliğin ödeme onayından sonra başlar; aboneliğini ayarlardan yönetirsin.</span></div></div>
            <div class="dug-sira">
                <button class="gri b ilk" type="submit" formaction="{{ route('pro.checkout.test') }}">Google Pay ile dene (Test)</button>
                <button class="mavi b" type="submit">{{ $r6ProAktif ? 'Üyeliğini uzat' : 'PRO ile devam et' }}<x-redesign.icon name="arrow-right" /></button>
            </div>
        </form>
    </div>
</div>
<script>
    document.querySelector('[data-pro-daha]')?.addEventListener('click', event => {
        const gizli = [...document.querySelectorAll('#pro-fayda-liste > li[hidden]')];
        gizli.slice(0, 4).forEach(li => { li.hidden = false; });
        if (gizli.length <= 4) event.currentTarget.parentElement.remove();
    });
    (() => {
        if (location.hash !== '#pro-planlar') return;
        const open = () => document.querySelector('[data-modal-btn="pro-plan"]')?.click();
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', open) : open();
    })();
</script>
@endsection

{{-- Sağ sütun: sayfaya özel kutular --}}
@section('r6-sag')
    <section class="kutu" data-pro-sk>
        <h3>PRO üyelik<a href="{{ route('settings.section', 'pro') }}">Yönet</a></h3>
        @if ($r6ProAktif)
            <div class="kisa-b pro-durum"><x-redesign.icon name="badge-check" /><div class="g"><b>Üyeliğin aktif</b>@if ($r6ProBitis)<span>{{ $r6ProBitis->locale('tr')->translatedFormat('j F Y') }}’e kadar</span>@endif</div></div>
        @endif
        <div class="bilgi-s"><span>Aylık</span><b>{{ $money($monthly) }}</b></div>
        <div class="bilgi-s"><span>Yıllık</span><b>{{ $money($yearly) }}@if ($freeMonths > 0) <span class="cip-d yesil">{{ $freeMonths }} ay bedava</span>@endif</b></div>
        <a class="mavi tam" href="#pro-planlar" data-modal-btn="pro-plan">{{ $r6ProAktif ? 'Üyeliğini uzat' : "PRO'ya geç" }}</a>
    </section>

    <section class="kutu" data-pro-sk>
        <h3>Öne çıkanlar</h3>
        <div class="cipler">
            @foreach (array_slice($features, 0, 8) as [$icon, $title])
                <a href="#ozellikler">{{ $title }}</a>
            @endforeach
        </div>
    </section>

    <section class="kutu" data-pro-sk>
        <h3>Yardım</h3>
        <div class="bilgi-s"><span>Abonelik ve ödemeler</span><b><a href="{{ route('settings.section', 'pro') }}">Ayarlar</a></b></div>
        <div class="bilgi-s"><span>Soruların mı var?</span><b><a href="{{ route('contacts') }}">İletişim</a></b></div>
    </section>
@endsection
