<section class="cookie-consent" data-cookie-consent hidden aria-label="Çerez tercihleri">
    <div class="cookie-consent__notice" role="status">
        <p>Zorunlu çerezler dışında reklam ve analiz çerezleri isteğe bağlıdır. <a href="{{ url('/page/privacy-policy') }}">Detaylar</a></p>
        <div class="cookie-consent__notice-actions" role="group" aria-label="Çerez işlemleri">
            <button type="button" class="cookie-consent__button cookie-consent__button--outline" data-cookie-reject aria-label="Reddet" title="Reddet"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            <button type="button" class="cookie-consent__button cookie-consent__button--outline" data-cookie-details-open aria-label="Tercihler" title="Tercihler"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 7h3m5 0h8M4 17h8m5 0h3M9.5 4.5v5M14.5 14.5v5"/></svg></button>
            <button type="button" class="cookie-consent__button cookie-consent__button--primary" data-cookie-accept aria-label="Kabul et" title="Kabul et"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg></button>
        </div>
    </div>

    <dialog class="cookie-consent__details" data-cookie-details aria-labelledby="ografi-cookie-dialog-title" aria-describedby="ografi-cookie-dialog-description" hidden>
        <div class="cookie-consent__details-head">
            <div>
                <strong id="ografi-cookie-dialog-title">Çerez tercihleri</strong>
                <p id="ografi-cookie-dialog-description">OgraFi'nin düzgün çalışması için zorunlu çerezler kullanılır. Diğer çerezleri tercihine göre açıp kapatabilirsin. <a href="{{ url('/page/privacy-policy') }}">Gizlilik politikası</a></p>
            </div>
            <button type="button" class="cookie-consent__close" data-cookie-details-close aria-label="Kapat" autofocus><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </div>

        <div class="cookie-consent__options">
            <div class="cookie-consent__option">
                <div><strong>Zorunlu çerezler</strong><small>Oturum, güvenlik ve temel site işlevleri için gereklidir. Kapatılamaz.</small></div>
                <label class="cookie-consent__toggle"><input type="checkbox" checked disabled><span></span><em>Her zaman açık</em></label>
            </div>
            <div class="cookie-consent__option">
                <div><strong>Tercih çerezleri</strong><small>Tema ve benzeri seçimlerini hatırlamamıza yardımcı olur.</small></div>
                <label class="cookie-consent__toggle"><input type="checkbox" data-cookie-category="preferences"><span></span><em class="sr-only">Tercih çerezlerine izin ver</em></label>
            </div>
            <div class="cookie-consent__option">
                <div><strong>Analitik çerezler</strong><small>Google Analytics ile site kullanımını ölçerek OgraFi'yi geliştirmemize yardımcı olur.</small></div>
                <label class="cookie-consent__toggle"><input type="checkbox" data-cookie-category="analytics"><span></span><em class="sr-only">Analitik çerezlere izin ver</em></label>
            </div>
            <div class="cookie-consent__option">
                <div><strong>Pazarlama çerezleri</strong><small>Reklam performansını ölçmek ve ilgili içerikler sunmak için kullanılır.</small></div>
                <label class="cookie-consent__toggle"><input type="checkbox" data-cookie-category="marketing"><span></span><em class="sr-only">Pazarlama çerezlerine izin ver</em></label>
            </div>
        </div>

        <div class="cookie-consent__actions">
            <button type="button" class="cookie-consent__button cookie-consent__button--quiet" data-cookie-reject aria-label="İsteğe bağlıları reddet"><span class="cookie-action-full">İsteğe bağlıları reddet</span><span class="cookie-action-short" aria-hidden="true">Reddet</span></button>
            <button type="button" class="cookie-consent__button cookie-consent__button--outline" data-cookie-save aria-label="Seçimleri kaydet"><span class="cookie-action-full">Seçimleri kaydet</span><span class="cookie-action-short" aria-hidden="true">Kaydet</span></button>
            <button type="button" class="cookie-consent__button cookie-consent__button--primary" data-cookie-accept aria-label="Hepsini kabul et"><span class="cookie-action-full">Hepsini kabul et</span><span class="cookie-action-short" aria-hidden="true">Kabul et</span></button>
        </div>
    </dialog>
</section>

