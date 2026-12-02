<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pillai Ceramics – 3D Tile Visualizer</title>
<style>
:root{--ink:#12313a;--brass:#c0903f;--bg:#eef1f0;--line:#d3dad8;--mute:#5f7077}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:#1d2b30}
.app{display:grid;grid-template-columns:380px 1fr;height:100vh}
.side{background:#fff;border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0}
.head{background:var(--ink);color:#fff;padding:16px 20px;border-bottom:3px solid var(--brass)}
.head h1{margin:0;font-size:17px}.head p{margin:3px 0 0;font-size:12px;color:#9db0b6}
.sec{padding:14px 20px;border-bottom:1px solid var(--line)}
.sec label{display:block;font-size:12px;font-weight:600;color:var(--mute);margin-bottom:8px}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{border:1px solid var(--line);background:#fff;border-radius:16px;padding:6px 12px;font-size:12.5px;cursor:pointer}
.chip.on{background:var(--ink);color:#fff;border-color:var(--ink)}
select,input[type=number]{width:100%;padding:9px 10px;border:1px solid var(--line);border-radius:6px;font-size:14px;background:#fff}
.row{display:flex;gap:10px;align-items:center}
input[type=range]{width:100%;accent-color:var(--brass)}
.list{flex:1;overflow:auto;padding:12px 20px;display:grid;grid-template-columns:1fr 1fr;gap:10px;align-content:start;min-height:120px}
.tile{border:2px solid transparent;border-radius:8px;background:#f4f6f5;padding:6px;cursor:pointer;text-align:left;font:inherit}
.tile img,.tile .ph{width:100%;aspect-ratio:1;object-fit:cover;border-radius:4px;display:block;background:#dfe4e2}
.tile b{display:block;font-size:12.5px;margin-top:6px}.tile span{font-size:11px;color:var(--mute)}
.tile.on{border-color:var(--brass);background:#fff}
.empty{grid-column:1/-1;color:var(--mute);font-size:13px;padding:20px 0}
.sum{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.sum div{background:#f4f6f5;border-radius:6px;padding:8px}
.sum small{display:block;font-size:11px;color:var(--mute)}.sum strong{font-size:17px}
.stage{position:relative;min-width:0}
#stage{position:absolute;inset:0}
.bar{position:absolute;left:16px;top:16px;right:16px;display:flex;justify-content:space-between;gap:10px;pointer-events:none}
.bar>*{pointer-events:auto}
.pill{background:rgba(255,255,255,.92);border:1px solid var(--line);border-radius:8px;padding:8px 12px;font-size:13px}
.btns{display:flex;gap:8px}
.btn{background:var(--ink);color:#fff;border:0;border-radius:8px;padding:8px 14px;font-size:13px;cursor:pointer}
.btn.alt{background:#fff;color:var(--ink);border:1px solid var(--line)}
button:focus-visible,select:focus-visible,input:focus-visible{outline:2px solid var(--brass);outline-offset:2px}
@@media(max-width:860px){.app{grid-template-columns:1fr;grid-template-rows:55vh auto;height:auto}.stage{order:-1;height:55vh}.side{border-right:0}}
</style>
</head>
<body>
@php
    $cats = collect($categories ?? [])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values();
    $szs  = collect($sizes ?? [])->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values();
    $resolvedDataUrl = $dataUrl ?? route('admin.tile-products.index');
@endphp

<div class="app">
  <aside class="side">
    <div class="head"><h1>Pillai Ceramics</h1><p>3D tile visualizer</p></div>

    <div class="sec">
      <label>1. Choose area</label>
      <div class="chips" id="cats"></div>
    </div>

    <div class="sec">
      <label for="size">2. Tile size</label>
      <select id="size">
        <option value="">All sizes</option>
        @foreach($szs as $sz)<option value="{{ $sz['id'] }}">{{ $sz['name'] }}</option>@endforeach
      </select>
    </div>

    <div class="list" id="list" aria-label="Tiles"></div>

    <div class="sec">
      <label for="sqft">3. Area in square feet</label>
      <div class="row">
        <input type="number" id="sqft" min="20" max="2000" value="200" style="width:110px">
        <input type="range" id="sqftR" min="20" max="2000" step="10" value="200" aria-label="Square feet slider">
      </div>
    </div>

    <div class="sec">
      <div class="sum">
        <div><small>Tiles (+10%)</small><strong id="oTiles">–</strong></div>
        <div><small>Boxes</small><strong id="oBoxes">–</strong></div>
        <div><small>Per tile</small><strong id="oSq">–</strong></div>
      </div>
    </div>
  </aside>

  <main class="stage">
    <div id="stage"></div>
    <div class="bar">
      <div class="pill" id="info">Select a tile</div>
      <div class="btns">
        <button type="button" class="btn alt" id="bGrout">Grout: on</button>
        <button type="button" class="btn alt" id="bRot">Auto-rotate: on</button>
        <button type="button" class="btn" id="bPlay">Replay</button>
      </div>
    </div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
<script>
const CATS = @json($cats);
const URL_DATA = @json($resolvedDataUrl);
let P = [], cat = CATS[0] || null, size = '', sel = null, sqft = 200, grout = true, t0 = performance.now(), req = 0;
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

/* Scene type is chosen from the (dynamic) category name; unknown names use the floor scene */
const KINDS = [['bath','bathroom'],['elev','elevation'],['eliv','elevation'],['facade','elevation'],['park','parking'],['cool','cooling'],['roof','cooling'],['terrace','cooling'],['wall','wall']];
function kind(){ const n = (cat && cat.name || '').toLowerCase(); const k = KINDS.find(item => n.includes(item[0])); return k ? k[1] : 'floor'; }
function parseSize(n){
  const m = String(n || '').match(/\d+(\.\d+)?/g) || [600];
  let a = +m[0], b = +(m[1] || a);
  if (a <= 10 && b <= 10){ a *= 304.8; b *= 304.8; }   // sizes in feet (e.g. 4*2)
  return [Math.max(50, Math.round(a)), Math.max(50, Math.round(b))];
}

/* ---------- UI ---------- */
function drawCats(){
  $('cats').innerHTML = CATS.map((c,i) => `<button type="button" class="chip ${cat && c.id===cat.id?'on':''}" data-c="${i}">${esc(c.name)}</button>`).join('');
}
function drawList(){
  $('list').innerHTML = P.length ? P.map((p,i) => `
    <button type="button" class="tile ${p===sel?'on':''}" data-i="${i}">
      ${p.img ? `<img src="${esc(p.img)}" alt="${esc(p.name)}" loading="lazy">` : '<div class="ph"></div>'}
      <b>${esc(p.name)}</b><span>${esc(p.size)} ${esc(p.finish)}</span>
    </button>`).join('') : '<div class="empty">No tiles found for this category and size.</div>';
}
function summary(){
  if (!sel) { $('oTiles').textContent = $('oBoxes').textContent = $('oSq').textContent = '–'; $('info').textContent = 'Select a tile'; return; }
  const per = (sel.w/304.8) * (sel.h/304.8), n = Math.ceil(sqft/per*1.1);
  $('oSq').textContent = per.toFixed(2) + ' sq ft';
  $('oTiles').textContent = n;
  $('oBoxes').textContent = Math.ceil(n / (+sel.box || 4));
  $('info').textContent = `${sel.name} · ${sel.size} · ${sqft} sq ft${cat ? ' · ' + cat.name : ''}`;
}

/* Load tiles from the server for the chosen category and size */
async function load(){
  const my = ++req;
  $('list').innerHTML = '<div class="empty">Loading tiles…</div>';
  try {
    const q = new URLSearchParams();
    if (cat) q.set('category_id', cat.id);
    if (size) q.set('size_id', size);
    const sep = URL_DATA.includes('?') ? '&' : '?';
    const r = await fetch(URL_DATA + sep + q.toString(), {headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
    if (!r.ok) throw new Error(r.status);
    const d = await r.json();
    if (my !== req) return;
    const rows = Array.isArray(d) ? d : (d.data || []);
    P = rows.map(p => { const [w,h] = parseSize(p.size); return {...p, w, h}; });
  } catch (e) {
    if (my !== req) return;
    P = []; sel = null; summary(); build();
    $('list').innerHTML = '<div class="empty">Could not load tiles. Please try again.</div>';
    return;
  }
  sel = P[0] || null; drawList(); summary(); build();
}

$('cats').onclick = e => { const b = e.target.closest('[data-c]'); if (b){ cat = CATS[b.dataset.c]; drawCats(); load(); } };
$('list').onclick = e => { const b = e.target.closest('[data-i]'); if (b){ sel = P[b.dataset.i]; drawList(); summary(); build(); } };
$('size').onchange = e => { size = e.target.value; load(); };
function setSq(v){ sqft = Math.min(2000, Math.max(20, +v || 20)); $('sqft').value = $('sqftR').value = sqft; summary(); }
$('sqft').oninput = e => setSq(e.target.value);
$('sqft').onchange = () => build();
$('sqftR').oninput = e => setSq(e.target.value);
$('sqftR').onchange = () => build();
$('bGrout').onclick = () => { grout = !grout; $('bGrout').textContent = 'Grout: ' + (grout?'on':'off'); build(); };
$('bRot').onclick = () => { ctl.autoRotate = !ctl.autoRotate; $('bRot').textContent = 'Auto-rotate: ' + (ctl.autoRotate?'on':'off'); };
$('bPlay').onclick = () => { t0 = performance.now(); };

/* ---------- Three.js ---------- */
const host = $('stage');
const R = new THREE.WebGLRenderer({antialias:true});
R.setPixelRatio(Math.min(devicePixelRatio, 2));
R.outputEncoding = THREE.sRGBEncoding;
R.shadowMap.enabled = true;
R.localClippingEnabled = true;
host.appendChild(R.domElement);

const S = new THREE.Scene();
S.background = new THREE.Color(0xe3eae8);
const cam = new THREE.PerspectiveCamera(42, 1, .1, 800);
const ctl = new THREE.OrbitControls(cam, R.domElement);
ctl.enableDamping = true; ctl.autoRotate = true; ctl.autoRotateSpeed = 1.2; ctl.maxPolarAngle = Math.PI/2.05;

S.add(new THREE.HemisphereLight(0xffffff, 0x9aa9a5, .85));
const sun = new THREE.DirectionalLight(0xffffff, .8);
sun.position.set(25,40,20); sun.castShadow = true;
sun.shadow.mapSize.set(2048,2048);
Object.assign(sun.shadow.camera, {left:-60,right:60,top:60,bottom:-60,far:150});
S.add(sun);

const clip = new THREE.Plane(new THREE.Vector3(-1,0,0), 1000);
let G = new THREE.Group(); S.add(G);
let tex = null, token = 0;

function resize(){
  const w = Math.max(1, host.clientWidth), h = Math.max(1, host.clientHeight);
  R.setSize(w, h); cam.aspect = w/h; cam.updateProjectionMatrix();
}
addEventListener('resize', resize);

function makeTexture(done){
  const my = ++token, cw = 512, ch = Math.max(128, Math.round(512 * sel.h / sel.w));
  const c = document.createElement('canvas'); c.width = cw; c.height = ch;
  const x = c.getContext('2d'), img = new Image();
  try {
    const parsed = new URL(sel.img || '', window.location.origin);
    if (parsed.origin !== window.location.origin) img.crossOrigin = 'anonymous';
  } catch (_) {}
  const finish = ok => {
    if (my !== token) return;
    if (!ok){ const g = x.createLinearGradient(0,0,cw,ch); g.addColorStop(0,'#cfc8bb'); g.addColorStop(1,'#b5ad9f'); x.fillStyle = g; x.fillRect(0,0,cw,ch); }
    if (grout){ x.strokeStyle = '#e6e2da'; x.lineWidth = 8; x.strokeRect(0,0,cw,ch); }
    const t = new THREE.CanvasTexture(c);
    t.wrapS = t.wrapT = THREE.RepeatWrapping; t.encoding = THREE.sRGBEncoding;
    t.anisotropy = R.capabilities.getMaxAnisotropy();
    done(t);
  };
  img.onload = () => { x.drawImage(img, 0, 0, cw, ch); finish(true); };
  img.onerror = () => finish(false);
  if (sel.img) img.src = sel.img; else finish(false);
}

function build(){
  S.remove(G); G.traverse(o => { if (o.geometry) o.geometry.dispose(); });
  G = new THREE.Group(); S.add(G);
  if (!sel){ return; }
  makeTexture(t => { tex = t; scene(); t0 = performance.now(); });
}

function scene(){
  S.remove(G); G.traverse(o => { if (o.geometry) o.geometry.dispose(); });
  G = new THREE.Group(); S.add(G);
  const K = kind(), A = sqft, vertical = K === 'wall' || K === 'elevation';
  const W = Math.sqrt(A * (vertical ? 1.6 : 1.3)), D = Math.max(2, A / W);

  const add = (m,x,y,z) => { m.position.set(x,y,z); m.castShadow = m.receiveShadow = true; G.add(m); return m; };
  const bx = (w,h,d,c,x,y,z) => add(new THREE.Mesh(new THREE.BoxGeometry(w,h,d), new THREE.MeshStandardMaterial({color:c,roughness:.7})), x,y,z);
  const tp = (w,h) => {
    const tt = tex.clone(); tt.needsUpdate = true;
    tt.repeat.set(Math.max(1, w * 304.8 / sel.w), Math.max(1, h * 304.8 / sel.h));
    return new THREE.Mesh(new THREE.PlaneGeometry(w,h), new THREE.MeshStandardMaterial({map:tt, roughness:.3, metalness:.05, clippingPlanes:[clip], side:THREE.DoubleSide}));
  };
  const floor = (w,d,y=0.01) => { const p = tp(w,d); p.rotation.x = -Math.PI/2; add(p,0,y,0); };
  const ground = c => bx(W+40, .2, D+40, c, 0, -.11, 0);
  let look = [0,1,0];

  if (K === 'floor'){
    floor(W,D); bx(W,10,.3,0xf4f1ea,0,5,-D/2-.15); bx(.3,10,D,0xece8df,-W/2-.15,5,0);
    bx(Math.min(7,W*.4),2,3,0x3a5560,-W/4,1,-D/2+2.2); bx(3,1.2,2,0x8a6a45,0,.6,0);
  }
  if (K === 'wall'){
    const p = tp(W,D); add(p,0,D/2,0); ground(0xcdbba0);
    bx(W*.55,2.6,1.6,0x6b4f35,0,1.3,1.2); bx(1.2,3,1.2,0x3f6b4a,W*.38,1.5,1.4);
    look = [0,D/2,0];
  }
  if (K === 'bathroom'){
    floor(W,D); const bw = tp(W,8); add(bw,0,4,-D/2); bx(.3,8,D,0xece8df,-W/2-.15,4,0);
    bx(Math.min(5,W*.45),1.8,2.4,0xffffff,-W/2+Math.min(5,W*.45)/2+.2,.9,-D/2+1.4);
    bx(1.5,1.2,2,0xffffff,W/2-1.2,.6,-D/2+1.4); bx(2,.8,1.4,0xffffff,0,2.6,-D/2+.8); bx(2,2.6,.1,0xbfd4da,0,4.2,-D/2+.1);
    look = [0,2,0];
  }
  if (K === 'elevation'){
    const p = tp(W,D); add(p,0,D/2,0); ground(0x9aa88f);
    const wins = Math.max(1, Math.min(3, Math.floor(W/8)));
    for (let i=0;i<wins;i++){ const x = (i - (wins-1)/2) * (W/wins); if (D > 8) bx(3,4,.3,0x1f3a45,x,D*.6,.2); }
    bx(3.2,7,.3,0x4b3a2a,0,3.5,.2); bx(W+1,.6,2.4,0xdfe6e6,0,D+.3,.8);
    look = [0,D/2,0];
  }
  if (K === 'parking'){
    floor(W,D); ground(0x9aa88f);
    const s = Math.min(1, W/7, D/15), car = new THREE.Group();
    const part = (w,h,d,c,x,y,z) => { const m = new THREE.Mesh(new THREE.BoxGeometry(w,h,d), new THREE.MeshStandardMaterial({color:c,roughness:.4})); m.position.set(x,y,z); m.castShadow = true; car.add(m); };
    part(5.6,1.5,14,0x9b2c2c,0,1.3,0); part(4.8,1.3,7,0x7d2222,0,2.6,-.5);
    [[-2.8,4.4],[2.8,4.4],[-2.8,-4.4],[2.8,-4.4]].forEach(w => part(.7,1.6,1.6,0x151515,w[0],.8,w[1]));
    car.scale.set(s,s,s); car.position.y = 0; G.add(car);
    [[-1,-1],[1,-1]].forEach(c => bx(.6,9,.6,0xdfe6e6,c[0]*W/2,4.5,c[1]*D/2)); bx(W+1,.5,.8,0xdfe6e6,0,9,-D/2);
  }
  if (K === 'cooling'){
    floor(W,D); ground(0xbcc7c4);
    bx(W+.8,2.5,.4,0xf1efe8,0,1.25,-D/2-.2); bx(W+.8,2.5,.4,0xf1efe8,0,1.25,D/2+.2);
    bx(.4,2.5,D,0xf1efe8,-W/2-.2,1.25,0); bx(.4,2.5,D,0xf1efe8,W/2+.2,1.25,0);
    const tank = new THREE.Mesh(new THREE.CylinderGeometry(1.6,1.6,3,24), new THREE.MeshStandardMaterial({color:0x2c4d57}));
    add(tank, -W/2+3, 1.6, -D/2+3);
    const sunM = new THREE.Mesh(new THREE.SphereGeometry(3,24,24), new THREE.MeshBasicMaterial({color:0xffd36b}));
    sunM.position.set(W*.9, 30, -W*.6); G.add(sunM);
  }

  const r = Math.max(W, D) * 1.25 + 10;
  cam.position.set(r*.75, r*.6, r*.85);
  ctl.target.set(look[0], look[1], look[2]); ctl.update();
  G.userData.half = W/2 + 4;
}

/* ---------- Loop: tiles are "laid" left to right ---------- */
function tick(now){
  requestAnimationFrame(tick);
  const half = (G.userData.half || 20), k = Math.min(1, Math.max(0, (now - t0) / 3000)), e = 1 - Math.pow(1 - k, 3);
  clip.constant = -half + e * half * 2;
  ctl.update(); R.render(S, cam);
}
resize(); drawCats(); load(); requestAnimationFrame(tick);
</script>
</body>
</html>