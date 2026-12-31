/* Naše TV 2.87 – 3D zpravodajské studio (three.js 0.188, MIT) pro animovanou verzi vysílání.
   Kreslí jen kulisy: vzadu stěna, světla a rám obrazovky, vpředu stůl. Moderátor, obraz k tématu a texty zůstávají
   v přehrávači (svgplayer.js), ten se podle kamery jen posouvá. Jeden vykreslovač pro celé vysílání.
   Když to zařízení nestíhá: menší rozlišení → 30 snímků/s → stojící obraz. Bez WebGL se použije dosavadní scéna. */
import { WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, Points, PlaneGeometry, CylinderGeometry, TorusGeometry, RingGeometry, BoxGeometry,
  ExtrudeGeometry, Shape, Path, SphereGeometry, ConeGeometry, BufferGeometry, Float32BufferAttribute, MeshStandardMaterial, MeshBasicMaterial, PointsMaterial, CanvasTexture,
  HemisphereLight, DirectionalLight, PMREMGenerator, Vector3, Color, SRGBColorSpace, NoToneMapping, PCFShadowMap, DoubleSide, InstancedMesh, Matrix4, Quaternion, CatmullRomCurve3, TubeGeometry } from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import KRAJE from './kraje.json';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

const Q = new URLSearchParams(location.search), VYNUCENO = Q.has('3d'), FOV = 30, KAM = new Vector3(0, 1.55, 7.4), CIL = new Vector3(0, 1.42, 0);
/* rozvržení v podílech obrazu (šířka, výška): obrazovka ve studiu a horní hrana stolu */
const OBR = { x0: 0.395, x1: 0.972, y0: 0.105, y1: 0.68 }, STUL_Y = 0.715, ZED = -2.6;
let R = null, S, K, zed = [], pasy = [], kruh, prach, styly = {}, mapa, kruhMat, stred, uroven = 0, akt = null, mer = [], pred = 0, klic = 0;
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
  kruhMat = k1.material = modra.clone(); k1.castShadow = true; k2.position.z = 0.06; kruh.add(k1, k2, k3);
  for (let i = 0; i < 3; i++) { const o = new Mesh(new RingGeometry(1.5, 1.545, 48, 1, i * 2.1, 1.25), new MeshBasicMaterial({ color: 0x4f8ae6, side: DoubleSide, transparent: true, opacity: 0.8 })); k3.add(o); } kruh.userData.tocna = k3;
  /* rám velké obrazovky; obraz do něj vkládá přehrávač */
  const a = bod(OBR.x0, OBR.y0, ZED), b = bod(OBR.x1, OBR.y1, ZED), w = b.x - a.x, v = a.y - b.y, cx = (a.x + b.x) / 2, cy = (a.y + b.y) / 2;
  zed = [new Vector3(a.x, a.y, ZED), new Vector3(b.x, a.y, ZED), new Vector3(b.x, b.y, ZED), new Vector3(a.x, b.y, ZED)];
  stred = new Vector3(cx, cy, ZED); stred.vyska = v;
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
  postavStyly(); postavMapu(); postavVyzdobu();
  /* jemné světelné částice */
  const n = 46, p = new Float32Array(n * 3); for (let i = 0; i < n; i++) p.set([(Math.random() - 0.5) * 9, Math.random() * 3.6, -2.2 + Math.random() * 1.8], i * 3);
  const pg = new BufferGeometry(); pg.setAttribute('position', new Float32BufferAttribute(p, 3)); prach = new Points(pg, new PointsMaterial({ color: 0xffffff, size: 0.035, transparent: true, opacity: 0.7, depthWrite: false })); S.add(prach);
}

