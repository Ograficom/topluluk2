@extends('layouts.app')

@section('r6', '1')
@section('title', $user->displayName())
@section('description', \Illuminate\Support\Str::limit(trim(strip_tags($user->bio ?: $user->signature ?: ($user->displayName().' — OgraFi '.($user->editorialRoleLabel() ?: 'topluluk üyesi').'. Yazılarını ve profilini keşfedin.'))), 160, ''))
@section('canonical', route('profiles.show', $user))
@section('og_type', 'profile')
@section('seo_image', $user->avatarUrl())


@section('content')
    @php
        \App\Support\ViewerState::prime($posts->pluck('id'));
        $joinedAt = $user->created_at->copy()->timezone('Europe/Istanbul')->startOfDay();
        $today = now('Europe/Istanbul')->startOfDay();
        $membershipDays = max(0, (int) $joinedAt->diffInDays($today, false));
        $r6Since = $today->gte($joinedAt->copy()->addMonthNoOverflow())
            ? $joinedAt->locale('tr')->translatedFormat('F Y').'’den beri'
            : ($membershipDays === 0 ? 'bugün katıldı' : $membershipDays.' gün önce katıldı');
        $r6ShowScore = ! (\App\Models\ReputationSetting::current()->exclude_company_accounts && $user->is_company);
        $r6Me = auth()->check() && auth()->id() === $user->id;
        $r6Tab = in_array(request('sekme'), ['yazilar', 'yorumlar', 'hakkinda'], true) ? request('sekme') : (request()->has('comments_page') ? 'yorumlar' : 'yazilar');
    @endphp

    @if ($r6Me && ($errors->has('avatar') || $errors->has('cover')))
        <div class="kart" style="padding:12px 16px;color:var(--red)">{{ $errors->first('avatar') ?: $errors->first('cover') }}</div>
    @endif
    <section class="kart profil">
        {{-- Kapak fotoğrafı: Ayarlar > Blog ayarları (users.cover_path); yoksa düz bant --}}
        <div @class(['kapak', 'resimli' => $user->coverUrl()]) @if ($user->coverUrl()) style="background-image:url('{{ $user->coverUrl() }}')" @endif>
            @if ($r6Me)
                <form class="r6-cover-upload" method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="full_name" value="{{ $user->full_name ?: $user->displayName() }}">
                    <label class="r6-cover-edit"><x-redesign.icon name="image-plus" />{{ $user->coverUrl() ? 'Kapağı değiştir' : 'Kapak ekle' }}<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" aria-label="Kapak fotoğrafı seç" onchange="if(this.files.length)this.form.requestSubmit()"></label>
                </form>
            @endif
        </div>
        <div class="ust3">
            <span @class(['buyuk-k', 'cevrimici' => $user->isOnline()])><x-redesign.avatar :user="$user" :size="90" class="buyuk" />
                @if ($r6Me)
                    <form class="r6-avatar-upload" method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="full_name" value="{{ $user->full_name ?: $user->displayName() }}">
                        <label class="r6-avatar-edit" title="Profil fotoğrafını değiştir"><x-redesign.icon name="image-plus" /><input type="file" name="avatar" accept="image/jpeg,image/png,image/gif" aria-label="Profil fotoğrafını değiştir" onchange="if(this.files.length)this.form.requestSubmit()"></label>
                    </form>
                @endif
            </span>
            <div class="dug">
                @auth
                    @if (! $r6Me && ! $isBlocked)
                        <form action="{{ route('users.follow', $user) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $isFollowing ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                            @csrf
                            <button type="submit" @class(['mavi', 'abone', 'oldu' => $isFollowing]) aria-pressed="{{ $isFollowing ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $isFollowing ? 'Abonesin' : 'Abone ol' }}</span></button>
                        </form>
                        <form action="{{ route('messenger.start', $user) }}" method="POST">
                            @csrf
                            <button class="yuv" type="submit" aria-label="{{ $user->displayName() }} kullanıcısına mesaj gönder" title="Mesaj gönder"><x-redesign.icon name="message-circle" /></button>
                        </form>
                    @endif
                    <span class="acilir sag-ac">
                        <button class="yuv" type="button" data-r6-ac="r6ProfilMenu" aria-expanded="false" aria-haspopup="menu" aria-label="Profil menüsü"><x-redesign.icon name="ellipsis" /></button>
                        <span class="menu-k" id="r6ProfilMenu" role="menu" hidden>
                            @if ($r6Me)
                                <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" />Ayarlar</a>
                                <a href="{{ route('posts.create') }}" data-post-composer-trigger><x-redesign.icon name="square-pen" />Yeni yazı</a>
                                <a href="{{ route('members.index') }}"><x-redesign.icon name="trophy" />Üye sıralaması</a>
                            @else
                                <button type="button" data-r6-kopyala="{{ route('profiles.show', $user) }}"><x-redesign.icon name="link" /><span>Profil bağlantısını kopyala</span></button>
                                @unless ($isBlocked)
                                    <form action="{{ route('users.block', $user) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="kirmizi"><x-redesign.icon name="ban" />Kullanıcıyı engelle</button>
                                    </form>
                                @endunless
                            @endif
                        </span>
                    </span>
                @else
                    @unless ($isBlocked)
                        <a class="mavi abone" href="{{ route('login') }}"><x-redesign.icon name="plus" />Abone ol</a>
                    @endunless
                @endauth
            </div>
            <h1>{{ $user->displayName() }}<x-redesign.dogrulama :user="$user" :size="22" /> @if ($user->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif</h1>
            <div class="tut">
                    @if ($user->editorialRoleLabel())
                        <span title="Ografi tarafından atanan editoryal rol" style="display:inline-flex;align-items:center;padding:3px 8px;border:1px solid currentColor;border-radius:8px;font-size:12px;font-weight:600;">{{ $user->editorialRoleLabel() }}</span>
                    @endif
                @if ($r6ShowScore)<b>+{{ number_format($reputationScore, 0, ',', '.') }}</b>@endif
                @if ($publicUsername = $user->publicUsername())<span>{{ '@'.$publicUsername }}</span>@endif
                <span>{{ $r6Since }}</span>
                @if ($topPosition)<a href="{{ route('members.index') }}" class="cip-d mavi-c"><x-redesign.icon name="trophy" />Top {{ $topPosition }}</a>@endif
            </div>
            @if ($user->signature)
                <p class="bio">{{ $user->signature }}</p>
            @endif
            <div class="sayi">
                <span><b>{{ number_format($followersCount, 0, ',', '.') }}</b> abone</span>
                <span><b>{{ number_format($followingCount, 0, ',', '.') }}</b> abonelik</span>
                <span><b>{{ number_format($posts->total(), 0, ',', '.') }}</b> yazı</span>
            </div>
            @if ($earnedRewardBadges->isNotEmpty() || ! empty($reputationBadge['image']))
                @php
                    $r6BadgeItems = collect();
                    if (!empty($reputationBadge['image'])) $r6BadgeItems->push($reputationBadge);
                    $r6BadgeItems = $r6BadgeItems->concat($earnedRewardBadges)->unique(fn ($b) => ($b['name'] ?? '').'|'.($b['image'] ?? ''))->values();
                @endphp
                <div class="rozet" aria-label="Rozetler">
                    @foreach ($r6BadgeItems->take(6) as $item)
                        <button type="button" class="r6-badge-trigger" data-r6-badge-index="{{ $loop->index }}" aria-label="{{ $item['name'] ?? 'Rozet' }}" aria-haspopup="dialog">
                            @if (filled($item['image'] ?? null))
                                <img class="kav" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item['image']) }}" alt="{{ $item['name'] ?? 'Rozet' }}">
                            @else
                                <span class="kav yok"><x-redesign.icon name="trophy" /></span>
                            @endif
                        </button>
                    @endforeach
                    @if ($r6BadgeItems->count() > 6)<button type="button" class="hap r6-badge-trigger" data-r6-badge-all aria-haspopup="dialog">+{{ $r6BadgeItems->count() - 6 }}</button>@endif
                </div>
                <dialog id="r6BadgeDialog" aria-label="Rozet detayları">
                    <button type="button" class="r6-badge-close" aria-label="Kapat"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6L18 18M18 6L6 18"/></svg></button>
                    <div id="r6BadgeList" hidden></div>
                    <div id="r6BadgeDetail">
                        <div id="r6BadgeStage" tabindex="0" aria-label="Rozeti sağa sola sürükleyerek döndür"><canvas id="r6BadgeCanvas" width="600" height="600"></canvas><img id="r6BadgeFallback" alt="" hidden></div>
                        <h2 id="r6BadgeTitle">Rozetler</h2>
                        <p id="r6BadgeDescription"></p>
                        <button id="r6BadgeBack" type="button" hidden>Tüm rozetler</button>
                    </div>
                </dialog>
                <script type="application/json" id="r6BadgeData">{!! json_encode($r6BadgeItems->map(fn ($b) => ['name'=>$b['name'] ?? 'Rozet','description'=>$b['description'] ?? '', 'points'=>$b['required_points'] ?? null, 'image'=>filled($b['image'] ?? null) ? \Illuminate\Support\Facades\Storage::disk('public')->url($b['image']) : null])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
                <style>
                .r6-badge-trigger{border:0;padding:0;background:transparent;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;color:inherit;flex-shrink:0}.r6-badge-trigger.hap{padding:4px 9px;background:var(--surface,#f1f1f1);border-radius:20px}
                #r6BadgeDialog{position:fixed;inset:0;margin:auto;width:min(505px,calc(100% - 32px));max-width:none;max-height:calc(100dvh - 32px);overflow:auto;border:0;border-radius:24px;padding:44px 24px 38px;background:var(--card,#fff);color:inherit;text-align:center;box-sizing:border-box}
                #r6BadgeDialog::backdrop{background:rgba(0,0,0,.48);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
                #r6BadgeDialog .r6-badge-close{position:absolute;top:18px;right:18px;z-index:5;display:grid;place-items:center;box-sizing:border-box;padding:0;margin:0;border:0;border-radius:50%;background:rgba(128,128,128,.12);width:34px;height:34px;min-width:34px;min-height:34px;cursor:pointer;color:inherit;line-height:1}#r6BadgeDialog .r6-badge-close svg{display:block;width:20px;height:20px;flex-shrink:0;pointer-events:none}#r6BadgeDialog .r6-badge-close:hover{background:rgba(128,128,128,.22)}#r6BadgeDialog .r6-badge-close:focus-visible{outline:2px solid #1769ed;outline-offset:2px}
                #r6BadgeStage{width:100%;height:310px;display:grid;place-items:center;touch-action:none;cursor:grab;user-select:none}#r6BadgeStage:active{cursor:grabbing}
                #r6BadgeCanvas,#r6BadgeFallback{width:280px;max-width:100%;height:280px;object-fit:contain;grid-area:1/1}#r6BadgeDialog [hidden]{display:none!important}
                #r6BadgeTitle{font-size:20px;font-weight:700;margin:12px 0}#r6BadgeDescription{font-size:16px;line-height:1.55;margin:0;overflow-wrap:anywhere}
                #r6BadgeList{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding-top:12px}#r6BadgeList button{border:0;background:transparent;color:inherit;cursor:pointer;display:grid;justify-items:center;gap:8px;font:inherit}#r6BadgeList img{width:64px;height:64px;object-fit:contain}#r6BadgeBack{border:0;background:none;color:#1769ed;cursor:pointer;margin-top:18px}
                @media(max-width:700px){#r6BadgeDialog{inset:auto 0 0;margin:0;width:100%;max-height:90dvh;border-radius:26px 26px 0 0;padding:44px 24px max(26px,env(safe-area-inset-bottom));}#r6BadgeStage{height:310px}}
                </style>
                <script>
                (()=>{const dialog=document.getElementById('r6BadgeDialog'),data=JSON.parse(document.getElementById('r6BadgeData').textContent),stage=document.getElementById('r6BadgeStage'),canvas=document.getElementById('r6BadgeCanvas'),ctx=null,fallback=document.getElementById('r6BadgeFallback'),list=document.getElementById('r6BadgeList'),detail=document.getElementById('r6BadgeDetail'),title=document.getElementById('r6BadgeTitle'),desc=document.getElementById('r6BadgeDescription'),back=document.getElementById('r6BadgeBack');let angle=0,active=null,last=0,front=null,rear=null,edge=null,serial=0,previousOverflow='',trigger=null;
                let threePromise,renderer,world,camera,model,RoomEnvironment;
                function loadThree(){return threePromise??=Promise.all([import('https://esm.sh/three@0.180.0'),import('https://esm.sh/three@0.180.0/examples/jsm/environments/RoomEnvironment.js')]).then(([T,E])=>{RoomEnvironment=E.RoomEnvironment;return T}).catch(e=>{threePromise=null;throw e})}
                function disposeModel(){if(!model)return;world.remove(model);model.traverse(o=>{o.geometry?.dispose();if(o.material){for(const m of [].concat(o.material)){m.map?.dispose();m.dispose()}}});model=null}
                function init3D(T){if(renderer)return;renderer=new T.WebGLRenderer({canvas,alpha:true,antialias:true});renderer.setPixelRatio(Math.min(window.devicePixelRatio||1,2));renderer.setSize(280,280,false);renderer.setClearColor(0,0);renderer.toneMapping=T.NeutralToneMapping;world=new T.Scene();camera=new T.PerspectiveCamera(35,1,.1,100);camera.position.set(0,0,7.8);
                    const studio=new T.Scene();studio.background=new T.Color(0x555555);
                    const room=new T.Mesh(new T.BoxGeometry(12,12,12),new T.MeshBasicMaterial({color:0x777777,side:T.BackSide}));studio.add(room);
                    for(const [x,y,z,w,h,intensity] of [[-3,4,4,4,3,4],[3,3,-4,3,4,2],[0,5,0,5,3,3],[0,-5,0,8,8,.08]]){const panel=new T.Mesh(new T.PlaneGeometry(w,h),new T.MeshBasicMaterial({color:new T.Color().setScalar(intensity)}));panel.position.set(x,y,z);panel.lookAt(0,0,0);studio.add(panel);}
                    const pmrem=new T.PMREMGenerator(renderer);const env=pmrem.fromScene(studio,.04);world.environment=env.texture;studio.traverse(o=>{o.geometry?.dispose();o.material?.dispose()});pmrem.dispose();
                    const key=new T.DirectionalLight(0xffffff,2.3);key.position.set(-3,5,6);world.add(key);const fill=new T.DirectionalLight(0xffffff,.7);fill.position.set(4,1,-3);world.add(fill);
                }
                function render(){if(!model||!renderer)return;model.rotation.y=angle;renderer.render(world,camera)}
                function buildModel(T,source,rearCanvas,metal){
                    init3D(T);disposeModel();
                    const N=240, pixels=source.getContext('2d').getImageData(0,0,400,400).data, mask=new Uint8Array(N*N);
                    for(let y=0;y<N;y++)for(let x=0;x<N;x++)mask[y*N+x]=pixels[(Math.floor((y+.5)*400/N)*400+Math.floor((x+.5)*400/N))*4+3]>=150?1:0;
                    const has=(x,y)=>x>=0&&y>=0&&x<N&&y<N&&mask[y*N+x];
                    const stride=N+1, edges=new Map();
                    const add=(x,y,u,v)=>{const k=y*stride+x,j=v*stride+u;if(!edges.has(k))edges.set(k,[]);edges.get(k).push(j)};
                    for(let y=0;y<N;y++)for(let x=0;x<N;x++){if(!has(x,y))continue;if(!has(x,y-1))add(x,y,x+1,y);if(!has(x+1,y))add(x+1,y,x+1,y+1);if(!has(x,y+1))add(x+1,y+1,x,y+1);if(!has(x-1,y))add(x,y+1,x,y)}
                    const loops=[],unit=3.7/N;
                    while(edges.size){const start=edges.keys().next().value,raw=[];let k=start,closed=false;for(let guard=0;guard<4*N*N;guard++){raw.push(new T.Vector2((k%stride-N/2)*unit,(N/2-Math.floor(k/stride))*unit));const next=edges.get(k);if(!next?.length)break;const j=next.pop();if(!next.length)edges.delete(k);k=j;if(k===start){closed=true;break}}if(!closed||raw.length<8)continue;
                        const smooth=raw.map((v,i)=>{const p=raw[(i+raw.length-1)%raw.length],q=raw[(i+1)%raw.length];return v.clone().multiplyScalar(.5).addScaledVector(p,.25).addScaledVector(q,.25)});if(Math.abs(T.ShapeUtils.area(smooth))>.002)loops.push(smooth);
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
                    const texture=c=>{const t=new T.CanvasTexture(c);t.colorSpace=T.SRGBColorSpace;t.anisotropy=Math.min(8,renderer.capabilities.getMaxAnisotropy());return t};
                    const col=new T.Color().setRGB(metal[0]/255,metal[1]/255,metal[2]/255,T.SRGBColorSpace);
                    const mats=[new T.MeshStandardMaterial({map:texture(source),metalness:.18,roughness:.30,emissive:0xffffff,emissiveMap:texture(source),emissiveIntensity:.48}),new T.MeshStandardMaterial({map:texture(rearCanvas),metalness:.85,roughness:.27}),new T.MeshStandardMaterial({color:col,metalness:1,roughness:.19})];mats[2].userData.baseColor=col.clone();model=new T.Mesh(geo,mats);world.add(model);render();
                }
                function open(){if(!dialog.open){previousOverflow=document.body.style.overflow;dialog.showModal();document.body.style.overflow='hidden';}}
                function metalPalette(context){const {data:p,width:w,height:h}=context.getImageData(0,0,400,400);let samples=[];for(let y=2;y<h-2;y+=2)for(let x=2;x<w-2;x+=2){const i=(y*w+x)*4;if(p[i+3]<220)continue;let boundary=false;for(const d of [-5,5,-5*w,5*w]){const j=i+d*4;if(j<0||j>=p.length||p[j+3]<90){boundary=true;break}}if(!boundary)continue;const rgb=[p[i],p[i+1],p[i+2]],hi=Math.max(...rgb),lo=Math.min(...rgb),l=(hi+lo)/2;if(l<48||l>246)continue;samples.push({rgb,l,s:(hi-lo)/Math.max(hi,1)})}if(!samples.length)return [155,155,155];samples.sort((a,b)=>a.l-b.l);samples=samples.slice(Math.floor(samples.length*.22),Math.ceil(samples.length*.85));const n=samples.length||1,avg=[0,1,2].map(k=>samples.reduce((sum,v)=>sum+v.rgb[k],0)/n);const sat=samples.reduce((sum,v)=>sum+v.s,0)/n;if(sat<.20){const v=avg.reduce((a,b)=>a+b,0)/3;return [v,v,v]}return avg}
                function metalTone(base,f,white=0){return 'rgb('+base.map(v=>Math.round(Math.max(0,Math.min(255,v*f+(255-v)*white)))).join(',')+')'}
                function show(i,fromList=false){const b=data[i];if(!b)return;open();list.hidden=true;detail.hidden=false;back.hidden=!fromList;title.textContent=b.name;desc.textContent=b.description||(b.points!==null?'Bu rozeti kazanmak için '+Number(b.points).toLocaleString('tr-TR')+' puana ulaşmanız gerekir.':'Kazanılan başarı rozeti.');angle=0;front=rear=edge=null;disposeModel();canvas.hidden=true;fallback.hidden=false;fallback.removeAttribute('src');fallback.alt=b.name;const ticket=++serial;if(!b.image)return;fallback.src=b.image;const img=new Image();img.crossOrigin='anonymous';img.onload=async()=>{if(ticket!==serial||!dialog.open)return;try{const make=()=>{const c=document.createElement('canvas');c.width=c.height=400;return c};front=make();const f=front.getContext('2d'),scale=390/Math.max(img.naturalWidth,img.naturalHeight);f.drawImage(img,(400-img.naturalWidth*scale)/2,(400-img.naturalHeight*scale)/2,img.naturalWidth*scale,img.naturalHeight*scale);const metal=metalPalette(f);rear=make();const r=rear.getContext('2d');r.translate(400,0);r.scale(-1,1);r.drawImage(front,0,0);r.setTransform(1,0,0,1,0,0);r.globalCompositeOperation='source-in';const g=r.createLinearGradient(0,0,400,400);g.addColorStop(0,metalTone(metal,.95,.55));g.addColorStop(.24,metalTone(metal,1.12,.22));g.addColorStop(.48,metalTone(metal,.76));g.addColorStop(.68,metalTone(metal,1,.29));g.addColorStop(1,metalTone(metal,.55));r.fillStyle=g;r.fillRect(0,0,400,400);r.globalCompositeOperation='source-atop';r.fillStyle=metalTone(metal,.34);r.textAlign='center';r.textBaseline='middle';r.font='bold 31px system-ui';r.fillText('Ografi',200,210,150);edge=make();const e=edge.getContext('2d');e.drawImage(front,0,0);e.globalCompositeOperation='source-in';const eg=e.createLinearGradient(0,0,400,400);eg.addColorStop(0,metalTone(metal,1,.42));eg.addColorStop(.5,metalTone(metal,.83));eg.addColorStop(1,metalTone(metal,.48));e.fillStyle=eg;e.fillRect(0,0,400,400);const T=await loadThree();if(ticket!==serial||!dialog.open)return;buildModel(T,front,rear,metal);fallback.hidden=true;canvas.hidden=false;render()}catch(_){front=null;canvas.hidden=true;fallback.hidden=false}};img.src=b.image;}
                function all(){++serial;disposeModel();open();detail.hidden=true;list.hidden=false;list.replaceChildren();data.forEach((b,i)=>{const btn=document.createElement('button');btn.type='button';if(b.image){const img=document.createElement('img');img.src=b.image;img.alt='';btn.append(img)}const t=document.createElement('span');t.textContent=b.name;btn.append(t);btn.onclick=()=>show(i,true);list.append(btn)});}
                document.querySelectorAll('[data-r6-badge-index],[data-r6-badge-all]').forEach(el=>el.addEventListener('click',()=>{trigger=el;el.hasAttribute('data-r6-badge-all')?all():show(Number(el.dataset.r6BadgeIndex))}));back.onclick=all;dialog.querySelector('.r6-badge-close').onclick=()=>dialog.close();dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close()}});dialog.addEventListener('close',()=>{++serial;disposeModel();active=null;document.body.style.overflow=previousOverflow;trigger?.focus()});
                stage.addEventListener('pointerdown',e=>{if(!model||active!==null||e.button!==0)return;active=e.pointerId;last=e.clientX;stage.setPointerCapture(active)});stage.addEventListener('pointermove',e=>{if(e.pointerId!==active)return;angle+=(e.clientX-last)*.018;last=e.clientX;render()});for(const event of ['pointerup','pointercancel','lostpointercapture'])stage.addEventListener(event,e=>{if(e.pointerId===active)active=null});stage.addEventListener('keydown',e=>{if(!model||!['ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();angle+=e.key==='ArrowLeft'?-.15:.15;render()});
                })();
                </script>
            @endif
        </div>
    </section>

    <section class="kart psekme-k" data-r6-sekmeler>
        <div class="psekme" role="tablist">
            <a href="?sekme=yazilar" role="tab" data-r6-sekme="yazilar" @class(['aktif' => $r6Tab === 'yazilar']) aria-selected="{{ $r6Tab === 'yazilar' ? 'true' : 'false' }}">Yazılar</a>
            <a href="?sekme=yorumlar" role="tab" data-r6-sekme="yorumlar" @class(['aktif' => $r6Tab === 'yorumlar']) aria-selected="{{ $r6Tab === 'yorumlar' ? 'true' : 'false' }}">Yorumlar</a>
            <a href="?sekme=hakkinda" role="tab" data-r6-sekme="hakkinda" @class(['aktif' => $r6Tab === 'hakkinda']) aria-selected="{{ $r6Tab === 'hakkinda' ? 'true' : 'false' }}">Hakkında</a>
        </div>
    </section>

    <div data-r6-panel="yazilar" role="tabpanel" @if ($r6Tab !== 'yazilar') hidden @endif>
        @forelse ($posts as $post)
            @if ($post->advertisement && $post->advertisement->status === 'approved')
                @include('advertisements._card', ['ad' => $post->advertisement])
            @elseif (! $post->advertisement)
                @include('posts._card', ['post' => $post])
            @elseif ($r6Me)
                <article class="kart yazi sponsor" style="padding-bottom:20px">
                    <div class="s-ust2">
                        <x-redesign.avatar :user="$user" :size="40" class="kav" />
                        <div class="g"><b>{{ $user->displayName() }}</b><span>Sponsorlu içerik · Yayın onayı bekleniyor</span></div>
                        <a class="gri" href="{{ route('advertisements.edit', $post->advertisement) }}"><x-redesign.icon name="pencil" />Reklamı düzenle</a>
                    </div>
                    <h2 style="margin-top:16px">{{ $post->title }}</h2>
                    @if ($post->excerpt)<p class="ozet">{{ $post->excerpt }}</p>@endif
                </article>
            @endif
        @empty
            <section class="kart bos"><x-redesign.icon name="file-text" /><b>Henüz yazı yok</b><p>{{ $r6Me ? 'İlk yazını yazdığında burada görünecek.' : 'Yazdığında burada görünecek.' }}</p>@if ($r6Me)<a class="mavi" href="{{ route('posts.create') }}" data-post-composer-trigger>Yazı yaz</a>@endif</section>
        @endforelse
        @include('layouts._pagination', ['paginator' => $posts])
    </div>

    <div data-r6-panel="yorumlar" role="tabpanel" @if ($r6Tab !== 'yorumlar') hidden @endif>
        @if ($comments->isNotEmpty())
            <section class="kart">
                @foreach ($comments as $comment)
                    <div class="yrm">
                        <x-redesign.avatar :user="$user" :size="36" />
                        <div class="g">
                            <div class="ust-y"><b>{{ $user->displayName() }}</b><time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->diffForHumans() }}</time></div>
                            @if ($comment->post)
                                <a class="hedef" href="{{ route('posts.show', $comment->post) }}#comment-{{ $comment->id }}"><x-redesign.icon name="file-text" /><span>{{ $comment->post->title }}</span></a>
                            @endif
                            <p>{{ $comment->body }}</p>
                        </div>
                    </div>
                @endforeach
            </section>
        @else
            <section class="kart bos"><x-redesign.icon name="message-circle" /><b>Henüz yorum yok</b><p>Yorumları burada görünecek.</p></section>
        @endif
        @include('layouts._pagination', ['paginator' => $comments])
    </div>

    <div data-r6-panel="hakkinda" role="tabpanel" @if ($r6Tab !== 'hakkinda') hidden @endif>
        <section class="kart hakkinda-k">
            <h3>Hakkında</h3>
            @if ($user->bio)<p class="bio-u">{{ $user->bio }}</p>@endif
            @if ($user->website)
                <a class="hk" href="{{ $user->website }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="link" />{{ parse_url($user->website, PHP_URL_HOST) ?: $user->website }}</a>
            @endif
            @if ($user->instagram)<a class="hk" href="https://instagram.com/{{ rawurlencode(ltrim($user->instagram, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="instagram" />{{ '@'.ltrim($user->instagram, '@') }}</a>@endif
            @if ($user->telegram)<a class="hk" href="https://t.me/{{ rawurlencode(ltrim($user->telegram, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="send" />{{ '@'.ltrim($user->telegram, '@') }}</a>@endif
            @if ($user->threads)<a class="hk" href="https://threads.net/@{{ rawurlencode(ltrim($user->threads, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="at-sign" />{{ '@'.ltrim($user->threads, '@') }}</a>@endif
            @if ($user->youtube)<a class="hk" href="https://youtube.com/@{{ rawurlencode(ltrim($user->youtube, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="youtube" />{{ '@'.ltrim($user->youtube, '@') }}</a>@endif
            <div class="hk"><x-redesign.icon name="calendar" />{{ $r6Since }}</div>
            @if (! $user->bio && ! $user->website && ! $user->instagram && ! $user->telegram && ! $user->threads && ! $user->youtube)
                <p class="bio-u" style="color:var(--muted)">{{ $r6Me ? 'Ayarlardan kendini tanıtan birkaç cümle ekleyebilirsin.' : 'Henüz bir şey yazmamış.' }}</p>
            @endif
        </section>
        <section class="kart hakkinda-k">
            <h3>{{ number_format($followersCount, 0, ',', '.') }} abone</h3>
            @forelse ($allProfileFollowers as $follower)
                <a class="kanal-s" href="{{ route('profiles.show', $follower) }}">
                    <x-redesign.avatar :user="$follower" :size="40" class="kav" />
                    <div><b>{{ $follower->displayName() }}</b><span>{{ number_format($follower->posts_count ?? 0, 0, ',', '.') }} yazı</span></div>
                </a>
            @empty
                <p class="bio-u" style="color:var(--muted)">Henüz abone yok.</p>
            @endforelse
            @if ($followersCount > $allProfileFollowers->count())<p class="bio-u" style="color:var(--muted)">İlk 100 abone gösteriliyor.</p>@endif
        </section>
    </div>
@endsection
