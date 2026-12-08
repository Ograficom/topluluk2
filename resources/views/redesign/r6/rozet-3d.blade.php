{{--
    Rozetin 3D ayrıntı penceresi: profildeki rozet satırı ve koleksiyon sayfası birlikte kullanır.
    $r6BadgeItems: ad (name), açıklama (description), gerekli puan (required_points, yoksa null) ve public diskteki
    görsel (image) taşıyan diziler. data-r6-badge-index="i" taşıyan düğme i. rozeti, data-r6-badge-all hepsini açar.
--}}
<dialog id="r6BadgeDialog" aria-label="Rozet detayları">
    <button type="button" class="r6-badge-close" aria-label="Kapat"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6L18 18M18 6L6 18"/></svg></button>
    <div id="r6BadgeDetail">
        <div id="r6BadgeStage" tabindex="0" aria-label="Rozeti sağa sola sürükleyerek döndür"><canvas id="r6BadgeCanvas" width="600" height="600"></canvas><img id="r6BadgeFallback" alt="" hidden></div>
        <h2 id="r6BadgeTitle">Rozetler</h2>
        <p id="r6BadgeDescription"></p>
        <nav id="r6BadgeNavigation" aria-label="Rozetler arasında geçiş" hidden>
            <button id="r6BadgePrev" type="button" aria-label="Önceki rozet"><x-redesign.icon name="chevron-left" /></button>
            <span id="r6BadgePosition" aria-live="polite"></span>
            <button id="r6BadgeNext" type="button" aria-label="Sonraki rozet"><x-redesign.icon name="chevron-right" /></button>
        </nav>
    </div>
