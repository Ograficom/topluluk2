(() => {
  'use strict';
  const moonPoints = [
    ['Yağmurlar Denizi (Mare Imbrium)', 32.8, -15.6, 'Ay denizi · Çarpma havzası', 'Yaklaşık 1.160 km (havza çapı)', 'Ay’ın Dünya’dan görülen yüzündeki en büyük çarpma havzasıdır. Büyük bir gök cisminin çarpmasıyla oluşan havza, daha sonra bazaltik lavlarla dolmuştur. Bugün koyu renkli ve geniş düzlükleriyle tanınır. Adındaki deniz ifadesi su bulunduğu anlamına gelmez. Havzanın çevresindeki dağlık alanlar, Ay’ın erken jeolojik tarihinin izlerini taşır.'],
    ['Kopernik Krateri', 9.7, -20.0, 'Çarpma krateri', 'Yaklaşık 93 km çap', 'Ay’ın Dünya’ya bakan yüzünde bulunan belirgin bir çarpma krateridir. Merkezindeki tepeler, basamaklı iç duvarlar ve çevreye yayılan parlak malzeme izleri, çarpmanın etkisini ortaya koyar. Krater, Ay yüzeyinin çarpma olaylarıyla nasıl şekillendiğini incelemek için önemli bir örnektir.'],
    ['Apollo 11 İniş Yeri', 0.674, 23.473, 'Uzay araştırmaları · Tarihî iniş alanı', '20 Temmuz 1969', 'İnsanlığın Ay’a ilk başarılı insanlı inişinin gerçekleştiği bölgedir. Sükûnet Denizi (Mare Tranquillitatis) üzerinde yer alır. Neil Armstrong ve Buzz Aldrin Ay yüzeyine inerken Michael Collins yörüngede kalmıştır. Astronotların topladığı kaya ve toprak örnekleri, Ay’ın volkanik ve jeolojik geçmişini anlamamıza yardımcı olmuştur.'],
    ['Tycho Krateri', -43.3, -11.2, 'Çarpma krateri', 'Yaklaşık 85 km çap · 110 milyon yıl', 'Ay’ın güneyindeki en belirgin kraterlerden biridir. Çarpma sırasında fırlayan malzemeler, kraterden çevreye uzanan parlak ışınlar oluşturmuştur. Merkezindeki dağlık yapı ve ışın sistemiyle dikkat çeken Tycho, diğer büyük Ay kraterlerine göre jeolojik açıdan gençtir.'],
    ['Güney Kutbu', -90, 0, 'Kutup bölgesi', '90° güney enlemi', 'Ay’ın güney kutbu, yoğun kraterli ve engebeli bir bölgedir. Güneş ışığının çok düşük açılarla ulaşması nedeniyle bazı krater tabanları sürekli gölgede kalır. Bu soğuk bölgelerde su buzu bulunması, gelecekteki Ay görevleri için bilimsel ve lojistik önem taşır.']
  ];
  // Solar markers are educational topics, not live positions of transient solar activity.
  const sunPoints = [
    ['Fotosfer', 18, -22, 'Güneş’in görünür katmanı', 'Yaklaşık 5.500 °C', 'Güneş’ten gördüğümüz ışığın büyük bölümü fotosferden gelir. Yüzey, yükselen ve soğuyan plazmanın oluşturduğu granüllerle kaplıdır. Güneş katı bir yüzeye sahip değildir. Bu işaret, katmanı tanıtan temsili bir noktadır.'],
    ['Güneş lekeleri', -20, 27, 'Manyetik etkinlik', 'Çevresinden daha soğuk bölgeler', 'Yoğun manyetik alanlar, sıcak plazmanın hareketini sınırlar. Böylece fotosferde çevresine göre koyu görünen geçici bölgeler oluşur. Bu lekelerin sayısı yaklaşık 11 yıllık etkinlik döngüsü boyunca değişir. İşaret anlık bir lekenin konumunu göstermez.'],
    ['Güneş ekvatoru', 0, -65, 'Diferansiyel dönme', 'Yaklaşık 25 Dünya günü', 'Güneş plazmadan oluştuğu için farklı enlemler farklı hızlarda döner. Ekvator bölgesi kutup bölgelerinden daha hızlı dönmektedir.'],
    ['Güneş kutupları', 70, 5, 'Manyetik alan ve dönme', 'Yaklaşık 36 Dünya günü', 'Kutup bölgeleri ekvatordan daha yavaş döner. Güneş’in manyetik kutupları etkinlik döngüsü boyunca yön değiştirir.'],
    ['Korona ve Güneş rüzgârı', -48, 10, 'Dış atmosfer', 'Bir milyon °C ve üzeri', 'Korona, Güneş atmosferinin en dış bölümüdür. Buradan uzaya yayılan yüklü parçacıklar Güneş rüzgârını oluşturur. Korona ve patlamalar bu yüzey modelinde ayrı geometriler olarak gösterilmez.']
  ];
  // Approximate geographic marker placement; the visual GLB is not a calibrated map.
  const marsPoints = [
    ['Olympus Mons', 18.65, -133.8, 'Kalkan volkanı · Yaklaşık konum', 'Güneş Sistemi’nin en büyük volkanı', 'Mars’ın Tharsis bölgesinde yükselen Olympus Mons, uzun süreli lav akıntılarıyla oluşmuş dev bir kalkan volkanıdır. Zirvesinde birden fazla çöküntüden meydana gelen kaldera sistemi bulunur.'],
    ['Valles Marineris', -13.9, -59.2, 'Kanyon sistemi · Yaklaşık konum', 'Yaklaşık 4.000 km uzunluk', 'Mars ekvatorunun güneyine uzanan dev kanyonlar, gezegen kabuğunun gerilmesi ve daha sonraki aşınma süreçleriyle şekillenmiştir. Mars’ın en dikkat çekici jeolojik oluşumlarındandır.'],
    ['Jezero Krateri', 18.4, 77.5, 'Çarpma krateri · Yaklaşık konum', 'Yaklaşık 45 km çap', 'NASA’nın Perseverance aracı 18 Şubat 2021 tarihinde bu kraterin içindeki eski nehir deltası bölgesine iniş yaptı. Tortul kayaçlar, geçmişteki göl ortamının ve Mars’ın yaşanabilirlik koşullarının araştırılmasında önemlidir.'],
    ['Hellas Planitia', -42.4, 70.5, 'Çarpma havzası · Yaklaşık konum', 'Mars’ın en büyük çarpma havzalarından biri', 'Güney yarımkürede yer alan Hellas, büyük bir çarpma sonucunda oluşmuştur. Derin tabanı ve geniş alanı nedeniyle atmosfer basıncı ve toz hareketleri açısından dikkat çekici bir bölgedir.'],
    ['Kuzey Kutbu', 90, 0, 'Kutup bölgesi · Yaklaşık konum', 'Su buzu ve mevsimsel karbondioksit buzu', 'Mars’ın kuzey kutup örtüsü, ağırlıklı olarak su buzundan oluşur. Mevsimler boyunca karbondioksit buzu da birikip süblimleşir. Kutup tabakaları gezegenin geçmiş iklimine ilişkin bilgiler taşır.'],
    ['Güney Kutbu', -90, 0, 'Kutup bölgesi · Yaklaşık konum', 'Su ve karbondioksit buzu', 'Mars’ın güney kutbunda buz ve tozdan oluşan katmanlı birikimler bulunur. Mevsimlere bağlı değişimler, Mars atmosferi ve iklim döngüsünün incelenmesine yardımcı olur.']
  ];
  // Illustrative educational markers, not live storm locations.
  const jupiterPoints = [
    ['Büyük Kırmızı Leke', -22, 15, 'Dev antisiklon · Temsili konum', 'Yüzyıllardır gözlemlenen fırtına', 'Jüpiter’in güney yarımküresindeki bu dev fırtına, çevresindeki atmosferden farklı renkte görünür. Boyutu ve biçimi zaman içinde değişir. İşaret, fırtınanın güncel boylamını veya bu modeldeki kesin konumunu göstermez.'],
    ['Ekvator bölgesi', 0, -30, 'Atmosfer dolaşımı', 'Bir Jüpiter günü yaklaşık 10 saat', 'Jüpiter hızla döndüğü için ekvator bölgesi şişkin, kutupları ise basıktır. Katı bir yüzeyi bulunmayan gezegenin atmosferinde güçlü rüzgârlar eser.'],
    ['Kuzey ekvator kuşağı', 15, 55, 'Koyu renkli bulut kuşağı', 'Doğu ve batı yönlü jet akımları', 'Kahverengi ve kırmızımsı kuşaklar, daha açık renkli bulut bölgeleriyle dönüşümlü olarak uzanır. Bu desenler atmosferin dinamik yapısını yansıtır.'],
    ['Güney tropikal bölgesi', -35, -60, 'Atmosferik bulutlar', 'Hidrojen ve helyum ağırlıklı atmosfer', 'Jüpiter’in görünür bulut örtüsü farklı bileşimlerde ve yüksekliklerde bulunan bulut katmanlarından meydana gelir. Girdaplar ve fırtınalar bu bölgelerde sıkça gözlemlenir.'],
    ['Kuzey kutbu', 76, 0, 'Kutup bölgesi · Temsili konum', 'Kutup siklonları ve auroralar', 'NASA’nın Juno uzay aracı, kutupların çevresindeki büyük siklonları incelemiştir. Güçlü manyetik alan ve yüklü parçacıklar, kutup ışıklarının oluşmasına katkıda bulunur.'],
    ['Güney kutbu', -76, 0, 'Kutup bölgesi · Temsili konum', 'Güçlü manyetik etkinlik', 'Güney kutbunda da uzun ömürlü siklonlar ve kutup ışıkları gözlemlenir. Bu atmosfer olaylarının anlık hareketi modelde canlandırılmaz.']
  ];
  // Black hole points are screen-space educational callouts, not surface coordinates.
  const blackholePoints = [
    ['Olay ufku ve gölge', 0, 0, 'Geri dönüşü olmayan sınır', 'Işık dahi kaçamaz', 'Olay ufku, dışarıya hiçbir sinyalin ulaşamadığı sınırdır. Görselleştirmedeki karanlık gölge, ışığın yakalanması ve bükülmesi nedeniyle gerçek olay ufkundan daha büyük görünür.'],
    ['Yığılma diski', 0, 0, 'Sıcak gaz ve plazma', 'Işık yayan çevresel madde', 'Kara deliğin çevresinde dolanan madde, enerji kaybederek içeri doğru ilerler. Isınan gaz güçlü ışınım yayabilir. Her kara deliğin yığılma diski bulunmaz.'],
    ['Kütleçekimsel merceklenme', 0, 0, 'Uzay-zaman eğriliği', 'Arka taraftaki diskin görünür hâle gelmesi', 'Kara deliğin güçlü kütleçekimi ışığın izlediği yolları değiştirir. Bu yüzden diskin arka tarafı üstte veya altta bir yay biçiminde görülebilir. Modelde bu etki yaklaşık olarak temsil edilir.'],
    ['Foton halkası', 0, 0, 'Bükülen ışık', 'Gölgenin çevresindeki ince halkalar', 'Kara deliğin yakınında dolaşan bazı ışınlar, dışarıdaki gözlemciye ulaşmadan önce birden fazla tur atabilir. Bu durum gölgenin kenarında ince görüntüler oluşturur.'],
    ['Doppler parlaklığı', 0, 0, 'Göreli hareket', 'Yaklaşan taraf daha parlak görünür', 'Diskin gözlemciye doğru hareket eden kısmı daha parlak, uzaklaşan kısmı daha sönük görülebilir. Bu görselleştirme parlaklık farkını temsili olarak gösterir.']
  ];
  // Göbekli Tepe points: p[1] is the anchor key inside the procedural scene.
  const gobeklitepePoints = [
    ['Yapı D', 'D', null, 'Anıtsal yapı · Katman III', 'Yaklaşık 20 m çap · MÖ 10. binyıl', 'Göbekli Tepe’nin en iyi korunmuş anıtsal yapısıdır. Oval bir taş duvar ve duvarın iç yüzündeki sekiyle çevrelenir. Çevre dikilitaşları duvara gömülüdür. Ortadaki iki büyük T biçimli dikilitaş, yapının merkezini oluşturur. Model, kazı yayınlarına dayanan temsili bir rekonstrüksiyondur.'],
    ['P18 · Doğu merkez dikilitaşı', 'P18', null, 'Antropomorfik T-dikilitaş', 'Yaklaşık 5,5 m yükseklik', 'T biçimli başlık bir başı, gövde ise bedeni temsil eder. Yan yüzlerde omuzdan inen kollar, ön yüzde birleşen eller, kemer ve kemerden sarkan tilki postu işlenmiştir. Kemerin üzerinde H ve U biçimli semboller bulunur. Boyun kısmında hilal ve disk motifi yer alır.'],
    ['P31 · Batı merkez dikilitaşı', 'P31', null, 'Antropomorfik T-dikilitaş', 'P18 ile karşılıklı ikiz', 'P18 ile birlikte yapının merkezinde durur. Kollar, eller, kemer ve tilki postu P18’e benzer biçimde işlenmiştir. Boyun kısmında boğa başı (bukranyum) biçimli bir sarkıt bulunur. Ana kaya içine oyulmuş bir kaide üzerinde yükselir.'],
    ['P18 kaidesi · Kuş frizi', 'P18ped', null, 'Ana kayaya oyulmuş kaide', 'Sıra hâlinde kuş kabartmaları', 'Merkez dikilitaşları, ana kayadan oyularak düzeltilmiş kaidelere oturtulmuştur. P18 kaidesinin yüzlerinde ördek benzeri kuşlardan oluşan bir friz bulunur. Kuşların sayısı ve dizilimi modelde temsili olarak gösterilmiştir.'],
    ['P43 · Akbaba taşı', 'P43', null, 'Kabartmalı çevre dikilitaşı', 'Üç yüzü bezemeli', 'Göbekli Tepe’nin en zengin bezemeli dikilitaşlarındandır. Batı geniş yüzünde kanadını kaldırmış bir akbaba ve kanat ucunun üzerinde bir disk görülür. Üstte yılan, H sembolleri ve kuşlar; altta büyük bir akrep, bir kuş başı ve başsız bir insan figürü yer alır. Başlıkta üzerinde hayvan bulunan üç çanta biçimli nesne işlenmiştir.'],
    ['P33 · Yılanlı dikilitaş', 'P33', null, 'Kabartmalı çevre dikilitaşı', 'Aşağı doğru inen yılanlar', 'Geniş yüzünde aşağıya doğru kıvrılarak inen yılanlar görülür. Yılan, Göbekli Tepe kabartmalarında en sık tekrarlanan motiflerdendir. Örümcek, turna ve H sembolü bu modelde temsili olarak işlenmiştir.'],
    ['P38 · Kuş ve boğa başı', 'P38', null, 'Kabartmalı çevre dikilitaşı', 'Kuş ve bukranyum', 'Yayımlanmış kayıtlara göre P38 üzerinde bir kuş ve bir boğa başı (bukranyum) kabartması bulunur. Kabartmaların yerleşimi modelde temsilidir.'],
    ['Çevre duvarı ve seki', 'wall', null, 'Kuru taş örgü', 'Duvarın iç yüzünde oturma sekisi', 'Çevre dikilitaşları, moloz taşlarla örülmüş oval bir duvarla birbirine bağlanır. Duvarın iç yüzü boyunca uzanan alçak seki, düz taş levhalarla örtülüdür. Yapı daha sonra bilinçli olarak dolguyla örtülmüştür.'],
    ['Kabartmalı taş levha', 'slab', null, 'P18’in kuzeyinde bulunan levha', 'İnsan başı, akbaba ve sırtlan', 'Kazıda P18’in hemen kuzeyinde büyük bir taş levha bulunmuştur. Alt yüzündeki kabartmalarda hayvanlar arasında bir insan başı görülür; akbaba ve sırtlan belirgin olarak tanınır. Bu modelde kabartmalar okunabilirlik için üst yüzde gösterilmiştir.']
  ];
  const rad = Math.PI / 180, clamp = (v,a,b) => Math.max(a,Math.min(b,v));
  // The original NASA VTAD model for solar-system resource 2366.
  const moonSources = [
    'https://solarsystem.nasa.gov/system/resources/gltf_files/2366_Moon_1_3474.glb',
    'https://raw.githubusercontent.com/AshmiVora/LunaTech/b0cc60add23af76fffdde25a53b98c2f06ed428f/public/Moon_1_3474.glb'
  ];
  const sunSources = [
    'https://assets.science.nasa.gov/content/dam/science/psd/solar/2023/09/s/Sun_1_1391000.glb?emrc=6adafea318592',
    'https://raw.githubusercontent.com/BelaM80/neowise-project/aff60e8bb851e208e950d6bf335b3809d549d597/client/src/assets/Sun_1_1391000.glb'
  ];
  const marsSources = [
    'https://assets.science.nasa.gov/content/dam/science/psd/mars/resources/gltf_files/24881_Mars_1_6792.glb',
    'https://raw.githubusercontent.com/lkubler/NASA-SpaceApp-26/3dcfef90f731bc70ad51aa3fcbd0676c2a9f7bbb/app/public/models/mars.glb'
  ];
  const jupiterSources = [
    'https://assets.science.nasa.gov/content/dam/science/psd/solar/2023/09/j/Jupiter_1_142984.glb',
    'https://raw.githubusercontent.com/sillybird-01/Nasa_Space_App_Challenge_2026/e104a50ed6d051f36557480f127b6360aca9e610/assets/planets/jupiter.glb'
  ];
  const presets = {
    moon: { title: 'Ay', sources: moonSources, points: moonPoints },
    sun: { title: 'Güneş', sources: sunSources, points: sunPoints },
    mars: { title: 'Mars', sources: marsSources, points: marsPoints },
    jupiter: { title: 'Jüpiter', sources: jupiterSources, points: jupiterPoints },
    blackhole: { title: 'Kara delik', points: blackholePoints },
    gobeklitepe: { title: 'Göbekli Tepe', points: gobeklitepePoints }
  };
  const modelPromises = new Map();
  async function getModel(preset) {
    if (!modelPromises.has(preset)) {
      const promise = (async () => {
      const THREE = await import('https://esm.sh/three@0.170.0');
      const {GLTFLoader} = await import('https://esm.sh/three@0.170.0/examples/jsm/loaders/GLTFLoader.js');
      const loader = new GLTFLoader();
      for (const url of presets[preset].sources) {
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
      throw new Error('NASA '+presets[preset].title+' modeli yüklenemedi');
      })().catch(error=>{modelPromises.delete(preset);throw error;});
      modelPromises.set(preset,promise);
    }
    return modelPromises.get(preset);
  }
  // Cassini's full cylindrical color mosaic, independent of the GLB's material extensions.
  // Higher-resolution Cassini + Juno composite, with bundled Cassini fallback.
  const jupiterHDBase = 'https://raw.githubusercontent.com/xirong/xirong.github.io/5e1a404317c1a9f32b7d8908c59a75ef4c77dd44/space/jupiter-3d/assets/textures/';
  const jupiterTextures = new Map();
  async function loadJupiterTexture(THREE,url,renderer) {
    const mobile = window.matchMedia('(pointer: coarse)').matches || window.innerWidth <= 600;
    const maxSize = renderer.capabilities.maxTextureSize;
    const lowMemory = (navigator.deviceMemory || 8) <= 4;
    const candidates = [];
    if (!mobile && !lowMemory && maxSize >= 8192) candidates.push(jupiterHDBase+'jupiter-8k.jpg');
    if (maxSize >= 4096) candidates.push(jupiterHDBase+'jupiter-4k.jpg');
    candidates.push(url);
    for (const source of candidates) {
      try {
        if (!jupiterTextures.has(source)) {
          const promise = new THREE.TextureLoader().loadAsync(source).then(texture => {
            texture.colorSpace=THREE.SRGBColorSpace;
            texture.wrapS=THREE.RepeatWrapping;
            texture.wrapT=THREE.ClampToEdgeWrapping;
            texture.generateMipmaps=true;
            texture.minFilter=THREE.LinearMipmapLinearFilter;
            texture.magFilter=THREE.LinearFilter;
            return texture;
          }).catch(error=>{jupiterTextures.delete(source);throw error;});
          jupiterTextures.set(source,promise);
        }
        const texture=await jupiterTextures.get(source);
        texture.anisotropy=Math.min(16,renderer.capabilities.getMaxAnisotropy());
        texture.needsUpdate=true;
        return texture;
      } catch(error) {console.warn('Ografi Jupiter texture:',source,error);}
    }
    throw new Error('Jüpiter renk haritası yüklenemedi');
  }
  const brunetonModuleUrl=new URL('bruneton-blackhole/renderer.js?v=3',document.currentScript.src).href;
  async function makeBlackholeRenderer(sourceCanvas) {
    const {createBlackholeRenderer}=await import(brunetonModuleUrl);
    return createBlackholeRenderer(sourceCanvas);
  }
  const gobeklitepeModuleUrl=new URL('gobeklitepe/renderer.js?v=2',document.currentScript.src).href;
  async function makeGpuRenderer(sourceCanvas,preset,textureUrl) {
    if (preset === 'blackhole') return makeBlackholeRenderer(sourceCanvas);
    if (preset === 'gobeklitepe') {
      const {createGobeklitepeRenderer}=await import(gobeklitepeModuleUrl);
      return createGobeklitepeRenderer(sourceCanvas);
    }
    const {THREE,model}=await getModel(preset);
    const canvas=sourceCanvas.cloneNode(false);
    const renderer=new THREE.WebGLRenderer({canvas,alpha:true,antialias:true,powerPreference:'low-power'});
    let jupiterTexture = null;
    if (preset === 'jupiter') {
      try {jupiterTexture=await loadJupiterTexture(THREE,textureUrl,renderer);}
      catch(error){renderer.dispose();throw error;}
    }
    renderer.setPixelRatio(1);
    renderer.setClearColor(0x000000,0);
    renderer.outputColorSpace=THREE.SRGBColorSpace;
    const scene=new THREE.Scene();
    const moon=model.clone(true);
    if (preset === 'sun') {
      // NASA's solar texture is emissive: do not shade the Sun like a rocky planet.
      moon.traverse(node => {
        if (!node.isMesh || !node.material) return;
        const unlit = material => {
          const map = material.emissiveMap || material.map;
          return map ? new THREE.MeshBasicMaterial({map, color:0xffffff, side:material.side, toneMapped:false}) : material;
        };
        node.material = Array.isArray(node.material) ? node.material.map(unlit) : unlit(node.material);
      });
    }
    moon.updateMatrixWorld(true);
    const box=new THREE.Box3().setFromObject(moon), center=box.getCenter(new THREE.Vector3());
    const dimensions=box.getSize(new THREE.Vector3()), diameter=Math.max(dimensions.x,dimensions.y,dimensions.z);
    if(!Number.isFinite(diameter)||diameter<=0){renderer.dispose();throw new Error('Invalid NASA mesh bounds');}
    const normalized=new THREE.Group();
    moon.position.sub(center);
    normalized.add(moon);normalized.scale.setScalar(2/diameter);
    scene.add(normalized);
    if (jupiterTexture) {
      // Keep NASA's original geometry. Calculate cylindrical coordinates from the
      // normalized mesh position, rather than relying on its original UV atlas.
      // Use controlled lighting so the cloud belts cannot be washed out.
      const material = new THREE.ShaderMaterial({
        uniforms: {colorMap:{value:jupiterTexture}},
        vertexShader: `
          varying vec3 planetPosition;
          varying vec3 viewNormal;
          void main() {
            planetPosition = (modelMatrix * vec4(position,1.0)).xyz;
            viewNormal = normalize(normalMatrix * normal);
            gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0);
          }
        `,
        fragmentShader: `
          uniform sampler2D colorMap;
          varying vec3 planetPosition;
          varying vec3 viewNormal;
          void main() {
            vec3 p = normalize(planetPosition);
            float u = fract(0.5 + atan(p.x,p.z) / 6.28318530718);
            float v = 0.5 + asin(clamp(p.y,-1.0,1.0)) / 3.14159265359;
            // Avoid incorrect mip selection at the longitude wrap seam.
            vec2 uv = vec2(u,v);
            vec2 dx = dFdx(uv), dy = dFdy(uv);
            if(abs(dx.x)>0.5) dx.x-=sign(dx.x);
            if(abs(dy.x)>0.5) dy.x-=sign(dy.x);
            vec3 clouds = textureGrad(colorMap,uv,dx,dy).rgb;
            float light = 0.52 + 0.48 * max(0.0,dot(normalize(viewNormal),normalize(vec3(-0.45,0.35,0.82))));
            gl_FragColor = vec4(clouds * light,1.0);
            #include <colorspace_fragment>
          }
        `
      });
      moon.traverse(node=>{if(node.isMesh) node.material=material;});
    }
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
    const preset = Object.prototype.hasOwnProperty.call(presets,root.dataset.preset) ? root.dataset.preset : 'moon';
    const {title,points} = presets[preset];
    const start = root.querySelector('[data-moon-start]'), stage = root.querySelector('.ogra-interactive__stage');
    const globe = root.querySelector('.ogra-interactive__globe');
    let canvas = globe.querySelector('canvas');
    const controls = root.querySelector('.ogra-interactive__controls'), markerLayer = root.querySelector('.ogra-interactive__markers');
    const info = root.querySelector('.ogra-interactive__info'), range = root.querySelector('[data-moon-zoom]');
    const infoTitle = info.querySelector('[data-moon-info-title]');
    const infoType = info.querySelector('[data-moon-info-type]');
    const infoFact = info.querySelector('[data-moon-info-fact]');
    const infoText = info.querySelector('[data-moon-info-text]');
    const infoClose = info.querySelector('[data-moon-info-close]');
    const loading = root.querySelector('[data-moon-loading]');
    const status = root.querySelector('[data-moon-status]');
    const gesture = root.querySelector('[data-moon-gesture]');
    let active = false;
    async function initialize() {
      if (active || !root.isConnected) return;
      active = true; start.hidden = true; start.disabled = true;
      status.textContent = title+' modeli yükleniyor…';
      try {
        const gpu = await makeGpuRenderer(canvas,preset,root.dataset.jupiterTexture);
        canvas = gpu.canvas;
        let w = 0, h = 0, scale = 1;
        const site = preset === 'gobeklitepe';
        const defaultLat = site ? .55 : (preset === 'blackhole' ? 12 : -8)*rad;
        let lon = 0, lat = defaultLat, zoom = 1, spinning = false, labels = true, raf = 0, visible = true, lastTime = 0;
        // Göbekli Tepe: orbit stays above the walls; walk mode looks around at eye level.
        let latMin = site ? .06 : -Math.PI/2, latMax = site ? 1.45 : Math.PI/2, walking = false, viewTween = null, tap = null;
        const walkButton = root.querySelector('[data-moon-action="walk"]');
        function animateView(next) {
          if (!next) return;
          let targetLon = next.lon ?? lon;
          targetLon = lon + Math.atan2(Math.sin(targetLon-lon),Math.cos(targetLon-lon));
          viewTween = {lon0:lon, lat0:lat, lon1:targetLon, lat1:clamp(next.lat ?? lat,latMin,latMax), t0:performance.now()};
          schedule();
        }
        function setWalking(on) {
          if (!site) return;
          walking = on;
          const view = gpu.setMode(on ? 'walk' : 'orbit');
          latMin = on ? -1.2 : .06; latMax = on ? 1.2 : 1.45;
          lon = view.lon; lat = view.lat; viewTween = null; zoom = 1; range.value = 1;
          walkButton?.setAttribute('aria-pressed',String(on));
          canvas.setAttribute('aria-label', on ? 'Göbekli Tepe içinde yürüyüş: sürükleyerek bakın, zemine dokunarak ilerleyin, W A S D ile yürüyün' : 'Etkileşimli Göbekli Tepe modeli');
          schedule();
        }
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
          const btn = document.createElement('button'); btn.type = 'button';
          btn.setAttribute('aria-label', p[0]);
          btn.setAttribute('aria-expanded','false');
          const dot = document.createElement('span'); dot.className = 'moon-point'; dot.setAttribute('aria-hidden','true');
          btn.append(dot);
          btn.addEventListener('click', () => {
            const next = selected === p ? null : p;
            selectPoint(next);
            if (next && site) animateView(gpu.focus(next[1]));
          });
          markerLayer.append(btn); return btn;
        });
        function selectPoint(point) {
          selected=point;
          buttons.forEach((button,i)=>button.setAttribute('aria-expanded',String(points[i]===point)));
          if (!point) {info.hidden=true;return;}
          infoTitle.textContent=point[0];
          infoType.textContent=point[3];
          infoFact.textContent=point[4];
          infoText.textContent=point[5];
          info.hidden=false;
        }
        infoClose.addEventListener('click',()=>{const old=selected;selectPoint(null);if(old)buttons[points.indexOf(old)]?.focus({preventScroll:true});});
        function draw() {
          // The canvas covers the complete stage instead of a fixed square.
          // Match physical screen pixels on the GPU; bound only the CPU fallback.
          const vw = globe.clientWidth, vh = globe.clientHeight;
          if (!vw || !vh) return;
          const mobile = touchDevice || vw <= 540;
          const blackholeMoving = preset === 'blackhole' && (moving() || spinning);
          const nativeDpr=window.devicePixelRatio || 1;
          const siteMoving = site && (moving() || spinning || !!viewTween || gpu.animating());
          const dpr = site ? Math.min(nativeDpr, mobile ? (siteMoving ? 1.25 : 1.75) : 2) : preset === 'blackhole'
            ? (blackholeMoving ? Math.min(Math.max(nativeDpr,1.5),2) : Math.min(Math.max(nativeDpr,2),3))
            : Math.min(nativeDpr,preset === 'jupiter' ? (mobile && lowPower ? 2 : 3) : (mobile && lowPower ? 1.5 : 2));
          // Preserve native detail on the GPU; use a smaller CPU raster only during movement.
          const budget = site ? (mobile ? (siteMoving ? 900000 : 1800000) : 6000000) : preset === 'blackhole'
            ? (blackholeMoving ? (mobile ? 1600000 : 2500000) : (mobile ? 3200000 : 6000000))
            : preset === 'jupiter' ? (mobile ? 4000000 : 12000000) : (mobile ? 2400000 : 8000000);
          scale = Math.min(dpr,4096/Math.max(vw,vh),Math.sqrt(budget/(vw*vh)));
          const nextW = Math.max(1, Math.round(vw * scale)), nextH = Math.max(1, Math.round(vh * scale));
          w = nextW; h = nextH;
          const cx = w / 2, cy = h / 2;
          const fullscreen = document.fullscreenElement === root || root.classList.contains('ogra-interactive--full');
          const r = Math.min(w,h,fullscreen ? Infinity : 440 * scale) * .3625 * zoom;
          const sl = Math.sin(lon), cl = Math.cos(lon), sp = Math.sin(lat), cp = Math.cos(lat);
          gpu.draw(w,h,r,sl,cl,sp,cp,blackholeMoving,zoom);
          points.forEach((p,i) => {
            if (site) {
              const q=gpu.project(p[1],w,h),btn=buttons[i];
              btn.hidden=!labels||!q||q.x<0||q.x>w||q.y<0||q.y>h;
              if(!btn.hidden){btn.style.left=(q.x/w*100)+'%';btn.style.top=(q.y/h*100)+'%';}
              return;
            }
            if (preset === 'blackhole') {
              // Anchors move with the projected disk and lensed arc. They are
              // illustrative callouts, so do not use a spherical visibility test.
              const direction=sp<0?-1:1, tilt=Math.abs(sp), edge=1-tilt;
              const anchors=[[0,.02],[.91,-.15*direction],[-.14,direction*(.32+.24*edge)],[-.27,.11*direction],[.57,.08*direction]];
              const [x,y]=anchors[i];
              const px=cx+r*.98*x,py=cy-r*.98*y,btn=buttons[i];
              btn.hidden=!labels||px<0||px>w||py<0||py>h;
              if(!btn.hidden){btn.style.left=(px/w*100)+'%';btn.style.top=(py/h*100)+'%';}
              return;
            }
            const phi=p[1]*rad, theta=p[2]*rad-lon, c=Math.cos(phi);
            const x=c*Math.sin(theta), y=Math.sin(phi)*cp-c*Math.cos(theta)*sp, z=Math.sin(phi)*sp+c*Math.cos(theta)*cp;
            const px=cx+r*x, py=cy-r*y, btn=buttons[i];
            btn.hidden=!labels || z<.03 || px<0 || px>w || py<0 || py>h;
            if (btn.hidden) return;
            btn.style.left=(px/w*100)+'%'; btn.style.top=(py/h*100)+'%';
          });
        }
        function tick(t) {
          raf=0;
          if (!root.isConnected) return;
          if (!visible || document.hidden) {lastTime=0;return;}
          if (viewTween) {
            const k=Math.min(1,(t-viewTween.t0)/900), e=k<.5?2*k*k:1-Math.pow(-2*k+2,2)/2;
            lon=viewTween.lon0+(viewTween.lon1-viewTween.lon0)*e; lat=viewTween.lat0+(viewTween.lat1-viewTween.lat0)*e;
            if(k>=1) viewTween=null;
          }
          if (viewTween || (site && gpu.animating())) {lastTime=0; lastDraw=t; draw(); raf=requestAnimationFrame(tick); return;}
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
          root.classList.toggle('ogra-interactive--full',on);schedule();
        }
        function full(){
          if(document.fullscreenElement===root){document.exitFullscreen().catch(()=>{});return;}
          if(root.classList.contains('ogra-interactive--full')){setFallbackFull(false);return;}
          if(root.requestFullscreen) root.requestFullscreen().catch(()=>setFallbackFull(true));
          else setFallbackFull(true);
        }
        const keyHandler = e => {
          if(e.key==='Escape' && root.classList.contains('ogra-interactive--full')) setFallbackFull(false);
          if(e.target!==canvas) return;
          if(walking && ['w','a','s','d','W','A','S','D'].includes(e.key)){
            e.preventDefault();
            const k=e.key.toLowerCase();
            gpu.step(k==='w'?.45:k==='s'?-.45:0,k==='d'?.45:k==='a'?-.45:0,lon);schedule();return;
          }
          if(['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','+','-'].includes(e.key)){
            e.preventDefault();
            if(e.key==='ArrowLeft')lon-=.12; if(e.key==='ArrowRight')lon+=.12;
            if(e.key==='ArrowUp')lat=clamp(lat+.12,latMin,latMax);
            if(e.key==='ArrowDown')lat=clamp(lat-.12,latMin,latMax);
            if(e.key==='+')setZoom(zoom+.15); if(e.key==='-')setZoom(zoom-.15); schedule();
          }
        };
        canvas.addEventListener('pointerdown',e=>{
          if (e.pointerType==='mouse' && e.button!==0) return;
          if (pointers.size>=2) return;
          pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});
          tap = pointers.size===1 ? {id:e.pointerId,x:e.clientX,y:e.clientY,t:performance.now()} : null;
          viewTween = null;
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
            if(tap && Math.hypot(e.clientX-tap.x,e.clientY-tap.y)>6) tap=null;
            const turn=walking?.005:.008;
            lon-=dx*turn/zoom;lat=clamp(lat+dy*turn/zoom,latMin,latMax);schedule();
          }
        });
        if (site && !touchDevice) {
          // Desktop walk mode: floor cursor and arrow highlight follow the mouse.
          canvas.addEventListener('pointermove',e=>{
            if(!walking || pointers.size || e.pointerType!=='mouse') return;
            const box=canvas.getBoundingClientRect();
            if(gpu.hover((e.clientX-box.left)/box.width*w,(e.clientY-box.top)/box.height*h,w,h)) schedule();
          });
          canvas.addEventListener('pointerleave',()=>{if(gpu.hover(null))schedule();});
        }
        ['pointerup','pointercancel','lostpointercapture'].forEach(event=>canvas.addEventListener(event,e=>{
          if(!pointers.delete(e.pointerId))return;
          if(e.type==='pointerup' && walking && tap && tap.id===e.pointerId && performance.now()-tap.t<450){
            const box=canvas.getBoundingClientRect();
            gpu.walkTo((e.clientX-box.left)/box.width*w,(e.clientY-box.top)/box.height*h,w,h);
          }
          tap=null;pinch=null;lastTime=0;schedule();
        }));
        canvas.addEventListener('wheel',e=>{if(!e.ctrlKey && document.activeElement!==canvas)return;e.preventDefault();setZoom(zoom*Math.exp(-e.deltaY*.002));},{passive:false});
        range.addEventListener('input',()=>setZoom(Number(range.value)));
        controls.addEventListener('click',e=>{
          const btn=e.target.closest('[data-moon-action]'); if(!btn)return;
          switch(btn.dataset.moonAction){
            case 'reset':if(walking){setWalking(true);}else{lon=0;lat=defaultLat;}viewTween=null;selectPoint(null);setZoom(1);break;
            case 'walk':setWalking(!walking);break;
            case 'spin':spinning=!spinning;lastTime=0;btn.setAttribute('aria-pressed',String(spinning));btn.querySelector('[data-moon-play]')?.toggleAttribute('hidden',spinning);btn.querySelector('[data-moon-pause]')?.toggleAttribute('hidden',!spinning);schedule();break;
            case 'labels':labels=!labels;btn.setAttribute('aria-pressed',String(labels));selectPoint(null);schedule();break;
            case 'out':setZoom(zoom-.15);break;
            case 'in':setZoom(zoom+.15);break;
            case 'full':full();break;
          }
        });
        root.addEventListener('keydown',keyHandler);
        document.addEventListener('visibilitychange',()=>{lastTime=0;if(visible)schedule();});
        if('IntersectionObserver' in window){const observer=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;lastTime=0;if(visible)schedule();if(!root.isConnected)observer.disconnect();});observer.observe(root);}
        loading.hidden=true; globe.hidden=false; controls.hidden=false;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
          gesture.hidden=false;
          const hideGesture=()=>{gesture.hidden=true;clearTimeout(hintTimer);};
          const hintTimer=setTimeout(hideGesture,4500);
          stage.addEventListener('pointerdown',hideGesture,{once:true,passive:true});
          stage.addEventListener('keydown',hideGesture,{once:true});
          stage.addEventListener('wheel',hideGesture,{once:true,passive:true});
        }
        if ('ResizeObserver' in window) {
          const resizeObserver = new ResizeObserver(() => {
            if (!root.isConnected) { resizeObserver.disconnect(); return; }
            schedule();
          });
          resizeObserver.observe(globe);
        } else window.addEventListener('resize',schedule,{passive:true});
        document.addEventListener('fullscreenchange',schedule);
        schedule();
      } catch(e) {
        active=false; loading.hidden=false; start.hidden=false; start.disabled=false;
        status.textContent=(preset==='blackhole'||preset==='gobeklitepe'?'':'NASA ')+title+' modeli yüklenemedi';
        console.warn('Ografi 3D:',e);
      }
    }
    start.addEventListener('click',initialize);
    if ('IntersectionObserver' in window) {
      const loaderObserver=new IntersectionObserver(entries=>{
        if(entries.some(entry=>entry.isIntersecting)){
          loaderObserver.disconnect();initialize();
        }
      },{rootMargin:'120px'});
      loaderObserver.observe(stage);
    } else initialize();
  }
  document.querySelectorAll('[data-ogra-moon]').forEach(prepare);
})();