/* podoby studia podle pořadu: doplňky se jen zapínají, základ zůstává bílo-modrý */
const STYL = { zpravy: 0x2457b8, sport: 0x1f7fd0, kultura: 0xc99a3a, pocasi: 0xf0b93a, region: 0x4f9a62 };
function skupina(n) { const g = new Group(); g.visible = false; S.add(g); styly[n] = g; return (geo, mat, x, y, z, stin = true) => { const m = new Mesh(geo, mat); m.position.set(x, y, z); m.castShadow = m.receiveShadow = stin; g.add(m); return m; }; }
function postavStyly() {
  const M = (c, r = 0.5, m = 0) => new MeshStandardMaterial({ color: c, roughness: r, metalness: m });
  let d = skupina('sport'); const cer = M(0xd64541, 0.35), zl = M(0xe2b04a, 0.25, 0.7);   /* branka, čáry na ledě, pohár */
  const led = d(new PlaneGeometry(26, 9), new MeshStandardMaterial({ color: 0xf3f9ff, roughness: 0.08, metalness: 0.1 }), 0, -0.612, 0.2); led.rotation.x = -Math.PI / 2;
  for (const [y, v, c] of [[-0.9, 0.07, 0xd64541], [1.6, 0.2, 0x2b62c4]]) { const c1 = d(new PlaneGeometry(26, v), new MeshBasicMaterial({ color: c }), 0, -0.606, y, false); c1.rotation.x = -Math.PI / 2; }
  for (const x of [-0.98, -0.02]) { d(new CylinderGeometry(0.03, 0.03, 1.0, 16), cer, x + 0.12, -0.1, -0.5); } const br = d(new CylinderGeometry(0.03, 0.03, 1.0, 16), cer, -0.38, 0.4, -0.5); br.rotation.z = Math.PI / 2;
  for (let i = 0; i < 11; i++) d(new BoxGeometry(0.008, 1.0, 0.008), M(0xe9f0fa), -0.84 + i * 0.092, -0.1, -0.72, false); for (let i = 0; i < 9; i++) d(new BoxGeometry(0.94, 0.008, 0.008), M(0xe9f0fa), -0.38, -0.55 + i * 0.115, -0.72, false);
  d(new CylinderGeometry(0.2, 0.09, 0.34, 28), zl, 3.62, 0.35, 0.1); d(new CylinderGeometry(0.03, 0.03, 0.22, 16), zl, 3.62, 0.08, 0.1); d(new RoundedBoxGeometry(0.3, 0.1, 0.3, 2, 0.02), M(0x1d468f), 3.62, -0.05, 0.1); d(new RoundedBoxGeometry(0.62, 0.52, 0.62, 3, 0.04), M(0xf5f9ff), 3.62, -0.36, 0.1);
  d = skupina('kultura'); const op = M(0x2d63c4, 0.85);   /* opona a stojací lampy */
  for (const s of [-1, 1]) for (let i = 0; i < 7; i++) d(new CylinderGeometry(0.17, 0.19, 6, 18), op, s * (4.75 - i * 0.25), 2.2, -2.35 + 0.1 * (i % 2));
  for (let i = 0; i < 18; i++) { const f = d(new SphereGeometry(0.36, 20, 14), op, -4.6 + i * 0.54, 3.72, -2.2); f.scale.set(1, 0.62 + 0.2 * (i % 2), 0.45); }
  d = skupina('pocasi'); const mr = M(0xffffff, 0.95);   /* oblaka nad studiem a slunce v kruhu */
  for (const [x, y, z, s] of [[-3.4, 3.1, -2.4, 0.8], [0.2, 3.35, -1.9, 0.6], [3.9, 3.3, -2.3, 0.75], [-0.35, 0.05, -2.3, 0.55]]) for (const [a, b, r] of [[0, 0, 0.5], [0.48, -0.05, 0.37], [-0.5, -0.07, 0.35], [0.2, 0.26, 0.35], [-0.2, 0.22, 0.32]]) d(new SphereGeometry(r * s, 20, 14), mr, x + a * s, y + b * s, z);
  d = skupina('region'); const ze = M(0x6fae5c, 0.85), zt = M(0x3f7d4c, 0.85);   /* zeleň v bílých truhlících */
  for (const x of [-0.42, 3.75]) { d(new RoundedBoxGeometry(0.6, 0.42, 0.5, 3, 0.05), M(0xf5f9ff), x, -0.4, -0.7); for (const [a, b, r, m] of [[0, 0.25, 0.34, ze], [0.2, 0.08, 0.25, zt], [-0.2, 0.1, 0.26, zt], [0.05, 0.52, 0.24, ze]]) d(new SphereGeometry(r, 18, 12), m, x + a, 0 + b, -0.7); }
  for (let i = 0; i < 5; i++) { d(new ConeGeometry(0.42 - i * 0.02, 1.5 + 0.25 * (i % 2), 18), i % 2 ? ze : zt, -4.2 + i * 0.62, 0.15, -2.5); }
}
/* 2.90 sváteční výzdoba studia (Silvestr, Nový rok): balónky, praporky a konfety; u smutných zpráv se nezapne */
let vyzdoba; const SVATECNI = [0xffffff, 0x2f6bd0, 0xf0b93a, 0x9cc8ff, 0xff8f86];
const M4 = new Matrix4(), KV = new Quaternion(), V1 = new Vector3(), V2 = new Vector3(), OSA = new Vector3(0.4, 1, 0.2).normalize(), OSAZ = new Vector3(0, 0, 1), NAHORU = new Vector3(0, 1, 0);
function dej(m, i, x, y, z, uhel = 0, a = 1, b = 1, c = 1, osa = OSAZ) { M4.compose(V1.set(x, y, z), KV.setFromAxisAngle(osa, uhel), V2.set(a, b, c)); m.setMatrixAt(i, M4); }
/* mnoho stejných kusů jedním kreslením (kvůli telefonům): D = [x, y, z, natočení, šířka, výška, hloubka, barva] */
function rada(kam, geo, mat, D) { const m = new InstancedMesh(geo, mat, D.length), c = new Color(); D.forEach((d, i) => { dej(m, i, d[0], d[1], d[2], d[3], d[4], d[5], d[6]); m.setColorAt(i, c.setHex(d[7])); }); m.frustumCulled = false; kam.add(m); return m; }
function postavVyzdobu() {
  vyzdoba = new Group(); vyzdoba.visible = false; S.add(vyzdoba); const koule = new SphereGeometry(0.24, 28, 20); koule.scale(1, 1.16, 1);
  const B = [[0.035, 0.3, -2, 1], [0.075, 0.42, -1.8, 0], [0.02, 0.5, -1.7, 2], [0.345, 0.3, -2, 2], [0.372, 0.44, -1.9, 1], [0.335, 0.52, -1.8, 3], [0.985, 0.62, -1.6, 1], [0.955, 0.75, -1.5, 2]].map(([px, py, z, i]) => { const p = bod(px, py, z); return [p.x, p.y, p.z, 0, 1, 1, 1, SVATECNI[i]]; });
  const nit = new CylinderGeometry(0.005, 0.005, 1.5, 5); nit.translate(0, -1, 0); const vl = new Shape(); vl.moveTo(-0.13, 0); vl.lineTo(0.13, 0); vl.lineTo(0, -0.27);
  Object.assign(vyzdoba.userData, { B, b: rada(vyzdoba, koule, new MeshStandardMaterial({ roughness: 0.16, metalness: 0.12 }), B), n: rada(vyzdoba, nit, new MeshBasicMaterial(), B.map((d) => [...d.slice(0, 7), 0xffffff])) });
  rada(vyzdoba, new ExtrudeGeometry(vl, { depth: 0.008, bevelEnabled: false }), new MeshStandardMaterial({ roughness: 0.4 }), Array.from({ length: 26 }, (_, i) => { const u = i / 25, p = bod(0.01 + 0.98 * u, -0.03 + 0.035 * Math.abs(Math.sin(u * Math.PI * 3)), -1.6); return [p.x, p.y, p.z, 0.22 * Math.cos(u * Math.PI * 3), 1, 1, 1, SVATECNI[[1, 0, 2, 3][i % 4]]]; }));
  vyzdoba.userData.k = konfety(vyzdoba, 90, 9, 5, -2.2, 1.6); }
