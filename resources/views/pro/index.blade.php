@extends('layouts.app')
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', 'Ografi PRO')
@section('description', 'Ografi PRO ile reklamsız okuma, yapay zekâ destekli gönderi özetleme, sesli özet ve günlük mesaj kotası olmadan mesajlaşma ayrıcalıklarını keşfet.')
@section('canonical', route('pro.index'))
@push('head')
    <link rel="stylesheet" href="{{ asset('assets/pro/pro.css') }}?v={{ @filemtime(public_path('assets/pro/pro.css')) }}">
@endpush
@php
    $prices = config('redesign.pro.prices', []);
    $monthly = (float) ($prices['monthly'] ?? 0);
    $yearly = (float) ($prices['yearly'] ?? 0);
    $saving = $monthly > 0 ? max(0, (int) round(100 * (1 - $yearly / ($monthly * 12)))) : 0;
    $money = fn ($n) => number_format($n, floor($n) == $n ? 0 : 2, ',', '.').' TL';
    $features = [
        ['eye-off', 'Reklamsız deneyim', 'Ana akışta ve sağ sütunda reklam olmadan içerikleri keşfet.'],
        ['badge-check', 'PRO profil rozeti', 'Profilinde ve gönderilerinde PRO üyeliğini göster.'],
        ['smile', 'Özel tepkiler', 'Gönderi ve yorumlarda özel emoji ve GIF tepkilerini kullan, tepki veren kullanıcıları gör.'],
        ['at-sign', 'Özel kullanıcı adı', 'Kullanılabilir bir kullanıcı adı seçerek profil adresini kişiselleştir.'],
        ['sparkles', 'Ografi’ye destek', 'Topluluğun gelişimine ve sunucu giderlerine katkıda bulun.'],
        ['users', 'Çoklu hesap kullanımı', 'İki hesabını aynı tarayıcıda sakla, yeniden şifre girmeden profiller arasında geçiş yap. Ücretsiz ve PRO üyelerde kullanılabilir.'],
        ['pin', '3 gönderi sabitleme', 'Profilinde en fazla 3 gönderiyi sabitle ve öne çıkar. Ücretsiz üyelerde bu sınır 1 gönderidir.'],
        ['coauthors', 'Çoklu yazar desteği', 'Bir gönderiye 4 ortak yazar ekle ve birlikte yayınla. Ücretsiz üyelerde 1 ortak yazar eklenebilir.'],
        ['volume-2', 'Premium sesler', 'Gönderileri premium ses seçenekleriyle dinle ve okuma deneyimini kişiselleştir.'],
        ['file-text', 'Gönderi özetleme', 'Uzun gönderileri yapay zekâ ile özetle, önemli noktaları hızla keşfet ve dilersen özeti sesli dinle.'],
        ['unlimited-messages', 'Sınırsız mesajlaşma', 'Günlük 50 mesaj kotasına takılmadan sohbetlerine devam et.'],
        ['app-icon', 'Özel uygulama simgesi', 'Desteklenen cihazlarda Ografi uygulama simgesini tarzına göre kişiselleştir.'],
        ['custom-theme', 'Kendi temanı oluştur', 'Renklerini seç, kendi temanı oluştur ve Ografi’yi zevkine göre kişiselleştir.'],
        ['video-avatar', 'Videolu profil resmi', 'Profiline hareket kat; profil resmin yerine video kullan.'],
    ];
@endphp
@php
    $r6ProAktif = (bool) auth()->user()?->isPro();
    $r6ProLogo = @file_get_contents(public_path('assets/pro/ografi-pro-logo.svg')) ?: '';
    // Kahraman bölümündeki yörüngede dönen öne çıkan ayrıcalıklar.
    $r6Oneler = [['eye-off', 'Reklamsız'], ['message-circle', 'Sınırsız mesaj'], ['sparkles', 'Yapay zekâ özeti'], ['palette', 'Kendi temanı oluştur']];
