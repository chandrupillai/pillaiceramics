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
.app{display:grid;grid-template-columns:360px 1fr;height:100vh}
.side{background:#fff;border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0;overflow:auto}
.head{background:var(--ink);color:#fff;padding:14px 18px;border-bottom:3px solid var(--brass);display:flex;align-items:center;justify-content:space-between;gap:10px}
.head h1{margin:0;font-size:17px}.head p{margin:3px 0 0;font-size:12px;color:#9db0b6}
.back-link{color:#fff;text-decoration:none;font-size:12px;border:1px solid rgba(255,255,255,.28);padding:6px 10px;border-radius:6px;white-space:nowrap}
.back-link:hover{background:rgba(255,255,255,.1)}
.sec{padding:11px 18px;border-bottom:1px solid var(--line)}
.sec label{display:block;font-size:12px;font-weight:600;color:var(--mute);margin-bottom:6px}
.wall-box{background:#f7f9f8;border:1px solid var(--line);border-radius:8px;padding:10px;margin-bottom:10px}
.wall-top{display:grid;grid-template-columns:1fr auto;gap:8px;align-items:center}
.wall-hint{font-size:11px;color:var(--mute);margin-top:6px;line-height:1.4}
.wall-hint strong{color:#1d2b30}
.mini-btn{background:#fff;color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:5px 9px;font-size:11.5px;cursor:pointer;white-space:nowrap}
.mini-btn:hover{background:#eef1f0}
select,input[type=number]{width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:6px;font-size:13px;background:#fff}
button:focus-visible,select:focus-visible,input:focus-visible{outline:2px solid var(--brass);outline-offset:2px}
@@media(max-width:860px){.app{grid-template-columns:1fr;grid-template-rows:62vh auto;height:auto}.stage{order:-1;height:62vh}.side{border-right:0}}
.slot{margin-bottom:10px}
.slot-grid{display:grid;grid-template-columns:1fr 82px auto;gap:7px;align-items:center}
.unit{font-size:11.5px;color:var(--mute)}
select:disabled{background:#f1f3f2;color:#8b979c;cursor:not-allowed}
.calc{width:100%;border-collapse:collapse;font-size:12px}
.calc th{text-align:left;color:var(--mute);font-weight:600;padding:4px 0}
.calc td{padding:5px 0;border-top:1px solid var(--line)}
.calc td:not(:first-child),.calc th:not(:first-child){text-align:right}
.calc tr.tot td{font-weight:700}
.stage{position:relative;min-width:0;width:100%;height:100%}
#stage{position:absolute;inset:0}
.bar{position:absolute;left:16px;top:16px;right:16px;display:flex;justify-content:space-between;gap:10px;pointer-events:none;flex-wrap:wrap}
.bar>*{pointer-events:auto}
.pill{background:rgba(255,255,255,.94);border:1px solid var(--line);border-radius:8px;padding:8px 12px;font-size:12.5px;max-width:640px}
.btns{display:flex;gap:7px;flex-wrap:wrap}
.btn{background:var(--ink);color:#fff;border:0;border-radius:8px;padding:8px 12px;font-size:12.5px;cursor:pointer}
.btn.alt{background:#fff;color:var(--ink);border:1px solid var(--line)}
.legend{position:absolute;left:16px;bottom:16px;display:flex;gap:8px;flex-wrap:wrap;max-width:calc(100% - 32px)}
.lg{display:flex;gap:8px;align-items:center;background:rgba(255,255,255,.94);border:1px solid var(--line);border-radius:8px;padding:6px 12px 6px 6px;font-size:11.5px}
.lg img,.lg i{width:42px;height:42px;border-radius:4px;object-fit:cover;display:block}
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
        @foreach($szs as $sz)<option value="{{ $sz['id'] }}" data-label="{{ $sz['name'] }}">{{ $sz['name'] }}</option>@endforeach
      </select>
    </div>

    <div class="sec">
      <label>2. 3-Side wall sq.ft &amp; split into L, HL, D (Floor separate)</label>
      <div class="wall-box">
        <div class="wall-top">
          <label for="wallTotalSqft" style="margin:0;color:#1d2b30">3-Side wall total (sq ft)</label>
          <button type="button" class="mini-btn" id="bSplitWall">Auto-split L / HL / D</button>
        </div>
        <div style="margin-top:6px">
          <input type="number" id="wallTotalSqft" min="1" step="1" value="180" aria-label="3-side wall total square feet">
        </div>
        <div class="wall-hint" id="wallAllocHint">
          Wall split: <strong>L 50 + HL 100 + D 30 = 180</strong> / 180 sq ft (exact match)
        </div>
      </div>

      <div id="slots"></div>
      <div id="statusMsg" style="margin-top:4px;font-size:11.5px;color:var(--mute)"></div>
      <div id="imgMsg" style="font-size:11px;color:#a33;word-break:break-all"></div>
    </div>

    <div class="sec"><div id="calc"></div></div>
  </aside>

  <main class="stage">
    <div id="stage"></div>
    <div class="bar">
      <div class="pill" id="info">Empty bathroom — set 3-side wall sq ft, split L/HL/D, and select tiles</div>
      <div class="btns">
        <button type="button" class="btn alt" id="bZoomIn">Zoom +</button>
        <button type="button" class="btn alt" id="bZoomOut">Zoom -</button>
        <button type="button" class="btn alt" id="bResetView">Center View</button>
        <button type="button" class="btn alt" id="bClear">Clear</button>
        <button type="button" class="btn alt" id="bGrout">Grout: on</button>
        <button type="button" class="btn alt" id="bRot">Auto-rotate: off</button>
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
const SIZES = @json($szs);
const DEFAULT_CAT_ID = @json($defaultCatId);
const URL_DATA = @json($resolvedDataUrl);
const ORIGIN = window.location.origin;
const BASE_URL = @json(rtrim(url('/'), '/'));   // current site root as Laravel sees it (handles sub-folder installs)

const SLOTS = [
  { key: 'light', label: 'Light (L) wall sq ft',       short: 'L',    fb: '#e8e5de', ph: 'e.g. 50',  defSq: 50,  isWall: true  },
  { key: 'hl',    label: 'High light (HL) wall sq ft', short: 'HL',   fb: '#c0903f', ph: 'e.g. 100', defSq: 100, isWall: true  },
  { key: 'dark',  label: 'Dark (D) wall sq ft',        short: 'D',    fb: '#6c757d', ph: 'e.g. 30',  defSq: 30,  isWall: true  },
  { key: 'matt',  label: 'Floor (Matt) sq ft',         short: 'Matt', fb: '#9d663b', ph: 'e.g. 150', defSq: 150, isWall: false },
];

const WALL_KEYS = ['light', 'hl', 'dark'];
let LISTS = { light: [], hl: [], dark: [], matt: [] };
let picks = { light: null, hl: null, dark: null, matt: null };
let wallTotal = 180;
let areas = { light: 50, hl: 100, dark: 30, matt: 150 };
let size = '';
let grout = true;
let t0 = performance.now();
let req = 0;
let defaultCamPos = new THREE.Vector3(0, 14, 24);
let defaultCamTarget = new THREE.Vector3(0, 4.5, -1);

const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

function parseSize(n){
  const m = String(n || '').match(/\d+(\.\d+)?/g) || [600];
  let a = +m[0], b = +(m[1] || a);
  if (a <= 10 && b <= 10){ a *= 304.8; b *= 304.8; }
  return [Math.max(50, Math.round(a)), Math.max(50, Math.round(b))];
}

function getSelectedSizeInfo(){
  if (!size) return null;
  const found = SIZES.find(x => String(x.id) === String(size));
  const label = found ? found.name : ($('size').selectedOptions[0]?.textContent?.trim() || '');
  const [w, h] = parseSize(label);
  return { id: String(size), label, w, h };
}

function matchesSelectedSize(p, szInfo){
  if (!szInfo) return true;
  const rowSizeId = p.size_id ?? p.tile_size_id ?? null;
  if (rowSizeId !== null && rowSizeId !== undefined && String(rowSizeId) !== '') {
    return String(rowSizeId) === szInfo.id;
  }
  const [pw, ph] = parseSize(p.size);
  return Math.abs(pw - szInfo.w) <= 2 && Math.abs(ph - szInfo.h) <= 2;
}

function buildImageCandidates(raw){
  if (!raw) return [];
  let s = String(raw).trim().replace(/\\/g, '/');
  if (!s) return [];
  if (/^data:/i.test(s)) return [s];

  // Page is https but the stored URL is http -> upgrade (browsers block mixed content)
  if (location.protocol === 'https:' && /^http:\/\//i.test(s)) s = 'https://' + s.slice(7);

  const isAbs = /^https?:\/\//i.test(s);
  let path = s;
  if (isAbs) { try { path = new URL(s).pathname; } catch (e) { path = ''; } }

  // Remove server-side prefixes that are not part of the public URL
  let clean = path.replace(/^\/+/, '').replace(/^(public\/|storage\/app\/public\/|app\/public\/)/, '');
  // If the app lives in a sub-folder, drop that folder when it is already inside the stored path
  try {
    const sub = new URL(BASE_URL).pathname.replace(/^\/+|\/+$/g, '');
    if (sub && clean.startsWith(sub + '/')) clean = clean.slice(sub.length + 1);
  } catch (e) {}

  const enc = p => p.split('/').map(seg => { try { return encodeURIComponent(decodeURIComponent(seg)); } catch (e) { return encodeURIComponent(seg); } }).join('/');
  const noStorage = clean.replace(/^storage\//, '');
  const base = clean.split('/').pop();

  const paths = clean ? [
    'storage/' + noStorage, noStorage,
    'storage/images/' + base, 'images/' + base,
    'storage/' + base, 'uploads/' + noStorage, 'storage/uploads/' + noStorage
  ] : [];

  // Try the site root Laravel reports first, then the browser origin
  const roots = [...new Set([BASE_URL, ORIGIN].filter(Boolean))];
  const list = [];
  roots.forEach(root => paths.forEach(p => list.push(`${root}/${enc(p)}`)));
  if (isAbs) list.push(s);   // original URL last (needs CORS headers if it is another host)
  return [...new Set(list)];
}

const complete = () => !!size && SLOTS.every(s => picks[s.key] && areas[s.key] > 0);

function classify(n){
  return /high|\bhl\b|highlight/i.test(n) ? 'hl' : /dark/i.test(n) ? 'dark' : /matt|floor/i.test(n) ? 'matt' : /light/i.test(n) ? 'light' : null;
}
function slotCatId(key){ const c = CATS.find(c => classify(c.name) === key); return c ? c.id : null; }

function syncWallInputs(){
  WALL_KEYS.forEach(k => {
    if ($('ar_' + k)) $('ar_' + k).value = areas[k];
  });
}

function autoSplitWall(total){
  const t = Math.max(0, Math.round(Number(total) || 0));
  const l = Math.round(t * (50 / 180));
  const hl = Math.round(t * (100 / 180));
  const d = Math.max(0, t - l - hl);
  areas.light = l;
  areas.hl = hl;
  areas.dark = d;
  syncWallInputs();
}

function rebalanceWallFrom(editedKey, rawVal){
  const total = Math.max(0, Math.round(Number(wallTotal) || 0));
  const val = Math.max(0, Math.min(total, Math.round(Number(rawVal) || 0)));
  areas[editedKey] = val;

  const others = WALL_KEYS.filter(k => k !== editedKey);
  const remainingBudget = Math.max(0, total - val);
  const currentOtherSum = others.reduce((sum, k) => sum + (Number(areas[k]) || 0), 0);

  if (currentOtherSum > 0) {
    let allocated = 0;
    others.forEach((k, idx) => {
      if (idx === others.length - 1) {
        areas[k] = Math.max(0, remainingBudget - allocated);
      } else {
        const share = Math.round((areas[k] / currentOtherSum) * remainingBudget);
        areas[k] = Math.max(0, share);
        allocated += areas[k];
      }
    });
  } else {
    const half = Math.floor(remainingBudget / others.length);
    others.forEach((k, idx) => {
      areas[k] = idx === 0 ? (remainingBudget - half * (others.length - 1)) : half;
    });
  }

  syncWallInputs();
}

function updateWallAllocHint(){
  const assigned = WALL_KEYS.reduce((sum, k) => sum + (Number(areas[k]) || 0), 0);
  const diff = wallTotal - assigned;
  const statusPart = diff === 0
    ? '(exact match)'
    : (diff > 0 ? `(${diff} sq ft remaining)` : `(${Math.abs(diff)} sq ft over wall total)`);
  $('wallAllocHint').innerHTML =
    `Wall split: <strong>L ${areas.light} + HL ${areas.hl} + D ${areas.dark} = ${assigned}</strong> / ${wallTotal} sq ft ${statusPart}`;
}

function renderSlots(){
  $('slots').innerHTML = SLOTS.map(s => `
    <div class="slot">
      <label for="sel_${s.key}">${s.label}</label>
      <div class="slot-grid">
        <select id="sel_${s.key}" disabled></select>
        <input type="number" id="ar_${s.key}" min="0" step="1" value="${s.defSq}" placeholder="${s.ph}" aria-label="${s.label}">
        <span class="unit">sq ft</span>
      </div>
    </div>`).join('');

  let tmr;
  SLOTS.forEach(s => {
    fillSelect(s.key);
    $('sel_' + s.key).onchange = e => {
      const i = e.target.value;
      picks[s.key] = i !== '' ? (LISTS[s.key][+i] || null) : null;
      refreshAll();
    };
    $('ar_' + s.key).oninput = e => {
      const nextVal = Math.max(0, +e.target.value || 0);
      if (s.isWall) {
        rebalanceWallFrom(s.key, nextVal);
      } else {
        areas[s.key] = nextVal;
      }
      updateWallAllocHint();
      summary();
      clearTimeout(tmr);
      tmr = setTimeout(build, 350);
    };
  });
}

function fillSelect(key){
  const el = $('sel_' + key), s = SLOTS.find(x => x.key === key), list = LISTS[key];
  let ph = `-- Select ${s.short} tile --`;
  if (!size) ph = 'Select tile size first';
  else if (!list.length) ph = 'No tiles for this size';
  el.innerHTML = [`<option value="">${esc(ph)}</option>`].concat(
    list.map((p, i) => `<option value="${i}">${esc(p.name)} (${esc(p.size)}${p.finish ? ' · ' + esc(p.finish) : ''})</option>`)
  ).join('');
  el.disabled = !size || !list.length;
  el.value = '';
}

function mapRow(p, szInfo){
  const rawSize = p.size ?? p.size_name ?? p.tile_size ?? (szInfo ? szInfo.label : '600*600');
  const parsed = parseSize(rawSize);
  const w = (szInfo && !p.size && !p.size_name && !p.tile_size) ? szInfo.w : parsed[0];
  const h = (szInfo && !p.size && !p.size_name && !p.tile_size) ? szInfo.h : parsed[1];
  return {
    ...p,
    size_id: p.size_id ?? p.tile_size_id ?? (szInfo ? szInfo.id : null),
    name: p.name ?? p.product_name ?? p.sku ?? 'Tile',
    size: rawSize,
    finish: p.finish ?? p.finish_type ?? p.type_name ?? '',
    box: p.box ?? p.pieces_per_box ?? 4,
    img: p.img ?? p.image_url ?? p.image ?? p.image_path ?? p.photo ?? p.picture ?? p.tile_image ?? p.thumbnail ?? (Array.isArray(p.images) && p.images[0] ? (p.images[0].url ?? p.images[0].path ?? p.images[0]) : null),
    w, h
  };
}

async function fetchSlot(key, my, szInfo){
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
  const rows = Array.isArray(d) ? d : (d.data || []);
  LISTS[key] = rows.filter(p => matchesSelectedSize(p, szInfo)).map(p => mapRow(p, szInfo));
}

async function loadAll(){
  const my = ++req;
  const szInfo = getSelectedSizeInfo();
  picks = { light: null, hl: null, dark: null, matt: null };
  SLOTS.forEach(s => { LISTS[s.key] = []; });
  if (size) {
    $('statusMsg').textContent = `Loading tiles for size ${szInfo ? szInfo.label : size}…`;
    try {
      await Promise.all(SLOTS.map(s => fetchSlot(s.key, my, szInfo)));
    } catch (e) {
      if (my === req) $('statusMsg').textContent = `Could not load tiles (${e.message}).`;
    }
  }
  if (my !== req) return;
  SLOTS.forEach(s => fillSelect(s.key));
  refreshAll();
}

function refreshAll(){
  updateWallAllocHint();
  summary();
  build();
}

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
    ? `3-Wall ${wallTotal} sq ft (L:${areas.light}, HL:${areas.hl}, D:${areas.dark}) · Floor:${areas.matt} sq ft`
    : `3-Wall ${wallTotal} sq ft · L:${areas.light} · HL:${areas.hl} · D:${areas.dark} · Floor:${areas.matt}`;
}

$('size').onchange = e => { size = e.target.value; loadAll(); };
$('wallTotalSqft').oninput = e => {
  wallTotal = Math.max(0, +e.target.value || 0);
  autoSplitWall(wallTotal);
  updateWallAllocHint();
  summary();
};
$('wallTotalSqft').onchange = e => {
  wallTotal = Math.max(0, +e.target.value || 0);
  $('wallTotalSqft').value = wallTotal;
  autoSplitWall(wallTotal);
  updateWallAllocHint();
  summary();
  build();
};
$('bSplitWall').onclick = () => {
  autoSplitWall(wallTotal);
  updateWallAllocHint();
  summary();
  build();
};
$('bClear').onclick = () => {
  picks = { light: null, hl: null, dark: null, matt: null };
  wallTotal = 180;
  areas = { light: 50, hl: 100, dark: 30, matt: 150 };
  $('wallTotalSqft').value = wallTotal;
  SLOTS.forEach(s => { $('ar_' + s.key).value = s.defSq; fillSelect(s.key); });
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
const cam = new THREE.PerspectiveCamera(50, 1, 0.1, 1200);
const ctl = new THREE.OrbitControls(cam, R.domElement);
ctl.enableDamping = true;
ctl.autoRotate = false;
ctl.autoRotateSpeed = 1.0;
ctl.maxPolarAngle = Math.PI / 2.02;

S.add(new THREE.HemisphereLight(0xffffff, 0xb8c2bf, 1.1));
const sun = new THREE.DirectionalLight(0xffffff, 0.78);
sun.position.set(22, 46, 32);
sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
Object.assign(sun.shadow.camera, { left: -100, right: 100, top: 100, bottom: -100, far: 220 });
S.add(sun);

const clip = new THREE.Plane(new THREE.Vector3(0, 0, -1), 1000);
let G = new THREE.Group();
S.add(G);
let token = 0;

function zoomCamera(factor){
  const offset = cam.position.clone().sub(ctl.target);
  offset.multiplyScalar(factor);
  const len = offset.length();
  if (len >= 6 && len <= 120) {
    cam.position.copy(ctl.target).add(offset);
    ctl.update();
  }
}

$('bZoomIn').onclick = () => zoomCamera(0.82);
$('bZoomOut').onclick = () => zoomCamera(1.22);
$('bResetView').onclick = () => {
  cam.position.copy(defaultCamPos);
  ctl.target.copy(defaultCamTarget);
  ctl.update();
};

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
        tileObj._url = null;
        $('imgMsg').textContent += `${slotName.toUpperCase()}: image not found, colour used. Raw value: "${tileObj.img || 'empty'}" | Tried: ${candidates.join(' , ') || 'nothing'}\n`;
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
    let sameOrigin = false;
    try { sameOrigin = new URL(url, location.href).origin === ORIGIN; } catch (e) {}
    if (!sameOrigin) img.crossOrigin = 'anonymous';
    img.onload = () => {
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

  if (!complete()) {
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
  // Large 3-wall bathroom design filling the stage
  const aF = Math.max(180, (areas.matt || 150) * 1.65);
  const W = Math.sqrt(aF * 1.42);
  const D = Math.max(8, aF / W);
  const run = W + D * 2;

  const wallBudget = Math.max(1, wallTotal || ((areas.dark || 0) + (areas.hl || 0) + (areas.light || 0)));
  const hD = applied ? Math.max(1.1, (areas.dark  / run) * 1.35) : 0;
  const hH = applied ? Math.max(1.0, (areas.hl    / run) * 1.35) : 0;
  const hL = applied ? Math.max(1.6, (areas.light / run) * 1.35) : 0;
  const H  = Math.max(12.5, hD + hH + hL, (wallBudget / run) * 3.6);

  const add = (m, x, y, z) => { m.position.set(x, y, z); m.castShadow = m.receiveShadow = true; G.add(m); return m; };
  const bx = (w, h, d, c, x, y, z, r = 0.72) => add(
    new THREE.Mesh(new THREE.BoxGeometry(w, h, d), new THREE.MeshStandardMaterial({ color: c, roughness: r })), x, y, z);
  const tiled = (w, h, key, rough) => {
    const ref = picks[key], tt = texMap[key].clone();
    tt.needsUpdate = true;
    const tw = Math.max(50, Number(ref?.w) || 600);
    const th = Math.max(50, Number(ref?.h) || 600);
    tt.repeat.set(Math.max(1, (w * 304.8) / tw), Math.max(1, (h * 304.8) / th));
    return new THREE.Mesh(new THREE.PlaneGeometry(w, h),
      new THREE.MeshStandardMaterial({ map: tt, roughness: rough, metalness: 0.04, clippingPlanes: [clip], side: THREE.DoubleSide }));
  };

  const baseFloor = new THREE.Mesh(new THREE.PlaneGeometry(W, D),
    new THREE.MeshStandardMaterial({ color: 0xdfe4e2, roughness: 0.85, side: THREE.DoubleSide }));
  baseFloor.rotation.x = -Math.PI / 2;
  add(baseFloor, 0, 0, 0);

  // 3 large walls: Back, Left, Right
  bx(W, H, 0.4, 0xf5f6f4, 0, H / 2, -D / 2 - 0.2);
  bx(0.4, H, D, 0xe9ecea, -W / 2 - 0.2, H / 2, 0);
  bx(0.4, H, D, 0xe9ecea,  W / 2 + 0.2, H / 2, 0);

  if (applied) {
    const fl = tiled(W, D, 'matt', 0.55);
    fl.rotation.x = -Math.PI / 2;
    add(fl, 0, 0.04, 0);

    const band = (key, h, y0, rough) => {
      if (h <= 0) return;
      const cy = y0 + h / 2;
      add(tiled(W, h, key, rough), 0, cy, -D / 2 + 0.04);
      const swL = tiled(D, h, key, rough);
      swL.rotation.y = Math.PI / 2;
      add(swL, -W / 2 + 0.04, cy, 0);
      const swR = tiled(D, h, key, rough);
      swR.rotation.y = -Math.PI / 2;
      add(swR,  W / 2 - 0.04, cy, 0);
    };

    band('dark',  hD, 0,       0.35);
    band('hl',    hH, hD,      0.25);
    band('light', hL, hD + hH, 0.35);
  }

  // Scaled bathroom fixtures inside the large 3-wall room
  const tubW = Math.min(7.2, W * 0.36);
  bx(tubW, 2.0, 3.0, 0xffffff, -W / 2 + tubW / 2 + 0.35, 1.0, -D / 2 + 1.7, 0.25);
  bx(1.7, 1.4, 2.3, 0xffffff, W / 2 - 1.25, 0.7, -D / 2 + 1.75, 0.25);
  bx(1.7, 2.0, 0.85, 0xffffff, W / 2 - 1.25, 1.7, -D / 2 + 0.6, 0.25);
  bx(3.8, 3.0, 1.9, 0x8a6a4a, 0, 1.5, -D / 2 + 1.25);
  bx(4.0, 0.18, 2.05, 0xffffff, 0, 3.08, -D / 2 + 1.25, 0.2);
  bx(3.4, 3.6, 0.1, 0xcfe0e6, 0, 5.8, -D / 2 + 0.16, 0.1);

  // Close, centered framing so the 3D bathroom fills the stage large and clear
  const r = Math.max(W, D) * 1.12 + 4;
  defaultCamPos.set(0, r * 0.56, r * 1.08);
  defaultCamTarget.set(0, H * 0.4, -D * 0.05);
  cam.position.copy(defaultCamPos);
  ctl.target.copy(defaultCamTarget);
  ctl.update();
  G.userData.half = Math.max(W, D) * 2.5 + 24;

  $('legend').innerHTML = applied ? SLOTS.map(s => {
    const p = picks[s.key];
    const th = p._url ? `<img src="${esc(p._url)}" alt="">` : `<i style="background:${s.fb}"></i>`;
    return `<div class="lg">${th}<div><b>${s.short} · ${esc(p.name)}</b><span>${areas[s.key]} sq ft · ${esc(p.size)} (${p.w}×${p.h}mm)</span></div></div>`;
  }).join('') : '';
}

function tick(now){
  requestAnimationFrame(tick);
  const half = G.userData.half || 60;
  const k = Math.min(1, Math.max(0, (now - t0) / 1200));
  const e = 1 - Math.pow(1 - k, 3);
  clip.constant = half - e * half * 2;
  ctl.update();
  R.render(S, cam);
}

resize();
renderSlots();
updateWallAllocHint();
summary();
build();
requestAnimationFrame(tick);
</script>
</body>
</html>