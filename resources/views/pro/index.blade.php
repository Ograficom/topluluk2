@extends('layouts.app')
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', 'Ografi PRO')
@section('description', 'Ografi PRO ile reklamsız okuma, yapay zekâ destekli gönderi özetleme, sesli özet ve günlük mesaj kotası olmadan mesajlaşma ayrıcalıklarını keşfet.')
@section('canonical', route('pro.index'))
@php
    $prices = config('redesign.pro.prices', []);
    $monthly = (float) ($prices['monthly'] ?? 0);
    $yearly = (float) ($prices['yearly'] ?? 0);
    $saving = $monthly > 0 ? max(0, (int) round(100 * (1 - $yearly / ($monthly * 12)))) : 0;
    $money = fn ($n) => number_format($n, floor($n) == $n ? 0 : 2, ',', '.').' TL';
    $features = [
        ['image-plus', 'Hareketli profil fotoğrafı', 'Profil fotoğrafına en fazla 5 saniyelik video veya GIF yükle.'],
        ['eye-off', 'Reklamsız deneyim', 'Ana akışta ve sağ sütunda reklam olmadan içerikleri keşfet.'],
        ['badge-check', 'PRO profil rozeti', 'Profilinde ve gönderilerinde PRO üyeliğini göster.'],
        ['palette', 'Özel temalar', 'Ografi’nin vurgu rengini kendi zevkine göre değiştir.'],
        ['smile', 'Özel tepkiler', 'Gönderi ve yorumlarda özel emoji ve GIF tepkilerini kullan, tepki veren kullanıcıları gör.'],
        ['at-sign', 'Özel kullanıcı adı', 'Kullanılabilir bir kullanıcı adı seçerek profil adresini kişiselleştir.'],
        ['sparkles', 'Ografi’ye destek', 'Topluluğun gelişimine ve sunucu giderlerine katkıda bulun.'],
        ['users', 'Çoklu hesap kullanımı', 'İki hesabını aynı tarayıcıda sakla, yeniden şifre girmeden profiller arasında geçiş yap. Ücretsiz ve PRO üyelerde kullanılabilir.'],
        ['pin', '3 gönderi sabitleme', 'Profilinde en fazla 3 gönderiyi sabitle ve öne çıkar. Ücretsiz üyelerde bu sınır 1 gönderidir.'],
        ['coauthors', 'Çoklu yazar desteği', 'Bir gönderiye 4 ortak yazar ekle ve birlikte yayınla. Ücretsiz üyelerde 1 ortak yazar eklenebilir.'],
        ['volume-2', 'Premium sesler', 'Gönderileri premium ses seçenekleriyle dinle ve okuma deneyimini kişiselleştir.'],
        ['file-text', 'Gönderi özetleme', 'Uzun gönderileri yapay zekâ ile özetle, önemli noktaları hızla keşfet ve dilersen özeti sesli dinle.'],
        ['unlimited-messages', 'Sınırsız mesajlaşma', 'Günlük 50 mesaj kotasına takılmadan sohbetlerine devam et.'],
        ['app-icon', 'Özel uygulama simgesi', 'Desteklenen cihazlarda Ografi uygulama simgesini tarzına göre kişiselleştir.'],
        ['custom-theme', 'Kendi temanı oluştur', 'Renklerini seç, kendi temanı oluştur ve Ografi’yi zevkine göre kişiselleştir.'],
        ['video-avatar', 'Videolu profil resmi', 'Profiline hareket kat; profil resmin yerine video kullan.'],
    ];
