/* Naše TV 2.86 – 3D zpravodajské studio (three.js 0.188, MIT) pro animovanou verzi vysílání.
   Kreslí jen kulisy: vzadu stěna, světla a rám obrazovky, vpředu stůl. Moderátor, obraz k tématu a texty zůstávají
   v přehrávači (svgplayer.js), ten se podle kamery jen posouvá. Jeden vykreslovač pro celé vysílání.
   Když to zařízení nestíhá: menší rozlišení → 30 snímků/s → stojící obraz. Bez WebGL se použije dosavadní scéna. */
import { WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, Points, PlaneGeometry, CylinderGeometry, TorusGeometry, RingGeometry, BoxGeometry,
  ExtrudeGeometry, Shape, BufferGeometry, Float32BufferAttribute, MeshStandardMaterial, MeshBasicMaterial, PointsMaterial, CanvasTexture,
  HemisphereLight, DirectionalLight, PMREMGenerator, Vector3, Color, SRGBColorSpace, NoToneMapping, PCFShadowMap, DoubleSide } from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

const Q = new URLSearchParams(location.search), VYNUCENO = Q.has('3d'), FOV = 30, KAM = new Vector3(0, 1.55, 7.4), CIL = new Vector3(0, 1.42, 0);
/* rozvržení v podílech obrazu (šířka, výška): obrazovka ve studiu a horní hrana stolu */
const OBR = { x0: 0.395, x1: 0.972, y0: 0.105, y1: 0.68 }, STUL_Y = 0.715, ZED = -2.6;
let R = null, S, K, zed = [], pasy = [], kruh, prach, uroven = 0, akt = null, mer = [], pred = 0, klic = 0;
const klid = matchMedia('(prefers-reduced-motion: reduce)');

function bod(px, py, z) {   /* bod obrazu → místo ve scéně v hloubce z při základní kameře */
  const v = new Vector3(px * 2 - 1, 1 - py * 2, 0.5).unproject(K).sub(K.position); return K.position.clone().addScaledVector(v, (z - K.position.z) / v.z); }
