{{-- Ayarlar > Genel: giriş yöntemleri (e-posta, şifre, iki adımlı doğrulama, sosyal hesaplar), saat dilimi, çerezler,
     hesap doğrulama ve hesap silme. Kayıtların hepsi sitenin kendi SettingsController'ında. --}}
@php
    $r6IkiAdim = (bool) $user->two_factor_confirmed_at;
    $r6Saglayicilar = array_filter(['google' => $googleLoginAvailable ? 'Google' : null, 'facebook' => ($facebookLoginAvailable ?? false) ? 'Facebook' : null, 'yandex' => $yandexLoginAvailable ? 'Yandex' : null]);
    $r6Saglayicilar += array_intersect_key(['google' => 'Google', 'facebook' => 'Facebook', 'yandex' => 'Yandex'], $socialAccounts->all());
@endphp
@include('settings._durum')

<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Genel', 'aciklama' => 'Hesabına nasıl girdiğin, saat dilimin ve hesabının kendisi.'])

    <h2 class="ara-b">Giriş yöntemleri</h2>
    <div class="alan">
        <div class="et">E-posta</div>
        <div class="bilgi-s"><span>Şu anki adres</span><b>{{ $user->email }} @if ($user->hasVerifiedEmail())<span class="cip-d yesil"><x-redesign.icon name="check" />Doğrulandı</span>@else<span class="cip-d kirmizi">Doğrulanmadı</span>@endif</b></div>
        <details class="ac-kapa" @if ($errors->has('email')) open @endif>
            <summary class="gri">E-postayı değiştir</summary>
            <form method="POST" action="{{ route('settings.email.update') }}" class="ic-form">
                @csrf
                @method('PATCH')
                <span class="girdi"><x-redesign.icon name="mail" /><input type="email" name="email" value="{{ old('email') }}" placeholder="Yeni e-posta adresi" required autocomplete="email" aria-label="Yeni e-posta adresi"></span>
                <span class="girdi"><x-redesign.icon name="lock" /><input type="password" name="current_password" placeholder="Şu anki şifren" required autocomplete="current-password" aria-label="Şu anki şifren"></span>
                <div class="dug-sira"><button class="mavi b" type="submit">E-postayı güncelle</button></div>
            </form>
        </details>
    </div>

    <div class="alan">
        <div class="et">Şifre</div>
        <details class="ac-kapa" @if ($errors->has('password')) open @endif>
            <summary class="gri">Şifreyi değiştir</summary>
            <form method="POST" action="{{ route('settings.password.update') }}" class="ic-form">
                @csrf
                @method('PATCH')
                <span class="girdi"><x-redesign.icon name="lock" /><input type="password" name="current_password" placeholder="Şu anki şifren" required autocomplete="current-password" aria-label="Şu anki şifren"></span>
                <span class="girdi"><x-redesign.icon name="key-round" /><input type="password" name="password" placeholder="Yeni şifre, en az 12 karakter" minlength="12" required autocomplete="new-password" aria-label="Yeni şifre"></span>
                <span class="girdi"><x-redesign.icon name="key-round" /><input type="password" name="password_confirmation" placeholder="Yeni şifreyi tekrar yaz" minlength="12" required autocomplete="new-password" aria-label="Yeni şifre tekrar"></span>
                <div class="dug-sira"><button class="mavi b" type="submit">Şifreyi güncelle</button></div>
            </form>
        </details>
    </div>

    <div class="alan">
        <div class="et">İki adımlı doğrulama</div>
        @if ($r6IkiAdim)
            <div class="kisa-b ust-yok"><x-redesign.icon name="shield" /><div class="g"><b>Açık</b><span>Girişte şifrenin yanında Authenticator kodu da istenir</span></div></div>
            <details class="ac-kapa" @if ($errors->has('code')) open @endif>
                <summary class="gri">Kapat</summary>
                <form method="POST" action="{{ route('settings.two-factor.disable') }}" class="ic-form">
                    @csrf
                    @method('DELETE')
                    <span class="girdi"><x-redesign.icon name="lock" /><input type="password" name="current_password" placeholder="Şu anki şifren" required autocomplete="current-password" aria-label="Şu anki şifren"></span>
                    <span class="girdi"><x-redesign.icon name="smartphone" /><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" placeholder="Authenticator kodu ya da kurtarma kodu" required aria-label="Doğrulama kodu"></span>
                    <div class="dug-sira"><button class="gri b kirmizi" type="submit">İki adımlı doğrulamayı kapat</button></div>
                </form>
            </details>
        @else
            <div class="kisa-b ust-yok"><x-redesign.icon name="shield" /><div class="g"><b>Kapalı</b><span>Girişte şifrenin yanında Authenticator kodu da istensin</span></div><button class="mavi" type="button" data-modal-btn="two-factor-setup" aria-controls="twoFactorSetupModal">Etkinleştir</button></div>
        @endif
    </div>

    @if ($r6Saglayicilar)
        <div class="alan">
            <div class="et">Sosyal hesaplar</div>
            @foreach ($r6Saglayicilar as $r6Saglayici => $r6SaglayiciAd)
                @php
                    $r6Bagli = $socialAccounts->get($r6Saglayici);
                @endphp
                {{-- "sosyal" sınıfı giriş sayfasındaki buton listesine ait (grid + tam genişlik buton); burada kullanılmaz. --}}
                <div class="kisa-b ust-yok">
                    <x-repost-icon :name="$r6Saglayici" size="24" />
                    <div class="g"><b>{{ $r6SaglayiciAd }}</b><span>{{ $r6Bagli ? (($r6Bagli->provider_email ?: 'Hesap').' ile bağlı') : 'Bağlı değil' }}</span></div>
                    @if ($r6Bagli)
                        <form method="POST" action="{{ route('oauth.unlink', $r6Saglayici) }}">
                            @csrf
                            @method('DELETE')
                            <button class="gri" type="submit">Bağlantıyı kaldır</button>
                        </form>
                    @else
                        <a class="gri" href="{{ route('oauth.link.redirect', $r6Saglayici) }}">Bağla</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>

<section class="kart bolum-k ayar-b">
    <h2>Saat dilimi</h2>
    <p class="acik">Yazıların ve bildirimlerin saatleri buna göre gösterilir.</p>
    <form method="POST" action="{{ route('settings.preferences.update') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="show_adult_content" value="{{ $user->show_adult_content ? 1 : 0 }}">
        <div class="alan">
            <label class="girdi"><x-redesign.icon name="clock" />
                <select name="timezone" aria-label="Saat dilimi">
                    @foreach ($timezones as $r6Dilim)
                        <option value="{{ $r6Dilim }}" @selected(old('timezone', $user->timezone ?: config('app.timezone')) === $r6Dilim)>{{ str_replace('_', ' ', $r6Dilim) }}</option>
                    @endforeach
                </select>
                <x-redesign.icon name="chevron-down" class="ok" />
            </label>
        </div>
        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>

<section class="kart bolum-k ayar-b">
    <h2>İçerik</h2>
    <p class="acik">Kısıtlanmış (18+) yazıların akışta görünüp görünmeyeceğini seç.</p>
    <form method="POST" action="{{ route('settings.preferences.update') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="timezone" value="{{ $user->timezone ?: config('app.timezone') }}">
        <div class="alan">
            <input type="hidden" name="show_adult_content" value="0">
            <label class="anah">
                <div class="g"><b>18+ içeriği göster</b><span>Kısıtlanmış yazılar akışta da görünür</span></div>
                <input type="checkbox" name="show_adult_content" value="1" @checked(old('show_adult_content', $user->show_adult_content))>
                <i class="anahtar"></i>
            </label>
        </div>
        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>

<section class="kart bolum-k ayar-b">
    <h2>Öğreticiler</h2>
    <div class="alan">
        <label class="anah"><div class="g"><b>Öğreticileri göster</b><span>Açıkken her ziyarette, kapalıyken yalnızca ilk ziyarette gösterilir.</span></div><input type="checkbox" id="r6-tutorials-toggle" checked role="switch"><i class="anahtar"></i></label>
        <p class="acik" id="r6-tutorials-status" role="status" hidden></p>
    </div>
</section>
<script>
    (() => {
        const toggle = document.getElementById('r6-tutorials-toggle');
        const status = document.getElementById('r6-tutorials-status');
        const key = 'ografi-tutorials-repeat';
        try { toggle.checked = localStorage.getItem(key) !== '0'; } catch {}
        toggle.addEventListener('change', () => {
            try {
                localStorage.setItem(key, toggle.checked ? '1' : '0');
                status.textContent = 'Tercihin kaydedildi.';
            } catch {
                toggle.checked = !toggle.checked;
                status.textContent = 'Tercih kaydedilemedi. Tarayıcı depolama ayarlarını kontrol et.';
            }
            status.hidden = false;
        });
    })();
</script>

<section class="kart bolum-k ayar-b" data-tab-panel="cookies">
    <h2>Çerezler</h2>
    <p class="acik">Zorunlu çerezler sitenin çalışması için gerekir; ötekileri sen seçersin. Seçimin bu tarayıcıda saklanır.</p>
    <div class="alan">
        <label class="anah"><div class="g"><b>Zorunlu çerezler</b><span>Oturum ve güvenlik için her zaman açık</span></div><input type="checkbox" checked disabled><i class="anahtar"></i></label>
        <label class="anah"><div class="g"><b>Tercih çerezleri</b><span>Tema ve görünüş gibi seçimlerin hatırlanır</span></div><input type="checkbox" data-settings-cookie-category="preferences"><i class="anahtar"></i></label>
        <label class="anah"><div class="g"><b>Analiz çerezleri</b><span>Google Analytics ile site kullanımını ölçer; isteğe bağlıdır</span></div><input type="checkbox" data-settings-cookie-category="analytics"><i class="anahtar"></i></label>
        <label class="anah"><div class="g"><b>Reklam çerezleri</b><span>İlgi alanına göre reklam gösterir</span></div><input type="checkbox" data-settings-cookie-category="marketing"><i class="anahtar"></i></label>
    </div>
    <div class="dug-sira">
        <button class="gri b ilk" type="button" data-settings-cookie-reject>İsteğe bağlıları reddet</button>
        <button class="gri b" type="button" data-settings-cookie-save>Seçimleri kaydet</button>
        <button class="mavi b" type="button" data-settings-cookie-accept>Hepsini kabul et</button>
    </div>
</section>

@unless ($user->is_company)
    <section class="kart bolum-k ayar-b">
        <h2>Hesap doğrulama</h2>
        @if ($user->hasVerifiedBadge())
            <div class="kisa-b"><x-redesign.icon name="badge-check" /><div class="g"><b>Hesabın doğrulandı</b><span>Adının yanında doğrulama rozeti görünür</span></div></div>
        @elseif ($user->verification_status === 'pending')
            <div class="kisa-b"><x-redesign.icon name="clock" /><div class="g"><b>Başvurun inceleniyor</b><span>Sonuç bildirim olarak gelir</span></div>
                <form method="POST" action="{{ route('settings.verification.cancel') }}">@csrf @method('DELETE')<button class="gri" type="submit">Başvuruyu geri çek</button></form>
            </div>
        @else
            <p class="acik">Tanınmış biriysen ya da bir kurumu temsil ediyorsan doğrulama rozeti için başvurabilirsin.</p>
            @if ($user->verification_status === 'rejected')
                <div class="kisa-b"><x-redesign.icon name="circle-alert" /><div class="g"><b>Önceki başvurun kabul edilmedi</b><span>Bilgilerini güncelleyip yeniden başvurabilirsin</span></div></div>
            @endif
            <details class="ac-kapa" @if ($errors->has('verification_reason')) open @endif>
                <summary class="gri">Doğrulama için başvur</summary>
                <form method="POST" action="{{ route('settings.verification.request') }}" class="ic-form">
                    @csrf
                    <textarea class="girdi" name="verification_reason" rows="4" minlength="20" maxlength="2000" required placeholder="Kim olduğunu ve seni doğrulayabileceğimiz bağlantıları yaz (en az 20 karakter)" aria-label="Doğrulama bilgileri">{{ old('verification_reason', $user->verification_reason) }}</textarea>
                    <div class="dug-sira"><button class="mavi b" type="submit">Başvuruyu gönder</button></div>
                </form>
            </details>
        @endif
    </section>
@endunless

<section class="kart bolum-k ayar-b tehlike">
    <h2>Hesabı sil</h2>
    <p class="acik">Hesabın hemen kapanır; kalıcı silme yönetici incelemesinden sonra yapılır. Yazıların ve yorumların da kaldırılır.</p>
    <details class="ac-kapa" @if ($errors->has('current_password') && old('_r6_sil')) open @endif>
        <summary class="gri kirmizi">Hesabımı silmek istiyorum</summary>
        <form method="POST" action="{{ route('settings.account.destroy') }}" class="ic-form" data-confirm="Hesabın kapatılacak. Bu işlem geri alınamaz." data-confirm-title="Hesabın kapatılsın mı?" data-confirm-ok="Hesabı kapat" data-confirm-danger>
            @csrf
            @method('DELETE')
            <input type="hidden" name="_r6_sil" value="1">
            <span class="girdi"><x-redesign.icon name="lock" /><input type="password" name="current_password" placeholder="Şu anki şifren" required autocomplete="current-password" aria-label="Şu anki şifren"></span>
            <div class="dug-sira"><button class="gri b kirmizi" type="submit"><x-redesign.icon name="trash-2" />Hesabımı sil</button></div>
        </form>
    </details>
</section>

@unless ($r6IkiAdim)
    {{-- İki adımlı doğrulama kurulumu: sitenin kendi penceresi ve betiği (settings/_betikler), tasarım 6 görünümünde. --}}
    <div class="modal r6-modal" id="twoFactorSetupModal" data-modal="two-factor-setup" role="dialog" aria-modal="true" aria-labelledby="twoFactorSetupModalLabel" aria-hidden="true">
        <div class="modal-content two-factor-modal" tabindex="-1">
            <button type="button" class="idug modal-close" data-modal-close aria-label="Kapat"><x-redesign.icon name="x" /></button>
            <h2 class="modal-title" id="twoFactorSetupModalLabel">İki adımlı doğrulama</h2>
            <div data-two-factor-step="loading" hidden><p class="acik">Kurulum hazırlanıyor…</p></div>
            <div data-two-factor-step="scan">
                <p class="acik">Authenticator uygulamanı aç ve bu QR kodunu tara.</p>
                <div id="twoFactorQr" class="iki-adim-qr" aria-label="Authenticator QR kodu"></div>
                <button type="button" class="mavi b tam" data-two-factor-next>Devam et</button>
                <p class="ayrac"><span>ya da anahtarı elle gir</span></p>
                <div class="iki-adim-anahtar"><code id="twoFactorSecret">•••• •••• ••••</code><button type="button" class="idug" data-copy-two-factor aria-label="Kurulum anahtarını kopyala"><x-redesign.icon name="copy" /></button></div>
                <p class="ipucu" id="twoFactorAccount"></p>
                <p class="hata-y" id="twoFactorStartError" role="alert" hidden></p>
            </div>
            <div data-two-factor-step="verify" hidden>
                <p class="acik">Uygulamanda görünen 6 haneli kodu yazarak kurulumu bitir.</p>
                <form id="twoFactorVerifyForm" class="ic-form">
                    <label class="girdi"><x-redesign.icon name="smartphone" /><input id="twoFactorCode" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="6 haneli kod" aria-label="6 haneli doğrulama kodu"></label>
                    <p class="hata-y" id="twoFactorError" role="alert" hidden></p>
                    <button class="mavi b tam" type="submit">Doğrula ve aç</button>
                </form>
                <button type="button" class="gri b tam" data-two-factor-back>Geri dön</button>
            </div>
            <div data-two-factor-step="done" hidden>
                <p class="acik">İki adımlı doğrulama açıldı. Kurtarma kodlarını güvenli bir yere kaydet; her biri bir kez kullanılabilir.</p>
                <ul id="twoFactorRecoveryCodes" class="kurtarma"></ul>
                <button type="button" class="mavi b tam" data-two-factor-finish>Tamam</button>
            </div>
        </div>
    </div>
@endunless
