/* Ografi UI Kit v1. Demo handlers are isolated to [data-oui-demo]. */
(() => {
  'use strict';
  const root = document.querySelector('[data-oui-demo]');
  if (!root) return;
  const q = (selector) => root.querySelector(selector);
  const all = (selector) => [...root.querySelectorAll(selector)];
  const toast = q('[data-oui-toast]');
  let timer;
  function notify(message) {
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(() => { toast.hidden = true; }, 3500);
  }
  const themeButton = q('[data-oui-theme]');
  const setTheme = (theme) => {
    document.documentElement.dataset.theme = theme;
    document.documentElement.dataset.bsTheme = theme;
    document.documentElement.style.colorScheme = theme;
    themeButton.textContent = theme === 'dark' ? '☀ Açık tema' : '☾ Koyu tema';
    themeButton.setAttribute('aria-pressed', String(theme === 'dark'));
  };
  setTheme(document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
  themeButton.addEventListener('click', () => setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'));
  const tabs = all('[role="tab"]');
  function selectTab(tab, focus = false) {
    tabs.forEach((item) => {
      const active = item === tab;
      item.setAttribute('aria-selected', String(active));
      item.tabIndex = active ? 0 : -1;
      document.getElementById(item.getAttribute('aria-controls')).hidden = !active;
    });
    if (focus) tab.focus();
  }
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => selectTab(tab));
    tab.addEventListener('keydown', (event) => {
      const keys = {ArrowRight:(index+1)%tabs.length,ArrowLeft:(index+tabs.length-1)%tabs.length,Home:0,End:tabs.length-1};
      if (!(event.key in keys)) return;
      event.preventDefault();
      selectTab(tabs[keys[event.key]], true);
    });
  });
  all('[data-oui-open]').forEach((button) => button.addEventListener('click', () => {
    const dialog = document.getElementById(button.dataset.ouiOpen);
    if (dialog && !dialog.open) dialog.showModal();
  }));
  all('[data-oui-close]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
  all('[data-oui-toggle]').forEach((button) => button.addEventListener('click', () => {
    const active = button.getAttribute('aria-pressed') !== 'true';
    button.setAttribute('aria-pressed', String(active));
    const count = button.querySelector('[data-oui-count]');
    if (count) count.textContent = String(Number(count.textContent) + (active ? 1 : -1));
    notify(active ? button.dataset.ouiToggle : 'İşlem geri alındı.');
  }));
  all('[data-oui-notify]').forEach((button) => button.addEventListener('click', () => notify(button.dataset.ouiNotify)));
  q('[data-oui-read]').addEventListener('click', () => {
    all('[data-oui-unread]').forEach((dot) => dot.hidden = true);
    q('[data-oui-notification-count]').textContent = '0 yeni';
    notify('Örnek bildirimler okundu.');
  });
  const tagForm = q('[data-oui-tag-form]'), tagInput = q('[data-oui-tag-input]'), tags = q('[data-oui-tags]');
  tagForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const label = tagInput.value.trim().replace(/^#+/, '');
    if (!label) return;
    if (tags.children.length >= 8) return notify('En fazla 8 etiket eklenebilir.');
    if ([...tags.children].some(tag => tag.dataset.value === label.toLocaleLowerCase('tr'))) return notify('Bu etiket zaten var.');
    const chip = document.createElement('span');
    chip.className = 'oui-badge oui-badge--blue';
    chip.dataset.value = label.toLocaleLowerCase('tr');
    chip.append(document.createTextNode('#' + label + ' '));
    const remove = document.createElement('button');
    remove.type = 'button'; remove.className = 'oui-tag-remove';
    remove.setAttribute('aria-label', label + ' etiketini kaldır'); remove.textContent = '×';
    remove.addEventListener('click', () => {chip.remove(); tagInput.focus();});
    chip.append(remove); tags.append(chip); tagInput.value = ''; tagInput.focus();
  });
  q('[data-oui-composer]').addEventListener('submit', (event) => {
    event.preventDefault();
    const field = q('[data-oui-post-text]');
    if (!field.value.trim()) return notify('Bir gönderi metni yaz.');
    q('[data-oui-post-preview]').textContent = field.value.trim();
    event.currentTarget.closest('dialog').close();
    field.value = '';
    notify('Önizleme güncellendi; gerçek gönderi oluşturulmadı.');
  });
  q('[data-oui-search]').addEventListener('input', (event) => {
    const query = event.target.value.toLocaleLowerCase('tr').trim();
    const items = all('[data-oui-search-item]');
    items.forEach(item => {item.hidden = !item.textContent.toLocaleLowerCase('tr').includes(query);});
    q('[data-oui-empty]').hidden = items.some(item => !item.hidden);
  });
  const nav = all('[data-oui-nav]');
  nav.forEach(button => button.addEventListener('click', () => {
    nav.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    q('[data-oui-nav-label]').textContent = button.lastElementChild.textContent.trim();
  }));
})();

