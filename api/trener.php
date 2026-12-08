<?php
/* Naše hokejová liga – VOLITELNÝ REŽIM hlasování o trenérském rozhodnutí v TESTOVACÍM utkání.
   Zapíná ho jen studio (relace ntv_ok); ve výchozím stavu je vypnuto a zápas je jen kulisa pokřiků.
   Server nic nesimuluje: drží společný čas testu, sčítá hlasy a po uzavření zapíše výsledek do společného logu.
   Každý divák si log stáhne a engine (deterministický) z něj uplatní trenérské rozhodnutí – všichni vidí stejný zápas.
   Neukládá se IP ani identita; náhodný token stránky slouží jen k tomu, aby jeden hlas za stránku platil jednou, a po uzavření se maže. */
require_once __DIR__ . '/../lib/vstore.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
const TR_DEC = [300, 600, 900, 1500, 1800, 2100, 2700, 3000, 3300];   /* herní sekundy rozhodovacích okamžiků (ne na hranici třetin) */
const TR_PRE = 480, TR_PER = 2040, TR_INT = 900, TR_KS = 1.7, TR_CLOSE = 12;   /* stejné konstanty jako HK v hokej_liga.js */
const TR_CH = ['shoot', 'push', 'defend'];
$TR = __DIR__ . '/../data/trener'; if (!is_dir($TR)) @mkdir($TR, 0755, true);
function out($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function tr_e($g) { $p = (int)floor(($g - 1) / 1200) + 1; return TR_PRE + ($p - 1) * (TR_PER + TR_INT) + ($g - ($p - 1) * 1200) * TR_KS; }
function tr_cfg() { global $TR; return vs_json("$TR/cfg.json.php", []) + ['enabled' => false]; }
function tr_locked($id, $fn) { global $TR; $lk = fopen("$TR/s$id.lock", 'c'); flock($lk, LOCK_EX);
  $S = vs_json("$TR/s$id.json.php", ['t0' => 0, 'log' => [], 'tok' => []]); $r = $fn($S); if ($r !== false) vs_put("$TR/s$id.json.php", $S); flock($lk, LOCK_UN); return $r; }
function tr_final(&$S, $now) {   /* uzavře všechna rozhodnutí, jejichž hlasování skončilo; hlasy se sečtou a tokeny smažou */
  for ($k = count($S['log']); $k < count(TR_DEC); $k++) { if ($now < $S['t0'] + tr_e(TR_DEC[$k]) - TR_CLOSE) break;
    $v = [[0, 0, 0], [0, 0, 0]]; foreach ($S['tok'][$k] ?? [] as $t) { $ci = array_search($t[1], TR_CH, true); if ($ci !== false) $v[$t[0]][$ci]++; }
    $ch = []; foreach ([0, 1] as $s) { $m = max($v[$s]); $w = array_keys($v[$s], $m); $ch[$s] = ($m > 0 && count($w) === 1) ? TR_CH[$w[0]] : 'neutral'; }
    $S['log'][] = ['n' => $k, 'k' => $k, 'g' => TR_DEC[$k], 'ch' => $ch, 'v' => $v, 'ts' => (int)$now]; unset($S['tok'][$k]); } }
$a = $_GET['a'] ?? ''; $id = (int)($_GET['id'] ?? 0); $b = json_decode((string)file_get_contents('php://input'), true) ?: [];
session_start(); $studio = !empty($_SESSION['ntv_ok']); session_write_close();
if ($a === 'nastav') { if (!$studio) out(['ok' => false, 'error' => 'Jen pro studio.']); $c = ['enabled' => !empty($b['enabled'])]; vs_put("$TR/cfg.json.php", $c);
  if (!empty($b['restart']) && $id > 0 && $id < 100) { @unlink("$TR/s$id.json.php"); } out(['ok' => true, 'cfg' => $c]); }
if ($a === 'admin') { if (!$studio) out(['ok' => false, 'error' => 'Jen pro studio.']); header('Content-Type: text/html; charset=utf-8'); $en = tr_cfg()['enabled'];
  echo '<!DOCTYPE html><meta charset="utf-8"><title>Hlasování – testovací utkání</title><body style="font:16px system-ui;max-width:700px;margin:1rem auto;padding:0 1rem"><h1>Hlasování o taktice (testovací utkání)</h1><p>Stav: <b>' . ($en ? 'zapnuto' : 'vypnuto') . '</b>. Výchozí je vypnuto; pokřiky pak jsou jen kulisa.</p><p>Testovací utkání: <code>/?hkdemo=1&amp;seed=SEZÓNA-SLOT&amp;vote=ČÍSLO</code> (číslo 1–99 = společné sezení). Restart sezení smaže jeho čas a log.</p><button onclick="go(1)">Zapnout</button> <button onclick="go(0)">Vypnout</button> <label>Restart sezení č. <input id="r" size="3"></label> <button onclick="rs()">Restartovat</button><p id="m"></p><script>function go(e){fetch("?a=nastav",{method:"POST",body:JSON.stringify({enabled:e})}).then(function(){location.reload();});}function rs(){var i=document.getElementById("r").value;fetch("?a=nastav&id="+i,{method:"POST",body:JSON.stringify({enabled:' . ($en ? 'true' : 'false') . ',restart:1})}).then(function(){document.getElementById("m").textContent="Sezení restartováno.";});}</script>'; exit; }
$cfg = tr_cfg(); if (!$cfg['enabled'] || $id < 1 || $id > 99) out(['ok' => true, 'enabled' => false]);
$now = microtime(true);
if ($a === 'hlas') { $k = (int)($b['k'] ?? -1); $s = (int)($b['s'] ?? -1); $ch = (string)($b['ch'] ?? ''); $tok = substr(preg_replace('/[^a-z0-9]/i', '', (string)($b['tok'] ?? '')), 0, 32);
  if (strlen($tok) < 8 || !in_array($ch, TR_CH, true) || ($s !== 0 && $s !== 1) || $k < 0 || $k >= count(TR_DEC)) out(['ok' => false, 'error' => 'Neplatný hlas.']);
  $r = tr_locked($id, function (&$S) use ($k, $s, $ch, $tok, $now) { if (!$S['t0']) return false; tr_final($S, $now);
    if ($k < count($S['log'])) return 'closed'; if ($k !== count($S['log'])) return 'notopen'; $S['tok'][$k][$tok] = [$s, $ch]; return 'ok'; });
  out(['ok' => $r === 'ok', 'stav' => $r]); }
$po = (int)($_GET['po'] ?? 0);
$res = tr_locked($id, function (&$S) use ($now) { if (!$S['t0']) $S['t0'] = (int)$now - TR_PRE;   /* e = 0 je začátek slotu; test začíná u vhazování (e = PRE) */ tr_final($S, $now); return true; });
$S = vs_json("$TR/s$id.json.php", ['t0' => 0, 'log' => [], 'tok' => []]); $k = count($S['log']); $open = null;
if ($k < count(TR_DEC)) { $cnt = [[0, 0, 0], [0, 0, 0]]; foreach ($S['tok'][$k] ?? [] as $t) { $ci = array_search($t[1], TR_CH, true); if ($ci !== false) $cnt[$t[0]][$ci]++; }
  $open = ['k' => $k, 'g' => TR_DEC[$k], 'closeAt' => $S['t0'] + tr_e(TR_DEC[$k]) - TR_CLOSE, 'applyAt' => $S['t0'] + tr_e(TR_DEC[$k]), 'counts' => $cnt]; }
out(['ok' => true, 'enabled' => true, 'now' => $now, 't0' => $S['t0'], 'dec' => TR_DEC, 'log' => array_slice($S['log'], $po), 'open' => $open]);
