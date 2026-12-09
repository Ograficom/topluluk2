{{-- Ayarların betikleri. İlki yeni tasarımın kendisi; ötekiler sitenin eski ayarlar sayfasından (settings/index.blade.php)
     olduğu gibi alındı: iki adımlı doğrulama kurulumu, çerez tercihleri, tarayıcı bildirimleri. Oradakiler değişirse
     burası da değişmeli. --}}
<script>
(() => {
    // Profil fotoğrafı: seçilen dosyanın adı ve önizlemesi
    document.querySelectorAll('[data-r6-dosya]').forEach(input => input.addEventListener('change', () => {
        const file = input.files?.[0];
        const name = input.closest('.secs')?.querySelector('[data-r6-dosya-ad]');
        if (name) name.textContent = file ? file.name : 'Dosya seçilmedi';
        const preview = input.closest('.dosya')?.querySelector('[data-r6-onizleme]');
        if (file && preview && file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.alt = '';
            img.src = URL.createObjectURL(file);
            preview.replaceChildren(img);
        }
    }));

    // Bildirimler: Sitede / E-posta / Tarayıcı sekmeleri (hepsi aynı formda kalır)
    document.addEventListener('click', event => {
        const tab = event.target.closest('[data-r6-bsekme]');
        if (!tab) return;
        event.preventDefault();
        const key = tab.dataset.r6Bsekme;
        document.querySelectorAll('[data-r6-bsekme]').forEach(t => {
            const on = t === tab;
            t.classList.toggle('aktif', on);
            t.setAttribute('aria-selected', String(on));
        });
        document.querySelectorAll('[data-r6-bpanel]').forEach(p => { p.hidden = p.dataset.r6Bpanel !== key; });
    });

    // Tasarım: kaydetmeden önce sayfada dene
    const form = document.querySelector('[data-r6-gorunus-form]');
    if (form) {
        const root = document.documentElement;
        const dark = () => root.dataset.theme === 'dark';
        const applyAccent = () => {
            const input = form.querySelector('input[name="accent"]:checked');
            if (!input) return;
            root.style.setProperty('--accent', dark() ? input.dataset.koyu : input.dataset.acik);
            root.style.setProperty('--tab-aktif', dark() ? input.dataset.koyu : input.dataset.acik);
        };
        const customPicker = form.querySelector('#r6CustomColor');
        const customRadio = form.querySelector('[data-custom-accent]');
        if (customPicker && customRadio && !customRadio.disabled) {
            const syncCustom = () => {
                const color = customPicker.value.toUpperCase();
                if (!/^#[0-9A-F]{6}$/.test(color)) return;
                customRadio.value = color;
                customRadio.dataset.acik = color;
                customRadio.dataset.koyu = color;
                customRadio.checked = true;
                const swatch = form.querySelector('.r6-custom-swatch');
                if (swatch) {
                    swatch.style.setProperty('--r-acik', color);
                    swatch.style.setProperty('--r-koyu', color);
                }
                const output = form.querySelector('#r6CustomColorValue');
                if (output) output.textContent = color;
                applyAccent();
            };
            customPicker.addEventListener('input', syncCustom);
            customPicker.addEventListener('change', syncCustom);
        }
        form.addEventListener('change', event => {
            if (event.target.name === 'theme') {
                const value = event.target.value === 'system'
                    ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                    : event.target.value;
                root.dataset.theme = value;
                root.dataset.bsTheme = value;
                root.style.colorScheme = value;
                applyAccent();
            }
            if (event.target.name === 'accent') applyAccent();
        });
    }

    // Kopyala düğmeleri (ödeme kodu, IBAN)
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-r6-kopyala]');
        if (!button) return;
        const value = button.parentElement.querySelector('[data-r6-kopya-deger]')?.textContent.trim();
        if (!value) return;
        try {
            await navigator.clipboard.writeText(value.replace(/\s+/g, ' '));
            button.setAttribute('aria-label', 'Kopyalandı');
            button.classList.add('tamam');
            setTimeout(() => button.classList.remove('tamam'), 1500);
        } catch (error) { /* izin yok */ }
    });
})();
</script>
@if ($r6Bolum === 'genel')
    @unless (auth()->user()?->two_factor_confirmed_at)
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" referrerpolicy="no-referrer"></script>
        <script>