/* v2: catalog navigation and advanced examples */
(() => {
  'use strict';
  const root = document.querySelector('[data-oui-demo]');
  if (!root || !root.querySelector('[data-oui-catalog]')) return;
  const q = (s) => root.querySelector(s), all = (s) => [...root.querySelectorAll(s)];
  const cards = all('[data-oui-category]');
  const filters = all('[data-oui-filter]');
  const search = q('[data-oui-catalog-search]');
  const command = q('[data-oui-command-search]');
  const results = q('[data-oui-command-results]');
  let active = 'all', toastTimer;
  const fold = text => text.trim().toLocaleLowerCase('tr');
  const title = card => card.querySelector('h2')?.textContent.trim() || card.dataset.ouiTitle;
  function toast(message) {
    const node = q('[data-oui-toast]');
    node.textContent = message; node.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {node.hidden = true;}, 3000);
  }
  function filter() {
    const term = fold(search.value);
    let count = 0;
    cards.forEach(card => {
      card.hidden = !(active === 'all' || card.dataset.ouiCategory === active) || !fold(card.dataset.ouiTitle + ' ' + title(card)).includes(term);
      if (!card.hidden) count++;
    });
    filters.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.ouiFilter === active)));
    q('[data-oui-catalog-count]').textContent = count + ' bileşen';
    q('[data-oui-catalog-empty]').hidden = count !== 0;
  }
  filters.forEach(button => {
    const count = button.dataset.ouiFilter === 'all' ? cards.length : cards.filter(card => card.dataset.ouiCategory === button.dataset.ouiFilter).length;
    button.querySelector('small').textContent = String(count);
    button.addEventListener('click', () => {active = button.dataset.ouiFilter; filter();});
  });
  search.addEventListener('input', filter);
  filter();
  function commandResults() {
    results.replaceChildren();
    const term = fold(command.value);
    const matches = cards.filter(card => fold(card.dataset.ouiTitle+' '+title(card)).includes(term));
    matches.slice(0, 12).forEach(card => {
      const button = document.createElement('button');
      button.type = 'button'; button.className = 'oui-side-link'; button.textContent = title(card);
      button.addEventListener('click', () => {
        active = 'all'; search.value = ''; filter();
        command.closest('dialog').close();
        card.scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
        card.tabIndex = -1; card.focus({preventScroll:true});
      });
      results.append(button);
    });
    if (!matches.length) results.textContent = 'Bileşen bulunamadı.';
  }
  command.addEventListener('input',commandResults);
  q('#oui-search-dialog').addEventListener('close',()=>{command.value='';commandResults();});
  commandResults();
  document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (root.querySelector('dialog[open]')) return;
      q('#oui-search-dialog').showModal(); command.focus();
    }
  });
  all('[data-oui-device]').forEach(button => button.addEventListener('click', () => {
    q('[data-oui-appframe]').dataset.device = button.dataset.ouiDevice;
    all('[data-oui-device]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
  }));
  all('[data-oui-appnav]').forEach(button => button.addEventListener('click', () => {
    all('[data-oui-appnav]').forEach(item => item.setAttribute('aria-pressed',String(item === button)));
    q('[data-oui-appnav-label]').textContent = button.textContent.trim();
  }));
  all('[data-oui-story]').forEach(button => button.addEventListener('click', () => {
    q('[data-oui-story-title]').textContent = button.dataset.ouiStory + ' · Hikâye';
    q('[data-oui-story-text]').textContent = button.dataset.ouiStory;
    q('#oui-story-dialog').showModal();
  }));
  const art = q('.oui-art svg').cloneNode(true);
  art.querySelector('#oui-sky').id = 'oui-gallery-sky';
  art.querySelectorAll('[fill="url(#oui-sky)"]').forEach(node=>node.setAttribute('fill','url(#oui-gallery-sky)'));
  q('[data-oui-gallery-image]').append(art);
  const poll = all('[data-oui-votes]');
  let vote = null;
  function renderPoll() {
    const total = poll.reduce((sum, item)=>sum+Number(item.dataset.ouiVotes),0)+(vote?1:0);
    poll.forEach(item=>{
      item.setAttribute('aria-pressed',String(vote === item));
      const percent = Math.round((Number(item.dataset.ouiVotes)+(vote===item?1:0))*100/total);
      item.querySelector('.oui-poll-fill').style.setProperty('--oui-percent',vote?percent+'%':'0%');
      item.querySelector('[data-oui-percent]').textContent = vote?percent+'%':'—';
    });
    q('[data-oui-poll-total]').textContent=total+' oy · Örnek anket';
  }
  poll.forEach(item=>item.addEventListener('click',()=>{vote=item;renderPoll();}));
  q('[data-oui-poll-reset]').addEventListener('click',()=>{vote=null;renderPoll();});
  const reactions = all('[data-oui-reaction]');
  let reaction = null;
  reactions.forEach(item=>item.addEventListener('click',()=>{
    reaction = reaction===item?null:item;
    reactions.forEach(other=>other.setAttribute('aria-pressed',String(other===reaction)));
    q('[data-oui-reaction-count]').textContent = reaction?'43':'42';
    q('[data-oui-reaction-label]').textContent = reaction?'Tepkin: '+reaction.dataset.ouiReaction:'Henüz tepki seçilmedi.';
  }));
  const file = q('[data-oui-file]'), drop = q('[data-oui-drop]'), preview = q('[data-oui-file-preview]');
  let url;
  function clearFile() {
    if (url) URL.revokeObjectURL(url);
    url = null; q('[data-oui-file-image]').removeAttribute('src');
    preview.hidden=true; file.value='';
  }
  function showFile(selected) {
    if (!selected) return;
    if (!['image/jpeg','image/png','image/webp'].includes(selected.type) || selected.size>5*1024*1024) {clearFile();toast('JPEG, PNG veya WebP seç; en fazla 5 MB.');return;}
    if (url) URL.revokeObjectURL(url);
    url=URL.createObjectURL(selected);
    q('[data-oui-file-image]').src=url;
    q('[data-oui-file-name]').textContent=selected.name;
    preview.hidden=false;
  }
  file.addEventListener('change',()=>showFile(file.files[0]));
  drop.addEventListener('dragover',e=>{e.preventDefault();drop.dataset.dragging='true';});
  drop.addEventListener('dragleave',()=>delete drop.dataset.dragging);
  drop.addEventListener('drop',e=>{e.preventDefault();delete drop.dataset.dragging;showFile(e.dataTransfer.files[0]);});
  q('[data-oui-file-remove]').addEventListener('click',clearFile);
  window.addEventListener('pagehide',()=>{if(url)URL.revokeObjectURL(url);});
  q('[data-oui-comment-form]').addEventListener('submit', e => {
    e.preventDefault();
    const input=q('[data-oui-comment-input]'), text=input.value.trim();
    if(!text)return;
    const row=document.createElement('div'); row.className='oui-notice';
    const avatar=document.createElement('span'); avatar.className='oui-avatar oui-avatar--small';avatar.textContent='S';
    const body=document.createElement('div');body.className='oui-grow';
    const name=document.createElement('h3');name.textContent='Sen';
    const message=document.createElement('p');message.textContent=text;message.style.overflowWrap='anywhere';
    body.append(name,message);row.append(avatar,body);q('[data-oui-comments]').append(row);input.value='';input.focus();
  });
  all('[data-oui-copy]').forEach(button=>button.addEventListener('click',async()=>{
    try{await navigator.clipboard.writeText(button.dataset.ouiCopy);toast('Panoya kopyalandı.');}
    catch(_){toast('Kopyalama izni yok. Metni elle seçebilirsin.');}
  }));
})();
