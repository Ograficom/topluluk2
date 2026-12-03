{{-- Advertiser scripts execute only inside an opaque-origin sandbox. No parent access, forms, popups or top navigation. --}}
@php
    $creativeSize = $creativeAd->creativeDimensions();
    $creativeWidth = $creativeSize['width'];
    $creativeFrameHeight = $creativeSize['height'] ?? ($creativeHeight ?? 250);
    $creativeDocument = '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; img-src https: data:; font-src https: data:; base-uri &#39;none&#39;; form-action &#39;none&#39;; frame-src &#39;none&#39;; connect-src &#39;none&#39;; script-src &#39;unsafe-inline&#39;"><style>*{box-sizing:border-box}body{margin:0;font-family:system-ui,sans-serif;overflow-wrap:anywhere}img,video{max-width:100%;height:auto}</style></head><body>'.$creativeAd->html_code.'</body></html>';
    $resizeScript = <<<'JS'
<script>
(function(){
    let last = 0;
    function report(){
        const dialogs = Array.from(document.querySelectorAll('dialog[open]'));
        let height = 0;
        for(const el of document.body.children){
            if(el.matches('script,style,dialog,template,svg[width="0"]')) continue;
            const r=el.getBoundingClientRect();
            if(r.height>0) height=Math.max(height,r.bottom+window.scrollY);
        }
        if(dialogs.length) height=Math.max(height,Math.min(1000,Math.max(600,...dialogs.map(d=>d.scrollHeight+64))));
        height=Math.ceil(height);
        if(height>0 && height!==last){last=height;parent.postMessage({type:'ografi-creative-size',height:height},'*');}
    }
    new ResizeObserver(report).observe(document.body);
    new MutationObserver(report).observe(document.body,{subtree:true,attributes:true,childList:true});
    addEventListener('load',report);
    report();
})();
</script>
JS;
    $creativeDocument = str_replace('</body></html>', $resizeScript.'</body></html>', $creativeDocument);
@endphp
<iframe title="Reklam içeriği" data-ografi-creative sandbox="allow-scripts" referrerpolicy="no-referrer" loading="lazy" srcdoc="{{ $creativeDocument }}" style="display:block;width:100%;max-width:{{ $creativeWidth ? $creativeWidth.'px' : '100%' }};height:{{ $creativeFrameHeight }}px;border:0;border-radius:10px;margin:0 0 12px;background:transparent"></iframe>
@once
<script>
window.addEventListener('message', function(event) {
    if(event.origin !== 'null' || event.data?.type !== 'ografi-creative-size') return;
    const frame = Array.from(document.querySelectorAll('iframe[data-ografi-creative]')).find(f => f.contentWindow === event.source);
    const height = event.data.height;
    if(!frame || typeof height !== 'number' || !Number.isFinite(height)) return;
    frame.style.height = Math.max(40, Math.min(1000, Math.ceil(height))) + 'px';
});
</script>
@endonce
