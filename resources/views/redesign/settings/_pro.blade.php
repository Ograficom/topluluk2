{{-- Ayarlar > Pro abonelik: durum, planlar, havale ile ödeme (kod + IBAN), geçmiş ve destek.
     Talep AccountSettingsController@subscribePro ile açılır; yönetici panelinde (Pro abonelikler) onaylanınca süre başlar. --}}
@php
    $r6Pro = $user->isPro();
    $r6Bekleyen = $user->proSubscriptions()->where('status', \App\Models\ProSubscription::STATUS_PENDING)->latest('id')->first();
    $r6Gecmis = $user->proSubscriptions()->where('status', '<>', \App\Models\ProSubscription::STATUS_PENDING)->latest('id')->limit(12)->get();
    $r6Fiyat = config('redesign.pro.prices', []);
    $r6Banka = config('redesign.pro.bank', []);
    $r6BankaHazir = filled($r6Banka['iban'] ?? null) && filled($r6Banka['name'] ?? null);
    $r6Tl = fn ($tutar) => number_format((float) $tutar, (float) $tutar == floor((float) $tutar) ? 0 : 2, ',', '.').' TL';
    $r6YillikIndirim = ($r6Fiyat['monthly'] ?? 0) > 0 ? (int) round(12 - ($r6Fiyat['yearly'] ?? 0) / $r6Fiyat['monthly']) : 0;
    $r6RequestedPlan = request()->query('plan');
    $r6Plan = old('plan', in_array($r6RequestedPlan, ['monthly', 'yearly'], true) ? $r6RequestedPlan : ($r6Bekleyen?->plan ?? 'yearly'));
    $r6Faydalar = [
        ['badge-check', 'Pro rozeti', 'Profilinde ve yazılarının yanında'],
        ['eye-off', 'Reklamsız okuma', 'Akışta ve yan sütunda reklam görmezsin'],
        ['palette', 'Özel temalar', 'Sitenin vurgu rengini kendin seçersin'],
        ['sparkles', 'Kısaca', 'Uzun gönderileri yapay zekâ ile özetle'],
        ['sparkles', 'Özel tepkiler', 'Yazı ve yorumlarda PRO üyelerine özel emoji ve GIF tepkilerini kullan'],
        ['at-sign', 'Özel kullanıcı adı', 'Kullanılabilir bir takma ad seç ve profil adresini kişiselleştir'],
        ['sparkles', 'Ografi\'ye destek', 'Topluluğun sunucularına ve geliştirilmesine katkı'],
    ];
@endphp
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Pro abonelik', 'aciklama' => 'Ografi Pro ile reklamsız oku, profilini öne çıkar, siteyi kendi renginle kullan.'])

    @if ($r6Pro)
        <div class="kisa-b pro-durum"><x-redesign.icon name="badge-check" /><div class="g"><b>Pro üyesin</b><span>{{ $user->pro_until->locale('tr')->translatedFormat('j F Y') }} tarihine kadar</span></div></div>
    @endif

    <ul class="pro-fayda">
        @foreach ($r6Faydalar as [$r6Ikon, $r6Ad, $r6Aciklama])
            <li><x-redesign.icon :name="$r6Ikon" /><span class="g"><b>{{ $r6Ad }}</b><span>{{ $r6Aciklama }}</span></span></li>
        @endforeach
    </ul>
</section>

@if ($r6Bekleyen)
    <section class="kart bolum-k ayar-b odeme-k" id="odeme">
        <h2>Ödeme</h2>
        <p class="acik">{{ $r6Bekleyen->planLabel() }} Pro için havale ya da EFT yap; açıklamaya ödeme kodunu yaz. Ödemen görülünce Pro'n başlar, bildirim gelir.</p>
        <div class="alan">
            <div class="bilgi-s"><span>Tutar</span><b>{{ $r6Tl($r6Bekleyen->amount) }}</b></div>
            <div class="bilgi-s"><span>Ödeme kodu</span><b><code data-r6-kopya-deger>{{ $r6Bekleyen->reference }}</code><button class="idug kucuk" type="button" data-r6-kopyala aria-label="Ödeme kodunu kopyala"><x-redesign.icon name="copy" /></button></b></div>
            @if ($r6BankaHazir)
                <div class="bilgi-s"><span>Alıcı</span><b>{{ $r6Banka['name'] }}</b></div>
                @if (filled($r6Banka['bank'] ?? null))<div class="bilgi-s"><span>Banka</span><b>{{ $r6Banka['bank'] }}</b></div>@endif
                <div class="bilgi-s"><span>IBAN</span><b><code data-r6-kopya-deger>{{ $r6Banka['iban'] }}</code><button class="idug kucuk" type="button" data-r6-kopyala aria-label="IBAN'ı kopyala"><x-redesign.icon name="copy" /></button></b></div>
            @else
                <div class="kisa-b"><x-redesign.icon name="info" /><div class="g"><b>Banka bilgileri henüz eklenmedi</b><span>Ödeme için destek ekibine bu kodla yazabilirsin</span></div><a class="gri" href="{{ route('contacts') }}">Destek</a></div>
            @endif
        </div>
        <div class="dug-sira">
            <form method="POST" action="{{ route('settings.pro.cancel', $r6Bekleyen) }}" class="ilk">
                @csrf
                @method('DELETE')
                <button class="gri b" type="submit">Talebi iptal et</button>
            </form>
        </div>
    </section>