function hybejVyzdobou(t) { const { B, b, n, k } = vyzdoba.userData; hybej(k, t, -0.6); B.forEach((d, i) => { const y = d[1] + 0.05 * Math.sin(t * 0.8 + i * 1.7), u = 0.05 * Math.sin(t * 0.6 + i); dej(b, i, d[0], y, d[2], u); dej(n, i, d[0], y, d[2], u); }); b.instanceMatrix.needsUpdate = n.instanceMatrix.needsUpdate = true; }
/* padající papírky */
function konfety(kam, n, sir, vys, z0, hl) { const D = Array.from({ length: n }, () => [(Math.random() - 0.5) * sir, Math.random() * vys, z0 + Math.random() * hl, 0.25 + Math.random() * 0.3, Math.random() * 6.28]), m = rada(kam, new PlaneGeometry(0.075, 0.045), new MeshStandardMaterial({ side: DoubleSide, roughness: 0.5 }), D.map((d, i) => [0, 0, 0, 0, 1, 1, 1, SVATECNI[i % 5]])); m.userData = { D, vys }; return m; }
function hybej(m, t, dolu) { const { D, vys } = m.userData; for (let i = 0; i < D.length; i++) { const d = D[i]; dej(m, i, d[0] + 0.16 * Math.sin(t * 1.3 + d[4]), ((d[1] - t * d[3]) % vys + vys) % vys + dolu, d[2], t * (1.5 + d[3] * 4) + d[4], 1, 1, 1, OSA); } m.instanceMatrix.needsUpdate = true; }

