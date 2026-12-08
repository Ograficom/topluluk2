{{-- Shop profilim: Genel bilgiler ve Teslimat formları. İşaretleme, stil ve betik Enes'in Shop penceresinden (origin/main a3fd0d60,
     pages/shop.blade.php) taşındı; betik bir <dialog> içinde çalıştığı için formlar açık, modal olmayan bir dialogda durur. --}}
@push('head')
<style>
.shp-profil-formlar { position:relative; display:block; width:100%; max-width:none; margin:0; padding:0; border:0; background:transparent; color:inherit; overflow:visible }
    .shp-profil-formlar .os-customer { text-align:left; min-width:0 }
    .shp-profil-formlar .os-customer-accordion { display:grid; gap:0; min-width:0 }
    .shp-profil-formlar .os-customer-item { border-bottom:1px solid var(--line); min-width:0 }
    .shp-profil-formlar .os-customer-item:last-child { border-bottom:0 }
    .shp-profil-formlar .os-customer-item summary { display:flex; align-items:center; gap:10px; min-height:48px; padding:10px 2px; cursor:pointer; font-size:14px; font-weight:600; color:var(--ink); list-style:none; user-select:none }
    .shp-profil-formlar .os-customer-item summary::-webkit-details-marker { display:none }
    .shp-profil-formlar .os-customer-item summary::marker { content:'' }
    .shp-profil-formlar .os-customer-item summary:focus-visible { outline:2px solid var(--accent); outline-offset:-2px; border-radius:8px }
    .shp-profil-formlar .os-customer-item summary > svg { width:19px; height:19px; flex:none; color:var(--muted) }
    .shp-profil-formlar .os-customer-item summary > span { flex:1; min-width:0 }
    .shp-profil-formlar .os-customer-item summary > svg:last-child { width:16px; height:16px; transition:transform .18s ease }
    .shp-profil-formlar .os-customer-item[open] summary > svg:last-child { transform:rotate(180deg) }
    .shp-profil-formlar .os-customer-pane { min-width:0; padding:4px 2px 14px }
    @media(prefers-reduced-motion:reduce) { .shp-profil-formlar .os-customer-item summary > svg:last-child { transition:none } }
    .shp-profil-formlar .os-customer-empty { display:grid; justify-items:center; text-align:center; gap:8px; padding:24px 8px }
    .shp-profil-formlar .os-customer-empty svg { width:30px; height:30px; color:var(--muted) }
    .shp-profil-formlar .os-customer-empty strong { font-size:14px }
    .shp-profil-formlar .os-customer-status:not([hidden]) { margin-bottom:10px }
    .shp-profil-formlar .os-customer-form,.shp-profil-formlar .os-customer-section { display:grid; gap:12px }
    .shp-profil-formlar .os-customer-section + .os-customer-section { border-top:1px solid var(--line); padding-top:14px }
    .shp-profil-formlar .os-customer-section h3 { font-size:14px; font-weight:650 }
    .shp-profil-formlar .os-customer-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px }
    .shp-profil-formlar .os-customer-field { display:grid; gap:5px; min-width:0; font-size:12px; font-weight:600 }
    .shp-profil-formlar .os-customer-field input,.shp-profil-formlar .os-customer-field textarea,.shp-profil-formlar .os-customer-field select { display:block; width:100%; min-width:0; border:1px solid var(--line); border-radius:9px; background:var(--chip); color:var(--ink); font:inherit; font-size:14px; font-weight:400; padding:10px; min-height:40px }
    .shp-profil-formlar .os-location-row { align-items:start }
    .shp-profil-formlar .os-location-field { position:relative }
    .shp-profil-formlar .os-location-trigger { display:flex; align-items:center; justify-content:space-between; gap:8px; width:100%; min-width:0; min-height:42px; padding:9px 11px; border:1px solid var(--line); border-radius:10px; background:var(--chip); color:var(--ink); font-size:14px; font-weight:400; text-align:left }
    .shp-profil-formlar .os-location-trigger > span { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap }
    .shp-profil-formlar .os-location-trigger > svg { width:16px; height:16px; flex:none; color:var(--muted); transition:transform .15s }
    .shp-profil-formlar .os-location-trigger[aria-expanded=true] { border-color:var(--accent); background:var(--card) }
    .shp-profil-formlar .os-location-trigger[aria-expanded=true] > svg { transform:rotate(180deg) }
    .shp-profil-formlar .os-location-trigger:disabled { opacity:.5; cursor:default }
    .shp-profil-formlar .os-location-picker { position:absolute; z-index:50; display:flex; flex-direction:column; gap:5px; min-width:0; margin:0; background:var(--card); border:1px solid var(--line); border-radius:12px; padding:6px; box-shadow:0 8px 24px rgba(0,0,0,.13); overflow:hidden }
    .shp-profil-formlar .os-location-picker:not([hidden]) { animation:os-location-open .13s ease-out }
    @keyframes os-location-open { from { opacity:0 } to { opacity:1 } }
    @media(prefers-reduced-motion:reduce) { .shp-profil-formlar .os-location-picker:not([hidden]) { animation:none } }
    .shp-profil-formlar .os-location-search { display:flex; align-items:center; gap:7px; background:var(--chip); border-radius:8px; padding:0 9px }
    .shp-profil-formlar .os-location-search > svg { width:17px; height:17px; color:var(--muted); flex:none }
    .shp-profil-formlar .os-location-search input { width:100%; min-width:0; padding:8px 0; min-height:36px; font:inherit; font-size:14px; border:0; background:transparent; color:var(--ink); outline:0 }
    .shp-profil-formlar .os-location-search:focus-within { outline:1px solid var(--accent) }
    .shp-profil-formlar .os-location-options { display:flex; flex-direction:column; align-items:stretch; gap:1px; min-height:0; max-height:192px; overflow:auto; overscroll-behavior:contain; scrollbar-width:thin; scrollbar-color:var(--line) transparent }
    .shp-profil-formlar .os-location-option { flex:none; display:flex; align-items:center; justify-content:space-between; gap:8px; min-height:34px; padding:7px 9px; border:0; background:transparent; border-radius:7px; font-size:13px; color:var(--ink); text-align:left; overflow-wrap:anywhere }
    .shp-profil-formlar .os-location-option[aria-selected=true] { color:var(--accent); font-weight:600 }
    .shp-profil-formlar .os-location-option:hover,.shp-profil-formlar .os-location-option.is-active { background:var(--chip) }
    .shp-profil-formlar .os-location-option svg { width:15px; height:15px; flex:none; color:var(--accent) }
    .shp-profil-formlar .os-location-no-results { padding:12px 8px; text-align:center; font-size:12px; color:var(--muted) }
    @media(max-width:700px) { .shp-profil-formlar .os-location-trigger { min-height:44px } .shp-profil-formlar .os-location-search input { font-size:16px } .shp-profil-formlar .os-location-option { min-height:42px } }
    @media(prefers-reduced-motion:reduce) { .shp-profil-formlar .os-location-trigger > svg { transition:none } }
    .shp-profil-formlar .os-customer-field input[readonly] { color:var(--muted) }
    .shp-profil-formlar .os-customer-field textarea { resize:vertical }
    .shp-profil-formlar .os-customer-save { background:var(--accent); color:#fff; border:0; border-radius:10px; padding:10px; min-height:42px; font-weight:600 }
    .shp-profil-formlar .os-customer-save:disabled { opacity:.55; cursor:default }
    .shp-profil-formlar .os-customer-clear { border:0; background:transparent; color:var(--muted); padding:8px; font-size:12px }
    .shp-profil-formlar .os-customer-status { font-size:12px; color:var(--muted); overflow-wrap:anywhere }
    .shp-profil-formlar .os-customer-status[data-error=true] { color:#dc3545 }
    .shp-profil-formlar .os-customer-retry { border:0; border-radius:9px; background:var(--chip); color:var(--ink); padding:10px; width:100% }
    .shp-profil-formlar .os-caption { color:var(--muted); font-size:13px }
.shp-profil-formlar .os-customer-item { border-bottom:0 }
.shp-profil-formlar .os-customer-item summary { display:none }
</style>
@endpush
<dialog open class="shp-profil-formlar">
                <div class="os-customer" data-shop-customer data-url="{{ route('shop.customer.show') }}" data-address-url="{{ route('shop.customer.addresses') }}">
                    <p class="os-customer-status" data-shop-profile-status role="status" aria-live="polite" hidden></p>
                    <button type="button" class="os-customer-retry" data-shop-profile-retry hidden>Tekrar dene</button>
                    <div class="os-customer-accordion" aria-label="Müşteri profili bölümleri">
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="general" @if (($bolum ?? '') === 'bilgiler') open @else hidden @endif>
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
                        <details class="os-customer-item" name="shop-customer-accordion" data-shop-customer-item="delivery" @if (($bolum ?? '') === 'teslimat') open @else hidden @endif>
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
                    </div>
                </div>
</dialog>
<script>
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
    // Sayfada açık gelen bölümün verisini yükler (pencerede bu, bölüm açılınca olurdu).
    document.querySelectorAll('.shp-profil-formlar [data-shop-customer-item][open]').forEach(item => item.dispatchEvent(new Event('toggle')));
})();
</script>
