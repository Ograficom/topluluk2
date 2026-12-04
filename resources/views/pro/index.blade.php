@extends('layouts.app')
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', 'Ografi PRO')
@section('description', 'Ografi PRO ile reklamsız okuma, özel profil rozeti ve kişiselleştirilebilir temaları keşfet.')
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
        ['sparkles', 'Ografi’ye destek', 'Topluluğun gelişimine ve sunucu giderlerine katkıda bulun.'],
    ];
@endphp
@section('content')
<div class="og-pro-page">
    <section class="og-pro-hero">
        <div class="og-pro-gem" aria-hidden="true">
            <svg viewBox="0 0 100 100" width="100" height="100"><path d="M20 15 38 8H65L82 17 94 38 50 92 6 38Z" fill="#1973e8"/><path d="M20 15 38 8H65L82 17 94 38H6Z" fill="#a7dcff"/><path d="M6 38H32L50 92Z" fill="#4aafff"/><path d="M32 38H68L50 92Z" fill="#7cd5ff"/><path d="M68 38H94L50 92Z" fill="#064dc9"/><path d="M38 8 32 38 6 38 20 15Z" fill="#70c6ff"/><path d="M38 8H65L68 38H32Z" fill="#d0efff"/><path d="M65 8 82 17 94 38H68Z" fill="#4a9af2"/></svg>
        </div>
        <span class="og-pro-eyebrow">OGRAFİ PRO</span>
        <h1>Ografi'nin ayrıcalıklı dünyası.</h1>
        <p>Reklamsız keşfet, kendine özgü bir görünüm oluştur ve sevdiğin topluluğa destek ol.</p>
        <a class="og-pro-cta" href="#pro-planlar">Planları keşfet</a>
        @if (auth()->user()?->isPro())<p class="og-pro-current">PRO üyeliğin aktif. <a href="{{ route('settings.section','pro') }}">Aboneliğini yönet</a></p>@endif
    </section>
    <section class="og-pro-section" aria-labelledby="pro-fayda">
        <h2 id="pro-fayda">PRO ile daha fazlası</h2>
        <div class="og-pro-grid">
            @foreach ($features as [$icon,$title,$desc])
                <div class="og-pro-feature"><span class="og-pro-icon"><x-redesign.icon :name="$icon" /></span><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
            @endforeach
        </div>
    </section>
    <section class="og-pro-section" id="pro-planlar">
        <h2>Sana uygun planı seç</h2>
        <p class="og-pro-muted">Her iki planda da tüm PRO avantajları dahil.</p>
        <div class="og-pro-grid">
            @foreach (['monthly' => 'Aylık', 'yearly' => 'Yıllık'] as $plan => $label)
                <div @class(['og-pro-plan', 'og-pro-year' => $plan === 'yearly'])>
                    <div class="og-pro-plan-top"><b>{{ $label }}</b>@if ($plan === 'yearly' && $saving > 0)<span>%{{ $saving }} tasarruf</span>@endif</div>
                    <div class="og-pro-price">{{ $money($prices[$plan] ?? 0) }}<small> / {{ $plan === 'yearly' ? 'yıl' : 'ay' }}</small></div>
                    @if ($plan === 'yearly')<p class="og-pro-muted">Ayda {{ $money($yearly / 12) }} karşılığı</p>@else<p class="og-pro-muted">Bir aylık PRO üyeliği</p>@endif
                    <a class="og-pro-cta" href="{{ route('settings.section', ['section' => 'pro', 'plan' => $plan]) }}">{{ auth()->user()?->isPro() ? 'Aboneliği uzat' : 'PRO’ya geç' }}</a>
                </div>
            @endforeach
        </div>
        <p class="og-pro-muted og-pro-payment">Ödeme havale / EFT ile yapılır. Yönetici onayından sonra üyeliğin başlar.</p>
    </section>
    <section class="og-pro-section">
        <h2>Üyelikleri karşılaştır</h2>
        <div class="og-pro-compare"><table><thead><tr><th>Özellik</th><th>Ücretsiz</th><th>PRO</th></tr></thead><tbody>
        <tr><td>İçerik okuma ve paylaşma</td><td>✓</td><td>✓</td></tr>
        @foreach ($features as [$icon,$title,$desc])<tr><td>{{ $title }}</td><td>—</td><td>✓</td></tr>@endforeach
        </tbody></table></div>
    </section>
    <section class="og-pro-section og-pro-faq">
        <h2>Sık sorulan sorular</h2>
        <details><summary>PRO üyeliğim ne zaman başlar?</summary><p>Ödemen yönetici tarafından onaylandığında üyelik süren başlar.</p></details>
        <details><summary>Planımı nereden yönetebilirim?</summary><p><a href="{{ route('settings.section','pro') }}">PRO abonelik ayarlarından</a> ödeme taleplerini, üyelik süreni ve geçmişini görebilirsin.</p></details>
        <details><summary>Üyelik için hesap gerekli mi?</summary><p>Tanıtım sayfası herkese açık. Abonelik başlatmak için hesabına giriş yapman gerekir.</p></details>
        <a href="{{ route('contacts') }}">Sorun mu var? İletişime geç.</a>
    </section>
