@extends('layouts.app')

{{--
    İletişim (yeni tasarım, tasarım 6'nın iletisim.html'i). Form eskisi gibi: contacts.send'e POST (dosya ekleriyle), aynı alan
    adları, gizli tuzak alanı (company_website), e-posta doğrulama kodu (contacts.code, adlı istek sınırı "contact-code"),
    Cloudflare Turnstile (yapılandırılmışsa) ve hata mesajları. Kod alanı, e-posta adresi girilince görünür, doğrulanınca
    kalkar ve "Doğrulandı" yazısı e-posta kutusunda çıkar; kod istenmeden kapalıdır.
    Kod düğmesinin, gönder düğmesinin ve bekleme süresinin kuralları eski sayfanın betiğindeki gibi.
--}}

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'İletişim')

@if (filled(config('services.turnstile.site_key')))
    @push('head')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif

@push('head')
    <style id="ografi-contacts-skeleton-styles">
        #contact-form[data-contacts-skeleton] {
            --contact-sk-base: #e3e3e3;
            --contact-sk-shine: rgba(255,255,255,.58);
        }
        html[data-theme="dark"] #contact-form[data-contacts-skeleton] {
            --contact-sk-base: #37393c;
            --contact-sk-shine: rgba(255,255,255,.075);
        }
        @keyframes ografi-contacts-shimmer {
            from { background-position: 150% 0; }
            to { background-position: -150% 0; }
        }
        @keyframes ografi-contacts-reveal {
            from { opacity: .8; }
            to { opacity: 1; }
        }

        /* Use the existing form's actual boxes: no duplicate form, fixed card height or layout shift. */
        .ografi-contacts-loading [data-contacts-skeleton] :is(
            h1, .acik, .kisa-b .g > b, .kisa-b .g > span, .kisa-b .cip-d,
            .alan > .et, .girdi:not(textarea), .dosya .onizleme,
            .dosya .bilgi > b, .dosya .bilgi > span, .dosya-sec,
            [data-contact-files], .ipucu, .dug-sira > button
        ) {
            position: relative;
            visibility: hidden;
            pointer-events: none;
        }
        .ografi-contacts-loading [data-contacts-skeleton] :is(
            h1, .acik, .kisa-b .g > b, .kisa-b .g > span, .kisa-b .cip-d,
            .alan > .et, .girdi:not(textarea), .dosya .onizleme,
            .dosya .bilgi > b, .dosya .bilgi > span, .dosya-sec,
            [data-contact-files], .ipucu, .dug-sira > button
        )::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 1;
            visibility: visible;
            pointer-events: none;
            border-radius: inherit;
            background: var(--contact-sk-base) linear-gradient(90deg, transparent 30%, var(--contact-sk-shine) 50%, transparent 70%);
            background-size: 220% 100%;
            animation: ografi-contacts-shimmer 1.7s linear infinite;
        }
        .ografi-contacts-loading [data-contacts-skeleton] :is(
            h1, .acik, .kisa-b .g > b, .kisa-b .g > span, .alan > .et,
            .dosya .bilgi > b, .dosya .bilgi > span, [data-contact-files], .ipucu
        )::after {
            top: 50%;
            bottom: auto;
            right: auto;
            width: 100%;
            max-width: 90%;
            height: 11px;
            transform: translateY(-50%);
            border-radius: 999px;
        }
        .ografi-contacts-loading [data-contacts-skeleton] h1::after { height: 15px; max-width: 245px; }
        .ografi-contacts-loading [data-contacts-skeleton] .acik::after { max-width: 410px; }
        .ografi-contacts-loading [data-contacts-skeleton] .alan > .et::after { max-width: 100px; }
        .ografi-contacts-loading [data-contacts-skeleton] .alan:nth-child(even) > .et::after { max-width: 72px; }
        .ografi-contacts-loading [data-contacts-skeleton] .kisa-b .g > b::after { max-width: 65px; }
        .ografi-contacts-loading [data-contacts-skeleton] .kisa-b .g > span::after { max-width: 250px; }
        .ografi-contacts-loading [data-contacts-skeleton] .kisa-b > svg,
        .ografi-contacts-loading [data-contacts-skeleton] textarea.girdi {
            color: transparent !important;
            fill: transparent;
            stroke: transparent;
            caret-color: transparent;
            pointer-events: none;
            background: var(--contact-sk-base) linear-gradient(90deg, transparent 30%, var(--contact-sk-shine) 50%, transparent 70%);
            background-size: 220% 100%;
            animation: ografi-contacts-shimmer 1.7s linear infinite;
            box-shadow: none;
            outline: none;
        }
        .ografi-contacts-loading [data-contacts-skeleton] .kisa-b > svg { border-radius: 50%; }
        .ografi-contacts-loading [data-contacts-skeleton] textarea.girdi::placeholder { color: transparent; }
        .ografi-contacts-ready [data-contacts-skeleton] {
            animation: ografi-contacts-reveal .18s ease-out both;
        }
        @media (prefers-reduced-motion: reduce) {
            .ografi-contacts-loading [data-contacts-skeleton] *,
            .ografi-contacts-loading [data-contacts-skeleton] *::after,
            .ografi-contacts-ready [data-contacts-skeleton] { animation: none !important; }
        }
    </style>
    <script>
        (() => {
            const root = document.documentElement;
            const loading = 'ografi-contacts-loading';
            const ready = 'ografi-contacts-ready';
            let watchdog;
            const reveal = () => {
                clearTimeout(watchdog);
                if (!root.classList.contains(loading)) return;
                root.classList.remove(loading);
                root.classList.add(ready);
                setTimeout(() => root.classList.remove(ready), 220);
            };
            root.classList.add(loading);
            watchdog = setTimeout(reveal, 3000);
            // Do not wait for Cloudflare, email verification, or user interaction.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', reveal, {once:true});
            } else {
                reveal();
            }
            window.addEventListener('pageshow', reveal);
            document.addEventListener('focusin', event => {
                if (event.target.closest?.('[data-contacts-skeleton]')) reveal();
            });
        })();
    </script>