</dialog>
<script type="application/json" id="r6BadgeData">{!! json_encode($r6BadgeItems->map(fn ($b) => ['name'=>$b['name'] ?? 'Rozet','description'=>$b['description'] ?? '', 'points'=>$b['required_points'] ?? null, 'image'=>filled($b['image'] ?? null) ? \Illuminate\Support\Facades\Storage::disk('public')->url($b['image']) : null])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
<style>
.r6-badge-trigger{border:0;padding:0;background:transparent;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;color:inherit;flex-shrink:0}.r6-badge-trigger.hap{padding:4px 9px;background:var(--surface,#f1f1f1);border-radius:20px}
#r6BadgeDialog{position:fixed;inset:0;margin:auto;width:min(505px,calc(100% - 32px));max-width:none;max-height:calc(100dvh - 32px);overflow:auto;border:0;border-radius:24px;padding:44px 24px 38px;background:var(--card,#fff);color:inherit;text-align:center;box-sizing:border-box}
#r6BadgeDialog::backdrop{background:rgba(0,0,0,.48);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
#r6BadgeDialog .r6-badge-close{position:absolute;top:18px;right:18px;z-index:5;display:grid;place-items:center;box-sizing:border-box;padding:0;margin:0;border:0;border-radius:50%;background:rgba(128,128,128,.12);width:34px;height:34px;min-width:34px;min-height:34px;cursor:pointer;color:inherit;line-height:1}#r6BadgeDialog .r6-badge-close svg{display:block;width:20px;height:20px;flex-shrink:0;pointer-events:none}#r6BadgeDialog .r6-badge-close:hover{background:rgba(128,128,128,.22)}#r6BadgeDialog .r6-badge-close:focus-visible{outline:2px solid #1769ed;outline-offset:2px}
#r6BadgeStage{width:100%;height:370px;display:grid;place-items:center;touch-action:none;cursor:grab;user-select:none}#r6BadgeStage:active{cursor:grabbing}
#r6BadgeCanvas,#r6BadgeFallback{width:340px;max-width:100%;height:340px;object-fit:contain;grid-area:1/1}#r6BadgeDialog [hidden]{display:none!important}
#r6BadgeTitle{font-size:20px;font-weight:700;margin:12px 0}#r6BadgeDescription{font-size:16px;line-height:1.55;margin:0;overflow-wrap:anywhere}
#r6BadgeList{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding-top:12px}#r6BadgeList button{border:0;background:transparent;color:inherit;cursor:pointer;display:grid;justify-items:center;gap:8px;font:inherit}#r6BadgeList img{width:64px;height:64px;object-fit:contain}#r6BadgeBack{border:0;background:none;color:#1769ed;cursor:pointer;margin-top:18px}
@media(max-width:700px){#r6BadgeDialog{inset:auto 0 0;margin:0;width:100%;max-height:90dvh;border-radius:26px 26px 0 0;padding:44px 24px max(26px,env(safe-area-inset-bottom));}#r6BadgeStage{height:350px}}
#r6BadgeNavigation{display:flex;align-items:center;justify-content:center;gap:18px;margin-top:20px}
#r6BadgeNavigation button{width:36px;height:36px;border:0;border-radius:50%;display:grid;place-items:center;background:var(--chip,#eee);color:inherit;cursor:pointer;padding:0}
#r6BadgeNavigation button:disabled{opacity:.35;cursor:default}
#r6BadgeNavigation svg{width:18px;height:18px}
#r6BadgePosition{font-size:13px;color:var(--muted,#777);font-variant-numeric:tabular-nums}
</style>
<script>
(()=>{const dialog=document.getElementById('r6BadgeDialog'),data=JSON.parse(document.getElementById('r6BadgeData').textContent),stage=document.getElementById('r6BadgeStage'),canvas=document.getElementById('r6BadgeCanvas'),ctx=null,fallback=document.getElementById('r6BadgeFallback'),detail=document.getElementById('r6BadgeDetail'),title=document.getElementById('r6BadgeTitle'),desc=document.getElementById('r6BadgeDescription'),navigation=document.getElementById('r6BadgeNavigation'),prev=document.getElementById('r6BadgePrev'),next=document.getElementById('r6BadgeNext'),position=document.getElementById('r6BadgePosition');let currentIndex=0,browseMode=false;let angle=0,active=null,last=0,front=null,rear=null,edge=null,serial=0,previousOverflow='',trigger=null;
let threePromise,renderer,world,camera,model,RoomEnvironment;
function loadThree(){return threePromise??=Promise.all([import('https://esm.sh/three@0.180.0'),import('https://esm.sh/three@0.180.0/examples/jsm/environments/RoomEnvironment.js')]).then(([T,E])=>{RoomEnvironment=E.RoomEnvironment;return T}).catch(e=>{threePromise=null;throw e})}
function disposeModel(){if(!model)return;world.remove(model);model.traverse(o=>{o.geometry?.dispose();if(o.material){for(const m of [].concat(o.material)){m.map?.dispose();m.dispose()}}});model=null}
function init3D(T){if(renderer)return;renderer=new T.WebGLRenderer({canvas,alpha:true,antialias:true});renderer.setPixelRatio(Math.min(window.devicePixelRatio||1,2));renderer.setSize(340,340,false);renderer.setClearColor(0,0);renderer.toneMapping=T.NeutralToneMapping;world=new T.Scene();camera=new T.PerspectiveCamera(35,1,.1,100);camera.position.set(0,0,6.9);
    // Ortam 2026-12-08'de açıldı (Enes: "arka planı karanlık duruyor"): metal yüzler koyu griyi değil açık griyi yansıtır.
    const studio=new T.Scene();studio.background=new T.Color(0x8a8a8a);
    const room=new T.Mesh(new T.BoxGeometry(12,12,12),new T.MeshBasicMaterial({color:0x9a9a9a,side:T.BackSide}));studio.add(room);
    for(const [x,y,z,w,h,intensity] of [[-3,4,4,4,3,4],[3,3,-4,3,4,2],[0,5,0,5,3,3],[0,-5,0,8,8,.08]]){const panel=new T.Mesh(new T.PlaneGeometry(w,h),new T.MeshBasicMaterial({color:new T.Color().setScalar(intensity)}));panel.position.set(x,y,z);panel.lookAt(0,0,0);studio.add(panel);}
    const pmrem=new T.PMREMGenerator(renderer);const env=pmrem.fromScene(studio,.04);world.environment=env.texture;studio.traverse(o=>{o.geometry?.dispose();o.material?.dispose()});pmrem.dispose();
    const key=new T.DirectionalLight(0xffffff,2.3);key.position.set(-3,5,6);world.add(key);const fill=new T.DirectionalLight(0xffffff,.7);fill.position.set(4,1,-3);world.add(fill);
}
function render(){if(!model||!renderer)return;model.rotation.y=angle;renderer.render(world,camera)}
// Hareket (2026-12-08, Enes: "önde geçiş efekti miktarı az"): açılınca bir tur dönerek gelir, sonra hafifçe salınır ki ışık
// ön yüzden geçsin; sürükleyip bırakınca biraz daha döner. "Hareketi azalt" açık cihazda yalnız sürükleyince döner.
let motionFrame=0,spinStart=0,swayStart=0,touched=false,velocity=0,lastMoveAt=0;const calm=matchMedia('(prefers-reduced-motion: reduce)');
function motion(now){motionFrame=0;if(!dialog.open||!model)return;if(active===null){if(spinStart){const t=Math.min(1,(now-spinStart)/1150),e=1-Math.pow(1-t,3);angle=-Math.PI*2*(1-e);if(t>=1){spinStart=0;swayStart=now}}else if(Math.abs(velocity)>.0005){angle+=velocity;velocity*=.93}else if(!touched){angle=.34*Math.sin((now-swayStart)/850)}}render();motionFrame=requestAnimationFrame(motion)}
function startMotion(){touched=false;velocity=0;spinStart=calm.matches?0:performance.now();swayStart=performance.now();if(calm.matches)touched=true;if(!motionFrame)motionFrame=requestAnimationFrame(motion)}
function stopMotion(){if(motionFrame)cancelAnimationFrame(motionFrame);motionFrame=0}
function buildModel(T,source,rearCanvas,metal){
    init3D(T);disposeModel();
    // 2026-12-08: daha ince ızgara ve altı kez yumuşatma (kenarlardaki basamaklar görünmesin).
    const N=360, pixels=source.getContext('2d').getImageData(0,0,400,400).data, mask=new Uint8Array(N*N);
    for(let y=0;y<N;y++)for(let x=0;x<N;x++)mask[y*N+x]=pixels[(Math.floor((y+.5)*400/N)*400+Math.floor((x+.5)*400/N))*4+3]>=150?1:0;
    const has=(x,y)=>x>=0&&y>=0&&x<N&&y<N&&mask[y*N+x];
    const stride=N+1, edges=new Map();
    const add=(x,y,u,v)=>{const k=y*stride+x,j=v*stride+u;if(!edges.has(k))edges.set(k,[]);edges.get(k).push(j)};
    for(let y=0;y<N;y++)for(let x=0;x<N;x++){if(!has(x,y))continue;if(!has(x,y-1))add(x,y,x+1,y);if(!has(x+1,y))add(x+1,y,x+1,y+1);if(!has(x,y+1))add(x+1,y+1,x,y+1);if(!has(x-1,y))add(x,y+1,x,y)}
    const loops=[],unit=3.7/N;
    while(edges.size){const start=edges.keys().next().value,raw=[];let k=start,closed=false;for(let guard=0;guard<4*N*N;guard++){raw.push(new T.Vector2((k%stride-N/2)*unit,(N/2-Math.floor(k/stride))*unit));const next=edges.get(k);if(!next?.length)break;const j=next.pop();if(!next.length)edges.delete(k);k=j;if(k===start){closed=true;break}}if(!closed||raw.length<8)continue;
        let smooth=raw;for(let pass=0;pass<6;pass++){const src=smooth;smooth=src.map((v,i)=>{const p=src[(i+src.length-1)%src.length],q=src[(i+1)%src.length];return v.clone().multiplyScalar(.5).addScaledVector(p,.25).addScaledVector(q,.25)})}smooth=smooth.filter((_,i)=>i%3===0);if(smooth.length>=4&&Math.abs(T.ShapeUtils.area(smooth))>.002)loops.push(smooth);
    }
    const outer=loops.filter(p=>T.ShapeUtils.area(p)<0),holes=loops.filter(p=>T.ShapeUtils.area(p)>0);
    const inside=(p,poly)=>{let yes=false;for(let i=0,j=poly.length-1;i<poly.length;j=i++){const a=poly[i],b=poly[j];if((a.y>p.y)!==(b.y>p.y)&&p.x<(b.x-a.x)*(p.y-a.y)/(b.y-a.y)+a.x)yes=!yes}return yes};
    if(!outer.length)throw Error('No badge outline');
    const shapes=outer.map(p=>{const shape=new T.Shape(p);for(const h of holes){if(inside(h[0],p)&&!outer.some(q=>q!==p&&Math.abs(T.ShapeUtils.area(q))<Math.abs(T.ShapeUtils.area(p))&&inside(h[0],q)))shape.holes.push(new T.Path(h))}return shape});
    const geo=new T.ExtrudeGeometry(shapes,{depth:.19,bevelEnabled:false,curveSegments:1,steps:1});geo.translate(0,0,-.095);
    const pos=geo.attributes.position,uv=geo.attributes.uv;
    // ExtrudeGeometry caps share material zero; separate front/rear by actual normal.
    const normals=geo.attributes.normal,groups=[];let previous=-1;
    for(let i=0;i<pos.count;i+=3){const nz=normals.getZ(i),mat=nz>.8?0:nz<-.8?1:2;if(mat!==previous){groups.push({start:i,count:3,materialIndex:mat});previous=mat}else groups[groups.length-1].count+=3;for(let j=i;j<i+3;j++){const u=pos.getX(j)/3.7+.5,v=pos.getY(j)/3.7+.5;uv.setXY(j,mat===1?1-u:u,v)}}
    geo.clearGroups();for(const g of groups)geo.addGroup(g.start,g.count,g.materialIndex);uv.needsUpdate=true;
    // Kenar yüzlerinde yumuşak gölge (2026-12-08): her köşede komşu kenar parçalarının normallerinin ortalaması; 60°'den keskin köşeler keskin kalır.
    const side=new Map(),flat=normals.array.slice();
    for(let i=0;i<pos.count;i++){if(Math.abs(flat[3*i+2])>.8)continue;const k=Math.round(pos.getX(i)*2e4)+','+Math.round(pos.getY(i)*2e4);if(!side.has(k))side.set(k,[]);side.get(k).push(i)}
    for(const list of side.values()){const uniq=[];for(const j of list){const x=flat[3*j],y=flat[3*j+1];if(!uniq.some(u=>Math.abs(u[0]-x)<1e-4&&Math.abs(u[1]-y)<1e-4))uniq.push([x,y])}for(const i of list){const nx=flat[3*i],ny=flat[3*i+1];let x=0,y=0;for(const u of uniq)if(u[0]*nx+u[1]*ny>.5){x+=u[0];y+=u[1]}const l=Math.hypot(x,y)||1;normals.setXYZ(i,x/l,y/l,0)}}
    normals.needsUpdate=true;
    const texture=c=>{const t=new T.CanvasTexture(c);t.colorSpace=T.SRGBColorSpace;t.anisotropy=Math.min(8,renderer.capabilities.getMaxAnisotropy());return t};
    const col=new T.Color().setRGB(metal[0]/255,metal[1]/255,metal[2]/255,T.SRGBColorSpace);
    // Ön yüz parlak bir cilayla (ışık dönerken üzerinden geçer), arka yüz daha az metal ve açık (2026-12-08).
    const mats=[new T.MeshPhysicalMaterial({map:texture(source),metalness:.2,roughness:.24,clearcoat:1,clearcoatRoughness:.05,emissive:0xffffff,emissiveMap:texture(source),emissiveIntensity:.34}),new T.MeshPhysicalMaterial({map:texture(rearCanvas),metalness:.42,roughness:.3,clearcoat:.6,clearcoatRoughness:.12}),new T.MeshStandardMaterial({color:col,metalness:.86,roughness:.36})];mats[2].userData.baseColor=col.clone();model=new T.Mesh(geo,mats);world.add(model);render();
}
function open(){if(!dialog.open){previousOverflow=document.body.style.overflow;dialog.showModal();document.body.style.overflow='hidden';}}
function metalPalette(context){const {data:p,width:w,height:h}=context.getImageData(0,0,400,400);let samples=[];for(let y=2;y<h-2;y+=2)for(let x=2;x<w-2;x+=2){const i=(y*w+x)*4;if(p[i+3]<220)continue;let boundary=false;for(const d of [-5,5,-5*w,5*w]){const j=i+d*4;if(j<0||j>=p.length||p[j+3]<90){boundary=true;break}}if(!boundary)continue;const rgb=[p[i],p[i+1],p[i+2]],hi=Math.max(...rgb),lo=Math.min(...rgb),l=(hi+lo)/2;if(l<48||l>246)continue;samples.push({rgb,l,s:(hi-lo)/Math.max(hi,1)})}if(!samples.length)return [155,155,155];samples.sort((a,b)=>a.l-b.l);samples=samples.slice(Math.floor(samples.length*.22),Math.ceil(samples.length*.85));const n=samples.length||1,avg=[0,1,2].map(k=>samples.reduce((sum,v)=>sum+v.rgb[k],0)/n);const sat=samples.reduce((sum,v)=>sum+v.s,0)/n;if(sat<.20){const v=avg.reduce((a,b)=>a+b,0)/3;return [v,v,v]}return avg}
function metalTone(base,f,white=0){return 'rgb('+base.map(v=>Math.round(Math.max(0,Math.min(255,v*f+(255-v)*white)))).join(',')+')'}
function show(i,browse=false){const b=data[i];if(!b)return;currentIndex=i;browseMode=browse;open();detail.hidden=false;navigation.hidden=!browseMode||data.length<2;position.textContent=(i+1)+' / '+data.length;prev.disabled=i===0;next.disabled=i===data.length-1;title.textContent=b.name;desc.textContent=b.description||(b.points!==null?'Bu rozeti kazanmak için '+Number(b.points).toLocaleString('tr-TR')+' puana ulaşmanız gerekir.':'Kazanılan başarı rozeti.');angle=0;front=rear=edge=null;disposeModel();canvas.hidden=true;fallback.hidden=false;fallback.removeAttribute('src');fallback.alt=b.name;const ticket=++serial;if(!b.image)return;fallback.src=b.image;const img=new Image();img.crossOrigin='anonymous';img.onload=async()=>{if(ticket!==serial||!dialog.open)return;try{const make=()=>{const c=document.createElement('canvas');c.width=c.height=400;return c};front=make();const f=front.getContext('2d'),scale=390/Math.max(img.naturalWidth,img.naturalHeight);f.drawImage(img,(400-img.naturalWidth*scale)/2,(400-img.naturalHeight*scale)/2,img.naturalWidth*scale,img.naturalHeight*scale);const metal=metalPalette(f);rear=make();const r=rear.getContext('2d');r.translate(400,0);r.scale(-1,1);r.drawImage(front,0,0);r.setTransform(1,0,0,1,0,0);r.globalCompositeOperation='source-in';const g=r.createLinearGradient(0,0,400,400);g.addColorStop(0,metalTone(metal,.96,.74));g.addColorStop(.24,metalTone(metal,1.06,.52));g.addColorStop(.48,metalTone(metal,.94,.4));g.addColorStop(.68,metalTone(metal,1,.56));g.addColorStop(1,metalTone(metal,.86,.42));r.fillStyle=g;r.fillRect(0,0,400,400);r.globalCompositeOperation='source-atop';r.fillStyle=metalTone(metal,.42);r.textAlign='center';r.textBaseline='middle';r.font='bold 31px system-ui';r.fillText('Ografi',200,210,150);edge=make();const e=edge.getContext('2d');e.drawImage(front,0,0);e.globalCompositeOperation='source-in';const eg=e.createLinearGradient(0,0,400,400);eg.addColorStop(0,metalTone(metal,1,.42));eg.addColorStop(.5,metalTone(metal,.83));eg.addColorStop(1,metalTone(metal,.48));e.fillStyle=eg;e.fillRect(0,0,400,400);const T=await loadThree();if(ticket!==serial||!dialog.open)return;buildModel(T,front,rear,metal);fallback.hidden=true;canvas.hidden=false;render();startMotion()}catch(_){front=null;canvas.hidden=true;fallback.hidden=false}};img.src=b.image;}
function all(){const visible=document.querySelectorAll('.profil .rozet [data-r6-badge-index]').length;show(Math.min(visible,Math.max(0,data.length-1)),true);}
document.querySelectorAll('[data-r6-badge-index],[data-r6-badge-all]').forEach(el=>el.addEventListener('click',()=>{trigger=el;el.hasAttribute('data-r6-badge-all')?all():show(Number(el.dataset.r6BadgeIndex))}));prev.onclick=()=>show(currentIndex-1,true);next.onclick=()=>show(currentIndex+1,true);dialog.querySelector('.r6-badge-close').onclick=()=>dialog.close();dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close()}});dialog.addEventListener('close',()=>{++serial;stopMotion();disposeModel();active=null;document.body.style.overflow=previousOverflow;trigger?.focus()});
stage.addEventListener('pointerdown',e=>{if(!model||active!==null||e.button!==0)return;active=e.pointerId;last=e.clientX;touched=true;spinStart=0;velocity=0;stage.setPointerCapture(active)});stage.addEventListener('pointermove',e=>{if(e.pointerId!==active)return;const step=(e.clientX-last)*.018;angle+=step;velocity=calm.matches?0:step;lastMoveAt=performance.now();last=e.clientX;render()});for(const event of ['pointerup','pointercancel','lostpointercapture'])stage.addEventListener(event,e=>{if(e.pointerId!==active)return;active=null;if(performance.now()-lastMoveAt>90)velocity=0});stage.addEventListener('keydown',e=>{if(!model||!['ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();touched=true;spinStart=0;velocity=0;angle+=e.key==='ArrowLeft'?-.15:.15;render()});
})();
</script>
