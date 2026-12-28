@extends('layouts.app')

{{--
    Reklamı düzenle (yeni tasarım). AdvertisementController@edit ($advertisement, $dailyPrice) ve @update (PUT): alan adları,
    sınırlar ve "Mevcut görseli kaldır" eski sayfadaki gibi. Kaydedince reklam yeniden onaya gider (denetleyici). Yayın süresi
    ve toplam ücret tarihler değiştikçe burada hesaplanır; ücreti sunucu kaydederken yeniden hesaplar.
--}}

@php
    $r6Butonlar = ['Daha fazla bilgi al', 'İncele', 'Alışveriş yap', 'Kaydol', 'Hemen başvur'];
    $r6ButonSecili = old('button_text', $advertisement->button_text);
    // Yönetim panelinden listede olmayan bir yazı verilmişse o da seçenek olarak kalır (kaydedince kaybolmasın).
    if (filled($advertisement->button_text) && ! in_array($advertisement->button_text, $r6Butonlar, true)) {
        $r6Butonlar[] = $advertisement->button_text;
    }
    $r6Tl = fn ($tutar) => number_format((float) $tutar, fmod((float) $tutar, 1.0) == 0.0 ? 0 : 2, ',', '.').' ₺';
    $r6Resim = $advertisement->imageUrl();
    $r6Gun = $advertisement->starts_at && $advertisement->ends_at && $advertisement->ends_at->gt($advertisement->starts_at)
        ? max(1, (int) ceil($advertisement->starts_at->diffInMinutes($advertisement->ends_at) / 1440))
        : null;
@endphp

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Reklamı düzenle')

@section('r6-sag')
    @include('advertisements._onizleme-sag', ['r6OnResim' => $r6Resim, 'r6OnBaslik' => old('title', $advertisement->title), 'r6OnAciklama' => old('description', $advertisement->description), 'r6OnDugme' => $r6ButonSecili])
@endsection