/* 2.90 samostatná sváteční scéna pro zastávky: město, ohňostroj, konfety a k tomu hodiny nebo balónkový letopočet */
let F = null;
const kr = (x, y, r, a, b, n = 18) => Array.from({ length: n }, (_, i) => { const u = (a + (b - a) * i / (n - 1)) * Math.PI / 180; return [x + r * Math.cos(u), y + r * Math.sin(u)]; });
const CISLICE = { 0: [kr(0, 0, 1, 90, 450, 26).map(([x, y]) => [0.5 + 0.47 * x, 0.8 + 0.8 * y])], 1: [[[0.2, 1.25], [0.55, 1.6]], [[0.55, 1.6], [0.55, 0]]], 2: [[...kr(0.5, 1.13, 0.47, 165, -25), [0, 0]], [[0, 0], [1, 0]]], 3: [kr(0.46, 1.21, 0.39, 150, -90), kr(0.46, 0.41, 0.42, 90, -150)],
  4: [[[0.7, 0], [0.7, 1.6]], [[0.7, 1.6], [0, 0.5]], [[0, 0.5], [1, 0.5]]], 5: [[[0.9, 1.6], [0.16, 1.6]], [[0.16, 1.6], [0.1, 0.88]], kr(0.46, 0.49, 0.49, 130, -140)], 6: [kr(0.5, 0.48, 0.46, 0, 360, 24), [[0.04, 0.5], [0.12, 1], [0.38, 1.4], [0.75, 1.6]]], 7: [[[0, 1.6], [1, 1.6]], [[1, 1.6], [0.35, 0]]],
  8: [kr(0.5, 1.22, 0.37, 0, 360, 24), kr(0.5, 0.43, 0.44, 0, 360, 24)], 9: [kr(0.5, 1.12, 0.46, 0, 360, 24), [[0.96, 1.1], [0.88, 0.6], [0.62, 0.2], [0.25, 0]]] };
