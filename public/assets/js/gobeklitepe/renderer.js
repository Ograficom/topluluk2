/* Ografi · Göbekli Tepe, Yapı D (Enclosure D) — prosedürel 3D rekonstrüksiyon.
 * Geometri ve kabartma dokuları tarayıcıda üretilir; dış model dosyası yoktur.
 * Ölçüler ve motifler DAI Göbekli Tepe Araştırma Projesi yayınlarındaki
 * tanımlara dayanır; yerleşim ve bazı çevre dikilitaşı motifleri temsilidir.
 */
const THREE_URL = 'https://esm.sh/three@0.170.0';

// ---------- deterministik rastgelelik ve gürültü ----------
function rng(seed) {
  let s = seed >>> 0;
  return () => {
    s = (s + 0x6D2B79F5) >>> 0;
    let t = s;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}
function hash2(x, y, s) {
  let h = Math.imul(x | 0, 374761393) + Math.imul(y | 0, 668265263) + Math.imul(s | 0, 1442695041);
  h = Math.imul(h ^ (h >>> 13), 1274126177);
  h ^= h >>> 16;
  return (h >>> 0) / 4294967295;
}
const smooth = t => t * t * (3 - 2 * t);
function vnoise(x, y, s, period) {
  const xi = Math.floor(x), yi = Math.floor(y), xf = smooth(x - xi), yf = smooth(y - yi);
  const w = v => (period ? ((v % period) + period) % period : v);
  const a = hash2(w(xi), w(yi), s), b = hash2(w(xi + 1), w(yi), s);
  const c = hash2(w(xi), w(yi + 1), s), d = hash2(w(xi + 1), w(yi + 1), s);
  return a + (b - a) * xf + (c - a) * yf + (a - b - c + d) * xf * yf;
}
function fbm(x, y, s, oct = 5) {
  let v = 0, amp = 0.5, f = 1;
  for (let i = 0; i < oct; i++) { v += amp * vnoise(x * f, y * f, s + i * 17); f *= 2; amp *= 0.5; }
  return v;
}

// ---------- görüntü işleme yardımcıları ----------
function boxBlur(src, w, h, r, passes = 2) {
  r = Math.max(1, Math.round(r));
  let a = Float32Array.from(src), b = new Float32Array(w * h);
  const inv = 1 / (2 * r + 1);
  for (let p = 0; p < passes; p++) {
    for (let y = 0; y < h; y++) {
      const row = y * w;
      let sum = 0;
      for (let k = -r; k <= r; k++) sum += a[row + Math.min(w - 1, Math.max(0, k))];
      for (let x = 0; x < w; x++) {
        b[row + x] = sum * inv;
        sum += a[row + Math.min(w - 1, x + r + 1)] - a[row + Math.max(0, x - r)];
      }
    }
    for (let x = 0; x < w; x++) {
      let sum = 0;
      for (let k = -r; k <= r; k++) sum += b[Math.min(h - 1, Math.max(0, k)) * w + x];
      for (let y = 0; y < h; y++) {
        a[y * w + x] = sum * inv;
        sum += b[Math.min(h - 1, y + r + 1) * w + x] - b[Math.max(0, y - r) * w + x];
      }
    }
  }
  return a;
}
function makeCanvas(w, h) {
  const c = document.createElement('canvas');
  c.width = w; c.height = h;
  return c;
}

// Kireçtaşı dokusu: 2 m karo, 256 px/m.
const TILE = 512, TILE_PPM = 256;
function buildStoneTile() {
  const H = new Float32Array(TILE * TILE), C = new Uint8ClampedArray(TILE * TILE * 3);
  for (let y = 0; y < TILE; y++) for (let x = 0; x < TILE; x++) {
    let v = 0, amp = 0.55;
    for (let o = 0, g = 4; o < 7; o++, g *= 2) { v += amp * vnoise(x / TILE * g, y / TILE * g, 11 + o, g); amp *= 0.52; }
    H[y * TILE + x] = v;
  }
  const r = rng(77);
  for (let i = 0; i < 1400; i++) { // gözenekler ve küçük oyuklar
    const cx = r() * TILE, cy = r() * TILE, rad = 0.8 + r() * r() * 4.5, depth = 0.25 + r() * 0.5;
    for (let dy = -6; dy <= 6; dy++) for (let dx = -6; dx <= 6; dx++) {
      const d = Math.hypot(dx, dy) / rad;
      if (d >= 1) continue;
      const xx = ((Math.round(cx) + dx) % TILE + TILE) % TILE, yy = ((Math.round(cy) + dy) % TILE + TILE) % TILE;
      H[yy * TILE + xx] -= depth * (1 - d * d);
    }
  }
  for (let y = 0; y < TILE; y++) for (let x = 0; x < TILE; x++) {
    const i = y * TILE + x, h = H[i];
    const warm = vnoise(x / TILE * 3, y / TILE * 3, 5, 3), stain = vnoise(x / TILE * 8, y / TILE * 8, 9, 8);
    const speck = hash2(x, y, 3) > 0.985 ? -18 : 0;
    const l = 0.78 + h * 0.32 - Math.max(0, stain - 0.62) * 0.35;
    C[i * 3] = (204 + warm * 18 + speck) * l;
    C[i * 3 + 1] = (186 + warm * 10 + speck) * l;
    C[i * 3 + 2] = (152 - warm * 6 + speck) * l;
  }
  return { H, C };
}

// Kabartma yüzeyi: kırmızı kanal = kabartma, yeşil kanal = kazıma.
function reliefFace(tile, wm, hm, ppm, draw, opts = {}) {
  const W = Math.max(8, Math.round(wm * ppm)), H = Math.max(8, Math.round(hm * ppm));
  const rc = makeCanvas(W, H), ctx = rc.getContext('2d', { willReadFrequently: true });
  ctx.fillStyle = '#000'; ctx.fillRect(0, 0, W, H);
  if (draw) {
    ctx.globalCompositeOperation = 'lighter';
    ctx.setTransform(ppm, 0, 0, ppm, 0, 0);
    if (opts.mirror) { ctx.translate(wm, 0); ctx.scale(-1, 1); }
    draw(makeDraw(ctx));
  }
  const img = ctx.getImageData(0, 0, W, H).data, N = W * H;
  const R = new Float32Array(N), G = new Float32Array(N);
  for (let i = 0; i < N; i++) { R[i] = img[i * 4] / 255; G[i] = img[i * 4 + 1] / 255; }
  const raised = draw ? boxBlur(R, W, H, ppm * 0.009, 2) : R;
  const cut = draw ? boxBlur(G, W, H, Math.max(1, ppm * 0.004), 1) : G;
  const wrap = v => ((Math.floor(v) % TILE) + TILE) % TILE;
  const step = TILE_PPM / ppm, ox = wrap((opts.seed || 0) * 131), oy = wrap((opts.seed || 0) * 197);
  const h = new Float32Array(N), alb = new Uint8ClampedArray(N * 3);
  for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
    const tx = (Math.floor(x * step) + ox) % TILE, ty = (Math.floor(y * step) + oy) % TILE, ti = ty * TILE + tx, i = y * W + x;
    h[i] = raised[i] - cut[i] * 0.75 + tile.H[ti] * 0.32;
    alb[i * 3] = tile.C[ti * 3]; alb[i * 3 + 1] = tile.C[ti * 3 + 1]; alb[i * 3 + 2] = tile.C[ti * 3 + 2];
  }
  const big = boxBlur(h, W, H, ppm * 0.035, 2);
  const nc = makeCanvas(W, H), cc = makeCanvas(W, H);
  const nctx = nc.getContext('2d'), cctx = cc.getContext('2d');
  const nd = nctx.createImageData(W, H), cd = cctx.createImageData(W, H);
  const k = 0.028 * ppm * 0.5 * (opts.strength || 1); // 1 birim ≈ 2,8 cm kabartma
  const soil = opts.soil || 0;
  for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
    const i = y * W + x;
    const hl = h[y * W + Math.max(0, x - 1)], hr = h[y * W + Math.min(W - 1, x + 1)];
    const hu = h[Math.max(0, y - 1) * W + x], hd = h[Math.min(H - 1, y + 1) * W + x];
    let nx = -(hr - hl) * k, ny = (hd - hu) * k, nz = 1;
    const len = Math.hypot(nx, ny, nz); nx /= len; ny /= len; nz /= len;
    nd.data[i * 4] = (nx * 0.5 + 0.5) * 255; nd.data[i * 4 + 1] = (ny * 0.5 + 0.5) * 255; nd.data[i * 4 + 2] = (nz * 0.5 + 0.5) * 255; nd.data[i * 4 + 3] = 255;
    const cav = Math.max(0, big[i] - h[i]);
    let shade = 1 - Math.min(0.5, cav * 1.15) + raised[i] * 0.05;
    if (soil) { const fy = 1 - y / H; shade *= 1 - Math.max(0, (soil - fy * hm) / soil) * 0.28; }
    cd.data[i * 4] = alb[i * 3] * shade; cd.data[i * 4 + 1] = alb[i * 3 + 1] * shade * 0.995; cd.data[i * 4 + 2] = alb[i * 3 + 2] * shade * 0.985; cd.data[i * 4 + 3] = 255;
  }
  nctx.putImageData(nd, 0, 0); cctx.putImageData(cd, 0, 0);
  return { color: cc, normal: nc };
}

