<?php
/* Naše hokejová liga – fanouškovské fórum klubů s PREMODERACÍ.
   Příspěvek se po odeslání uloží jako „čeká“ a veřejně se zobrazí až po schválení studiem (relace ntv_ok, stejná jako u reklam a autopilota).
   Úložiště: stejné soubory s GUARD hlavičkou jako ostatní vysílací data (lib/vstore.php). Neukládá se IP ani žádná identita, jen jméno, které divák vyplní.
   Liga je vymyšlená: příspěvky jsou názory diváků, ne zprávy; odkazy, e-maily a telefony se nepřijímají. */
require_once __DIR__ . '/../lib/vstore.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
const FO_CLUBS = 12, FO_MAX_PENDING = 150, FO_KEEP = 400;
$FO = __DIR__ . '/../data/forum'; if (!is_dir($FO)) @mkdir($FO, 0755, true);
function out($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function fo_locked($fn) { global $FO; $lk = fopen("$FO/forum.lock", 'c'); flock($lk, LOCK_EX); $D = vs_json("$FO/forum.json.php", ['items' => []]); $r = $fn($D);
  if ($r !== false) { if (count($D['items']) > FO_KEEP) { uasort($D['items'], function ($a, $b) { return $b['ts'] <=> $a['ts']; }); $D['items'] = array_slice($D['items'], 0, FO_KEEP, true); } vs_put("$FO/forum.json.php", $D); }
  flock($lk, LOCK_UN); return $r; }
function fo_all() { global $FO; return vs_json("$FO/forum.json.php", ['items' => []])['items']; }
session_start(); $studio = !empty($_SESSION['ntv_ok']); session_write_close();
$a = $_GET['a'] ?? ''; $b = json_decode((string)file_get_contents('php://input'), true) ?: [];
if ($a === 'seznam') { $k = (int)($_GET['k'] ?? -1); if ($k < 0 || $k >= FO_CLUBS) out(['ok' => false, 'error' => 'Neznámý klub.']);
  $L = array_values(array_filter(fo_all(), function ($p) use ($k) { return $p['stav'] === 'schvaleno' && $p['k'] === $k; })); usort($L, function ($x, $y) { return $y['ts'] <=> $x['ts']; });
  out(['ok' => true, 'posts' => array_map(function ($p) { return ['jmeno' => $p['jmeno'], 'text' => $p['text'], 'ts' => $p['ts']]; }, array_slice($L, 0, 50))]); }
if ($a === 'posli') {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Jen POST.']);
  if (!empty($b['web'])) out(['ok' => true, 'msg' => 'Příspěvek čeká na schválení.']);   /* honeypot: robot vyplnil skryté pole – tváříme se, že vše proběhlo, nic se neuloží */
  $k = (int)($b['k'] ?? -1); $jm = vs_clean($b['jmeno'] ?? '', 30); $tx = vs_clean($b['text'] ?? '', 600);
  if ($k < 0 || $k >= FO_CLUBS) out(['ok' => false, 'error' => 'Neznámý klub.']);
  if (empty($b['souhlas'])) out(['ok' => false, 'error' => 'Potvrďte, že příspěvek smí být po schválení zveřejněn.']);
  if (mb_strlen($tx, 'UTF-8') < 10) out(['ok' => false, 'error' => 'Příspěvek je příliš krátký (aspoň 10 znaků).']);
  if (preg_match('~https?:|www\.|\.(cz|com|net|org|sk|eu)\b|@|\+?\d[\d \-]{7,}~iu', $tx . ' ' . $jm)) out(['ok' => false, 'error' => 'Odkazy, e-maily a telefonní čísla se v příspěvcích nepřijímají.']);
  if ($jm === '') $jm = 'Fanoušek';
  $id = bin2hex(random_bytes(6));
  $r = fo_locked(function (&$D) use ($id, $k, $jm, $tx) { $pend = 0; foreach ($D['items'] as $p) if ($p['stav'] === 'ceka') $pend++; if ($pend >= FO_MAX_PENDING) return 'plno';
    foreach ($D['items'] as $p) if ($p['k'] === $k && $p['text'] === $tx) return 'duplicita';
    $D['items'][$id] = ['id' => $id, 'k' => $k, 'jmeno' => $jm, 'text' => $tx, 'ts' => time(), 'stav' => 'ceka']; return 'ok'; });
  if ($r === 'plno') out(['ok' => false, 'error' => 'Fronta ke schválení je plná, zkuste to později.']);
  if ($r === 'duplicita') out(['ok' => false, 'error' => 'Stejný příspěvek už byl odeslán.']);
  out(['ok' => true, 'msg' => 'Příspěvek čeká na schválení redakcí. Veřejně se zobrazí až po schválení.']); }
/* ---- od tohoto místa jen studio ---- */
if (!$studio) out(['ok' => false, 'error' => 'Jen pro studio.']);
if ($a === 'cekajici') { $L = array_values(array_filter(fo_all(), function ($p) { return $p['stav'] === 'ceka'; })); usort($L, function ($x, $y) { return $x['ts'] <=> $y['ts']; }); out(['ok' => true, 'items' => $L]); }
if ($a === 'rozhodni') { $id = vs_slug($b['id'] ?? '', 16); $ano = !empty($b['ano']);
  $r = fo_locked(function (&$D) use ($id, $ano) { if (!isset($D['items'][$id]) || $D['items'][$id]['stav'] !== 'ceka') return false; $D['items'][$id]['stav'] = $ano ? 'schvaleno' : 'zamitnuto'; $D['items'][$id]['rozh'] = time(); return true; });
  out(['ok' => $r === true, 'error' => $r === true ? null : 'Příspěvek už není ve frontě.']); }
if ($a === 'admin') { header('Content-Type: text/html; charset=utf-8');
  echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fórum – schvalování</title><body style="font:16px system-ui;max-width:760px;margin:1rem auto;padding:0 1rem"><h1>Fórum klubů – čeká na schválení</h1><div id="l">Načítám…</div><script>
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c];});}
function load(){fetch("?a=cekajici").then(function(r){return r.json();}).then(function(j){var l=document.getElementById("l");if(!j.ok){l.textContent=j.error;return;}if(!j.items.length){l.textContent="Nic nečeká.";return;}
 l.innerHTML=j.items.map(function(p){return "<div style=\"border:1px solid #ccc;border-radius:8px;padding:.6rem;margin:.6rem 0\"><b>"+esc(p.jmeno)+"</b> · klub č. "+(p.k+1)+" · "+new Date(p.ts*1000).toLocaleString("cs-CZ")+"<p>"+esc(p.text)+"</p><button data-i=\""+p.id+"\" data-a=\"1\">Schválit</button> <button data-i=\""+p.id+"\" data-a=\"0\">Zamítnout</button></div>";}).join("");});}
document.addEventListener("click",function(e){var b=e.target.closest("button[data-i]");if(!b)return;fetch("?a=rozhodni",{method:"POST",body:JSON.stringify({id:b.dataset.i,ano:b.dataset.a==="1"})}).then(function(){load();});});load();</script>'; exit; }
out(['ok' => false, 'error' => 'Neznámá akce.']);
