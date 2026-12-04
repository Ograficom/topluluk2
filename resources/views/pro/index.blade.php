@extends('layouts.app')
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', 'Ografi PRO')
@section('description', 'Ografi PRO ile reklamsız okuma, özel profil rozeti, temalar, emoji ve GIF tepkileri ile özel kullanıcı adı ayrıcalıklarını keşfet.')
@section('canonical', route('pro.index'))
@php
    $prices = config('redesign.pro.prices', []);
    $monthly = (float) ($prices['monthly'] ?? 0);
    $yearly = (float) ($prices['yearly'] ?? 0);
    $saving = $monthly > 0 ? max(0, (int) round(100 * (1 - $yearly / ($monthly * 12)))) : 0;
    $money = fn ($n) => number_format($n, floor($n) == $n ? 0 : 2, ',', '.').' TL';
    $features = [
        ['eye-off', 'Reklamsız deneyim', 'Ana akışta ve sağ sütunda reklam olmadan içerikleri keşfet.'],
        ['badge-check', 'PRO profil rozeti', 'Profilinde ve gönderilerinde PRO üyeliğini göster.'],
        ['palette', 'Özel temalar', 'Ografi’nin vurgu rengini kendi zevkine göre değiştir.'],
        ['smile', 'Özel tepkiler', 'Gönderi ve yorumlarda PRO üyelerine özel emoji ve GIF tepkilerini kullan.'],
        ['at-sign', 'Özel kullanıcı adı', 'Kullanılabilir bir kullanıcı adı seçerek profil adresini kişiselleştir.'],
        ['sparkles', 'Ografi’ye destek', 'Topluluğun gelişimine ve sunucu giderlerine katkıda bulun.'],
    ];
@endphp
@section('content')
<div class="ogpro">
    <section class="ogpro-main">
        <div class="ogpro-intro">
            <div class="ogpro-mark"><svg viewBox="0 0 100 100" width="100" height="100"><path d="M20 15 38 8H65L82 17 94 38 50 92 6 38Z" fill="#1973e8"/><path d="M20 15 38 8H65L82 17 94 38H6Z" fill="#a7dcff"/><path d="M6 38H32L50 92Z" fill="#4aafff"/><path d="M32 38H68L50 92Z" fill="#7cd5ff"/><path d="M68 38H94L50 92Z" fill="#064dc9"/><path d="M38 8 32 38 6 38 20 15Z" fill="#70c6ff"/><path d="M38 8H65L68 38H32Z" fill="#d0efff"/><path d="M65 8 82 17 94 38H68Z" fill="#4a9af2"/></svg></div>
            <div class="ogpro-brand">Ografi <span>PRO</span></div>
            <h1>Senin Ografi'n.<br>Senin kuralların.</h1>
            <p>Sevdiğin içeriklere odaklan. Deneyimini kişiselleştir ve topluluğumuzun geleceğine katkıda bulun.</p>
            <div class="ogpro-features">
                @foreach ($features as [$icon,$title,$desc])
                    <div class="ogpro-feature">
                        <span class="ogpro-feature-icon"><x-redesign.icon :name="$icon" /></span>
                        <div><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="ogpro-pricing" id="pro-planlar">
            <div class="ogpro-price-head">
                <span class="ogpro-kicker">PRO ÜYELİK</span>
                <h2>Planını seç</h2>
                <p>Tüm ayrıcalıklar her iki pakette de dahil.</p>
            </div>
            @if (auth()->user()?->isPro())
                <p class="ogpro-active"><x-redesign.icon name="check" /> PRO üyeliğin aktif.</p>
            @endif
            <form action="{{ route('settings.section', 'pro') }}" method="GET" class="ogpro-form">
                <fieldset>
                    <legend class="ogpro-sr">Abonelik dönemi</legend>
                    <label class="ogpro-option">
                        <input type="radio" name="plan" value="yearly" checked>
                        <span class="ogpro-radio"></span>
                        <span class="ogpro-option-info"><b>Yıllık</b><small>{{ $money($yearly) }} / yıl</small></span>
                        @if ($saving > 0)<span class="ogpro-saving">%{{ $saving }} avantaj</span>@endif
                        <span class="ogpro-option-price">{{ $money($yearly / 12) }}<small>/ ay</small></span>
                    </label>
                    <label class="ogpro-option">
                        <input type="radio" name="plan" value="monthly">
                        <span class="ogpro-radio"></span>
                        <span class="ogpro-option-info"><b>Aylık</b><small>1 aylık üyelik</small></span>
                        <span class="ogpro-option-price">{{ $money($monthly) }}<small>/ ay</small></span>
                    </label>
                </fieldset>
                <button class="ogpro-button" type="submit">{{ auth()->user()?->isPro() ? 'Üyeliğini uzat' : 'PRO’ya geç' }} <x-redesign.icon name="arrow-right" /></button>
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
                @foreach ($features as [$icon,$title,$desc])<tr><td>{{ $title }}</td><td>—</td><td>✓</td></tr>@endforeach
            </tbody></table>
        </div>
        <div class="ogpro-faq">
            <h2>Merak edilenler.</h2>
            <details><summary>PRO üyeliğim ne zaman başlar?</summary><p>Ödemen yönetici tarafından onaylandığında üyelik süren başlar.</p></details>
            <details><summary>Üyeliğimi nereden yönetebilirim?</summary><p><a href="{{ route('settings.section','pro') }}">Abonelik ayarlarından</a> ödeme taleplerini ve üyelik süreni takip edebilirsin.</p></details>
            <details><summary>Hesap açmam gerekiyor mu?</summary><p>Planları herkes görebilir. PRO üyeliği başlatmak için hesabına giriş yapman gerekir.</p></details>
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
</style>
@endsection