// ---------- kabartma çizim araçları (birimler: metre) ----------
function makeDraw(ctx) {
  const RED = 'rgb(255,0,0)', GREEN = 'rgb(0,255,0)';
  const d = {
    ctx,
    raise(path) { ctx.fillStyle = RED; ctx.beginPath(); path(ctx); ctx.fill(); },
    raiseStroke(w, path) { ctx.strokeStyle = RED; ctx.lineWidth = w; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.beginPath(); path(ctx); ctx.stroke(); },
    incise(w, path) { ctx.strokeStyle = GREEN; ctx.lineWidth = w; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.beginPath(); path(ctx); ctx.stroke(); },
    at(x, y, s, flip, fn) { ctx.save(); ctx.translate(x, y); ctx.scale(flip ? -s : s, s); fn(); ctx.restore(); },
    ellipse(x, y, rx, ry, rot = 0) { d.raise(c => c.ellipse(x, y, rx, ry, rot, 0, Math.PI * 2)); },
    poly(pts) { d.raise(c => { c.moveTo(pts[0], pts[1]); for (let i = 2; i < pts.length; i += 2) c.lineTo(pts[i], pts[i + 1]); c.closePath(); }); }
  };
  return d;
}
const M = {
  fox(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.ellipse(0, 0, 0.55, 0.19);
      d.poly([0.32, -0.12, 0.7, -0.32, 0.84, -0.12, 0.5, 0.14]);
      d.raise(c => { c.moveTo(0.66, -0.3); c.quadraticCurveTo(0.8, -0.44, 0.96, -0.34); c.lineTo(1.26, -0.22); c.lineTo(1.25, -0.14); c.lineTo(0.96, -0.08); c.lineTo(0.78, -0.06); c.closePath(); });
      d.poly([0.72, -0.34, 0.76, -0.62, 0.9, -0.36]);
      d.raiseStroke(0.09, c => { c.moveTo(-0.4, 0.1); c.lineTo(-0.5, 0.56); c.moveTo(-0.24, 0.12); c.lineTo(-0.18, 0.56); c.moveTo(0.3, 0.12); c.lineTo(0.26, 0.56); c.moveTo(0.46, 0.06); c.lineTo(0.54, 0.56); });
      d.raiseStroke(0.13, c => { c.moveTo(-0.5, -0.02); c.quadraticCurveTo(-0.98, -0.02, -1.08, 0.42); });
      d.incise(0.022, c => { c.moveTo(0.96, -0.18); for (let k = 0; k < 7; k++) c.lineTo(0.99 + k * 0.04, k % 2 ? -0.13 : -0.21); });
      d.incise(0.02, c => { c.arc(0.86, -0.27, 0.035, 0, Math.PI * 2); for (let k = 0; k < 4; k++) { c.moveTo(-0.15 + k * 0.12, -0.15); c.quadraticCurveTo(-0.1 + k * 0.12, 0, -0.15 + k * 0.12, 0.14); } });
    });
  },
  hyena(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.raise(c => { c.moveTo(-0.55, 0.05); c.quadraticCurveTo(-0.5, -0.2, 0, -0.26); c.quadraticCurveTo(0.45, -0.32, 0.6, -0.15); c.lineTo(0.55, 0.15); c.quadraticCurveTo(0, 0.2, -0.5, 0.16); c.closePath(); });
      d.raise(c => { c.moveTo(0.5, -0.3); c.lineTo(1.0, -0.2); c.lineTo(1.05, -0.05); c.lineTo(0.6, 0.05); c.closePath(); });
      d.poly([0.55, -0.28, 0.6, -0.48, 0.7, -0.28]);
      d.raiseStroke(0.1, c => { c.moveTo(-0.42, 0.12); c.lineTo(-0.45, 0.55); c.moveTo(-0.2, 0.15); c.lineTo(-0.18, 0.55); c.moveTo(0.35, 0.12); c.lineTo(0.38, 0.55); c.moveTo(0.52, 0.08); c.lineTo(0.6, 0.55); });
      d.raiseStroke(0.07, c => { c.moveTo(-0.55, 0.02); c.lineTo(-0.75, 0.3); });
      d.incise(0.022, c => { c.moveTo(0.7, -0.08); for (let k = 0; k < 7; k++) c.lineTo(0.72 + k * 0.045, k % 2 ? -0.03 : -0.11); c.moveTo(-0.4, -0.18); for (let k = 0; k < 9; k++) c.lineTo(-0.35 + k * 0.1, k % 2 ? -0.22 : -0.3); });
    });
  },
  boar(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.ellipse(-0.05, 0, 0.6, 0.3);
      d.poly([0.38, -0.26, 0.95, -0.04, 1.06, 0.12, 0.96, 0.22, 0.42, 0.26]);
      d.poly([0.46, -0.24, 0.5, -0.48, 0.64, -0.2]);
      d.raise(c => { c.moveTo(-0.6, -0.12); for (let k = 0; k <= 12; k++) c.lineTo(-0.55 + k * 0.085, (k % 2 ? -0.42 : -0.28) - Math.sin(k / 12 * Math.PI) * 0.05); c.lineTo(0.45, -0.2); c.closePath(); });
      d.raiseStroke(0.11, c => { c.moveTo(-0.45, 0.2); c.lineTo(-0.48, 0.56); c.moveTo(-0.25, 0.25); c.lineTo(-0.22, 0.56); c.moveTo(0.25, 0.25); c.lineTo(0.22, 0.56); c.moveTo(0.42, 0.22); c.lineTo(0.48, 0.56); });
      d.raiseStroke(0.05, c => { c.moveTo(-0.64, -0.05); c.quadraticCurveTo(-0.85, -0.1, -0.78, 0.08); });
      d.incise(0.026, c => { c.moveTo(0.82, 0.14); c.quadraticCurveTo(0.95, -0.06, 0.78, -0.08); c.moveTo(0.7, -0.08); c.arc(0.68, -0.08, 0.035, 0, Math.PI * 2); c.moveTo(1.0, 0.06); c.lineTo(1.0, 0.16); });
      d.incise(0.018, c => { for (let k = 0; k < 6; k++) { c.moveTo(-0.4 + k * 0.13, -0.18); c.lineTo(-0.36 + k * 0.13, 0.15); } });
    });
  },
  crane(d, x, y, s, flip, ibis) {
    d.at(x, y, s, flip, () => {
      d.ellipse(0, 0, 0.32, 0.14, -0.25);
      d.poly([-0.28, 0.05, -0.52, 0.18, -0.3, -0.02]);
      d.raiseStroke(0.075, c => { c.moveTo(0.22, -0.08); c.quadraticCurveTo(0.45, -0.35, 0.33, -0.74); });
      d.ellipse(0.36, -0.78, 0.075, 0.055);
      if (ibis) d.raiseStroke(0.032, c => { c.moveTo(0.42, -0.78); c.quadraticCurveTo(0.62, -0.78, 0.66, -0.6); });
      else d.raiseStroke(0.032, c => { c.moveTo(0.42, -0.79); c.lineTo(0.7, -0.72); });
      d.raiseStroke(0.038, c => { c.moveTo(-0.02, 0.1); c.lineTo(-0.06, 0.75); c.lineTo(-0.16, 0.78); c.moveTo(0.08, 0.1); c.lineTo(0.14, 0.75); c.lineTo(0.24, 0.78); });
      d.incise(0.018, c => { for (let k = 0; k < 4; k++) { c.moveTo(-0.22 + k * 0.1, -0.05 + k * 0.01); c.quadraticCurveTo(-0.12 + k * 0.1, 0.02, -0.2 + k * 0.1, 0.1); } c.moveTo(0.38, -0.8); c.arc(0.37, -0.8, 0.012, 0, Math.PI * 2); });
    });
  },
  duck(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.ellipse(0, 0, 0.38, 0.17);
      d.ellipse(0.33, -0.2, 0.11, 0.1);
      d.poly([0.42, -0.24, 0.6, -0.18, 0.42, -0.14]);
      d.poly([-0.33, -0.04, -0.56, -0.2, -0.38, 0.06]);
      d.incise(0.02, c => { c.moveTo(-0.22, -0.02); c.quadraticCurveTo(0.02, -0.12, 0.2, 0.02); c.moveTo(-0.18, 0.06); c.quadraticCurveTo(0.02, -0.02, 0.18, 0.08); c.moveTo(0.37, -0.22); c.arc(0.35, -0.22, 0.018, 0, Math.PI * 2); });
    });
  },
  vulture(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.ellipse(0, 0.12, 0.22, 0.42);
      d.raise(c => { c.moveTo(-0.15, -0.15); c.bezierCurveTo(-0.55, -0.35, -0.78, -0.8, -0.58, -1.08); c.lineTo(-0.34, -1.02); c.bezierCurveTo(-0.3, -0.72, -0.1, -0.45, 0.05, -0.2); c.closePath(); });
      d.raise(c => { c.moveTo(0.1, -0.2); c.bezierCurveTo(0.45, -0.36, 0.82, -0.32, 1.02, -0.2); c.lineTo(0.96, -0.04); c.bezierCurveTo(0.6, -0.04, 0.35, 0.02, 0.15, 0.06); c.closePath(); });
      d.raiseStroke(0.1, c => { c.moveTo(0.04, -0.26); c.lineTo(0.2, -0.5); });
      d.ellipse(0.24, -0.56, 0.1, 0.075);
      d.poly([0.32, -0.6, 0.44, -0.55, 0.36, -0.48]);
      d.raiseStroke(0.06, c => { c.moveTo(-0.06, 0.5); c.lineTo(-0.1, 0.82); c.lineTo(-0.22, 0.86); c.moveTo(0.08, 0.5); c.lineTo(0.12, 0.82); c.lineTo(0.24, 0.86); });
      d.poly([-0.08, 0.5, -0.24, 0.74, 0.0, 0.62, 0.24, 0.74, 0.08, 0.5]);
      d.incise(0.02, c => {
        for (let k = 0; k < 6; k++) { const t = k / 6; c.moveTo(-0.12 - t * 0.3, -0.2 - t * 0.45); c.lineTo(-0.36 - t * 0.2, -0.32 - t * 0.6); }
        for (let k = 0; k < 7; k++) { const t = k / 7; c.moveTo(0.2 + t * 0.7, -0.14 - t * 0.08); c.lineTo(0.18 + t * 0.72, -0.02 - t * 0.04); }
        c.moveTo(0.27, -0.57); c.arc(0.25, -0.57, 0.02, 0, Math.PI * 2);
      });
      d.ellipse(1.04, -0.46, 0.11, 0.11);
    });
  },
  scorpion(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.ellipse(0, 0, 0.34, 0.15);
      d.ellipse(0.36, 0, 0.14, 0.13);
      d.raiseStroke(0.06, c => { c.moveTo(0.45, -0.06); c.lineTo(0.68, -0.26); c.moveTo(0.45, 0.06); c.lineTo(0.68, 0.26); });
      for (const sy of [-1, 1]) d.raise(c => { c.moveTo(0.66, 0.26 * sy); c.quadraticCurveTo(0.88, 0.34 * sy, 0.95, 0.2 * sy); c.lineTo(0.8, 0.22 * sy); c.lineTo(0.92, 0.12 * sy); c.quadraticCurveTo(0.78, 0.1 * sy, 0.66, 0.2 * sy); c.closePath(); });
      d.raiseStroke(0.035, c => { for (let k = 0; k < 4; k++) for (const sy of [-1, 1]) { c.moveTo(-0.15 + k * 0.13, 0.1 * sy); c.lineTo(-0.2 + k * 0.13, 0.3 * sy); c.lineTo(-0.28 + k * 0.13, 0.36 * sy); } });
      for (let k = 0; k < 6; k++) { const a = Math.PI + k / 5 * 1.6; d.ellipse(-0.34 + Math.cos(a) * 0.22 + 0.22, Math.sin(a) * 0.42 * (k / 5), 0.07 - k * 0.004, 0.06); }
      d.poly([-0.02, -0.46, 0.12, -0.42, 0.02, -0.34]);
      d.incise(0.018, c => { for (let k = 0; k < 5; k++) { c.moveTo(-0.26 + k * 0.12, -0.12); c.lineTo(-0.26 + k * 0.12, 0.12); } });
    });
  },
  snake(d, x0, y0, len, amp, waves, w, horiz) {
    const pts = [];
    for (let i = 0; i <= 60; i++) { const t = i / 60, o = Math.sin(t * Math.PI * 2 * waves) * amp; pts.push(horiz ? [x0 + t * len, y0 + o] : [x0 + o, y0 + t * len]); }
    d.raiseStroke(w, c => { c.moveTo(pts[0][0], pts[0][1]); for (const p of pts) c.lineTo(p[0], p[1]); });
    const e = pts[60], f = pts[57], ang = Math.atan2(e[1] - f[1], e[0] - f[0]);
    d.raise(c => { c.ellipse(e[0] + Math.cos(ang) * w * 0.5, e[1] + Math.sin(ang) * w * 0.5, w * 0.95, w * 0.62, ang, 0, Math.PI * 2); });
    d.incise(w * 0.16, c => { c.moveTo(pts[2][0], pts[2][1]); for (let i = 2; i < 58; i++) c.lineTo(pts[i][0], pts[i][1]); });
  },
  H(d, x, y, s) {
    d.at(x, y, s, false, () => { d.raise(c => { c.rect(-0.5, -0.5, 0.26, 1); c.rect(0.24, -0.5, 0.26, 1); c.rect(-0.3, -0.12, 0.6, 0.24); }); });
  },
  U(d, x, y, s) {
    d.at(x, y, s, false, () => { d.raiseStroke(0.24, c => { c.moveTo(-0.38, -0.45); c.lineTo(-0.38, 0.05); c.quadraticCurveTo(-0.38, 0.42, 0, 0.42); c.quadraticCurveTo(0.38, 0.42, 0.38, 0.05); c.lineTo(0.38, -0.45); }); });
  },
  spider(d, x, y, s) {
    d.at(x, y, s, false, () => {
      d.ellipse(0, 0.12, 0.18, 0.22); d.ellipse(0, -0.18, 0.12, 0.11);
      d.raiseStroke(0.035, c => { for (let k = 0; k < 4; k++) for (const sx of [-1, 1]) { const yy = -0.22 + k * 0.1; c.moveTo(0.1 * sx, yy); c.lineTo(0.38 * sx, yy - 0.18 + k * 0.08); c.lineTo(0.5 * sx, yy + 0.1 + k * 0.05); } });
    });
  },
  bucranium(d, x, y, s) {
    d.at(x, y, s, false, () => {
      d.poly([-0.2, -0.22, 0.2, -0.22, 0.12, 0.38, -0.12, 0.38]);
      d.raiseStroke(0.1, c => { c.moveTo(-0.16, -0.2); c.bezierCurveTo(-0.45, -0.25, -0.6, -0.45, -0.4, -0.7); c.moveTo(0.16, -0.2); c.bezierCurveTo(0.45, -0.25, 0.6, -0.45, 0.4, -0.7); });
      d.raiseStroke(0.07, c => { c.moveTo(-0.2, -0.16); c.lineTo(-0.34, -0.08); c.moveTo(0.2, -0.16); c.lineTo(0.34, -0.08); });
      d.incise(0.03, c => { c.moveTo(-0.07, -0.05); c.arc(-0.08, -0.05, 0.025, 0, Math.PI * 2); c.moveTo(0.09, -0.05); c.arc(0.08, -0.05, 0.025, 0, Math.PI * 2); c.moveTo(-0.05, 0.3); c.lineTo(0.05, 0.3); });
    });
  },
  crescent(d, x, y, s) {
    d.at(x, y, s, false, () => {
      d.raise(c => { c.arc(0, 0, 0.42, Math.PI * 0.05, Math.PI * 0.95); c.arc(0, -0.12, 0.34, Math.PI * 0.92, Math.PI * 0.08, true); c.closePath(); });
      d.ellipse(0, -0.12, 0.17, 0.17);
    });
  },
  man(d, x, y, s, flip) {
    d.at(x, y, s, flip, () => {
      d.raise(c => { c.rect(-0.1, -0.35, 0.2, 0.42); });
      d.raiseStroke(0.07, c => { c.moveTo(-0.1, -0.3); c.lineTo(-0.3, -0.05); c.moveTo(0.1, -0.3); c.lineTo(0.32, -0.08); c.moveTo(-0.06, 0.06); c.lineTo(-0.12, 0.55); c.moveTo(0.06, 0.06); c.lineTo(0.12, 0.55); });
      d.raiseStroke(0.06, c => { c.moveTo(-0.04, -0.36); c.lineTo(0.04, -0.36); });
    });
  },
  head(d, x, y, s) {
    d.at(x, y, s, false, () => {
      d.ellipse(0, 0, 0.3, 0.38);
      d.incise(0.035, c => { c.moveTo(-0.16, -0.06); c.lineTo(-0.05, -0.06); c.moveTo(0.05, -0.06); c.lineTo(0.16, -0.06); c.moveTo(0, -0.02); c.lineTo(0, 0.12); c.moveTo(-0.1, 0.2); c.lineTo(0.1, 0.2); });
    });
  },
  quad(d, x, y, s, flip) { // küçük dört ayaklı (çanta motifleri için)
    d.at(x, y, s, flip, () => {
      d.ellipse(0, 0, 0.5, 0.18);
      d.ellipse(0.55, -0.12, 0.17, 0.12);
      d.raiseStroke(0.1, c => { c.moveTo(-0.35, 0.1); c.lineTo(-0.38, 0.45); c.moveTo(0.35, 0.1); c.lineTo(0.38, 0.45); c.moveTo(-0.5, -0.02); c.lineTo(-0.72, 0.2); });
    });
  },
  bag(d, x, y, w, h, animal) {
    d.raise(c => { c.moveTo(x - w / 2, y + h / 2); c.lineTo(x - w / 2, y - h / 4); c.quadraticCurveTo(x, y - h * 0.85, x + w / 2, y - h / 4); c.lineTo(x + w / 2, y + h / 2); c.closePath(); });
    d.incise(w * 0.05, c => { c.moveTo(x - w * 0.38, y + h * 0.4); c.lineTo(x - w * 0.38, y - h * 0.2); c.quadraticCurveTo(x, y - h * 0.66, x + w * 0.38, y - h * 0.2); c.lineTo(x + w * 0.38, y + h * 0.4); c.closePath(); });
    animal(d, x, y - h * 0.62, w * 0.28);
  }
};

