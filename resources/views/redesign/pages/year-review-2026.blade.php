@extends('layouts.app')

{{--
    2026 yıl özeti (yeni tasarım; 2026-12-14 hareketli sürüm). Metinler yönetim panelinin yeni yıl ayarlarından gelir
    ($review: review_title, review_intro, review_stats, review_milestones, review_closing). Topluluk ve kişisel rakamlar
    veritabanındaki gerçek sayılardır (App\Support\YearReviewStats). Hareketler, sesler (Web Audio ile üretilir, dosya yok)
    ve gizli sürprizler yil.js/yil.css'te; hareket azaltma tercihinde her şey sabit görünür, ses düğmesiyle kapatılır.
--}}

@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', $review['review_title'])
@section('description', \Illuminate\Support\Str::limit($review['review_intro'], 155))

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/redesign/yil.css') }}?v={{ @filemtime(public_path('assets/redesign/yil.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('assets/redesign/yil.js') }}?v={{ @filemtime(public_path('assets/redesign/yil.js')) }}" defer></script>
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
        $r6SiteKart = array_filter([
            ['yazı yayımlandı', $r6Site['posts'] ?? 0, 'file-text'],
            ['kez okundu', $r6Site['views'] ?? 0, 'eye'],
            ['yorum yazıldı', $r6Site['comments'] ?? 0, 'message-circle'],
            ['tepki bırakıldı', $r6Site['reactions'] ?? 0, 'heart'],
            ['yeni üye katıldı', $r6Site['members'] ?? 0, 'users'],
        ], fn ($row) => (int) $row[1] > 0);
        $r6Paylas = $r6Ben && $r6Benim
            ? 'Ografi’de 2026: '.$r6Sayi($r6Benim['posts'] ?? 0).' yazı, '.$r6Sayi($r6Benim['views'] ?? 0).' okunma, '.$r6Sayi($r6Benim['reactions_received'] ?? 0).' tepki. Unvanım: '.$r6Unvan.'.'
            : ($review['review_title'] ?? 'Ografi 2026');
        $r6AyMax = max(1, max($r6Benim['months'] ?? [0]));
        $r6Aylar = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
        $r6Gun = max(1, (int) now('Europe/Istanbul')->startOfDay()->diffInDays(\Carbon\Carbon::create(2026, 1, 1, 0, 0, 0, 'Europe/Istanbul')->startOfDay(), true) + 1);
        $r6Gun = min(365, $r6Gun);
        // Kartın arkası: gerçek sayıdan hesaplanan ortalamalar
        $r6Ortalama = function (int $n, string $birim) use ($r6Gun): string {
            if ($n <= 0) return '2027 bu kartı doldurmak için seni bekliyor.';
            $gunde = $n / $r6Gun;
            if ($gunde >= 1) return 'Günde ortalama '.number_format($gunde, 1, ',', '.').' '.$birim;
            $hafta = $n / max(1, $r6Gun / 7);
            if ($hafta >= 1) return 'Haftada ortalama '.number_format($hafta, 1, ',', '.').' '.$birim;
            return 'Yaklaşık her '.max(1, (int) round($r6Gun / $n)).' günde bir '.$birim;
        };
        $r6Hedef = \Carbon\Carbon::create(2027, 1, 1, 0, 0, 0, 'Europe/Istanbul');
    @endphp

    <div class="yil-s yil-v2" data-yil>
        <div class="yil2-ilerleme" aria-hidden="true"><i data-yil-ilerleme></i></div>
        {{-- 1. Giriş --}}
        <section class="yil2-hero" aria-labelledby="yil2-baslik">
            <div class="yil2-isik" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="yil2-tozlar" aria-hidden="true">
                @for ($i = 0; $i < 18; $i++)
                    <i style="--x:{{ ($i * 37) % 100 }}%;--d:{{ 6 + ($i * 7) % 9 }}s;--g:{{ -($i * 1.3) }}s;--s:{{ 3 + ($i % 4) * 2 }}px"></i>
                @endfor
            </div>
            <canvas class="yil2-havai" data-yil-havai aria-hidden="true"></canvas>
            <div class="yil2-kar" aria-hidden="true">
                @for ($i = 0; $i < 26; $i++)
                    <i style="--x:{{ ($i * 53) % 100 }}%;--d:{{ 9 + ($i * 5) % 11 }}s;--g:{{ -($i * 0.9) }}s;--s:{{ 6 + ($i % 5) * 3 }}px;--k:{{ ($i % 7) * 6 - 18 }}px">❄</i>
                @endfor
            </div>
            <a class="yil2-geri" href="{{ route('posts.index') }}"><x-redesign.icon name="arrow-left" />Ana sayfa</a>
            <button type="button" class="yil2-ses" data-yil-ses aria-pressed="true" aria-label="Sesleri kapat" title="Ses">
                <svg class="acik" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/></svg>
                <svg class="kapali" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4z"/><path d="m22 9-6 6M16 9l6 6"/></svg>
            </button>
            <p class="yil2-ipucu" aria-hidden="true">Gökyüzüne dokun ✦</p>
            <div class="yil2-hero-ic">
                <span class="yil2-ust yil2-gir" style="--sira:0">Ografi · Bir yılın hikâyesi</span>
                <div class="yil2-buyuk yil2-gir" style="--sira:1" aria-hidden="true" data-yil-rakam>
                    @foreach (str_split('2026') as $r6Hane)<span style="--h:{{ $loop->index }}">{{ $r6Hane }}</span>@endforeach
                </div>
                <h1 id="yil2-baslik" class="yil2-gir" style="--sira:2">{{ $review['review_title'] }}</h1>
                <p class="yil2-gir" style="--sira:3">{{ $review['review_intro'] }}</p>
                <div class="yil2-sayac yil2-gir" style="--sira:4" data-yil-sayac data-hedef="{{ $r6Hedef->toIso8601String() }}" role="timer" aria-label="2027'ye kalan süre">
                    <small>2027’ye kalan</small>
                    <div class="yil2-sayac-k">
                        @foreach (['gun' => 'gün', 'saat' => 'saat', 'dk' => 'dakika', 'sn' => 'saniye'] as $r6Bir => $r6BirAd)
                            <span><b data-yil-{{ $r6Bir }}>--</b><em>{{ $r6BirAd }}</em></span>
                        @endforeach
                    </div>
                </div>
                <a class="yil2-asagi yil2-gir" style="--sira:5" href="{{ $r6Ben ? '#yil2-sen' : '#yil2-topluluk' }}" data-yil-baslat>Hikâyeyi başlat<x-redesign.icon name="chevron-down" /></a>
            </div>
        </section>

        {{-- 2. Senin yılın --}}
        @if ($r6Ben)
            <section class="yil2-bolum" id="yil2-sen" aria-labelledby="yil2-sen-baslik">
                <div class="yil2-bolum-bas yil2-gor">
                    <span class="yil2-etiket">Senin 2026’n</span>
                    <h2 id="yil2-sen-baslik">{{ $r6Ben->displayName() }}, işte senin yılın</h2>
                </div>
                <div class="yil2-unvan kart yil2-gor" data-yil-unvan>
                    <div class="yil2-unvan-av"><x-redesign.avatar :user="$r6Ben" :size="72" /></div>
                    <div>
                        <small>Bu yılın unvanı</small>
                        <b>{{ $r6Unvan }}</b>
                        <p>{{ $r6UnvanAciklama }}</p>
                    </div>
                    <canvas class="yil2-kazi" data-yil-kazi aria-hidden="true"></canvas>
                    <span class="yil2-kazi-yazi" data-yil-kazi-yazi aria-hidden="true">✦ Kazı, unvanını gör ✦</span>
                </div>
                <div class="yil2-hikaye">
                    @foreach ([
                        ['posts', 'yazı yayımladın', 'pencil', 'yazı'],
                        ['views', 'kez okundun', 'eye', 'okunma'],
                        ['reactions_received', 'tepki aldın', 'heart', 'tepki'],
                        ['comments', 'yorum yazdın', 'message-circle', 'yorum'],
                        ['followers', 'yeni takipçi kazandın', 'user-plus', 'yeni takipçi'],
                        ['reactions_given', 'yazıya tepki bıraktın', 'sparkles', 'tepki'],
                    ] as [$r6Anahtar, $r6Yazi, $r6Ikon, $r6Birim])
                        <button type="button" class="yil2-sayi-k yil2-gor yil2-cevir" style="--sira:{{ $loop->index }}" data-yil-cevir aria-label="{{ $r6Sayi($r6Benim[$r6Anahtar] ?? 0) }} {{ $r6Yazi }}. Çevir: {{ $r6Ortalama((int) ($r6Benim[$r6Anahtar] ?? 0), $r6Birim) }}">
                            <span class="yil2-yuz kart">
                                <span class="yil2-sayi-ikon"><x-redesign.icon name="{{ $r6Ikon }}" /></span>
                                <b data-yil-say="{{ (int) ($r6Benim[$r6Anahtar] ?? 0) }}">{{ $r6Sayi($r6Benim[$r6Anahtar] ?? 0) }}</b>
                                <span>{{ $r6Yazi }}</span>
                                <i class="yil2-cevir-ipucu" aria-hidden="true">↻</i>
                            </span>
                            <span class="yil2-arka kart" aria-hidden="true">
                                <x-redesign.icon name="{{ $r6Ikon }}" />
                                <span>{{ $r6Ortalama((int) ($r6Benim[$r6Anahtar] ?? 0), $r6Birim) }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
                @if (array_sum($r6Benim['months'] ?? []) > 0)
                    <div class="kart yil2-aylar yil2-gor">
                        <div class="yil2-aylar-bas">
                            <b>Yılın ritmi <small class="yil2-nota-ipucu">♪ çubuklara dokun, yılını çal</small></b>
                            @if ($r6Benim['busiest_month'] ?? null)<span>En hareketli ayın: <em>{{ $r6Benim['busiest_month'] }}</em></span>@endif
                        </div>
                        <div class="yil2-cubuklar" role="img" aria-label="Aylara göre yazı ve yorum hareketin">
                            @foreach ($r6Benim['months'] as $r6Ay => $r6Deger)
                                <button type="button" style="--y:{{ round($r6Deger / $r6AyMax * 100) }}%;--sira:{{ $r6Ay }}" @class(['dolu' => $r6Deger === max($r6Benim['months'])]) data-yil-nota="{{ $r6Ay }}" data-oran="{{ round($r6Deger / $r6AyMax, 3) }}" aria-label="{{ $r6Aylar[$r6Ay] }}: {{ $r6Deger }} puan"><i></i><small>{{ $r6Aylar[$r6Ay] }}</small></button>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($r6Benim['top_post'] ?? null)
                    <div class="kart yil2-hediye yil2-gor" data-yil-hediye>
                        <button type="button" class="yil2-kutu" data-yil-kutu aria-label="Hediyeyi aç: en çok okunan yazın">
                            <span class="yil2-kapak" aria-hidden="true"></span>
                            <span class="yil2-govde" aria-hidden="true"></span>
                            <span class="yil2-kurdele" aria-hidden="true"></span>
                            <em>Bir hediyen var · aç</em>
                        </button>
                        <a class="yil2-enler" href="{{ $r6Benim['top_post']['url'] }}" data-yil-hediye-ic>
                            <small>En çok okunan yazın</small>
                            <b>{{ $r6Benim['top_post']['title'] }}</b>
                            <span><x-redesign.icon name="eye" />{{ $r6Sayi($r6Benim['top_post']['views']) }} okunma</span>
                        </a>
                    </div>
                @endif
            </section>
        @else
            <section class="kart yil2-davet yil2-gor" id="yil2-sen">
                <span class="yil2-sayi-ikon"><x-redesign.icon name="sparkles" /></span>
                <div>
                    <b>Senin 2026’n nasıl geçti?</b>
                    <p>Giriş yap; yazıların, okunmaların, aldığın tepkiler ve yılın unvanın burada seni bekliyor.</p>
                </div>
                <a class="mavi b" href="{{ route('login') }}">Kendi yılını gör</a>
            </section>
        @endif

        {{-- 3. Topluluğun yılı --}}
        @if ($r6SiteKart || $r6Rakamlar->isNotEmpty())
            <section class="yil2-bolum" id="yil2-topluluk" aria-labelledby="yil2-top-baslik">
                <div class="yil2-bolum-bas yil2-gor">
                    <span class="yil2-etiket">Topluluk</span>
                    <h2 id="yil2-top-baslik">Rakamlarla 2026</h2>
                </div>
                <div class="yil2-rakamlar">
                    @foreach ($r6SiteKart as [$r6Yazi, $r6Deger, $r6Ikon])
                        <div class="kart yil2-rakam yil2-gor" style="--sira:{{ $loop->index }}" data-yil-egim>
                            <x-redesign.icon name="{{ $r6Ikon }}" />
                            <b data-yil-say="{{ (int) $r6Deger }}">{{ $r6Sayi($r6Deger) }}</b>
                            <span>{{ $r6Yazi }}</span>
                        </div>
                    @endforeach
                    @foreach ($r6Rakamlar as $stat)
                        <div class="kart yil2-rakam yil2-gor" style="--sira:{{ count($r6SiteKart) + $loop->index }}" data-yil-egim>
                            <x-redesign.icon name="star" />
                            <b data-yil-say-metin>{{ $stat['value'] ?? '' }}</b>
                            <span>{{ $stat['label'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 4. Gelişmeler --}}
        @if ($r6Gelismeler->isNotEmpty())
            <section class="kart yil2-zaman" aria-labelledby="yil2-zaman-baslik" data-yil-zaman>
                <div class="yil2-bolum-bas yil2-gor">
                    <span class="yil2-etiket">Yol haritası</span>
                    <h2 id="yil2-zaman-baslik">Yılın öne çıkan gelişmeleri</h2>
                </div>
                <div class="yil2-cizgi"><i data-yil-cizgi></i></div>
                <p class="yil2-isik-ipucu">Işıklar yandıkça yıl ilerliyor ✦</p>
                <ol class="yil2-olaylar">
                    @foreach ($r6Gelismeler as $milestone)
                        <li class="yil2-olay yil2-gor" style="--renk:{{ ['#ff5a5f', '#ffd166', '#06d6a0', '#4cc9f0', '#c77dff'][$loop->index % 5] }}" data-yil-isik>
                            <span class="yil2-nokta" aria-hidden="true"></span>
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

        {{-- 5. Kapanış --}}
        <section class="yil2-son yil2-gor" data-yil-son>
            <canvas class="yil2-konfeti" data-yil-konfeti aria-hidden="true"></canvas>
            <span class="yil2-son-ikon"><x-redesign.icon name="party-popper" /></span>
            <h2>2027’ye birlikte</h2>
            <p>{{ $review['review_closing'] }}</p>
            <form class="yil2-dilek" data-yil-dilek>
                <label for="yil2-dilek-girdi">2027 için bir dilek tut</label>
                <div>
                    <input id="yil2-dilek-girdi" type="text" maxlength="80" placeholder="Dileğini yaz, fenerini uçur…" autocomplete="off" required>
                    <button type="submit">Uçur</button>
                </div>
                <small>Dileğin yalnız bu ekranda uçar; hiçbir yere kaydedilmez.</small>
            </form>
            <div class="yil2-son-dug">
                <button type="button" class="yil2-kutla" data-yil-kutla><x-redesign.icon name="sparkles" />Kutla</button>
                <button type="button" class="yil2-paylas" data-yil-paylas data-metin="{{ $r6Paylas }}" data-url="{{ route('year-review.2026') }}"><x-redesign.icon name="share-2" />{{ $r6Ben ? 'Yılımı paylaş' : 'Paylaş' }}</button>
                <a class="yil2-kesfet" href="{{ route('posts.index') }}">Ografi’yi keşfet</a>
            </div>
            <p class="yil2-sir" data-yil-sir aria-live="polite">🔍 Bu sayfada <b data-yil-sir-sayi>0</b>/5 gizli sürpriz buldun</p>
        </section>
    </div>
@endsection
