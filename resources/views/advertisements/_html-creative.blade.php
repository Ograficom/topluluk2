{{-- Never render advertiser HTML into the parent document. Scripts, forms, navigation and same-origin access are disabled. --}}
@php
    $creativeSize = $creativeAd->creativeDimensions();
    $creativeWidth = $creativeSize['width'];
    $creativeFrameHeight = $creativeSize['height'] ?? ($creativeHeight ?? 250);
    $creativeDocument = '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; img-src https: data:; font-src https: data:; base-uri &#39;none&#39;; form-action &#39;none&#39;; frame-src &#39;none&#39;; script-src &#39;none&#39;"><style>*{box-sizing:border-box}body{margin:0;font-family:system-ui,sans-serif;overflow-wrap:anywhere}img,svg,video{max-width:100%;height:auto}</style></head><body>'.$creativeAd->html_code.'</body></html>';
@endphp
<iframe title="Reklam içeriği" sandbox="" referrerpolicy="no-referrer" loading="lazy" srcdoc="{{ $creativeDocument }}" style="display:block;width:100%;max-width:{{ $creativeWidth ? $creativeWidth.'px' : '100%' }};height:{{ $creativeFrameHeight }}px;border:0;border-radius:10px;margin:0 0 12px;background:transparent"></iframe>