function postavSlavnost() {
  const T = new Scene(), C = new PerspectiveCamera(30, 16 / 9, 0.1, 60), M = (c, r = 0.5, m = 0) => new MeshStandardMaterial({ color: c, roughness: r, metalness: m }), G = (geo, mat, x, y, z, kam = T) => { const m = new Mesh(geo, mat); m.position.set(x, y, z); kam.add(m); return m; };
  T.background = prechod(16, 256, (g, a, v) => { const p = g.createLinearGradient(0, 0, 0, v); p.addColorStop(0, '#3f7fd8'); p.addColorStop(0.62, '#9cc4f2'); p.addColorStop(1, '#e6f0fc'); g.fillStyle = p; g.fillRect(0, 0, a, v); }); T.environment = S.environment; T.environmentIntensity = 0.55;
  T.add(new HemisphereLight(0xffffff, 0xb9d0f0, 1.1)); const sl = new DirectionalLight(0xffffff, 1.5); sl.position.set(-4, 6, 7); T.add(sl);
  /* město pod sněhem: domy, zasněžené střechy a rozsvícená okna */
  const domy = [], strechy = [], okna = []; let s = 7; const R1 = () => (s = (s * 16807) % 2147483647) / 2147483647;
  for (let ra = 0; ra < 2; ra++) for (let x = -9.5; x < 9.5;) { const w = 0.8 + R1() * 0.7, h = 0.8 + R1() * 1.5 + ra * 0.5, z = -2.5 - ra * 2.2; domy.push([x + w / 2, -3.3 + h / 2, z, 0, w, h, 0.9, ra ? 0xcfe0f7 : 0xf3f8ff]); strechy.push([x + w / 2, -3.3 + h + 0.03, z, 0, w + 0.08, 0.1, 0.98, 0xffffff]);
    if (!ra) for (let i = 0; i < Math.floor(w / 0.3); i++) for (let j = 0; j < Math.floor(h / 0.36); j++) okna.push([x + 0.22 + i * 0.28, -3.3 + 0.35 + j * 0.34, z + 0.46, 0, 1, 1, 1, R1() > 0.45 ? 0xffd97a : 0x7fb0ee]); x += w + 0.12; }
  const kvadr = new RoundedBoxGeometry(1, 1, 1, 2, 0.04); rada(T, kvadr, M(0xffffff, 0.8), domy); rada(T, kvadr, M(0xffffff, 0.9), strechy); rada(T, new PlaneGeometry(0.13, 0.18), new MeshBasicMaterial(), okna);
  const ze = G(new PlaneGeometry(40, 14), M(0xffffff, 0.9), 0, -3.25, 1); ze.rotation.x = -Math.PI / 2;
  /* ohňostroj: paprsky jedné rakety vylétnou, zpomalí a ztenčí se */
  const NR = 9, NP = 46, smer = [], otoc = [], ra = [], BO = [0xffffff, 0xffd257, 0xd6ecff, 0xff9c90], bar = [];
  for (let i = 0; i < NP; i++) { const y = 1 - 2 * (i + 0.5) / NP, r = Math.sqrt(1 - y * y), f = i * 2.39996, v = new Vector3(Math.cos(f) * r, y, Math.sin(f) * r * 0.5); smer.push(v); otoc.push(new Quaternion().setFromUnitVectors(NAHORU, v.clone().normalize())); }
  for (let k = 0; k < NR; k++) { ra.push({ f: k * 0.71, p: 2.6 + (k % 3) * 0.45, k }); for (let i = 0; i < NP; i++) bar.push([0, 0, 0, 0, 0, 0, 0, BO[(k + (i % 5 === 0 ? 1 : 0)) % 4]]); }
  const pap = rada(T, new CylinderGeometry(0.034, 0.014, 1, 6), new MeshBasicMaterial(), bar), hl = rada(T, new SphereGeometry(0.078, 10, 8), new MeshBasicMaterial(), bar);
  /* hodiny se skutečným časem */
  const hod = new Group(); hod.position.set(3.05, 0.25, 0.6); T.add(hod); const kola = G(new CylinderGeometry(1.72, 1.72, 0.16, 72), M(0xdfeafa, 0.45), 0, 0, 0, hod); kola.rotation.x = Math.PI / 2; G(new TorusGeometry(1.78, 0.14, 24, 96), M(0x2457b8, 0.2, 0.25), 0, 0, 0.04, hod); G(new TorusGeometry(1.6, 0.025, 10, 96), M(0xf0b93a, 0.25, 0.5), 0, 0, 0.1, hod);
  rada(hod, new BoxGeometry(1, 1, 0.04), M(0xffffff, 0.4), Array.from({ length: 60 }, (_, i) => { const v = i % 5 === 0, u = i * Math.PI / 30, r = v ? 1.36 : 1.44; return [Math.sin(u) * r, Math.cos(u) * r, 0.1, -u, v ? 0.075 : 0.022, v ? 0.26 : 0.1, 1, v ? 0x2457b8 : 0x8fb6ea]; }));
  const ruc = (w, d, b, z) => { const g = new RoundedBoxGeometry(w, d, 0.05, 2, 0.02); g.translate(0, d / 2 - 0.14, 0); return G(g, M(b, 0.3), 0, 0, z, hod); }, rh = ruc(0.12, 1, 0x12305c, 0.15), rm = ruc(0.085, 1.42, 0x12305c, 0.2), rs = ruc(0.03, 1.55, 0xe0554a, 0.25); G(new SphereGeometry(0.1, 20, 14), M(0xf0b93a, 0.25, 0.5), 0, 0, 0.27, hod);
  const cis = new Group(); T.add(cis); F = { T, C, pap, hl, smer, otoc, ra, hod, rh, rm, rs, cis, kon: konfety(T, 200, 13, 8, -1.5, 4.5), rok: 0, NP }; }
function letopocet(r) {   /* nafukovací číslice: silná trubka po obrysu, zaoblené konce */
  if (F.rok === r) return; F.cis.traverse((m) => m.geometry && m.geometry.dispose()); F.rok = r; F.cis.clear(); const Mt = [0x2f6bd0, 0xf3bd3c].map((c) => new MeshStandardMaterial({ color: c, roughness: 0.18, metalness: 0.3 })), kon = new SphereGeometry(0.17, 18, 14), z = String(r);
  [...z].forEach((d, i) => { const g = new Group(); for (const p of CISLICE[d]) { const b = p.map(([x, y]) => new Vector3(x - 0.5, y - 0.8, 0)), kruhova = b[0].distanceTo(b[b.length - 1]) < 0.01 && b.length > 5; if (kruhova) b.pop(); g.add(new Mesh(new TubeGeometry(new CatmullRomCurve3(b, kruhova, 'centripetal'), kruhova ? 60 : 44, 0.17, 18, kruhova), Mt[i % 2])); if (!kruhova) for (const v of [b[0], b[b.length - 1]]) { const m = new Mesh(kon, Mt[i % 2]); m.position.copy(v); g.add(m); } }
    g.position.x = (i - (z.length - 1) / 2) * 1.36; g.userData.i = i; F.cis.add(g); }); F.cis.position.set(2.75, 0.35, 0.6); F.cis.scale.setScalar(0.92); }
