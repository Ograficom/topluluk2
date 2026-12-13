(() => {
  'use strict';
  const selector = 'input[data-coauthor-suggestions], textarea[data-coauthor-suggestions]';
  const list = document.createElement('div');
  list.className = 'coauthor-suggestions';
  list.id = 'coauthor-suggestion-list';
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-label', 'Ortak yazar önerileri');
  list.hidden = true;
  document.body.append(list);
  let field = null, timer, controller, seq = 0, active = -1;
  const token = input => {
    const caret = input.selectionStart ?? input.value.length;
    const before = input.value.slice(0, caret);
    const match = before.match(/(?:^|[\s,;])@([^\s,;@]*)$/u);
    if (!match) return null;
    const start = caret - match[1].length - 1;
    const after = input.value.slice(caret).match(/^[^\s,;]*/u)?.[0] || '';
    return {start, end:caret + after.length, query:match[1]};
  };
  function close() {
    clearTimeout(timer); controller?.abort(); controller = null; seq++;
    list.hidden = true; list.replaceChildren(); active = -1;
    field?.setAttribute('aria-expanded','false');
    field?.removeAttribute('aria-activedescendant');
    field = null;
  }
  function position() {
    if (!field || !field.isConnected || !field.getClientRects().length) { close(); return; }
    const rect = field.getBoundingClientRect();
    if (rect.bottom < 0 || rect.top > innerHeight) { close(); return; }
    const width = Math.min(Math.max(rect.width, 200), innerWidth - 16);
    list.style.width = width + 'px';
    list.style.left = Math.max(8, Math.min(rect.left, innerWidth-width-8)) + 'px';
    const below = innerHeight - rect.bottom - 8, above = rect.top - 8;
    const upward = below < 160 && above > below;
    list.style.maxHeight = Math.max(48, Math.min(240, upward ? above : below)) + 'px';
    list.style.top = upward ? Math.max(8, rect.top - list.offsetHeight - 4) + 'px' : rect.bottom + 4 + 'px';
  }
  function show(input, message) {
    field = input;
    input.setAttribute('aria-controls',list.id);
    input.setAttribute('aria-expanded','true');
    list.replaceChildren();
    const p = document.createElement('p'); p.setAttribute('role','status'); p.textContent = message;
    list.append(p); list.hidden = false; position();
  }
  function choose(username) {
    if (!field) return;
    const input = field, part = token(input);
    if (!part) { close(); return; }
    // Yorum alanında (textarea) bahsetmeden sonra boşluk bırakılır; yazmaya devam edilebilir.
    const isText = input instanceof HTMLTextAreaElement;
    const rest = input.value.slice(part.end);
    const gap = isText && !/^\s/u.test(rest) ? ' ' : '';
    const value = input.value.slice(0,part.start) + '@' + username + gap + rest;
    if (value.length > input.maxLength && input.maxLength > 0) return;
    input.value = value;
    const caret = part.start + username.length + 1 + gap.length;
    close(); input.focus(); input.setSelectionRange(caret,caret);
    if (isText) input.dispatchEvent(new Event('input', {bubbles:true}));
  }
  function render(users, part) {
    const existing = (field.value.slice(0,part.start) + ' ' + field.value.slice(part.end)).split(/[\s,;]+/u).map(x=>x.replace(/^@/,'').toLocaleLowerCase('tr'));
    const results = users.filter(u=>!existing.includes(u.username.toLocaleLowerCase('tr')));
    list.replaceChildren(); active = -1;
    if (!results.length) { show(field,'Kullanıcı bulunamadı.'); return; }
    results.forEach((user,i)=>{
      const btn = document.createElement('button');
      btn.type='button'; btn.id='coauthor-option-'+i; btn.tabIndex=-1;
      btn.setAttribute('role','option'); btn.setAttribute('aria-selected','false');
      const img=document.createElement('img'); img.alt='';
      try {const url=new URL(user.avatar,location.origin); if (['https:','http:'].includes(url.protocol)) img.src=url.href;} catch {}
      const person=document.createElement('span'); person.className='coauthor-person';
      const name=document.createElement('strong'); name.textContent=user.name;
      const handle=document.createElement('small'); handle.textContent='@'+user.username;
      person.append(name,handle); btn.append(img,person);
      btn.addEventListener('click',event=>{event.stopPropagation();choose(user.username);});
      list.append(btn);
    });
    position();
  }
  document.addEventListener('input', event=>{
    const input=event.target;
    if (!(input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement) || !input.matches(selector)) return;
    list.setAttribute('aria-label', input instanceof HTMLTextAreaElement ? 'Bahsetme önerileri' : 'Ortak yazar önerileri');
    close();
    const part=token(input);
    if (!part || part.query.length>60) return;
    show(input,'Kullanıcılar aranıyor…');
    const id=seq;
    timer=setTimeout(async()=>{
      controller=new AbortController();
      try {
        const url=new URL(input.dataset.coauthorSuggestions,location.origin);
        url.searchParams.set('q',part.query);
        const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
        if (!response.ok) throw Error();
        const users=await response.json();
        if(id===seq && field===input && Array.isArray(users)) render(users,part);
      } catch(error) {
        if(id===seq && field===input && error.name!=='AbortError') show(input,'Öneriler yüklenemedi.');
      }
    },180);
  });
  list.addEventListener('pointerdown', event=>{if(event.pointerType==='mouse') event.preventDefault();});
  document.addEventListener('pointerdown',event=>{if(field && event.target!==field && !list.contains(event.target)) close();},true);
  document.addEventListener('focusin',event=>{if(field && event.target!==field && !list.contains(event.target)) close();});
  document.addEventListener('keydown',event=>{
    if(!field || event.target!==field || list.hidden) return;
    if(event.key==='Escape'){event.preventDefault();event.stopPropagation();close();return;}
    if(event.key==='Tab'){close();return;}
    const options=[...list.querySelectorAll('button')];
    if(event.key==='Enter'){event.preventDefault();event.stopImmediatePropagation();if(options.length) options[Math.max(0,active)].click();return;}
    if(!options.length || !['ArrowUp','ArrowDown'].includes(event.key)) return;
    event.preventDefault();event.stopPropagation();
    active=active<0 ? (event.key==='ArrowDown'?0:options.length-1) : (active+(event.key==='ArrowDown'?1:-1)+options.length)%options.length;
    options.forEach((b,i)=>b.setAttribute('aria-selected',String(i===active)));
    field.setAttribute('aria-activedescendant',options[active].id);options[active].scrollIntoView({block:'nearest'});
  },true);
  // Portal works in dynamically fetched composer and scrollable publish settings.
  window.addEventListener('resize',()=>{if(field)position();});
  document.addEventListener('scroll',()=>{if(field)position();},true);
  new MutationObserver(()=>{if(field && (!field.isConnected || !field.getClientRects().length))close();}).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['class','hidden']});
})();
