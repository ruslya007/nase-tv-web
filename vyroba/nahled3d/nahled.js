// FreeCZTV 2.30b – náhled 3D studia nad společným formátem scény (production230 / scena230.json).
// Jen náhled pro režii a kontrolu kamer: žádné tvrzení o fotorealismu, finální obraz dělá renderer.
// Souřadnice: Y nahoru, metry, FOV ve stupních, yaw ve stupních kolem osy Y.
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const parametry = new URLSearchParams(location.search);
const zdroj = parametry.get('scena') || '../portal074-monitor/scena230.json';
const zaloha = '../portal074-monitor/demo230.json';
const JIZDA = 2.0;                       // délka jízdy kamery (prechod "jizda"), s

const canvas = document.getElementById('scena');
const renderer = new THREE.WebGLRenderer({ canvas, antialias: true });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
renderer.shadowMap.enabled = true;
const scene = new THREE.Scene();
scene.background = new THREE.Color(0xeef4fb);
const camera = new THREE.PerspectiveCamera(45, 16 / 9, 0.05, 100);
const ovladani = new OrbitControls(camera, canvas); ovladani.enabled = false;
scene.add(new THREE.HemisphereLight(0xffffff, 0xdbe8f8, 2.2));
const slunce = new THREE.DirectionalLight(0xffffff, 1.4); slunce.position.set(3, 6, 5); slunce.castShadow = true; scene.add(slunce);

const $ = id => document.getElementById(id);
const v3 = a => new THREE.Vector3(...a);
let projekt, herci = Object.create(null), stena, hraje = false, cas = 0, posledni = performance.now();

async function nacti() {
  for (const url of [zdroj, zaloha]) {
    try { const r = await fetch(url, { cache: 'no-store' }); if (r.ok) return [await r.json(), url]; } catch (e) { /* další zdroj */ }
  }
  throw new Error('Scénu se nepodařilo načíst. Spusťte Nahled3D.cmd ve složce vyroba.');
}

function zkontroluj(p) {
  // stejná pravidla jako production230.validate (zrcadlo kvůli náhledu bez Pythonu)
  if (p.version !== 1 || !Array.isArray(p.shots) || !p.shots.length) throw new Error('neplatná scéna');
  let posl = 0;
  for (const s of p.shots) {
    if (Math.abs(s.start - posl) > 1e-6 || !(s.start < s.end) || !(s.camera in p.cameras)) throw new Error('záběry nenavazují nebo chybí kamera');
    posl = s.end;
  }
  if (Math.abs(posl - p.duration) > 1e-6) throw new Error('časová osa neodpovídá délce');
}

function postavStudio(p) {
  const objekty = p.studio?.objects?.length ? p.studio.objects : [
    { center: [0, -0.1, 0], size: [12, 0.2, 10], color: [0.86, 0.9, 0.95] },
    { center: [0, 2.5, -4.9], size: [12, 5, 0.2], color: [0.8, 0.87, 0.96] },
    { center: [0, 0.55, -0.6], size: [2.8, 1.1, 0.9], color: [0.55, 0.7, 0.9] }];
  for (const o of objekty) {
    const m = new THREE.Mesh(new THREE.BoxGeometry(...o.size), new THREE.MeshStandardMaterial({ color: new THREE.Color().setRGB(...o.color, THREE.SRGBColorSpace), roughness: 0.85 }));
    m.position.set(...o.center); m.castShadow = m.receiveShadow = true; scene.add(m);
  }
  // mediální stěna (textura z wall.asset, jinak bílomodrá zástupná grafika)
  const cv = document.createElement('canvas'); cv.width = 1024; cv.height = 576;
  const g = cv.getContext('2d'); g.fillStyle = '#2457B8'; g.fillRect(0, 0, 1024, 576);
  g.fillStyle = '#fff'; g.font = 'bold 84px system-ui'; g.fillText('Naše TV', 60, 150);
  g.font = '44px system-ui'; g.fillText('mediální stěna – zástupná grafika', 60, 260);
  stena = new THREE.Mesh(new THREE.PlaneGeometry(5.0, 2.8), new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(cv) }));
  stena.position.set(2.6, 2.5, -4.62); scene.add(stena);
}

function herec(id, info) {
  // zástupná postava: billboard s portrétem (pokud je k dispozici), jinak silueta
  const sk = new THREE.Group();
  const mat = new THREE.MeshBasicMaterial({ transparent: true, color: 0xffffff });
  const plocha = new THREE.Mesh(new THREE.PlaneGeometry(0.9, 1.35), mat); plocha.position.y = 1.45; sk.add(plocha);
  const cv = document.createElement('canvas'); cv.width = 256; cv.height = 384; const f = cv.getContext('2d');
  f.fillStyle = '#13305E'; f.beginPath(); f.ellipse(128, 340, 110, 120, 0, Math.PI, 0); f.fill();
  f.fillStyle = '#f1d3c0'; f.beginPath(); f.ellipse(128, 120, 52, 66, 0, 0, 7); f.fill();
  f.fillStyle = '#2457B8'; f.font = 'bold 26px system-ui'; f.textAlign = 'center'; f.fillText(id, 128, 30);
  mat.map = new THREE.CanvasTexture(cv);
  if (info?.portrait) new THREE.TextureLoader().load('../' + info.portrait, t => { t.colorSpace = THREE.SRGBColorSpace; mat.map = t; mat.needsUpdate = true;
    const a = t.image.height / t.image.width; plocha.scale.set(1, a * 0.9 / 1.35 * 1.5, 1);
    // maska postavy (maska.png vedle portrétu) → průhledné pozadí, pokud sedí rozměrem
    new THREE.TextureLoader().load('../' + info.portrait.replace('portret.png', 'maska.png'), m => {
      if (m.image.width === t.image.width && m.image.height === t.image.height) { mat.alphaMap = m; mat.alphaTest = 0.4; mat.needsUpdate = true; } }, undefined, () => {});
  }, undefined, () => {});
  scene.add(sk); return { skupina: sk, plocha };
}