// ---------- dikilitaş yüzeyleri ----------
// Yüz koordinatları: x=0 ön kenar (merkez/güney yönü), y=0 gövde üstü.
function centralBroad(spec, L, Hs) {
  const belt = Hs * 0.62;
  return d => {
    d.raiseStroke(0.14, c => { c.moveTo(L - 0.26, 0.18); c.quadraticCurveTo(L - 0.2, belt * 0.5, L - 0.32, belt - 0.32); });
    d.raiseStroke(0.13, c => { c.moveTo(L - 0.34, belt - 0.28); c.quadraticCurveTo(L * 0.5, belt - 0.2, 0.04, belt - 0.16); });
    d.incise(0.016, c => { for (let k = 0; k < 4; k++) { const yy = belt - 0.25 + k * 0.03; c.moveTo(0.02, yy); c.lineTo(0.2, yy + 0.004); } c.moveTo(L - 0.33, belt - 0.42); c.quadraticCurveTo(L - 0.27, belt - 0.3, L - 0.4, belt - 0.24); });
    d.raise(c => c.rect(0, belt, L, 0.16));
    d.incise(0.014, c => { c.moveTo(0, belt + 0.03); c.lineTo(L, belt + 0.03); c.moveTo(0, belt + 0.13); c.lineTo(L, belt + 0.13); });
    if (spec === 'P18') { M.U(d, L * 0.35, belt + 0.08, 0.075); M.H(d, L * 0.55, belt + 0.08, 0.075); M.U(d, L * 0.75, belt + 0.08, 0.075); }
    d.raise(c => { c.moveTo(0, belt + 0.16); c.lineTo(0.34, belt + 0.16); c.quadraticCurveTo(0.3, belt + 0.62, 0.12, belt + 0.95); c.lineTo(0, belt + 1.0); c.closePath(); });
    d.incise(0.012, c => { for (let k = 0; k < 7; k++) { c.moveTo(0.03 + k * 0.04, belt + 0.22); c.lineTo(0.02 + k * 0.03, belt + 0.55 + k * 0.03); } });
    if (spec === 'P31') M.fox(d, L * 0.58, belt + 0.65, 0.22, true);
  };
}
function centralFront(spec, T, Hs) {
  const belt = Hs * 0.62, cx = T / 2;
  return d => {
    if (spec === 'P31') {
      d.raiseStroke(0.035, c => { c.moveTo(0.04, 0.12); c.quadraticCurveTo(cx, 0.55, T - 0.04, 0.12); });
      M.bucranium(d, cx, 0.72, 0.22);
    } else {
      d.raiseStroke(0.03, c => { c.moveTo(0.04, 0.12); c.quadraticCurveTo(cx, 0.45, T - 0.04, 0.12); });
      M.crescent(d, cx, 0.56, 0.2);
      M.H(d, cx, 0.98, 0.1);
    }
    for (const side of [0, 1]) d.raise(c => { const x0 = side ? T - 0.005 : 0.005, dir = side ? -1 : 1; c.moveTo(x0, belt - 0.26); c.lineTo(x0 + dir * (cx - 0.01), belt - 0.24); c.lineTo(x0 + dir * (cx - 0.01), belt - 0.06); c.lineTo(x0, belt - 0.07); c.closePath(); });
    d.incise(0.012, c => { for (let k = 1; k < 5; k++) { const yy = belt - 0.24 + k * 0.035; c.moveTo(0.02, yy); c.lineTo(cx - 0.02, yy); c.moveTo(cx + 0.02, yy); c.lineTo(T - 0.02, yy); } c.moveTo(cx, belt - 0.26); c.lineTo(cx, belt - 0.05); });
    d.raise(c => c.rect(0, belt, T, 0.16));
    d.raise(c => c.rect(cx - 0.07, belt - 0.02, 0.14, 0.2));
    d.incise(0.014, c => { c.rect(cx - 0.05, belt + 0.01, 0.1, 0.14); });
    d.raise(c => { c.moveTo(cx - 0.15, belt + 0.16); c.lineTo(cx + 0.15, belt + 0.16); c.quadraticCurveTo(cx + 0.14, belt + 0.55, cx + 0.07, belt + 0.85); c.lineTo(cx - 0.07, belt + 0.85); c.quadraticCurveTo(cx - 0.14, belt + 0.55, cx - 0.15, belt + 0.16); });
    d.raiseStroke(0.05, c => { c.moveTo(cx - 0.12, belt + 0.7); c.lineTo(cx - 0.17, belt + 1.0); c.moveTo(cx + 0.12, belt + 0.7); c.lineTo(cx + 0.17, belt + 1.0); });
    d.raiseStroke(0.08, c => { c.moveTo(cx, belt + 0.82); c.quadraticCurveTo(cx + 0.02, belt + 1.15, cx, belt + 1.45); });
    d.incise(0.01, c => { for (let k = 0; k < 6; k++) { c.moveTo(cx - 0.1 + k * 0.04, belt + 0.22); c.lineTo(cx - 0.08 + k * 0.032, belt + 0.7); } });
  };
}
const perimeterArt = {
  P43: {
    broad: (L, Hs) => d => {
      M.snake(d, 0.08, 0.16, 0.52, 0.035, 2.5, 0.045, true);
      M.H(d, 0.72, 0.16, 0.13); M.H(d, 0.92, 0.16, 0.13);
      M.duck(d, 0.22, 0.38, 0.14, false); M.duck(d, 0.52, 0.4, 0.14, false); M.duck(d, 0.84, 0.4, 0.14, true);
      M.vulture(d, 0.36, 1.12, 0.38, false);
      M.crane(d, 0.92, 1.12, 0.3, true, true);
      M.scorpion(d, 0.42, 1.95, 0.42, false);
      M.crane(d, 0.86, 2.0, 0.26, true);
      M.man(d, 1.0, 2.25, 0.26, false);
    },
    head: (HL) => d => {
      const animals = [(dd, x, y, s) => M.crane(dd, x, y + s * 0.2, s * 0.55, false), (dd, x, y, s) => M.quad(dd, x, y, s * 0.6, false), (dd, x, y, s) => M.crane(dd, x, y + s * 0.2, s * 0.55, true)];
      for (let k = 0; k < 3; k++) M.bag(d, HL * (0.25 + k * 0.25), 0.46, HL * 0.17, 0.28, animals[k]);
    },
    front: (T, Hs) => d => { M.crane(d, T / 2, 0.5, 0.18, false); M.duck(d, T / 2, 1.4, 0.16, false); },
    back: (T, Hs) => d => { M.snake(d, T / 2, 0.2, 1.3, 0.04, 3, 0.05, false); }
  },
  P33: {
    broad: (L, Hs) => d => {
      for (let k = 0; k < 4; k++) M.snake(d, 0.12 + k * 0.16, 0.15 + (k % 2) * 0.12, 1.55, 0.035, 3.5, 0.045, false);
      M.spider(d, 0.4, 2.05, 0.22);
      M.crane(d, 0.62, 2.15, 0.22, true);
    },
    front: (T) => d => { M.snake(d, T / 2, 0.15, 1.4, 0.03, 3, 0.05, false); M.H(d, T / 2, 1.85, 0.12); }
  },
  P38: { broad: () => d => { M.crane(d, 0.35, 0.75, 0.38, false); M.bucranium(d, 0.36, 1.65, 0.34); } },
  P30: { broad: () => d => { M.fox(d, 0.4, 1.0, 0.28, false); } },
  P20: { broad: () => d => { M.snake(d, 0.3, 0.2, 1.3, 0.05, 2.5, 0.06, false); M.fox(d, 0.45, 1.85, 0.2, true); } },
  P21: { broad: () => d => { M.boar(d, 0.4, 1.1, 0.27, false); } },
  P22: { broad: () => d => { M.fox(d, 0.4, 0.75, 0.24, true); M.snake(d, 0.12, 1.4, 0.6, 0.03, 2, 0.045, true); } },
  P19: { broad: () => d => { M.crane(d, 0.28, 0.9, 0.32, false); M.crane(d, 0.6, 1.0, 0.3, true); } },
  P32: { broad: () => d => { M.H(d, 0.3, 0.4, 0.16); M.snake(d, 0.24, 0.7, 1.2, 0.04, 2.5, 0.05, false); M.U(d, 0.6, 0.4, 0.14); } },
  P39: { broad: () => d => { M.boar(d, 0.4, 0.85, 0.24, true); M.duck(d, 0.4, 1.7, 0.18, false); } },
  P41: { broad: () => d => { M.duck(d, 0.3, 0.7, 0.17, false); M.duck(d, 0.32, 1.15, 0.17, false); M.duck(d, 0.34, 1.6, 0.17, false); } },
  P40: {}
};

