@extends('layouts.app')

{{--
    OgraFi Santral (yeni tasarım, tasarım 6'nın santral.html'i). Bütün metinler, paketler, özellikler, adımlar ve slaytlar
    eskisi gibi yönetim panelinin santral ayarlarından gelir ($santralSettings; yoksa eski görünümdeki varsayılanlar), SEO
    etiketleri ve yapılandırılmış veri aynen. "Entegrasyona başla" eski sayfadaki aktivasyon penceresinin yerine sayfanın
    üstündeki aktivasyon kutusunu açar (tasarımdaki kutu); oturumu olmayan için giriş sayfasına gider.
--}}

@php
    $santralSeoTags = $santralSettings?->seo_tags;
    if (is_string($santralSeoTags)) {
        $decodedSeoTags = json_decode($santralSeoTags, true);
        $santralSeoTags = is_array($decodedSeoTags) ? $decodedSeoTags : preg_split('/[,،]+/u', $santralSeoTags);
    }
    $santralSeoTags = collect(is_array($santralSeoTags) ? $santralSeoTags : [])
        ->map(fn ($tag) => trim((string) $tag))
        ->filter()
        ->values()
        ->all();

    if ($santralSeoTags === []) {
        $santralSeoTags = ['bulut santral', 'bulut telefon santrali', 'santral hizmeti', 'Asterisk 22', 'IVR', '0850 numara', 'Netgsm SIP', 'kurumsal telefon'];
    }

    $santralOgImage = $santralSettings?->featured_image
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($santralSettings->featured_image)
        : asset('assets/img/meta/logo.svg');

    if (! \Illuminate\Support\Str::startsWith($santralOgImage, ['https://', 'http://'])) {
        $santralOgImage = url($santralOgImage);
    }

    $santralOgImageInfo = null;
    if ($santralSettings?->featured_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($santralSettings->featured_image)) {
        try {
            $santralOgImageInfo = @getimagesize(\Illuminate\Support\Facades\Storage::disk('public')->path($santralSettings->featured_image)) ?: null;
        } catch (\Throwable $exception) {
            $santralOgImageInfo = null;
        }
    }
@endphp

@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', $santralSettings?->seo_title ?: 'Bulut Santral Hizmeti ve Kurumsal Telefon Santrali | OgraFi')
@section('description', $santralSettings?->seo_description ?: 'OgraFi ile işletmenize uygun fiyatlı bulut santral hizmeti alın. Asterisk 22, IVR, 0850 numara, Netgsm SIP ve profesyonel kurulum desteği.')
@section('canonical', route('santral'))
@section('og_type', 'website')
@section('seo_keywords', implode(', ', $santralSeoTags))
@section('seo_image', $santralOgImage)

