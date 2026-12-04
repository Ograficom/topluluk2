(() => {
    const panel = document.querySelector('[data-site-feedback]');
    const trigger = document.querySelector('[data-site-feedback-toggle]');
    if (!panel || !trigger) return;
    const form = panel.querySelector('[data-site-feedback-form]');
    const status = panel.querySelector('.site-feedback-status');
    const buttons = [...panel.querySelectorAll('[data-vote]')];
    const submit = panel.querySelector('[type="submit"]');
    const retry = panel.querySelector('[data-site-feedback-retry]');
    const select = form.elements.vote;
    let syncChoice = () => {};
    if (document.body.matches('body.r6:not(.eski-sayfa)')) {
        const wrap = document.createElement('div');
        wrap.className = 'r6-feedback-choice';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'r6-feedback-choice-button';
        button.setAttribute('aria-expanded','false');
        button.setAttribute('aria-label','Değerlendirmeniz');
        const label = document.createElement('span');
        const arrow = document.createElement('span');
        arrow.className = 'r6-feedback-chevron';
        arrow.setAttribute('aria-hidden','true');
        button.append(label,arrow);
        const menu = document.createElement('div');
        menu.className = 'r6-feedback-choice-menu';
        menu.hidden = true;
        const options = [...select.options].filter(o=>o.value).map(option => {
            const item = document.createElement('button');
            item.type = 'button';
            item.textContent = option.textContent;
            item.dataset.value = option.value;
            item.addEventListener('click', () => {
                select.value = option.value;
                select.dispatchEvent(new Event('change',{bubbles:true}));
                close(true);
            });
            menu.append(item);
            return item;
        });
        const close = (focus=false) => {
            menu.hidden = true;
            button.setAttribute('aria-expanded','false');
            if (focus) button.focus();
        };
        syncChoice = () => {
            label.textContent = select.selectedOptions[0]?.textContent || 'Seçiniz';
            options.forEach(item=>item.setAttribute('aria-pressed',String(item.dataset.value===select.value)));
        };
        button.addEventListener('click',()=> {
            if (!menu.hidden) return close();
            menu.hidden=false;
            button.setAttribute('aria-expanded','true');
            (options.find(item=>item.dataset.value===select.value)||options[0])?.focus();
        });
        wrap.addEventListener('keydown',e=>{
            if(e.key==='Escape' && !menu.hidden){e.preventDefault();e.stopPropagation();close(true);}
            if(!menu.hidden && ['ArrowDown','ArrowUp'].includes(e.key)){
                e.preventDefault();
                const i=options.indexOf(document.activeElement);
                options[(i+(e.key==='ArrowDown'?1:-1)+options.length)%options.length]?.focus();
            }
        });
        document.addEventListener('pointerdown',e=>{if(!wrap.contains(e.target)) close();});
        wrap.addEventListener('focusout',e=>{if(!wrap.contains(e.relatedTarget)) close();});
        panel.addEventListener('modal:close',()=>close());
        select.addEventListener('change',syncChoice);
        select.addEventListener('invalid',e=>{e.preventDefault();button.focus();});
        select.classList.add('r6-feedback-native');
        select.tabIndex=-1;
        select.setAttribute('aria-hidden','true');
        select.after(wrap);
        wrap.append(button,menu);
        syncChoice();
    }
    let busy = false;
    let loaded = false;

    const say = (message, error = false) => {
        status.textContent = message;
        status.dataset.error = String(error);
        retry.hidden = !error || loaded;
    };
    const updateControls = () => {
        for (const button of [...buttons, submit]) button.disabled = busy || !loaded;
    };
    const render = (data) => {
        buttons.forEach(button => {
            const vote = button.dataset.vote;
            const active = data.vote === vote;
            button.setAttribute('aria-pressed', String(active));
            button.classList.toggle('btn-primary', active);
            button.classList.toggle('btn-secondary', !active);
            button.querySelector('[data-count]').textContent = new Intl.NumberFormat('tr-TR').format(data[vote]);
        });
        form.elements.vote.value = data.vote || '';
        syncChoice();
    };
    const request = async (payload = null) => {
        if (busy) return false;
        busy = true;
        updateControls();
        say(payload ? 'Kaydediliyor…' : 'Yükleniyor…');
        try {
            const response = await fetch(payload ? panel.dataset.postUrl : panel.dataset.url, {
                method: payload ? 'POST' : 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                ...(payload ? {body: JSON.stringify(payload)} : {})
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const validation = Object.values(data.errors || {}).flat()[0];
                throw new Error(validation || (response.status === 419
                    ? 'Oturumunuz yenilenmeli. Lütfen sayfayı yenileyin.'
                    : response.status === 429 ? 'Çok fazla işlem yaptınız. Biraz sonra tekrar deneyin.'
                    : response.status === 503 ? 'Geri bildirim sistemi henüz etkin değil. (503)'
                    : response.status === 404 ? 'Geri bildirim adresi bulunamadı. (404)'
                    : 'İşlem tamamlanamadı. (HTTP ' + response.status + ')'));
            }
            if (typeof data.like !== 'number' || typeof data.dislike !== 'number') throw new Error('Geri bildirim bilgileri alınamadı.');
            loaded = true;
            render(data);
            say(payload ? (payload.action === 'feedback' ? 'Teşekkürler, geri bildiriminiz kaydedildi.' : 'Değerlendirmeniz kaydedildi.') : '');
            return true;
        } catch (error) {
            say(error.message || 'Bağlantı hatası. Lütfen tekrar deneyin.', true);
            return false;
        } finally {
            busy = false;
            updateControls();
        }
    };
    panel.addEventListener('modal:open', () => {
        trigger.setAttribute('aria-expanded', 'true');
        request();
    });
    panel.addEventListener('modal:close', () => trigger.setAttribute('aria-expanded', 'false'));
    retry.addEventListener('click', () => request());
    buttons.forEach(button => button.addEventListener('click', () => request({ action:'vote', vote:button.dataset.vote })));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!form.reportValidity() || busy || !loaded) return;
        const ok = await request({
            action:'feedback',
            vote:form.elements.vote.value,
            email:form.elements.email.value,
            message:form.elements.message.value
        });
        if (ok) form.elements.message.value = '';
    });
})();