function kresliSlavnost(A, t) {
  if (!velikost(A)) return; const { C, hod, cis } = F, e = 1 - Math.pow(1 - Math.min(1, t / 1.6), 3);
  C.position.set(0.5 * Math.sin(t * 0.22), 0.15 + 0.1 * Math.sin(t * 0.3), 12.2 + 2.2 * (1 - e)); C.lookAt(0, 0.05, 0);
  F.ra.forEach(({ f, p, k }) => { const T0 = t + f + 1.2, a = (T0 % p) / p, kolo = Math.floor(T0 / p), g = Math.sin(kolo * 12.9 + k * 78.2) * 43758.5, h = g - Math.floor(g), g2 = Math.sin(kolo * 39.3 + k * 11.1) * 24634.6, h2 = g2 - Math.floor(g2), x = -7 + 14 * ((k + h) / F.ra.length), y = 0.9 + 2 * h2 - 0.9 * a * a, z = -4.5 - 2 * h, R0 = 1.5 + 0.9 * h2, r = R0 * (1 - Math.exp(-4.5 * a)), d = R0 * 0.55 * Math.exp(-3 * a) * Math.min(1, a * 9), w = Math.pow(Math.max(0, 1 - a), 0.6);
    for (let i = 0; i < F.NP; i++) { const s = F.smer[i], n = k * F.NP + i; M4.compose(V1.set(x + s.x * (r - d / 2), y + s.y * (r - d / 2), z + s.z * r), F.otoc[i], V2.set(w, Math.max(0.001, d), w)); F.pap.setMatrixAt(n, M4); dej(F.hl, n, x + s.x * r, y + s.y * r, z + s.z * r, 0, w, w, w); } }); F.pap.instanceMatrix.needsUpdate = F.hl.instanceMatrix.needsUpdate = true;
  hod.visible = A.typ === 'hodiny'; cis.visible = A.typ === 'cislice'; hybej(F.kon, t, -4);
  if (hod.visible) { const m = A.cas(), v = (m / 1000) % 60, sk = Math.floor(v) + Math.min(1, (v % 1) * 6) - 1; F.rs.rotation.z = -sk * Math.PI / 30; F.rm.rotation.z = -((m / 60000) % 60) * Math.PI / 30; F.rh.rotation.z = -((m / 3600000) % 12) * Math.PI / 6; hod.rotation.set(0.05 * Math.sin(t * 0.5), -0.26 + 0.12 * Math.sin(t * 0.6), 0); hod.scale.setScalar(0.6 + 0.4 * e); }
  if (cis.visible) { const o = t - (A.od || 0); cis.children.forEach((g) => { const u = klid.matches ? 1 : Math.min(1, Math.max(0, (o - 0.15 * g.userData.i) / 0.8)), q = 1 - Math.pow(1 - u, 3); g.scale.setScalar(Math.max(0.001, q * (1 + 0.12 * Math.sin(u * Math.PI)))); g.position.y = 0.09 * Math.sin(t * 1.4 + g.userData.i * 1.1); g.rotation.set(0, 0.22 * Math.sin(t * 0.8 + g.userData.i), 0.05 * Math.sin(t * 1.1 + g.userData.i * 2)); }); }
  R.render(F.T, C); }