function zaberV(t) {
  const s = projekt.shots; let i = s.findIndex(x => x.start <= t && t < x.end); if (i < 0) i = s.length - 1; return i;
}

function nastavKameru(t) {
  const i = zaberV(t), z = projekt.shots[i], c = projekt.cameras[z.camera];
  const pred = i > 0 ? projekt.cameras[projekt.shots[i - 1].camera] : c;
  let u = z.transition === 'jizda' ? Math.min(1, (t - z.start) / JIZDA) : 1; u = u * u * (3 - 2 * u);
  camera.position.lerpVectors(v3(pred.position), v3(c.position), u);
  camera.lookAt(new THREE.Vector3().lerpVectors(v3(pred.target), v3(c.target), u));
  camera.fov = pred.fov + (c.fov - pred.fov) * u; camera.updateProjectionMatrix();
  return { z, u };
}

let wallKey, wallGeneration=0, wallDefault;
function updateWall(asset) {
  if (asset===wallKey) return;
  wallKey=asset;
  const generation=++wallGeneration;
  wallDefault ||= stena.material.map;
  const old=stena.material.map;
  stena.material.map=wallDefault;
  if(old!==wallDefault) old.dispose();
  if(typeof asset!=='string' || !/^[a-zA-Z0-9_./-]+\.(png|jpe?g)$/i.test(asset) || asset.split('/').includes('..') || asset.startsWith('/')) return;
  new THREE.TextureLoader().load('../'+asset, texture=>{
    if(generation!==wallGeneration){texture.dispose();return;}
    texture.colorSpace=THREE.SRGBColorSpace;
    stena.material.map=texture;
    stena.material.needsUpdate=true;
  },undefined,()=>{});
}
function snimek(t) {
  const { z, u } = ovladani.enabled ? { z: projekt.shots[zaberV(t)], u: 1 } : nastavKameru(t);
  updateWall(z.wall?.asset);
  for(const h of Object.values(herci)) h.skupina.visible=false;
  for (const a of z.actors || []) {
    const h = herci[a.id]; if (!h) continue;
    h.skupina.visible=true;
    h.skupina.position.set(...a.position); h.skupina.rotation.y = THREE.MathUtils.degToRad(a.yaw || 0);
    h.plocha.lookAt(camera.position.x, h.plocha.getWorldPosition(new THREE.Vector3()).y, camera.position.z);
  }
  const detail = (projekt.detail || []).filter(d => d.od <= t).pop();
  $('stitek').textContent = `Kamera: ${z.camera}${z.transition === 'jizda' && u < 1 ? ' (jízda)' : ''}${detail?.detail ? ' · 2D detail' : ''}`;
  $('stav').textContent = `${t.toFixed(1)} / ${projekt.duration.toFixed(1)} s`;
  const d = (projekt.rezie?.duvody || []).filter(x => parseFloat(x) <= t + 0.05).pop();
  $('duvod').textContent = d ? 'Režie: ' + d : (projekt.rezie?.profil ? 'Profil: ' + projekt.rezie.profil : '');
}

function velikost() {
  const w = canvas.clientWidth, h = canvas.clientHeight;
  renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix();
}

function smycka(ted) {
  requestAnimationFrame(smycka);
  if (hraje) { cas += (ted - posledni) / 1000; if (cas >= projekt.duration) cas = 0; $('cas').value = cas; }
  posledni = ted; snimek(cas); if (ovladani.enabled) ovladani.update(); renderer.render(scene, camera);
}

try {
  const [p, url] = await nacti(); zkontroluj(p); projekt = p;
  document.title = `Náhled 3D – ${url.split('/').pop()}`;
  postavStudio(p);
  for (const [id, info] of Object.entries(p.actors || {})) herci[id] = herec(id, info);
  $('cas').max = p.duration;
  $('cas').oninput = e => { cas = +e.target.value; };
  $('hraj').onclick = () => { hraje = !hraje; $('hraj').textContent = hraje ? '⏸ Pauza' : '▶ Přehrát'; };
  $('volna').onclick = () => { ovladani.enabled = !ovladani.enabled; $('volna').textContent = ovladani.enabled ? 'Kamery režie' : 'Volná kamera'; };
  addEventListener('resize', velikost); velikost(); requestAnimationFrame(smycka);
} catch (e) {
  $('duvod').textContent = 'Chyba: ' + e.message;
}
