<script>
(()=>{const root=document.documentElement;try{root.dataset.theme=localStorage.getItem('ografi-preview-theme')||'light'}catch{}document.getElementById('theme-toggle').addEventListener('click',()=>{root.dataset.theme=root.dataset.theme==='dark'?'light':'dark';try{localStorage.setItem('ografi-preview-theme',root.dataset.theme)}catch{}});const dialog=document.getElementById('mobile-search');document.getElementById('search-open').addEventListener('click',e=>{e.preventDefault();dialog.showModal()});document.getElementById('search-close').addEventListener('click',()=>dialog.close());const nav=document.querySelector('.mobile-nav');let y=window.scrollY;window.addEventListener('scroll',()=>{const n=Math.max(0,window.scrollY);if(n<=8||n<y-8)nav.classList.remove('hidden-dock');else if(n>y+8)nav.classList.add('hidden-dock');if(Math.abs(n-y)>8||n<=8)y=n},{passive:true})})();
document.addEventListener('click',async e=>{const button=e.target.closest('[data-copy-url]');if(!button)return;try{await navigator.clipboard.writeText(button.dataset.copyUrl);button.textContent='Kopyalandı'}catch{button.textContent='Kopyalanamadı'}});
const sidebarToggle=document.getElementById('desktop-menu');sidebarToggle.addEventListener('click',()=>{const collapsed=document.querySelector('.shell').classList.toggle('sidebar-collapsed');sidebarToggle.setAttribute('aria-expanded',String(!collapsed));});

(() => {
 const list=document.getElementById('preview-posts'), nav=document.getElementById('preview-pagination'), status=document.getElementById('preview-feed-status');
 let loading=false, observer=null;
 async function readPage(url){
   const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{'Accept':'text/html'}});
   if(!response.ok||response.redirected)throw new Error('Request failed');
   const doc=new DOMParser().parseFromString(await response.text(),'text/html');
   if(!doc.getElementById('preview-posts'))throw new Error('Invalid response');
   return doc;
 }
 function watch(){observer?.disconnect();const next=nav.querySelector('[data-next-page]');if(next&&observer)observer.observe(next)}
 async function loadMore(){
   const next=nav.querySelector('[data-next-page]');if(!next||loading)return;
   loading=true;observer?.disconnect();status.textContent='Gönderiler yükleniyor…';
   try{
     const doc=await readPage(next.href), incoming=doc.getElementById('preview-posts');
     for(const card of incoming.querySelectorAll('article[data-post-id]')){
       if(!Array.from(list.querySelectorAll('article[data-post-id]')).some(x=>x.dataset.postId===card.dataset.postId))list.append(document.importNode(card,true));
     }
     const newNext=doc.querySelector('[data-next-page]');
     if(newNext)next.href=newNext.href;else next.remove();
     status.textContent=newNext?'':'Tüm gönderiler yüklendi.';
     loading=false;watch();
   }catch{status.textContent='Yüklenemedi. Daha fazla göster düğmesiyle tekrar deneyin.';loading=false}
 }
 if('IntersectionObserver' in window){observer=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting))loadMore()},{rootMargin:'180px'});watch()}
 nav.addEventListener('click',e=>{if(e.target.closest('[data-next-page]')){e.preventDefault();loadMore()}});
 let refreshing=false;
 async function refreshComments(){
   const panel=document.querySelector('[data-preview-comments]');
   if(!panel||document.hidden||refreshing||!panel.getClientRects().length)return;
   refreshing=true;
   try{const doc=await readPage(location.href);const fresh=doc.querySelector('[data-preview-comments]');if(fresh&&fresh.innerHTML!==panel.innerHTML&&!panel.contains(document.activeElement))panel.replaceChildren(...Array.from(fresh.childNodes,n=>document.importNode(n,true)))}catch{}finally{refreshing=false}
 }
 setInterval(refreshComments,45000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)refreshComments()});
})();
document.getElementById('desktop-search')?.addEventListener('click',()=>document.getElementById('mobile-search').showModal());
document.addEventListener('click',e=>{const close=e.target.closest('[data-close-ad]');if(close)close.closest('.sponsored-preview').hidden=true;});
</script>