@php
    $santralSlides = collect($santralSettings?->slides ?? [])->filter(fn ($slide) => filled($slide['image'] ?? null))->values();
    $santralFeatures = $santralSettings?->features ?: [
        ['icon' => 'channels', 'title' => 'Bulut santral hizmeti', 'description' => 'Bulut santral altyapısını biz sağlıyor, işletmenizin hatlarını, dahili kullanıcılarını ve çağrı yönlendirmelerini sizin adınıza kurup yönetiyoruz.'],
        ['icon' => 'list', 'title' => 'IVR ve profesyonel karşılama', 'description' => 'İşletmenize özel sesli karşılama ve tuşlama menülerini hazırlıyor, aramaları doğru departman ve kişilere yönlendiriyoruz.'],
        ['icon' => 'megaphone', 'title' => '0850 ve şehir numaraları', 'description' => '0850, 0312, 0212, 0216 ve 0232 numara talepleriniz için başvuru, operatör bağlantısı ve santral tanımlamasını sağlıyoruz.'],
        ['icon' => 'message', 'title' => 'WhatsApp Business entegrasyonu', 'description' => 'WhatsApp Business bağlantısını ve müşteri iletişim akışlarını işletmenizin kullandığı süreçlere göre yapılandırıyoruz.'],
        ['icon' => 'security', 'title' => 'SMS ve OTP entegrasyonu', 'description' => 'Doğrulama kodu ve bilgilendirme mesajları için SMS/OTP bağlantılarını kuruyor, test ediyor ve devreye alıyoruz.'],
        ['icon' => 'bolt', 'title' => 'CRM, API ve Webhook bağlantıları', 'description' => 'Santral çağrı olaylarını CRM ve özel yazılımlarınıza bağlıyor; ihtiyaç duyulan API ve Webhook akışlarını yapılandırıyoruz.'],
    ];
    $santralPackages = $santralSettings?->packages ?: [
        ['name' => 'Başlangıç', 'price' => 0, 'period' => 'aylık', 'description' => 'Temel telefon trafiği ve çağrı yönlendirme ihtiyaçları için.', 'features' => "Bulut santral\nTemel karşılama\nÇağrı yönlendirme\nTeknik destek", 'featured' => false],
        ['name' => 'İşletme', 'price' => 0, 'period' => 'aylık', 'description' => 'Günlük çağrı trafiği olan işletmeler için kapsamlı paket.', 'features' => "Tüm Başlangıç özellikleri\nIVR sesli yanıt menüsü\nBirden fazla dahili\nÇağrı raporları\nEntegrasyon desteği", 'featured' => true],
        ['name' => 'Profesyonel', 'price' => 0, 'period' => 'aylık', 'description' => 'Yoğun çağrı ve özel entegrasyon ihtiyacı olan ekipler için.', 'features' => "Tüm İşletme özellikleri\nGelişmiş çağrı akışları\nCRM / API entegrasyonu\nÖzel yapılandırma\nÖncelikli destek", 'featured' => false],
    ];
    $santralSteps = $santralSettings?->steps ?: [
        ['title' => 'İhtiyacınızı belirleyelim', 'description' => 'Hat, kullanıcı, dahili, çağrı akışı ve entegrasyon ihtiyaçlarınızı birlikte netleştirelim.'],
        ['title' => 'Sisteminizi hazırlayalım', 'description' => 'Hazır santral altyapısını hesabınıza tanımlayıp numara ve kullanıcı ayarlarınızı yapalım.'],
        ['title' => 'Devreye alıp destek verelim', 'description' => 'Kontrollerin ardından, başvurunuz onaylandığında hizmetinizi kullanıma açalım.'],
    ];
    // Eski sayfanın simge adları (x-repost-icon) yeni tasarımın Lucide simgelerine.
    $r6OzellikIkon = ['channels' => 'network', 'list' => 'list', 'megaphone' => 'megaphone', 'message' => 'message-circle', 'security' => 'shield-check', 'bolt' => 'zap'];
    $r6OzellikSira = array_keys($r6OzellikIkon);
    $r6AdimIkon = ['list-checks', 'settings', 'circle-check'];
    $r6Iletisim = route('contacts', ['subject' => 'Santral satış', 'recipient' => 'marketing']);
    $r6AktivasyonMetni = $santralSettings?->activation_button_text ?: 'Entegrasyona başla';
@endphp