/* prostorová mapa krajů místo obrazu na velké obrazovce: kraj s výstrahou se zvedne a zbarví podle stupně */
const STUPEN = [0xe4eefb, 0xf4c62f, 0xf07f1e, 0xd62b2b];
function postavMapu() {
  mapa = new Group(); mapa.visible = false; mapa.position.set(stred.x, stred.y + 0.4, ZED + 0.12); mapa.rotation.x = -0.42; S.add(mapa); mapa.userData = {}; const Q1 = 0.76, bod2 = (p) => [(p[0] - 15.47) * 0.6455 * Q1, (p[1] - 49.8) * Q1];
  for (const [k, polys] of Object.entries(KRAJE)) { const G = []; for (const r of polys) { const t = new Shape(); r[0].forEach((p, i) => t[i ? 'lineTo' : 'moveTo'](...bod2(p))); for (const d of r.slice(1)) { const h = new Path(); d.forEach((p, i) => h[i ? 'lineTo' : 'moveTo'](...bod2(p))); t.holes.push(h); }
      G.push(new ExtrudeGeometry(t, { depth: 0.12, bevelEnabled: true, bevelSize: 0.008, bevelThickness: 0.01, bevelSegments: 2, bevelOffset: -0.012 })); }
    const m = new Mesh(G[0], new MeshStandardMaterial({ color: STUPEN[0], roughness: 0.4 })); m.castShadow = m.receiveShadow = true; mapa.add(m); mapa.userData[k] = m; } }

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
const V = new Vector3(), C1 = new Vector3(), C2 = new Vector3(), CB = new Color();
function naObraz(v, A) { V.copy(v).project(K); return { x: (V.x + 1) / 2 * A.w, y: (1 - V.y) / 2 * A.h }; }
function kresli(A, t) {
  if (!velikost(A)) return;
  /* nájezd kamery (z obrazovky, shora, ze strany nebo krátký dojezd), potom pomalé plutí; ve znělce jede kamera od obrazovky do studia */
  const n = Math.min(1, Math.max(0, t - A.stoj) / A.najezd), e = n < 0.5 ? 4 * n * n * n : 1 - Math.pow(2 - 2 * n, 3) / 2, p = Math.max(0, t - A.stoj);
  C1.set(KAM.x + 0.2 * Math.sin(p * 0.13 + A.strana) * e, KAM.y + 0.035 * Math.sin(p * 0.21), KAM.z - 0.012 * Math.min(p, 24)); K.position.lerpVectors(A.z0, C1, e); K.position.y += A.oblouk * Math.sin(Math.PI * e); C2.lerpVectors(A.c0, CIL, e); K.lookAt(C2); K.updateMatrixWorld();
  if (A.mapa) { let po = 0; for (const k in A.mapa) { const m = mapa.userData[k], u = Math.min(1, Math.max(0, (t - 1.2 - 0.12 * po++) / 0.9)), q = u * u * (3 - 2 * u); if (m) { m.scale.z = 1 + 2.6 * q; m.material.color.setHex(STUPEN[0]).lerp(CB.setHex(STUPEN[A.mapa[k]] || STUPEN[1]), q); } } mapa.rotation.z = 0.03 * Math.sin(t * 0.3); if (t < 5) R.shadowMap.needsUpdate = true; }
  if (vyzdoba.visible) hybejVyzdobou(t);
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
    if (A.typ) { if (uroven < 2 || A.sn % (uroven === 3 ? 15 : 2) === 0) kresliSlavnost(A, klid.matches ? 9 : A.t); }   /* sváteční scéna: hodiny musí jít i na slabém zařízení */
    else if (uroven < 2 || A.sn % 2 === 0) if (uroven < 3 || !A.hotovo) { kresli(A, uroven === 3 ? 9 : A.t); A.hotovo = uroven === 3; }
  } else pred = 0;
  klic = requestAnimationFrame(smycka); }