(() => {
    const modal = document.getElementById('twoFactorSetupModal');
    if (!modal || modal.dataset.flowReady) return;
    modal.dataset.flowReady = 'true';

    const startUrl = @json(route('settings.two-factor.start'));
    const confirmUrl = @json(route('settings.two-factor.confirm'));
    const csrf = @json(csrf_token());
    const secretEl = document.getElementById('twoFactorSecret');
    const qrEl = document.getElementById('twoFactorQr');
    const errorEl = document.getElementById('twoFactorError');
    const startErrorEl = document.getElementById('twoFactorStartError');
    let secret = '';

    function showStep(name) {
        modal.querySelectorAll('[data-two-factor-step]').forEach((step) => {
            step.hidden = step.dataset.twoFactorStep !== name;
        });
        modal.querySelector('.modal-content')?.focus();
    }

    async function requestJson(url, body = null) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body ? JSON.stringify(body) : '{}'
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || 'İşlem tamamlanamadı. Tekrar deneyin.');
        return data;
    }

    modal.addEventListener('modal:open', async () => {
        showStep('loading');
        startErrorEl.hidden = true;
        errorEl.hidden = true;
        try {
            const data = await requestJson(startUrl);
            secret = data.secret;
            secretEl.textContent = secret;
            document.getElementById('twoFactorAccount').textContent = data.account;
            qrEl.innerHTML = '';
            if (window.QRCode) {
                new QRCode(qrEl, { text: data.otpauth_url, width: 180, height: 180, correctLevel: QRCode.CorrectLevel.M });
            } else {
                qrEl.textContent = 'QR kodu yüklenemedi. Manuel anahtarı kullanabilirsiniz.';
            }
            showStep('scan');
        } catch (error) {
            showStep('scan');
            startErrorEl.hidden = false;
            startErrorEl.textContent = error.message;
        }
    });

    modal.querySelector('[data-two-factor-next]')?.addEventListener('click', () => {
        errorEl.hidden = true;
        showStep('verify');
        document.getElementById('twoFactorCode').focus();
    });

    modal.querySelector('[data-two-factor-back]')?.addEventListener('click', () => showStep('scan'));

    modal.querySelector('[data-copy-two-factor]')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(secret);
            const button = modal.querySelector('[data-copy-two-factor]');
            button.setAttribute('aria-label', 'Kopyalandı');
        } catch {
            secretEl.focus?.();
        }
    });

    document.getElementById('twoFactorVerifyForm')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        errorEl.hidden = true;
        const code = document.getElementById('twoFactorCode').value.trim();
        const submit = event.currentTarget.querySelector('[type="submit"]');
        submit.disabled = true;
        try {
            const data = await requestJson(confirmUrl, { code });
            const list = document.getElementById('twoFactorRecoveryCodes');
            list.innerHTML = '';
            data.recovery_codes.forEach((code) => {
                const item = document.createElement('li');
                const value = document.createElement('code');
                value.textContent = code;
                item.append(value);
                list.append(item);
            });
            showStep('done');
        } catch (error) {
            errorEl.hidden = false;
            errorEl.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });

    modal.querySelector('[data-two-factor-finish]')?.addEventListener('click', () => window.location.reload());
})();
        </script>
    @endunless
    <script>
(() => {
    const panel = document.querySelector('[data-tab-panel="cookies"]');
    if (!panel) return;

    const keys = ['preferences', 'analytics', 'marketing'];
    const storageKey = 'ografi_cookie_consent_v2';
    const root = document.querySelector('[data-cookie-consent]');

    const readConsent = () => {
        try {
            const value = JSON.parse(localStorage.getItem(storageKey) || 'null');
            return value && value.version === 2 && value.categories && Number.isFinite(Date.parse(value.updatedAt)) && Date.now() >= Date.parse(value.updatedAt) && Date.now() - Date.parse(value.updatedAt) < 15552000000 ? value : null;
        } catch {
            return null;
        }
    };

    const syncFromStorage = () => {
        const consent = readConsent();
        keys.forEach((key) => {
            const input = panel.querySelector('[data-settings-cookie-category="' + key + '"]');
            if (input) input.checked = Boolean(consent?.categories?.[key]);
        });
    };

    const saveThroughConsentManager = (mode) => {
        if (!root) return;
        if (mode === 'accept') {
            root.querySelector('[data-cookie-accept]')?.click();
            syncFromStorage();
            return;
        }
        if (mode === 'reject') {
            root.querySelector('[data-cookie-reject]')?.click();
            syncFromStorage();
            return;
        }

        keys.forEach((key) => {
            const source = panel.querySelector('[data-settings-cookie-category="' + key + '"]');
            const target = root.querySelector('[data-cookie-category="' + key + '"]');
            if (source && target) target.checked = source.checked;
        });
        root.querySelector('[data-cookie-save]')?.click();
        syncFromStorage();
    };

    panel.querySelector('[data-settings-cookie-save]')?.addEventListener('click', () => saveThroughConsentManager('save'));
    panel.querySelector('[data-settings-cookie-accept]')?.addEventListener('click', () => saveThroughConsentManager('accept'));
    panel.querySelector('[data-settings-cookie-reject]')?.addEventListener('click', () => saveThroughConsentManager('reject'));

    syncFromStorage();
    window.addEventListener('storage', syncFromStorage);
    window.addEventListener('ografi:cookie-consent-updated', syncFromStorage);
})();
    </script>
@endif
@if ($r6Bolum === 'bildirimler')
    <script>