@endif

@php
    $r6Wa = \App\Models\WhatsAppOtpSetting::current();
    $r6WaBekleyen = session('wa_otp.verify_phone');
@endphp
@if ($r6Wa->isActive())
    {{-- Telefon doğrulama: WhatsApp (NetGSM, 0850) ile kod. WhatsAppOtpController@sendVerifyCode / verifyPhone. --}}
    <section class="kart bolum-k ayar-b" id="telefon">
        <h2>Telefon doğrulama</h2>
        @if ($user->hasVerifiedPhone() && ! is_string($r6WaBekleyen))
            <div class="kisa-b"><x-redesign.icon name="shield-check" /><div class="g"><b>{{ \App\Services\WhatsApp\WhatsAppOtp::maskPhone($user->phone) }}</b><span>{{ $user->phone_verified_at->locale('tr')->translatedFormat('j F Y') }} tarihinde doğrulandı · şifreni WhatsApp ile de sıfırlayabilirsin</span></div></div>
            <details class="alan">
                <summary class="et">Numarayı değiştir</summary>
                <form method="POST" action="{{ route('settings.phone.send') }}">
                    @csrf
                    <span class="girdi"><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="0532 123 45 67" aria-label="Yeni cep telefonu numaran" autocomplete="tel" inputmode="tel" maxlength="25" required></span>
                    <div class="dug-sira"><button class="mavi b" type="submit">WhatsApp ile kod gönder</button></div>
                </form>
            </details>
        @elseif (is_string($r6WaBekleyen))
            <p class="acik">{{ \App\Services\WhatsApp\WhatsAppOtp::maskPhone($r6WaBekleyen) }} numarasına WhatsApp ile gelen 6 haneli kodu yaz. Kod 10 dakika geçerli.</p>
            <form method="POST" action="{{ route('settings.phone.verify') }}">
                @csrf
                <div class="alan">
                    <label class="et" for="wa-kod">Doğrulama kodu</label>
                    <span class="girdi"><input id="wa-kod" type="text" name="code" placeholder="6 haneli kod" autocomplete="one-time-code" inputmode="numeric" maxlength="12" required autofocus></span>
                </div>
                <div class="dug-sira"><button class="mavi b" type="submit">Doğrula</button></div>
            </form>
            <form method="POST" action="{{ route('settings.phone.cancel') }}" class="dug-sira">
                @csrf
                @method('DELETE')
                <button class="gri b" type="submit">Numarayı değiştir</button>
            </form>
        @else
            <p class="acik">{{ $r6Wa->require_for_pro ? 'Pro satın almadan önce' : 'Hesabını korumak için' }} cep telefonunu doğrula. Kod WhatsApp ile gelir; doğrulanan numarayla şifreni de sıfırlayabilirsin.</p>
            <form method="POST" action="{{ route('settings.phone.send') }}">
                @csrf
                <div class="alan">
                    <label class="et" for="wa-telefon">Cep telefonu</label>
                    <span class="girdi"><input id="wa-telefon" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0532 123 45 67" autocomplete="tel" inputmode="tel" maxlength="25" required></span>
                </div>
                <div class="dug-sira"><button class="mavi b" type="submit">WhatsApp ile kod gönder</button></div>
            </form>
        @endif
    </section>
@endif