@endphp
@section('content')
<div class="ogpro">
    <section class="ogpro-main">
        <div class="ogpro-intro">
            <div class="ogpro-custom-brand"><svg xmlns="http://www.w3.org/2000/svg" viewBox="80 108 890 352" role="img" aria-label="Ografi PRO"><g fill="#0062F5" fill-rule="evenodd"><path d="M85 130Q85 112 103 112H315Q378 112 378 174V180Q378 240 315 240H176V272Q176 290 158 290H103Q85 290 85 272Z M177 172H300Q308 172 308 179Q308 186 300 186H177Q169 186 169 179Q169 172 177 172Z"/><path d="M386 130Q386 112 404 112H616Q679 112 679 174V180Q679 225 632 237L675 277Q687 290 667 290H575Q562 290 552 280L520 240H477V272Q477 290 459 290H404Q386 290 386 272Z M478 172H602Q610 172 610 179Q610 186 602 186H478Q470 186 470 179Q470 172 478 172Z"/><path d="M748 112H905Q966 112 966 172V230Q966 290 905 290H748Q688 290 688 230V172Q688 112 748 112Z M778 172H876Q892 172 892 187V216Q892 231 876 231H778Q762 231 762 216V187Q762 172 778 172Z"/></g><g fill="#A6A6A6" fill-rule="evenodd"><path d="M759 245Q747 242 739 259L715 330Q706 356 733 368Q762 379 789 351L808 316Q814 302 800 299Q789 296 781 311Q769 339 757 345Q741 351 744 334L769 262Q775 249 759 245Z M791 203Q789 190 772 189L765 192Q751 171 724 176Q698 181 688 217L678 243L664 245Q649 248 654 264Q657 271 668 272L652 315Q640 344 627 345Q612 349 615 338L641 260Q647 242 629 243Q617 242 611 251Q581 236 564 252Q551 264 542 297L529 332Q516 350 510 345Q504 342 508 335L522 297Q532 273 508 264L486 254Q489 232 472 232Q451 227 448 249Q446 260 453 268L433 321Q422 343 399 351L429 258Q431 245 413 245L400 255Q375 234 348 253Q334 265 330 287L319 315Q310 326 297 326L326 242Q335 211 308 193Q283 176 255 189Q229 197 217 230L189 310Q178 345 201 360Q245 387 283 350Q298 355 314 348Q320 366 337 371Q300 378 291 396Q277 420 302 442Q336 462 369 428Q384 408 388 384Q438 370 459 327L477 285Q496 291 486 306L477 333Q468 359 501 370Q522 375 537 360Q564 381 591 360Q610 378 632 370L609 436Q603 451 626 454Q636 454 640 443L700 270L720 269Q735 266 731 255Q729 245 711 245L723 207Q731 195 738 204Q741 211 737 222Q746 235 765 222Q785 230 791 210Z M346 395Q342 419 329 422Q316 425 319 411Q322 402 346 395Z M593 271Q606 276 597 296L587 330Q579 349 566 345Q557 343 562 334L577 289Q582 270 593 271Z M382 270Q395 274 387 294L375 327Q366 349 349 345Q341 343 345 334L366 276Q372 267 382 270Z M289 214Q300 220 293 238L270 299Q250 294 245 318Q245 329 254 336Q235 351 221 336Q216 330 219 325L250 232Q263 201 281 210Z"/></g></svg></div>
            <h1>Hayal et, keşfet,<br><em>kendin ol!</em></h1>
            <p>Bir düşünce, bir renk, bir gülümseme… Her şey küçük bir merakla başlar. Ografi'de kendine ait bir dünya kur, sevdiğin şeyleri paylaş ve içindeki heyecanı özgürce göster.</p>
            <div class="ogpro-hero-actions"><a href="#ogpro-benefit-title" class="ogpro-discover">Neler yapabilirim? <x-redesign.icon name="arrow-right" /></a><a href="#pro-planlar" class="ogpro-quiet-link">PRO'yu incele</a></div>
        </div>
        <div class="ogpro-play" aria-hidden="true">
            <div class="ogpro-orbit"></div>
            <div class="ogpro-play-profile">
                <div class="ogpro-play-cover"><span>✦</span><span>✧</span></div>
                <div class="ogpro-play-avatar"><x-redesign.icon name="user-round" /></div>
                <div class="ogpro-play-name">Tam da ben! <span class="ogpro-mini-pro">PRO</span></div>
                <small>@benimdunyam</small>
                <div class="ogpro-play-line"></div><div class="ogpro-play-line short"></div>
                <div class="ogpro-play-emojis"><span>💙</span><span>🥳</span><span>✨</span></div>
            </div>
            <div class="ogpro-sticker ogpro-sticker-one"><x-redesign.icon name="palette" /></div>
            <div class="ogpro-sticker ogpro-sticker-two">🚀</div>
            <div class="ogpro-sticker ogpro-sticker-three">✦</div>
            <div class="ogpro-sticker ogpro-sticker-four">💬</div>
            <span class="ogpro-play-note">Biraz daha sen!</span>
        </div>
    </section>
    <section class="ogpro-benefits" aria-labelledby="ogpro-benefit-title">
        <div class="ogpro-benefit-heading"><span>PRO AYRICALIKLARI</span><h2 id="ogpro-benefit-title">Ografi'yi kendine göre yaşa.</h2><p>Üyeliğinle açılan tüm özellikleri keşfet.</p></div>
        <div class="ogpro-feature-grid">
            @foreach ($features as [$icon,$title,$desc])
                <article class="ogpro-benefit">
                    <div class="ogpro-art ogpro-art-{{ $loop->index }} ogpro-art-kind-{{ $icon }}" aria-hidden="true">
                        @switch($icon)
                            @case('eye-off')
                                <div class="ogpro-mini-feed"><i></i><i></i><i></i><div class="ogpro-mini-ad"><x-redesign.icon name="eye-off" /></div></div>
                                @break
                            @case('badge-check')
                                <div class="ogpro-mini-profile"><span class="ogpro-mini-avatar"><x-redesign.icon name="user-round" /></span><div><strong>Senin profilin</strong><span class="ogpro-mini-pro">PRO</span><i></i></div></div>
                                @break
                            @case('palette')
                                <div class="ogpro-swatches"><i style="--sw:#0062F5"></i><i style="--sw:#8759dc"></i><i style="--sw:#ec668b"></i><i style="--sw:#36a990"></i><i style="--sw:#e8a345"></i></div>
                                @break
                            @case('smile')
                                <div class="ogpro-mini-reactions"><span>😍</span><span>🔥</span><span>🥳<small>PRO</small></span><span>💎<small>PRO</small></span></div>
                                @break
                            @case('at-sign')
                                <div class="ogpro-mini-name"><b>@</b><span>seninadin</span><x-redesign.icon name="check" /></div>
                                @break
                            @case('sparkles')
                                <div class="ogpro-mini-support"><x-redesign.icon name="heart" /><x-redesign.icon name="sparkles" /></div>
                                @break
                            @case('users')
                                <div class="ogpro-mini-accounts"><span><x-redesign.icon name="user-round" /></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h15l-4-4M20 16H5l4 4"/></svg><span><x-redesign.icon name="user-round" /></span></div>
                                @break
                            @case('pin')
                                <div class="ogpro-pin-preview">
                                    @for ($i = 0; $i < 3; $i++)
                                        <span><x-redesign.icon name="pin" /><i></i><i></i></span>
                                    @endfor
                                </div>
                                @break
                            @case('coauthors')
                                <div class="ogpro-coauthors-preview">
                                    @for ($i = 0; $i < 5; $i++)
                                        <span><x-redesign.icon name="user-round" /></span>
                                    @endfor
                                    <small class="ogpro-mini-pro">PRO</small>
                                </div>
                                @break
                            @case('volume-2')
                                <div class="ogpro-mini-audio"><span><svg viewBox="0 0 24 24" fill="currentColor"><path d="M9 5v14l11-7z"/></svg></span><div class="ogpro-wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><small class="ogpro-mini-pro">PRO</small></div>
                                @break
                            @case('file-text')
                                <div class="ogpro-mini-summary"><i></i><i></i><i></i><span><x-redesign.icon name="sparkles" /> Özet</span></div>
                                @break
                            @case('unlimited-messages')
                                <div class="ogpro-message-preview">
                                    <span class="ogpro-message-bubble ogpro-message-in"><i></i><i></i></span>
                                    <span class="ogpro-message-bubble ogpro-message-out"><i></i><i></i></span>
                                    <span class="ogpro-message-infinity"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12c-2-3-3.5-5-6-5a5 5 0 0 0 0 10c2.5 0 4-2 6-5s3.5-5 6-5a5 5 0 0 1 0 10c-2.5 0-4-2-6-5Z"/></svg></span>
                                    <small class="ogpro-mini-pro">PRO</small>
                                </div>
                                @break
                            @case('app-icon')
                                <div class="ogpro-icon-preview"><span style="--app:#0866ef"><b>O</b></span><span style="--app:#8759dc"><b>O</b><small>✓</small></span><span style="--app:#36a990"><b>O</b></span></div>
                                @break
                            @case('custom-theme')
                                <div class="ogpro-theme-preview"><div class="ogpro-theme-window"><i></i><i></i><i></i><span></span></div><div class="ogpro-theme-wheel"><b></b></div></div>
                                @break
                            @case('video-avatar')
                                <div class="ogpro-video-preview"><div class="ogpro-video-avatar"><x-redesign.icon name="user-round" /></div><span class="ogpro-video-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M9 5v14l11-7z"/></svg></span><small class="ogpro-mini-pro">PRO</small></div>
                                @break
                        @endswitch
                    </div>
                    <div class="ogpro-benefit-copy"><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
                </article>
            @endforeach
        </div>
    </section>
    <section class="ogpro-join">
        <div class="ogpro-join-copy">
            <span class="ogpro-kicker">KÜÇÜK BİR RİCAMIZ VAR...</span>
            <h2>Şey... Bir de <em>PRO var.</em></h2>
            <p>Ografi'yi daha güzel bir yer yapmak için çok heyecanlıyız! Eğer hoşuna giderse, bu küçük yolculuğumuza PRO ile destek olabilirsin.</p>
            <p>Ama hiç mecbur değilsin. Burada olman bile bizi mutlu ediyor.</p>
            <a class="ogpro-free-link" href="{{ route('posts.index') }}">Ücretsiz devam et <x-redesign.icon name="arrow-right" /></a>
        </div>
        <div class="ogpro-pricing" id="pro-planlar">
            <div class="ogpro-price-head">
                
                <h2>Belki ilgini çeker?</h2>
                <p>İki küçük seçeneğimiz var. Özellikleri aynı.</p>
            </div>
            @if (auth()->user()?->isPro())
                <p class="ogpro-active"><x-redesign.icon name="check" /> PRO üyeliğin aktif.</p>
            @endif
            <form action="{{ route('settings.section', 'pro') }}" method="GET" class="ogpro-form">
                <fieldset>
                    <legend class="ogpro-sr">Abonelik dönemi</legend>
                    <label class="ogpro-option">
                        <input type="radio" name="plan" value="yearly">
                        <span class="ogpro-radio"></span>
                        <span class="ogpro-option-info"><b>Yıllık</b><small>{{ $money($yearly) }} / yıl</small></span>
                        @if ($saving > 0)<span class="ogpro-saving">%{{ $saving }} avantaj</span>@endif
                        <span class="ogpro-option-price">{{ $money($yearly / 12) }}<small>/ ay</small></span>
                    </label>
                    <label class="ogpro-option">
                        <input type="radio" name="plan" value="monthly" checked>
                        <span class="ogpro-radio"></span>
                        <span class="ogpro-option-info"><b>Aylık</b><small>1 aylık üyelik</small></span>
                        <span class="ogpro-option-price">{{ $money($monthly) }}<small>/ ay</small></span>
                    </label>
                </fieldset>
                <button class="ogpro-button" type="submit">{{ auth()->user()?->isPro() ? 'Üyeliğini uzat' : 'PRO ile devam et' }} <x-redesign.icon name="arrow-right" /></button>
                <button class="ogpro-button" style="margin-top:8px;background:var(--p-ink);color:var(--p-card)" type="submit" formaction="{{ route('pro.checkout.test') }}">Google Pay ile dene (Test)</button>
            </form>
            <div class="ogpro-payment"><x-redesign.icon name="shield" /><span>Havale / EFT ile ödeme.<br>Üyeliğin ödeme onayından sonra başlar.</span></div>
            <div class="ogpro-terms"><a href="{{ route('settings.section','pro') }}">Aboneliğini yönet</a><span>·</span><a href="{{ route('contacts') }}">Yardım al</a></div>
        </div>
    </section>
    <section class="ogpro-more">
        <div class="ogpro-compare">
            <h2>Farkı keşfet.</h2>
            <table><thead><tr><th>Özellikler</th><th>Ücretsiz</th><th>PRO</th></tr></thead><tbody>
                <tr><td>İçerik okuma ve paylaşma</td><td>✓</td><td>✓</td></tr>
                @foreach ($features as [$icon,$title,$desc])
                    @if ($icon === 'unlimited-messages')
                        <tr><td>Günlük mesaj hakkı</td><td>50</td><td>Sınırsız</td></tr>
                    @elseif ($icon === 'pin')
                        <tr><td>Profilde sabitlenen gönderi</td><td>1</td><td>3</td></tr>
                    @elseif ($icon === 'users')
                        <tr><td>Çoklu hesap kullanımı</td><td>2 hesap</td><td>2 hesap</td></tr>
                    @elseif ($icon === 'coauthors')
                        <tr><td>Gönderi başına ortak yazar</td><td>1</td><td>4</td></tr>
                    @else
                        <tr><td>{{ $title }}</td><td>—</td><td>✓</td></tr>
                    @endif
                @endforeach
            </tbody></table>
        </div>
        <div class="ogpro-faq">
            <div class="ogpro-faq-head"><span class="ogpro-faq-symbol"><x-redesign.icon name="message-circle" /></span><div><h2>Merak edilenler</h2><p>PRO üyeliği hakkında bilmen gerekenler.</p></div></div>
            <details><summary><span>PRO üyeliğim ne zaman başlar?</span><span class="ogpro-faq-plus" aria-hidden="true"></span></summary><p>Ödemen yönetici tarafından onaylandığında üyelik süren başlar.</p></details>
            <details><summary><span>Üyeliğimi nereden yönetebilirim?</span><span class="ogpro-faq-plus" aria-hidden="true"></span></summary><p><a href="{{ route('settings.section','pro') }}">Abonelik ayarlarından</a> ödeme taleplerini ve üyelik süreni takip edebilirsin.</p></details>
            <details><summary><span>PRO ile mesaj sınırı kalkıyor mu?</span><span class="ogpro-faq-plus" aria-hidden="true"></span></summary><p>Evet. Normal üyelerin günlük 50 mesaj hakkı Türkiye saatiyle gece 00.00'da yenilenir. Aktif PRO üyelerinde günlük kota yoktur. Topluluğu koruyan spam önlemleri tüm üyeler için geçerlidir.</p></details>
            <details><summary><span>Hesap açmam gerekiyor mu?</span><span class="ogpro-faq-plus" aria-hidden="true"></span></summary><p>Planları herkes görebilir. PRO üyeliği başlatmak için hesabına giriş yapman gerekir.</p></details>
        </div>
    </section>
