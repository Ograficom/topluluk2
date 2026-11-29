(() => {
  'use strict';
  const points = [
    ['Yağmurlar Denizi', 32.8, -15.6, 'Mare Imbrium: büyük bir çarpma havzasını dolduran bazalt düzlükleri.'],
    ['Kopernik Krateri', 9.7, -20.0, 'Belirgin ışın sistemine sahip bir çarpma krateri.'],
    ['Apollo 11', 0.674, 23.473, 'İlk insanlı Ay inişi, 20 Temmuz 1969.'],
    ['Tycho Krateri', -43.3, -11.2, 'Ayın güneyindeki parlak ışınlarıyla tanınan krater.'],
    ['Güney Kutbu', -90, 0, 'Kalıcı gölgeli bölgeleriyle bilimsel araştırmalar için önemli.']
  ];
  const rad = Math.PI / 180, clamp = (v,a,b) => Math.max(a,Math.min(b,v));
  let texturePromise;
  function loadTexture(src) {
    if (!texturePromise) texturePromise = new Promise((resolve,reject) => {
      const img = new Image();
      img.onload = () => {
        try {
          const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
          const ctx = c.getContext('2d', {willReadFrequently:true}); ctx.drawImage(img,0,0);
          resolve({w:c.width,h:c.height,data:ctx.getImageData(0,0,c.width,c.height).data});
        } catch(e) { reject(e); }
      };
      img.onerror = () => reject(new Error('Ay yüzeyi yüklenemedi'));
      img.src = src;
    }).catch(e => { texturePromise = null; throw e; });
    return texturePromise;
  }
  function prepare(root) {
    if (root.dataset.moonReady) return;
    root.dataset.moonReady = '1';
    const start = root.querySelector('[data-moon-start]'), stage = root.querySelector('.ogra-interactive__stage');
    const globe = root.querySelector('.ogra-interactive__globe'), canvas = globe.querySelector('canvas');
    const controls = root.querySelector('.ogra-interactive__controls'), markerLayer = root.querySelector('.ogra-interactive__markers');
    const info = root.querySelector('.ogra-interactive__info'), range = root.querySelector('[data-moon-zoom]');
    const mode = root.querySelector('[data-moon-mode]'), nasa = root.querySelector('.ogra-interactive__nasa-panel');
    mode.addEventListener('click', () => {
      const showNasa = nasa.hidden;
      if (showNasa) {
        const iframe = nasa.querySelector('iframe');
        if (!iframe.hasAttribute('src')) iframe.src = iframe.dataset.src;
      }
      nasa.hidden = !showNasa;
      mode.textContent = showNasa ? 'Bilgi noktaları' : 'NASA 3D';
      mode.setAttribute('aria-pressed', String(showNasa));
    });
    let active = false;
    start.addEventListener('click', async () => {
      if (active) return;
      active = true; start.disabled = true; start.textContent = 'Yükleniyor…';
      try {
        const tex = await loadTexture(root.dataset.texture);
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Canvas desteklenmiyor');
        let frame = null;
        let w = 0, h = 0, scale = 1;
        let lon = 0, lat = -8 * rad, zoom = 1, spinning = false, labels = true, raf = 0, visible = true, lastTime = 0;
        let drag = null, selected = null;
        const buttons = points.map(p => {
          const btn = document.createElement('button'); btn.type = 'button'; btn.title = p[0];
          btn.setAttribute('aria-label', p[0]);
          const dot = document.createElement('span'); dot.className = 'moon-point'; dot.setAttribute('aria-hidden','true');
          const line = document.createElement('span'); line.className = 'moon-line'; line.setAttribute('aria-hidden','true');
          const name = document.createElement('span'); name.className = 'moon-name'; name.textContent = p[0];
          btn.append(dot,line,name);
          btn.addEventListener('click', () => { selected = selected === p ? null : p; info.hidden = !selected; info.textContent = selected ? selected[0] + ' — ' + selected[3] : ''; });
          markerLayer.append(btn); return btn;
        });
        function draw() {
          // The canvas covers the complete stage instead of a fixed square.
          // Cap the raster size to keep the CPU renderer responsive on mobile.
          const vw = globe.clientWidth, vh = globe.clientHeight;
          if (!vw || !vh) return;
          scale = Math.min(1, 840 / Math.max(vw, vh), Math.sqrt(320000 / (vw * vh)));
          const nextW = Math.max(1, Math.round(vw * scale)), nextH = Math.max(1, Math.round(vh * scale));
          if (!frame || w !== nextW || h !== nextH) {
            w = canvas.width = nextW; h = canvas.height = nextH;
            frame = ctx.createImageData(w,h);
          }
          const pixels = frame.data, cx = w / 2, cy = h / 2;
          const r = Math.min(w,h,440 * scale) * .3625 * zoom;
          const sl = Math.sin(lon), cl = Math.cos(lon), sp = Math.sin(lat), cp = Math.cos(lat);
          pixels.fill(0);
          const x0 = Math.max(0,Math.floor(cx-r)), x1 = Math.min(w-1,Math.ceil(cx+r));
          const y0 = Math.max(0,Math.floor(cy-r)), y1 = Math.min(h-1,Math.ceil(cy+r));
          for (let y=y0;y<=y1;y++) {
            const sy=(cy-y)/r;
            for (let x=x0;x<=x1;x++) {
              const sx=(x-cx)/r, zz=1-sx*sx-sy*sy;
              if (zz<0) continue;
              const z=Math.sqrt(zz), wy=sy*cp+z*sp, hz=z*cp-sy*sp;
              const wx=sx*cl+hz*sl, wz=hz*cl-sx*sl;
              const u=(Math.atan2(wx,wz)/(2*Math.PI)+.5+1)%1, v=.5-Math.asin(clamp(wy,-1,1))/Math.PI;
              const i=(Math.min(tex.h-1,Math.floor(v*tex.h))*tex.w+Math.floor(u*tex.w))*4, j=(y*w+x)*4;
              const light=.36+.76*Math.max(0,-.42*sx+.42*sy+.80*z);
              pixels[j]=tex.data[i]*light; pixels[j+1]=tex.data[i+1]*light; pixels[j+2]=tex.data[i+2]*light; pixels[j+3]=255;
            }
          }
          ctx.putImageData(frame,0,0);
          points.forEach((p,i) => {
            const phi=p[1]*rad, theta=p[2]*rad-lon, c=Math.cos(phi);
            const x=c*Math.sin(theta), y=Math.sin(phi)*cp-c*Math.cos(theta)*sp, z=Math.sin(phi)*sp+c*Math.cos(theta)*cp;
            const px=cx+r*x, py=cy-r*y, btn=buttons[i];
            btn.hidden=!labels || z<.03 || px<0 || px>w || py<0 || py>h;
            const side = px < cx ? 'left' : 'right';
            btn.dataset.side = side;
            btn.style.left=(px/w*100)+'%'; btn.style.top=(py/h*100)+'%';
            const avail=(side==='left'?px:w-px)/scale;
            const labelWidth=btn.querySelector('.moon-name').offsetWidth || 95;
            btn.style.setProperty('--leader',Math.max(0,Math.min(140,avail-labelWidth-12))+'px');
            if (avail < labelWidth+10) {
              btn.dataset.side = side==='left'?'right':'left';
              btn.style.setProperty('--leader','15px');
            }
          });
        }
        function tick(t) {
          raf=0;
          if (!root.isConnected) return;
          if (spinning && visible && nasa.hidden && !document.hidden && !drag) {
            if(lastTime) lon+=(Math.min(60,t-lastTime))*.00025;
            lastTime=t; draw(); raf=requestAnimationFrame(tick);
          } else {lastTime=0; draw();}
        }
        function schedule(){if(!raf) raf=requestAnimationFrame(tick);}
        function setZoom(v){zoom=clamp(v,1,2.5);range.value=zoom;schedule();}
        function full(){
          if(document.fullscreenElement===stage){document.exitFullscreen().catch(()=>{});return;}
          if(stage.classList.contains('ogra-interactive--full')){stage.classList.remove('ogra-interactive--full');return;}
          if(stage.requestFullscreen) stage.requestFullscreen().catch(()=>stage.classList.add('ogra-interactive--full'));
          else stage.classList.add('ogra-interactive--full');
        }
        const keyHandler = e => {
          if(e.key==='Escape') stage.classList.remove('ogra-interactive--full');
          if(e.target!==canvas) return;
          if(['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','+','-'].includes(e.key)){
            e.preventDefault();
            if(e.key==='ArrowLeft')lon-=.12; if(e.key==='ArrowRight')lon+=.12;
            if(e.key==='ArrowUp')lat=clamp(lat+.12,-Math.PI/2,Math.PI/2);
            if(e.key==='ArrowDown')lat=clamp(lat-.12,-Math.PI/2,Math.PI/2);
            if(e.key==='+')setZoom(zoom+.15); if(e.key==='-')setZoom(zoom-.15); schedule();
          }
        };
        canvas.addEventListener('pointerdown',e=>{if(drag)return;drag={id:e.pointerId,x:e.clientX,y:e.clientY};canvas.setPointerCapture(e.pointerId);});
        canvas.addEventListener('pointermove',e=>{if(!drag||drag.id!==e.pointerId)return;lon-=(e.clientX-drag.x)*.008/zoom;lat=clamp(lat+(e.clientY-drag.y)*.008/zoom,-Math.PI/2,Math.PI/2);drag.x=e.clientX;drag.y=e.clientY;schedule();});
        ['pointerup','pointercancel','lostpointercapture'].forEach(event=>canvas.addEventListener(event,e=>{if(drag?.id===e.pointerId){drag=null;lastTime=0;schedule();}}));
        canvas.addEventListener('wheel',e=>{if(!e.ctrlKey && document.activeElement!==canvas)return;e.preventDefault();setZoom(zoom*Math.exp(-e.deltaY*.002));},{passive:false});
        range.addEventListener('input',()=>setZoom(Number(range.value)));
        controls.addEventListener('click',e=>{
          const btn=e.target.closest('[data-moon-action]'); if(!btn)return;
          switch(btn.dataset.moonAction){
            case 'reset':lon=0;lat=-8*rad;selected=null;info.hidden=true;setZoom(1);break;
            case 'spin':spinning=!spinning;lastTime=0;btn.setAttribute('aria-pressed',String(spinning));btn.querySelector('[data-moon-play]')?.toggleAttribute('hidden',spinning);btn.querySelector('[data-moon-pause]')?.toggleAttribute('hidden',!spinning);schedule();break;
            case 'labels':labels=!labels;btn.setAttribute('aria-pressed',String(labels));info.hidden=true;selected=null;schedule();break;
            case 'out':setZoom(zoom-.15);break;
            case 'in':setZoom(zoom+.15);break;
            case 'full':full();break;
          }
        });
        mode.addEventListener('click',schedule);
        root.addEventListener('keydown',keyHandler);
        document.addEventListener('visibilitychange',()=>{lastTime=0;if(visible)schedule();});
        if('IntersectionObserver' in window){const observer=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;lastTime=0;if(visible)schedule();if(!root.isConnected)observer.disconnect();});observer.observe(root);}
        start.parentElement.hidden=true; globe.hidden=false; controls.hidden=false;
        if ('ResizeObserver' in window) {
          const resizeObserver = new ResizeObserver(() => {
            if (!root.isConnected) { resizeObserver.disconnect(); return; }
            schedule();
          });
          resizeObserver.observe(globe);
        } else window.addEventListener('resize',schedule,{passive:true});
        document.addEventListener('fullscreenchange',schedule);
        schedule();
      } catch(e) { active=false;start.disabled=false;start.textContent='Yüklenemedi — tekrar dene';console.warn('Ografi 3D:',e); }
    });
  }
  document.querySelectorAll('[data-ogra-moon]').forEach(prepare);
})();
