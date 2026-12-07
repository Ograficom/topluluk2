@extends('layouts.app')

@section('title', 'İletişim')

@section('content')
    <form id="contact-form" action="{{ route('contacts.send') }}" method="POST" enctype="multipart/form-data" class="card card-body">
        @csrf
        <div hidden aria-hidden="true">
            <label for="contact-company-website">Bu alanı boş bırakın</label>
            <input id="contact-company-website" name="company_website" type="text" tabindex="-1" autocomplete="off" value="">
        </div>
        @error('contact_security')<p data-ografi-toast-flash="error" class="small color-red" role="alert">{{ $message }}</p>@enderror
        <h1 class="h3">Destek ekibiyle iletişim</h1>
        <ul class="feedback__list">
            @auth
                <li>
                    <div style="display:flex;align-items:center;gap:13px;padding:13px 15px;border:0;border-radius:14px;background:var(--body-bg);">
                        <img src="{{ auth()->user()->avatarUrl() }}" alt="" width="46" height="46" style="width:46px;height:46px;flex:0 0 46px;object-fit:cover;border-radius:50%;">
                        <div style="min-width:0;display:flex;flex-direction:column;gap:2px;">
                            <strong style="font-size:.95rem;line-height:1.35;color:var(--title-color);">{{ auth()->user()->displayName() }}</strong>
                            <span style="font-size:.8rem;color:var(--color-gray);overflow-wrap:anywhere;">{{ auth()->user()->email }}</span>
                        </div>
                        <span aria-hidden="true" style="margin-left:auto;color:var(--color-primary);font-size:.8rem;font-weight:600;">Hesabın</span>
                        @if ($contactRequiresCode)
                        <button id="contact-send-code" class="btn btn-secondary" type="button" data-url="{{ route('contacts.code') }}" aria-label="E-postayı doğrula" title="E-postayı doğrula" style="display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;min-width:34px;min-height:34px;padding:0;border:0;border-radius:8px;background:transparent;color:var(--color-primary);flex:0 0 34px;">
                            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 7 17"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/></svg>
                        </button>
                        @endif
                    </div>
                </li>
            @else
                <li class="form-group">
                    <label class="visually-hidden" for="contact-name">Adın</label>
                    <input id="contact-name" name="name" type="text" value="{{ old('name') }}" maxlength="35" autocomplete="name" placeholder="Adın" required>
                    @error('name')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
                </li>
                <li class="form-group">
                    <label class="visually-hidden" for="contact-email">E-posta adresin</label>
                    <div style="position:relative;width:100%;">
                        <input id="contact-email" name="email" type="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" placeholder="E-posta adresin" style="width:100%;padding-right:48px;" required>
                        <div style="position:absolute;right:6px;top:50%;transform:translateY(-50%);display:flex;align-items:center;">
                            <button id="contact-send-code" class="btn btn-secondary" type="button" data-url="{{ route('contacts.code') }}" aria-label="E-postayı doğrula" title="E-postayı doğrula" style="display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;min-width:34px;min-height:34px;padding:0;border:0;border-radius:8px;background:transparent;color:var(--color-primary);flex:0 0 34px;">
                            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 7 17"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/></svg>
                        </button>
                        </div>
                    </div>
                    @error('email')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
                </li>
            @endauth
            @if ($contactRequiresCode)
            <li class="form-group">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <div id="contact-code-field" style="flex:1;min-width:140px;{{ ($contactCodePending || $contactEmailVerified) ? '' : 'display:none;' }}" @if (! $contactCodePending && ! $contactEmailVerified) hidden @endif>
                        <label class="visually-hidden" for="contact-code">E-posta doğrulama kodu</label>
                        <input id="contact-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="6 haneli doğrulama kodu" @if (! $contactCodePending) disabled @endif>
                        <button id="contact-verify-code" type="button" class="btn btn-secondary" data-url="{{ route('contacts.code.verify') }}" style="color:var(--color-primary,#0866ff);font-weight:600;white-space:nowrap" hidden>Doğrula</button><span id="contact-verified-mark" style="color:#16a34a;font-size:13px;font-weight:600;white-space:nowrap" hidden>✓ Doğrulandı</span>
                    </div>
                </div>
                <p id="contact-code-status" class="small color-gray" role="status" aria-live="polite">{{ $contactCodePending ? 'E-postana gelen doğrulama kodunu gir.' : 'Mesaj göndermeden önce e-posta adresini doğrula.' }}</p>
                @error('verification_code')<span data-ografi-toast-flash="error" class="small color-red" role="alert">{{ $message }}</span>@enderror
                <noscript><p class="small color-red">E-posta doğrulaması için JavaScript etkin olmalıdır.</p></noscript>
            </li>
            @endif
            <li class="form-group">
                <label class="visually-hidden" for="contact-sub">Konu</label>
                <input id="contact-sub" name="subject" type="text" value="{{ old('subject', request('subject')) }}" maxlength="45" placeholder="Konu" required>
                @error('subject')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
            </li>
            <li class="form-group">
                <label class="visually-hidden" for="contact-recipient">İlgili birim</label>
                <select id="contact-recipient" name="recipient" required>
                    <option value="" disabled @selected(old('recipient', request('recipient')) === null)>Bir birim seç</option>
                    <option value="support" @selected(old('recipient', request('recipient')) === 'support')>Teknik destek</option>
                    <option value="editorial" @selected(old('recipient', request('recipient')) === 'editorial')>Editör ekibi</option>
                    <option value="marketing" @selected(old('recipient', request('recipient')) === 'marketing')>Pazarlama</option>
                    <option value="partnerships" @selected(old('recipient', request('recipient')) === 'partnerships')>İş birlikleri</option>
                    <option value="bug" @selected(old('recipient', request('recipient')) === 'bug')>Hata bildirimi</option>
                    <option value="suggestion" @selected(old('recipient', request('recipient')) === 'suggestion')>Görüş ve öneri</option>
                </select>
                @error('recipient')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
            </li>
            <li class="form-group">
                <label class="visually-hidden" for="contact-message">Mesajın</label>
                <textarea id="contact-message" name="message" rows="8" maxlength="10000" placeholder="Mesajını yaz..." required>{{ old('message') }}</textarea>
                @error('message')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
            </li>
            <li class="form-group">
                <label class="small color-gray" for="contact-attachments">Görsel ekleri (JPG, JPEG, PNG; en fazla 5 dosya, her biri 2 MB)</label>
                <input id="contact-attachments" class="form-attachments" name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                @error('attachments')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
                @error('attachments.*')<span data-ografi-toast-flash="error" class="small color-red">{{ $message }}</span>@enderror
            </li>
            @if (filled(config('services.turnstile.site_key')))
                <li class="form-group">
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="contact" data-theme="auto" data-size="flexible" data-language="tr" data-refresh-expired="auto"></div>
                    <noscript><p class="small color-red">Güvenlik doğrulaması için JavaScript etkin olmalıdır.</p></noscript>
                </li>
            @endif
            <li>
                <button id="contact-submit" class="btn btn-primary" name="send_btn" type="submit" @disabled($contactRequiresCode)>Mesajı gönder</button>
            </li>
        </ul>
        @if (blank($supportEmail))
            <p class="small color-gray">Destek e-posta bildirimi yapılandırılmamış. Mesajın yönetim paneline kaydedilir.</p>
        @endif
    </form>
@endsection

@if (filled(config('services.turnstile.site_key')))
    @push('head')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('contact-form');
            const email = document.getElementById('contact-email');
            const code = document.getElementById('contact-code');
            const codeField = document.getElementById('contact-code-field');
            const send = document.getElementById('contact-send-code');
            const submit = document.getElementById('contact-submit');
            const status = document.getElementById('contact-code-status');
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
            let codeRequested = !codeField.hidden;
            const setCodeRequested = (value) => {
                codeRequested = value;
                codeField.hidden = !value;
                codeField.style.display = value ? '' : 'none';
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
            const sync = () => {
                const seconds = Math.max(0, Math.ceil((cooldownUntil - Date.now()) / 1000));
                const canVerify = !verified && codeRequested && /^[0-9]{6}$/.test(code.value);
                send.hidden = verified;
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
                send.style.opacity = send.disabled ? '.45' : '1';
                send.style.cursor = send.disabled ? 'not-allowed' : 'pointer';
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
                status.classList.toggle('color-red', error);
                status.classList.toggle('color-gray', !error);
            };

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
                    // Turnstile tokens are single-use; obtain a fresh token for final submission.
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