</div>
<style>
.ogpro{--p-card:var(--card,#fff);--p-ink:var(--ink,#172033);--p-muted:var(--muted,#667085);--p-line:var(--line,#e6e9ef);--p-blue:#0b5dd7;color:var(--p-ink);max-width:100%;margin:0 auto 44px;font-family:inherit}
.ogpro *{box-sizing:border-box}.ogpro-main{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);align-items:center;gap:32px;padding:38px 34px;background:var(--p-card);border-radius:24px;overflow:hidden;position:relative}
.ogpro-intro{min-width:0}.ogpro-mark{display:grid;place-items:center;width:75px;height:75px;margin-bottom:12px;background:radial-gradient(circle,#dcefff,transparent 72%)}.ogpro-mark svg{width:70px;height:70px;filter:drop-shadow(0 7px 8px #076cf52b)}
.ogpro-brand{display:flex;align-items:center;gap:7px;font-size:21px;font-weight:700;letter-spacing:-.6px}.ogpro-brand span{font-size:11px;letter-spacing:1px;padding:4px 7px;border-radius:5px;background:#0b5dd7;color:#fff}
.ogpro-intro h1{font-size:clamp(29px,3.3vw,47px);line-height:1.13;letter-spacing:-1.8px;font-weight:750;margin:16px 0 12px;color:var(--p-ink)}.ogpro-intro>p{font-size:15px;line-height:1.65;margin:0;color:var(--p-muted);max-width:410px}
.ogpro-features{display:grid;gap:15px;margin-top:30px}.ogpro-feature{display:flex;align-items:center;gap:12px}.ogpro-feature-icon{display:grid;place-items:center;width:39px;height:39px;background:#e8f2ff;color:#0b5dd7;border-radius:12px;flex:none}.ogpro-feature-icon svg{width:21px;height:21px}.ogpro-feature h3{font-size:14px;line-height:1.4;margin:0 0 3px;font-weight:650}.ogpro-feature p{font-size:12px;line-height:1.5;color:var(--p-muted);margin:0}
.ogpro-pricing{border:1px solid var(--p-line);border-radius:22px;padding:24px 20px;background:var(--p-card);box-shadow:0 8px 38px #152e5510;min-width:0;scroll-margin-top:80px}.ogpro-kicker{font-size:10px;letter-spacing:1.6px;font-weight:700;color:var(--accent,#0b5dd7)}.ogpro-price-head h2{font-size:26px;letter-spacing:-.8px;margin:7px 0}.ogpro-price-head p{font-size:13px;color:var(--p-muted);margin:0 0 22px;line-height:1.5}
.ogpro-form fieldset{padding:0;margin:0;border:0;min-width:0;display:grid;gap:10px}.ogpro-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.ogpro-option{position:relative;display:grid;grid-template-columns:18px minmax(0,1fr) auto;gap:7px 10px;align-items:center;border:1px solid var(--p-line);padding:15px 12px;border-radius:14px;cursor:pointer;transition:border-color .15s,background .15s}.ogpro-option input{position:absolute;opacity:0;inset:0;cursor:pointer}.ogpro-option:has(input:checked){border-color:#0b5dd7;background:color-mix(in srgb,#0b5dd7 5%,var(--p-card));box-shadow:0 0 0 1px #0b5dd7}.ogpro-option:has(input:focus-visible){outline:2px solid #0b5dd7;outline-offset:3px}.ogpro-radio{width:17px;height:17px;border:1.5px solid #a6afbd;border-radius:50%;display:grid;place-items:center;grid-row:1 / span 2}.ogpro-option:has(input:checked) .ogpro-radio{border-color:#0b5dd7}.ogpro-option:has(input:checked) .ogpro-radio:after{content:'';width:9px;height:9px;border-radius:50%;background:#0b5dd7}
.ogpro-option-info{grid-column:2;grid-row:1 / span 2;display:grid;gap:4px}.ogpro-option-info b{font-size:15px}.ogpro-option-info small{font-size:12px;color:var(--p-muted)}.ogpro-option-price{grid-column:3;grid-row:2;text-align:right;font-size:17px;letter-spacing:-.4px;font-weight:700;white-space:nowrap}.ogpro-option-price small{font-size:11px;font-weight:400;display:block;color:var(--p-muted);letter-spacing:0}.ogpro-saving{grid-column:3;grid-row:1;justify-self:end;font-size:10px;color:#087747;background:#e2f6eb;border-radius:5px;padding:3px 5px;white-space:nowrap}
.ogpro-button{width:100%;display:flex;justify-content:center;align-items:center;gap:9px;min-height:48px;border:0;border-radius:13px;background:#0b5dd7;color:#fff;font-size:15px;font-weight:650;margin-top:18px;cursor:pointer}.ogpro-button:hover{background:#084ba9}.ogpro-button svg{width:17px;height:17px}.ogpro-payment{display:flex;justify-content:center;align-items:center;gap:8px;margin:16px 0 20px;color:var(--p-muted);font-size:11px;line-height:1.55}.ogpro-payment svg{width:19px;height:19px;flex:none}.ogpro-terms{display:flex;justify-content:center;gap:9px;font-size:12px;flex-wrap:wrap;color:var(--p-muted)}.ogpro-terms a,.ogpro-faq a{color:var(--accent,#0b5dd7)}.ogpro-active{display:flex;gap:8px;align-items:center;font-size:13px;color:var(--accent,#0b5dd7)}
.ogpro-more{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px}.ogpro-compare,.ogpro-faq{background:var(--p-card);border-radius:20px;padding:24px;min-width:0}.ogpro-more h2{font-size:21px;letter-spacing:-.5px;margin:0 0 18px}.ogpro-compare table{width:100%;border-collapse:collapse;font-size:13px}.ogpro-compare th,.ogpro-compare td{text-align:center;padding:11px 5px;border-bottom:1px solid var(--p-line)}.ogpro-compare th:first-child,.ogpro-compare td:first-child{text-align:left}.ogpro-compare td:last-child{color:var(--accent,#0b5dd7);font-weight:700}.ogpro-faq details{border-bottom:1px solid var(--p-line);padding:14px 0}.ogpro-faq summary{font-size:14px;cursor:pointer;font-weight:550}.ogpro-faq p{font-size:13px;line-height:1.6;color:var(--p-muted);margin:10px 0}
@media(max-width:1000px){.ogpro-main{grid-template-columns:1fr;gap:26px;padding:26px}.ogpro-intro h1{font-size:36px}.ogpro-more{grid-template-columns:1fr}}@media(max-width:540px){.ogpro-main{padding:20px 16px;border-radius:18px}.ogpro-pricing{padding:20px 14px}.ogpro-intro h1{font-size:32px;letter-spacing:-1px}.ogpro-feature p{font-size:12px}.ogpro-compare,.ogpro-faq{padding:18px 16px}.ogpro-option-price{font-size:15px}}

/* Compact hero and visual, responsive benefit cards. */
.ogpro-main{gap:42px;padding:40px 36px;align-items:center}
.ogpro-intro h1{max-width:460px}
.ogpro-benefits{margin-top:12px;padding:28px;background:var(--p-card);border-radius:20px}
.ogpro-benefit-heading{margin-bottom:20px}
.ogpro-benefit-heading>span{font-size:10px;font-weight:700;letter-spacing:1.5px;color:var(--accent,#0b5dd7)}
.ogpro-benefit-heading h2{font-size:25px;line-height:1.25;letter-spacing:-.6px;margin:7px 0}
.ogpro-benefit-heading p{margin:0;font-size:14px;color:var(--p-muted)}
.ogpro-feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.ogpro-benefit{min-width:0;border:1px solid var(--p-line);border-radius:14px;overflow:hidden;background:var(--p-card)}
.ogpro-art{height:116px;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden;background:color-mix(in srgb,#1673ef 7%,var(--p-card));padding:14px}
.ogpro-art-1{background:color-mix(in srgb,#778ee8 9%,var(--p-card))}
.ogpro-art-2{background:color-mix(in srgb,#9366e4 8%,var(--p-card))}
.ogpro-art-3{background:color-mix(in srgb,#e6a12e 9%,var(--p-card))}
.ogpro-art-4{background:color-mix(in srgb,#35a5cb 8%,var(--p-card))}
.ogpro-art-5{background:color-mix(in srgb,#e66b95 8%,var(--p-card))}
.ogpro-benefit-copy{padding:15px 14px 17px}
.ogpro-benefit-copy h3{font-size:15px;font-weight:650;line-height:1.4;margin:0 0 6px}
.ogpro-benefit-copy p{font-size:13px;line-height:1.5;color:var(--p-muted);margin:0}
.ogpro-mini-feed{width:130px;padding:13px;display:grid;gap:8px;border-radius:12px;background:var(--p-card);box-shadow:0 5px 16px #142a5010;position:relative}
.ogpro-mini-feed>i{display:block;height:6px;background:var(--p-line);border-radius:8px}.ogpro-mini-feed>i:nth-child(2){width:75%}.ogpro-mini-feed>i:nth-child(3){width:53%}
.ogpro-mini-ad{position:absolute;right:-10px;bottom:-10px;width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#0866ef;color:white;box-shadow:0 4px 10px #0866ef33}
.ogpro-mini-profile{display:flex;align-items:center;gap:10px;padding:11px;background:var(--p-card);border-radius:12px;box-shadow:0 5px 16px #142a5010;white-space:nowrap}
.ogpro-mini-avatar{width:36px;height:36px;border-radius:50%;background:#dceaff;color:#1965d5;display:grid;place-items:center;flex:none}
.ogpro-mini-profile strong{font-size:11px;display:block;margin-bottom:3px}.ogpro-mini-pro,.ogpro-mini-reactions small{background:#0062f5;color:white;border-radius:3px;padding:2px 4px;font-size:8px;font-weight:700}
.ogpro-swatches{display:flex;gap:5px;align-items:center}.ogpro-swatches i{width:27px;height:40px;border-radius:8px;background:var(--sw);box-shadow:0 4px 9px #0001;transform:rotate(-8deg)}.ogpro-swatches i:nth-child(even){transform:rotate(8deg)}
.ogpro-mini-reactions{display:flex;gap:5px;align-items:center}.ogpro-mini-reactions>span{position:relative;display:grid;place-items:center;width:36px;height:42px;font-size:24px;background:var(--p-card);border-radius:9px;box-shadow:0 4px 12px #142a5010}.ogpro-mini-reactions small{position:absolute;bottom:-4px;right:-2px;font-size:7px}
.ogpro-mini-name{display:flex;align-items:center;gap:8px;background:var(--p-card);padding:12px;border-radius:10px;box-shadow:0 5px 16px #142a5010;font-size:13px}.ogpro-mini-name b,.ogpro-mini-name svg{color:#0866ef}.ogpro-mini-name svg{width:17px;height:17px}
.ogpro-mini-support{display:flex;align-items:center;gap:5px;color:#e75e89}.ogpro-mini-support svg:first-child{width:62px;height:62px;fill:#f9a7bf;stroke-width:1.4}.ogpro-mini-support svg:last-child{width:28px;height:28px}
@media(max-width:850px){.ogpro-feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ogpro-main{padding:26px;gap:24px}}
@media(max-width:540px){.ogpro-main{padding:20px 16px;gap:22px}.ogpro-benefits{padding:17px 12px}.ogpro-feature-grid{gap:8px}.ogpro-art{height:94px;padding:6px}.ogpro-benefit-copy{padding:11px 10px}.ogpro-benefit-copy h3{font-size:14px}.ogpro-benefit-copy p{font-size:12px}.ogpro-mini-reactions{gap:3px}.ogpro-mini-reactions>span{width:28px;height:35px;font-size:19px}.ogpro-swatches i{width:21px;height:34px}.ogpro-benefit-heading h2{font-size:21px}.ogpro-mini-profile{gap:6px;padding:8px}.ogpro-mini-avatar{width:27px;height:27px}.ogpro-mini-name{padding:8px;gap:4px}}
@media(max-width:340px){.ogpro-feature-grid{grid-template-columns:1fr}}

/* PRO FAQ: native accessible accordion with compact theme-matched rows. */
.ogpro-faq .ogpro-faq-head{display:flex;align-items:center;gap:12px;margin-bottom:20px}
.ogpro-faq .ogpro-faq-head h2{margin:0 0 3px;font-size:21px;line-height:1.3}
.ogpro-faq .ogpro-faq-head p{margin:0;font-size:13px;color:var(--p-muted)}
.ogpro-faq-symbol{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;background:color-mix(in srgb,#0062f5 10%,var(--p-card));color:var(--accent,#0062f5);flex:none}
.ogpro-faq-symbol svg{width:22px;height:22px}
.ogpro-faq details{padding:0;margin:0 0 8px;border:1px solid var(--p-line);border-radius:11px;background:var(--p-card);overflow:hidden;transition:border-color .16s,background .16s}
.ogpro-faq details:last-child{margin-bottom:0}
.ogpro-faq summary{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:52px;padding:12px 14px;list-style:none;font:500 14px/20px var(--font,inherit);color:var(--p-ink)}
.ogpro-faq summary::-webkit-details-marker{display:none}
.ogpro-faq summary::marker{content:""}
.ogpro-faq summary:hover{background:var(--chip)}
.ogpro-faq summary:focus-visible{outline:2px solid var(--accent,#0062f5);outline-offset:-3px;border-radius:10px}
.ogpro-faq-plus{width:26px;height:26px;border-radius:50%;background:var(--chip);position:relative;flex:none;color:var(--p-muted)}
.ogpro-faq-plus::before,.ogpro-faq-plus::after{content:"";position:absolute;top:50%;left:50%;width:10px;height:1.5px;background:currentColor;border-radius:2px;transform:translate(-50%,-50%);transition:transform .18s,opacity .18s}
.ogpro-faq-plus::after{transform:translate(-50%,-50%) rotate(90deg)}
.ogpro-faq details[open]{border-color:color-mix(in srgb,var(--accent,#0062f5) 35%,var(--p-line))}
.ogpro-faq details[open] summary{color:var(--accent,#0062f5)}
.ogpro-faq details[open] .ogpro-faq-plus{color:var(--accent,#0062f5);background:color-mix(in srgb,var(--accent,#0062f5) 10%,var(--p-card))}
.ogpro-faq details[open] .ogpro-faq-plus::after{transform:translate(-50%,-50%) rotate(0deg);opacity:0}
.ogpro-faq details>p{margin:0;padding:0 14px 15px;font-size:13px;line-height:1.65;color:var(--p-muted)}
@media(prefers-reduced-motion:reduce){.ogpro-faq details,.ogpro-faq-plus::before,.ogpro-faq-plus::after{transition:none}}

/* Discovery-first hero; subscription follows the benefits. */
.ogpro-main{background:radial-gradient(ellipse at 85% 50%,color-mix(in srgb,#a9d5ff 32%,var(--p-card)),transparent 56%),var(--p-card);padding:42px 36px;gap:20px;min-height:350px}
.ogpro-intro h1{font-size:clamp(36px,4.5vw,56px);letter-spacing:-2px;line-height:1.1;margin:16px 0}
.ogpro-intro h1 em{font-style:normal;color:var(--accent,#0062f5)}
.ogpro-intro>p{max-width:470px;font-size:15px;line-height:1.75}
.ogpro-mark{width:48px;height:48px;margin-bottom:8px}.ogpro-mark svg{width:46px;height:46px}
.ogpro-hero-actions{display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin-top:22px}
.ogpro-discover{display:inline-flex;align-items:center;gap:9px;padding:12px 16px;border-radius:24px;background:#0b5dd7;color:#fff;font-size:14px;font-weight:600}
.ogpro-discover svg{width:16px;height:16px}.ogpro-quiet-link{font-size:13px;color:var(--p-muted);padding:8px}
.ogpro-play{position:relative;min-height:310px;display:grid;place-items:center;isolation:isolate}
.ogpro-orbit{position:absolute;width:86%;aspect-ratio:1;border-radius:50%;border:1px dashed #76b9f777;transform:rotate(-18deg);z-index:-1}
.ogpro-play-profile{width:210px;max-width:72%;padding:10px 10px 15px;border-radius:21px;background:var(--p-card);border:1px solid var(--p-line);box-shadow:0 18px 55px #2165b520;transform:rotate(-5deg)}
.ogpro-play-cover{height:74px;border-radius:13px;background:linear-gradient(135deg,#a8d8ff,#d9c7ff 60%,#ffe0c0);display:flex;align-items:center;justify-content:space-evenly;color:#fff;font-size:30px}
.ogpro-play-avatar{display:grid;place-items:center;width:45px;height:45px;border-radius:50%;background:#e5efff;color:#2563c9;border:3px solid var(--p-card);margin:-19px 0 5px 8px;position:relative}.ogpro-play-avatar svg{width:25px;height:25px}
.ogpro-play-name{display:flex;align-items:center;gap:5px;font-size:15px;font-weight:700;margin:0 8px}
.ogpro-play-profile>small{font-size:11px;color:var(--p-muted);margin:0 8px}
.ogpro-play-line{height:7px;border-radius:8px;background:var(--p-line);margin:10px 8px 0}.ogpro-play-line.short{width:55%;margin-top:6px}
.ogpro-play-emojis{display:flex;gap:7px;margin:12px 8px 0}.ogpro-play-emojis span{background:var(--chip);padding:5px 9px;border-radius:15px;font-size:18px}
.ogpro-sticker{position:absolute;display:grid;place-items:center;box-shadow:0 8px 20px #2453a321;border-radius:18px;width:55px;height:55px;font-size:30px;animation:ogpro-float 4s ease-in-out infinite}
.ogpro-sticker-one{left:5%;top:18%;background:#e8ddff;color:#885acb;transform:rotate(-12deg)}.ogpro-sticker-one svg{width:29px;height:29px}
.ogpro-sticker-two{right:5%;top:8%;background:#fff0d7;animation-delay:-1s;transform:rotate(12deg)}
.ogpro-sticker-three{left:9%;bottom:11%;background:#dff6ee;color:#37a68a;animation-delay:-2s}
.ogpro-sticker-four{right:3%;bottom:20%;background:#ffe2eb;animation-delay:-3s}
.ogpro-play-note{position:absolute;bottom:0;right:13%;font-size:14px;font-weight:600;color:var(--accent,#0062f5);transform:rotate(5deg)}
@keyframes ogpro-float{0%,100%{translate:0 0}50%{translate:0 -8px}}
.ogpro-join{margin-top:12px;padding:28px;background:var(--p-card);border-radius:20px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:center;gap:30px}
.ogpro-join-copy h2{font-size:28px;letter-spacing:-.7px;line-height:1.25;margin:10px 0}.ogpro-join-copy p{font-size:14px;line-height:1.7;color:var(--p-muted);max-width:380px}
#ogpro-benefit-title{scroll-margin-top:85px}
@media(max-width:1000px){.ogpro-main{grid-template-columns:1fr 1fr;padding:26px;gap:12px}.ogpro-play{min-height:280px}}
@media(max-width:700px){.ogpro-main,.ogpro-join{grid-template-columns:1fr;padding:22px 18px}.ogpro-intro h1{font-size:38px;letter-spacing:-1.4px}.ogpro-play{min-height:265px;max-width:360px;width:100%;margin:auto}.ogpro-join{gap:14px}.ogpro-join-copy h2{font-size:23px}}
@media(prefers-reduced-motion:reduce){.ogpro-sticker{animation:none}}
.ogpro-custom-brand{width:140px;max-width:75%;margin-bottom:12px}.ogpro-custom-brand svg{display:block;width:100%;height:auto}

.ogpro-join{grid-template-columns:1fr;justify-items:center;text-align:center;padding:38px 24px;gap:24px}
.ogpro-join-copy{max-width:560px}
.ogpro-join-heart{width:68px;height:55px;margin:0 auto 12px}
.ogpro-join-heart svg{width:100%;height:100%}
.ogpro-join-copy h2{font-size:clamp(26px,4vw,38px);line-height:1.18;letter-spacing:-1px}
.ogpro-join-copy h2 em{font-style:normal;color:var(--accent,#0062f5)}
.ogpro-join-copy p{max-width:480px;margin:12px auto;line-height:1.7}
.ogpro-free-link{display:inline-flex;align-items:center;gap:8px;margin-top:8px;padding:10px 17px;border-radius:24px;background:var(--chip);color:var(--ink);font-size:14px;font-weight:500}
.ogpro-free-link svg{width:16px;height:16px}
.ogpro-optional{width:min(100%,440px);border:1px solid var(--p-line);border-radius:12px;text-align:left;scroll-margin-top:85px}
.ogpro-optional summary{display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:pointer;padding:13px 16px;list-style:none}
.ogpro-optional summary::-webkit-details-marker{display:none}
.ogpro-optional summary b,.ogpro-optional summary small{display:block}
.ogpro-optional summary b{font-size:14px;font-weight:500}
.ogpro-optional summary small{font-size:12px;color:var(--p-muted);margin-top:4px}
.ogpro-optional summary svg{width:18px;height:18px;color:var(--p-muted);flex:none}
.ogpro-optional[open] summary svg{transform:rotate(180deg)}
.ogpro-optional .ogpro-pricing{border:0;border-top:1px solid var(--p-line);border-radius:0 0 12px 12px;box-shadow:none;padding:18px 16px}
@media(max-width:700px){.ogpro-join{padding:26px 16px}}

.ogpro-join{grid-template-columns:minmax(0,1fr) minmax(0,1fr);justify-items:stretch;text-align:left;padding:28px;gap:32px}
.ogpro-join-copy{align-self:center;max-width:460px}
.ogpro-join-copy h2{font-size:clamp(25px,3vw,34px);margin:12px 0}
.ogpro-join-copy p{margin:12px 0;max-width:410px}
.ogpro-join .ogpro-pricing{box-shadow:none;border-radius:14px;padding:20px;background:var(--p-card)}
.ogpro-join .ogpro-price-head h2{font-size:21px}
.ogpro-join .ogpro-option{padding:12px;border-radius:10px}
.ogpro-join .ogpro-option:has(input:checked){border-color:var(--p-muted);box-shadow:none;background:var(--chip)}
.ogpro-join .ogpro-button{background:var(--chip);color:var(--p-ink);border:1px solid var(--p-line);border-radius:10px}
.ogpro-join .ogpro-button:hover{background:#0b5dd7;color:white}
@media(max-width:700px){.ogpro-join{grid-template-columns:1fr;gap:18px;padding:22px 16px}}

.ogpro-art-6{background:color-mix(in srgb,#4588ed 8%,var(--p-card))}
.ogpro-art-7{background:color-mix(in srgb,#8b72df 8%,var(--p-card))}
.ogpro-art-8{background:color-mix(in srgb,#35ad91 8%,var(--p-card))}
.ogpro-mini-accounts,.ogpro-mini-audio,.ogpro-mini-summary{background:var(--p-card);border-radius:12px;padding:12px;box-shadow:0 5px 16px #142a5010}
.ogpro-mini-accounts{display:flex;align-items:center;gap:9px;color:#1965d5}
.ogpro-mini-accounts span{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#dceaff}
.ogpro-mini-accounts span:last-child{background:#e9e0ff;color:#8759dc}
.ogpro-mini-accounts svg{width:19px;height:19px}
.ogpro-mini-audio{display:flex;align-items:center;gap:8px}
.ogpro-mini-audio>span{width:30px;height:30px;display:grid;place-items:center;background:#8759dc;color:#fff;border-radius:50%}
.ogpro-mini-audio svg{width:17px;height:17px}
.ogpro-wave{display:flex;gap:3px;align-items:center;height:32px}
.ogpro-wave i{width:3px;height:14px;border-radius:4px;background:#8759dc}
.ogpro-wave i:nth-child(2n){height:24px}.ogpro-wave i:nth-child(3n){height:30px}
.ogpro-mini-summary{width:128px;display:grid;gap:6px}
.ogpro-mini-summary>i{height:5px;border-radius:4px;background:var(--p-line)}
.ogpro-mini-summary>i:nth-child(2){width:80%}.ogpro-mini-summary>i:nth-child(3){width:58%}
.ogpro-mini-summary>span{display:flex;align-items:center;gap:5px;color:#249a80;font-size:11px;font-weight:600;margin-top:3px}
.ogpro-mini-summary svg{width:15px;height:15px}
@media(max-width:540px){.ogpro-mini-accounts,.ogpro-mini-audio,.ogpro-mini-summary{padding:8px}.ogpro-mini-accounts{gap:6px}.ogpro-mini-accounts span{width:28px;height:28px}.ogpro-mini-audio{gap:5px}.ogpro-wave{gap:2px}}

.ogpro-art-9{background:color-mix(in srgb,#5c8eea 8%,var(--p-card))}
.ogpro-art-10{background:color-mix(in srgb,#ec668b 8%,var(--p-card))}
.ogpro-mini-app-icons{display:flex;align-items:center;gap:8px}
.ogpro-mini-app-icons>span{position:relative;display:grid;place-items:center;width:38px;height:38px;border-radius:11px;background:var(--app);color:white;box-shadow:0 4px 10px #142a5020}
.ogpro-mini-app-icons b{font-size:23px;font-weight:750;line-height:1}
.ogpro-mini-app-icons small{position:absolute;right:-5px;bottom:-5px;width:17px;height:17px;border-radius:50%;display:grid;place-items:center;background:var(--p-card);color:#36a990;font-size:11px;font-weight:700}
.ogpro-mini-theme{width:134px;padding:11px;border-radius:12px;background:var(--p-card);box-shadow:0 5px 16px #142a5010}
.ogpro-mini-theme>div{display:grid;gap:5px;margin-bottom:10px}
.ogpro-mini-theme>div i{height:5px;border-radius:4px;background:var(--p-line)}
.ogpro-mini-theme>div i:first-child{width:70%;background:#0866ef}
.ogpro-mini-theme>div i:last-child{width:55%}
.ogpro-mini-theme>span{display:flex;gap:6px}
.ogpro-mini-theme>span i{width:20px;height:20px;border-radius:50%;background:var(--tone)}
@media(max-width:540px){.ogpro-mini-app-icons{gap:6px}.ogpro-mini-app-icons>span{width:32px;height:32px}.ogpro-mini-app-icons b{font-size:19px}.ogpro-mini-theme{width:116px;padding:9px}.ogpro-mini-theme>span i{width:17px;height:17px}}

.ogpro-art-9{background:color-mix(in srgb,#508bea 8%,var(--p-card))}
.ogpro-art-10{background:color-mix(in srgb,#e4a14d 8%,var(--p-card))}
.ogpro-art-11{background:color-mix(in srgb,#b477dc 8%,var(--p-card))}
.ogpro-mini-icons{display:flex;gap:7px;align-items:center}
.ogpro-mini-icons span{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:#0866ef;color:#fff;box-shadow:0 4px 10px #142a501c}
.ogpro-mini-icons span:nth-child(2){background:#a477dd;transform:rotate(-7deg)}.ogpro-mini-icons span:nth-child(3){background:#36a990;transform:rotate(7deg)}
.ogpro-mini-icons svg{width:20px;height:20px}
.ogpro-mini-theme{display:flex;align-items:center;gap:10px;padding:12px;background:var(--p-card);border-radius:12px;box-shadow:0 5px 16px #142a5010}
.ogpro-mini-theme>div{display:grid;gap:6px;width:65px}.ogpro-mini-theme i{display:block;height:7px;border-radius:5px;background:#e9a54e}.ogpro-mini-theme i:nth-child(2){width:78%;background:#8759dc}.ogpro-mini-theme i:nth-child(3){width:55%;background:#36a990}
.ogpro-mini-theme>span{width:34px;height:34px;display:grid;place-items:center;border-radius:10px;background:#fff0d9;color:#b77927}.ogpro-mini-theme svg{width:21px;height:21px}
.ogpro-mini-video{position:relative;padding:8px;border-radius:50%;background:var(--p-card);box-shadow:0 5px 16px #142a5010}.ogpro-mini-video>div{display:grid;place-items:center;width:55px;height:55px;border-radius:50%;background:linear-gradient(135deg,#dbeaff,#e8d6ff);color:#8759dc}.ogpro-mini-video>div svg{width:29px;height:29px}
.ogpro-mini-video>span{position:absolute;right:-6px;bottom:4px;display:grid;place-items:center;width:28px;height:28px;border:2px solid var(--p-card);border-radius:50%;background:#8759dc;color:#fff}.ogpro-mini-video>span svg{width:15px;height:15px}.ogpro-mini-video>small{position:absolute;top:0;right:-9px}
@media(max-width:540px){.ogpro-mini-icons span{width:29px;height:29px}.ogpro-mini-theme{padding:8px;gap:6px}.ogpro-mini-theme>div{width:45px}.ogpro-mini-video>div{width:45px;height:45px}}

/* Unique artwork keyed by feature rather than list position. */
.ogpro-art-kind-app-icon{background:color-mix(in srgb,#548cec 9%,var(--p-card))}
.ogpro-art-kind-custom-theme{background:color-mix(in srgb,#e8a345 10%,var(--p-card))}
.ogpro-art-kind-video-avatar{background:color-mix(in srgb,#b477dc 10%,var(--p-card))}
.ogpro-icon-preview{display:flex;align-items:center;gap:9px}
.ogpro-icon-preview>span{position:relative;display:grid;place-items:center;width:40px;height:40px;border-radius:11px;background:var(--app);color:#fff;box-shadow:0 5px 10px #142a501a}
.ogpro-icon-preview>span:first-child{transform:rotate(-9deg)}
.ogpro-icon-preview>span:nth-child(2){width:48px;height:48px;transform:translateY(-4px)}
.ogpro-icon-preview>span:last-child{transform:rotate(9deg)}
.ogpro-icon-preview b{font-size:25px;font-weight:750;line-height:1}
.ogpro-icon-preview small{position:absolute;right:-5px;bottom:-5px;width:18px;height:18px;border:2px solid var(--p-card);border-radius:50%;display:grid;place-items:center;background:#0866ef;color:white;font-size:11px}
.ogpro-theme-preview{position:relative;width:134px;height:76px;display:flex;align-items:center}
.ogpro-theme-window{width:105px;height:66px;border-radius:11px;background:var(--p-card);box-shadow:0 5px 16px #142a5010;padding:11px;display:grid;gap:6px}
.ogpro-theme-window i{display:block;height:5px;border-radius:5px;background:var(--p-line)}
.ogpro-theme-window i:first-child{width:65%;background:#0866ef}
.ogpro-theme-window i:nth-child(3){width:55%}
.ogpro-theme-window span{width:36px;height:12px;border-radius:5px;background:#8759dc}
.ogpro-theme-wheel{position:absolute;right:0;bottom:0;width:47px;height:47px;border:4px solid var(--p-card);border-radius:50%;background:conic-gradient(#ef5d65,#eeb34d,#39b88c,#4385f4,#ae65e8,#ef5d65);box-shadow:0 4px 12px #142a5020;display:grid;place-items:center}
.ogpro-theme-wheel b{width:15px;height:15px;border-radius:50%;background:var(--p-card)}
.ogpro-video-preview{position:relative;display:grid;place-items:center;width:78px;height:78px;border:5px solid var(--p-card);border-radius:50%;background:conic-gradient(#8b63f0,#c8b2ff,#4385f4,#8b63f0);box-shadow:0 5px 16px #142a5015}
.ogpro-video-avatar{display:grid;place-items:center;width:57px;height:57px;border:3px solid var(--p-card);border-radius:50%;background:#ece4ff;color:#8759dc}
.ogpro-video-avatar svg{width:29px;height:29px}
.ogpro-video-play{position:absolute;right:-6px;bottom:-3px;display:grid;place-items:center;width:28px;height:28px;border:2px solid var(--p-card);border-radius:50%;background:#8759dc;color:white}
.ogpro-video-play svg{width:15px;height:15px}
.ogpro-video-preview small{position:absolute;right:-12px;top:0}
@media(max-width:540px){.ogpro-icon-preview{gap:5px}.ogpro-icon-preview>span{width:31px;height:31px}.ogpro-icon-preview>span:nth-child(2){width:37px;height:37px}.ogpro-icon-preview b{font-size:19px}.ogpro-theme-preview{transform:scale(.86)}.ogpro-video-preview{transform:scale(.85)}}
.ogpro-art-kind-unlimited-messages{background:color-mix(in srgb,#36a990 9%,var(--p-card))}
.ogpro-message-preview{position:relative;width:128px;height:76px;background:var(--p-card);border-radius:13px;box-shadow:0 5px 16px #142a5010;padding:11px;display:flex;flex-direction:column;gap:7px;justify-content:center}
.ogpro-message-bubble{display:grid;gap:4px;padding:6px 8px;border-radius:10px;width:66px}
.ogpro-message-in{align-self:flex-start;background:color-mix(in srgb,#36a990 14%,var(--p-card));color:#36a990;border-bottom-left-radius:3px}
.ogpro-message-out{align-self:flex-end;background:#36a990;color:#fff;border-bottom-right-radius:3px}
.ogpro-message-bubble i{height:3px;border-radius:4px;background:currentColor;opacity:.65}
.ogpro-message-bubble i:last-child{width:65%}
.ogpro-message-infinity{position:absolute;right:6px;top:8px;width:30px;height:30px;border:2px solid var(--p-card);display:grid;place-items:center;border-radius:50%;background:#36a990;color:#fff;box-shadow:0 3px 10px #36a99030}
.ogpro-message-infinity svg{width:19px;height:19px}
.ogpro-message-preview>small{position:absolute;bottom:6px;left:11px}
@media(max-width:540px){.ogpro-message-preview{transform:scale(.88)}}
.ogpro-art-kind-pin{background:color-mix(in srgb,#1673ef 8%,var(--p-card))}
.ogpro-pin-preview{width:134px;display:grid;gap:5px}
.ogpro-pin-preview>span{display:flex;align-items:center;gap:6px;background:var(--p-card);border-radius:7px;padding:5px 7px;box-shadow:0 3px 9px #142a5010}
.ogpro-pin-preview svg{width:15px;height:15px;color:var(--p-blue,#0866ef);flex:none}
.ogpro-pin-preview i{height:5px;border-radius:5px;background:color-mix(in srgb,var(--p-muted) 23%,transparent);width:44px}
.ogpro-pin-preview i:last-child{width:22px}
.ogpro-art-kind-coauthors{background:color-mix(in srgb,#36a990 8%,var(--p-card))}
.ogpro-coauthors-preview{position:relative;display:flex;align-items:center;padding:14px 13px;background:var(--p-card);border-radius:12px;box-shadow:0 5px 16px #142a5010}
.ogpro-coauthors-preview>span{width:32px;height:32px;border:2px solid var(--p-card);border-radius:50%;display:grid;place-items:center;background:#dceaff;color:#1965d5}
.ogpro-coauthors-preview>span+span{margin-left:-8px}
.ogpro-coauthors-preview>span:nth-child(even){background:#e9e0ff;color:#8759dc}
.ogpro-coauthors-preview>span:last-of-type{background:#d7f2e9;color:#23866e}
.ogpro-coauthors-preview svg{width:17px;height:17px}
.ogpro-coauthors-preview .ogpro-mini-pro{position:absolute;right:4px;bottom:3px}
@media(max-width:540px){.ogpro-pin-preview{width:110px;gap:3px}.ogpro-pin-preview>span{padding:3px 6px}.ogpro-coauthors-preview{padding:10px 7px}.ogpro-coauthors-preview>span{width:26px;height:26px}.ogpro-coauthors-preview svg{width:14px;height:14px}}
</style>

@endsection
