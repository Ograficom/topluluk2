@if (\App\Support\AdContentSafety::allowsCampaign($creativeAd) || (($preview ?? false) && !\App\Support\AdContentSafety::isGoogle($creativeAd)))
@php
    $adSenseHtml = (string) $creativeAd->html_code;
    $isAdSense = \App\Support\AdContentSafety::isGoogle($creativeAd);
    $adSenseSlots = [];
    if ($isAdSense && class_exists(\DOMDocument::class)) {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">'. $adSenseHtml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        foreach ($document->getElementsByTagName('ins') as $unit) {
            $slot = $unit->getAttribute('data-ad-slot');
            if (in_array('adsbygoogle', preg_split('/\s+/', trim($unit->getAttribute('class'))), true)
                && $unit->getAttribute('data-ad-client') === 'ca-pub-2757890964104827'
                && preg_match('/\A[0-9]{1,20}\z/', $slot)) {
                $adSenseSlots[] = $slot;
            }
        }
    }
@endphp
@if ($isAdSense)
    {{-- Only fixed first-party publisher and validated numeric slots are rendered; never execute stored HTML outside the sandbox. --}}
    @if (\App\Support\AdContentSafety::allowsCampaign($creativeAd) && !($preview ?? false))
        @foreach (array_unique($adSenseSlots) as $adSenseSlot)
            <ins class="adsbygoogle" style="display:block;width:100%;min-width:0" data-ografi-adsense data-ad-client="ca-pub-2757890964104827" data-ad-slot="{{ $adSenseSlot }}" data-ad-format="auto" data-full-width-responsive="true"></ins>
        @endforeach
        @if ($adSenseSlots !== [])
            @once
                {{-- Set Google's documented non-personalized request mode before loading its tag. --}}
                <script>(window.adsbygoogle = window.adsbygoogle || []).requestNonPersonalizedAds = 1;</script>
                <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2757890964104827" crossorigin="anonymous"></script>
                <script>
                (() => {
                    const seen = new WeakSet();
                    const observer = new IntersectionObserver(entries => {
                        for (const entry of entries) {
                            const unit = entry.target;
                            if (!entry.isIntersecting || unit.clientWidth === 0 || seen.has(unit)) continue;
                            seen.add(unit);
                            observer.unobserve(unit);
                            (window.adsbygoogle = window.adsbygoogle || []).push({});
                        }
                    }, {rootMargin:'0px'});
                    const scan = () => document.querySelectorAll('ins[data-ografi-adsense]').forEach(unit => {
                        if (!seen.has(unit)) observer.observe(unit);
                    });
                    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan, {once:true});
                    else scan();
                    new MutationObserver(scan).observe(document.body, {childList:true,subtree:true});
                })();
                </script>
            @endonce
        @endif
    @endif
@else
{{-- Advertiser scripts execute only inside an opaque-origin sandbox. No parent access, forms, popups or top navigation. --}}
@php
    $creativeSize = $creativeAd->creativeDimensions();
    $creativeWidth = $creativeSize['width'];
    $creativeFrameHeight = $creativeSize['height'] ?? ($creativeHeight ?? 110);
    $creativeDocument = '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; img-src https: data:; font-src https: data:; base-uri &#39;none&#39;; form-action &#39;none&#39;; frame-src &#39;none&#39;; connect-src &#39;none&#39;; script-src &#39;unsafe-inline&#39;"><style>*{box-sizing:border-box}body{margin:0;font-family:system-ui,sans-serif;overflow-wrap:anywhere}body:has(dialog[open]) > :not(dialog):not(style):not(script):not(svg){visibility:hidden}img,video{max-width:100%;height:auto}</style></head><body>'.$creativeAd->html_code.'</body></html>';
    $resizeScript = <<<'JS'
<script>
(function(){
    let lastOpen = false;
    function report(){
        const dialogs = Array.from(document.querySelectorAll('dialog[open]'));
        let height = 0;
        for(const el of document.body.children){
            if(el.matches('script,style,dialog,template,svg[width="0"]')) continue;
            const r=el.getBoundingClientRect();
            if(r.height>0) height=Math.max(height,r.bottom+window.scrollY);
        }
        const open = dialogs.length > 0;
        if(open !== lastOpen){
            lastOpen = open;
            parent.postMessage({type:'ografi-creative-dialog',open:open},'*');
        }
        // In the site overlay the iframe fills the viewport; do not resize it.
        if(open) return;
        height=Math.ceil(height);
        if(height>0) parent.postMessage({type:'ografi-creative-size',height:height},'*');
    }
    new ResizeObserver(report).observe(document.body);
    new MutationObserver(report).observe(document.body,{subtree:true,attributes:true,childList:true});
    addEventListener('load',report);
    addEventListener('resize',report);
    addEventListener('message',function(event){
        if(event.source===parent && event.data?.type==='ografi-creative-measure') report();
    });
    document.addEventListener('click',function(event){
        const button = event.target instanceof Element ? event.target.closest('#ogProModal #ogProBuy') : null;
        if(!button || !event.isTrusted) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        parent.postMessage({type:'ografi-creative-pro-settings'},'*');
    },true);
    document.addEventListener('click',report);
    document.addEventListener('close',report,true);
    addEventListener('message',function(event){
        if(event.source !== parent || event.data?.type !== 'ografi-creative-close') return;
        document.querySelectorAll('dialog[open]').forEach(d=>d.close());
        report();
    });
    report();
})();
</script>
JS;
    $creativeDocument = str_replace('</body></html>', $resizeScript.'</body></html>', $creativeDocument);
@endphp
<iframe title="Reklam içeriği" data-ografi-creative sandbox="allow-scripts" referrerpolicy="no-referrer" loading="lazy" onload="this.contentWindow.postMessage({type:'ografi-creative-measure'},'*')" srcdoc="{{ $creativeDocument }}" style="display:block;width:100%;max-width:{{ $creativeWidth ? $creativeWidth.'px' : '100%' }};height:{{ $creativeFrameHeight }}px;border:0;border-radius:10px;margin:0 0 12px;background:transparent"></iframe>
@once
<script>
(function(){
    if(window.__ografiCreativeBridgeBound) return;
    window.__ografiCreativeBridgeBound=true;
    let active = null;
    let previousOverflow = '';
    let originalStyle = '';
    let previousFocus = null;
    function restore(){
        if(!active) return;
        active.style.cssText = originalStyle;
        active = null;
        document.body.style.overflow = previousOverflow;
        if(previousFocus?.isConnected) previousFocus.focus({preventScroll:true});
    }
    function requestClose(){
        if(!active) return;
        active.contentWindow?.postMessage({type:'ografi-creative-close'},'*');
        close();
    }
    function open(frame){
        if(active === frame) return;
        if(!navigator.userActivation?.isActive || document.activeElement !== frame) return;
        if(active) requestClose();
        active = frame;
        originalStyle = frame.style.cssText;
        previousOverflow = document.body.style.overflow;
        previousFocus = document.activeElement;
        // The iframe stays in its original DOM location to avoid reloading its document.
        // A manual popover promotes it to the browser top layer without reparenting.
        if(typeof frame.showPopover !== 'function'){
            active = null;
            return;
        }
        frame.setAttribute('popover','manual');
        frame.style.cssText = 'position:fixed!important;inset:0!important;margin:0!important;width:100vw!important;height:100dvh!important;max-width:none!important;max-height:none!important;border:0!important;border-radius:0!important;padding:0!important;background:transparent!important;z-index:2147483647!important;';
        frame.showPopover();
        document.body.style.overflow = 'hidden';
        frame.focus({preventScroll:true});
    }
    function close(){
        if(!active) return;
        if(active.matches(':popover-open')) active.hidePopover();
        active.removeAttribute('popover');
        restore();
    }
    window.addEventListener('message',function(event){
        if(event.origin !== 'null' || !event.data || typeof event.data !== 'object') return;
        const frame = Array.from(document.querySelectorAll('iframe[data-ografi-creative]')).find(f=>f.contentWindow===event.source);
        if(!frame) return;
        // Only a fixed first-party destination is permitted; never accept a URL from creative code.
        if(event.data.type==='ografi-creative-pro-settings'){
            if(!navigator.userActivation?.isActive || document.activeElement !== frame) return;
            window.location.assign('/settings/pro');
            return;
        }
        if(event.data.type==='ografi-creative-dialog' && typeof event.data.open==='boolean'){
            if(event.data.open) open(frame);
            else if(active===frame) close();
            return;
        }
        if(event.data.type!=='ografi-creative-size' || active===frame) return;
        const height=event.data.height;
        if(typeof height!=='number'||!Number.isFinite(height)) return;
        const nextHeight=Math.max(40,Math.min(1600,Math.ceil(height)))+'px';
        if(frame.style.height!==nextHeight) frame.style.height=nextHeight;
    });
    document.addEventListener('keydown',function(event){
        if(event.key==='Escape' && active){
            active.contentWindow?.postMessage({type:'ografi-creative-close'},'*');
            close();
        }
    });
})();
</script>
@endonce

@endif

@endif
