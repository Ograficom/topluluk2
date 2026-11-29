<style id="post-tags-shared-style">
.post-tags-modal[data-tags-modal][hidden] { display:none !important; }
.post-tags-modal[data-tags-modal]:not([hidden]) {
    position:fixed !important;
    inset:0 !important;
    z-index:2147483647 !important;
    display:flex !important;
    align-items:center !important;
    justify-content:center !important;
    box-sizing:border-box !important;
    width:100vw !important;
    height:100vh !important;
    margin:0 !important;
    padding:12px !important;
    background:rgba(25,35,50,.48) !important;
    -webkit-backdrop-filter:blur(5px) !important;
    backdrop-filter:blur(5px) !important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog {
    position:relative !important;
    left:auto !important;
    top:auto !important;
    display:block !important;
    flex:0 1 480px !important;
    box-sizing:border-box !important;
    width:min(480px, calc(100vw - 32px)) !important;
    min-width:0 !important;
    height:auto !important;
    min-height:143px !important;
    max-height:calc(100dvh - 32px) !important;
    overflow-y:auto !important;
    margin:0 !important;
    padding:26px 18px 24px !important;
    border:0 !important;
    border-radius:26px !important;
    background:#fff !important;
    box-shadow:0 20px 60px rgba(15,23,42,.2) !important;
    color:#202633 !important;
    font-family:Arial,sans-serif !important;
    transform:none !important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog h2 {
    display:flex !important;
    align-items:center !important;
    justify-content:center !important;
    min-height:36px !important;
    margin:0 0 16px !important;
    padding:0 48px !important;
    text-align:center !important;
    color:#202633 !important;
    font:700 21px/1.25 Arial,sans-serif !important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back {
    position:absolute !important;
    top:26px !important;
    left:18px !important;
    display:inline-flex !important;
    align-items:center !important;
    justify-content:center !important;
    width:36px !important;
    height:36px !important;
    margin:0 !important;
    padding:0 !important;
    border:0 !important;
    border-radius:50% !important;
    background:#f0f3f7 !important;
    color:#45546a !important;
    cursor:pointer !important;
    touch-action:manipulation;
    -webkit-tap-highlight-color:transparent;
    transition:background-color .15s ease,color .15s ease,transform .12s ease,box-shadow .12s ease;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back svg {
    display:block !important;
    width:23px !important;
    height:23px !important;
    fill:none !important;
    stroke:currentColor !important;
    stroke-width:2.3 !important;
    stroke-linecap:round !important;
    stroke-linejoin:round !important;
    pointer-events:none;
}
@media (hover:hover) {
    .post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back:hover {background:#e6edf7!important;color:#2878f0!important;}
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back:active {
    background:#dce8fa!important;color:#1769ff!important;
    transform:scale(.9)!important;box-shadow:inset 0 1px 4px rgba(25,50,85,.15);
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back:focus-visible {outline:2px solid #2878f0!important;outline-offset:3px;}
@media (prefers-reduced-motion:reduce) {
    .post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back {transition:none!important;}
    .post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-back:active {transform:none!important;}
}
.post-tags-modal[data-tags-modal] .post-tags-input-wrap {
    display:flex !important;
    flex:0 0 44px !important;
    flex-wrap:nowrap !important;
    align-items:center !important;
    gap:10px !important;
    position:relative !important;
    box-sizing:border-box !important;
    width:100% !important;
    height:44px !important;
    min-height:44px !important;
    max-height:44px !important;
    margin:0 !important;
    padding:0 13px !important;
    overflow:hidden !important;
    border:1px solid transparent !important;
    border-radius:13px !important;
    background:#f7f8fb !important;
}
.post-tags-modal[data-tags-modal] .post-tags-input-wrap > svg {
    display:block !important;
    position:static !important;
    flex:0 0 16px !important;
    width:16px !important;
    height:16px !important;
    margin:0 !important;
    padding:0 !important;
    fill:none !important;
    stroke:#71839d !important;
    stroke-width:1.8 !important;
    transform:none !important;
}
.post-tags-modal[data-tags-modal] .post-tags-input-wrap input#post-tags-input {
    position:static !important;
    display:block !important;
    flex:1 1 0% !important;
    align-self:center !important;
    box-sizing:border-box !important;
    width:1% !important;
    min-width:0 !important;
    max-width:none !important;
    height:42px !important;
    min-height:42px !important;
    max-height:42px !important;
    margin:0 !important;
    padding:0 !important;
    border:0 !important;
    border-radius:0 !important;
    outline:0 !important;
    float:none !important;
    transform:none !important;
    background:transparent !important;
    box-shadow:none !important;
    color:var(--text-color,#303944) !important;
    font:13px/42px Arial,sans-serif !important;
}
.post-tags-modal[data-tags-modal] .post-tags-input-wrap:focus-within {
    border-color:#d5deea !important;
    background:#fff !important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-input-wrap,
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-input-wrap:focus-within {
    flex:0 0 auto!important;flex-wrap:wrap!important;gap:6px!important;
    height:auto!important;min-height:42px!important;max-height:none!important;
    padding:7px 14px!important;overflow:visible!important;
    border:0!important;border-radius:12px!important;background:var(--gray-150,#f7f8fa)!important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-input-wrap > svg {
    flex:0 0 16px!important;width:16px!important;height:16px!important;
    stroke:var(--color-primary,#2878f0)!important;margin-right:2px!important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-input-wrap:has(#post-tags-input:not(:placeholder-shown)) > svg {stroke:#2878f0!important;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-input-wrap input#post-tags-input {
    flex:1 1 110px!important;width:110px!important;min-width:min(100%,110px)!important;
    height:28px!important;min-height:28px!important;max-height:28px!important;
    font:14px/28px Arial,sans-serif!important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tags-input-wrap:not(.has-tags) input#post-tags-input {
    flex-basis:115px!important;min-width:100px!important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-chip {
    display:inline-flex!important;align-items:center!important;gap:8px!important;
    flex:0 1 auto!important;min-width:0!important;max-width:100%!important;
    min-height:32px!important;box-sizing:border-box!important;
    padding:4px 6px 4px 11px!important;margin:0!important;
    border:0!important;border-radius:9px!important;background:var(--gray-200,#e9edf2)!important;
    color:var(--title-color,#30343b)!important;font:14px/20px var(--font-primary,Arial,sans-serif)!important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-chip-label {min-width:0;overflow-wrap:anywhere;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-chip-remove {
    appearance:none!important;-webkit-appearance:none!important;display:inline-grid!important;place-items:center!important;flex:0 0 24px!important;
    width:24px!important;height:24px!important;min-width:24px!important;min-height:24px!important;
    padding:0!important;margin:0!important;border:0!important;border-radius:50%!important;
    background:transparent!important;color:#71839d!important;
    font:18px/1 Arial,sans-serif!important;cursor:pointer;box-shadow:none!important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-chip-remove:hover {background:#d7e1ed!important;color:#303944!important;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-chip-remove:focus-visible {outline:2px solid #2878f0;}
.post-tags-modal[data-tags-modal] .post-tags-input-wrap input#post-tags-input::placeholder {
    color:#71839d !important;
    opacity:1 !important;
}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-suggestions[hidden],.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-suggestions-status[hidden]{display:none!important;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-suggestions{margin-top:12px;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-suggestions-title{margin:0 0 6px;padding:0 6px;color:#71839d;font:600 12px/1.5 Arial,sans-serif;}
.post-tags-modal[data-tags-modal] .post-tags-dialog #post-tag-suggestions{display:flex;flex-direction:column;gap:2px;max-height:min(250px,40dvh);overflow-y:auto;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-option{display:flex;align-items:center;gap:10px;width:100%;min-height:38px;margin:0;padding:8px 10px;border:0;border-radius:10px;background:transparent;color:#303944;font:14px/1.4 Arial,sans-serif;text-align:left;cursor:pointer;overflow-wrap:anywhere;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-option:hover,.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-option[aria-selected="true"]{background:#edf4ff;color:#1769ff;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-option-hash{color:#71839d;font-size:16px;flex:none;}
.post-tags-modal[data-tags-modal] .post-tags-dialog .post-tag-suggestions-status{margin:10px 6px 0;color:#71839d;font:13px/1.4 Arial,sans-serif;}

[data-theme="dark"] .post-tags-modal[data-tags-modal] .post-tags-dialog {background:var(--gray-100,#171b22)!important;color:var(--title-color,#edf0f5)!important;}
[data-theme="dark"] .post-tags-modal[data-tags-modal] .post-tags-dialog h2,
[data-theme="dark"] .post-tags-modal[data-tags-modal] .post-tag-option {color:var(--title-color,#edf0f5)!important;}
[data-theme="dark"] .post-tags-modal[data-tags-modal] .post-tag-chip-remove:hover,
[data-theme="dark"] .post-tags-modal[data-tags-modal] .post-tag-option:hover,
[data-theme="dark"] .post-tags-modal[data-tags-modal] .post-tag-option[aria-selected="true"] {background:var(--gray-300,#303640)!important;color:var(--title-color,#edf0f5)!important;}
.post-tags-modal[data-tags-modal] .post-tag-chip-remove:active {transform:scale(.9);}
</style>