function prechod(w, h, f) { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d'), w, h); const t = new CanvasTexture(c); t.colorSpace = SRGBColorSpace; return t; }
function pridej(geo, mat, x, y, z, vrstva = 0, stin = true) { const m = new Mesh(geo, mat); m.position.set(x, y, z); m.layers.set(vrstva); m.castShadow = m.receiveShadow = stin; S.add(m); return m; }

function postav() {
  S = new Scene(); S.background = new Color(0xe9f1fb);
  K = new PerspectiveCamera(FOV, 16 / 9, 0.1, 60); K.position.copy(KAM); K.lookAt(CIL); K.updateMatrixWorld();
  const pm = new PMREMGenerator(R); S.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture; S.environmentIntensity = 0.42; pm.dispose();
  const h = new HemisphereLight(0xffffff, 0xb9d0f0, 0.95); h.layers.enableAll(); S.add(h);
  const sl = new DirectionalLight(0xffffff, 1.25); sl.position.set(-3.2, 6.5, 5.5); sl.castShadow = true; sl.shadow.mapSize.set(1024, 1024); sl.shadow.radius = 6; sl.shadow.bias = -0.0006;
  Object.assign(sl.shadow.camera, { left: -7, right: 7, top: 6, bottom: -4, near: 1, far: 20 }); sl.layers.enableAll(); S.add(sl);
  const bila = new MeshStandardMaterial({ color: 0xf5f9ff, roughness: 0.42, metalness: 0.02 }), modra = new MeshStandardMaterial({ color: 0x2457b8, roughness: 0.32, metalness: 0.18 }),
    svetla = new MeshStandardMaterial({ color: 0xcfe0f7, roughness: 0.5, metalness: 0.05 });
  /* podlaha s odleskem stěny */
  const podl = pridej(new PlaneGeometry(26, 16), new MeshStandardMaterial({ roughness: 0.22, metalness: 0.12, map: prechod(16, 256, (g, w, v) => { const p = g.createLinearGradient(0, 0, 0, v); p.addColorStop(0, '#a9c8f0'); p.addColorStop(0.35, '#d5e4f8'); p.addColorStop(1, '#eef4fc'); g.fillStyle = p; g.fillRect(0, 0, w, v); }) }), 0, -0.62, 1.5);
  podl.rotation.x = -Math.PI / 2;
  /* zadní stěna: svislé lamely do oblouku, mezi nimi světelné pásy */
  const lam = new RoundedBoxGeometry(0.62, 6.4, 0.16, 3, 0.05);
  for (let i = -11; i <= 11; i++) {
    const u = i * 0.082, r = 9.2, x = Math.sin(u) * r, z = ZED - 1.5 + (1 - Math.cos(u)) * r * 0.9, m = pridej(lam, i % 3 === 0 ? svetla : bila, x, 2.1, z); m.rotation.y = -u * 0.9;
    if (i % 2 === 0) { const p = pridej(new BoxGeometry(0.035, 6.2, 0.02), new MeshBasicMaterial({ color: 0x7fb2ff }), x + 0.375 * Math.cos(u), 2.1, z + 0.05 + 0.375 * Math.sin(Math.abs(u)), 0, false); pasy.push(p); }
  }
  /* stropní rampy se světly */
  for (let i = 0; i < 3; i++) { const z = -0.4 - i * 1.1; pridej(new RoundedBoxGeometry(11, 0.09, 0.22, 2, 0.03), bila, 0, 3.92 - i * 0.1, z); pridej(new BoxGeometry(10.4, 0.02, 0.09), new MeshBasicMaterial({ color: 0xffffff }), 0, 3.865 - i * 0.1, z, 0, false); }
  /* světelný kruh za moderátorem */
  const s = bod(0.185, 0.37, -1.9); kruh = new Group(); kruh.position.copy(s); S.add(kruh);
  const zare = new Mesh(new PlaneGeometry(4.6, 4.6), new MeshBasicMaterial({ transparent: true, depthWrite: false, map: prechod(256, 256, (g) => { const p = g.createRadialGradient(128, 128, 20, 128, 128, 126); p.addColorStop(0, 'rgba(255,255,255,.95)'); p.addColorStop(0.55, 'rgba(214,231,255,.55)'); p.addColorStop(1, 'rgba(190,215,255,0)'); g.fillStyle = p; g.fillRect(0, 0, 256, 256); }) })); zare.position.z = -0.12; kruh.add(zare);
  const k1 = new Mesh(new TorusGeometry(1.36, 0.055, 20, 120), modra), k2 = new Mesh(new TorusGeometry(1.36, 0.018, 12, 120), new MeshBasicMaterial({ color: 0xbfe0ff })), k3 = new Group();
  k1.castShadow = true; k2.position.z = 0.06; kruh.add(k1, k2, k3);
  for (let i = 0; i < 3; i++) { const o = new Mesh(new RingGeometry(1.5, 1.545, 48, 1, i * 2.1, 1.25), new MeshBasicMaterial({ color: 0x4f8ae6, side: DoubleSide, transparent: true, opacity: 0.8 })); k3.add(o); } kruh.userData.tocna = k3;
  /* rám velké obrazovky; obraz do něj vkládá přehrávač */
  const a = bod(OBR.x0, OBR.y0, ZED), b = bod(OBR.x1, OBR.y1, ZED), w = b.x - a.x, v = a.y - b.y, cx = (a.x + b.x) / 2, cy = (a.y + b.y) / 2;
  zed = [new Vector3(a.x, a.y, ZED), new Vector3(b.x, a.y, ZED), new Vector3(b.x, b.y, ZED), new Vector3(a.x, b.y, ZED)];
  pridej(new RoundedBoxGeometry(w + 0.2, v + 0.2, 0.16, 4, 0.06), modra, cx, cy, ZED - 0.09); pridej(new RoundedBoxGeometry(w + 0.34, v + 0.34, 0.1, 4, 0.05), bila, cx, cy, ZED - 0.16);
  pridej(new PlaneGeometry(w, v), new MeshBasicMaterial({ color: 0xdfeafb }), cx, cy, ZED - 0.004, 0, false);
  const led = pridej(new BoxGeometry(w + 0.2, 0.03, 0.03), new MeshBasicMaterial({ color: 0x9cc8ff }), cx, cy - v / 2 - 0.13, ZED + 0.01, 0, false); pasy.push(led);
  /* stůl (vrstva 1, kreslí se před moderátora) */
  const hr = bod(0.185, STUL_Y, 0.75), T = new Group(); S.add(T);
  const obl = (r0, r1, uh) => { const t = new Shape(); t.absarc(0, 0, r1, -Math.PI / 2 - uh, -Math.PI / 2 + uh, false); t.absarc(0, 0, r0, -Math.PI / 2 + uh, -Math.PI / 2 - uh, true); return t; };
  const deska = (tv, tl, mat, y) => { const g = new ExtrudeGeometry(tv, { depth: tl, bevelEnabled: true, bevelSize: 0.015, bevelThickness: 0.015, bevelSegments: 3, curveSegments: 72 }), m = new Mesh(g, mat); m.rotation.x = Math.PI / 2; m.position.y = y; m.layers.set(1); m.castShadow = m.receiveShadow = true; T.add(m); return m; };
  T.position.set(hr.x, hr.y, 0.75 - 2.6); const uh = 0.74;
  const dq = deska(obl(1.95, 3.05, uh), 0.05, new MeshStandardMaterial({ color: 0xffffff, roughness: 0.18, metalness: 0.05 }), 0), pr = deska(obl(2.75, 2.88, uh - 0.02), 1.5, modra, -0.06);
  dq.scale.y = pr.scale.y = -1; dq.material.side = pr.material.side = DoubleSide;   /* oblouk se vyklání k divákovi */
  const li = new Mesh(new TorusGeometry(2.9, 0.012, 8, 120, 2 * uh - 0.06), new MeshBasicMaterial({ color: 0xaed2ff })); li.rotation.set(Math.PI / 2, 0, Math.PI / 2 - uh + 0.03); li.position.y = -0.16; li.layers.set(1); T.add(li); pasy.push(li);
  /* jemné světelné částice */
  const n = 46, p = new Float32Array(n * 3); for (let i = 0; i < n; i++) p.set([(Math.random() - 0.5) * 9, Math.random() * 3.6, -2.2 + Math.random() * 1.8], i * 3);
  const pg = new BufferGeometry(); pg.setAttribute('position', new Float32BufferAttribute(p, 3)); prach = new Points(pg, new PointsMaterial({ color: 0xffffff, size: 0.035, transparent: true, opacity: 0.7, depthWrite: false })); S.add(prach);
}

/* obdélník W×H → čtyři body obrazu, zápis pro CSS matrix3d */
function matice(W, H, p) {
  const [a, b, c, d] = p, sx = a.x - b.x + c.x - d.x, sy = a.y - b.y + c.y - d.y, dx1 = b.x - c.x, dx2 = d.x - c.x, dy1 = b.y - c.y, dy2 = d.y - c.y, q = dx1 * dy2 - dx2 * dy1,
    g = (sx * dy2 - dx2 * sy) / q, h = (dx1 * sy - sx * dy1) / q;
  return 'matrix3d(' + [(b.x - a.x + g * b.x) / W, (b.y - a.y + g * b.y) / W, 0, g / W, (d.x - a.x + h * d.x) / H, (d.y - a.y + h * d.y) / H, 0, h / H, 0, 0, 1, 0, a.x, a.y, 0, 1].map((x) => +x.toFixed(9)).join(',') + ')'; }

function velikost(A) {
  const w = A.el.clientWidth, h = A.el.clientHeight; if (!w || !h) return false;
  const dpr = Math.min(devicePixelRatio || 1, [1.5, 1, 0.8, 1][uroven]);
  if (A.w !== w || A.h !== h || A.dpr !== dpr) { A.w = w; A.h = h; A.dpr = dpr; R.setPixelRatio(dpr); R.setSize(w, h, false); A.vpredu.width = R.domElement.width; A.vpredu.height = R.domElement.height; }
  return true; }
const V = new Vector3(), Z0 = {};
function naObraz(v, A) { V.copy(v).project(K); return { x: (V.x + 1) / 2 * A.w, y: (1 - V.y) / 2 * A.h }; }
function kresli(A, t) {
  if (!velikost(A)) return;
  const n = Math.min(1, t / 2.6), e = 1 - Math.pow(1 - n, 3);   /* příjezd na začátku zprávy, potom pomalé plutí */
  K.position.set(KAM.x + (A.strana * 0.5) * (1 - e) + 0.2 * Math.sin(t * 0.13 + A.strana), KAM.y + 0.1 * (1 - e) + 0.035 * Math.sin(t * 0.21), KAM.z + 0.45 * (1 - e) - 0.012 * Math.min(t, 24)); K.lookAt(CIL); K.updateMatrixWorld();
  kruh.userData.tocna.rotation.z = t * 0.12; prach.rotation.y = Math.sin(t * 0.05) * 0.12; prach.position.y = Math.sin(t * 0.17) * 0.12;
  for (let i = 0; i < pasy.length; i++) { const j = 0.82 + 0.18 * Math.sin(t * 0.9 + i * 0.7); pasy[i].material.color.setRGB(0.42 * j, 0.68 * j + 0.04, 1, SRGBColorSpace); }
  /* 1) stůl do průhledné vrstvy před moderátora, 2) zbytek studia dozadu */
  const poz = S.background; S.background = null; R.setClearColor(0, 0); K.layers.set(1); R.render(S, K); const g = A.g; g.clearRect(0, 0, A.vpredu.width, A.vpredu.height); g.drawImage(R.domElement, 0, 0);
  S.background = poz; K.layers.set(0); R.render(S, K); R.shadowMap.autoUpdate = false;
  A.obraz.style.transform = matice(A.w, A.h, zed.map((v) => naObraz(v, A)));
  const m = naObraz(A.kotva, A); if (!A.m0) A.m0 = { x: A.kx * A.w, y: A.ky * A.h };
  const sc = (KAM.z + 0.35) / (K.position.z + 0.35); A.postava.style.transform = 'translate(' + (m.x - A.kx * A.w).toFixed(2) + 'px,' + (m.y - A.ky * A.h).toFixed(2) + 'px) scale(' + sc.toFixed(4) + ')'; }

function smycka(ted) {
  klic = 0; const A = akt; if (!A) return; if (!A.el.isConnected) { akt = null; return; }
  if (A.bezi && !document.hidden) {
    const dt = pred ? ted - pred : 16; pred = ted; A.t += Math.min(0.1, dt / 1000); A.sn++;
    if (A.sn > 12 && dt < 400) { mer.push(dt); if (mer.length >= 50) { const p = mer.reduce((x, y) => x + y) / mer.length; stav.fps = Math.round(1000 / p); mer = []; if (p > 42 && uroven < 3 && !VYNUCENO) { uroven++; stav.uroven = uroven; } } }
    if (A.cedule) A.cedule.textContent = (stav.fps || '–') + ' snímků/s · úroveň ' + uroven;
    if (uroven < 2 || A.sn % 2 === 0) if (uroven < 3 || !A.hotovo) { kresli(A, uroven === 3 ? 6 : A.t); A.hotovo = uroven === 3; }
  } else pred = 0;
  klic = requestAnimationFrame(smycka); }

const stav = window.NTV3D = {
  verze: '2.86', lze: false, zapnuto: true, fps: 0, uroven: 0,
  /* o = { obraz: SVG scéna k tématu, postava: prvek s moderátorem, kx, ky: jeho kotva v podílu obrazu } */
  pripoj(el, o) {
    if (!stav.lze || !stav.zapnuto) return null;
    const A = { el, obraz: o.obraz, postava: o.postava, kx: o.kx, ky: o.ky, t: klid.matches ? 6 : 0, sn: 0, bezi: true, strana: (stav.poradi = -(stav.poradi || 1)) };
    K.position.copy(KAM); K.lookAt(CIL); K.updateMatrixWorld(); A.kotva = bod(o.kx, o.ky, -0.35);
    A.vpredu = document.createElement('canvas'); A.g = A.vpredu.getContext('2d');
    const css = 'position:absolute;inset:0;width:100%;height:100%;display:block;pointer-events:none;'; R.domElement.style.cssText = css; A.vpredu.style.cssText = css;
    el.insertBefore(R.domElement, el.firstChild); A.postava.after(A.vpredu); A.obraz.style.transformOrigin = '0 0'; A.postava.style.transformOrigin = '50% 60%';
    if (Q.has('fps')) { A.cedule = document.createElement('div'); A.cedule.style.cssText = 'position:absolute;left:1cqw;top:6cqw;z-index:9;background:#12305c;color:#fff;font:700 14px system-ui;padding:4px 8px;border-radius:5px'; el.append(A.cedule); }
    akt = A; pred = 0; try { kresli(A, A.t); } catch (e) { stav.lze = false; akt = null; A.vpredu.remove(); R.domElement.remove(); return null; }
    if (klid.matches) A.bezi = false; else if (!klic) klic = requestAnimationFrame(smycka);
    if (window.ResizeObserver) new ResizeObserver(() => { if (akt === A && (!A.bezi || uroven === 3)) kresli(A, uroven === 3 ? 6 : A.t); }).observe(el);
    return { bezi(b) { if (!klid.matches) A.bezi = b; }, OBR }; } };

try {
  R = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance', failIfMajorPerformanceCaveat: !VYNUCENO });
  R.outputColorSpace = SRGBColorSpace; R.toneMapping = NoToneMapping; R.shadowMap.enabled = true; R.shadowMap.type = PCFShadowMap; postav(); stav.lze = true;
  R.domElement.addEventListener('webglcontextlost', (e) => { e.preventDefault(); stav.lze = false; });
} catch (e) { stav.lze = false; }
