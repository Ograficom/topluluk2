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