@endphp
@section('content')
<div class="ogpro ogp">
    {{-- 1. Kahraman: logo, mesaj, eylemler ve yüzen PRO işareti --}}
    <section class="ogp-hero" aria-labelledby="ogp-baslik">
        <div class="ogp-hero-isik" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="ogp-hero-ic">
            <div class="ogp-logo">{!! $r6ProLogo !!}</div>
            @if ($r6ProAktif)
                <p class="ogp-aktif"><x-redesign.icon name="badge-check" />PRO üyeliğin aktif. Teşekkürler!</p>
            @endif
            <span class="ogp-davet">Ayrıcalıklı üyelik</span>
            <h1 id="ogp-baslik">Ografi'nin<br><em>en iyi hâli.</em></h1>
            <p class="ogp-hero-metin">Reklamsız oku, yapay zekâyla özetle, sınırsız yazış, profilini ve temanı tamamen kendine göre kur. Üstelik Ografi'nin büyümesine destek ol.</p>
            <div class="ogp-hero-eylem">
                <a href="#pro-planlar" class="ogp-dugme birincil">{{ $r6ProAktif ? 'Üyeliğini uzat' : "PRO'ya geç" }}<x-redesign.icon name="arrow-right" /></a>
                <a href="#ozellikler" class="ogp-dugme ikincil">Ayrıcalıkları gör</a>
            </div>
            <p class="ogp-hero-not">Aylık {{ $money($monthly) }}'den başlayan fiyatlarla @if ($saving > 0)· yıllıkta %{{ $saving }} avantaj @endif</p>
        </div>
        <div class="ogp-hero-gorsel" aria-hidden="true">
            <div class="ogp-hale"></div>
            {{-- Metal üyelik kartı: VIP hissi; isim, giriş yapmış kullanıcının adı. --}}
            <div class="ogp-kart-sahne">
                <div class="ogp-uye-kart">
                    <span class="ogp-kart-parilti"></span>
                    <div class="ogp-kart-ust">
                        <img src="{{ asset('assets/pro/ografi-pro-mark.svg') }}" alt="" width="44" height="44" decoding="async">
                        <span class="ogp-kart-tur">PRO<small>MEMBER</small></span>
                    </div>
                    <span class="ogp-kart-cip"><i></i><i></i><i></i><i></i></span>
                    <div class="ogp-kart-alt">
                        <div>
                            <small>Üye</small>
                            <b>{{ \Illuminate\Support\Str::limit(auth()->user()?->displayName() ?? 'Senin adın', 22, '…') }}</b>
                        </div>
                        <div class="sag">
                            <small>Ayrıcalık</small>
                            <b>{{ count($features) }}</b>
                        </div>
                    </div>
                </div>
            </div>
            @foreach ($r6Oneler as [$r6Ikon, $r6Ad])
                <span class="ogp-cip ogp-cip-{{ $loop->iteration }}"><x-redesign.icon :name="$r6Ikon" />{{ $r6Ad }}</span>
            @endforeach
        </div>
    </section>

    {{-- 2. Kısa özet şeridi --}}
    <section class="ogp-serit" aria-label="Kısaca PRO">
        <div><b>{{ count($features) }}</b><span>ayrıcalık</span></div>
        <div><b>0</b><span>reklam</span></div>
        <div><b>∞</b><span>günlük mesaj</span></div>
        <div><b>4</b><span>ortak yazar</span></div>
    </section>

    {{-- 3. Ayrıcalıklar --}}
    <section class="ogp-bolum" id="ozellikler" aria-labelledby="ogp-ozellik-baslik">
        <header class="ogp-bolum-bas">
            <span class="ogp-ust-baslik">PRO AYRICALIKLARI</span>
            <h2 id="ogp-ozellik-baslik">Ografi'yi kendine göre yaşa.</h2>
            <p>Üyeliğinle açılan tüm özellikler, tek pakette.</p>
        </header>
        <div class="ogp-izgara">
            @foreach ($features as [$icon, $title, $desc])
                <article @class(['ogp-ozellik', 'genis' => in_array($icon, ['eye-off', 'file-text', 'unlimited-messages', 'custom-theme'], true)])>
                    <div class="ogpro-art ogpro-art-{{ $loop->index }} ogpro-art-kind-{{ $icon }}" aria-hidden="true">
                        @switch($icon)
                            @case('eye-off')
                                <div class="ogpro-mini-feed"><i></i><i></i><i></i><div class="ogpro-mini-ad"><x-redesign.icon name="eye-off" /></div></div>
                                @break
                            @case('badge-check')
                                <div class="ogpro-mini-profile"><span class="ogpro-mini-avatar"><x-redesign.icon name="user-round" /></span><div><strong>Senin profilin</strong><span class="ogpro-mini-pro">PRO</span><i></i></div></div>
                                @break
                            @case('palette')
                                <div class="ogpro-swatches"><i style="--sw:#0062F5"></i><i style="--sw:#8759dc"></i><i style="--sw:#ec668b"></i><i style="--sw:#36a990"></i><i style="--sw:#e8a345"></i></div>
                                @break
                            @case('smile')
                                <div class="ogpro-mini-reactions"><span>😍</span><span>🔥</span><span>🥳<small>PRO</small></span><span>💎<small>PRO</small></span></div>
                                @break
                            @case('at-sign')
                                <div class="ogpro-mini-name"><b>@</b><span>seninadin</span><x-redesign.icon name="check" /></div>
                                @break
                            @case('sparkles')
                                <div class="ogpro-mini-support"><x-redesign.icon name="heart" /><x-redesign.icon name="sparkles" /></div>
                                @break
                            @case('users')
                                <div class="ogpro-mini-accounts"><span><x-redesign.icon name="user-round" /></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h15l-4-4M20 16H5l4 4"/></svg><span><x-redesign.icon name="user-round" /></span></div>
                                @break
                            @case('pin')
                                <div class="ogpro-pin-preview">
                                    @for ($i = 0; $i < 3; $i++)
                                        <span><x-redesign.icon name="pin" /><i></i><i></i></span>
                                    @endfor
                                </div>
                                @break
                            @case('coauthors')
                                <div class="ogpro-coauthors-preview">
                                    @for ($i = 0; $i < 5; $i++)
                                        <span><x-redesign.icon name="user-round" /></span>
                                    @endfor
                                    <small class="ogpro-mini-pro">PRO</small>
                                </div>
                                @break
                            @case('volume-2')
                                <div class="ogpro-mini-audio"><span><svg viewBox="0 0 24 24" fill="currentColor"><path d="M9 5v14l11-7z"/></svg></span><div class="ogpro-wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><small class="ogpro-mini-pro">PRO</small></div>
                                @break
                            @case('file-text')
                                <div class="ogpro-mini-summary"><i></i><i></i><i></i><span><x-redesign.icon name="sparkles" /> Özet</span></div>
                                @break
                            @case('unlimited-messages')
                                <div class="ogpro-message-preview">
                                    <span class="ogpro-message-bubble ogpro-message-in"><i></i><i></i></span>
                                    <span class="ogpro-message-bubble ogpro-message-out"><i></i><i></i></span>
                                    <span class="ogpro-message-infinity"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12c-2-3-3.5-5-6-5a5 5 0 0 0 0 10c2.5 0 4-2 6-5s3.5-5 6-5a5 5 0 0 1 0 10c-2.5 0-4-2-6-5Z"/></svg></span>
                                    <small class="ogpro-mini-pro">PRO</small>
                                </div>
                                @break
                            @case('app-icon')
                                <div class="ogpro-icon-preview"><span style="--app:#0866ef"><b>O</b></span><span style="--app:#8759dc"><b>O</b><small>✓</small></span><span style="--app:#36a990"><b>O</b></span></div>
                                @break
                            @case('custom-theme')
                                <div class="ogpro-theme-preview"><div class="ogpro-theme-window"><i></i><i></i><i></i><span></span></div><div class="ogpro-theme-wheel"><b></b></div></div>
                                @break
                            @case('video-avatar')
                                <div class="ogpro-video-preview"><div class="ogpro-video-avatar"><x-redesign.icon name="user-round" /></div><span class="ogpro-video-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M9 5v14l11-7z"/></svg></span><small class="ogpro-mini-pro">PRO</small></div>
                                @break
                        @endswitch
                    </div>
                    <div class="ogp-ozellik-metin"><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- 4. Planlar (aynı form ve alanlar: plan=monthly|yearly) --}}
    <section class="ogp-bolum ogp-planlar" id="pro-planlar" aria-labelledby="ogp-plan-baslik">
        <header class="ogp-bolum-bas orta">
            <span class="ogp-ust-baslik">PLANLAR</span>
            <h2 id="ogp-plan-baslik">Sana uyanı seç.</h2>
            <p>İki seçenek, aynı ayrıcalıklar. Fark yalnızca ödeme dönemi.</p>
        </header>
        <form action="{{ route('settings.section', 'pro') }}" method="GET" class="ogp-plan-form">
            <fieldset class="ogp-plan-secim">
                <legend class="ogpro-sr">Abonelik dönemi</legend>
                <label class="ogp-plan">
                    <input type="radio" name="plan" value="monthly" checked>
                    <span class="ogp-plan-ic">
                        <span class="ogp-plan-ad">Aylık <span class="ogp-plan-radyo" aria-hidden="true"></span></span>
                        <span class="ogp-plan-fiyat"><b>{{ $money($monthly) }}</b><small>/ ay</small></span>
                        <span class="ogp-plan-alt">Her ay yenilenen 1 aylık üyelik</span>
                    </span>
                </label>
                <label class="ogp-plan onerilen">
                    <input type="radio" name="plan" value="yearly">
                    <span class="ogp-plan-ic">
                        <span class="ogp-plan-rozet">@if ($saving > 0)%{{ $saving }} avantaj @else En avantajlı @endif</span>
                        <span class="ogp-plan-ad">Yıllık <span class="ogp-plan-radyo" aria-hidden="true"></span></span>
                        <span class="ogp-plan-fiyat"><b>{{ $money($yearly / 12) }}</b><small>/ ay</small></span>
                        <span class="ogp-plan-alt">Yılda bir kez {{ $money($yearly) }}</span>
                    </span>
                </label>
            </fieldset>
            <ul class="ogp-plan-liste" aria-label="Her iki planda">
                <li><x-redesign.icon name="check" />Tüm {{ count($features) }} PRO ayrıcalığı</li>
                <li><x-redesign.icon name="check" />Profilinde ve gönderilerinde PRO rozeti</li>
                <li><x-redesign.icon name="check" />Aboneliğini ayarlardan yönetme</li>
            </ul>
            <div class="ogp-plan-eylem">
                <button class="ogp-dugme birincil genis" type="submit">{{ $r6ProAktif ? 'Üyeliğini uzat' : 'PRO ile devam et' }}<x-redesign.icon name="arrow-right" /></button>
                <button class="ogp-dugme koyu genis" type="submit" formaction="{{ route('pro.checkout.test') }}">Google Pay ile dene (Test)</button>
            </div>
            <div class="ogp-odeme"><x-redesign.icon name="shield" /><span>Havale / EFT ile ödeme. Üyeliğin ödeme onayından sonra başlar.</span></div>
            <div class="ogp-baglanti"><a href="{{ route('settings.section', 'pro') }}">Aboneliğini yönet</a><span aria-hidden="true">·</span><a href="{{ route('contacts') }}">Yardım al</a></div>
        </form>
    </section>

    {{-- 5. Karşılaştırma ve sık sorulanlar --}}
    <section class="ogp-ikili">
        <div class="ogp-kutu">
            <h2>Farkı keşfet.</h2>
            <div class="ogp-tablo-k">
                <table class="ogp-tablo">
                    <thead><tr><th scope="col">Özellik</th><th scope="col">Ücretsiz</th><th scope="col"><span class="ogp-mini-pro">PRO</span></th></tr></thead>
                    <tbody>
                        <tr><td>İçerik okuma ve paylaşma</td><td><x-redesign.icon name="check" /></td><td><x-redesign.icon name="check" /></td></tr>
                        @foreach ($features as [$icon, $title, $desc])
                            @if ($icon === 'unlimited-messages')
                                <tr><td>Günlük mesaj hakkı</td><td>50</td><td>Sınırsız</td></tr>
                            @elseif ($icon === 'pin')
                                <tr><td>Profilde sabitlenen gönderi</td><td>1</td><td>3</td></tr>
                            @elseif ($icon === 'users')
                                <tr><td>Çoklu hesap kullanımı</td><td>2 hesap</td><td>2 hesap</td></tr>
                            @elseif ($icon === 'coauthors')
                                <tr><td>Gönderi başına ortak yazar</td><td>1</td><td>4</td></tr>
                            @else
                                <tr><td>{{ $title }}</td><td><span class="ogp-yok" aria-label="Yok">—</span></td><td><x-redesign.icon name="check" /></td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="ogp-kutu ogp-sss">
            <h2>Merak edilenler</h2>
            <details><summary><span>PRO üyeliğim ne zaman başlar?</span><i aria-hidden="true"></i></summary><p>Ödemen yönetici tarafından onaylandığında üyelik süren başlar.</p></details>
            <details><summary><span>Üyeliğimi nereden yönetebilirim?</span><i aria-hidden="true"></i></summary><p><a href="{{ route('settings.section', 'pro') }}">Abonelik ayarlarından</a> ödeme taleplerini ve üyelik süreni takip edebilirsin.</p></details>
            <details><summary><span>PRO ile mesaj sınırı kalkıyor mu?</span><i aria-hidden="true"></i></summary><p>Evet. Normal üyelerin günlük 50 mesaj hakkı Türkiye saatiyle gece 00.00'da yenilenir. Aktif PRO üyelerinde günlük kota yoktur. Topluluğu koruyan spam önlemleri tüm üyeler için geçerlidir.</p></details>
            <details><summary><span>Hesap açmam gerekiyor mu?</span><i aria-hidden="true"></i></summary><p>Planları herkes görebilir. PRO üyeliği başlatmak için hesabına giriş yapman gerekir.</p></details>
        </div>
    </section>

    {{-- 6. Kapanış --}}
    <section class="ogp-kapanis">
        <img src="{{ asset('assets/pro/ografi-pro-mark.svg') }}" alt="" width="56" height="56" decoding="async" aria-hidden="true">
        <h2>Hazırsan, biz de hazırız.</h2>
        <p>PRO, Ografi'yi daha güzel bir yer yapmamıza destek olur. Ama hiç mecbur değilsin; burada olman bile bizi mutlu ediyor.</p>
        <div class="ogp-hero-eylem orta">
            <a href="#pro-planlar" class="ogp-dugme birincil">{{ $r6ProAktif ? 'Üyeliğini uzat' : "PRO'ya geç" }}<x-redesign.icon name="arrow-right" /></a>
            <a href="{{ route('posts.index') }}" class="ogp-dugme hafif">Ücretsiz devam et</a>
        </div>
    </section>
</div>
@endsection