<section class="kart bolum-k ayar-b">
    <h2>{{ $r6Pro ? 'Süreyi uzat' : ($r6Bekleyen ? 'Planı değiştir' : 'Plan seç') }}</h2>
    @if ($r6Wa->requiredForPro() && ! $user->hasVerifiedPhone())
        <div class="kisa-b"><x-redesign.icon name="smartphone" /><div class="g"><b>Önce telefonunu doğrula</b><span>Pro talebi için yukarıdan numaranı WhatsApp koduyla doğrulaman gerekiyor</span></div></div>
    @endif
    <form method="POST" action="{{ route('settings.pro.subscribe') }}" data-pro-payment-form>
        @csrf
        <div class="plan-sec">
            @foreach (\App\Models\ProSubscription::PLANS as $r6Deger => $r6Ad)
                <label class="plan-k">
                    <input type="radio" name="plan" value="{{ $r6Deger }}" @checked($r6Plan === $r6Deger)>
                    <span class="ic">
                        <span class="ust-s"><b>{{ $r6Ad }}</b>@if ($r6Deger === 'yearly' && $r6YillikIndirim > 0)<span class="cip-d yesil">{{ $r6YillikIndirim }} ay bedava</span>@endif</span>
                        <span class="fiyat">{{ $r6Tl($r6Fiyat[$r6Deger] ?? 0) }}<small>{{ $r6Deger === 'yearly' ? ' / yıl' : ' / ay' }}</small></span>
                    </span>
                </label>
            @endforeach
        </div>
        <div class="alan">
            <div class="et">Ödeme yöntemi</div>
            <div class="secenekler">
                <label class="secenek"><input type="radio" name="method" value="havale" @checked(old('method', 'havale') !== 'google_pay_test')><i class="nokta-r"></i><span class="g"><b>Havale / EFT</b><span>Ödeme kodunu açıklamaya yazarsın, onaydan sonra başlar</span></span></label>
                <label class="secenek"><input type="radio" name="method" value="google_pay_test" @checked(old('method') === 'google_pay_test')><i class="nokta-r"></i><span class="g"><b>Google Pay</b><span>Test modu · Gerçek ödeme alınmaz</span></span></label>
            </div>
        </div>
        <div class="alan" data-pro-bank-payer>
            <label class="et" for="pro-gonderen">Gönderen adı<small>isteğe bağlı, ödemeni bulmamızı kolaylaştırır</small></label>
            <span class="girdi"><input id="pro-gonderen" type="text" name="payer_name" value="{{ old('payer_name', $r6Bekleyen?->payer_name) }}" maxlength="120" placeholder="Havaleyi yapacak kişinin adı"></span>
        </div>
        <div class="dug-sira"><button class="mavi b" type="submit">{{ $r6Bekleyen ? 'Planı güncelle' : 'Devam et' }}</button></div>
    </form>
</section>

@if ($r6Gecmis->isNotEmpty())
    <section class="kart bolum-k ayar-b">
        <h2>Geçmiş</h2>
        <div class="alan">
            @foreach ($r6Gecmis as $r6Kayit)
                <div class="bilgi-s">
                    <span>{{ $r6Kayit->created_at->locale('tr')->translatedFormat('j F Y') }} · {{ $r6Kayit->planLabel() }} · {{ $r6Tl($r6Kayit->amount) }}</span>
                    <b><span @class(['cip-d', 'yesil' => $r6Kayit->status === 'active', 'kirmizi' => $r6Kayit->status === 'rejected'])>{{ \App\Models\ProSubscription::STATUSES[$r6Kayit->status] ?? $r6Kayit->status }}</span></b>
                </div>
            @endforeach
        </div>
    </section>
@endif

<a class="kart ayar-git" href="{{ route('contacts') }}">
    <x-redesign.icon name="life-buoy" />
    <span class="g"><b>Destek</b><span>Ödeme ya da Pro ile ilgili sorun için destek ekibine yaz</span></span>
    <x-redesign.icon name="chevron-right" class="ok" />
</a>

<script>
(() => {
    const form = document.querySelector('[data-pro-payment-form]');
    if (!form || form.dataset.paymentBound) return;
    form.dataset.paymentBound = '1';
    const payer = form.querySelector('[data-pro-bank-payer]');
    const sync = () => {
        const test = form.querySelector('[name="method"]:checked')?.value === 'google_pay_test';
        payer.hidden = test;
        payer.style.display = test ? 'none' : '';
        payer.querySelector('input').disabled = test;
    };
    form.querySelectorAll('[name="method"]').forEach(input => input.addEventListener('change', sync));
    sync();
})();
</script>
