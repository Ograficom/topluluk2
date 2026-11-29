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
  // GPU rendering keeps the globe sharp at native screen resolution.
  // Use a separate candidate canvas so WebGL failure leaves the 2D fallback usable.
  function makeGpuRenderer(sourceCanvas, tex) {
    const canvas = sourceCanvas.cloneNode(false);
    const gl = canvas.getContext('webgl', {alpha:true, antialias:false, premultipliedAlpha:false});
    if (!gl) return null;
    try {
      const shader = (type, source) => {
        const object = gl.createShader(type);
        gl.shaderSource(object,source); gl.compileShader(object);
        if (!gl.getShaderParameter(object,gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(object));
        return object;
      };
      const vertex = shader(gl.VERTEX_SHADER, 'attribute vec2 a; void main(){gl_Position=vec4(a,0.0,1.0);}');
      const fragment = shader(gl.FRAGMENT_SHADER, `
        #ifdef GL_FRAGMENT_PRECISION_HIGH
        precision highp float;
        #else
        precision mediump float;
        #endif
        uniform vec2 size;
        uniform float radius;
        uniform vec4 rotation;
        uniform sampler2D surface;
        void main(){
          vec2 p=(gl_FragCoord.xy-size*0.5)/radius;
          float d=length(p);
          if(d>1.0){gl_FragColor=vec4(0.0);return;}
          float z=sqrt(max(0.0,1.0-dot(p,p)));
          float sl=rotation.x,cl=rotation.y,sp=rotation.z,cp=rotation.w;
          float wy=p.y*cp+z*sp,hz=z*cp-p.y*sp;
          float wx=p.x*cl+hz*sl,wz=hz*cl-p.x*sl;
          vec2 uv=vec2(fract(atan(wx,wz)/6.28318530718+0.5),0.5-asin(clamp(wy,-1.0,1.0))/3.14159265359);
          float light=0.36+0.76*max(0.0,-0.42*p.x+0.42*p.y+0.80*z);
          float edge=1.0-smoothstep(1.0-1.4/radius,1.0,d);
          gl_FragColor=vec4(texture2D(surface,uv).rgb*light,edge);
        }
      `);
      const program=gl.createProgram();
      gl.attachShader(program,vertex);gl.attachShader(program,fragment);gl.linkProgram(program);
      if(!gl.getProgramParameter(program,gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(program));
      gl.useProgram(program);
      const buffer=gl.createBuffer();gl.bindBuffer(gl.ARRAY_BUFFER,buffer);
      gl.bufferData(gl.ARRAY_BUFFER,new Float32Array([-1,-1,1,-1,-1,1,1,1]),gl.STATIC_DRAW);
      const a=gl.getAttribLocation(program,'a');gl.enableVertexAttribArray(a);gl.vertexAttribPointer(a,2,gl.FLOAT,false,0,0);
      const texture=gl.createTexture();gl.activeTexture(gl.TEXTURE0);gl.bindTexture(gl.TEXTURE_2D,texture);
      gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,tex.w,tex.h,0,gl.RGBA,gl.UNSIGNED_BYTE,new Uint8Array(tex.data.buffer,tex.data.byteOffset,tex.data.byteLength));
      gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE);
      const pot = n => n > 0 && (n & (n-1)) === 0;
      if (pot(tex.w) && pot(tex.h)) {
        gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_S,gl.REPEAT);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR_MIPMAP_LINEAR);
      } else gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MAG_FILTER,gl.LINEAR);
      gl.uniform1i(gl.getUniformLocation(program,'surface'),0);
      const size=gl.getUniformLocation(program,'size'),radius=gl.getUniformLocation(program,'radius'),rotation=gl.getUniformLocation(program,'rotation');
      sourceCanvas.replaceWith(canvas);
      return {canvas, draw(w,h,r,sl,cl,sp,cp){
        gl.viewport(0,0,w,h);
        gl.uniform2f(size,w,h);gl.uniform1f(radius,r);gl.uniform4f(rotation,sl,cl,sp,cp);
        gl.drawArrays(gl.TRIANGLE_STRIP,0,4);
      }};
    } catch(error) { console.warn('Ografi WebGL fallback:',error);return null; }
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
        const tex = await loadTexture(root.dataset.texture);
        const gpu = makeGpuRenderer(canvas,tex);
        if (gpu) canvas = gpu.canvas;
        const ctx = gpu ? null : canvas.getContext('2d');
        if (!gpu && !ctx) throw new Error('Canvas desteklenmiyor');
        let frame = null;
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
          const budget = gpu ? (mobile ? 2400000 : 8000000) :
            (mobile ? (moving() || spinning ? 220000 : 750000) : 1500000);
          scale = Math.min(dpr,(gpu ? 4096 : 1800)/Math.max(vw,vh),Math.sqrt(budget/(vw*vh)));
          const nextW = Math.max(1, Math.round(vw * scale)), nextH = Math.max(1, Math.round(vh * scale));
          if (w !== nextW || h !== nextH || (!gpu && !frame)) {
            w = canvas.width = nextW; h = canvas.height = nextH;
            if (!gpu) frame = ctx.createImageData(w,h);
          }
          const cx = w / 2, cy = h / 2;
          const fullscreen = document.fullscreenElement === stage || stage.classList.contains('ogra-interactive--full');
          const r = Math.min(w,h,fullscreen ? Infinity : 440 * scale) * .3625 * zoom;
          const sl = Math.sin(lon), cl = Math.cos(lon), sp = Math.sin(lat), cp = Math.cos(lat);
          if (gpu) gpu.draw(w,h,r,sl,cl,sp,cp);
          else {
          const pixels = frame.data;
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
              const tx=u*tex.w-.5, ty=clamp(v*tex.h-.5,0,tex.h-1);
              const ix=Math.floor(tx), iy=Math.floor(ty), fx=tx-ix, fy=ty-iy;
              const xa=(ix+tex.w)%tex.w, xb=(xa+1)%tex.w, yb=Math.min(tex.h-1,iy+1);
              const a=(iy*tex.w+xa)*4,b=(iy*tex.w+xb)*4,c=(yb*tex.w+xa)*4,d=(yb*tex.w+xb)*4,j=(y*w+x)*4;
              const light=.36+.76*Math.max(0,-.42*sx+.42*sy+.80*z);
              for(let k=0;k<3;k++) pixels[j+k]=((tex.data[a+k]*(1-fx)+tex.data[b+k]*fx)*(1-fy)+(tex.data[c+k]*(1-fx)+tex.data[d+k]*fx)*fy)*light;
              pixels[j+3]=255*clamp((1-Math.sqrt(sx*sx+sy*sy))*r,0,1);
            }
          }
          ctx.putImageData(frame,0,0);
          }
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
            const interval = touchDevice ? (gpu ? 1000/30 : 1000/18) : (gpu ? 0 : 1000/25);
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
      } catch(e) { active=false;start.disabled=false;start.textContent='Yüklenemedi — tekrar dene';console.warn('Ografi 3D:',e); }
    });
  }
  document.querySelectorAll('[data-ogra-moon]').forEach(prepare);
})();
