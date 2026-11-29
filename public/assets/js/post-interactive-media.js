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
  // The original NASA VTAD model for solar-system resource 2366.
  const moonSources = [
    'https://solarsystem.nasa.gov/system/resources/gltf_files/2366_Moon_1_3474.glb',
    'https://raw.githubusercontent.com/AshmiVora/LunaTech/b0cc60add23af76fffdde25a53b98c2f06ed428f/public/Moon_1_3474.glb'
  ];
  let modelPromise;
  async function getMoonModel() {
    if (!modelPromise) modelPromise = (async () => {
      const THREE = await import('https://esm.sh/three@0.170.0');
      const {GLTFLoader} = await import('https://esm.sh/three@0.170.0/examples/jsm/loaders/GLTFLoader.js');
      const loader = new GLTFLoader();
      for (const url of moonSources) {
        try {
          const controller = new AbortController();
          const timeout = setTimeout(() => controller.abort(), 15000);
          let bytes;
          try {
            const response = await fetch(url,{signal:controller.signal,credentials:'omit'});
            if(!response.ok) throw new Error('HTTP '+response.status);
            bytes = await response.arrayBuffer();
          } finally { clearTimeout(timeout); }
          if(bytes.byteLength<20 || new DataView(bytes).getUint32(0,true)!==0x46546c67) throw new Error('Invalid GLB header');
          const gltf=await loader.parseAsync(bytes,new URL('.',url).href);
          return {THREE,model:gltf.scene};
        } catch(error) { console.warn('Ografi NASA model source:',url,error); }
      }
      throw new Error('NASA Ay modeli yüklenemedi');
    })().catch(error=>{modelPromise=null;throw error;});
    return modelPromise;
  }
  async function makeGpuRenderer(sourceCanvas) {
    const {THREE,model}=await getMoonModel();
    const canvas=sourceCanvas.cloneNode(false);
    const renderer=new THREE.WebGLRenderer({canvas,alpha:true,antialias:true,powerPreference:'low-power'});
    renderer.setPixelRatio(1);
    renderer.setClearColor(0x000000,0);
    renderer.outputColorSpace=THREE.SRGBColorSpace;
    const scene=new THREE.Scene();
    const moon=model.clone(true);
    moon.updateMatrixWorld(true);
    const box=new THREE.Box3().setFromObject(moon), center=box.getCenter(new THREE.Vector3());
    const dimensions=box.getSize(new THREE.Vector3()), diameter=Math.max(dimensions.x,dimensions.y,dimensions.z);
    if(!Number.isFinite(diameter)||diameter<=0){renderer.dispose();throw new Error('Invalid NASA mesh bounds');}
    const normalized=new THREE.Group();
    moon.position.sub(center);
    normalized.add(moon);normalized.scale.setScalar(2/diameter);
    scene.add(normalized);
    const camera=new THREE.OrthographicCamera(-1,1,1,-1,.01,20);
    const ambient=new THREE.AmbientLight(0xffffff,0.65);
    const sunlight=new THREE.DirectionalLight(0xffffff,2.3);
    scene.add(ambient,sunlight);
    let width=0,height=0;
    sourceCanvas.replaceWith(canvas);
    return {canvas, draw(w,h,r,sl,cl,sp,cp){
      if(width!==w || height!==h){width=w;height=h;renderer.setSize(w,h,false);}
      camera.left=-w/(2*r);camera.right=w/(2*r);camera.top=h/(2*r);camera.bottom=-h/(2*r);
      camera.position.set(sl*cp,sp,cl*cp).multiplyScalar(4);
      // Match the existing annotation projection even at the poles.
      camera.up.set(-sl*sp,cp,-cl*sp);
      camera.lookAt(0,0,0);camera.updateProjectionMatrix();camera.updateMatrixWorld();
      sunlight.position.set(-.42,.42,.8).applyQuaternion(camera.quaternion).multiplyScalar(4);
      renderer.render(scene,camera);
    }};
  }
  function prepare(root) {
    if (root.dataset.moonReady) return;
    root.dataset.moonReady = '1';
    const start = root.querySelector('[data-moon-start]'), stage = root.querySelector('.ogra-interactive__stage');
    const globe = root.querySelector('.ogra-interactive__globe');
    let canvas = globe.querySelector('canvas');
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
        const gpu = await makeGpuRenderer(canvas);
        canvas = gpu.canvas;
        let w = 0, h = 0, scale = 1;
        let lon = 0, lat = -8 * rad, zoom = 1, spinning = false, labels = true, raf = 0, visible = true, lastTime = 0;
        const touchDevice = window.matchMedia('(pointer: coarse)').matches;
        const lowPower = touchDevice && ((navigator.deviceMemory || 8) <= 4 || (navigator.hardwareConcurrency || 8) <= 4);
        const pointers = new Map();
        let pinch = null, selected = null, lastDraw = -Infinity;
        const moving = () => pointers.size > 0;
        function distance() {
          const [a,b] = pointers.values();
          return a && b ? Math.hypot(a.x-b.x,a.y-b.y) : 0;
        }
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
          // Match physical screen pixels on the GPU; bound only the CPU fallback.
          const vw = globe.clientWidth, vh = globe.clientHeight;
          if (!vw || !vh) return;
          const mobile = touchDevice || vw <= 540;
          const dpr = Math.min(window.devicePixelRatio || 1, mobile && lowPower ? 1.5 : 2);
          // Preserve native detail on the GPU; use a smaller CPU raster only during movement.
          const budget = mobile ? 2400000 : 8000000;
          scale = Math.min(dpr,4096/Math.max(vw,vh),Math.sqrt(budget/(vw*vh)));
          const nextW = Math.max(1, Math.round(vw * scale)), nextH = Math.max(1, Math.round(vh * scale));
          w = nextW; h = nextH;
          const cx = w / 2, cy = h / 2;
          const fullscreen = document.fullscreenElement === stage || stage.classList.contains('ogra-interactive--full');
          const r = Math.min(w,h,fullscreen ? Infinity : 440 * scale) * .3625 * zoom;
          const sl = Math.sin(lon), cl = Math.cos(lon), sp = Math.sin(lat), cp = Math.cos(lat);
          gpu.draw(w,h,r,sl,cl,sp,cp);
          points.forEach((p,i) => {
            const phi=p[1]*rad, theta=p[2]*rad-lon, c=Math.cos(phi);
            const x=c*Math.sin(theta), y=Math.sin(phi)*cp-c*Math.cos(theta)*sp, z=Math.sin(phi)*sp+c*Math.cos(theta)*cp;
            const px=cx+r*x, py=cy-r*y, btn=buttons[i];
            btn.hidden=!labels || z<.03 || px<0 || px>w || py<0 || py>h;
            if (btn.hidden) return;
            let side = px < cx ? 'left' : 'right';
            const left = px/scale, right = (w-px)/scale;
            const name = btn.querySelector('.moon-name');
            const labelWidth = name.scrollWidth || 95;
            let avail = side==='left'?left:right;
            if (avail < labelWidth+20 && Math.max(left,right)>avail) {
              side=left>right?'left':'right'; avail=Math.max(left,right);
            }
            btn.dataset.side = side;
            btn.style.left=(px/w*100)+'%'; btn.style.top=(py/h*100)+'%';
            const maxLeader = vw<=540 ? 45 : 140;
            const leader = Math.max(8,Math.min(maxLeader,avail-labelWidth-12));
            btn.style.setProperty('--leader',leader+'px');
            btn.style.setProperty('--label-max',Math.max(24,avail-leader-8)+'px');
          });
        }
        function tick(t) {
          raf=0;
          if (!root.isConnected) return;
          if (!visible || !nasa.hidden || document.hidden) {lastTime=0;return;}
          if (spinning && !moving()) {
            const interval = touchDevice ? 1000/30 : 0;
            if (t-lastDraw>=interval) {
              if(lastTime) lon+=(Math.min(100,t-lastTime))*.00025;
              lastTime=t; lastDraw=t; draw();
            }
            raf=requestAnimationFrame(tick);
          } else {lastTime=0; lastDraw=t; draw();}
        }
        function schedule(){if(!raf) raf=requestAnimationFrame(tick);}
        function setZoom(v){zoom=clamp(v,1,2.5);range.value=zoom;schedule();}
        let previousOverflow = null;
        function setFallbackFull(on){
          if(on && previousOverflow===null){previousOverflow=document.body.style.overflow;document.body.style.overflow='hidden';}
          if(!on && previousOverflow!==null){document.body.style.overflow=previousOverflow;previousOverflow=null;}
          stage.classList.toggle('ogra-interactive--full',on);schedule();
        }
        function full(){
          if(document.fullscreenElement===stage){document.exitFullscreen().catch(()=>{});return;}
          if(stage.classList.contains('ogra-interactive--full')){setFallbackFull(false);return;}
          if(stage.requestFullscreen) stage.requestFullscreen().catch(()=>setFallbackFull(true));
          else setFallbackFull(true);
        }
        const keyHandler = e => {
          if(e.key==='Escape' && stage.classList.contains('ogra-interactive--full')) setFallbackFull(false);
          if(e.target!==canvas) return;
          if(['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','+','-'].includes(e.key)){
            e.preventDefault();
            if(e.key==='ArrowLeft')lon-=.12; if(e.key==='ArrowRight')lon+=.12;
            if(e.key==='ArrowUp')lat=clamp(lat+.12,-Math.PI/2,Math.PI/2);
            if(e.key==='ArrowDown')lat=clamp(lat-.12,-Math.PI/2,Math.PI/2);
            if(e.key==='+')setZoom(zoom+.15); if(e.key==='-')setZoom(zoom-.15); schedule();
          }
        };
        canvas.addEventListener('pointerdown',e=>{
          if (e.pointerType==='mouse' && e.button!==0) return;
          if (pointers.size>=2) return;
          pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});
          try { canvas.setPointerCapture(e.pointerId); } catch (_) {}
          if (pointers.size===2) pinch={distance:Math.max(1,distance()),zoom};
          lastTime=0;schedule();
        });
        canvas.addEventListener('pointermove',e=>{
          const p=pointers.get(e.pointerId);if(!p)return;
          const dx=e.clientX-p.x,dy=e.clientY-p.y;
          p.x=e.clientX;p.y=e.clientY;
          if (pointers.size===2 && pinch) setZoom(pinch.zoom*distance()/pinch.distance);
          else if(pointers.size===1){
            lon-=dx*.008/zoom;lat=clamp(lat+dy*.008/zoom,-Math.PI/2,Math.PI/2);schedule();
          }
        });
        ['pointerup','pointercancel','lostpointercapture'].forEach(event=>canvas.addEventListener(event,e=>{
          if(!pointers.delete(e.pointerId))return;
          pinch=null;lastTime=0;schedule();
        }));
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
      } catch(e) { active=false;start.disabled=false;start.textContent='NASA modeli yüklenemedi — tekrar dene';console.warn('Ografi 3D:',e); }
    });
  }
  document.querySelectorAll('[data-ogra-moon]').forEach(prepare);
})();