@endpush

@section('content')
    @php
        $r6Ben = auth()->user();
        $r6Birim = old('recipient', request('recipient'));
        $r6Birimler = [
            'support' => 'Teknik destek',
            'editorial' => 'Editör ekibi',
            'marketing' => 'Pazarlama',
            'partnerships' => 'İş birlikleri',
            'bug' => 'Hata bildirimi',
            'suggestion' => 'Görüş ve öneri',
        ];
    @endphp
    <form id="contact-form" class="kart bolum-k iletisim-k" data-contacts-skeleton action="{{ route('contacts.send') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div hidden aria-hidden="true">
            <label for="contact-company-website">Bu alanı boş bırakın</label>
            <input id="contact-company-website" name="company_website" type="text" tabindex="-1" autocomplete="off" value="">
        </div>
        <h1>Destek ekibiyle iletişim</h1>
        <p class="acik">Sorunu ya da önerini yaz, ekibimiz e-posta ile dönüş yapsın.</p>
        @error('contact_security')
            <div data-ografi-toast-flash="error" class="durum-m hata" role="alert"><x-redesign.icon name="circle-alert" />{{ $message }}</div>
        @enderror

        @if ($r6Ben)
            <div class="kisa-b">
                <x-redesign.icon name="user-round" />
                <div class="g"><b>Hesabın</b><span>{{ $r6Ben->displayName() }} · {{ $r6Ben->email }}</span></div>
                <span class="cip-d yesil"><x-redesign.icon name="check" />Giriş yapıldı</span>
            </div>
        @else
            <div class="iki">
                <div class="alan">
                    <label class="et" for="contact-name">Adın</label>
                    <span @class(['girdi', 'hata' => $errors->has('name')])><input id="contact-name" name="name" type="text" value="{{ old('name') }}" maxlength="35" autocomplete="name" placeholder="Adın" required></span>
                    @error('name')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                </div>
                <div class="alan">
                    <label class="et" for="contact-email">E-posta adresin</label>
                    <span @class(['girdi', 'hata' => $errors->has('email')])><input id="contact-email" name="email" type="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" placeholder="E-posta adresin" required>@if ($contactRequiresCode)<span id="contact-verified-mark" style="color:#16a34a;font-size:13px;font-weight:600;white-space:nowrap" hidden>✓ Doğrulandı</span>@endif</span>
                    @error('email')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                </div>
            </div>
        @endif

        @if ($contactRequiresCode)
        <div class="alan" id="contact-code-box" @if (! $r6Ben && blank(old('email')) && ! $errors->has('verification_code')) hidden @endif>
            <label class="et" for="contact-code">E-posta doğrulama kodu</label>
            <span @class(['girdi', 'kod-a', 'hata' => $errors->has('verification_code')]) id="contact-code-field">
                <input id="contact-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="6 haneli doğrulama kodu" aria-describedby="contact-code-status" @if (! $contactCodePending) disabled @endif>
                <button id="contact-send-code" class="sag-y" type="button" data-url="{{ route('contacts.code') }}" aria-label="E-postayı doğrula" title="E-postayı doğrula">{{ $contactCodePending ? 'Tekrar gönder' : 'Kodu gönder' }}</button>
                <button id="contact-verify-code" type="button" class="sag-y" data-url="{{ route('contacts.code.verify') }}" style="color:var(--color-primary,#0866ff);font-weight:600;white-space:nowrap" hidden>Doğrula</button>@if ($r6Ben)<span id="contact-verified-mark" style="color:#16a34a;font-size:13px;font-weight:600;white-space:nowrap" hidden>✓ Doğrulandı</span>@endif
            </span>
            <p id="contact-code-status" class="ipucu" role="status" aria-live="polite">{{ $contactCodePending ? 'E-postana gelen doğrulama kodunu gir.' : 'Mesaj göndermeden önce e-posta adresini doğrula.' }}</p>
            @error('verification_code')<p data-ografi-toast-flash="error" class="hata-m" role="alert"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
        </div>
        <noscript><p class="hata-m">E-posta doğrulaması için JavaScript etkin olmalıdır.</p></noscript>
        @endif

        <div class="alan">
            <label class="et" for="contact-sub">Konu</label>
            <span @class(['girdi', 'hata' => $errors->has('subject')])><input id="contact-sub" name="subject" type="text" value="{{ old('subject', request('subject')) }}" maxlength="45" placeholder="Konu" required></span>
            @error('subject')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
        </div>

        <div class="alan">
            <label class="et" for="contact-recipient">İlgili birim</label>
            <span @class(['girdi', 'hata' => $errors->has('recipient')])>
                <select id="contact-recipient" name="recipient" required>
                    <option value="" disabled @selected($r6Birim === null)>Bir birim seç</option>
                    @foreach ($r6Birimler as $r6Deger => $r6Ad)
                        <option value="{{ $r6Deger }}" @selected($r6Birim === $r6Deger)>{{ $r6Ad }}</option>
                    @endforeach
                </select>
                <x-redesign.icon name="chevron-down" class="ok" />
            </span>
            @error('recipient')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
        </div>

        <div class="alan">
            <label class="et" for="contact-message">Mesajın</label>
            <textarea @class(['girdi', 'hata' => $errors->has('message')]) id="contact-message" name="message" rows="6" maxlength="10000" placeholder="Mesajını yaz..." required>{{ old('message') }}</textarea>
            @error('message')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
        </div>

        <div class="alan">
            <div class="et">Görsel ekleri<small>isteğe bağlı</small></div>
            <div class="dosya">
                <span class="onizleme"><x-redesign.icon name="image-plus" /></span>
                <div class="bilgi">
                    <b>Ekran görüntüsü veya fotoğraf</b>
                    <span>En fazla 5 dosya, her biri 2 MB · JPG, JPEG, PNG</span>
                    <div class="secs">
                        <label class="gri dosya-sec"><x-redesign.icon name="upload" />Dosya seç<input id="contact-attachments" class="form-attachments" name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-label="Görsel ekleri (JPG, JPEG, PNG; en fazla 5 dosya, her biri 2 MB)"></label>
                        <span data-contact-files aria-live="polite">Henüz dosya seçilmedi</span>
                    </div>
                </div>
            </div>
            @error('attachments')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            @error('attachments.*')<p data-ografi-toast-flash="error" class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
        </div>

        @if (filled(config('services.turnstile.site_key')))
            <div class="alan">
                <div class="et">Güvenlik doğrulaması</div>
                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="contact" data-theme="auto" data-size="flexible" data-language="tr" data-refresh-expired="auto"></div>
                <noscript><p class="hata-m">Güvenlik doğrulaması için JavaScript etkin olmalıdır.</p></noscript>
            </div>
        @endif

        <div class="dug-sira">
            <button id="contact-submit" class="mavi b" name="send_btn" type="submit" @disabled($contactRequiresCode)><x-redesign.icon name="send" />Mesajı gönder</button>
        </div>
        @if (blank($supportEmail))
            <p class="ipucu iletisim-not">Destek e-posta bildirimi yapılandırılmamış. Mesajın yönetim paneline kaydedilir.</p>
        @endif
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            // Eski sayfanın betiği; yeni tasarımda kod alanı e-posta girilince görünür, kod istenmeden kapalı durur.
            const form = document.getElementById('contact-form');
            const email = document.getElementById('contact-email');
            const code = document.getElementById('contact-code');
            const codeField = document.getElementById('contact-code-field');
            const send = document.getElementById('contact-send-code');
            const submit = document.getElementById('contact-submit');
            const status = document.getElementById('contact-code-status');
            const files = document.getElementById('contact-attachments');
            const fileNames = form?.querySelector('[data-contact-files]');
            if (files && fileNames) {
                files.addEventListener('change', () => {
                    const list = Array.from(files.files || []);
                    fileNames.textContent = !list.length ? 'Henüz dosya seçilmedi'
                        : (list.length === 1 ? list[0].name : list.length + ' dosya: ' + list.map(file => file.name).join(', '));
                });
            }
            if (!form || !submit) return;
            const attachmentInput = document.getElementById('contact-attachments');
            attachmentInput?.addEventListener('change', () => {
                const selected = Array.from(attachmentInput.files || []);
                const invalid = selected.some(file => !/\.(jpe?g|png)$/i.test(file.name) || (file.type && !['image/jpeg','image/png'].includes(file.type)));
                if (!invalid) return;
                attachmentInput.value = '';
                const names = form.querySelector('[data-contact-files]');
                if (names) names.textContent = 'Henüz dosya seçilmedi';
                const message = 'Yalnızca JPG, JPEG ve PNG görselleri yükleyebilirsin.';
                if (window.ografiToast?.error) window.ografiToast.error(message);
                else window.alert(message);
            });

            if (!code || !codeField || !send || !status) return;
            const verify = document.getElementById('contact-verify-code');
            const verifiedMark = document.getElementById('contact-verified-mark');
            if (!verify || !verifiedMark) return;
            let verified = @json($contactEmailVerified ?? false);
            let codeRequested = !code.disabled;
            const setCodeRequested = (value) => {
                codeRequested = value;
                codeField.classList.toggle('kapali', !value);
                code.disabled = !value || verified;
                code.required = false;
                if (!value) code.value = '';
            };

            let busy = false;
            let cooldownUntil = 0;
            let cooldownTimer;
            const validateEmail = () => {
                if (!email) return;
                const blocked = /@(?:[a-z0-9-]+\.)*ografi\.com\.?$/i.test(email.value.trim());
                email.setCustomValidity(blocked ? 'Ografi alan adına ait e-posta adresleri bu formda kullanılamaz. Başka bir e-posta adresi kullan.' : '');
            };
            const codeBox = document.getElementById('contact-code-box');
            const sync = () => {
                // Giriş yapmış üyede e-posta alanı yoktur; kutu hep açık kalır.
                if (codeBox && email) codeBox.hidden = verified || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim());
                const seconds = Math.max(0, Math.ceil((cooldownUntil - Date.now()) / 1000));
                const canVerify = !verified && codeRequested && /^[0-9]{6}$/.test(code.value);
                send.hidden = verified || canVerify;
                send.disabled = busy || seconds > 0 || verified;
                verify.hidden = !canVerify;
                verify.disabled = busy;
                verify.textContent = busy && canVerify ? 'Doğrulanıyor…' : 'Doğrula';
                verifiedMark.hidden = !verified;
                code.disabled = verified || !codeRequested || busy;
                if (verified) code.placeholder = 'E-posta doğrulandı';
                else code.placeholder = '6 haneli doğrulama kodu';
                const sendLabel = busy ? 'Gönderiliyor…' : (seconds ? seconds + ' saniye sonra tekrar kod gönder' : (codeRequested ? 'Tekrar kod gönder' : 'E-postayı doğrula'));
                send.setAttribute('aria-label', sendLabel);
                send.title = sendLabel;
                send.textContent = busy ? 'Gönderiliyor…' : (seconds ? seconds + ' sn' : (codeRequested ? 'Tekrar gönder' : 'Kodu gönder'));
                submit.disabled = busy || !verified;
                if (seconds && !cooldownTimer) cooldownTimer = setInterval(sync, 1000);
                if (!seconds && cooldownTimer) {
                    clearInterval(cooldownTimer);
                    cooldownTimer = undefined;
                }
            };
            const show = (message, error = false) => {
                if (error && window.ografiToast?.error) {
                    window.ografiToast.error(message);
                    return;
                }
                status.textContent = message;
                status.classList.toggle('hata', error);
            };

            setCodeRequested(codeRequested);
            email?.addEventListener('invalid', event => {
                if (!window.ografiToast?.error) return;
                event.preventDefault();
                window.ografiToast.error(email.validationMessage);
                email.focus({preventScroll:true});
            });
            email?.addEventListener('input', () => {
                validateEmail();
                verified = false;
                setCodeRequested(false);
                show('Yeni e-posta adresin için kod iste.');
                sync();
            });
            code.addEventListener('input', () => {
                code.value = code.value.replace(/[^0-9]/g, '').slice(0, 6);
                sync();
            });
            verify.addEventListener('click', async () => {
                if (busy || verified || !/^[0-9]{6}$/.test(code.value)) return;
                validateEmail();
                if (email && !email.reportValidity()) return;
                const requestedEmail = email?.value.trim();
                const data = new FormData();
                data.set('_token', form.querySelector('[name="_token"]').value);
                data.set('company_website', form.querySelector('[name="company_website"]').value);
                data.set('verification_code', code.value);
                if (email) data.set('email', requestedEmail);
                busy = true;
                sync();
                try {
                    const response = await fetch(verify.dataset.url, {
                        method:'POST', body:data, credentials:'same-origin',
                        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || payload.verified !== true) {
                        show(Object.values(payload.errors || {}).flat()[0] || 'Kod doğrulanamadı. Tekrar dene.', true);
                        code.value = '';
                        return;
                    }
                    if (email && email.value.trim() !== requestedEmail) return;
                    verified = true;
                    cooldownUntil = 0;
                    setCodeRequested(true);
                    code.value = '';
                    show('E-posta adresin doğrulandı.');
                    window.ografiToast?.success('E-posta adresin doğrulandı.');
                } catch {
                    show('Bağlantı hatası. Lütfen tekrar dene.', true);
                } finally {
                    busy = false;
                    sync();
                }
            });
            code.addEventListener('keydown', event => {
                if (event.key === 'Enter' && !verified) {
                    event.preventDefault();
                    if (!verify.hidden && !verify.disabled) verify.click();
                }
            });
            send.addEventListener('click', async () => {
                validateEmail();
                if (email && !email.reportValidity()) return;
                const requestedEmail = email?.value.trim();
                const widget = form.querySelector('.cf-turnstile');
                const token = form.querySelector('[name="cf-turnstile-response"]')?.value || '';
                if (widget && !token) {
                    show('Önce sayfadaki güvenlik doğrulamasını tamamla.', true);
                    widget.scrollIntoView({block: 'nearest'});
                    return;
                }

                const data = new FormData();
                data.set('_token', form.querySelector('[name="_token"]').value);
                data.set('company_website', form.querySelector('[name="company_website"]').value);
                if (email) data.set('email', requestedEmail);
                if (token) data.set('cf-turnstile-response', token);
                busy = true;
                sync();
                try {
                    const response = await fetch(send.dataset.url, {
                        method: 'POST', body: data, credentials: 'same-origin',
                        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        if (response.status === 429) cooldownUntil = Date.now() + 60000;
                        const message = Object.values(payload.errors || {}).flat()[0]
                            || (response.status === 419 ? 'Oturum süren doldu. Sayfayı yenile.' : 'Kod gönderilemedi. Lütfen tekrar dene.');
                        show(message, true);
                        return;
                    }
                    cooldownUntil = Date.now() + 60000;
                    code.value = '';
                    if (email && email.value.trim() !== requestedEmail) {
                        setCodeRequested(false);
                        show('E-posta adresi değişti. Yeni adres için kod iste.', true);
                    } else {
                        setCodeRequested(true);
                        show('Kod gönderildi. Gelen kutunu ve spam klasörünü kontrol et.');
                        code.focus();
                    }
                } catch {
                    show('Bağlantı hatası. Lütfen tekrar dene.', true);
                } finally {
                    // Turnstile jetonları tek kullanımlık; son gönderim için yenisi alınır.
                    if (widget && window.turnstile) {
                        try { window.turnstile.reset(); } catch {}
                    }
                    busy = false;
                    sync();
                }
            });
            if (verified) {
                setCodeRequested(true);
                show('E-posta adresin doğrulandı.');
            }
            validateEmail();
            sync();
        })();
    </script>
@endpush