</div>
<style>
.og-pro-page{--pro-card:var(--card,#fff);--pro-ink:var(--ink,#172033);--pro-muted:var(--muted,#64748b);--pro-line:var(--line,#e5e7eb);color:var(--pro-ink);max-width:980px;margin:0 auto;padding:0 0 40px;font-family:inherit}
.og-pro-page *{box-sizing:border-box}.og-pro-hero{border-radius:28px;padding:48px 24px;text-align:center;background:radial-gradient(ellipse at 50% 0%,#d8edff 0%,#f3f9ff 65%,#fff 100%);color:#132b4c;margin-bottom:12px}.og-pro-gem{display:grid;place-items:center;margin:0 auto 16px;width:116px;height:116px;filter:drop-shadow(0 12px 15px #1775de30)}.og-pro-eyebrow{font-size:12px;font-weight:700;letter-spacing:2px;color:#0b5dd7}.og-pro-hero h1{font-size:clamp(28px,4vw,44px);line-height:1.12;letter-spacing:-1px;margin:12px 0}.og-pro-hero p{max-width:530px;margin:12px auto 24px;line-height:1.6;color:#4a627d}.og-pro-cta{display:inline-flex;justify-content:center;align-items:center;background:#0b5dd7;color:#fff!important;text-decoration:none;border-radius:30px;min-height:44px;padding:12px 24px;font-size:15px;font-weight:600}.og-pro-cta:hover{background:#084eae}.og-pro-section{background:var(--pro-card);border-radius:24px;padding:24px;margin:12px 0}.og-pro-section h2{margin:0 0 16px;font-size:22px;letter-spacing:-.3px}.og-pro-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.og-pro-feature,.og-pro-plan{border:1px solid var(--pro-line);border-radius:18px;padding:20px;min-width:0}.og-pro-icon{display:grid;place-items:center;width:44px;height:44px;background:#e5f1ff;color:#0b5dd7;border-radius:13px}.og-pro-icon svg{width:23px;height:23px}.og-pro-feature h3{font-size:16px;margin:14px 0 6px}.og-pro-feature p,.og-pro-muted{font-size:14px;color:var(--pro-muted);line-height:1.6;margin:0}.og-pro-section>p{margin:0 0 16px}.og-pro-plan-top{display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap}.og-pro-plan-top span{background:#e5f1ff;color:#0758c8;font-size:12px;border-radius:20px;padding:5px 10px}.og-pro-year{border-color:#0b5dd7}.og-pro-price{font-weight:700;font-size:clamp(23px,3vw,34px);letter-spacing:-.6px;margin:18px 0 4px}.og-pro-price small{font-size:13px;font-weight:400;color:var(--pro-muted);letter-spacing:0}.og-pro-plan .og-pro-cta{width:100%;margin-top:20px}.og-pro-payment{margin:16px 0 0!important}.og-pro-compare{overflow-x:auto}.og-pro-compare table{width:100%;border-collapse:collapse;font-size:14px}.og-pro-compare th,.og-pro-compare td{padding:13px 8px;border-bottom:1px solid var(--pro-line);text-align:center}.og-pro-compare th:first-child,.og-pro-compare td:first-child{text-align:left}.og-pro-compare td:last-child{color:var(--accent,#0b5dd7);font-weight:700}.og-pro-faq details{border-bottom:1px solid var(--pro-line);padding:14px 0}.og-pro-faq summary{cursor:pointer;font-weight:500}.og-pro-faq p{color:var(--pro-muted);line-height:1.6;margin:12px 0 0}.og-pro-faq a,.og-pro-current a{color:var(--accent,#0b5dd7)}.og-pro-faq>a{display:inline-block;margin-top:18px}#pro-planlar{scroll-margin-top:80px}@media(max-width:560px){.og-pro-hero{padding:34px 16px;border-radius:20px}.og-pro-section{padding:18px 14px;border-radius:20px}.og-pro-grid{grid-template-columns:1fr}.og-pro-feature,.og-pro-plan{padding:16px}}
</style>
@endsection
