/* OgraFi Shop (2026-12-08): sepet (adetli), favoriler, sepet ve favori çekmecesi, adet seçiciler.
 * Sepet tarayıcıda durur: ografi-shop-cart-v2-<kullanıcı> = {slug: adet}. Eski v1 (adetsiz slug listesi) bir kez aktarılır.
 * Fiyat ve stok gösterim içindir; siparişte her şey sunucuda yeniden denetlenir (ShopOrderController).
 * Sayfa, ürünleri <script type="application/json" id="shop-urunler"> içinde verir: {slug: {ad, kat, fiyat, eski, stok, gorsel, kaplama, url}}. */
(() => {
    const root = document.querySelector('[data-shop]');
    if (!root) return;
    const user = root.dataset.shopKullanici || 'guest';
    const cartKey = 'ografi-shop-cart-v2-' + user;
    const oldCartKey = 'ografi-shop-cart-v1-' + user;
    const favKey = 'ografi-shop-favorites-v1-' + user;
    // Henüz görülmemiş favoriler (Enes, 2026-12-08: "favoriye eklenince profil resminde nokta belirsin"): eklenen ürün buraya
    // yazılır, Favoriler sekmesi ya da çekmecedeki favoriler açılınca liste boşalır.
    const newFavKey = 'ografi-shop-favorites-new-v1-' + user;
    const MAX = 20;
    let products = {};
    try { products = JSON.parse(document.getElementById('shop-urunler')?.textContent || '{}') || {}; } catch (_) { products = {}; }
    const money = new Intl.NumberFormat('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const tl = value => money.format(value) + ' ₺';
    const toast = (kind, text) => window.ografiToast?.[kind]?.(text);
    const listeners = new Set();

    const limit = slug => {
        const stock = products[slug]?.stok;
        return Number.isInteger(stock) ? Math.min(MAX, stock) : MAX;
    };
    function readCart() {
        let cart = {};
        try {
            const raw = localStorage.getItem(cartKey);
            if (raw !== null) {
                const saved = JSON.parse(raw);
                if (saved && typeof saved === 'object' && !Array.isArray(saved)) cart = saved;
            } else {
                const old = JSON.parse(localStorage.getItem(oldCartKey) || '[]');
                if (Array.isArray(old)) old.forEach(slug => { if (typeof slug === 'string') cart[slug] = 1; });
                if (Object.keys(cart).length) localStorage.setItem(cartKey, JSON.stringify(cart));
            }
        } catch (_) { cart = {}; }
        const clean = {};
        Object.entries(cart).forEach(([slug, qty]) => {
            const n = Math.floor(Number(qty));
            if (products[slug] && n > 0) clean[slug] = Math.min(n, MAX);
        });
        return clean;
    }
    function writeCart(cart) {
        try { localStorage.setItem(cartKey, JSON.stringify(cart)); }
        catch (_) { toast('error', 'Sepet kaydedilemedi.'); return false; }
        render();
        return true;
    }
    function readFavorites() {
        try {
            const saved = JSON.parse(localStorage.getItem(favKey) || '[]');
            return new Set(Array.isArray(saved) ? saved.filter(slug => products[slug]) : []);
        } catch (_) { return new Set(); }
    }
    function writeFavorites(set) {
        try { localStorage.setItem(favKey, JSON.stringify([...set])); } catch (_) {}
        render();
    }
    function readNewFavorites() {
        try {
            const saved = JSON.parse(localStorage.getItem(newFavKey) || '[]');
            return new Set(Array.isArray(saved) ? saved.filter(slug => typeof slug === 'string') : []);
        } catch (_) { return new Set(); }
    }
    function writeNewFavorites(set) {
        try { if (set.size) localStorage.setItem(newFavKey, JSON.stringify([...set])); else localStorage.removeItem(newFavKey); } catch (_) {}
    }
    function markFavoritesSeen() {
        if (!readNewFavorites().size) return;
        writeNewFavorites(new Set());
        render();
    }

    const api = {
        products,
        money: tl,
        limit,
        cart: readCart,
        setQty(slug, qty) {
            const cart = readCart();
            const n = Math.max(0, Math.min(Math.floor(Number(qty)) || 0, limit(slug)));
            if (n === 0) delete cart[slug]; else cart[slug] = n;
            return writeCart(cart);
        },
        add(slug, qty = 1) {
            const product = products[slug];
            if (!product) return false;
            if (product.fiyat === null) { toast('info', 'Bu ürünün fiyatı henüz belirlenmedi.'); return false; }
            if (product.stok === 0) { toast('info', 'Bu ürün tükendi.'); return false; }
            const cart = readCart();
            const want = (cart[slug] || 0) + Math.max(1, Math.floor(Number(qty)) || 1);
            const max = limit(slug);
            if ((cart[slug] || 0) >= max) { toast('info', 'Sepetinde bu üründen en fazla ' + max + ' adet olabilir.'); return false; }
            cart[slug] = Math.min(want, max);
            if (writeCart(cart)) toast('success', want > max ? 'Stoktaki ' + max + ' adet sepete eklendi.' : 'Ürün sepete eklendi.');
            return true;
        },
        remove(slug) { const cart = readCart(); delete cart[slug]; return writeCart(cart); },
        clear() { try { localStorage.removeItem(cartKey); localStorage.removeItem(oldCartKey); } catch (_) {} render(); },
        favorites: readFavorites,
        markFavoritesSeen,
        onChange(fn) { listeners.add(fn); },
    };
    window.ografiShop = api;

    /* Küçük yardımcılar: güvenli DOM (textContent) ile satır kurma */
    const el = (tag, cls, text) => { const node = document.createElement(tag); if (cls) node.className = cls; if (text !== undefined) node.textContent = text; return node; };
    const icon = name => document.querySelector('template[data-shop-ikon="' + name + '"]')?.content.cloneNode(true) ?? document.createTextNode('');
    function thumb(product) {
        const box = el('span', 'shp-kucuk-g' + (product.kaplama ? ' kaplama' : ''));
        if (product.gorsel) { const img = el('img'); img.src = product.gorsel; img.alt = ''; img.loading = 'lazy'; box.append(img); }
        else box.append(icon('paket'));
        return box;
    }
    function stepper(slug, qty, onChange) {
        const wrap = el('div', 'shp-adet');
        const minus = el('button'); minus.type = 'button'; minus.setAttribute('aria-label', 'Azalt'); minus.append(icon('eksi'));
        const out = el('output', '', String(qty)); out.setAttribute('aria-live', 'polite');
        const plus = el('button'); plus.type = 'button'; plus.setAttribute('aria-label', 'Artır'); plus.append(icon('arti'));
        plus.disabled = qty >= limit(slug);
        minus.disabled = qty <= 1;
        minus.addEventListener('click', () => onChange(qty - 1));
        plus.addEventListener('click', () => onChange(qty + 1));
        wrap.append(minus, out, plus);
        return wrap;
    }
    function cartRow(slug, qty, opts = {}) {
        const p = products[slug];
        const row = el('div', 'shp-satir');
        const name = el('div', 'shp-satir-ad');
        const link = el('a', '', p.ad); link.href = p.url;
        const b = el('b'); b.append(link);
        name.append(b, el('small', '', p.kat + (p.fiyat !== null ? ' · ' + tl(p.fiyat) : '')));
        const del = el('button', 'idug kucuk shp-sil'); del.type = 'button'; del.setAttribute('aria-label', p.ad + ' – sepetten çıkar'); del.append(icon('cop'));
        del.addEventListener('click', () => { api.remove(slug); toast('success', 'Ürün sepetten çıkarıldı.'); });
        const total = el('div', 'shp-satir-tutar');
        if (p.fiyat === null) total.textContent = 'Fiyat yok';
        else {
            if (p.eski) total.append(el('s', '', tl(p.eski * qty)));
            total.append(document.createTextNode(tl(p.fiyat * qty)));
        }
        row.append(thumb(p), name, del, stepper(slug, qty, n => api.setQty(slug, n)), total);
        if (opts.problem) name.append(el('em', '', opts.problem));
        return row;
    }
    api.cartRow = cartRow;

    function totals(cart) {
        let list = 0, sum = 0, count = 0, complete = true;
        Object.entries(cart).forEach(([slug, qty]) => {
            const p = products[slug];
            count += qty;
            if (p.fiyat === null) { complete = false; return; }
            list += (p.eski || p.fiyat) * qty;
            sum += p.fiyat * qty;
        });
        return {list, sum, discount: Math.max(0, list - sum), count, complete};
    }
    api.totals = totals;

    /* Çekmece: sepet ve favoriler */
    const drawer = document.querySelector('dialog[data-shop-drawer]');
    let opener = null;
    function renderDrawer() {
        if (!drawer) return;
        const cart = readCart();
        const favorites = readFavorites();
        const cartList = drawer.querySelector('[data-shop-sepet-liste]');
        const favList = drawer.querySelector('[data-shop-favori-liste]');
        if (cartList) {
            cartList.replaceChildren(...Object.entries(cart).map(([slug, qty]) => cartRow(slug, qty)));
            const t = totals(cart);
            drawer.querySelector('[data-shop-sepet-bos]').hidden = t.count > 0;
            drawer.querySelector('[data-shop-sepet-alt]').hidden = t.count === 0;
            drawer.querySelector('[data-shop-ara-toplam]').textContent = t.complete ? tl(t.list) : 'Belirlenmedi';
            drawer.querySelector('[data-shop-indirim-satir]').hidden = !(t.complete && t.discount > 0.004);
            drawer.querySelector('[data-shop-indirim]').textContent = '−' + tl(t.discount);
            drawer.querySelector('[data-shop-toplam]').textContent = t.complete ? tl(t.sum) : 'Belirlenmedi';
            drawer.querySelector('[data-shop-sepet-sayi]').textContent = t.count + ' ürün';
        }
        if (favList) {
            favList.replaceChildren(...[...favorites].map(slug => {
                const p = products[slug];
                const row = el('div', 'shp-satir favori');
                const name = el('div', 'shp-satir-ad');
                const link = el('a', '', p.ad); link.href = p.url;
                const b = el('b'); b.append(link);
                name.append(b, el('small', '', p.kat + (p.stok === 0 ? ' · Tükendi' : '')));
                const unfav = el('button', 'idug kucuk shp-sil shp-fav-kaldir'); unfav.type = 'button'; unfav.setAttribute('aria-label', p.ad + ' – favorilerden çıkar'); unfav.append(icon('kalp'));
                unfav.addEventListener('click', () => { const s = readFavorites(); s.delete(slug); writeFavorites(s); });
                const price = el('div', 'shp-satir-tutar', p.fiyat === null ? 'Fiyat belirlenmedi' : tl(p.fiyat));
                const add = el('button', 'gri shp-sepete-kucuk'); add.type = 'button'; add.append(icon('sepet'), document.createTextNode('Sepete ekle'));
                add.disabled = p.fiyat === null || p.stok === 0;
                add.addEventListener('click', () => api.add(slug));
                row.append(thumb(p), name, unfav, price, add);
                return row;
            }));
            drawer.querySelector('[data-shop-favori-bos]').hidden = favorites.size > 0;
            drawer.querySelector('[data-shop-favori-sayi]').textContent = favorites.size + ' ürün';
        }
    }
    if (drawer && typeof drawer.showModal === 'function') {
        document.querySelectorAll('[data-shop-tool]').forEach(button => button.addEventListener('click', () => {
            const panel = button.dataset.shopTool;
            drawer.querySelectorAll('[data-shop-panel]').forEach(node => { node.hidden = node.dataset.shopPanel !== panel; });
            opener = button;
            renderDrawer();
            if (!drawer.open) drawer.showModal();
            if (panel === 'favorites') markFavoritesSeen();
        }));
        drawer.addEventListener('close', () => opener?.focus({preventScroll: true}));
        drawer.addEventListener('click', event => {
            if (event.target !== drawer) return;
            const r = drawer.getBoundingClientRect();
            if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) drawer.close();
        });
        drawer.querySelectorAll('[data-shop-kapat]').forEach(button => button.addEventListener('click', () => drawer.close()));
    }

    /* Sayfadaki düğmeler: favori, sepete ekle, adet seçici */
    document.addEventListener('click', event => {
        const like = event.target.closest('[data-shop-like]');
        if (like && root.contains(like)) {
            const slug = like.dataset.shopLike;
            if (!products[slug]) return;
            const set = readFavorites();
            const fresh = readNewFavorites();
            if (set.has(slug)) { set.delete(slug); fresh.delete(slug); } else { set.add(slug); fresh.add(slug); }
            writeNewFavorites(fresh);
            writeFavorites(set);
            return;
        }
        const add = event.target.closest('[data-shop-add-cart]');
        if (add && root.contains(add)) {
            const qtyBox = add.dataset.shopAdetKaynak ? document.querySelector(add.dataset.shopAdetKaynak) : null;
            api.add(add.dataset.shopAddCart, qtyBox ? Number(qtyBox.dataset.deger || 1) : 1);
            return;
        }
        const step = event.target.closest('[data-adet-adim]');
        if (step) {
            const box = step.closest('[data-adet-secici]');
            const max = Number(box.dataset.max || MAX);
            const value = Math.max(1, Math.min(max, Number(box.dataset.deger || 1) + Number(step.dataset.adetAdim)));
            box.dataset.deger = String(value);
            box.querySelector('output').textContent = String(value);
            box.querySelectorAll('[data-adet-adim]').forEach(b => { b.disabled = (Number(b.dataset.adetAdim) < 0 && value <= 1) || (Number(b.dataset.adetAdim) > 0 && value >= max); });
        }
    });

    function render() {
        const cart = readCart();
        const favorites = readFavorites();
        const count = Object.values(cart).reduce((a, b) => a + b, 0);
        document.querySelectorAll('[data-shop-cart-count]').forEach(node => {
            node.textContent = count > 99 ? '99+' : String(count);
            node.hidden = count === 0;
            node.closest('button')?.setAttribute('aria-label', 'Sepetim (' + count + ' ürün)');
        });
        document.querySelectorAll('[data-shop-favorite-count]').forEach(node => {
            node.textContent = favorites.size > 99 ? '99+' : String(favorites.size);
            node.hidden = favorites.size === 0;
            node.closest('button')?.setAttribute('aria-label', 'Favorilerim (' + favorites.size + ' ürün)');
        });
        document.querySelectorAll('[data-shop-like]').forEach(button => button.setAttribute('aria-pressed', String(favorites.has(button.dataset.shopLike))));
        const unseen = [...readNewFavorites()].some(slug => favorites.has(slug));
        document.querySelectorAll('[data-shop-favori-nokta]').forEach(node => { node.hidden = !unseen; });
        document.querySelectorAll('[data-shop-profil-link]').forEach(link => {
            link.href = unseen ? link.dataset.favoriUrl : link.dataset.profilUrl;
            link.setAttribute('aria-label', unseen ? 'Shop profilim, yeni favorin var' : 'Shop profilim');
        });
        document.querySelectorAll('[data-shop-sepette]').forEach(node => { node.hidden = !cart[node.dataset.shopSepette]; });
        if (drawer?.open) renderDrawer();
        listeners.forEach(fn => { try { fn(cart); } catch (_) {} });
    }
    window.addEventListener('pageshow', render);
    window.addEventListener('storage', event => { if ([cartKey, oldCartKey, favKey, newFavKey, null].includes(event.key)) render(); });
    render();
})();
