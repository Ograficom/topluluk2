@unless (auth()->user()?->isPro())
@once
@php
    $adProPrices = config('redesign.pro.prices', []);
    $adProMoney = fn ($value) => number_format((float) $value, 2, ',', '.').' TL';
@endphp
<dialog id="r6AdProDialog" class="r6-ad-pro-dialog" aria-labelledby="r6AdProTitle">
    <div class="r6-ad-pro-inner">
        <button type="button" class="r6-ad-pro-close" aria-label="Kapat" data-ad-pro-close><x-redesign.icon name="x" /></button>
        <div class="r6-ad-pro-logo" aria-hidden="true"><svg viewBox="0 0 76 68" width="76" height="68"><path d="M16 7 60 7 73 26 38 64 3 26Z" fill="#1876ef"/><path d="M16 7 27 26 3 26Z M60 7 49 26 73 26Z" fill="#79caff"/><path d="M16 7 60 7 49 26 27 26Z" fill="#b5e7ff"/><path d="M27 26 49 26 38 64Z" fill="#63bbff"/><path d="M3 26 27 26 38 64Z" fill="#0954d0"/><path d="M49 26 73 26 38 64Z" fill="#003ea9"/></svg></div>
        <h2 id="r6AdProTitle">Ografi PRO</h2>
        <p class="r6-ad-pro-intro">Reklamsız bir deneyim ve sana özel ayrıcalıklar.</p>
        <div class="r6-ad-pro-plans">
            <div><span>Aylık üyelik</span><strong>{{ $adProMoney($adProPrices['monthly'] ?? 0) }}</strong></div>
            <div><span>Yıllık üyelik</span><strong>{{ $adProMoney($adProPrices['yearly'] ?? 0) }}</strong></div>
        </div>
        <div class="r6-ad-pro-benefits">
            <div><x-redesign.icon name="eye-off" /> Reklamsız deneyim</div>
            <div><x-redesign.icon name="badge-check" /> PRO profil rozeti</div>
            <div><x-redesign.icon name="palette" /> Özel temalar</div>
            <div><x-redesign.icon name="smile" /> Özel tepkiler</div>
        </div>
        <a class="r6-ad-pro-cta" href="{{ route('pro.index') }}">PRO ayrıcalıklarını keşfet</a>
    </div>
</dialog>
<style>
.r6-ad-pro-dialog{position:fixed;inset:0;margin:auto;width:min(440px,calc(100vw - 28px));max-height:calc(100dvh - 28px);overflow:auto;border:0;border-radius:24px;padding:0;background:linear-gradient(150deg,#e4f2ff,#f7fbff 54%,#dbeeff);color:#101827;box-shadow:0 22px 70px #0003}
.r6-ad-pro-dialog::backdrop{background:#0007}
.r6-ad-pro-inner{position:relative;padding:42px 28px 25px;text-align:center;box-sizing:border-box}
.r6-ad-pro-close{position:absolute;top:14px;right:14px;display:grid;place-items:center;width:32px;height:32px;border:0;border-radius:50%;background:#dbe9f6;color:#172033;cursor:pointer;padding:0}
.r6-ad-pro-close svg{width:19px;height:19px}
.r6-ad-pro-logo{margin:0 auto 12px}
.r6-ad-pro-inner h2{font-size:26px;line-height:1.2;margin:0 0 9px;font-weight:700;color:inherit}
.r6-ad-pro-intro{font-size:15px;line-height:1.5;margin:0 auto 20px;max-width:260px}
.r6-ad-pro-plans,.r6-ad-pro-benefits{background:#fff;border-radius:16px;padding:8px 16px;margin:0 0 14px;text-align:left}
.r6-ad-pro-plans>div{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;font-size:14px}
.r6-ad-pro-plans>div+div{border-top:1px solid #e5edf5}
.r6-ad-pro-benefits>div{display:flex;align-items:center;gap:12px;padding:10px 0;font-size:15px}
.r6-ad-pro-benefits svg{width:20px;height:20px;color:#0866e9;flex:none}
.r6-ad-pro-cta{display:block;background:#095bd7;color:#fff!important;text-decoration:none;border-radius:999px;padding:14px;font-weight:650;text-align:center}
html[data-theme=dark] .r6-ad-pro-dialog{background:linear-gradient(150deg,#192d45,#1b2431);color:#f2f6ff}
html[data-theme=dark] .r6-ad-pro-plans,html[data-theme=dark] .r6-ad-pro-benefits{background:#26374a}
html[data-theme=dark] .r6-ad-pro-plans>div+div{border-color:#3b4c60}
</style>
<script>
(() => {
    const dialog = document.getElementById('r6AdProDialog');
    if (!dialog) return;
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-ad-pro-open]');
        if (!trigger) return;
        event.preventDefault();
        const menu = trigger.closest('.menu-k');
        if (menu) {
            menu.hidden = true;
            menu.closest('.acilir')?.querySelector('button[data-r6-ac]')?.setAttribute('aria-expanded','false');
        }
        if (!dialog.open) dialog.showModal();
    });
    dialog.querySelector('[data-ad-pro-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
})();
</script>
@endonce
@endunless
