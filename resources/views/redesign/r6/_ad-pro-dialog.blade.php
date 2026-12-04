@unless (auth()->user()?->isPro())
@once
@php
    $adProPrices = config('redesign.pro.prices', []);
    $adProMoney = fn ($value) => number_format((float) $value, 2, ',', '.').' TL';
@endphp
<dialog id="r6AdProDialog" class="r6-ad-pro-dialog" aria-labelledby="r6AdProTitle">
    <div class="r6-ad-pro-inner">
        <button type="button" class="r6-ad-pro-close" aria-label="Kapat" data-ad-pro-close><x-redesign.icon name="x" /></button>
        <div class="r6-ad-pro-logo" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="80 108 890 352" role="img" aria-label="Ografi PRO"><g fill="#0062F5" fill-rule="evenodd"><path d="M85 130Q85 112 103 112H315Q378 112 378 174V180Q378 240 315 240H176V272Q176 290 158 290H103Q85 290 85 272Z M177 172H300Q308 172 308 179Q308 186 300 186H177Q169 186 169 179Q169 172 177 172Z"/><path d="M386 130Q386 112 404 112H616Q679 112 679 174V180Q679 225 632 237L675 277Q687 290 667 290H575Q562 290 552 280L520 240H477V272Q477 290 459 290H404Q386 290 386 272Z M478 172H602Q610 172 610 179Q610 186 602 186H478Q470 186 470 179Q470 172 478 172Z"/><path d="M748 112H905Q966 112 966 172V230Q966 290 905 290H748Q688 290 688 230V172Q688 112 748 112Z M778 172H876Q892 172 892 187V216Q892 231 876 231H778Q762 231 762 216V187Q762 172 778 172Z"/></g><g fill="#A6A6A6" fill-rule="evenodd"><path d="M759 245Q747 242 739 259L715 330Q706 356 733 368Q762 379 789 351L808 316Q814 302 800 299Q789 296 781 311Q769 339 757 345Q741 351 744 334L769 262Q775 249 759 245Z M791 203Q789 190 772 189L765 192Q751 171 724 176Q698 181 688 217L678 243L664 245Q649 248 654 264Q657 271 668 272L652 315Q640 344 627 345Q612 349 615 338L641 260Q647 242 629 243Q617 242 611 251Q581 236 564 252Q551 264 542 297L529 332Q516 350 510 345Q504 342 508 335L522 297Q532 273 508 264L486 254Q489 232 472 232Q451 227 448 249Q446 260 453 268L433 321Q422 343 399 351L429 258Q431 245 413 245L400 255Q375 234 348 253Q334 265 330 287L319 315Q310 326 297 326L326 242Q335 211 308 193Q283 176 255 189Q229 197 217 230L189 310Q178 345 201 360Q245 387 283 350Q298 355 314 348Q320 366 337 371Q300 378 291 396Q277 420 302 442Q336 462 369 428Q384 408 388 384Q438 370 459 327L477 285Q496 291 486 306L477 333Q468 359 501 370Q522 375 537 360Q564 381 591 360Q610 378 632 370L609 436Q603 451 626 454Q636 454 640 443L700 270L720 269Q735 266 731 255Q729 245 711 245L723 207Q731 195 738 204Q741 211 737 222Q746 235 765 222Q785 230 791 210Z M346 395Q342 419 329 422Q316 425 319 411Q322 402 346 395Z M593 271Q606 276 597 296L587 330Q579 349 566 345Q557 343 562 334L577 289Q582 270 593 271Z M382 270Q395 274 387 294L375 327Q366 349 349 345Q341 343 345 334L366 276Q372 267 382 270Z M289 214Q300 220 293 238L270 299Q250 294 245 318Q245 329 254 336Q235 351 221 336Q216 330 219 325L250 232Q263 201 281 210Z"/></g></svg></div>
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
html:has(#r6AdProDialog[open]),html:has(#r6AdProDialog[open]) body{overflow:hidden!important;overscroll-behavior:none}
html{scrollbar-gutter:stable}
.r6-ad-pro-dialog{overscroll-behavior:contain;touch-action:pan-y}
.r6-ad-pro-inner{position:relative;padding:42px 28px 25px;text-align:center;box-sizing:border-box}
.r6-ad-pro-close{position:absolute;top:14px;right:14px;display:grid;place-items:center;width:32px;height:32px;border:0;border-radius:50%;background:#dbe9f6;color:#172033;cursor:pointer;padding:0}
.r6-ad-pro-close svg{width:19px;height:19px}
.r6-ad-pro-logo{width:min(160px,65%);margin:0 auto 18px}
.r6-ad-pro-logo svg{display:block;width:100%;height:auto}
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
    let scrollPosition = null;
    const lockScroll = () => { scrollPosition = {x:window.scrollX,y:window.scrollY}; };
    const preventBackgroundScroll = event => { if (dialog.open && !dialog.contains(event.target)) event.preventDefault(); };
    document.addEventListener('wheel', preventBackgroundScroll, {passive:false,capture:true});
    document.addEventListener('touchmove', preventBackgroundScroll, {passive:false,capture:true});
    dialog.addEventListener('close', () => {
        if (!scrollPosition) return;
        const {x,y} = scrollPosition;
        scrollPosition = null;
        window.scrollTo({left:x,top:y,behavior:'instant'});
    });
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-ad-pro-open]');
        if (!trigger) return;
        event.preventDefault();
        const menu = trigger.closest('.menu-k');
        if (menu) {
            menu.hidden = true;
            menu.closest('.acilir')?.querySelector('button[data-r6-ac]')?.setAttribute('aria-expanded','false');
        }
        if (!dialog.open) { lockScroll(); dialog.showModal(); }
    });
    dialog.querySelector('[data-ad-pro-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
})();
</script>
@endonce
@endunless
