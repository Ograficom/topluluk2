<style id="post-tags-shared-style">
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal])[hidden] { display:none!important; }
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]):not([hidden]) {
    position:fixed!important; inset:0!important; z-index:2147483647!important;
    display:flex!important; align-items:center!important; justify-content:center!important;
    box-sizing:border-box!important; width:100%!important; height:100%!important;
    margin:0!important; padding:12px!important;
    background:rgba(25,35,50,.48)!important;
    -webkit-backdrop-filter:blur(5px); backdrop-filter:blur(5px);
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-dialog {
    position:relative!important; inset:auto!important; display:block!important;
    flex:0 1 480px!important; width:min(480px,100%)!important; min-width:0!important;
    height:auto!important; min-height:143px!important; max-height:calc(100dvh - 24px)!important;
    box-sizing:border-box!important; overflow:auto!important; margin:0!important;
    padding:26px 18px 24px!important; border:0!important; border-radius:26px!important;
    background:var(--card-bg,#fff)!important; color:var(--title-color,#30343b)!important;
    box-shadow:0 20px 60px rgba(15,23,42,.2); transform:none!important;
    font-family:var(--font-primary,Arial,sans-serif);
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) :is(#post-tags-title,#post-link-title) {
    display:block!important; margin:0 0 27px!important; padding:0 34px!important;
    text-align:center!important; color:var(--title-color,#30343b)!important;
    font:700 18px/1.25 var(--font-primary,Arial,sans-serif)!important;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-back {
    appearance:none!important; position:absolute!important; top:19px!important; left:18px!important;
    display:grid!important; place-items:center!important; width:36px!important; height:36px!important;
    margin:0!important; padding:0!important; border:0!important; border-radius:50%!important;
    background:transparent!important; color:var(--color-gray,#71839d)!important; cursor:pointer;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-back svg {
    width:21px!important; height:21px!important; fill:none!important; stroke:currentColor!important;
    stroke-width:2!important; stroke-linecap:round; stroke-linejoin:round; pointer-events:none;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-input-wrap {
    display:flex!important; flex-wrap:wrap!important; align-items:center!important;
    gap:6px!important; box-sizing:border-box!important; width:100%!important;
    height:auto!important; min-height:44px!important; max-height:none!important;
    margin:0!important; padding:7px 12px!important; border:0!important;
    border-radius:13px!important; overflow:visible!important; background:var(--gray-150,#f7f8fb)!important;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-input-wrap > svg {
    display:block!important; position:static!important; flex:0 0 16px!important;
    width:16px!important; height:16px!important; margin:0 2px 0 0!important;
    fill:none!important; stroke:var(--color-primary,#2878f0)!important; stroke-width:1.8!important;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) #post-tags-value { display:none!important; }
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) :is(#post-tags-input,#post-link-input) {
    position:static!important; display:block!important; flex:1 1 70px!important;
    width:70px!important; min-width:0!important; max-width:100%!important;
    height:30px!important; min-height:30px!important; max-height:none!important;
    box-sizing:border-box!important; margin:0!important; padding:0!important; border:0!important;
    outline:0!important; background:transparent!important; box-shadow:none!important;
    color:var(--title-color,#30343b)!important; font:14px/30px var(--font-primary,Arial,sans-serif)!important;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) :is(#post-tags-input,#post-link-input)::placeholder {color:var(--color-gray,#71839d);opacity:1;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-chip {
    display:inline-flex!important; align-items:center!important; gap:6px!important;
    flex:0 1 auto!important; min-width:0!important; max-width:100%!important; min-height:28px!important;
    box-sizing:border-box!important; padding:3px 5px 3px 10px!important; margin:0!important;
    border:0!important; border-radius:999px!important; background:var(--gray-200,#e9edf2)!important;
    color:var(--title-color,#30343b)!important; font:14px/20px var(--font-primary,Arial,sans-serif)!important;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-chip-label {min-width:0;overflow-wrap:anywhere;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-chip-remove {
    appearance:none!important; -webkit-appearance:none!important; display:grid!important;
    place-items:center!important; flex:0 0 24px!important; width:24px!important; height:24px!important;
    min-width:24px!important; min-height:24px!important; padding:0!important; margin:0!important;
    border:0!important; border-radius:50%!important; background:transparent!important;
    color:var(--color-gray,#71839d)!important; box-shadow:none!important;
    font:18px/1 Arial,sans-serif!important; cursor:pointer;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-chip-remove:hover,
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-back:hover {background:var(--gray-300,#d7e1ed)!important;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-chip-remove:focus-visible,
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tags-back:focus-visible {outline:2px solid var(--color-primary,#2878f0)!important;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-suggestions[hidden],
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-suggestions-status[hidden] {display:none!important;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-suggestions {margin-top:12px;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-suggestions-title {margin:0 0 6px;padding:0 6px;color:var(--color-gray,#71839d);font-size:12px;font-weight:600;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) #post-tag-suggestions {display:flex;flex-direction:column;gap:2px;max-height:min(250px,40dvh);overflow-y:auto;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-option {
    appearance:none;display:flex;align-items:center;gap:10px;width:100%;min-height:38px;
    margin:0;padding:8px 10px;border:0;border-radius:10px;background:transparent;
    color:var(--title-color,#30343b);font:14px/1.4 var(--font-primary,Arial,sans-serif);
    text-align:left;cursor:pointer;overflow-wrap:anywhere;
}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-option:hover,
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-option[aria-selected="true"] {background:var(--gray-150,#edf4ff);color:var(--color-primary,#1769ff);}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-option-hash {color:var(--color-gray,#71839d);font-size:16px;flex:none;}
.post-tags-modal:is([data-tags-modal],[data-gallery-link-modal]) .post-tag-suggestions-status {margin:10px 6px 0;color:var(--color-gray,#71839d);font-size:13px;}
.post-tags-modal[data-gallery-link-modal] .post-tags-input-wrap {flex-wrap:nowrap!important;}
[data-theme="dark"] .post-tags-modal[data-gallery-link-modal] {--card-bg:var(--card);--title-color:var(--ink);--color-gray:var(--muted);--gray-150:var(--chip);--gray-300:var(--line);--color-primary:var(--accent);--font-primary:var(--font);}
.post-link-add {
    appearance:none;flex:none;height:30px;margin:0;padding:0 14px;border:0;border-radius:15px;
    background:var(--color-primary,#0b5dd7);color:#fff;font:500 14px/30px var(--font-primary,Arial,sans-serif);cursor:pointer;
}
.post-link-add:disabled {opacity:.5;cursor:default;}
.post-link-add:focus-visible {outline:2px solid var(--color-primary,#0b5dd7);outline-offset:2px;}
</style>