/* podoba studia a začátek pohybu kamery */
let NAJ = 0;
function nastav(A, o) {
  for (const k in styly) styly[k].visible = k === o.styl && !(A.mapa && k === 'pocasi'); kruhMat.color.setHex(STYL[o.styl] || STYL.zpravy);
  vyzdoba.visible = !!o.slavnost; mapa.visible = !!A.mapa; A.obraz.style.visibility = A.mapa ? 'hidden' : ''; for (const k in mapa.userData) { mapa.userData[k].scale.z = 1; mapa.userData[k].material.color.setHex(STUPEN[0]); }
  R.shadowMap.needsUpdate = true;
  const zObr = new Vector3(stred.x, stred.y, ZED + (stred.vyska / 2) / Math.tan((FOV * Math.PI) / 360) * 0.97), d = o.znelka ? 4 : NAJ++ % 4;
  if (o.znelka) Object.assign(A, { z0: zObr, c0: stred.clone(), stoj: Math.max(1.2, o.znelka * 0.5), najezd: Math.min(3, o.znelka * 0.5), oblouk: 0.55 });
  else if (d === 0) Object.assign(A, { z0: zObr, c0: stred.clone(), stoj: 1.1, najezd: 2.4, oblouk: 0.25 });   /* nejdřív obraz k tématu, potom studio */
  else if (d === 1) Object.assign(A, { z0: new Vector3(KAM.x + 0.7 * A.strana, KAM.y + 0.1, KAM.z + 0.45), c0: CIL.clone(), najezd: 2.4 });
  else if (d === 2) Object.assign(A, { z0: new Vector3(0.6 * A.strana, 3.3, 8.6), c0: new Vector3(0, 1.2, 0), najezd: 3 });   /* shora */
  else Object.assign(A, { z0: new Vector3(-2.2, 1.7, 6.4), c0: new Vector3(-0.5, 1.45, -0.5), najezd: 2.8 });   /* od moderátora */
}
const stav = window.NTV3D = {
  verze: '2.90', lze: false, zapnuto: true, fps: 0, uroven: 0,
  /* o = { obraz: SVG scéna k tématu, postava: prvek s moderátorem, kx, ky: jeho kotva v podílu obrazu } */
  pripoj(el, o) {
    if (!stav.lze || !stav.zapnuto) return null;
    const A = { el, obraz: o.obraz, postava: o.postava, kx: o.kx, ky: o.ky, t: klid.matches ? 9 : 0, sn: 0, bezi: true, strana: (stav.poradi = -(stav.poradi || 1)), mapa: o.mapa || null, stoj: 0, najezd: 2.6, oblouk: 0 };
    nastav(A, o);
    K.position.copy(KAM); K.lookAt(CIL); K.updateMatrixWorld(); A.kotva = bod(o.kx, o.ky, -0.35);
    A.vpredu = document.createElement('canvas'); A.g = A.vpredu.getContext('2d');
    const css = 'position:absolute;inset:0;width:100%;height:100%;display:block;pointer-events:none;'; R.domElement.style.cssText = css; A.vpredu.style.cssText = css;
    el.insertBefore(R.domElement, el.firstChild); A.postava.after(A.vpredu); A.obraz.style.transformOrigin = '0 0'; A.postava.style.transformOrigin = '50% 60%';
    if (Q.has('fps')) { A.cedule = document.createElement('div'); A.cedule.style.cssText = 'position:absolute;left:1cqw;top:6cqw;z-index:9;background:#12305c;color:#fff;font:700 14px system-ui;padding:4px 8px;border-radius:5px'; el.append(A.cedule); }
    akt = A; pred = 0; try { kresli(A, A.t); } catch (e) { stav.lze = false; akt = null; A.vpredu.remove(); R.domElement.remove(); return null; }
    if (klid.matches) A.bezi = false; else if (!klic) klic = requestAnimationFrame(smycka);
    if (window.ResizeObserver) new ResizeObserver(() => { if (akt === A && (!A.bezi || uroven === 3)) kresli(A, uroven === 3 ? 9 : A.t); }).observe(el);
    return { bezi(b) { if (!klid.matches) A.bezi = b; }, OBR }; },
  /* o = { typ: hodiny | cislice | parta, rok, cas(): pražský čas v ms } */
  slavnost(el, o) {
    if (!stav.lze || !stav.zapnuto) return null;
    if (!F) postavSlavnost(); letopocet(o.rok);
    const A = { el, typ: o.typ, cas: o.cas, t: klid.matches ? 9 : 0, sn: 0, bezi: true, vpredu: { width: 0, height: 0 } };
    R.domElement.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;display:block;pointer-events:none;'; el.insertBefore(R.domElement, el.firstChild);
    akt = A; pred = 0; try { kresliSlavnost(A, A.t); } catch (e) { stav.lze = false; akt = null; R.domElement.remove(); return null; }
    if (!klic) klic = requestAnimationFrame(smycka);
    return { bezi(b) { A.bezi = b; }, typ(x) { A.typ = x; A.od = A.t; } }; } };

try {
  R = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance', failIfMajorPerformanceCaveat: !VYNUCENO });
  R.outputColorSpace = SRGBColorSpace; R.toneMapping = NoToneMapping; R.shadowMap.enabled = true; R.shadowMap.type = PCFShadowMap; postav(); stav.lze = true;
  R.domElement.addEventListener('webglcontextlost', (e) => { e.preventDefault(); stav.lze = false; });
} catch (e) { stav.lze = false; }