(() => {
    const button = document.querySelector('[data-enable-browser-notifications]');
    const status = document.querySelector('[data-browser-notification-status]');
    if (!button || !status) return;

    const publicKey = button.dataset.vapidPublicKey || '';
    const subscriptionUrl = button.dataset.subscriptionUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const decodeVapidKey = (value) => {
        const padding = '='.repeat((4 - value.length % 4) % 4);
        const base64 = (value + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = atob(base64);
        return Uint8Array.from(raw, (character) => character.charCodeAt(0));
    };

    let noticeTimer;
    const showStatus = (message) => {
        clearTimeout(noticeTimer);
        status.hidden = true;
        if (!message) return;
        let popup = document.getElementById('r6PermissionNotice');
        if (!popup) {
            popup = document.createElement('div');
            popup.id = 'r6PermissionNotice';
            popup.setAttribute('role', 'alert');
            Object.assign(popup.style, {position:'fixed',top:'76px',right:'16px',width:'min(360px, calc(100vw - 32px))',boxSizing:'border-box',zIndex:'10000',display:'flex',alignItems:'flex-start',gap:'12px',padding:'16px',borderRadius:'16px',background:'var(--paper, #fff)',color:'var(--ink, #222)',border:'1px solid var(--line, #e5e7eb)',boxShadow:'0 8px 30px rgba(0,0,0,.15)'});
            const icon = document.createElement('span');
            icon.style.cssText = 'flex:none;color:#d97706;display:grid;place-items:center;width:32px;height:32px;background:rgba(217,119,6,.1);border-radius:50%';
            icon.innerHTML = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>';
            const body = document.createElement('div');
            body.style.cssText = 'flex:1;min-width:0;font-size:13px;line-height:1.5';
            const title = document.createElement('strong');
            title.textContent = 'Bildirim izni';
            title.style.cssText = 'display:block;font-size:14px;margin-bottom:3px';
            const detail = document.createElement('div');
            detail.dataset.permissionMessage = 'true';
            body.append(title, detail);
            const close = document.createElement('button');
            close.type = 'button';
            close.setAttribute('aria-label','Kapat');
            close.textContent = '×';
            close.style.cssText = 'border:0;background:transparent;color:inherit;font-size:22px;line-height:24px;padding:0 4px;cursor:pointer;flex:none';
            close.addEventListener('click', () => { clearTimeout(noticeTimer); popup.remove(); });
            popup.append(icon, body, close);
            document.body.append(popup);
        }
        popup.querySelector('[data-permission-message]').textContent = message;
        noticeTimer = setTimeout(() => popup.remove(), 6500);
    };
    const refresh = () => {
        const supported = 'Notification' in window && 'serviceWorker' in navigator && 'PushManager' in window;
        const permission = supported ? Notification.permission : 'unsupported';
        const granted = permission === 'granted';
        button.style.color = granted ? '#16803c' : 'var(--muted,#666)';
        button.style.background = granted ? 'rgba(22,128,60,.12)' : 'var(--chip,#f1f1f1)';
        button.querySelector('[data-permission-shackle]')?.setAttribute('d', granted ? 'M8 10V7a4 4 0 0 1 8 0' : 'M8 10V7a4 4 0 0 1 8 0v3');
        const label = granted ? 'Bildirim izni açık — cihaz kaydını yenile' : permission === 'denied' ? 'Bildirim izni engelli — site izinlerinden aç' : 'Bildirim izni ver';
        button.title = label;
        button.setAttribute('aria-label', label);
        button.disabled = !supported || !publicKey;
    };

    button.addEventListener('click', async () => {
        if (Notification.permission === 'denied') { showStatus('Adres çubuğundaki site ayarlarından Bildirimler iznini aç veya izni sıfırla.'); return; }
        button.disabled = true;
        showStatus('');

        try {
            const permission = Notification.permission === 'granted'
                ? 'granted'
                : await Notification.requestPermission();

            if (permission !== 'granted') {
                showStatus(permission === 'denied'
                    ? 'İzin reddedildi. Tarayıcı site ayarlarından bildirim iznini aç.'
                    : 'Bildirim izni henüz verilmedi.');
                refresh();
                return;
            }

            const registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            await navigator.serviceWorker.ready;

            let subscription = await registration.pushManager.getSubscription();
            const expectedKey = decodeVapidKey(publicKey);
            const currentKey = subscription?.options?.applicationServerKey;
            if (subscription && currentKey) {
                const previous = new Uint8Array(currentKey);
                if (previous.length !== expectedKey.length || previous.some((byte, index) => byte !== expectedKey[index])) {
                    await subscription.unsubscribe();
                    subscription = null;
                }
            }
            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: expectedKey
                });
            }

            const response = await fetch(subscriptionUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(subscription.toJSON())
            });

            if (!response.ok) {
                const error = await response.json().catch(() => ({}));
                throw new Error(error.message || 'Push aboneliği sunucuya kaydedilemedi.');
            }

            showStatus('');
            refresh();
        } catch (error) {
            showStatus(error.message || 'Push kurulamadı. HTTPS, VAPID anahtarları ve tarayıcı izinlerini kontrol et.');
            refresh();
        }
    });

    refresh();
    window.addEventListener('focus', refresh);
    if (navigator.permissions?.query) navigator.permissions.query({name:'notifications'}).then(p => p.addEventListener('change', refresh)).catch(() => {});
})();
    </script>
@endif
