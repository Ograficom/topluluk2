{{-- "Reklamveren hakkında" penceresinin içeriği. Google AdSense kodlu alanlarda reklamvereni her gösterimde Google seçer;
     kimliği sitenin göremeyeceği (Google'ın kendi çerçevesinde) bir bilgidir, bu yüzden elle şirket adı yazılmaz,
     ziyaretçi Google'ın reklam üzerindeki "Reklam Seçenekleri" bilgisine yönlendirilir. --}}
@php($r6GoogleReklam = $ad && preg_match('~adsbygoogle|googlesyndication\.com|googleadservices\.com|doubleclick\.net~i', (string) ($ad->html_code ?? '')) === 1)
@if ($r6GoogleReklam)
    <p>Bu alandaki reklamlar Google AdSense tarafından gösterilir. Reklamvereni her gösterimde Google seçer.</p>
    <p style="margin-top:8px">Gördüğün reklamı kimin verdiğini öğrenmek için reklamın köşesindeki ⓘ simgesine dokun; Google reklamverenin adını ve doğrulama bilgisini orada gösterir.</p>
    <p style="margin-top:8px"><a href="https://myadcenter.google.com/" target="_blank" rel="noopener" style="color:var(--accent)">Google Reklam Merkezim</a></p>
@else
    <p>{{ $ad?->advertiser_company_name ?: 'Resmi şirket adı henüz belirtilmemiş.' }}</p>
@endif