// ---------- ana oluşturucu ----------
export async function createGobeklitepeRenderer(sourceCanvas) {
  const THREE = await import(THREE_URL);
  const touch = window.matchMedia('(pointer: coarse)').matches;
  const low = touch || (navigator.deviceMemory || 8) <= 4;
  const Q = touch ? 0.5 : low ? 0.62 : 1;
  const canvas = sourceCanvas.cloneNode(false);
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: !touch, powerPreference: 'high-performance' });
  renderer.setPixelRatio(1);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = touch ? THREE.PCFShadowMap : THREE.PCFSoftShadowMap;
  renderer.shadowMap.autoUpdate = false;
  const maxAniso = Math.min(touch ? 4 : 8, renderer.capabilities.getMaxAnisotropy());
  const yieldFrame = () => new Promise(r => setTimeout(r, 0));

  const scene = new THREE.Scene();
  const horizon = new THREE.Color(0xe6d2ae), zenith = new THREE.Color(0x6f9fd4);
  scene.fog = new THREE.Fog(horizon, 70, 320);

  const tile = buildStoneTile();
  await yieldFrame();
  const tex = (cv, srgb, repeat) => {
    const t = new THREE.CanvasTexture(cv);
    if (srgb) t.colorSpace = THREE.SRGBColorSpace;
    t.anisotropy = maxAniso;
    if (repeat) { t.wrapS = t.wrapT = THREE.RepeatWrapping; }
    return t;
  };
  // Genel taş karosu (duvar ve zemin)
  const tileFace = reliefFace(tile, 2, 2, TILE_PPM * 0.5, null, { seed: 0 });
  const stoneMap = tex(tileFace.color, true, true), stoneNormal = tex(tileFace.normal, false, true);
  const faceMaterial = (wm, hm, ppm, draw, opts = {}) => {
    const f = reliefFace(tile, wm, hm, ppm * Q, draw, opts);
    return new THREE.MeshStandardMaterial({ map: tex(f.color, true), normalMap: tex(f.normal, false), roughness: 0.93, metalness: 0 });
  };
  const hiddenMat = new THREE.MeshStandardMaterial({ color: 0xbfae8c, roughness: 1 });

  // ---- yerleşim ölçüleri (m) ----
  const A = 8.2, B = 9.8, WALL_T = 1.15, WALL_H = 2.3, BENCH_D = 0.62, BENCH_H = 0.5;
  const ell = (t, off = 0) => new THREE.Vector2((A + off) * Math.sin(t), (B + off) * Math.cos(t));
  const pillarBoxes = [], pickables = [], obstacles = [];
  const anchors = {};

  function tPillar({ id, x, z, rot, T, L, Hs, HL, HH, HT, base = 0, art = {}, ppm = 110, frontOffset = 0, soil = 0 }) {
    const g = new THREE.Group();
    g.position.set(x, base, z); g.rotation.y = rot;
    const seed = id.length * 7 + x * 3 + z;
    const plainPPM = 56;
    const pick = (fn, ...a) => (fn ? fn(...a) : null);
    const broadDraw = pick(art.broad, L, Hs), broadDraw2 = pick(art.broad2, L, Hs);
    const shaftMats = [
      faceMaterial(L, Hs, broadDraw ? ppm : plainPPM, broadDraw, { seed: seed + 1, soil }),
      faceMaterial(L, Hs, broadDraw2 ? ppm : plainPPM, broadDraw2, { seed: seed + 2, mirror: true, soil }),
      hiddenMat, hiddenMat,
      faceMaterial(T, Hs, art.front ? ppm : plainPPM, pick(art.front, T, Hs), { seed: seed + 3, soil }),
      faceMaterial(T, Hs, art.back ? ppm : plainPPM, pick(art.back, T, Hs), { seed: seed + 4, soil })
    ];
    const shaft = new THREE.Mesh(new THREE.BoxGeometry(T, Hs, L), shaftMats);
    shaft.position.y = Hs / 2;
    const headDraw = pick(art.head, HL, HH);
    const headMats = [
      faceMaterial(HL, HH, headDraw ? ppm : plainPPM, headDraw, { seed: seed + 5 }),
      faceMaterial(HL, HH, plainPPM, null, { seed: seed + 6 }),
      faceMaterial(HT, HL, plainPPM, null, { seed: seed + 7 }),
      faceMaterial(HT, HL, plainPPM, null, { seed: seed + 10 }),
      faceMaterial(HT, HH, plainPPM, null, { seed: seed + 8 }),
      faceMaterial(HT, HH, plainPPM, null, { seed: seed + 9 })
    ];
    const head = new THREE.Mesh(new THREE.BoxGeometry(HT, HH, HL), headMats);
    head.position.set(0, Hs + HH / 2, frontOffset);
    for (const m of [shaft, head]) { m.castShadow = m.receiveShadow = true; g.add(m); pickables.push(m); }
    g.userData = { id, T, L, Hs, HL, HH };
    pillarBoxes.push({ x, z, rot, T, L });
    scene.add(g);
    return g;
  }

  // Merkez dikilitaşları (P18 doğu, P31 batı) — ön yüzleri güneye (+z) bakar.
  const CT = 0.4, CL = 1.25, CHs = 4.4, PED_H = 0.36;
  const pedestalArt = (wm, hm) => d => { const n = Math.max(3, Math.round(wm / 0.38)); for (let k = 0; k < n; k++) M.duck(d, (k + 0.5) * wm / n, hm * 0.6, Math.min(0.22, wm / n * 0.6), false); };
  for (const [id, px] of [['P18', 1.75], ['P31', -1.75]]) {
    const PW = 1.05, PL = 2.15;
    const ducks = id === 'P18';
    const pedMats = [
      faceMaterial(PL, PED_H, ducks ? 150 : 56, ducks ? pedestalArt(PL, PED_H) : null, { seed: px * 5 }),
      faceMaterial(PL, PED_H, ducks ? 150 : 56, ducks ? pedestalArt(PL, PED_H) : null, { seed: px * 6, mirror: true }),
      faceMaterial(PW, PL, 56, null, { seed: px * 7 }), hiddenMat,
      faceMaterial(PW, PED_H, ducks ? 150 : 56, ducks ? pedestalArt(PW, PED_H) : null, { seed: px * 8 }),
      faceMaterial(PW, PED_H, 56, null, { seed: px * 9 })
    ];
    const ped = new THREE.Mesh(new THREE.BoxGeometry(PW, PED_H, PL), pedMats);
    ped.position.set(px, PED_H / 2, 0.1); ped.castShadow = ped.receiveShadow = true;
    scene.add(ped); pickables.push(ped);
    obstacles.push({ x: px, z: 0.1, hx: PW / 2 + 0.35, hz: PL / 2 + 0.35 });
    tPillar({
      id, x: px, z: 0, rot: 0, T: CT, L: CL, Hs: CHs, HL: 1.95, HH: 0.95, HT: 0.44, base: PED_H, frontOffset: 0.22, ppm: 170,
      art: { broad: (L, Hs) => centralBroad(id, L, Hs), broad2: (L, Hs) => centralBroad(id, L, Hs), front: (T, Hs) => centralFront(id, T, Hs) }
    });
    anchors[id] = { p: new THREE.Vector3(px, PED_H + 1.0, CL / 2 + 0.02), stand: new THREE.Vector3(px * 0.7, 0, 4.8) };
    await yieldFrame();
  }
  anchors.P18ped = { p: new THREE.Vector3(1.75, PED_H * 0.6, 1.2), stand: new THREE.Vector3(2.4, 0, 3.4), look: new THREE.Vector3(1.75, 0.2, 1.2) };
  anchors.P18.look = new THREE.Vector3(1.75, 2.4, 0.6);
  anchors.P31.look = new THREE.Vector3(-1.75, 2.4, 0.6);

  // Çevre dikilitaşları — duvara gömülü, ön yüz merkeze bakar.
  const order = ['P30', 'P21', 'P20', 'P19', 'P41', 'P40', 'P39', 'P38', 'P43', 'P33', 'P32', 'P22'];
  for (let k = 0; k < order.length; k++) {
    const id = order[k];
    const t = Math.PI * 0.62 + k * (Math.PI * 2 / order.length);
    const big = id === 'P43';
    const L = big ? 1.15 : 0.88, T = big ? 0.36 : 0.32, Hs = big ? 3.3 : 3.0;
    const pos = ell(t, -0.15 + L / 2 - 0.45);
    const rot = Math.atan2(-pos.x, -pos.y);
    tPillar({ id, x: pos.x, z: pos.y, rot, T, L, Hs, HL: big ? 1.6 : 1.32, HH: big ? 0.78 : 0.68, HT: T + 0.04, frontOffset: 0.16, ppm: big ? 170 : 115, art: perimeterArt[id] || {} });
    const fwd = new THREE.Vector3(Math.sin(rot), 0, Math.cos(rot)), side = new THREE.Vector3(Math.cos(rot), 0, -Math.sin(rot));
    const face = new THREE.Vector3(pos.x, 0, pos.y).addScaledVector(side, T / 2 + 0.02).addScaledVector(fwd, L / 2 - 0.35);
    anchors[id] = { p: face.clone().setY(big ? 1.6 : 1.7), look: face.clone().setY(1.5), stand: new THREE.Vector3(pos.x, 0, pos.y).addScaledVector(fwd, 1.15).addScaledVector(side, 2.5) };
    if (k % 3 === 2) await yieldFrame();
  }

  // ---- duvar ve sekiler: tek tek kuru taş örgü ----
  function stoneGeometry(seed) {
    const g = new THREE.BoxGeometry(1, 1, 1, 3, 2, 3), p = g.attributes.position, v = new THREE.Vector3();
    for (let i = 0; i < p.count; i++) {
      v.fromBufferAttribute(p, i);
      const n = hash2(Math.round(v.x * 60), Math.round(v.y * 60) + Math.round(v.z * 60) * 131, seed) - 0.5;
      const corner = Math.abs(v.x) * Math.abs(v.y) + Math.abs(v.y) * Math.abs(v.z) + Math.abs(v.x) * Math.abs(v.z);
      v.multiplyScalar(1 - corner * 0.32 + n * 0.16);
      p.setXYZ(i, v.x, v.y, v.z);
    }
    g.computeVertexNormals();
    return g;
  }
  const stoneMat = new THREE.MeshStandardMaterial({ map: stoneMap, normalMap: stoneNormal, roughness: 0.96 });
  const geos = [stoneGeometry(1), stoneGeometry(2), stoneGeometry(3)];
  const stones = [[], [], []];
  const r = rng(2024);
  const inPillar = (x, z, len, y) => pillarBoxes.some(pb => {
    if (Math.abs(pb.x) < 3 && Math.abs(pb.z) < 2) return false;
    const dx = x - pb.x, dz = z - pb.z, c = Math.cos(pb.rot), s = Math.sin(pb.rot);
    const lx = dx * c - dz * s, lz = dx * s + dz * c;
    return Math.abs(lx) < pb.T / 2 + len * 0.28 && Math.abs(lz) < pb.L / 2 + 0.25;
  });
  function ring(off, depth, y0, courses, ch, lenMin, lenMax, skipPillars) {
    const steps = 2400, pts = [];
    let acc = 0, prev = ell(0, off);
    for (let i = 0; i <= steps; i++) { const t = i / steps * Math.PI * 2, q = ell(t, off); acc += q.distanceTo(prev); prev = q; pts.push([t, acc]); }
    const total = acc;
    const tAt = s => { let lo = 0, hi = steps; while (lo < hi) { const m = (lo + hi) >> 1; if (pts[m][1] < s) lo = m + 1; else hi = m; } return pts[lo][0]; };
    for (let c = 0; c < courses; c++) {
      let s = r() * 0.4;
      while (s < total - 0.2) {
        const len = lenMin + r() * (lenMax - lenMin), t = tAt(s + len / 2), q = ell(t, off + depth / 2 + (r() - 0.5) * 0.05);
        const y = y0 + c * ch + ch / 2;
        s += len + 0.02;
        if (skipPillars && inPillar(q.x, q.y, len, y)) continue;
        const tan = new THREE.Vector2(A * Math.cos(t), -B * Math.sin(t)).normalize();
        stones[(r() * 3) | 0].push({ x: q.x, y, z: q.y, sx: len, sy: ch * (0.85 + r() * 0.3), sz: depth * (0.8 + r() * 0.35), ry: Math.atan2(tan.x, tan.y) - Math.PI / 2 + (r() - 0.5) * 0.08, rz: (r() - 0.5) * 0.1, tone: 0.72 + r() * 0.36 });
      }
    }
  }
  const courseH = 0.23, nC = Math.round(WALL_H / courseH);
  ring(0, 0.38, 0, nC, courseH, 0.28, 0.62, true);
  ring(0.38, 0.4, 0, nC, courseH, 0.35, 0.7, true);
  ring(0.78, 0.38, 0, nC, courseH, 0.3, 0.65, false);
  ring(-BENCH_D, 0.36, 0, 2, BENCH_H / 2, 0.3, 0.55, true);
  ring(-BENCH_D + 0.34, 0.3, 0, 2, BENCH_H / 2, 0.3, 0.55, true);
  const color = new THREE.Color(), mtx = new THREE.Matrix4(), quat = new THREE.Quaternion(), eul = new THREE.Euler();
  geos.forEach((geo, gi) => {
    const list = stones[gi], mesh = new THREE.InstancedMesh(geo, stoneMat, list.length);
    list.forEach((st, i) => {
      quat.setFromEuler(eul.set(0, st.ry, st.rz));
      mtx.compose(new THREE.Vector3(st.x, st.y, st.z), quat, new THREE.Vector3(st.sx, st.sy, st.sz));
      mesh.setMatrixAt(i, mtx);
      mesh.setColorAt(i, color.setRGB(st.tone, st.tone * 0.97, st.tone * 0.92));
    });
    mesh.castShadow = mesh.receiveShadow = true;
    scene.add(mesh);
  });
  // seki üstü düz taş levhalar
  {
    const slabs = [], steps = 64;
    for (let i = 0; i < steps; i++) {
      const t = (i + 0.5) / steps * Math.PI * 2, q = ell(t, -BENCH_D / 2);
      if (inPillar(q.x, q.y, 0.7, BENCH_H)) continue;
      const tan = new THREE.Vector2(A * Math.cos(t), -B * Math.sin(t)).normalize();
      slabs.push({ q, ry: Math.atan2(tan.x, tan.y) - Math.PI / 2, len: 0.75 + r() * 0.2 });
    }
    const mesh = new THREE.InstancedMesh(stoneGeometry(9), stoneMat, slabs.length);
    slabs.forEach((s, i) => {
      quat.setFromEuler(eul.set((r() - 0.5) * 0.03, s.ry + (r() - 0.5) * 0.06, (r() - 0.5) * 0.03));
      mtx.compose(new THREE.Vector3(s.q.x, BENCH_H + 0.04, s.q.y), quat, new THREE.Vector3(s.len, 0.1, BENCH_D + 0.08));
      mesh.setMatrixAt(i, mtx);
      const tone = 0.86 + r() * 0.2; mesh.setColorAt(i, color.setRGB(tone, tone * 0.97, tone * 0.93));
    });
    mesh.castShadow = mesh.receiveShadow = true;
    scene.add(mesh);
  }
  anchors.wall = { p: new THREE.Vector3(-(A - BENCH_D / 2), BENCH_H + 0.15, 2.2), look: new THREE.Vector3(-(A - 0.2), 1.2, 2.2), stand: new THREE.Vector3(-(A - 3.2), 0, 3.2) };
  await yieldFrame();

  // ---- zemin (düzeltilmiş ana kaya) ----
  {
    const shape = new THREE.Shape(); shape.absellipse(0, 0, A + WALL_T, B + WALL_T, 0, Math.PI * 2, false, 0);
    const geo = new THREE.ShapeGeometry(shape, 96);
    const pos = geo.attributes.position, uv = geo.attributes.uv;
    for (let i = 0; i < pos.count; i++) uv.setXY(i, (pos.getX(i) + A + WALL_T) / (2 * (A + WALL_T)), (pos.getY(i) + B + WALL_T) / (2 * (B + WALL_T)));
    const S = Math.round(1024 * (low ? 0.75 : 1)), fc = makeCanvas(S, S), fctx = fc.getContext('2d');
    const img = fctx.createImageData(S, S);
    for (let y = 0; y < S; y++) for (let x = 0; x < S; x++) {
      const tx = (x * 3) % TILE, ty = (y * 3) % TILE, ti = ty * TILE + tx;
      const big = fbm(x / S * 6, y / S * 6, 41, 4), crack = Math.abs(fbm(x / S * 22, y / S * 22, 53, 4) - 0.5);
      const l = (0.86 + big * 0.22) * (crack < 0.0045 ? 0.82 + crack * 30 : 1);
      const i = (y * S + x) * 4;
      img.data[i] = tile.C[ti * 3] * l * 0.98; img.data[i + 1] = tile.C[ti * 3 + 1] * l * 0.95; img.data[i + 2] = tile.C[ti * 3 + 2] * l * 0.9; img.data[i + 3] = 255;
    }
    fctx.putImageData(img, 0, 0);
    const nrm = stoneNormal.clone(); nrm.repeat.set((A + WALL_T), (B + WALL_T)); nrm.needsUpdate = true;
    const floor = new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ map: tex(fc, true), normalMap: nrm, roughness: 0.9 }));
    floor.rotation.x = -Math.PI / 2; floor.receiveShadow = true;
    floor.userData.floor = true;
    scene.add(floor); pickables.push(floor);
  }
  // Kabartmalı taş levha (P18'in kuzeyi): kopmuş baş, akbaba ve sırtlan benzeri hayvan.
  {
    const SW = 2.1, SD = 1.25, SH = 0.24;
    const slabArt = d => { M.head(d, SW * 0.5, SD * 0.5, 0.42); M.vulture(d, SW * 0.2, SD * 0.55, 0.32, false); M.hyena(d, SW * 0.78, SD * 0.55, 0.34, true); };
    const mats = [faceMaterial(SD, SH, 56, null, { seed: 81 }), faceMaterial(SD, SH, 56, null, { seed: 82 }), faceMaterial(SW, SD, 160, slabArt, { seed: 83 }), hiddenMat, faceMaterial(SW, SH, 56, null, { seed: 84 }), faceMaterial(SW, SH, 56, null, { seed: 85 })];
    const slab = new THREE.Mesh(new THREE.BoxGeometry(SW, SH, SD), mats);
    slab.rotation.y = Math.PI / 2 + 0.12;
    slab.position.set(2.0, SH / 2, -2.55);
    slab.castShadow = slab.receiveShadow = true;
    scene.add(slab); pickables.push(slab);
    obstacles.push({ x: 2.0, z: -2.55, hx: SD / 2 + 0.35, hz: SW / 2 + 0.35 });
    anchors.slab = { p: new THREE.Vector3(2.0, SH + 0.05, -2.55), look: new THREE.Vector3(2.0, 0.2, -2.55), stand: new THREE.Vector3(0, 0, -1.6) };
  }
  // dağınık moloz
  {
    const list = [];
    for (let i = 0; i < 60; i++) {
      const t = r() * Math.PI * 2, q = ell(t, -BENCH_D - 0.15 - r() * 0.5);
      if (inPillar(q.x, q.y, 0.3, 0)) continue;
      list.push(q);
    }
    const mesh = new THREE.InstancedMesh(stoneGeometry(12), stoneMat, list.length);
    list.forEach((q, i) => {
      const s = 0.12 + r() * 0.22;
      quat.setFromEuler(eul.set(r() * 3, r() * 3, r() * 3));
      mtx.compose(new THREE.Vector3(q.x, s * 0.3, q.y), quat, new THREE.Vector3(s, s * 0.7, s * 0.9));
      mesh.setMatrixAt(i, mtx);
      const tone = 0.7 + r() * 0.3; mesh.setColorAt(i, color.setRGB(tone, tone * 0.96, tone * 0.9));
    });
    mesh.castShadow = mesh.receiveShadow = true;
    scene.add(mesh);
  }
  anchors.D = { p: new THREE.Vector3(0, 0.12, 3.2), look: new THREE.Vector3(0, 2.8, 0), stand: new THREE.Vector3(0, 0, 7.4) };
  await yieldFrame();

  // ---- çevre arazisi (Germuş sırtları, kuru bozkır) ----
  {
    const SIZE = 340, SEG = touch ? 110 : low ? 170 : 240;
    const terrainY = (x, z) => {
      if (Math.hypot(x / (A + WALL_T + 0.15), z / (B + WALL_T + 0.15)) < 1) return -0.4;
      const dist = Math.hypot(x, z), far = Math.max(0, dist - 35);
      return WALL_H + 0.05 + (fbm(x * 0.05, z * 0.05, 7, 4) - 0.5) * Math.min(1.2, 0.2 + dist * 0.03) + far * 0.06 + Math.pow(far / 60, 2) * 5 * fbm(x * 0.012, z * 0.012, 3, 3) - Math.max(0, (z - 40)) * 0.02;
    };
    const geo = new THREE.PlaneGeometry(SIZE, SIZE, SEG, SEG); geo.rotateX(-Math.PI / 2);
    const p = geo.attributes.position, cols = new Float32Array(p.count * 3);
    for (let i = 0; i < p.count; i++) {
      const x = p.getX(i), z = p.getZ(i);
      p.setY(i, terrainY(x, z));
      const n = fbm(x * 0.09, z * 0.09, 19, 4), dry = fbm(x * 0.02, z * 0.02, 23, 3);
      const g = n * 0.6 + dry * 0.4;
      color.setRGB(0.6 + g * 0.18, 0.5 + g * 0.14 + (dry > 0.55 ? 0.03 : 0), 0.34 + g * 0.06);
      cols[i * 3] = color.r; cols[i * 3 + 1] = color.g; cols[i * 3 + 2] = color.b;
    }
    geo.setAttribute('color', new THREE.BufferAttribute(cols, 3));
    geo.computeVertexNormals();
    const terrain = new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 1 }));
    terrain.receiveShadow = true;
    scene.add(terrain);
    // duvar üstü toprak dolgu
    const cap = new THREE.Shape(); cap.absellipse(0, 0, A + WALL_T + 0.5, B + WALL_T + 0.5, 0, Math.PI * 2, false, 0);
    const hole = new THREE.Path(); hole.absellipse(0, 0, A + 0.95, B + 0.95, 0, Math.PI * 2, true, 0); cap.holes.push(hole);
    const capMesh = new THREE.Mesh(new THREE.ShapeGeometry(cap, 96), new THREE.MeshStandardMaterial({ color: 0xab9470, roughness: 1 }));
    capMesh.rotation.x = -Math.PI / 2; capMesh.position.y = WALL_H + 0.02; capMesh.receiveShadow = true;
    scene.add(capMesh);
    // bozkır otları ve antep fıstığı/badem ağaçları
    const tuftGeo = new THREE.IcosahedronGeometry(0.32, 0); tuftGeo.scale(1, 0.55, 1); tuftGeo.translate(0, 0.1, 0);
    const tufts = new THREE.InstancedMesh(tuftGeo, new THREE.MeshStandardMaterial({ color: 0x8f8a55, roughness: 1, flatShading: true }), touch ? 320 : low ? 500 : 1100);
    const heightAt = terrainY;
    for (let i = 0; i < tufts.count; i++) {
      let x, z;
      do { const a = r() * Math.PI * 2, d = 12 + Math.pow(r(), 1.6) * 60; x = Math.sin(a) * d; z = Math.cos(a) * d; } while (Math.hypot(x / (A + 2), z / (B + 2)) < 1);
      const s = 0.5 + r() * 0.9;
      quat.setFromEuler(eul.set(0, r() * 6, 0));
      mtx.compose(new THREE.Vector3(x, heightAt(x, z) - 0.05, z), quat, new THREE.Vector3(s, s * (0.6 + r() * 0.5), s * (0.8 + r() * 0.4)));
      tufts.setMatrixAt(i, mtx);
      const tone = 0.75 + r() * 0.4, dry = r(); tufts.setColorAt(i, color.setRGB(tone * (0.9 + dry * 0.25), tone * (0.95 + dry * 0.05), tone * (0.7 + dry * 0.1)));
    }
    tufts.receiveShadow = true; scene.add(tufts);
    const trunkGeo = new THREE.CylinderGeometry(0.12, 0.2, 1.6, 6); trunkGeo.translate(0, 0.8, 0);
    const crownGeo = new THREE.IcosahedronGeometry(1.6, 1);
    { const cp = crownGeo.attributes.position, v = new THREE.Vector3(); for (let i = 0; i < cp.count; i++) { v.fromBufferAttribute(cp, i); v.multiplyScalar(0.85 + hash2(Math.round(v.x * 9), Math.round(v.y * 9) + Math.round(v.z * 9) * 31, 4) * 0.3); v.y *= 0.62; cp.setXYZ(i, v.x, v.y + 2.3, v.z); } crownGeo.computeVertexNormals(); }
    const NT = touch ? 18 : 34, trunks = new THREE.InstancedMesh(trunkGeo, new THREE.MeshStandardMaterial({ color: 0x5b4632, roughness: 1 }), NT);
    const crowns = new THREE.InstancedMesh(crownGeo, new THREE.MeshStandardMaterial({ color: 0x6c7344, roughness: 1, flatShading: true }), NT);
    for (let i = 0; i < NT; i++) {
      const a = r() * Math.PI * 2, d = 24 + r() * 90, x = Math.sin(a) * d, z = Math.cos(a) * d, s = 0.8 + r() * 0.7;
      quat.setFromEuler(eul.set(0, r() * 6, 0));
      mtx.compose(new THREE.Vector3(x, heightAt(x, z) - 0.1, z), quat, new THREE.Vector3(s, s, s));
      trunks.setMatrixAt(i, mtx); crowns.setMatrixAt(i, mtx);
      const tone = 0.85 + r() * 0.3; crowns.setColorAt(i, color.setRGB(tone, tone, tone * 0.9));
    }
    trunks.castShadow = crowns.castShadow = true;
    scene.add(trunks, crowns);
  }

  // ---- gökyüzü ve ışık ----
  const sunDir = new THREE.Vector3(-0.62, 0.62, 0.48).normalize();
  {
    const sky = new THREE.Mesh(new THREE.SphereGeometry(480, 32, 16), new THREE.ShaderMaterial({
      side: THREE.BackSide, depthWrite: false, fog: false,
      uniforms: { horizon: { value: horizon }, zenith: { value: zenith }, sun: { value: sunDir } },
      vertexShader: 'varying vec3 vDir; void main(){ vDir = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0); }',
      fragmentShader: `uniform vec3 horizon; uniform vec3 zenith; uniform vec3 sun; varying vec3 vDir;
        void main(){ vec3 d = normalize(vDir); float t = clamp(d.y,0.0,1.0);
          vec3 col = mix(horizon, zenith, pow(t,0.55));
          if(d.y<0.0) col = mix(horizon, vec3(0.62,0.52,0.4), clamp(-d.y*4.0,0.0,1.0));
          float s = max(dot(d,normalize(sun)),0.0);
          col += vec3(1.0,0.86,0.6) * (pow(s,900.0)*2.5 + pow(s,12.0)*0.18);
          gl_FragColor = vec4(col,1.0);
          #include <tonemapping_fragment>
          #include <colorspace_fragment>
        }`
    }));
    sky.renderOrder = -1; sky.frustumCulled = false;
    scene.add(sky);
    scene.userData.sky = sky;
  }
  scene.add(new THREE.HemisphereLight(0xc7dbf2, 0x8a6c48, 0.95));
  const sunLight = new THREE.DirectionalLight(0xffe3bd, 2.9);
  sunLight.position.copy(sunDir).multiplyScalar(40);
  sunLight.castShadow = true;
  sunLight.shadow.mapSize.set(low ? 1024 : 2048, low ? 1024 : 2048);
  Object.assign(sunLight.shadow.camera, { left: -14, right: 14, top: 14, bottom: -14, near: 5, far: 90 });
  sunLight.shadow.bias = -0.0004; sunLight.shadow.normalBias = 0.035;
  scene.add(sunLight, sunLight.target);
  renderer.shadowMap.needsUpdate = true;

  // ---- kamera: yörünge ve içeride yürüme ----
  const camera = new THREE.PerspectiveCamera(50, 1, 0.05, 900);
  const target = new THREE.Vector3(0, 1.4, 0);
  let mode = 'orbit';
  const walkPos = new THREE.Vector2(0, 7.4);
  let tween = null;
  const EYE = 1.62, WA = A - BENCH_D - 0.38, WB = B - BENCH_D - 0.38;
  function resolve(v) {
    const e = Math.hypot(v.x / WA, v.y / WB);
    if (e > 1) v.multiplyScalar(1 / e);
    for (const o of obstacles) {
      const dx = v.x - o.x, dz = v.y - o.z;
      if (Math.abs(dx) < o.hx && Math.abs(dz) < o.hz) {
        const px = o.hx - Math.abs(dx), pz = o.hz - Math.abs(dz);
        if (px < pz) v.x = o.x + Math.sign(dx || 1) * o.hx; else v.y = o.z + Math.sign(dz || 1) * o.hz;
      }
    }
    return v;
  }
  function startTween(to) {
    const end = resolve(to.clone());
    const dist = end.distanceTo(walkPos);
    if (dist < 0.05) return;
    tween = { from: walkPos.clone(), to: end, t0: performance.now(), dur: Math.min(3200, 380 + dist * 420) };
  }
  function lonLatToward(from, look) {
    const dx = look.x - from.x, dy = look.y - EYE, dz = look.z - from.y;
    const psi = Math.atan2(dx, dz);
    return { lon: Math.PI - psi, lat: Math.atan2(dy, Math.hypot(dx, dz)) };
  }
  const raycaster = new THREE.Raycaster(), ndc = new THREE.Vector2(), tmp = new THREE.Vector3();
  // Street View tarzı yön okları ve zemin imleci (yalnızca yürüme modunda).
  const floorMesh = pickables.find(m => m.userData.floor);
  const navMat = (color, opacity) => new THREE.MeshBasicMaterial({ color, transparent: true, opacity, depthWrite: false, toneMapped: false, side: THREE.DoubleSide, polygonOffset: true, polygonOffsetFactor: -2 });
  const chevron = new THREE.Shape();
  [[-0.34, -0.12], [0, 0.2], [0.34, -0.12], [0.22, -0.24], [0, -0.04], [-0.22, -0.24]].forEach(([x, y], i) => (i ? chevron.lineTo(x, y) : chevron.moveTo(x, y)));
  const chevronGeo = new THREE.ShapeGeometry(chevron); chevronGeo.rotateX(-Math.PI / 2);
  const hitGeo = new THREE.CircleGeometry(0.55, 20); hitGeo.rotateX(-Math.PI / 2);
  const hitMat = new THREE.MeshBasicMaterial({ visible: false });
  const arrows = [0, 1, 2, 3].map(k => {
    const g = new THREE.Group();
    const shade = new THREE.Mesh(chevronGeo, navMat(0x000000, 0.28)); shade.scale.setScalar(1.18); shade.position.y = -0.002; shade.renderOrder = 5;
    const arrow = new THREE.Mesh(chevronGeo, navMat(0xffffff, 0.95)); arrow.renderOrder = 6;
    const hit = new THREE.Mesh(hitGeo, hitMat); hit.userData.arrow = k;
    g.add(shade, arrow, hit); g.renderOrder = 5; g.visible = false;
    scene.add(g);
    return { g, arrow, hit, dir: new THREE.Vector2(), ok: false };
  });
  const cursor = new THREE.Group();
  {
    const ring = new THREE.RingGeometry(0.24, 0.31, 40); ring.rotateX(-Math.PI / 2);
    const dot = new THREE.CircleGeometry(0.24, 40); dot.rotateX(-Math.PI / 2);
    cursor.add(new THREE.Mesh(ring, navMat(0xffffff, 0.9)), new THREE.Mesh(dot, navMat(0xffffff, 0.22)));
    cursor.visible = false; cursor.renderOrder = 5;
    scene.add(cursor);
  }
  let hoverArrow = -1;
  function placeArrows(lon) {
    const on = mode === 'walk' && !tween;
    const psi = Math.PI - lon;
    arrows.forEach((a, k) => {
      const ang = psi - k * Math.PI / 2;
      a.dir.set(Math.sin(ang), Math.cos(ang));
      const probe = resolve(new THREE.Vector2(walkPos.x + a.dir.x * 2.8, walkPos.y + a.dir.y * 2.8));
      a.ok = on && probe.distanceTo(walkPos) > 1.0;
      a.g.visible = a.ok;
      if (!a.ok) return;
      a.g.position.set(walkPos.x + a.dir.x * 2.8, 0.02, walkPos.y + a.dir.y * 2.8);
      a.g.rotation.y = ang + Math.PI;
      a.arrow.scale.setScalar(hoverArrow === k ? 1.2 : 1);
    });
    if (!on) cursor.visible = false;
  }
  function pick(x, y, w, h) {
    ndc.set(x / w * 2 - 1, -(y / h) * 2 + 1);
    raycaster.setFromCamera(ndc, camera);
    const hit = raycaster.intersectObjects(arrows.filter(a => a.ok).map(a => a.hit), false)[0];
    return hit ? hit.object.userData.arrow : -1;
  }
  let width = 0, height = 0;
  sourceCanvas.replaceWith(canvas);

  const api = {
    canvas,
    draw(w, h, rr, sl, cl, sp, cp, moving, zoom = 1) {
      if (width !== w || height !== h) { width = w; height = h; renderer.setSize(w, h, false); }
      camera.aspect = w / h;
      const lon = Math.atan2(sl, cl), lat = Math.atan2(sp, cp);
      if (mode === 'orbit') {
        const e = Math.min(1.45, Math.max(0.06, lat)), dist = (w / h < 0.9 ? 30 : 24) / zoom;
        camera.fov = 50;
        camera.position.set(Math.sin(lon) * Math.cos(e), Math.sin(e), Math.cos(lon) * Math.cos(e)).multiplyScalar(dist).add(target);
        camera.position.y = Math.max(camera.position.y, WALL_H + 1.2);
        camera.lookAt(target);
      } else {
        if (tween) {
          const k = Math.min(1, (performance.now() - tween.t0) / tween.dur), s = k < 0.5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2;
          walkPos.lerpVectors(tween.from, tween.to, s);
          if (k >= 1) tween = null;
        }
        const psi = Math.PI - lon, th = Math.max(-1.25, Math.min(1.25, lat));
        camera.fov = Math.max(22, 72 / zoom);
        camera.position.set(walkPos.x, EYE + Math.sin(performance.now() / 260) * (tween ? 0.012 : 0), walkPos.y);
        camera.lookAt(tmp.set(walkPos.x + Math.sin(psi) * Math.cos(th), EYE + Math.sin(th), walkPos.y + Math.cos(psi) * Math.cos(th)));
      }
      placeArrows(lon);
      camera.updateProjectionMatrix();
      camera.updateMatrixWorld();
      scene.userData.sky.position.copy(camera.position);
      renderer.render(scene, camera);
    },
    animating: () => !!tween,
    mode: () => mode,
    setMode(next) {
      mode = next === 'walk' ? 'walk' : 'orbit'; tween = null;
      if (mode === 'walk') { walkPos.set(0, 7.4); return { lon: 0, lat: -0.16 }; }
      return { lon: 0, lat: 0.55 };
    },
    project(key, w, h) {
      const a = anchors[key]; if (!a) return null;
      tmp.copy(a.p).project(camera);
      if (tmp.z > 1 || tmp.z < -1) return null;
      if (mode === 'walk' && a.p.distanceTo(camera.position) < 0.9) return null;
      return { x: (tmp.x + 1) / 2 * w, y: (1 - tmp.y) / 2 * h };
    },
    hover(x, y, w, h) {
      if (mode !== 'walk' || tween || x === null) { const changed = cursor.visible || hoverArrow !== -1; cursor.visible = false; hoverArrow = -1; return changed; }
      const k = pick(x, y, w, h);
      if (k !== -1) { const changed = hoverArrow !== k || cursor.visible; hoverArrow = k; cursor.visible = false; return changed; }
      hoverArrow = -1;
      const hit = floorMesh && raycaster.intersectObject(floorMesh, false)[0];
      if (!hit || hit.distance > 25) { const changed = cursor.visible; cursor.visible = false; return changed; }
      const p = resolve(new THREE.Vector2(hit.point.x, hit.point.z));
      cursor.position.set(p.x, 0.02, p.y);
      cursor.visible = true;
      return true;
    },
    walkTo(x, y, w, h) {
      if (mode !== 'walk') return false;
      const k = pick(x, y, w, h);
      if (k !== -1) {
        const a = arrows[k];
        startTween(new THREE.Vector2(walkPos.x + a.dir.x * 2.8, walkPos.y + a.dir.y * 2.8));
        cursor.visible = false; hoverArrow = -1;
        return true;
      }
      cursor.visible = false;
      const hit = raycaster.intersectObjects(pickables, false)[0];
      if (!hit || hit.distance > 40) return false;
      const to = new THREE.Vector2(hit.point.x, hit.point.z);
      if (!hit.object.userData.floor && hit.face) {
        const n = hit.face.normal.clone().transformDirection(hit.object.matrixWorld); n.y = 0;
        if (n.lengthSq() > 0.01) { n.normalize(); to.x += n.x * 1.3; to.y += n.z * 1.3; }
      }
      startTween(to);
      return true;
    },
    step(forward, strafe, lon) {
      if (mode !== 'walk') return;
      const psi = Math.PI - lon;
      const v = new THREE.Vector2(walkPos.x + Math.sin(psi) * forward - Math.cos(psi) * strafe, walkPos.y + Math.cos(psi) * forward + Math.sin(psi) * strafe);
      tween = null; walkPos.copy(resolve(v));
    },
    focus(key) {
      const a = anchors[key]; if (!a) return null;
      const look = a.look || a.p;
      if (mode === 'orbit') return { lon: Math.atan2(look.x, look.z) };
      const stand = resolve(new THREE.Vector2(a.stand.x, a.stand.z));
      startTween(stand);
      return lonLatToward(stand, look);
    }
  };
  api.draw(64, 64, 22, 0, 1, Math.sin(0.55), Math.cos(0.55), false, 1);
  return api;
}
