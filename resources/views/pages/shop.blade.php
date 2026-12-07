@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Shop')
@section('description', 'OgraFi Shop: mağaza ve ürün koleksiyonları.')
@section('canonical', route('shop'))
@section('robots', 'noindex,follow')

@php
    $shopCategories = config('shop.categories', []);
    $shopExamples = \App\Models\ShopSetting::productsForDisplay();
    $shopSlides = \App\Models\ShopSetting::slidesForDisplay();
    $shopCategory = request()->query('kategori');
    if (! is_string($shopCategory) || ! isset($shopCategories[$shopCategory])) {
        $shopCategory = '';
    }
    $shopFilters = \App\Support\ShopCatalogFilter::normalize(request()->query());
    $shopFilterCount = count($shopFilters);
    $shopVisible = \App\Support\ShopCatalogFilter::apply($shopExamples, $shopCategory, $shopFilters);
@endphp

@push('head')
<style>
    .og-shop { --shop-card:var(--card,#fff); --shop-ink:var(--ink,#17191c); --shop-muted:var(--muted,#61666c); --shop-chip:var(--chip,#f2f3f5); --shop-line:var(--line,#e5e7eb); --shop-accent:var(--accent,#0b5dd7); display:grid; gap:0; min-width:0; background:var(--shop-card); border-radius:var(--r-card,24px); color:var(--shop-ink); font-size:15px; line-height:1.45 }
    .og-shop * { box-sizing:border-box }
    .og-shop [hidden] { display:none!important }
    .og-shop a { color:inherit; text-decoration:none }
    .og-shop button { font:inherit; cursor:pointer }
    .og-shop a:focus-visible,.og-shop button:focus-visible { outline:2px solid var(--shop-accent); outline-offset:3px }
    .og-shop .os-panel { background:transparent; border-radius:0; padding:18px; min-width:0 }
    .og-shop .os-panel + .os-panel { padding-top:0 }
    .og-shop .os-heading { display:flex; align-items:center; justify-content:space-between; gap:12px }
    .og-shop .os-shop-start { height:0; pointer-events:none }
    .og-shop .os-shop-header { position:relative; padding:9px 18px; background:var(--shop-card); border-radius:var(--r-card,24px) var(--r-card,24px) 0 0; min-width:0 }
    .og-shop .os-intro { padding-top:0 }
    @media(min-width:701px) {
        .og-shop .os-shop-header { position:relative; top:auto; z-index:auto }
    }
    @media(max-width:700px) {
        body.r6-shop-scroll-down > header.ust { visibility:hidden; pointer-events:none }
        body.r6-shop-scroll-down .og-shop .os-shop-header { position:sticky; top:0; z-index:21; border-radius:0; box-shadow:0 1px 0 var(--shop-line) }
    }
    @media(max-width:700px) {
        .og-shop .os-shop-header { padding:6px 12px; border-radius:18px 18px 0 0 }
        .og-shop .os-panel.os-intro { padding-top:0 }
    }
    @media(max-width:700px) {
        body.r6-shop-scroll-down .og-shop .os-shop-header { margin-inline:-8px; width:auto; justify-self:stretch; border-radius:0 }
    }
    @media(max-width:350px) {
        .og-shop .os-shop-header { padding-inline:9px }
        body.r6-shop-scroll-down .og-shop .os-shop-header { margin-inline:-5px }
    }

    .og-shop .os-preview-icon { position:relative; display:grid; place-items:center; flex:none; width:32px; height:32px; padding:0; border:0; border-radius:9px; background:transparent; color:var(--shop-muted) }
    .og-shop .os-preview-icon:hover,.og-shop .os-preview-icon.is-filtered { background:var(--shop-chip); color:var(--shop-accent) }
    .og-shop .os-filter-badge { position:absolute; right:0; top:0; min-width:14px; height:14px; border-radius:10px; background:var(--shop-accent); color:white; font-size:10px; line-height:14px }
    .og-shop .os-filter-form { display:grid; gap:16px }
    .og-shop .os-filter-field { display:grid; gap:6px; min-width:0 }
    .og-shop .os-filter-field label,.og-shop .os-filter-form legend { font-size:13px; font-weight:600 }
    .og-shop .os-filter-form fieldset { border:0; padding:0; margin:0; min-width:0 }
    .og-shop .os-filter-prices,.og-shop .os-filter-actions { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px }
    .og-shop .os-filter-prices { margin-top:8px }
    .og-shop .os-filter-form input[type=number],.og-shop .os-filter-form select { font:inherit; width:100%; min-width:0; height:42px; padding:8px 10px; background:var(--shop-chip); color:var(--shop-ink); border:1px solid var(--shop-line); border-radius:10px }
    .og-shop .os-filter-check { display:flex; align-items:center; gap:9px; font-size:14px; cursor:pointer }
    .og-shop .os-filter-check input { width:18px; height:18px; accent-color:var(--shop-accent) }
    .og-shop .os-filter-actions { padding-top:4px }
    .og-shop .os-filter-actions a,.og-shop .os-filter-actions button { display:grid; place-items:center; min-height:42px; border-radius:10px; border:0; font-size:14px; font-weight:600; background:var(--shop-chip); color:var(--shop-ink) }
    .og-shop .os-filter-actions button { background:var(--shop-accent); color:#fff }
    .og-shop .os-filter-dialog { max-height:calc(100dvh - 32px); overflow:auto; overscroll-behavior:contain }
    html:has(.os-filter-dialog[open]),body:has(.os-filter-dialog[open]) { overflow:hidden; overscroll-behavior:none }
    .og-shop .os-filter-results { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-top:8px; font-size:12px; color:var(--shop-muted) }
    .og-shop .os-filter-results a { color:var(--shop-accent) }
    .og-shop .os-old-price { font-size:11px; font-weight:400; color:var(--shop-muted); text-decoration:line-through; margin-right:4px }
    .og-shop .os-discount { font-size:11px; font-weight:600; color:var(--shop-accent); white-space:nowrap }
    @media(max-width:700px) { .og-shop .os-preview-icon { width:40px; height:40px } .og-shop .os-filter-dialog { max-height:calc(100dvh - 24px - env(safe-area-inset-top, 0px)) } }
    .og-shop .os-preview-icon svg { width:20px; height:20px; fill:none; stroke:currentColor; stroke-width:1.6; stroke-linecap:round; stroke-linejoin:round }
    .og-shop .os-tools { display:flex; align-items:center; gap:5px; flex:none }
    .og-shop .os-tool { width:36px; height:36px; display:grid; place-items:center; padding:0; border:0; border-radius:50%; background:transparent; color:var(--shop-ink); transition:background .18s,color .18s }
    .og-shop [data-shop-tool="favorites"],.og-shop [data-shop-tool="cart"] { position:relative }
    .og-shop .os-favorite-count { position:absolute; top:0; right:0; min-width:16px; height:16px; padding:0 4px; display:grid; place-items:center; border-radius:999px; background:#e34b62; color:#fff; font-size:10px; font-weight:700; line-height:1; box-shadow:0 0 0 2px var(--shop-card); pointer-events:none }
    .og-shop .os-tool svg { width:21px; height:21px; fill:none; stroke:currentColor; stroke-width:1.75; stroke-linecap:round; stroke-linejoin:round }
    .og-shop .os-tool:hover,.og-shop .os-tool:focus-visible { background:var(--shop-chip); color:var(--shop-accent) }
    .og-shop .os-tool-dialog { box-sizing:border-box; width:min(360px,calc(100% - 32px)); max-width:none; border:0; border-radius:20px; padding:18px; background:var(--shop-card); color:var(--shop-ink); margin:auto; position:fixed; inset:0; font:inherit }
    .og-shop .os-tool-dialog::backdrop { background:rgba(0,0,0,.35) }
    .og-shop .os-tool-dialog .os-heading { margin-bottom:14px }
    .og-shop .os-tool-dialog:has([data-shop-panel="profile"]:not([hidden]) [data-shop-customer]) { width:min(480px,calc(100% - 32px)); max-height:calc(100dvh - 32px); overflow:auto; overscroll-behavior:contain }
    .og-shop .os-customer { text-align:left; min-width:0 }
    .og-shop .os-customer-accordion { display:grid; gap:0; min-width:0 }
    .og-shop .os-customer-item { border-bottom:1px solid var(--shop-line); min-width:0 }
    .og-shop .os-customer-item:last-child { border-bottom:0 }
    .og-shop .os-customer-item summary { display:flex; align-items:center; gap:10px; min-height:48px; padding:10px 2px; cursor:pointer; font-size:14px; font-weight:600; color:var(--shop-ink); list-style:none; user-select:none }
    .og-shop .os-customer-item summary::-webkit-details-marker { display:none }
    .og-shop .os-customer-item summary::marker { content:'' }
    .og-shop .os-customer-item summary:focus-visible { outline:2px solid var(--shop-accent); outline-offset:-2px; border-radius:8px }
    .og-shop .os-customer-item summary > svg { width:19px; height:19px; flex:none; color:var(--shop-muted) }
    .og-shop .os-customer-item summary > span { flex:1; min-width:0 }
    .og-shop .os-customer-item summary > svg:last-child { width:16px; height:16px; transition:transform .18s ease }
    .og-shop .os-customer-item[open] summary > svg:last-child { transform:rotate(180deg) }
    .og-shop .os-customer-pane { min-width:0; padding:4px 2px 14px }
    @media(prefers-reduced-motion:reduce) { .og-shop .os-customer-item summary > svg:last-child { transition:none } }
    .og-shop .os-customer-empty { display:grid; justify-items:center; text-align:center; gap:8px; padding:24px 8px }
    .og-shop .os-customer-empty svg { width:30px; height:30px; color:var(--shop-muted) }
    .og-shop .os-customer-empty strong { font-size:14px }
    .og-shop .os-customer-status:not([hidden]) { margin-bottom:10px }
    .og-shop .os-customer-form,.og-shop .os-customer-section { display:grid; gap:12px }
    .og-shop .os-customer-section + .os-customer-section { border-top:1px solid var(--shop-line); padding-top:14px }
    .og-shop .os-customer-section h3 { font-size:14px; font-weight:650 }
    .og-shop .os-customer-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px }
    .og-shop .os-customer-field { display:grid; gap:5px; min-width:0; font-size:12px; font-weight:600 }
    .og-shop .os-customer-field input,.og-shop .os-customer-field textarea,.og-shop .os-customer-field select { display:block; width:100%; min-width:0; border:1px solid var(--shop-line); border-radius:9px; background:var(--shop-chip); color:var(--shop-ink); font:inherit; font-size:14px; font-weight:400; padding:10px; min-height:40px }
    .og-shop .os-location-row { align-items:start }
    .og-shop .os-location-field { position:relative }
    .og-shop .os-location-trigger { display:flex; align-items:center; justify-content:space-between; gap:8px; width:100%; min-width:0; min-height:42px; padding:9px 11px; border:1px solid var(--shop-line); border-radius:10px; background:var(--shop-chip); color:var(--shop-ink); font-size:14px; font-weight:400; text-align:left }
    .og-shop .os-location-trigger > span { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap }
    .og-shop .os-location-trigger > svg { width:16px; height:16px; flex:none; color:var(--shop-muted); transition:transform .15s }
    .og-shop .os-location-trigger[aria-expanded=true] { border-color:var(--shop-accent); background:var(--shop-card) }
    .og-shop .os-location-trigger[aria-expanded=true] > svg { transform:rotate(180deg) }
    .og-shop .os-location-trigger:disabled { opacity:.5; cursor:default }
    .og-shop .os-location-picker { position:absolute; z-index:50; display:flex; flex-direction:column; gap:5px; min-width:0; margin:0; background:var(--shop-card); border:1px solid var(--shop-line); border-radius:12px; padding:6px; box-shadow:0 8px 24px rgba(0,0,0,.13); overflow:hidden }
    .og-shop .os-location-picker:not([hidden]) { animation:os-location-open .13s ease-out }
    @keyframes os-location-open { from { opacity:0 } to { opacity:1 } }
    @media(prefers-reduced-motion:reduce) { .og-shop .os-location-picker:not([hidden]) { animation:none } }
    .og-shop .os-location-search { display:flex; align-items:center; gap:7px; background:var(--shop-chip); border-radius:8px; padding:0 9px }
    .og-shop .os-location-search > svg { width:17px; height:17px; color:var(--shop-muted); flex:none }
    .og-shop .os-location-search input { width:100%; min-width:0; padding:8px 0; min-height:36px; font:inherit; font-size:14px; border:0; background:transparent; color:var(--shop-ink); outline:0 }
    .og-shop .os-location-search:focus-within { outline:1px solid var(--shop-accent) }
    .og-shop .os-location-options { display:flex; flex-direction:column; align-items:stretch; gap:1px; min-height:0; max-height:192px; overflow:auto; overscroll-behavior:contain; scrollbar-width:thin; scrollbar-color:var(--shop-line) transparent }
    .og-shop .os-location-option { flex:none; display:flex; align-items:center; justify-content:space-between; gap:8px; min-height:34px; padding:7px 9px; border:0; background:transparent; border-radius:7px; font-size:13px; color:var(--shop-ink); text-align:left; overflow-wrap:anywhere }
    .og-shop .os-location-option[aria-selected=true] { color:var(--shop-accent); font-weight:600 }
    .og-shop .os-location-option:hover,.og-shop .os-location-option.is-active { background:var(--shop-chip) }
    .og-shop .os-location-option svg { width:15px; height:15px; flex:none; color:var(--shop-accent) }
    .og-shop .os-location-no-results { padding:12px 8px; text-align:center; font-size:12px; color:var(--shop-muted) }
    @media(max-width:700px) { .og-shop .os-location-trigger { min-height:44px } .og-shop .os-location-search input { font-size:16px } .og-shop .os-location-option { min-height:42px } }
    @media(prefers-reduced-motion:reduce) { .og-shop .os-location-trigger > svg { transition:none } }
    .og-shop .os-customer-field input[readonly] { color:var(--shop-muted) }
    .og-shop .os-customer-field textarea { resize:vertical }
    .og-shop .os-customer-save { background:var(--shop-accent); color:#fff; border:0; border-radius:10px; padding:10px; min-height:42px; font-weight:600 }
    .og-shop .os-customer-save:disabled { opacity:.55; cursor:default }
    .og-shop .os-customer-clear { border:0; background:transparent; color:var(--shop-muted); padding:8px; font-size:12px }
    .og-shop .os-customer-status { font-size:12px; color:var(--shop-muted); overflow-wrap:anywhere }
    .og-shop .os-customer-status[data-error=true] { color:#dc3545 }
    .og-shop .os-customer-retry { border:0; border-radius:9px; background:var(--shop-chip); color:var(--shop-ink); padding:10px; width:100% }
    @media(max-width:700px) { .og-shop .os-tool-dialog:has([data-shop-panel="profile"]:not([hidden]) [data-shop-customer]) { width:100%; max-height:calc(100dvh - 24px - env(safe-area-inset-top, 0px)) } }
    .og-shop .os-tool-empty { text-align:center; padding:16px 6px 10px; display:grid; gap:8px; justify-items:center }
    .og-shop .os-tool-empty > svg { width:36px; height:36px; color:var(--shop-muted); fill:none; stroke:currentColor; stroke-width:1.65; stroke-linecap:round; stroke-linejoin:round }
    .og-shop .os-tool-link { color:var(--shop-accent); font-weight:600; padding:6px }
    .og-shop .os-checkout-link { display:flex; align-items:center; justify-content:center; gap:7px; width:100%; min-height:42px; padding:8px 12px; border-radius:10px; background:var(--shop-accent); color:#fff; font-size:14px; font-weight:600; text-decoration:none; box-sizing:border-box }
    .og-shop .os-checkout-link svg { width:17px; height:17px }
    @media(max-width:480px) { .og-shop .os-tools { gap:2px } .og-shop .os-tool { width:34px; height:34px } .og-shop .os-tool svg { width:20px; height:20px } }
    .og-shop h1,.og-shop h2,.og-shop h3,.og-shop p { margin:0 }
    .og-shop h1 { font-size:24px; line-height:1.2; font-weight:700; letter-spacing:-.5px }
    .og-shop h2 { font-size:18px; font-weight:650; line-height:1.3 }
    .og-shop .os-caption { color:var(--shop-muted); font-size:13px }
    .og-shop .os-hero { display:grid; grid-template-columns:minmax(0,1fr) minmax(86px,32%); align-items:center; min-height:164px; padding:20px; gap:8px; border-radius:18px; background:var(--shop-chip); margin-top:16px; overflow:hidden }
    .og-shop .os-hero h2 { font-size:clamp(21px,3vw,29px); letter-spacing:-.6px; max-width:19ch; margin:5px 0 7px }
    .og-shop .os-hero p { color:var(--shop-muted); font-size:14px; max-width:32ch }
    .og-shop .os-hero-art { color:var(--shop-accent); display:grid; place-items:center; }
    .og-shop .os-hero-art img { display:block; width:100%; max-height:150px; object-fit:contain; border-radius:10px }
    .og-shop .os-hero-art svg { width:100%; max-width:104px; height:auto; stroke-width:1.2 }
    .og-shop .os-slider-viewport { min-width:0; overflow:hidden; border-radius:18px; margin-top:16px; touch-action:pan-y pinch-zoom }
    .og-shop .os-slider-track { display:flex; gap:0; min-width:0 }
    .og-shop .os-slider-track > .os-hero { flex:0 0 100%; min-width:0; margin-top:0 }
    .og-shop .os-slider-viewport.is-swipeable { cursor:grab; user-select:none; -webkit-user-select:none }
    .og-shop .os-slider-viewport.is-dragging { cursor:grabbing }
    .og-shop .os-slider-viewport img { -webkit-user-drag:none }
    @media (max-width:700px) { .og-shop .os-slider-viewport { border-radius:13px; margin-top:8px } .og-shop .os-slider-track > .os-hero { margin-top:0 } }
    .og-shop .os-slider-controls { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:0; margin-top:6px }
    .og-shop .os-slider-controls button { width:24px; height:24px; display:grid; place-items:center; padding:0; border:0; border-radius:50%; background:transparent }
    .og-shop .os-slider-controls button::after { content:""; width:7px; height:7px; border-radius:999px; background:var(--shop-muted); opacity:.35; transition:width .18s,background .18s,opacity .18s }
    .og-shop .os-slider-controls button[aria-current="true"]::after { width:17px; background:var(--shop-accent); opacity:1 }
    @media (prefers-reduced-motion:reduce) { .og-shop .os-slider-controls button::after { transition:none } }
    .og-shop .os-tabs { display:flex; gap:8px; overflow-x:auto; scrollbar-width:none; padding:4px 3px; margin-top:12px }
    .og-shop .os-tabs::-webkit-scrollbar { display:none }

    .og-shop .os-tab { display:inline-flex; align-items:center; justify-content:center; flex:none; min-height:36px; padding:7px 13px; border:2px solid var(--shop-line); border-radius:999px; background:var(--shop-card); color:var(--shop-ink); font-size:13px; font-weight:600; line-height:1.35; white-space:nowrap; transition:border-color .18s,background .18s }
    .og-shop .os-tab[aria-current] { border-color:var(--shop-accent); color:var(--shop-accent) }
    @media (hover:hover) { .og-shop .os-tab:hover { background:var(--shop-chip) } }
    .og-shop .os-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-top:14px }
    .og-shop .os-item { min-width:0; border:1px solid var(--shop-line); border-radius:14px; padding:8px; display:flex; flex-direction:column; gap:8px }
    @media (hover:hover) { .og-shop .os-item:hover { border-color:var(--shop-accent) } }
    .og-shop .os-image { aspect-ratio:1/1; background:var(--shop-chip); border-radius:9px; color:var(--shop-muted); display:grid; place-items:center }
    .og-shop .os-image img { width:100%; height:100%; min-height:0; object-fit:contain; border-radius:inherit }
    .og-shop .os-image svg { width:40%; height:auto; max-width:62px; stroke-width:1.25 }
    .og-shop .os-item h3 { font-size:14px; font-weight:600; line-height:1.35; overflow-wrap:anywhere }
    .og-shop .os-item .os-caption { font-size:12px }
    .og-shop .os-item .os-price { font-weight:600; font-size:14px }
    .og-shop .os-item .os-soon { margin-top:auto; color:var(--shop-muted); font-size:12px; border-top:1px solid var(--shop-line); padding-top:8px }
    .og-shop .os-item-link { display:flex; flex-direction:column; gap:8px; min-width:0; flex:1 }
    .og-shop .os-item .os-price { margin-top:auto; border-top:1px solid var(--shop-line); padding-top:8px; line-height:1.35; overflow-wrap:anywhere }
    .og-shop .os-item .os-price.os-no-price { font-weight:400; font-size:12px; color:var(--shop-muted) }
    .og-shop .os-item-actions { display:grid; grid-template-columns:34px minmax(0,1fr); gap:6px; align-items:stretch; transition:opacity .18s }
    .og-shop .os-item-actions button,.og-shop .os-item-actions a { display:flex; align-items:center; justify-content:center; gap:4px; min-height:34px; padding:5px; border:0; border-radius:9px; background:var(--shop-chip); color:var(--shop-ink); font-size:12px; font-weight:600; line-height:1.2; text-align:center }
    .og-shop .os-item-actions svg { width:18px; height:18px }
    .og-shop .os-item-actions .os-detail { background:var(--shop-accent); color:#fff }
    .og-shop .os-like[aria-pressed="true"] { color:#e34b62 }
    .og-shop .os-like[aria-pressed="true"] svg { fill:currentColor }
    @media (min-width:701px) and (hover:hover) and (pointer:fine) { .og-shop .os-grid { align-items:start } .og-shop .os-item-actions { display:none } .og-shop .os-item:hover .os-item-actions,.og-shop .os-item:focus-within .os-item-actions { display:grid } .og-shop .os-like:hover { color:#e34b62 } }
    .og-shop .os-favorite-list { display:grid; gap:8px; width:100%; text-align:left }
    .og-shop .os-favorite-list li { list-style:none; margin:0; display:flex; align-items:center; gap:8px; padding:8px 0; border-top:1px solid var(--shop-line) }
    .og-shop .os-favorite-list { padding:0; margin:0 }
    .og-shop .os-favorite-list a { flex:1; min-width:0; display:flex; align-items:center; gap:10px; overflow-wrap:anywhere; font-weight:500 }
    .og-shop .os-favorite-thumb { flex:0 0 58px; width:58px; height:58px; border-radius:9px; background:var(--shop-chip); color:var(--shop-muted); display:grid; place-items:center; overflow:hidden }
    .og-shop .os-favorite-thumb img { width:100%; height:100%; object-fit:contain }
    .og-shop [data-shop-favorite-empty] > svg { width:36px; height:36px; color:var(--shop-muted) }
    .og-shop .os-favorite-thumb svg { width:27px; height:27px }
    .og-shop .os-favorite-info { min-width:0; display:grid; gap:3px; text-align:left }
    .og-shop .os-favorite-name { font-size:14px; font-weight:600; line-height:1.35 }
    .og-shop .os-favorite-price { font-size:12px; color:var(--shop-muted); line-height:1.35 }
    .og-shop .os-favorite-list a:hover .os-favorite-name { color:var(--shop-accent) }
    .og-shop .os-favorite-list { max-height: min(50vh,360px); overflow-y:auto }
    .og-shop .os-tool-dialog:has([data-shop-favorite-list]:not([hidden])) .os-tool-empty[data-shop-panel="favorites"] { padding-top:0 }
    .og-shop .os-favorite-list .os-like { flex:none }
    @media (prefers-reduced-motion:reduce) { .og-shop .os-item-actions { transition:none } }
    .og-shop .os-help { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; padding:12px 0 15px; border-bottom:1px solid var(--shop-line) }
    .og-shop .os-help a { display:flex; align-items:center; gap:9px; min-width:0 }
    .og-shop .os-help .os-help-icon { flex:0 0 34px; width:34px; height:34px; display:grid; place-items:center; background:var(--shop-chip); color:var(--shop-ink); border-radius:11px; transition:background .18s,color .18s }
    .og-shop .os-help .os-help-icon svg { width:17px; height:17px; flex:none; fill:none; stroke:currentColor; stroke-width:1.65; stroke-linecap:round; stroke-linejoin:round }
    .og-shop .os-help .os-help-text { min-width:0; display:grid; gap:2px }
    .og-shop .os-help strong { font-size:13px; font-weight:600; line-height:1.3 }
    .og-shop .os-help .os-help-description { font-size:11px; line-height:1.4; color:var(--shop-muted); overflow-wrap:anywhere }
    @media (hover:hover) { .og-shop .os-help a:hover strong { color:var(--shop-accent) } .og-shop .os-help a:hover .os-help-icon { color:var(--shop-accent) } }
    .og-shop .os-note { margin-top:7px; font-size:13px; color:var(--shop-muted) }
    @media (max-width:700px) {
        .og-shop { margin:8px 8px 0; border-radius:18px; grid-template-columns:minmax(0,1fr); font-size:14px }
        .og-shop .os-panel { padding:12px; min-width:0 }
        .og-shop .os-panel + .os-panel { padding-top:0 }
        .og-shop .os-heading { gap:6px; min-width:0 }
        .og-shop h1 { font-size:22px }
        .og-shop h2 { font-size:17px }
        .og-shop .os-tools { gap:2px }
        .og-shop .os-tool { width:44px; height:44px }
        .og-shop .os-tool svg { width:21px; height:21px }
        .og-shop .os-hero { grid-template-columns:minmax(0,1fr) minmax(52px,26%); min-height:144px; padding:13px; gap:8px; border-radius:13px; margin-top:8px; touch-action:pan-y }
        .og-shop .os-hero h2 { font-size:20px; line-height:1.2; margin:4px 0 5px; overflow-wrap:anywhere }
        .og-shop .os-hero p { font-size:12px; line-height:1.4 }
        .og-shop .os-hero-art svg { max-width:75px }
        .og-shop .os-slider-controls { margin-top:2px }
        .og-shop .os-slider-controls button { width:30px; height:32px }
        .og-shop .os-tabs { position:sticky; top:56px; z-index:19; background:var(--shop-card); gap:5px; margin-top:6px; margin-inline:-12px; padding:3px 12px; overscroll-behavior-x:contain; scroll-padding-inline:12px }
        .og-shop .os-tab { min-height:30px; padding:4px 10px; border-width:1px; font-size:12px; font-weight:400; line-height:1.3 }
        .og-shop .os-note { font-size:12px; line-height:1.4; margin-top:5px }
        .og-shop .os-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; margin-top:10px }
        .og-shop .os-item { gap:5px; padding:6px; border-radius:11px; transition:transform .16s ease-out,border-color .16s ease-out; touch-action:pan-y }
        .og-shop .os-item.os-item-pressed,.og-shop .os-item:active { transform:scale(.975); border-color:var(--shop-accent) }
        .og-shop .os-item-actions button,.og-shop .os-item-actions a { transition:transform .15s ease-out,background-color .15s,color .15s }
        .og-shop .os-item-actions button:active,.og-shop .os-item-actions a:active { transform:scale(.94) }
        @media (prefers-reduced-motion:reduce) {
            .og-shop .os-item,.og-shop .os-item-actions button,.og-shop .os-item-actions a { transition:none }
            .og-shop .os-item.os-item-pressed,.og-shop .os-item:active,.og-shop .os-item-actions button:active,.og-shop .os-item-actions a:active { transform:none }
        }
        .og-shop .os-image { border-radius:7px }
        .og-shop .os-item h3 { font-size:13px; line-height:1.35 }
        .og-shop .os-item-link { gap:5px }
        .og-shop .os-item .os-price { padding-top:6px; font-size:13px }
        .og-shop .os-item .os-price.os-no-price { font-size:11px }
        .og-shop .os-item-actions { grid-template-columns:36px minmax(0,1fr); gap:4px; opacity:1; pointer-events:auto }
        .og-shop .os-item-actions button,.og-shop .os-item-actions a { min-height:40px; padding:4px; font-size:11px }
        .og-shop .os-item .os-caption,.og-shop .os-item .os-soon { font-size:11px }
        .og-shop .os-item .os-soon { padding-top:6px }
        .og-shop .os-help { grid-template-columns:repeat(3,minmax(0,1fr)); gap:5px; padding:4px 0 12px }
        .og-shop .os-help a { flex-direction:column; align-items:center; gap:5px; text-align:center; padding:4px 1px; min-height:44px }
        .og-shop .os-help .os-help-icon { flex:0 0 32px; width:32px; height:32px; border-radius:9px }
        .og-shop .os-help .os-help-icon svg { width:17px; height:17px }
        .og-shop .os-help strong { font-size:12px; overflow-wrap:anywhere }
        .og-shop .os-help .os-help-description { font-size:10px; line-height:1.3 }
        .og-shop .os-tool-dialog { inset:auto 0 0; margin:0; width:100%; max-width:none; max-height:calc(100vh - 24px); max-height:calc(100dvh - 24px - env(safe-area-inset-top, 0px)); overflow:auto; overscroll-behavior:contain; padding:18px 16px calc(22px + env(safe-area-inset-bottom, 0px)); border-radius:22px 22px 0 0 }
        .og-shop .os-tool-dialog[open] { animation:os-shop-sheet-in .26s cubic-bezier(.2,.75,.25,1) both }
        html:has(.og-shop .os-tool-dialog[open]),body:has(.og-shop .os-tool-dialog[open]) { overflow:hidden; overscroll-behavior:none }
        @keyframes os-shop-sheet-in { from { transform:translateY(100%) } to { transform:translateY(0) } }
        @media (prefers-reduced-motion:reduce) { .og-shop .os-tool-dialog[open] { animation:none } }
    }
    @media (max-width:350px) {
        .og-shop { margin-inline:5px }
        .og-shop .os-panel { padding-inline:9px }
        .og-shop .os-tabs { margin-inline:-9px; padding-inline:9px }
        .og-shop .os-tools { gap:0 }
        .og-shop .os-hero h2 { font-size:18px }
    }
</style>
@endpush

@section('content')
<div class="og-shop" aria-labelledby="shop-title">
    <div class="os-shop-start" aria-hidden="true"></div>
    <div class="os-shop-header" data-shop-sticky-header>
        <div class="os-heading">
            <h1 id="shop-title">Shop</h1>
            <div class="os-tools" role="group" aria-label="Mağaza işlemleri">
                <button type="button" class="os-tool" data-shop-tool="cart" aria-haspopup="dialog" aria-label="Sepetim" title="Sepetim"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 3h2l2.4 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L22 7H5"/></svg><span class="os-favorite-count" data-shop-cart-count aria-hidden="true" hidden>0</span></button>
                <button type="button" class="os-tool" data-shop-tool="favorites" aria-haspopup="dialog" aria-label="Favorilerim" title="Favorilerim"><x-redesign.icon name="heart" /><span class="os-favorite-count" data-shop-favorite-count aria-hidden="true" hidden>0</span></button>
                <button type="button" class="os-tool" data-shop-tool="profile" aria-haspopup="dialog" aria-label="Shop profilim" title="Shop profilim"><x-redesign.icon name="user-round" /></button>
            </div>
        </div>
    </div>
    <section class="os-panel os-intro" aria-label="Mağaza tanıtımı">
        @if (count($shopSlides))
            <div data-shop-slides>
                <div class="os-slider-viewport" data-shop-viewport>
                    <div class="os-slider-track" data-shop-track>
                @foreach ($shopSlides as $slide)
                    <div class="os-hero" data-shop-slide @if (! $loop->first) hidden @endif>
                        <div>
                            @if (filled($slide['caption'] ?? null))<span class="os-caption">{{ $slide['caption'] }}</span>@endif
                            <h2>{{ $slide['title'] }}</h2>
                            @if (filled($slide['description'] ?? null))<p>{{ $slide['description'] }}</p>@endif
                        </div>
                        <div class="os-hero-art" aria-hidden="true">
                            @if ($image = \App\Models\ShopSetting::imageUrl($slide['image'] ?? null, 'slides'))
                                <img src="{{ $image }}" alt="" @unless ($loop->first) loading="lazy" @endunless>
                            @else
                                <x-redesign.icon :name="$slide['icon']" />
                            @endif
                        </div>
                    </div>
                @endforeach
                    </div>
                </div>
                <div class="os-slider-controls" role="group" aria-label="Slayt seçimi" hidden>
                    @foreach ($shopSlides as $slide)
                        <button type="button" data-shop-dot="{{ $loop->index }}" aria-label="{{ $loop->iteration }}. slayt: {{ $slide['title'] }}" @if ($loop->first) aria-current="true" @endif></button>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <section class="os-panel" aria-label="Mağaza desteği">
        <div class="os-help">
            <a href="{{ route('contacts', ['subject' => 'Shop kargo bilgileri']) }}">
                <span class="os-help-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/><path d="M19 9v4h3"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg></span>
                <span class="os-help-text"><strong>Kargo bilgileri</strong><span class="os-help-description">Teslimat ve gönderim</span></span>
            </a>
            <a href="{{ route('contacts', ['subject' => 'Shop iade bilgileri']) }}">
                <span class="os-help-icon"><x-redesign.icon name="refresh-cw" /></span>
                <span class="os-help-text"><strong>İade bilgileri</strong><span class="os-help-description">İade ve değişim</span></span>
            </a>
            <a href="{{ route('contacts', ['subject' => 'Shop destek']) }}">
                <span class="os-help-icon"><x-redesign.icon name="headphones" /></span>
                <span class="os-help-text"><strong>İletişim</strong><span class="os-help-description">Yardım ve destek</span></span>
            </a>
        </div>
    </section>

    <section class="os-panel" aria-labelledby="shop-products">
        <div class="os-heading"><h2 id="shop-products">Ürünler</h2><button type="button" @class(['os-preview-icon', 'is-filtered' => $shopFilterCount > 0]) data-shop-filter-open aria-label="Ürünleri filtrele" title="Filtrele" aria-haspopup="dialog" aria-controls="shop-filter-dialog" aria-expanded="false"><x-redesign.icon name="sliders-horizontal" />@if($shopFilterCount)<span class="os-filter-badge" aria-hidden="true">{{ $shopFilterCount }}</span>@endif</button></div>
        <nav class="os-tabs" aria-label="Ürün kategorileri">
            <a class="os-tab" href="{{ route('shop', $shopFilters) }}" @if ($shopCategory === '') aria-current="page" @endif>Tümü</a>
            @foreach ($shopCategories as $key => $category)
                <a class="os-tab" href="{{ route('shop', ['kategori' => $key] + $shopFilters) }}" @if ($shopCategory === $key) aria-current="page" @endif>{{ $category[0] }}</a>
            @endforeach
        </nav>
        <p class="os-note">Satış henüz başlamadı.</p>
        @if ($shopFilterCount)
            <div class="os-filter-results"><span>{{ $shopVisible->count() }} ürün bulundu</span><a href="{{ route('shop', $shopCategory ? ['kategori' => $shopCategory] : []) }}">Filtreleri temizle</a></div>
        @endif
        <div class="os-grid">
            @forelse ($shopVisible as $slug => $item)
                <article class="os-item">
                    <a class="os-item-link" href="{{ route('shop.product', ['slug' => $slug]) }}">
                        <div class="os-image" aria-hidden="true">
                            @if ($image = \App\Models\ShopSetting::imageUrl($item['image'] ?? null, 'products'))
                                <img src="{{ $image }}" alt="" loading="lazy">
                            @else
                                <x-redesign.icon :name="$item['icon']" />
                            @endif
                        </div>
                        <span class="os-caption">{{ $shopCategories[$item['category']][0] }}</span>
                        <h3>{{ $item['name'] }}</h3>
                        @if (isset($item['price']))
                            <span class="os-price">@if($discount = \App\Support\ShopCatalogFilter::discount($item))<s class="os-old-price">{{ number_format((float) $item['old_price'], 2, ',', '.') }} ₺</s>@endif{{ number_format((float) $item['price'], 2, ',', '.') }} ₺ @if($discount)<span class="os-discount">%{{ $discount }} indirim</span>@endif</span>
                        @else
                            <span class="os-price os-no-price">Fiyat belirlenmedi</span>
                        @endif
                    </a>
                    <div class="os-item-actions">
                        <button type="button" class="os-like" data-shop-like="{{ $slug }}" aria-label="{{ $item['name'] }} – favori" aria-pressed="false"><x-redesign.icon name="heart" /></button>
                        <button type="button" class="os-detail" data-shop-add-cart="{{ $slug }}">Sepete ekle</button>
                    </div>
                </article>
            @empty
                <p class="os-note" style="grid-column:1/-1">{{ $shopFilterCount ? 'Filtrelere uygun ürün bulunamadı.' : 'Bu kategoride henüz ürün bulunmuyor.' }}</p>
            @endforelse
        </div>
    </section>

    <dialog class="os-tool-dialog os-filter-dialog" id="shop-filter-dialog" aria-labelledby="shop-filter-title">
        <div class="os-heading">
            <h2 id="shop-filter-title">Filtrele ve sırala</h2>
            <form method="dialog"><button type="submit" class="os-tool" aria-label="Kapat"><x-redesign.icon name="x" /></button></form>
        </div>
        <form class="os-filter-form" method="GET" action="{{ route('shop') }}">
            @if ($shopCategory)<input type="hidden" name="kategori" value="{{ $shopCategory }}">@endif
            <fieldset>
                <legend>Fiyat aralığı (₺)</legend>
                <div class="os-filter-prices">
                    <div class="os-filter-field"><label for="shop-min-price">En düşük</label><input id="shop-min-price" name="min_price" type="number" min="0" max="99999999" step="0.01" placeholder="0" value="{{ $shopFilters['min_price'] ?? '' }}"></div>
                    <div class="os-filter-field"><label for="shop-max-price">En yüksek</label><input id="shop-max-price" name="max_price" type="number" min="0" max="99999999" step="0.01" placeholder="Sınırsız" value="{{ $shopFilters['max_price'] ?? '' }}"></div>
                </div>
            </fieldset>
            <label class="os-filter-check"><input type="checkbox" name="discount" value="1" @checked(isset($shopFilters['discount']))> Sadece indirimli ürünler</label>
            <div class="os-filter-field">
                <label for="shop-stock">Stok durumu</label>
                <select id="shop-stock" name="stock">
                    <option value="">Tümü</option>
                    <option value="in" @selected(($shopFilters['stock'] ?? '') === 'in')>Stokta olanlar</option>
                    <option value="out" @selected(($shopFilters['stock'] ?? '') === 'out')>Stokta olmayanlar</option>
                    <option value="unknown" @selected(($shopFilters['stock'] ?? '') === 'unknown')>Stok belirtilmemiş</option>
                </select>
            </div>
            <div class="os-filter-field">
                <label for="shop-sort">Sıralama</label>
                <select id="shop-sort" name="sort">
                    <option value="">Varsayılan</option>
                    <option value="price_asc" @selected(($shopFilters['sort'] ?? '') === 'price_asc')>En düşük fiyat</option>
                    <option value="price_desc" @selected(($shopFilters['sort'] ?? '') === 'price_desc')>En yüksek fiyat</option>
                    <option value="discount_desc" @selected(($shopFilters['sort'] ?? '') === 'discount_desc')>En yüksek indirim</option>
                    <option value="name" @selected(($shopFilters['sort'] ?? '') === 'name')>Ürün adı (A-Z)</option>
                </select>
            </div>
            <div class="os-filter-actions">
                <a href="{{ route('shop', $shopCategory ? ['kategori' => $shopCategory] : []) }}">Temizle</a>
                <button type="submit">Uygula</button>
            </div>
        </form>
    </dialog>

    <dialog class="os-tool-dialog" data-shop-dialog aria-labelledby="shop-dialog-title">
        <div class="os-heading">
            <h2 id="shop-dialog-title">Mağaza</h2>
            <form method="dialog"><button type="submit" class="os-tool" aria-label="Kapat"><x-redesign.icon name="x" /></button></form>
        </div>
        <div class="os-tool-empty" data-shop-panel="cart" hidden>
            <svg data-shop-cart-empty viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 3h2l2.4 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L22 7H5"/></svg>
            <strong data-shop-cart-empty>Sepetiniz boş</strong>
            <ul class="os-favorite-list" data-shop-cart-list hidden>
                @foreach ($shopExamples as $cartSlug => $cartItem)
                    <li data-shop-cart-row="{{ $cartSlug }}" hidden>
                        <a href="{{ route('shop.product', ['slug' => $cartSlug]) }}">
                            <span class="os-favorite-thumb" aria-hidden="true">
                                @if ($cartImage = \App\Models\ShopSetting::imageUrl($cartItem['image'] ?? null, 'products'))
                                    <img src="{{ $cartImage }}" alt="" loading="lazy">
                                @else
                                    <x-redesign.icon :name="$cartItem['icon']" />
                                @endif
                            </span>
                            <span class="os-favorite-info">
                                <span class="os-favorite-name">{{ $cartItem['name'] }}</span>
                                <span class="os-favorite-price">@if (isset($cartItem['price'])){{ number_format((float) $cartItem['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                            </span>
                        </a>
                        <button type="button" class="os-tool" data-shop-remove-cart="{{ $cartSlug }}" aria-label="{{ $cartItem['name'] }} – sepetten çıkar"><x-redesign.icon name="x" /></button>
                    </li>
                @endforeach
            </ul>
            <a class="os-checkout-link" data-shop-checkout href="{{ route('shop.checkout') }}" hidden>Ödemeye geç <x-redesign.icon name="chevron-right" /></a>
            <p class="os-caption">Sepetin bu tarayıcıda saklanır. Satış henüz başlamadı.</p>
        </div>
        <div class="os-tool-empty" data-shop-panel="favorites" hidden>
            <span data-shop-favorite-empty aria-hidden="true"><x-redesign.icon name="heart" /></span>
            <strong data-shop-favorite-empty>Favori ürününüz yok</strong>
            <p class="os-caption" data-shop-favorite-empty>Beğendiğiniz ürünleri kalp simgesine tıklayarak ekleyebilirsiniz.</p>
            <ul class="os-favorite-list" data-shop-favorite-list hidden>
                @foreach ($shopExamples as $favoriteSlug => $favoriteItem)
                    <li data-shop-favorite-row="{{ $favoriteSlug }}" hidden>
                        <a href="{{ route('shop.product', ['slug' => $favoriteSlug]) }}">
                            <span class="os-favorite-thumb" aria-hidden="true">
                                @if ($favoriteImage = \App\Models\ShopSetting::imageUrl($favoriteItem['image'] ?? null, 'products'))
                                    <img src="{{ $favoriteImage }}" alt="" loading="lazy">
                                @else
                                    <x-redesign.icon :name="$favoriteItem['icon']" />
                                @endif
                            </span>
                            <span class="os-favorite-info">
                                <span class="os-caption">{{ $shopCategories[$favoriteItem['category']][0] }}</span>
                                <span class="os-favorite-name">{{ $favoriteItem['name'] }}</span>
                                <span class="os-favorite-price">@if (isset($favoriteItem['price'])){{ number_format((float) $favoriteItem['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                            </span>
                        </a>
                        <button type="button" class="os-tool os-like" data-shop-like="{{ $favoriteSlug }}" aria-label="{{ $favoriteItem['name'] }} – favori" aria-pressed="true"><x-redesign.icon name="heart" /></button>
                    </li>
                @endforeach
            </ul>
            <p class="os-caption">Favoriler bu tarayıcıda saklanır.</p>
        </div>
        <div data-shop-panel="profile" hidden>
            @auth
                <div class="os-customer" data-shop-customer data-url="{{ route('shop.customer.show') }}" data-address-url="{{ route('shop.customer.addresses') }}">
                    <p class="os-customer-status" data-shop-profile-status role="status" aria-live="polite" hidden></p>
                    <button type="button" class="os-customer-retry" data-shop-profile-retry hidden>Tekrar dene</button>
                    <div class="os-customer-accordion" aria-label="Müşteri profili bölümleri">
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="general">
                            <summary><x-redesign.icon name="user-round" /><span>Genel bilgiler</span><x-redesign.icon name="chevron-down" /></summary>
                            <div class="os-customer-pane">
                                <form class="os-customer-form" data-shop-profile-form="general" hidden>
                                    <div class="os-customer-row">
                                        <label class="os-customer-field">Ad<input name="first_name" autocomplete="given-name" maxlength="80" required></label>
                                        <label class="os-customer-field">Soyad<input name="last_name" autocomplete="family-name" maxlength="80" required></label>
                                    </div>
                                    <label class="os-customer-field">E-posta<input name="email" type="email" autocomplete="email" readonly></label>
                                    <label class="os-customer-field">Telefon<input name="phone" type="tel" autocomplete="tel" maxlength="25" placeholder="05xx xxx xx xx" required></label>
                                    <p class="os-caption">E-posta adresin OgraFi hesabına bağlıdır.</p>
                                    <button class="os-customer-save" type="submit">Bilgileri kaydet</button>
                                    <button class="os-customer-clear" type="button" data-shop-profile-clear hidden>Kayıtlı müşteri bilgilerini sil</button>
                                </form>
                            </div>
                        </details>
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="delivery">
                            <summary><x-redesign.icon name="map-pin" /><span>Teslimat bilgileri</span><x-redesign.icon name="chevron-down" /></summary>
                            <div class="os-customer-pane">
                                <form class="os-customer-form" data-shop-profile-form="delivery" hidden>
                                    <div class="os-customer-row os-location-row" data-location-row>
                                        @foreach (['province_id' => 'İl', 'district_id' => 'İlçe'] as $field => $label)
                                            <div class="os-customer-field os-location-field">
                                                <span id="shop-location-label-{{ $field }}">{{ $label }}</span>
                                                <select name="{{ $field }}" aria-labelledby="shop-location-label-{{ $field }}" required @disabled($field === 'district_id')><option value="">{{ $label }} seçin</option></select>
                                                <button type="button" class="os-location-trigger" data-location-trigger="{{ $field }}" aria-labelledby="shop-location-label-{{ $field }} shop-location-value-{{ $field }}" aria-controls="shop-location-options" aria-haspopup="listbox" aria-expanded="false" hidden><span id="shop-location-value-{{ $field }}">{{ $label }} seçin</span><x-redesign.icon name="chevron-down" /></button>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="os-customer-field os-location-field" data-location-neighborhood>
                                        <span id="shop-location-label-neighborhood_id">Mahalle</span>
                                        <select name="neighborhood_id" aria-labelledby="shop-location-label-neighborhood_id" required disabled><option value="">Mahalle seçin</option></select>
                                        <button type="button" class="os-location-trigger" data-location-trigger="neighborhood_id" aria-labelledby="shop-location-label-neighborhood_id shop-location-value-neighborhood_id" aria-controls="shop-location-options" aria-haspopup="listbox" aria-expanded="false" hidden><span id="shop-location-value-neighborhood_id">Mahalle seçin</span><x-redesign.icon name="chevron-down" /></button>
                                    </div>
                                    <div class="os-location-picker" data-location-picker hidden>
                                        <div class="os-location-search"><x-redesign.icon name="search" /><input type="search" data-location-search role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="shop-location-options" aria-label="Listede ara" placeholder="Ara…" autocomplete="off"></div>
                                        <div class="os-location-options" id="shop-location-options" role="listbox" aria-label="Adres seçenekleri" data-location-options></div>
                                        <p class="os-location-no-results" data-location-empty hidden>Sonuç bulunamadı.</p>
                                        <template data-location-check><x-redesign.icon name="check" /></template>
                                    </div>
                                    <p class="os-customer-status" data-shop-address-status role="status" hidden></p>
                                    <button type="button" class="os-customer-retry" data-shop-address-retry hidden>Adres listesini tekrar yükle</button>
                                    <label class="os-customer-field">Açık adres<textarea name="address" autocomplete="street-address" rows="3" maxlength="500" placeholder="Cadde/sokak, bina ve daire no" required></textarea></label>
                                    <label class="os-customer-field">Posta kodu (isteğe bağlı)<input name="postal_code" autocomplete="postal-code" inputmode="numeric" pattern="[0-9]{5}" maxlength="5"></label>
                                    <p class="os-caption">Teslimat bilgilerin herkese açık profilinde görünmez.</p>
                                    <button class="os-customer-save" type="submit">Adresi kaydet</button>
                                </form>
                            </div>
                        </details>
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="orders">
                            <summary><x-redesign.icon name="shopping-bag" /><span>Siparişler</span><x-redesign.icon name="chevron-down" /></summary>
                            <div class="os-customer-pane">
                                <div class="os-customer-empty"><x-redesign.icon name="shopping-bag" /><strong>Henüz siparişin yok</strong><p class="os-caption">Satış sistemi açıldığında siparişlerin burada görüntülenecek.</p></div>
                            </div>
                        </details>
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="courier">
                            <summary><x-redesign.icon name="truck" /><span>Kurye bilgileri</span><x-redesign.icon name="chevron-down" /></summary>
                            <div class="os-customer-pane">
                                <div class="os-customer-empty"><x-redesign.icon name="truck" /><strong>Aktif gönderin yok</strong><p class="os-caption">Kargo ve kurye takip bilgilerin gönderim sistemi açıldığında burada yer alacak.</p></div>
                            </div>
                        </details>
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="downloads">
                            <summary><x-redesign.icon name="download" /><span>İndirilebilir içerikler</span><x-redesign.icon name="chevron-down" /></summary>
                            <div class="os-customer-pane">
                                <div class="os-customer-empty"><x-redesign.icon name="download" /><strong>İndirilebilir içeriğin yok</strong><p class="os-caption">Dijital ürünlerin satışa açıldığında erişim hakkı kazandığın dosyalar burada listelenecek.</p></div>
                            </div>
                        </details>
                    </div>
                </div>
            @else
                <div class="os-tool-empty">
                    <x-redesign.icon name="user-round" />
                    <strong>Shop profilim</strong>
                    <p class="os-caption">Müşteri bilgilerini kaydetmek için OgraFi hesabına giriş yap.</p>
                    <a class="os-tool-link" href="{{ route('login') }}">Giriş yap</a>
                </div>
            @endauth
        </div>
    </dialog>

</div>
<script>
(() => {
    const button = document.querySelector('[data-shop-filter-open]');
    const dialog = document.getElementById('shop-filter-dialog');
    if (!button || !dialog || typeof dialog.showModal !== 'function') return;
    button.addEventListener('click', () => {
        if (!dialog.open) {
            dialog.showModal();
            button.setAttribute('aria-expanded', 'true');
        }
    });
    dialog.addEventListener('close', () => {
        button.setAttribute('aria-expanded', 'false');
        button.focus({preventScroll:true});
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    const min = dialog.querySelector('[name=min_price]');
    const max = dialog.querySelector('[name=max_price]');
    const validate = () => max.setCustomValidity(min.value !== '' && max.value !== '' && Number(max.value) < Number(min.value) ? 'En yüksek fiyat en düşük fiyattan küçük olamaz.' : '');
    min.addEventListener('input', validate);
    max.addEventListener('input', validate);
})();
(() => {
    const shop = document.querySelector('.og-shop');
    if (!shop) return;
    // Keep the original header in the document flow; only switch its visibility.
    const marker = shop.querySelector('.os-shop-start');
    const shopHeader = shop.querySelector('[data-shop-sticky-header]');
    const siteHeader = document.querySelector('body > header.ust');
    if (marker && shopHeader && siteHeader) {
        const modeClass = 'r6-shop-scroll-down';
        const mobileHeader = window.matchMedia('(max-width:700px)');
        let lastY = Math.max(0, window.scrollY);
        let frame = 0;
        const normal = () => document.body.classList.remove(modeClass);
        const updateHeader = () => {
            frame = 0;
            const y = Math.max(0, window.scrollY);
            if (!mobileHeader.matches) {
                normal();
                lastY = y;
                return;
            }
            if (shop.querySelector('dialog[open]')) {
                lastY = y;
                return;
            }
            if (y === 0 || marker.getBoundingClientRect().top > 0) {
                normal();
                lastY = y;
                return;
            }
            const delta = y - lastY;
            if (Math.abs(delta) < 6) return;
            lastY = y;
            const keyboardInHeader = siteHeader.contains(document.activeElement) && document.activeElement.matches(':focus-visible');
            document.body.classList.toggle(modeClass, delta > 0 && !keyboardInHeader);
        };
        window.addEventListener('scroll', () => {
            if (!frame) frame = requestAnimationFrame(updateHeader);
        }, {passive:true});
        window.addEventListener('resize', () => {
            lastY = Math.max(0, window.scrollY);
            if (!mobileHeader.matches || marker.getBoundingClientRect().top > 0) normal();
        }, {passive:true});
        window.addEventListener('pageshow', () => {
            normal();
            lastY = Math.max(0, window.scrollY);
        });
        window.addEventListener('pagehide', normal);
    }
    // Touch feedback must not rely on desktop hover or block normal navigation/scroll.
    const mobileCards = window.matchMedia('(max-width:700px)');
    let pressedCard = null;
    let pressedPointer = null;
    const releaseCard = event => {
        if (event && event.pointerId !== pressedPointer) return;
        if (pressedCard) pressedCard.classList.remove('os-item-pressed');
        pressedCard = null;
        pressedPointer = null;
    };
    shop.addEventListener('pointerdown', event => {
        if (!mobileCards.matches || !event.isPrimary || event.button !== 0) return;
        const card = event.target.closest('.os-item');
        if (!card) return;
        releaseCard();
        pressedCard = card;
        pressedPointer = event.pointerId;
        card.classList.add('os-item-pressed');
    }, {passive:true});
    window.addEventListener('pointerup', releaseCard, {passive:true});
    window.addEventListener('pointercancel', releaseCard, {passive:true});
    window.addEventListener('pagehide', () => releaseCard());
    window.addEventListener('blur', () => releaseCard());
    const key = 'ografi-shop-favorites-v1-{{ auth()->id() ?? "guest" }}';
    const rows = Array.from(shop.querySelectorAll('[data-shop-favorite-row]'));
    const allowed = new Set(rows.map(row => row.dataset.shopFavoriteRow));
    const buttons = Array.from(shop.querySelectorAll('[data-shop-like]'));
    let favorites = new Set();
    try {
        const saved = JSON.parse(localStorage.getItem(key) || '[]');
        if (Array.isArray(saved)) favorites = new Set(saved.filter(slug => allowed.has(slug)));
    } catch (_) {}
    const render = () => {
        buttons.forEach(button => button.setAttribute('aria-pressed', String(favorites.has(button.dataset.shopLike))));
        const count = shop.querySelector('[data-shop-favorite-count]');
        if (count) {
            count.textContent = favorites.size > 99 ? '99+' : String(favorites.size);
            count.hidden = favorites.size === 0;
            count.closest('button').setAttribute('aria-label', 'Favorilerim (' + favorites.size + ' ürün)');
        }
        rows.forEach(row => { row.hidden = !favorites.has(row.dataset.shopFavoriteRow); });
        const list = shop.querySelector('[data-shop-favorite-list]');
        if (list) list.hidden = favorites.size === 0;
        shop.querySelectorAll('[data-shop-favorite-empty]').forEach(el => { el.hidden = favorites.size !== 0; });
    };
    buttons.forEach(button => button.addEventListener('click', () => {
        const slug = button.dataset.shopLike;
        if (!allowed.has(slug)) return;
        if (favorites.has(slug)) favorites.delete(slug); else favorites.add(slug);
        try { localStorage.setItem(key, JSON.stringify(Array.from(favorites))); } catch (_) {}
        render();
    }));
    render();

    const cartKey = 'ografi-shop-cart-v1-{{ auth()->id() ?? "guest" }}';
    const cartRows = Array.from(shop.querySelectorAll('[data-shop-cart-row]'));
    const cartAllowed = new Set(cartRows.map(row => row.dataset.shopCartRow));
    const cart = new Set();
    try {
        const saved = JSON.parse(localStorage.getItem(cartKey) || '[]');
        if (Array.isArray(saved)) saved.forEach(slug => { if (cartAllowed.has(slug)) cart.add(slug); });
    } catch (_) {}
    const renderCart = () => {
        cartRows.forEach(row => { row.hidden = !cart.has(row.dataset.shopCartRow); });
        shop.querySelector('[data-shop-cart-list]').hidden = cart.size === 0;
        shop.querySelectorAll('[data-shop-cart-empty]').forEach(el => { el.toggleAttribute('hidden', cart.size !== 0); });
        shop.querySelector('[data-shop-checkout]').hidden = cart.size === 0;
        const count = shop.querySelector('[data-shop-cart-count]');
        count.textContent = cart.size > 99 ? '99+' : String(cart.size);
        count.hidden = cart.size === 0;
        count.closest('button').setAttribute('aria-label', 'Sepetim (' + cart.size + ' ürün)');
    };
    const saveCart = () => {
        try { localStorage.setItem(cartKey, JSON.stringify([...cart])); } catch (_) {}
        renderCart();
    };
    shop.querySelectorAll('[data-shop-add-cart]').forEach(button => button.addEventListener('click', () => {
        const slug = button.dataset.shopAddCart;
        if (!cartAllowed.has(slug)) return;
        if (cart.has(slug)) {
            window.ografiToast?.info('Bu ürün zaten sepetinde.');
            return;
        }
        cart.add(slug);
        saveCart();
        window.ografiToast?.success('Ürün sepete eklendi.');
    }));
    shop.querySelectorAll('[data-shop-remove-cart]').forEach(button => button.addEventListener('click', () => {
        cart.delete(button.dataset.shopRemoveCart);
        saveCart();
    }));
    const refreshCart = () => {
        try {
            const saved = JSON.parse(localStorage.getItem(cartKey) || '[]');
            cart.clear();
            if (Array.isArray(saved)) saved.forEach(slug => { if (cartAllowed.has(slug)) cart.add(slug); });
        } catch (_) {}
        renderCart();
    };
    window.addEventListener('pageshow', refreshCart);
    window.addEventListener('storage', event => { if (event.key === cartKey || event.key === null) refreshCart(); });
    renderCart();
})();
(() => {
    const dialog = document.querySelector('[data-shop-dialog]');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const titles = {cart:'Sepetim', favorites:'Favorilerim', profile:'Shop profilim'};
    let opener = null;
    document.querySelectorAll('[data-shop-tool]').forEach(button => {
        button.addEventListener('click', () => {
            const panel = button.dataset.shopTool;
            if (!Object.hasOwn(titles,panel) || dialog.open) return;
            opener = button;
            dialog.querySelector('#shop-dialog-title').textContent = titles[panel];
            dialog.querySelectorAll('[data-shop-panel]').forEach(el => { el.hidden = el.dataset.shopPanel !== panel; });
            dialog.showModal();
            if (panel === 'profile') dialog.dispatchEvent(new Event('shop:profile-open'));
        });
    });
    dialog.addEventListener('close', () => { if (opener) opener.focus({preventScroll:true}); });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
})();
(() => {
    const root = document.querySelector('[data-shop-customer]');
    if (!root) return;
    const dialog = root.closest('dialog');
    const forms = [...root.querySelectorAll('[data-shop-profile-form]')];
    const items = [...root.querySelectorAll('[data-shop-customer-item]')];
    const status = root.querySelector('[data-shop-profile-status]');
    const retry = root.querySelector('[data-shop-profile-retry]');
    const clear = root.querySelector('[data-shop-profile-clear]');
    const sectionFields = {general:['first_name','last_name','phone'], delivery:['province_id','district_id','neighborhood_id','address','postal_code']};
    const delivery = forms.find(form => form.dataset.shopProfileForm === 'delivery');
    const province = delivery.elements.province_id, district = delivery.elements.district_id, neighborhood = delivery.elements.neighborhood_id;
    const addressStatus = root.querySelector('[data-shop-address-status]');
    const addressRetry = root.querySelector('[data-shop-address-retry]');
    const addressSave = delivery.querySelector('[type=submit]');
    let catalogReady = false, districts = [], savedAddress = {};
    let busy = false, loaded = false, confirming = false;
    const selects = [province, district, neighborhood];
    const triggers = new Map(selects.map(select => [select, delivery.querySelector('[data-location-trigger="'+select.name+'"]')]));
    const picker = delivery.querySelector('[data-location-picker]');
    const search = picker.querySelector('[data-location-search]');
    const optionList = picker.querySelector('[data-location-options]');
    const empty = picker.querySelector('[data-location-empty]');
    const check = picker.querySelector('[data-location-check]');
    let currentSelect = null, activeIndex = -1, filtered = [], positionFrame = 0;
    // Keep the single picker inside the dialog's top layer, but outside the form layout.
    dialog.append(picker);
    const fold = value => value.toLocaleLowerCase('tr').normalize('NFD').replace(/\p{M}/gu, '').replace(/ı/g, 'i');
    function syncLocations() {
        for (const [select, button] of triggers) {
            button.disabled = select.disabled;
            button.querySelector('span').textContent = select.selectedOptions[0]?.textContent || select.options[0]?.textContent || '';
        }
    }
    function placePicker() {
        positionFrame = 0;
        if (!currentSelect || picker.hidden || !dialog.open) return;
        const button = triggers.get(currentSelect);
        const anchor = button.getBoundingClientRect();
        const rect = dialog.getBoundingClientRect();
        const viewport = window.visualViewport;
        const leftEdge = Math.max(rect.left + dialog.clientLeft + 8, (viewport?.offsetLeft || 0) + 8);
        const rightEdge = Math.min(rect.left + dialog.clientLeft + dialog.clientWidth - 8, (viewport?.offsetLeft || 0) + (viewport?.width || window.innerWidth) - 8);
        const topEdge = Math.max(rect.top + dialog.clientTop + 8, (viewport?.offsetTop || 0) + 8);
        const bottomEdge = Math.min(rect.top + dialog.clientTop + dialog.clientHeight - 8, (viewport?.offsetTop || 0) + (viewport?.height || window.innerHeight) - 8);
        if (anchor.bottom <= topEdge || anchor.top >= bottomEdge || rightEdge <= leftEdge || bottomEdge <= topEdge) {
            closePicker(); return;
        }
        const width = Math.min(rightEdge-leftEdge, Math.max(anchor.width, 220));
        const left = Math.min(Math.max(anchor.left, leftEdge), rightEdge-width);
        const below = Math.max(0, bottomEdge-anchor.bottom-5);
        const above = Math.max(0, anchor.top-topEdge-5);
        const desired = Math.min(246, 56 + filtered.length * (window.matchMedia('(max-width:700px)').matches ? 43 : 35));
        const down = below >= desired || below >= above;
        const space = down ? below : above;
        // In a very short viewport, overlay the form rather than pushing it down.
        const floating = space < 112;
        const height = Math.max(0, Math.min(desired, floating ? bottomEdge-topEdge : space));
        picker.style.width = width+'px';
        picker.style.maxHeight = height+'px';
        optionList.style.maxHeight = Math.max(0, height-53)+'px';
        const actual = picker.getBoundingClientRect().height;
        const top = floating ? Math.max(topEdge, Math.min(anchor.bottom+5, bottomEdge-actual))
            : down ? anchor.bottom+5 : anchor.top-5-actual;
        picker.style.left = (left-rect.left-dialog.clientLeft+dialog.scrollLeft)+'px';
        picker.style.top = (top-rect.top-dialog.clientTop+dialog.scrollTop)+'px';
    }
    function schedulePicker() {
        if (currentSelect && !positionFrame) positionFrame = requestAnimationFrame(placePicker);
    }
    function scrollChoice(row) {
        if (!row) return;
        const top = row.offsetTop - optionList.offsetTop;
        const bottom = top + row.offsetHeight;
        if (top < optionList.scrollTop) optionList.scrollTop = top;
        else if (bottom > optionList.scrollTop + optionList.clientHeight) optionList.scrollTop = bottom-optionList.clientHeight;
    }
    function closePicker(focus = false) {
        if (!currentSelect) return;
        const button = triggers.get(currentSelect);
        button.setAttribute('aria-expanded', 'false');
        picker.hidden = true;
        if (positionFrame) cancelAnimationFrame(positionFrame);
        positionFrame = 0;
        search.removeAttribute('aria-activedescendant');
        currentSelect = null;
        if (focus && !button.disabled) button.focus({preventScroll:true});
    }
    function highlight(index, scroll = false) {
        const rows = [...optionList.children];
        activeIndex = rows.length ? Math.max(0, Math.min(index, rows.length-1)) : -1;
        rows.forEach((row,i) => row.classList.toggle('is-active', i === activeIndex));
        if (activeIndex >= 0) {
            search.setAttribute('aria-activedescendant', rows[activeIndex].id);
            if (scroll) scrollChoice(rows[activeIndex]);
        } else search.removeAttribute('aria-activedescendant');
    }
    function choose(index) {
        const select = currentSelect, option = filtered[index];
        if (!select || !option || select.disabled || busy) return;
        select.value = option.value;
        closePicker(true);
        syncLocations();
        select.dispatchEvent(new Event('change', {bubbles:true}));
    }
    function renderChoices() {
        if (!currentSelect) return;
        const term = fold(search.value.trim());
        filtered = Array.from(currentSelect.options).filter(option => option.value && fold(option.textContent).includes(term));
        optionList.replaceChildren();
        const fragment = document.createDocumentFragment();
        filtered.forEach((option,i) => {
            const row = document.createElement('button');
            row.type = 'button'; row.tabIndex = -1; row.className = 'os-location-option';
            row.id = 'shop-location-option-'+i;
            row.setAttribute('role','option');
            row.setAttribute('aria-selected', String(option.value === currentSelect.value));
            const label = document.createElement('span'); label.textContent = option.textContent; row.append(label);
            if (option.value === currentSelect.value) row.append(check.content.cloneNode(true));
            row.addEventListener('click', () => choose(i));
            fragment.append(row);
        });
        optionList.append(fragment);
        empty.hidden = filtered.length !== 0;
        const selected = filtered.findIndex(option => option.value === currentSelect.value);
        highlight(selected >= 0 ? selected : 0, false);
        optionList.scrollTop = 0;
        placePicker();
        if (selected > 0) scrollChoice(optionList.children[selected]);
    }
    function openPicker(select, focusSearch = true) {
        if (select.disabled || busy) return;
        if (currentSelect === select) { closePicker(true); return; }
        closePicker();
        currentSelect = select;
        const button = triggers.get(select);
        button.setAttribute('aria-expanded','true');
        // Position before paint; the surrounding address fields never move.
        picker.style.top = '0px'; picker.style.left = '0px';
        picker.hidden = false;
        search.value = '';
        const label = delivery.querySelector('#shop-location-label-'+select.name).textContent;
        search.placeholder = label+' ara…';
        search.setAttribute('aria-label', label+' ara');
        renderChoices();
        if (focusSearch) search.focus({preventScroll:true});
        schedulePicker();
    }
    for (const [select, button] of triggers) {
        // Native select remains the canonical value; custom UI mirrors it.
        select.required = false;
        select.hidden = true;
        button.hidden = false;
        button.addEventListener('click', event => openPicker(select, event.detail === 0 || !window.matchMedia('(pointer:coarse)').matches));
    }
    syncLocations();
    search.addEventListener('input', renderChoices);
    dialog.addEventListener('scroll', schedulePicker, {passive:true});
    window.addEventListener('resize', schedulePicker, {passive:true});
    window.visualViewport?.addEventListener('resize', schedulePicker, {passive:true});
    window.visualViewport?.addEventListener('scroll', schedulePicker, {passive:true});
    search.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(activeIndex + (event.key === 'ArrowDown' ? 1 : -1), true);
        } else if (event.key === 'Enter') {
            event.preventDefault(); choose(activeIndex);
        } else if (event.key === 'Escape') {
            event.preventDefault(); event.stopPropagation(); closePicker(true);
        } else if (event.key === 'Tab') {
            const button = currentSelect && triggers.get(currentSelect);
            closePicker();
            button?.focus({preventScroll:true});
        }
    });
    dialog.addEventListener('pointerdown', event => {
        if (currentSelect && !picker.contains(event.target) && !event.target.closest('[data-location-trigger]')) closePicker();
    });
    dialog.addEventListener('cancel', event => {
        if (currentSelect) { event.preventDefault(); closePicker(true); }
    });
    dialog.addEventListener('close', () => closePicker());
    delivery.closest('details').addEventListener('toggle', event => { if (!event.currentTarget.open) closePicker(); });
    const message = (text, error = false) => { status.textContent = text; status.dataset.error = String(error); status.hidden = !text; };
    const setBusy = value => {
        busy = value;
        if (value) closePicker();
        forms.forEach(form => form.querySelectorAll('button,input,textarea,select').forEach(el => { el.disabled = value; }));
        if (!value) {
            province.disabled = !catalogReady;
            district.disabled = !catalogReady || !province.value;
            neighborhood.disabled = !catalogReady || !district.value;
            addressSave.disabled = !catalogReady;
        }
        syncLocations();
    };
    const resetConfirmation = () => { confirming = false; clear.textContent = 'Kayıtlı müşteri bilgilerini sil'; };
    items.forEach(item => item.addEventListener('toggle', () => {
        if (!item.open) return;
        // Explicit fallback for browsers without the native details name grouping.
        items.forEach(other => { if (other !== item && other.open) other.open = false; });
        resetConfirmation();
        if (!busy) {
            message('');
            retry.hidden = true;
            if (!loaded && sectionFields[item.dataset.shopCustomerItem]) load();
        }
    }));
    const fill = (data, only = null) => {
        forms.forEach(form => {
            const section = form.dataset.shopProfileForm;
            if (only && only !== section) return;
            const keys = section === 'general' ? [...sectionFields.general, 'email'] : ['address','postal_code'];
            keys.forEach(key => {
                form.elements[key].value = data.profile?.[key] ?? '';
            });
        });
        if (!only || only === 'delivery') savedAddress = data.profile || {};
        clear.hidden = !data.saved;
    };
    const sortNames = rows => [...rows].sort((a,b) => a.name.localeCompare(b.name,'tr'));
    function options(select, rows, placeholder, id = '', oldName = '') {
        select.replaceChildren(new Option(placeholder, ''));
        sortNames(rows).forEach(row => select.add(new Option(row.name, String(row.id))));
        const matched = rows.find(row => String(row.id) === String(id) || (!id && oldName && row.name.toLocaleLowerCase('tr') === oldName.toLocaleLowerCase('tr')));
        select.value = matched ? String(matched.id) : '';
        syncLocations();
    }
    const addressMessage = (text, error = false) => {
        addressStatus.textContent = text;
        addressStatus.dataset.error = String(error);
        addressStatus.hidden = !text;
        addressRetry.hidden = !error;
    };
    async function locations(id = '') {
        const url = new URL(root.dataset.addressUrl, window.location.origin);
        if (id) url.searchParams.set('province_id', id);
        const response = await fetch(url, {credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
        if (!response.ok) throw new Error('Adres listesi yüklenemedi. Tekrar dene.');
        return response.json();
    }
    function setNeighborhood(id = '', name = '') {
        const rows = districts.find(d => String(d.id) === district.value)?.neighborhoods || [];
        options(neighborhood, rows, 'Mahalle seçin', id, name);
    }
    async function setDistrict(id = '', name = '', nid = '', nname = '') {
        districts = [];
        options(district, [], 'İlçe seçin');
        options(neighborhood, [], 'Mahalle seçin');
        if (!province.value) return;
        districts = (await locations(province.value)).districts || [];
        options(district, districts, 'İlçe seçin', id, name);
        setNeighborhood(nid, nname);
    }
    async function initializeAddresses() {
        catalogReady = false;
        addressMessage('Adres listesi yükleniyor…');
        try {
            const data = await locations();
            options(province, data.provinces || [], 'İl seçin', savedAddress.province_id, savedAddress.province);
            await setDistrict(savedAddress.district_id, savedAddress.district, savedAddress.neighborhood_id, savedAddress.neighborhood);
            catalogReady = true;
            addressMessage(savedAddress.address && !neighborhood.value ? 'Kayıtlı adresin için mahalleyi yeniden seç.' : '');
        } catch (e) { addressMessage(e.message, true); }
    }
    province.addEventListener('change', async () => {
        if (busy) return;
        setBusy(true); addressMessage('İlçeler yükleniyor…');
        try { await setDistrict(); addressMessage(''); }
        catch (e) { catalogReady = false; addressMessage(e.message, true); }
        finally { setBusy(false); }
    });
    district.addEventListener('change', () => {
        setNeighborhood(); neighborhood.disabled = !district.value;
        syncLocations();
    });
    addressRetry.addEventListener('click', async () => {
        if (busy) return;
        setBusy(true);
        try { await initializeAddresses(); } finally { setBusy(false); }
    });
    async function request(method, body) {
        const response = await fetch(root.dataset.url, {
            method, credentials:'same-origin', cache:'no-store',
            headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || '', 'X-Requested-With':'XMLHttpRequest'},
            ...(body ? {body:JSON.stringify(body)} : {})
        });
        if (response.status === 401 || response.status === 419) throw new Error('Oturumun sona erdi. Sayfayı yenileyip tekrar giriş yap.');
        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            throw new Error(Object.values(data.errors || {}).flat()[0] || 'İşlem tamamlanamadı. Tekrar dene.');
        }
        return response.json();
    }
    async function load() {
        if (busy) return;
        setBusy(true); loaded = false; forms.forEach(form => { form.hidden = true; }); retry.hidden = true; message('Bilgiler yükleniyor…');
        try { fill(await request('GET')); loaded = true; forms.forEach(form => { form.hidden = false; }); message(''); await initializeAddresses(); }
        catch (e) { message(e.message, true); retry.hidden = false; }
        finally { setBusy(false); }
    }
    dialog.addEventListener('shop:profile-open', () => {
        items.forEach(item => { item.open = false; });
        resetConfirmation();
        loaded = false;
        forms.forEach(form => { form.hidden = true; });
        retry.hidden = true;
        if (!busy) message('');
    });
    retry.addEventListener('click', load);
    forms.forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !form.reportValidity()) return;
        const section = form.dataset.shopProfileForm;
        if (section === 'delivery') {
            const missing = selects.find(select => !select.value);
            if (missing || !catalogReady) {
                addressMessage('İl, ilçe ve mahalle seçimlerini tamamla.');
                if (missing) openPicker(missing);
                return;
            }
        }
        const body = {section, ...Object.fromEntries(sectionFields[section].map(key => [key, form.elements[key].value]))};
        resetConfirmation();
        setBusy(true); message('Kaydediliyor…');
        try { fill(await request('PATCH', body), section); message('Bilgilerin kaydedildi.'); window.ografiToast?.success('Müşteri bilgilerin kaydedildi.'); }
        catch (e) { message(e.message, true); }
        finally { setBusy(false); }
    }));
    clear.addEventListener('click', async () => {
        if (busy) return;
        if (!confirming) { confirming = true; clear.textContent = 'Silmek için tekrar tıkla'; message('Kaydedilen teslimat ve iletişim bilgilerin silinecek.'); return; }
        setBusy(true);
        try { fill(await request('DELETE')); await initializeAddresses(); message('Kayıtlı müşteri bilgilerin silindi.'); }
        catch (e) { message(e.message, true); }
        finally { resetConfirmation(); setBusy(false); }
    });
    dialog.addEventListener('close', resetConfirmation);
})();
(() => {
    const root = document.querySelector('[data-shop-slides]');
    if (!root) return;
    const viewport = root.querySelector('[data-shop-viewport]');
    const track = root.querySelector('[data-shop-track]');
    const slides = Array.from(root.querySelectorAll('[data-shop-slide]'));
    const controls = root.querySelector('.os-slider-controls');
    if (!viewport || !track || slides.length < 2 || !controls) return;
    const dots = Array.from(controls.querySelectorAll('[data-shop-dot]'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const count = slides.length;
    let current = 0, position = 1, timer = null, settleTimer = null, gesture = null;
    const makeClone = slide => {
        const clone = slide.cloneNode(true);
        clone.hidden = false;
        clone.removeAttribute('data-shop-slide');
        clone.setAttribute('aria-hidden', 'true');
        clone.inert = true;
        clone.querySelectorAll('img').forEach(img => { img.loading = 'eager'; });
        return clone;
    };
    track.prepend(makeClone(slides[count - 1]));
    track.append(makeClone(slides[0]));
    slides.forEach(slide => { slide.hidden = false; });
    viewport.classList.add('is-swipeable');
    const render = (animate = false, offset = 0) => {
        track.style.transition = animate && !reducedMotion.matches ? 'transform .28s cubic-bezier(.22,.75,.25,1)' : 'none';
        track.style.transform = 'translate3d(calc(' + (-position * 100) + '% + ' + offset + 'px),0,0)';
    };
    const updateDots = () => {
        slides.forEach((slide, i) => { slide.setAttribute('aria-hidden', String(i !== current)); slide.inert = i !== current; });
        dots.forEach((dot, i) => { if (i === current) dot.setAttribute('aria-current', 'true'); else dot.removeAttribute('aria-current'); });
    };
    const settle = () => {
        if (settleTimer !== null) window.clearTimeout(settleTimer);
        settleTimer = null;
        if (position === 0 || position === count + 1) { position = current + 1; render(); }
    };
    const stopAutoplay = () => { if (timer !== null) window.clearTimeout(timer); timer = null; };
    const scheduleAutoplay = () => {
        stopAutoplay();
        if (document.hidden || gesture) return;
        timer = window.setTimeout(() => { move(1); scheduleAutoplay(); }, 5000);
    };
    const move = step => {
        settle();
        position += step;
        current = (current + step + count) % count;
        updateDots();
        render(true);
        if (position === 0 || position === count + 1) {
            if (reducedMotion.matches) settle();
            else settleTimer = window.setTimeout(settle, 320);
        }
    };
    track.addEventListener('transitionend', event => {
        if (event.target === track && event.propertyName === 'transform') settle();
    });
    controls.hidden = false;
    dots.forEach((dot, i) => dot.addEventListener('click', () => {
        settle();
        position = i + 1;
        current = i;
        updateDots();
        render(true);
        scheduleAutoplay();
    }));
    viewport.addEventListener('dragstart', event => event.preventDefault());
    viewport.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0 || gesture) return;
        stopAutoplay();
        settle();
        render();
        gesture = {id:event.pointerId, x:event.clientX, y:event.clientY, dx:0, axis:null, started:performance.now()};
        try { viewport.setPointerCapture(event.pointerId); } catch (_) {}
    });
    viewport.addEventListener('pointermove', event => {
        if (!gesture || event.pointerId !== gesture.id) return;
        const dx = event.clientX - gesture.x, dy = event.clientY - gesture.y;
        if (!gesture.axis && Math.max(Math.abs(dx),Math.abs(dy)) > 7) gesture.axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
        if (gesture.axis !== 'x') return;
        gesture.dx = Math.max(-viewport.clientWidth, Math.min(viewport.clientWidth, dx));
        viewport.classList.add('is-dragging');
        render(false, gesture.dx);
    });
    const finish = (event, cancelled = false) => {
        if (!gesture || (event && event.pointerId !== gesture.id)) return;
        const {dx, axis, started} = gesture;
        const id = gesture.id;
        gesture = null;
        viewport.classList.remove('is-dragging');
        if (viewport.hasPointerCapture(id)) viewport.releasePointerCapture(id);
        const threshold = Math.min(65, viewport.clientWidth * .18);
        const fastSwipe = Math.abs(dx) > 22 && Math.abs(dx) / Math.max(1,performance.now() - started) > .5;
        if (!cancelled && axis === 'x' && (Math.abs(dx) >= threshold || fastSwipe)) move(dx < 0 ? 1 : -1);
        else render(true);
        scheduleAutoplay();
    };
    viewport.addEventListener('pointerup', event => finish(event));
    viewport.addEventListener('pointercancel', event => finish(event, true));
    viewport.addEventListener('lostpointercapture', event => finish(event, true));
    window.addEventListener('blur', () => finish(null,true));
    document.addEventListener('visibilitychange', () => { if (document.hidden) finish(null,true); scheduleAutoplay(); });
    updateDots();
    render();
    scheduleAutoplay();
})();
</script>
@endsection