<style>
.cookie-consent[hidden],.cookie-consent__details[hidden]{display:none!important}
.cookie-consent{position:fixed;right:auto;left:10px;bottom:calc(56px + env(safe-area-inset-bottom));z-index:10050;width:max-content;max-width:calc(100vw - 20px);color:#202124;font-family:inherit}
.cookie-consent__notice{display:flex;flex-wrap:wrap;align-items:center;gap:10px;background:#fff;border:1px solid #e7e7e7;border-radius:12px;padding:10px 12px;box-shadow:0 4px 18px rgba(0,0,0,.12)}
.cookie-consent__notice p{margin:0;font-size:12px;line-height:1.4;min-width:0;overflow-wrap:anywhere}
.cookie-consent__notice a,.cookie-consent__legal a{color:#2563eb;text-decoration:none}
.cookie-consent__notice a:hover,.cookie-consent__legal a:hover{text-decoration:underline}
.cookie-consent__button{min-height:30px;padding:6px 11px;border-radius:8px;font-family:inherit;font-size:11px;font-weight:600;line-height:1.2;cursor:pointer;white-space:nowrap}
.cookie-consent__notice .cookie-consent__button{flex-shrink:0}
.cookie-consent__button--quiet{border:1px solid #e5e7eb;background:#f5f5f5;color:#333}
.cookie-consent__button--outline{border:1px solid #dbe2ea;background:#fff;color:#334155}
.cookie-consent__button--primary{border:1px solid #2563eb;background:#2563eb;color:#fff}
.cookie-consent__settings-link{border:0;background:transparent;padding:4px 2px;color:#555;font-family:inherit;font-size:12px;cursor:pointer}
.cookie-consent__details{position:fixed;inset:0;margin:auto;box-sizing:border-box;width:min(420px,calc(100vw - 32px));max-width:calc(100vw - 32px);max-height:min(620px,calc(100dvh - 32px));overflow:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:18px;box-shadow:0 8px 30px rgba(0,0,0,.16)}
.cookie-consent__details::backdrop{background:rgba(15,23,42,.20);backdrop-filter:blur(7px);-webkit-backdrop-filter:blur(7px)}
.cookie-consent[data-details-open] .cookie-consent__notice{visibility:hidden}
html.ografi-cookie-modal-open{overflow:hidden;overscroll-behavior:none}
html.ografi-cookie-modal-open body{position:fixed!important;top:var(--ografi-cookie-scroll-top)!important;left:0!important;right:auto!important;width:var(--ografi-cookie-page-width)!important;overflow:hidden!important;overscroll-behavior:none}
@media(prefers-reduced-transparency:reduce){.cookie-consent__details::backdrop{background:rgba(15,23,42,.65);backdrop-filter:none;-webkit-backdrop-filter:none}}
.cookie-consent__details-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:12px}
.cookie-consent__details-head strong{font-size:16px}
.cookie-consent__details-head p,.cookie-consent__option small,.cookie-consent__legal{font-size:12px;line-height:1.5;color:#64748b}
.cookie-consent__details-head p{margin:5px 0 0}
.cookie-consent__close{display:grid;place-items:center;box-sizing:border-box;border:0;padding:0;margin:0;background:var(--chip,#f3f4f6);border-radius:50%;width:28px;height:28px;min-width:28px;min-height:28px;line-height:1;cursor:pointer;color:var(--ink,#555);flex:0 0 28px;align-self:flex-start}
.cookie-consent__close svg{display:block;flex:none;pointer-events:none}
.cookie-consent__close:focus-visible{outline:2px solid var(--accent,#2563eb);outline-offset:3px}
.cookie-consent__options{border-top:1px solid #edf0f4}
.cookie-consent__option{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #edf0f4}
.cookie-consent__option strong{display:block;font-size:13px}
.cookie-consent__option small{display:block;margin-top:3px;max-width:275px}
.cookie-consent__toggle{display:flex;align-items:center;gap:7px;flex-shrink:0;cursor:pointer}
.cookie-consent__toggle input{position:absolute;opacity:0;width:1px;height:1px}
.cookie-consent__toggle span{width:36px;height:21px;border-radius:99px;background:#cbd5e1;position:relative}
.cookie-consent__toggle span:after{content:"";position:absolute;width:15px;height:15px;left:3px;top:3px;border-radius:50%;background:#fff;transition:transform .15s}
.cookie-consent__toggle input:checked+span{background:#2563eb}
.cookie-consent__toggle input:checked+span:after{transform:translateX(15px)}
.cookie-consent__toggle input:disabled+span{background:#94a3b8;cursor:not-allowed}
.cookie-consent__toggle em{font-size:10px;font-style:normal;color:#64748b;white-space:nowrap}
.cookie-consent__details-head p a{color:var(--accent,#2563eb);text-decoration:none}
.cookie-consent__details-head p a:hover,.cookie-consent__details-head p a:focus-visible{text-decoration:underline}
.cookie-consent__actions{display:grid;grid-template-columns:max-content max-content max-content;justify-content:space-between;align-items:stretch;gap:5px;margin-top:14px}
.cookie-consent__details .cookie-consent__actions .cookie-consent__button{box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;min-width:0;min-height:34px;padding:6px 9px;font-size:12px;line-height:1.2;white-space:nowrap;text-align:center}
.cookie-consent__actions .cookie-action-short{display:none}
@media(max-width:420px){
    .cookie-consent__actions{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
    .cookie-consent__actions .cookie-action-full{display:none}
    .cookie-consent__actions .cookie-action-short{display:inline}
    .cookie-consent__details .cookie-consent__actions .cookie-consent__button{padding:6px 4px;font-size:clamp(10px,3.4vw,12px);min-height:40px}
}
.cookie-consent__toggle .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
@media(max-width:920px){.cookie-consent{bottom:calc(64px + env(safe-area-inset-bottom))}.cookie-consent__details{width:calc(100vw - 20px);max-width:calc(100vw - 20px);max-height:calc(100dvh - 24px)}.cookie-consent__option small{max-width:190px}}
@media(max-width:720px){body:has([data-scroll-menu]) .cookie-consent{bottom:calc(78px + env(safe-area-inset-bottom,0px))}}

/* Use the active OgraFi palette in both the current and legacy layouts. */
.cookie-consent{
    --cookie-accent:var(--accent,var(--color-primary,#2563eb));
    --cookie-card:var(--card,var(--card-bg,#fff));
    --cookie-ink:var(--ink,var(--text-color,#202124));
    --cookie-muted:var(--muted,var(--color-gray,#64748b));
    --cookie-line:var(--line,var(--border-color,#e5e7eb));
    --cookie-chip:var(--chip,var(--gray-100,#f3f4f6));
    --cookie-track:#cbd5e1;
    --cookie-disabled-track:#94a3b8;
    color:var(--cookie-ink);
}
[data-theme="dark"] .cookie-consent{
    --cookie-track:#48484a;
    --cookie-disabled-track:#65666a;
    --cookie-card:var(--card,var(--card-bg,#232324));
    --cookie-ink:var(--ink,var(--text-color,#e5e7eb));
    --cookie-muted:var(--muted,var(--color-gray,#a1a1aa));
    --cookie-line:var(--line,var(--border-color,#38383a));
    --cookie-chip:var(--chip,var(--gray-100,#333));
}
.cookie-consent .cookie-consent__notice,
.cookie-consent .cookie-consent__details{
    background-color:var(--cookie-card);
    color:var(--cookie-ink);
    border-color:var(--cookie-line);
}
.cookie-consent .cookie-consent__notice p{color:var(--cookie-ink)}
.cookie-consent .cookie-consent__details-head strong,
.cookie-consent .cookie-consent__option strong{color:var(--cookie-ink)}
.cookie-consent .cookie-consent__details-head p,
.cookie-consent .cookie-consent__option small,
.cookie-consent .cookie-consent__toggle em{color:var(--cookie-muted)}
.cookie-consent .cookie-consent__options,
.cookie-consent .cookie-consent__option{border-color:var(--cookie-line)}
.cookie-consent .cookie-consent__notice a,
.cookie-consent .cookie-consent__details-head a{color:var(--cookie-accent)}
.cookie-consent .cookie-consent__button--quiet,
.cookie-consent .cookie-consent__button--outline,
.cookie-consent .cookie-consent__close{
    background-color:var(--cookie-chip);
    border-color:var(--cookie-line);
    color:var(--cookie-ink);
}
.cookie-consent .cookie-consent__details .cookie-consent__button--primary{
    background-color:var(--cookie-accent);
    border-color:var(--cookie-accent);
    color:#fff;
}
.cookie-consent .cookie-consent__button,
.cookie-consent .cookie-consent__close{
    transition:background-color .16s ease,color .16s ease,border-color .16s ease,filter .16s ease,transform .14s ease;
    -webkit-tap-highlight-color:transparent;
}
.cookie-consent .cookie-consent__toggle span{
    background-color:var(--cookie-track);
    transition:background-color .16s ease,filter .16s ease;
}
.cookie-consent .cookie-consent__toggle input:checked+span{background-color:var(--cookie-accent)}
.cookie-consent .cookie-consent__toggle input:disabled+span{background-color:var(--cookie-disabled-track)}
.cookie-consent .cookie-consent__toggle:has(input:disabled){cursor:not-allowed}
@media(hover:hover) and (pointer:fine){
    .cookie-consent .cookie-consent__button--quiet:hover,
    .cookie-consent .cookie-consent__button--outline:hover,
    .cookie-consent .cookie-consent__close:hover{
        background-color:color-mix(in srgb,var(--cookie-chip) 86%,var(--cookie-ink));
    }
    .cookie-consent .cookie-consent__details .cookie-consent__button--primary:hover{filter:brightness(.90)}
    .cookie-consent .cookie-consent__notice .cookie-consent__button--primary:hover{filter:brightness(.92)}
    .cookie-consent .cookie-consent__toggle:hover input:not(:disabled)+span{filter:brightness(.9)}
}
.cookie-consent .cookie-consent__button:active,
.cookie-consent .cookie-consent__close:active{transform:scale(.96);filter:brightness(.92)}
.cookie-consent .cookie-consent__button:focus-visible,
.cookie-consent .cookie-consent__close:focus-visible,
.cookie-consent .cookie-consent__toggle input:not(:disabled):focus-visible+span{
    outline:2px solid var(--cookie-accent);
    outline-offset:3px;
}
[data-theme="dark"] .cookie-consent__details::backdrop{background-color:rgba(0,0,0,.42)}
@media(prefers-reduced-motion:reduce){
    .cookie-consent .cookie-consent__button,
    .cookie-consent .cookie-consent__close,
    .cookie-consent .cookie-consent__toggle span,
    .cookie-consent .cookie-consent__toggle span:after{transition:none}
    .cookie-consent .cookie-consent__button:active,
    .cookie-consent .cookie-consent__close:active{transform:none}
}
@media(prefers-reduced-transparency:reduce){
    [data-theme="dark"] .cookie-consent__details::backdrop{background-color:rgba(0,0,0,.75)}
}
/* A single balanced notice row: readable text, compact equal-weight actions. */
.cookie-consent[data-cookie-consent],
body.r6 .cookie-consent[data-cookie-consent]{
    width:min(420px,calc(100vw - 32px));
    max-width:calc(100vw - 32px);
}
.cookie-consent[data-cookie-consent] .cookie-consent__notice{
    box-sizing:border-box;
    display:grid;
    grid-template-columns:minmax(0,1fr) auto;
    align-items:center;
    gap:12px;
    padding:11px 12px 11px 14px;
    border:1px solid var(--cookie-line);
    border-radius:14px;
    background:var(--cookie-card);
    box-shadow:0 4px 18px rgba(0,0,0,.07);
}
.cookie-consent[data-cookie-consent] .cookie-consent__notice p{
    min-width:0;margin:0;font-size:12px;line-height:1.5;
    color:var(--cookie-ink);overflow-wrap:normal;
}
.cookie-consent .cookie-consent__notice p a{white-space:nowrap}
.cookie-consent__notice-actions{
    display:flex;align-items:center;justify-content:flex-end;gap:5px;white-space:nowrap;
}
.cookie-consent[data-cookie-consent] .cookie-consent__notice .cookie-consent__notice-actions .cookie-consent__button{
    display:grid;place-items:center;
    width:28px;height:28px;min-width:28px;min-height:28px;
    box-sizing:border-box;flex:0 0 28px;padding:0;border:0;border-radius:50%;
    background:var(--cookie-chip);color:var(--cookie-accent);
    line-height:1;
}
.cookie-consent .cookie-consent__notice .cookie-consent__button svg{
    display:block;width:15px;height:15px;flex:none;pointer-events:none;
}
.cookie-consent .cookie-consent__notice .cookie-consent__button svg circle{fill:var(--cookie-chip)}
@media(hover:hover) and (pointer:fine){
    .cookie-consent[data-cookie-consent] .cookie-consent__notice .cookie-consent__notice-actions .cookie-consent__button:hover{
        background:color-mix(in srgb,var(--cookie-chip) 85%,var(--cookie-accent));
    }
}
@media(max-width:700px){
    body.r6 .cookie-consent[data-cookie-consent],body.r6:has(a.fab) .cookie-consent[data-cookie-consent]{
        width:auto;max-width:none;
    }
    .cookie-consent[data-cookie-consent] .cookie-consent__notice{
        gap:8px;padding:10px 10px 10px 12px;
    }
    .cookie-consent__notice-actions{gap:3px}
    .cookie-consent[data-cookie-consent] .cookie-consent__notice .cookie-consent__notice-actions .cookie-consent__button{
        width:30px;height:30px;min-width:30px;min-height:30px;flex-basis:30px;
    }
}
@media(max-width:360px){
    .cookie-consent[data-cookie-consent] .cookie-consent__notice{gap:6px;padding:9px}
    .cookie-consent[data-cookie-consent] .cookie-consent__notice p{font-size:11px}
    .cookie-consent__notice-actions{gap:2px}
}
</style>

<script>
(() => {
    const root = document.querySelector('[data-cookie-consent]');
    if (!root || root.dataset.initialized) return;
    root.dataset.initialized = 'true';

    const alignCookiePopup = () => {
        if (root.hidden) return;

        const feed = document.querySelector('main.container .main:not(.main__grid-full) > .feed');
        const popupWidth = root.getBoundingClientRect().width;
        const left = feed ? feed.getBoundingClientRect().left - popupWidth - 10 : 10;
        root.style.left = Math.round(Math.max(10, left)) + 'px';
    };

    window.addEventListener('resize', alignCookiePopup, { passive: true });
    window.addEventListener('scroll', alignCookiePopup, { passive: true });

    const storageKey = 'ografi_cookie_consent_v2';
    const categories = ['preferences', 'analytics', 'marketing'];
    const details = root.querySelector('[data-cookie-details]');
    const readConsent = () => {
        try {
            const entry = document.cookie.split(';').map(part => part.trim()).find(part => part.startsWith('ografi_cookie_consent='));
            return entry ? JSON.parse(decodeURIComponent(entry.slice('ografi_cookie_consent='.length))) : null;
        } catch { return null; }
    };
    const getConsent = () => {
        const value = readConsent();
        return value && value.version === 2 && value.categories && Number.isFinite(Date.parse(value.updatedAt)) && Date.now() >= Date.parse(value.updatedAt) && Date.now() - Date.parse(value.updatedAt) < 15552000000 ? value : null;
    };
    const saveConsent = (selected) => {
        const previous = getConsent();
        const consent = {
            version: 2,
            necessary: true,
            categories: Object.fromEntries(categories.map((key) => [key, Boolean(selected[key])])),
            updatedAt: new Date().toISOString()
        };
        try {
            localStorage.setItem(storageKey, JSON.stringify(consent));
        } catch {}
        document.cookie = 'ografi_cookie_consent=' + encodeURIComponent(JSON.stringify(consent)) + '; Path=/; Max-Age=15552000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        if (!consent.categories.analytics) {
            // Remove Google tag cookies set by this integration on the current host.
            for (const entry of document.cookie.split(';')) {
                const name = entry.split('=')[0].trim();
                if (/^_ga(?:_[A-Z0-9]+)?$/.test(name)) {
                    document.cookie = name + '=; Path=/; Max-Age=0; SameSite=Lax';
                    document.cookie = name + '=; Path=/; Domain=' + location.hostname + '; Max-Age=0; SameSite=Lax';
                }
            }
        }
        closeSettings(false);
        root.hidden = true;
        document.documentElement.dataset.cookieConsent = 'saved';
        const willReload = Boolean(previous?.categories?.marketing) !== consent.categories.marketing || categories.some(key => previous?.categories?.[key] && !consent.categories[key]);
        window.dispatchEvent(new CustomEvent('ografi:cookie-consent-updated', { detail: { ...consent, willReload } }));
        if (willReload) {
            location.reload();
            return;
        }
        activateApprovedScripts(consent);
    };
    const activateApprovedScripts = (consent) => {
        document.querySelectorAll('script[type="text/plain"][data-consent-category]').forEach((placeholder) => {
            const category = placeholder.dataset.consentCategory;
            if (!consent.categories?.[category] || placeholder.dataset.loaded === 'true') return;
            const script = document.createElement('script');
            for (const attribute of placeholder.attributes) {
                if (!['type', 'data-consent-category', 'data-loaded'].includes(attribute.name)) {
                    script.setAttribute(attribute.name, attribute.value);
                }
            }
            script.textContent = placeholder.textContent;
            placeholder.dataset.loaded = 'true';
            placeholder.after(script);
        });
    };
    let lockedScroll = null;
    let opener = null;
    const lockPage = () => {
        if (lockedScroll !== null) return;
        const html = document.documentElement;
        lockedScroll = { x: window.scrollX, y: window.scrollY };
        html.style.setProperty('--ografi-cookie-scroll-top', -lockedScroll.y + 'px');
        html.style.setProperty('--ografi-cookie-page-width', html.clientWidth + 'px');
        html.classList.add('ografi-cookie-modal-open');
    };
    const unlockPage = () => {
        if (lockedScroll === null) return;
        const html = document.documentElement;
        const position = lockedScroll;
        lockedScroll = null;
        html.classList.remove('ografi-cookie-modal-open');
        html.style.removeProperty('--ografi-cookie-scroll-top');
        html.style.removeProperty('--ografi-cookie-page-width');
        window.scrollTo({ left: position.x, top: position.y, behavior: 'instant' });
    };
    const closeSettings = (restoreFocus = true) => {
        if (details.open) details.close();
        details.hidden = true;
        root.removeAttribute('data-details-open');
        unlockPage();
        root.hidden = Boolean(getConsent());
        if (restoreFocus && opener?.isConnected) opener.focus({ preventScroll: true });
        opener = null;
        if (!root.hidden) alignCookiePopup();
    };
    const openSettings = () => {
        if (details.open) return;
        opener = document.activeElement;
        const consent = getConsent();
        categories.forEach((key) => {
            const input = root.querySelector('[data-cookie-category="' + key + '"]');
            if (input) input.checked = Boolean(consent?.categories?.[key]);
        });
        root.hidden = false;
        details.hidden = false;
        root.setAttribute('data-details-open', '');
        lockPage();
        try {
            details.showModal();
        } catch (_) {
            closeSettings();
        }
    };
    details.addEventListener('cancel', event => {
        event.preventDefault();
        closeSettings();
    });
    details.addEventListener('close', () => {
        if (root.hasAttribute('data-details-open') && !details.open) closeSettings();
    });
    window.addEventListener('pagehide', unlockPage);
    window.addEventListener('pageshow', () => { if (details.open) lockPage(); });
    root.querySelectorAll('[data-cookie-accept]').forEach((button) => button.addEventListener('click', () => {
        saveConsent({ preferences: true, analytics: true, marketing: true });
    }));
    root.querySelectorAll('[data-cookie-reject]').forEach((button) => button.addEventListener('click', () => {
        saveConsent({ preferences: false, analytics: false, marketing: false });
    }));
    root.querySelector('[data-cookie-save]')?.addEventListener('click', () => {
        const selected = {};
        categories.forEach((key) => {
            selected[key] = Boolean(root.querySelector('[data-cookie-category="' + key + '"]')?.checked);
        });
        saveConsent(selected);
    });
    root.querySelector('[data-cookie-details-open]')?.addEventListener('click', openSettings);
    root.querySelector('[data-cookie-details-close]')?.addEventListener('click', () => closeSettings());
    document.querySelectorAll('[data-cookie-settings-open]').forEach((button) => button.addEventListener('click', openSettings));

    const existing = getConsent();
    if (existing) {
        root.hidden = true;
        activateApprovedScripts(existing);
    } else {
        root.hidden = false;
        details.hidden = true;
        alignCookiePopup();
    }
})();
</script>