@push('head')
    <meta property="og:image:secure_url" content="{{ $santralOgImage }}">
    <meta property="og:image:alt" content="{{ $santralSettings?->seo_title ?: 'OgraFi Santral' }}">
    @if ($santralOgImageInfo)
        <meta property="og:image:width" content="{{ $santralOgImageInfo[0] }}">
        <meta property="og:image:height" content="{{ $santralOgImageInfo[1] }}">
        <meta property="og:image:type" content="{{ $santralOgImageInfo['mime'] ?? 'image/jpeg' }}">
    @endif
    <meta name="twitter:image:alt" content="{{ $santralSettings?->seo_title ?: 'OgraFi Santral' }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => 'OgraFi Santral',
            'serviceType' => 'Bulut santral ve kurumsal iletişim çözümleri',
            'provider' => ['@type' => 'Organization', 'name' => 'OgraFi', 'url' => route('posts.index')],
            'areaServed' => ['@type' => 'Country', 'name' => 'Türkiye'],
            'url' => route('santral'),
            'description' => $santralSettings?->seo_description ?: ($santralSettings?->hero_description ?: 'İşletmelere özel bulut santral, IVR, telefon numarası ve entegrasyon hizmetleri.'),
            'image' => $santralOgImage,
            'keywords' => $santralSeoTags,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    <div class="santral-s">
        @auth
            <section class="kart aktiv-b" id="santral-aktivasyon" data-santral-activation-modal role="region" aria-labelledby="santral-activation-title" tabindex="-1" hidden>
                <x-redesign.icon name="info" />
                <div class="g"><b id="santral-activation-title">Hesabınızın santral hizmeti aktivasyonu yapılmamış.</b> Entegrasyonu kullanmaya başlamadan önce santral hizmetinizin hesabınız için etkinleştirilmesi gerekiyor. Aktivasyon ve kurulum için bizimle iletişime geçebilirsiniz.</div>
                <div class="dug-sira"><button type="button" class="gri" data-santral-activation-close>Şimdi değil</button><a class="mavi" href="{{ $r6Iletisim }}">Başvur</a></div>
            </section>
        @endauth

        <section class="kart s-hero">
            <div class="g">
                <div class="ust-e">OgraFi Santral</div>
                <h1>{{ $santralSettings?->hero_title ?: 'İşletmenizin iletişimi, tek merkezden.' }}</h1>
                <p>{{ $santralSettings?->hero_description ?: 'Telefon trafiğinizi profesyonel bir bulut santralle yönetin. Numara, karşılama menüsü, ekip yönlendirmesi ve entegrasyonları sizin için kurup yapılandıralım.' }}</p>
                <div class="dug-sira">
                    <a class="mavi b" href="#santral-paketleri">Paketi seç</a>
                    @auth
                        <button type="button" class="gri b" data-santral-activation-open aria-controls="santral-aktivasyon" aria-expanded="false">{{ $r6AktivasyonMetni }}</button>
                    @else
                        <a class="gri b" href="{{ route('login') }}">{{ $r6AktivasyonMetni }}</a>
                    @endauth
                </div>
                <p class="s-not">{{ $santralSettings?->hero_note ?: 'Hazır bir script satmıyoruz; kurulumdan yapılandırmaya ve teknik desteğe kadar hizmet sunuyoruz.' }}</p>
            </div>
            <div class="cagri">
                <div class="cg-ust"><span>{{ $santralSettings?->steps_title ?: 'Uygun fiyatlı, hazır bulut santral' }}</span><span class="cip-d yesil"><x-redesign.icon name="activity" />Entegrasyona hazır</span></div>
                <ol class="s-adim">
                    @foreach ($santralSteps as $step)
                        <li class="hat">
                            <span @class(['ikon-k', 'yesil-i' => $loop->first])><x-redesign.icon :name="$r6AdimIkon[$loop->index % 3]" /></span>
                            <div class="g"><b>{{ $step['title'] ?? '' }}</b><span>{{ $step['description'] ?? '' }}</span></div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        @if ($santralSlides->isNotEmpty())
            <section class="kart s-slayt" aria-label="Santral çözümleri slaytları" data-santral-slider>
                <div class="s-slayt-iz">
                    @foreach ($santralSlides as $index => $slide)
                        @php
                            $slideImage = \Illuminate\Support\Facades\Storage::disk('public')->url($slide['image']);
                        @endphp
                        <article @class(['s-slayt-o', 'is-active' => $index === 0]) data-santral-slide>
                            <img src="{{ $slideImage }}" alt="{{ $slide['title'] ?? 'OgraFi Santral' }}" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                            @if (filled($slide['title'] ?? null) || filled($slide['description'] ?? null) || filled($slide['link'] ?? null))
                                <div class="s-slayt-y">
                                    @if (filled($slide['title'] ?? null))<h2>{{ $slide['title'] }}</h2>@endif
                                    @if (filled($slide['description'] ?? null))<p>{{ $slide['description'] }}</p>@endif
                                    @if (filled($slide['link'] ?? null))<a href="{{ $slide['link'] }}" target="_blank" rel="noopener noreferrer">Detayları incele<x-redesign.icon name="arrow-up-right" /></a>@endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
                @if ($santralSlides->count() > 1)
                    <div class="s-slayt-d">
                        <button type="button" class="idug" data-santral-prev aria-label="Önceki slayt"><x-redesign.icon name="chevron-left" /></button>
                        <div class="s-slayt-n">
                            @foreach ($santralSlides as $index => $slide)
                                <button type="button" data-santral-dot="{{ $index }}" @class(['is-active' => $index === 0]) aria-label="{{ $index + 1 }}. slayt"></button>
                            @endforeach
                        </div>
                        <button type="button" class="idug" data-santral-next aria-label="Sonraki slayt"><x-redesign.icon name="chevron-right" /></button>
                    </div>
                @endif
            </section>
        @endif

        <h2 class="bolum-bas">{{ $santralSettings?->features_title ?: 'İşletmenize uygun santral çözümleri' }}</h2>
        <div class="ozellik-s">
            @foreach ($santralFeatures as $feature)
                <section class="kart ozellik">
                    <span class="ikon-k"><x-redesign.icon :name="$r6OzellikIkon[in_array($feature['icon'] ?? '', $r6OzellikSira, true) ? $feature['icon'] : $r6OzellikSira[$loop->index % 6]]" /></span>
                    <h3>{{ $feature['title'] ?? '' }}</h3>
                    <p>{{ $feature['description'] ?? '' }}</p>
                </section>
            @endforeach
        </div>

        <section class="kart s-paket" id="santral-paketleri">
            <div class="paket-bas">
                <div class="ust-e">Şeffaf fiyatlandırma</div>
                <h2>{{ $santralSettings?->packages_title ?: 'İşletmeniz için uygun fiyatlı hazır santral paketleri' }}</h2>
                <p>{{ $santralSettings?->packages_description ?: 'İhtiyacınıza uygun paketi seçin. Başvurunuz incelenip onaylandıktan ve aktivasyon tamamlandıktan sonra santral hizmetiniz kullanıma açılır.' }}</p>
            </div>
            <div class="paket-s" data-santral-package-track tabindex="0" aria-label="Santral paketleri">
                @foreach ($santralPackages as $package)
                    @php
                        $r6Ozellikler = $package['features'] ?? '';
                        $packageFeatures = collect(is_array($r6Ozellikler) ? $r6Ozellikler : preg_split('/\r?\n/', (string) $r6Ozellikler))
                            ->map(fn ($satir) => trim((string) $satir))
                            ->filter();
                        $r6One = ! empty($package['featured']);
                    @endphp
                    <article @class(['paket', 'one' => $r6One])>
                        @if ($r6One)<span class="cip-d">En çok tercih edilen</span>@endif
                        <h3>{{ $package['name'] ?? 'Santral paketi' }}</h3>
                        @if (filled($package['description'] ?? null))<span class="aciklama-p">{{ $package['description'] }}</span>@endif
                        <div class="fiyat">
                            @if ((float) ($package['price'] ?? 0) > 0)
                                {{ number_format((float) $package['price'], 0, ',', '.') }} TL<small> / {{ $package['period'] ?? 'aylık' }}</small>
                            @else
                                Teklif alın<small> · ihtiyacınıza göre</small>
                            @endif
                        </div>
                        <ul>
                            @foreach ($packageFeatures as $feature)
                                <li><x-redesign.icon name="check" /><span>{{ $feature }}</span></li>
                            @endforeach
                        </ul>
                        <a @class(['b', 'tam', 'mavi' => $r6One, 'gri' => ! $r6One]) href="{{ $r6Iletisim }}">Paketi seç</a>
                    </article>
                @endforeach
            </div>
            <p class="paket-not">Hizmet, başvuru ve aktivasyon onayından sonra açılır.</p>
            <p class="paket-kaydir">Paketleri görmek için sağa veya sola kaydırın</p>
        </section>

        <section class="kart altyapi">
            <span class="ikon-k"><x-redesign.icon name="server" /></span>
            <div class="g">
                <div class="ust-e">Kullandığımız altyapı</div>
                <h2>Güvenilir telefon altyapısı, açık standartlar</h2>
                <p>OgraFi Santral, doğrudan kurulu Asterisk 22 PBX ve PJSIP teknolojileri üzerinde çalışır. Operatör bağlantısı Netgsm SIP trunk üzerinden sağlanır.</p>
            </div>
            <ul class="cipler" aria-label="Altyapı">
                <li title="IP PBX santral motoru">Asterisk 22</li>
                <li title="SIP uçları ve trunk bağlantıları">PJSIP</li>
                <li title="Operatör ve telefon hattı bağlantısı">Netgsm SIP</li>
                <li title="Uyumlu IP telefon ve softphone desteği">SIP standardı</li>
            </ul>
        </section>

        <section class="kart son-k">
            <span class="ikon-k"><x-redesign.icon name="headset" /></span>
            <h2>{{ $santralSettings?->bottom_title ?: 'İşletmeniz için doğru santral çözümünü birlikte kuralım.' }}</h2>
            <p>{{ $santralSettings?->bottom_description ?: 'Size uygun paketi seçin. Başvurunuz incelenip onaylandıktan ve gerekli aktivasyon tamamlandıktan sonra santral hizmetinizi kullanmaya başlayın.' }}</p>
            <a class="mavi b" href="{{ $r6Iletisim }}"><x-redesign.icon name="message-circle" />Teklif ve bilgi alın</a>
        </section>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    // Aktivasyon kutusu: "Entegrasyona başla" açar, "Şimdi değil" kapatır (eski sayfadaki pencerenin yerine).
    const box = document.querySelector('[data-santral-activation-modal]');
    const openers = Array.from(document.querySelectorAll('[data-santral-activation-open]'));
    if (box) {
        const setOpen = (open, focusTarget) => {
            box.hidden = !open;
            openers.forEach(button => button.setAttribute('aria-expanded', String(open)));
            if (open) {
                box.scrollIntoView({ block: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                box.focus({ preventScroll: true });
            } else {
                focusTarget?.focus({ preventScroll: true });
            }
        };
        openers.forEach(button => button.addEventListener('click', () => setOpen(true)));
        box.querySelectorAll('[data-santral-activation-close]').forEach(button => button.addEventListener('click', () => setOpen(false, openers[0])));
        box.addEventListener('keydown', event => {
            if (event.key === 'Escape') { event.preventDefault(); setOpen(false, openers[0]); }
        });
    }

    // Slaytlar (yönetim panelinde slayt varsa): 5 saniyede bir ilerler, fare üstündeyken durur.
    const slider = document.querySelector('[data-santral-slider]');
    if (!slider) return;
    const slides = [...slider.querySelectorAll('[data-santral-slide]')];
    const dots = [...slider.querySelectorAll('[data-santral-dot]')];
    if (slides.length < 2) return;
    let active = 0;
    let timer;
    const show = (index) => {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => slide.classList.toggle('is-active', i === active));
        dots.forEach((dot, i) => {
            dot.classList.toggle('is-active', i === active);
            dot.setAttribute('aria-current', i === active ? 'true' : 'false');
        });
    };
    const restart = () => {
        window.clearInterval(timer);
        timer = window.setInterval(() => show(active + 1), 5000);
    };
    slider.querySelector('[data-santral-prev]')?.addEventListener('click', () => { show(active - 1); restart(); });
    slider.querySelector('[data-santral-next]')?.addEventListener('click', () => { show(active + 1); restart(); });
    dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); restart(); }));
    slider.addEventListener('mouseenter', () => window.clearInterval(timer));
    slider.addEventListener('mouseleave', restart);
    show(0);
    restart();
})();
</script>
@endpush