@section('content')
    @if ($errors->any())
        @foreach ($errors->all() as $error)<div class="durum-m hata r6f-hatalar" role="alert" data-ografi-toast-flash="error"><x-redesign.icon name="circle-alert" />{{ $error }}</div>@endforeach
    @endif

    <section class="kart bolum-k r6f-form">
        <a class="geri-l" href="{{ route('advertisements.index') }}"><x-redesign.icon name="arrow-left" />Reklam yöneticisi</a>
        <h1>Reklamı düzenle</h1>
        <p class="acik">İçeriği güncelle. Kaydettiğinde reklamın yeniden yönetici onayına gönderilir.</p>

        <form action="{{ route('advertisements.update', $advertisement) }}" method="POST" enctype="multipart/form-data" data-r6f-reklam>
            @csrf
            @method('PUT')

            @if (\App\Support\SchemaFeatures::has('advertisements', 'show_in_reels'))
                @include('advertisements._yer-sec', ['r6Yer' => old('placement', $advertisement->show_in_reels ? 'reels' : 'site')])
            @endif

            <div class="alan">
                <label class="et" for="ad-company">Resmi şirket adı</label>
                <label @class(['girdi', 'hata' => $errors->has('advertiser_company_name')])>
                    <input id="ad-company" type="text" name="advertiser_company_name" maxlength="255" value="{{ old('advertiser_company_name', $advertisement->advertiser_company_name) }}" placeholder="Örn. Örnek Teknoloji A.Ş." required>
                </label>
                <small>Bu ad reklamveren hakkında bölümünde herkese gösterilir.</small>
                @error('advertiser_company_name')<p class="hata-m">{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-html">HTML reklam kodu <small>isteğe bağlı</small></label>
                <textarea @class(['girdi', 'hata' => $errors->has('html_code')]) id="ad-html" name="html_code" rows="6" maxlength="30000" placeholder="HTML ve CSS kodunu buraya yapıştır">{{ old('html_code', $advertisement->html_code) }}</textarea>
                <small>HTML ve CSS desteklenir. Güvenlik için JavaScript, formlar ve harici iframe çalışmaz.</small>
                @error('html_code')<p class="hata-m">{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-title">Reklam başlığı</label>
                <label @class(['girdi', 'hata' => $errors->has('title')])>
                    <input id="ad-title" type="text" name="title" maxlength="160" value="{{ old('title', $advertisement->title) }}" placeholder="Kısa ve net bir başlık" @error('title') aria-invalid="true" aria-describedby="ad-title-hata" @enderror>
                </label>
                @error('title')<p class="hata-m" id="ad-title-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-description">Açıklama</label>
                <textarea @class(['girdi', 'hata' => $errors->has('description')]) id="ad-description" name="description" rows="4" maxlength="2000" placeholder="Reklamda görünecek kısa açıklama" @error('description') aria-invalid="true" aria-describedby="ad-description-hata" @enderror>{{ old('description', $advertisement->description) }}</textarea>
                @error('description')<p class="hata-m" id="ad-description-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <div class="et">Reklam görseli</div>
                <div class="dosya">
                    <span class="onizleme" id="ad-image-preview" data-r6f-onizleme>
                        @if ($r6Resim)
                            <img src="{{ $r6Resim }}" alt="{{ $advertisement->title }}">
                        @else
                            <x-redesign.icon name="image-plus" />
                        @endif
                    </span>
                    <div class="bilgi">
                        <b>Yeni reklam görseli</b>
                        <span data-r6f-gorsel-not data-site="JPG, PNG, GIF veya WebP · 1200×675 önerilir · En fazla 5 MB">JPG, PNG, GIF veya WebP · 1200×675 önerilir · En fazla 5 MB</span>
                        <div class="secs">
                            <label class="gri"><x-redesign.icon name="upload" />Görsel seç<input id="ad-image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-r6f-dosya @error('image') aria-invalid="true" aria-describedby="ad-image-hata" @enderror></label>
                            <span id="ad-image-filename" data-r6f-dosya-ad hidden>Henüz dosya seçilmedi</span>
                            @if ($r6Resim)
                                <label class="onay"><input type="checkbox" name="remove_image" value="1" id="ad-remove-image" @checked(old('remove_image'))><i class="kutucuk"><x-redesign.icon name="check" /></i><span>Mevcut görseli kaldır</span></label>
                            @endif
                        </div>
                    </div>
                </div>
                @error('image')<p class="hata-m" id="ad-image-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                @error('remove_image')<p class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-video">Video bağlantısı<small>isteğe bağlı, HTTPS</small></label>
                <label @class(['girdi', 'hata' => $errors->has('video_url')])>
                    <x-redesign.icon name="video" />
                    <input id="ad-video" type="url" name="video_url" value="{{ old('video_url', $advertisement->video_url) }}" placeholder="https://..." @error('video_url') aria-invalid="true" aria-describedby="ad-video-hata" @enderror>
                </label>
                @error('video_url')<p class="hata-m" id="ad-video-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-url">Harici bağlantı<small>isteğe bağlı, HTTPS</small></label>
                <label @class(['girdi', 'hata' => $errors->has('target_url')])>
                    <x-redesign.icon name="link" />
                    <input id="ad-url" type="url" name="target_url" value="{{ old('target_url', $advertisement->target_url) }}" placeholder="Boş bırakılırsa ayrıntı sayfası gösterilir" @error('target_url') aria-invalid="true" aria-describedby="ad-url-hata" @enderror>
                </label>
                @error('target_url')<p class="hata-m" id="ad-url-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-button">Buton yazısı</label>
                <label @class(['girdi', 'hata' => $errors->has('button_text')])>
                    <select id="ad-button" name="button_text" @error('button_text') aria-invalid="true" aria-describedby="ad-button-hata" @enderror>
                        @foreach ($r6Butonlar as $label)
                            <option value="{{ $label }}" @selected($r6ButonSecili === $label)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-redesign.icon name="chevron-down" class="ok" />
                </label>
                @error('button_text')<p class="hata-m" id="ad-button-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="iki">
                <div class="alan">
                    <label class="et" for="ad-start">Yayın başlangıcı</label>
                    <label @class(['girdi', 'r6f-tarih', 'hata' => $errors->has('starts_at')])>
                        <x-redesign.icon name="calendar" />
                        <input id="ad-start" type="datetime-local" name="starts_at" value="{{ old('starts_at', $advertisement->starts_at?->timezone('Europe/Istanbul')->format('Y-m-d\TH:i')) }}" required @error('starts_at') aria-invalid="true" aria-describedby="ad-start-hata" @enderror>
                    </label>
                    @error('starts_at')<p class="hata-m" id="ad-start-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                </div>
                <div class="alan">
                    <label class="et" for="ad-end">Yayın bitişi</label>
                    <label @class(['girdi', 'r6f-tarih', 'hata' => $errors->has('ends_at')])>
                        <x-redesign.icon name="calendar" />
                        <input id="ad-end" type="datetime-local" name="ends_at" value="{{ old('ends_at', $advertisement->ends_at?->timezone('Europe/Istanbul')->format('Y-m-d\TH:i')) }}" required @error('ends_at') aria-invalid="true" aria-describedby="ad-end-hata" @enderror>
                    </label>
                    @error('ends_at')<p class="hata-m" id="ad-end-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="kisa-b">
                <x-redesign.icon name="wallet" />
                <div class="g">
                    <b id="ad-summary" aria-live="polite">{{ $r6Gun ? 'Yayın süresi '.$r6Gun.' gün · Toplam reklam ücreti '.$r6Tl(round($r6Gun * (float) $dailyPrice, 2)) : 'Yayın süresi ve ücret için tarihleri seç' }}</b>
                    <span>Günlük ücret: {{ $r6Tl($dailyPrice) }}. Yeni yayın süresine göre toplam bütçe yeniden hesaplanır.</span>
                </div>
            </div>

            <div class="dug-sira">
                <a class="gri b" href="{{ route('advertisements.index') }}">Vazgeç</a>
                <button class="mavi b" type="submit">Değişiklikleri kaydet</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-r6f-reklam]');
            if (!form) return;

            // Görsel: seçilen dosyanın adı ve önizlemesi; yeni görsel seçilince "Mevcut görseli kaldır" kalkar
            form.querySelectorAll('[data-r6f-dosya]').forEach(input => input.addEventListener('change', () => {
                const box = input.closest('.dosya');
                const name = box?.querySelector('[data-r6f-dosya-ad]');
                const preview = box?.querySelector('[data-r6f-onizleme]');
                const file = input.files && input.files[0];
                if (!file) {
                    if (name) name.textContent = 'Henüz dosya seçilmedi';
                    return;
                }
                if (name) { name.textContent = file.name; name.hidden = false; }
                const remove = box?.querySelector('input[name="remove_image"]');
                if (remove) remove.checked = false;
                if (!preview || !file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = event => {
                    const image = document.createElement('img');
                    image.src = event.target.result;
                    image.alt = 'Yeni reklam görselinin önizlemesi';
                    preview.replaceChildren(image);
                };
                reader.readAsDataURL(file);
            }));

            // Tarih alanları: simgeye ya da alana tıklayınca tarayıcının takvimi açılır
            form.querySelectorAll('.r6f-tarih').forEach(label => {
                const input = label.querySelector('input');
                label.addEventListener('click', () => {
                    if (typeof input.showPicker !== 'function') return;
                    try { input.showPicker(); } catch (error) { /* takvim zaten açık ya da tarayıcı izin vermedi */ }
                });
            });

            // Yayın süresi ve toplam ücret (sitenin hesabı: gün sayısı yukarı yuvarlanır, en az 1 gün)
            const start = document.getElementById('ad-start');
            const end = document.getElementById('ad-end');
            const summary = document.getElementById('ad-summary');
            const dailyPrice = @json((float) $dailyPrice);
            const money = amount => new Intl.NumberFormat('tr-TR', { minimumFractionDigits: Number.isInteger(amount) ? 0 : 2, maximumFractionDigits: 2 }).format(amount) + ' ₺';

            const calculate = () => {
                if (!start.value || !end.value) {
                    summary.textContent = 'Yayın süresi ve ücret için tarihleri seç';
                    return;
                }
                const difference = new Date(end.value).getTime() - new Date(start.value).getTime();
                if (!Number.isFinite(difference) || difference <= 0) {
                    summary.textContent = 'Geçerli bir süre seç: bitiş, başlangıçtan sonra olmalı';
                    return;
                }
                const days = Math.max(1, Math.ceil(difference / 86400000));
                summary.textContent = 'Yayın süresi ' + days + ' gün · Toplam reklam ücreti ' + money(Math.round(days * dailyPrice * 100) / 100);
            };

            start.addEventListener('change', calculate);
            end.addEventListener('change', calculate);
            start.addEventListener('input', calculate);
            end.addEventListener('input', calculate);
            calculate();
        })();
    </script>
@endpush
