@extends('layouts.app')

{{--
    Reklam oluştur (yeni tasarım). AdvertisementController@create ($dailyPrice) ve @store: alan adları, sınırlar ve gizli
    bütçe alanları eski sayfadaki gibi. Yayın süresi ve toplam ücret tarihler seçildikçe burada hesaplanır; ücreti sunucu
    kaydederken yeniden hesaplar.
--}}

@php
    $r6Butonlar = ['Daha fazla bilgi al', 'İncele', 'Alışveriş yap', 'Kaydol', 'Hemen başvur'];
    $r6Tl = fn ($tutar) => number_format((float) $tutar, fmod((float) $tutar, 1.0) == 0.0 ? 0 : 2, ',', '.').' ₺';
@endphp

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Reklam oluştur')

@section('r6-sag')
    @include('advertisements._onizleme-sag', ['r6OnResim' => null, 'r6OnBaslik' => old('title'), 'r6OnAciklama' => old('description'), 'r6OnDugme' => old('button_text', 'Daha fazla bilgi al')])
@endsection

@section('content')
    @if ($errors->any())
        @foreach ($errors->all() as $error)<div class="durum-m hata r6f-hatalar" role="alert" data-ografi-toast-flash="error"><x-redesign.icon name="circle-alert" />{{ $error }}</div>@endforeach
    @endif

    <section class="kart bolum-k r6f-form">
        <a class="geri-l" href="{{ route('advertisements.index') }}"><x-redesign.icon name="arrow-left" />Reklam yöneticisi</a>
        <h1>Reklam oluştur</h1>
        <p class="acik">Reklamın yönetici onayından sonra seçtiğin tarihlerde ve seçtiğin yerde görünür.</p>

        <form action="{{ route('advertisements.store') }}" method="POST" enctype="multipart/form-data" data-r6f-reklam>
            @csrf
            <input id="ad-total-value" type="hidden" name="total_budget" value="">
            <input type="hidden" name="daily_budget" value="{{ number_format($dailyPrice, 2, '.', '') }}">

            @if (\App\Support\SchemaFeatures::has('advertisements', 'show_in_reels'))
                @include('advertisements._yer-sec', ['r6Yer' => old('placement', request('yer') === 'reels' ? 'reels' : 'site')])
            @endif

            <div class="alan">
                <label class="et" for="ad-company">Resmi şirket adı</label>
                <label @class(['girdi', 'hata' => $errors->has('advertiser_company_name')])>
                    <input id="ad-company" type="text" name="advertiser_company_name" maxlength="255" value="{{ old('advertiser_company_name') }}" placeholder="Örn. Örnek Teknoloji A.Ş." required>
                </label>
                <small>Bu ad reklamveren hakkında bölümünde herkese gösterilir.</small>
                @error('advertiser_company_name')<p class="hata-m">{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-html">HTML reklam kodu <small>isteğe bağlı</small></label>
                <textarea @class(['girdi', 'hata' => $errors->has('html_code')]) id="ad-html" name="html_code" rows="6" maxlength="30000" placeholder="HTML ve CSS kodunu buraya yapıştır">{{ old('html_code') }}</textarea>
                <small>HTML ve CSS desteklenir. Güvenlik için JavaScript, formlar ve harici iframe çalışmaz.</small>
                @error('html_code')<p class="hata-m">{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-title">Reklam başlığı</label>
                <label @class(['girdi', 'hata' => $errors->has('title')])>
                    <input id="ad-title" type="text" name="title" maxlength="160" value="{{ old('title') }}" placeholder="Kısa ve net bir başlık" @error('title') aria-invalid="true" aria-describedby="ad-title-hata" @enderror>
                </label>
                @error('title')<p class="hata-m" id="ad-title-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-description">Açıklama</label>
                <textarea @class(['girdi', 'hata' => $errors->has('description')]) id="ad-description" name="description" rows="4" maxlength="2000" placeholder="Reklamda görünecek kısa açıklama" @error('description') aria-invalid="true" aria-describedby="ad-description-hata" @enderror>{{ old('description') }}</textarea>
                @error('description')<p class="hata-m" id="ad-description-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <div class="et">Reklam görseli</div>
                <div class="dosya">
                    <span class="onizleme" id="ad-image-preview" data-r6f-onizleme><x-redesign.icon name="image-plus" /></span>
                    <div class="bilgi">
                        <b>Reklam görseli</b>
                        <span data-r6f-gorsel-not data-site="JPG, PNG, GIF veya WebP · 1200×675 önerilir · En fazla 5 MB">JPG, PNG, GIF veya WebP · 1200×675 önerilir · En fazla 5 MB</span>
                        <div class="secs">
                            <label class="gri"><x-redesign.icon name="upload" />Görsel seç<input id="ad-image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-r6f-dosya @error('image') aria-invalid="true" aria-describedby="ad-image-hata" @enderror></label>
                            <span id="ad-image-filename" data-r6f-dosya-ad>Henüz dosya seçilmedi</span>
                        </div>
                    </div>
                </div>
                @error('image')<p class="hata-m" id="ad-image-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-video">Video bağlantısı<small>isteğe bağlı, HTTPS</small></label>
                <label @class(['girdi', 'hata' => $errors->has('video_url')])>
                    <x-redesign.icon name="video" />
                    <input id="ad-video" type="url" name="video_url" value="{{ old('video_url') }}" placeholder="https://..." @error('video_url') aria-invalid="true" aria-describedby="ad-video-hata" @enderror>
                </label>
                @error('video_url')<p class="hata-m" id="ad-video-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-url">Harici bağlantı<small>isteğe bağlı, HTTPS</small></label>
                <label @class(['girdi', 'hata' => $errors->has('target_url')])>
                    <x-redesign.icon name="link" />
                    <input id="ad-url" type="url" name="target_url" value="{{ old('target_url') }}" placeholder="Boş bırakılırsa ayrıntı sayfası gösterilir" @error('target_url') aria-invalid="true" aria-describedby="ad-url-hata" @enderror>
                </label>
                @error('target_url')<p class="hata-m" id="ad-url-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="ad-button">Harici bağlantı buton yazısı</label>
                <label @class(['girdi', 'hata' => $errors->has('button_text')])>
                    <select id="ad-button" name="button_text" @error('button_text') aria-invalid="true" aria-describedby="ad-button-hata" @enderror>
                        @foreach ($r6Butonlar as $label)
                            <option value="{{ $label }}" @selected(old('button_text', 'Daha fazla bilgi al') === $label)>{{ $label }}</option>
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
                        <input id="ad-start" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required @error('starts_at') aria-invalid="true" aria-describedby="ad-start-hata" @enderror>
                    </label>
                    @error('starts_at')<p class="hata-m" id="ad-start-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                </div>
                <div class="alan">
                    <label class="et" for="ad-end">Yayın bitişi</label>
                    <label @class(['girdi', 'r6f-tarih', 'hata' => $errors->has('ends_at')])>
                        <x-redesign.icon name="calendar" />
                        <input id="ad-end" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required @error('ends_at') aria-invalid="true" aria-describedby="ad-end-hata" @enderror>
                    </label>
                    @error('ends_at')<p class="hata-m" id="ad-end-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="kisa-b">
                <x-redesign.icon name="wallet" />
                <div class="g">
                    <b id="ad-summary" aria-live="polite">Yayın süresi ve ücret için tarihleri seç</b>
                    <span>Günlük reklam ücreti: {{ $r6Tl($dailyPrice) }}. Toplam tutar seçtiğin gün sayısına göre hesaplanır.</span>
                </div>
            </div>
            <div class="kisa-b">
                <x-redesign.icon name="shield-check" />
                <div class="g">
                    <b>Reklamlar yönetici onayına gönderilir</b>
                    <span>Ücretli reklamlar ödeme durumu yönetici tarafından doğrulanana kadar yayınlanmaz. Bu sürümde çevrimiçi ödeme altyapısı henüz bağlı değildir.</span>
                </div>
            </div>

            <div class="dug-sira">
                <a class="gri b" href="{{ route('advertisements.index') }}">Vazgeç</a>
                <button class="mavi b" type="submit">Reklam başvurusu gönder</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-r6f-reklam]');
            if (!form) return;

            // Görsel: seçilen dosyanın adı ve önizlemesi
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
                    image.alt = 'Seçilen reklam görselinin önizlemesi';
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

            // Yayın süresi ve toplam ücret (sitenin eski hesabı: gün sayısı yukarı yuvarlanır, en az 1 gün)
            const start = document.getElementById('ad-start');
            const end = document.getElementById('ad-end');
            const summary = document.getElementById('ad-summary');
            const totalValue = document.getElementById('ad-total-value');
            const dailyPrice = @json((float) $dailyPrice);
            const money = amount => new Intl.NumberFormat('tr-TR', { minimumFractionDigits: Number.isInteger(amount) ? 0 : 2, maximumFractionDigits: 2 }).format(amount) + ' ₺';

            const calculate = () => {
                if (!start.value || !end.value) {
                    summary.textContent = 'Yayın süresi ve ücret için tarihleri seç';
                    totalValue.value = '';
                    return;
                }
                const difference = new Date(end.value).getTime() - new Date(start.value).getTime();
                if (!Number.isFinite(difference) || difference <= 0) {
                    summary.textContent = 'Geçerli bir süre seç: bitiş, başlangıçtan sonra olmalı';
                    totalValue.value = '';
                    return;
                }
                const days = Math.max(1, Math.ceil(difference / 86400000));
                const amount = Math.round(days * dailyPrice * 100) / 100;
                summary.textContent = 'Yayın süresi ' + days + ' gün · Toplam reklam ücreti ' + money(amount);
                totalValue.value = amount.toFixed(2);
            };

            start.addEventListener('change', calculate);
            end.addEventListener('change', calculate);
            start.addEventListener('input', calculate);
            end.addEventListener('input', calculate);
            calculate();
        })();
    </script>
@endpush
