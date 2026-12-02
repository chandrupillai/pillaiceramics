<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pillai Ceramics – Bathroom 3D Visualizer</title>
<style>
:root{--ink:#12313a;--brass:#c0903f;--bg:#eef1f0;--line:#d3dad8;--mute:#5f7077}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:#1d2b30}
.app{display:grid;grid-template-columns:390px 1fr;height:100vh}
.side{background:#fff;border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0;overflow:auto}
.head{background:var(--ink);color:#fff;padding:15px 20px;border-bottom:3px solid var(--brass);display:flex;align-items:center;justify-content:space-between;gap:10px}
.head h1{margin:0;font-size:17px}.head p{margin:3px 0 0;font-size:12px;color:#9db0b6}
.back-link{color:#fff;text-decoration:none;font-size:12px;border:1px solid rgba(255,255,255,.28);padding:6px 10px;border-radius:6px;white-space:nowrap}
.back-link:hover{background:rgba(255,255,255,.1)}
.sec{padding:12px 20px;border-bottom:1px solid var(--line)}
.sec label{display:block;font-size:12px;font-weight:600;color:var(--mute);margin-bottom:6px}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{border:1px solid var(--line);background:#fff;border-radius:16px;padding:5px 11px;font-size:12px;cursor:pointer}
.chip.on{background:var(--ink);color:#fff;border-color:var(--ink)}
select,input[type=number]{width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:6px;font-size:13px;background:#fff}
.grid4{display:grid;grid-template-columns:1fr;gap:9px}
.slot-row label{margin-bottom:4px;color:#1d2b30;font-size:11.5px}
.row{display:flex;gap:10px;align-items:center}
input[type=range]{width:100%;accent-color:var(--brass)}
.sum{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.sum div{background:#f4f6f5;border-radius:6px;padding:8px}
.sum small{display:block;font-size:11px;color:var(--mute)}.sum strong{font-size:16px}
.stage{position:relative;min-width:0}
#stage{position:absolute;inset:0}
.bar{position:absolute;left:16px;top:16px;right:16px;display:flex;justify-content:space-between;gap:10px;pointer-events:none;flex-wrap:wrap}
.bar>*{pointer-events:auto}
.pill{background:rgba(255,255,255,.94);border:1px solid var(--line);border-radius:8px;padding:8px 12px;font-size:12.5px;max-width:640px}
.btns{display:flex;gap:8px;flex-wrap:wrap}
.btn{background:var(--ink);color:#fff;border:0;border-radius:8px;padding:8px 13px;font-size:12.5px;cursor:pointer}
.btn.alt{background:#fff;color:var(--ink);border:1px solid var(--line)}
button:focus-visible,select:focus-visible,input:focus-visible{outline:2px solid var(--brass);outline-offset:2px}
@@media(max-width:860px){.app{grid-template-columns:1fr;grid-template-rows:52vh auto;height:auto}.stage{order:-1;height:52vh}.side{border-right:0}}
.slot{margin-bottom:12px}
.slot-grid{display:grid;grid-template-columns:1fr 88px auto;gap:8px;align-items:center}
.unit{font-size:11.5px;color:var(--mute)}
select:disabled{background:#f1f3f2;color:#8b979c;cursor:not-allowed}
.calc{width:100%;border-collapse:collapse;font-size:12px}
.calc th{text-align:left;color:var(--mute);font-weight:600;padding:4px 0}
.calc td{padding:6px 0;border-top:1px solid var(--line)}
.calc td:not(:first-child),.calc th:not(:first-child){text-align:right}
.calc tr.tot td{font-weight:700}
.legend{position:absolute;left:16px;bottom:16px;display:flex;gap:8px;flex-wrap:wrap;max-width:calc(100% - 32px)}
.lg{display:flex;gap:8px;align-items:center;background:rgba(255,255,255,.94);border:1px solid var(--line);border-radius:8px;padding:6px 12px 6px 6px;font-size:11.5px}
.lg img,.lg i{width:40px;height:40px;border-radius:4px;object-fit:cover;display:block}
.lg b{display:block;font-size:12px}.lg span{color:var(--mute)}
#imgMsg{white-space:pre-wrap}
</style>
</head>
<body>
@php
    $cats = collect($categories ?? [])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values();
    $szs  = collect($sizes ?? [])->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values();
    $defaultCatId = $defaultCategory->id ?? ($cats->first()['id'] ?? null);
    $resolvedDataUrl = $dataUrl ?? route('admin.bathroom-visualizer.tiles');
@endphp

<div class="app">
  <aside class="side">
    <div class="head">
      <div>
        <h1>Pillai Ceramics</h1>
        <p>Bathroom 3D visualizer</p>
      </div>
      <a href="{{ route('admin.tile-products.index') }}" class="back-link">Products</a>
    </div>

    <div class="sec">
      <label for="size">1. Tile size</label>
      <select id="size">
        <option value="">-- Select size --</option>
        @foreach($szs as $sz)<option value="{{ $sz['id'] }}">{{ $sz['name'] }}</option>@endforeach
      </select>
    </div>

    <div class="sec">
      <label>2. Tile and square feet for each type</label>
      <div id="slots"></div>
      <div id="statusMsg" style="margin-top:4px;font-size:11.5px;color:var(--mute)"></div>
      <div id="imgMsg" style="font-size:11px;color:#a33;word-break:break-all"></div>
    </div>

    <div class="sec"><div id="calc"></div></div>
  </aside>

  <main class="stage">
    <div id="stage"></div>
    <div class="bar">
      <div class="pill" id="info">Empty bathroom — select Light, HL, Dark or Flooring tiles</div>
      <div class="btns">
        <button type="button" class="btn alt" id="bClear">Clear all</button>
        <button type="button" class="btn alt" id="bGrout">Grout: on</button>
        <button type="button" class="btn alt" id="bRot">Auto-rotate: on</button>
        <button type="button" class="btn" id="bPlay">Replay</button>
      </div>
    </div>
    <div class="legend" id="legend"></div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
<script>
const CATS = @json($cats);
const DEFAULT_CAT_ID = @json($defaultCatId);
const URL_DATA = @json($resolvedDataUrl);
const ORIGIN = window.location.origin;

const SLOTS = [
  { key: 'light', label: 'Light (L)',        short: 'L',    fb: '#e8e5de', ph: 'e.g. 50'  },
  { key: 'hl',    label: 'High light (HL)',  short: 'HL',   fb: '#c0903f', ph: 'e.g. 100' },
  { key: 'dark',  label: 'Dark (D)',         short: 'D',    fb: '#6c757d', ph: 'e.g. 30'  },
  { key: 'matt',  label: 'Floor (Matt)',     short: 'Matt', fb: '#9d663b', ph: 'e.g. 150' },
];
let LISTS = { light: [], hl: [], dark: [], matt: [] };
let picks = { light: null, hl: null, dark: null, matt: null };
let areas = { light: 0, hl: 0, dark: 0, matt: 0 };
let size = '';
let grout = true;
let t0 = performance.now();
let req = 0;

const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

function parseSize(n){
  const m = String(n || '').match(/\d+(\.\d+)?/g) || [600];
  let a = +m[0], b = +(m[1] || a);
  if (a <= 10 && b <= 10){ a *= 304.8; b *= 304.8; }
  return [Math.max(50, Math.round(a)), Math.max(50, Math.round(b))];
}

function buildImageCandidates(raw){
  if (!raw) return [];
  const s = String(raw).trim().replace(/\\/g, '/');
  if (!s) return [];
  if (/^data:/i.test(s)) return [s];

  let path = s;
  if (/^https?:\/\//i.test(s)) {                       // absolute URL -> try the same host first
    try { path = new URL(s).pathname; } catch (e) { path = ''; }
  }
  const clean     = path.replace(/^\/+/, '').replace(/^(public\/|storage\/app\/public\/|app\/public\/)/, '');
  const noStorage = clean.replace(/^storage\//, '');
  const base      = clean.split('/').pop();

  const list = [];
  if (clean) {
    ['storage/' + noStorage, noStorage, 'storage/images/' + base, 'images/' + base,
     'storage/' + base, 'uploads/' + noStorage, 'storage/uploads/' + noStorage]
      .forEach(p => list.push(`${ORIGIN}/${p}`));
  }
  if (/^https?:\/\//i.test(s)) list.push(s);           // original URL last (needs CORS if another host)
  return [...new Set(list)];
}

const complete = () => !!size && SLOTS.every(s => picks[s.key] && areas[s.key] > 0);

/* Match each dropdown (Light / HL / Dark / Matt) to a DB category by its name */
function classify(n){
  return /high|\bhl\b|highlight/i.test(n) ? 'hl' : /dark/i.test(n) ? 'dark' : /matt|floor/i.test(n) ? 'matt' : /light/i.test(n) ? 'light' : null;
}
function slotCatId(key){ const c = CATS.find(c => classify(c.name) === key); return c ? c.id : null; }

function renderSlots(){
  $('slots').innerHTML = SLOTS.map(s => `
    <div class="slot">
      <label for="sel_${s.key}">${s.label}</label>
      <div class="slot-grid">
        <select id="sel_${s.key}" disabled></select>
        <input type="number" id="ar_${s.key}" min="0" step="1" placeholder="${s.ph}" aria-label="${s.label} square feet">
        <span class="unit">sq ft</span>
      </div>
    </div>`).join('');
  let tmr;
  SLOTS.forEach(s => {
    fillSelect(s.key);
    $('sel_' + s.key).onchange = e => { const i = e.target.value; picks[s.key] = i !== '' ? (LISTS[s.key][+i] || null) : null; refreshAll(); };
    $('ar_' + s.key).oninput = e => { areas[s.key] = Math.max(0, +e.target.value || 0); summary(); clearTimeout(tmr); tmr = setTimeout(build, 350); };
  });
}

function fillSelect(key){
  const el = $('sel_' + key), s = SLOTS.find(x => x.key === key), list = LISTS[key];
  let ph = `-- Select ${s.label} tile --`;
  if (!size) ph = 'Select tile size first';
  else if (!list.length) ph = 'No tiles for this size';
  el.innerHTML = [`<option value="">${esc(ph)}</option>`].concat(
    list.map((p, i) => `<option value="${i}">${esc(p.name)} (${esc(p.size)}${p.finish ? ' · ' + esc(p.finish) : ''})</option>`)
  ).join('');
  el.disabled = !size || !list.length;
  el.value = '';
}

function mapRow(p){
  const rawSize = p.size ?? p.size_name ?? p.tile_size ?? '600*600';
  const [w, h] = parseSize(rawSize);
  return {
    ...p,
    name: p.name ?? p.product_name ?? p.sku ?? 'Tile',
    size: rawSize,
    finish: p.finish ?? p.finish_type ?? p.type_name ?? '',
    box: p.box ?? p.pieces_per_box ?? 4,
    img: p.img ?? p.image_url ?? p.image ?? p.image_path ?? p.photo ?? p.picture ?? p.tile_image ?? p.thumbnail ?? (Array.isArray(p.images) && p.images[0] ? (p.images[0].url ?? p.images[0].path ?? p.images[0]) : null),
    w, h
  };
}

async function fetchSlot(key, my){
  const q = new URLSearchParams();
  const cid = slotCatId(key);
  if (cid !== null && cid !== undefined) q.set('category_id', cid);
  q.set('size_id', size);
  const sep = URL_DATA.includes('?') ? '&' : '?';
  const r = await fetch(URL_DATA + sep + q.toString(), {
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
  });
  if (!r.ok) throw new Error('HTTP ' + r.status);
  const d = await r.json();
  if (my !== req) return;
  LISTS[key] = (Array.isArray(d) ? d : (d.data || [])).map(mapRow);
}

/* Size changed: reload the four lists */
async function loadAll(){
  const my = ++req;
  picks = { light: null, hl: null, dark: null, matt: null };
  SLOTS.forEach(s => { LISTS[s.key] = []; });
  if (size) {
    $('statusMsg').textContent = 'Loading tiles…';
    try { await Promise.all(SLOTS.map(s => fetchSlot(s.key, my))); }
    catch (e) { if (my === req) $('statusMsg').textContent = `Could not load tiles (${e.message}).`; }
  }
  if (my !== req) return;
  SLOTS.forEach(s => fillSelect(s.key));
  refreshAll();
}

function refreshAll(){ summary(); build(); }

function summary(){
  let totA = 0, totT = 0, totB = 0;
  const rows = SLOTS.map(s => {
    const p = picks[s.key], a = areas[s.key];
    let t = '–', b = '–';
    totA += a;
    if (p && a > 0) {
      const per = (p.w / 304.8) * (p.h / 304.8);
      const n = Math.ceil(a / per * 1.1);
      t = n; b = Math.ceil(n / (+p.box || 4)); totT += n; totB += b;
    }
    return `<tr><td>${s.short}${p ? ' · ' + esc(p.name) : ''}</td><td>${a > 0 ? a : '–'}</td><td>${t}</td><td>${b}</td></tr>`;
  }).join('');
  $('calc').innerHTML = `<table class="calc"><tr><th>Type</th><th>Sq ft</th><th>Tiles +10%</th><th>Boxes</th></tr>${rows}
    <tr class="tot"><td>Total</td><td>${totA || '–'}</td><td>${totT || '–'}</td><td>${totB || '–'}</td></tr></table>`;

  const miss = [];
  if (!size) miss.push('tile size');
  SLOTS.forEach(s => {
    if (!picks[s.key]) miss.push(s.short + ' tile');
    if (!(areas[s.key] > 0)) miss.push(s.short + ' sq ft');
  });
  $('statusMsg').textContent = complete() ? 'All inputs done — 3D design applied.' : 'Still needed: ' + miss.join(', ');
  $('info').textContent = complete()
    ? SLOTS.map(s => `${s.short}: ${picks[s.key].name} (${areas[s.key]})`).join(' · ')
    : 'Default bathroom — complete all inputs to apply your tiles';
}

$('size').onchange = e => { size = e.target.value; loadAll(); };
$('bClear').onclick = () => {
  picks = { light: null, hl: null, dark: null, matt: null };
  areas = { light: 0, hl: 0, dark: 0, matt: 0 };
  SLOTS.forEach(s => { $('ar_' + s.key).value = ''; fillSelect(s.key); });
  refreshAll();
};
$('bGrout').onclick = () => { grout = !grout; $('bGrout').textContent = 'Grout: ' + (grout ? 'on' : 'off'); build(); };
$('bRot').onclick = () => { ctl.autoRotate = !ctl.autoRotate; $('bRot').textContent = 'Auto-rotate: ' + (ctl.autoRotate ? 'on' : 'off'); };
$('bPlay').onclick = () => { t0 = performance.now(); };

/* ---------- Three.js ---------- */
const host = $('stage');
const R = new THREE.WebGLRenderer({ antialias: true });
R.setPixelRatio(Math.min(devicePixelRatio, 2));
R.outputEncoding = THREE.sRGBEncoding;
R.shadowMap.enabled = true;
R.localClippingEnabled = true;
host.appendChild(R.domElement);

const S = new THREE.Scene();
S.background = new THREE.Color(0xeef1f0);
const cam = new THREE.PerspectiveCamera(42, 1, 0.1, 800);
const ctl = new THREE.OrbitControls(cam, R.domElement);
ctl.enableDamping = true;
ctl.autoRotate = false;
ctl.autoRotateSpeed = 1.0;
ctl.maxPolarAngle = Math.PI / 2.05;

S.add(new THREE.HemisphereLight(0xffffff, 0xb8c2bf, 1.05));
const sun = new THREE.DirectionalLight(0xffffff, 0.75);
sun.position.set(18, 34, 22);
sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
Object.assign(sun.shadow.camera, { left: -60, right: 60, top: 60, bottom: -60, far: 150 });
S.add(sun);

const clip = new THREE.Plane(new THREE.Vector3(-1, 0, 0), 1000);
let G = new THREE.Group();
S.add(G);
let token = 0;

function resize(){
  const w = Math.max(1, host.clientWidth), h = Math.max(1, host.clientHeight);
  R.setSize(w, h);
  cam.aspect = w / h;
  cam.updateProjectionMatrix();
}
addEventListener('resize', resize);

function makeTextureForTile(slotName, tileObj, fallbackColor, done){
  const cw = 512;
  const ch = Math.max(128, Math.round(512 * (tileObj?.h || 600) / (tileObj?.w || 600)));
  const c = document.createElement('canvas');
  c.width = cw;
  c.height = ch;
  const x = c.getContext('2d');
  const candidates = buildImageCandidates(tileObj?.img);

  const finalizeCanvas = (loadedImg, usedUrl) => {
    if (loadedImg) {
      x.drawImage(loadedImg, 0, 0, cw, ch);
      if (tileObj) tileObj._url = usedUrl;
    } else {
      x.fillStyle = fallbackColor || '#9d663b';
      x.fillRect(0, 0, cw, ch);
      if (tileObj) {
        tileObj._url = null; $('imgMsg').textContent += `${slotName.toUpperCase()}: image not found, colour used. Raw value: "${tileObj.img || 'empty'}" | Tried: ${candidates.join(' , ') || 'nothing'}
`;
        console.warn('Tile image not loaded', tileObj.img, candidates);
      }
    }
    if (grout) {
      x.strokeStyle = '#ffffff';
      x.lineWidth = 8;
      x.strokeRect(4, 4, cw - 8, ch - 8);
    }
    const t = new THREE.CanvasTexture(c);
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.encoding = THREE.sRGBEncoding;
    t.anisotropy = R.capabilities.getMaxAnisotropy();
    done(t);
  };

  if (!candidates.length) { finalizeCanvas(null, null); return; }

  let idx = 0;
  const tryNext = () => {
    if (idx >= candidates.length) { finalizeCanvas(null, null); return; }
    const url = candidates[idx++];
    const img = new Image();
    if (!url.startsWith(ORIGIN)) img.crossOrigin = 'anonymous';
    img.onload = () => {
      // A cross-origin image would "taint" the canvas and WebGL would then refuse the texture.
      // Test on a throw-away 1px canvas so the real canvas stays clean.
      try {
        const t = document.createElement('canvas');
        t.width = t.height = 1;
        const tx = t.getContext('2d');
        tx.drawImage(img, 0, 0, 1, 1);
        tx.getImageData(0, 0, 1, 1);
      } catch (err) { tryNext(); return; }
      finalizeCanvas(img, url);
    };
    img.onerror = () => tryNext();
    img.src = url;
  };
  tryNext();
}

function clearGroup(){
  S.remove(G);
  G.traverse(o => {
    if (o.geometry) o.geometry.dispose();
    if (o.material) {
      if (o.material.map) o.material.map.dispose();
      o.material.dispose();
    }
  });
  G = new THREE.Group();
  S.add(G);
}

function build(){
  const my = ++token;
  clearGroup();
  $('imgMsg').textContent = '';

  if (!complete()) {            // default design: empty bathroom
    scene({}, false);
    $('legend').innerHTML = '';
    return;
  }
  const textures = {};
  let pending = SLOTS.length;
  SLOTS.forEach(s => {
    makeTextureForTile(s.key, picks[s.key], s.fb, tex => {
      if (my !== token) return;
      textures[s.key] = tex;
      if (--pending === 0) { scene(textures, true); t0 = performance.now(); }
    });
  });
}

function scene(texMap, applied){
  clearGroup();
  const aF = applied ? areas.matt : 60;                 // floor area drives room size
  const W = Math.sqrt(aF * 1.3), D = Math.max(2, aF / W), run = W + D;
  const hD = applied ? areas.dark  / run : 0;           // wall band heights from each type's sq ft
  const hH = applied ? areas.hl    / run : 0;
  const hL = applied ? areas.light / run : 0;
  const H  = Math.max(8, hD + hH + hL);

  const add = (m, x, y, z) => { m.position.set(x, y, z); m.castShadow = m.receiveShadow = true; G.add(m); return m; };
  const bx = (w, h, d, c, x, y, z, r = 0.72) => add(
    new THREE.Mesh(new THREE.BoxGeometry(w, h, d), new THREE.MeshStandardMaterial({ color: c, roughness: r })), x, y, z);
  const tiled = (w, h, key, rough) => {
    const ref = picks[key], tt = texMap[key].clone();
    tt.needsUpdate = true;
    tt.repeat.set(Math.max(1, w * 304.8 / ref.w), Math.max(1, h * 304.8 / ref.h));
    return new THREE.Mesh(new THREE.PlaneGeometry(w, h),
      new THREE.MeshStandardMaterial({ map: tt, roughness: rough, metalness: 0.04, clippingPlanes: [clip], side: THREE.DoubleSide }));
  };

  // Room shell
  const baseFloor = new THREE.Mesh(new THREE.PlaneGeometry(W, D),
    new THREE.MeshStandardMaterial({ color: 0xdfe4e2, roughness: 0.85, side: THREE.DoubleSide }));
  baseFloor.rotation.x = -Math.PI / 2;
  add(baseFloor, 0, 0, 0);
  bx(W, H, 0.3, 0xf5f6f4, 0, H / 2, -D / 2 - 0.15);
  bx(0.3, H, D, 0xe9ecea, -W / 2 - 0.15, H / 2, 0);

  if (applied) {
    const fl = tiled(W, D, 'matt', 0.55);
    fl.rotation.x = -Math.PI / 2;
    add(fl, 0, 0.02, 0);
    const band = (key, h, y0, rough) => {
      if (h <= 0) return;
      add(tiled(W, h, key, rough), 0, y0 + h / 2, -D / 2 + 0.02);
      const sd = tiled(D, h, key, rough);
      sd.rotation.y = Math.PI / 2;
      add(sd, -W / 2 + 0.02, y0 + h / 2, 0);
    };
    band('dark',  hD, 0,       0.35);   // lower band
    band('hl',    hH, hD,      0.25);   // highlight band
    band('light', hL, hD + hH, 0.35);   // upper band
  }

  // Bathroom fixtures
  const tubW = Math.min(5, W * 0.4);
  bx(tubW, 1.7, 2.4, 0xffffff, -W / 2 + tubW / 2 + 0.2, 0.85, -D / 2 + 1.4, 0.25);          // bathtub
  bx(1.4, 1.2, 2.0, 0xffffff, W / 2 - 1.0, 0.6, -D / 2 + 1.5, 0.25);                         // toilet
  bx(1.4, 1.7, 0.7, 0xffffff, W / 2 - 1.0, 1.5, -D / 2 + 0.5, 0.25);                         // cistern
  bx(2.6, 2.6, 1.6, 0x8a6a4a, W * 0.06, 1.3, -D / 2 + 1.0);                                  // vanity
  bx(2.7, 0.15, 1.7, 0xffffff, W * 0.06, 2.65, -D / 2 + 1.0, 0.2);                           // vanity top
  bx(2.3, 2.8, 0.08, 0xcfe0e6, W * 0.06, 4.8, -D / 2 + 0.12, 0.1);                           // mirror

  const r = Math.max(W, D) * 1.15 + 8;
  cam.position.set(r * 0.55, r * 0.62, r * 0.85);
  ctl.target.set(0, 1.6, -D * 0.08);
  ctl.update();
  G.userData.half = Math.max(W, D) * 1.6 + 12;

  // Selected products with their images (shown on the right-hand 3D stage)
  $('legend').innerHTML = applied ? SLOTS.map(s => {
    const p = picks[s.key];
    const th = p._url ? `<img src="${esc(p._url)}" alt="">` : `<i style="background:${s.fb}"></i>`;
    return `<div class="lg">${th}<div><b>${s.short} · ${esc(p.name)}</b><span>${areas[s.key]} sq ft · ${esc(p.size)}</span></div></div>`;
  }).join('') : '';
}

function tick(now){
  requestAnimationFrame(tick);
  const half = G.userData.half || 35;
  const k = Math.min(1, Math.max(0, (now - t0) / 1200));
  const e = 1 - Math.pow(1 - k, 3);
  clip.constant = -half + e * half * 2;
  ctl.update();
  R.render(S, cam);
}

resize();
renderSlots();
summary();
build();
requestAnimationFrame(tick);
</script>
</body>
</html>