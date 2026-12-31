<?php
/* Naše TV 2.92 – řízení vysílání. ?a=verejne pro diváckou stránku; ?a=stav a ?a=zmena (POST + X-NTV-Token) jen pro přihlášené Studio. */
header('X-Robots-Tag: noindex'); header('Content-Type: application/json; charset=utf-8'); header('X-Content-Type-Options: nosniff');
require __DIR__ . '/../lib/rizeni.php';
function rz_out($a, $c = 'no-store') { header('Cache-Control: ' . $c); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
$a = (string)($_GET['a'] ?? ''); $now = time();
if ($a === 'verejne') rz_out(['ok' => true, 'now' => $now] + rz_verejne(rz_nacti(), $now), 'public, max-age=20');
session_start(); $ok = !empty($_SESSION['ntv_ok']); $tok = (string)($_SESSION['il_token'] ?? ''); session_write_close();
if (!$ok) rz_out(['ok' => false, 'error' => 'Přihlášení vypršelo. Obnovte stránku a přihlaste se znovu.']);
if ($a === 'zmena') { if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $tok === '' || !hash_equals($tok, (string)($_SERVER['HTTP_X_NTV_TOKEN'] ?? ''))) rz_out(['ok' => false, 'error' => 'Neplatný požadavek. Obnovte stránku.']);
  $e = rz_uloz(json_decode((string)file_get_contents('php://input'), true), $now); if ($e !== '') rz_out(['ok' => false, 'error' => $e]); }
elseif ($a !== 'stav') rz_out(['ok' => false, 'error' => 'Neznámá akce.']);
$R = rz_nacti(); $f = __DIR__ . '/../data/trhy/ceny.json.php'; $C = is_file($f) ? (json_decode(substr((string)file_get_contents($f), strlen(RZ_GUARD)), true) ?: []) : [];
$rady = []; $chyby = []; foreach ($C as $id => $x) { $rady += $x['rady'] ?? []; if (!empty($x['chyba'])) $chyby[$id] = $x['chyba']; }
$zdroj = ['benzin' => 'paliva', 'nafta' => 'paliva', 'eurczk' => 'kurz', 'usdczk' => 'kurz', 'eurusd' => 'kurz', 'btc' => ''];
$V = tr_vse($rady, $now, $R['rucne']); $T = []; foreach (array_values(array_unique(array_merge(array_intersect($R['poradi'], array_keys(TR_UK)), array_keys(TR_UK)))) as $k) { $id = $zdroj[$k] ?? $k;
  $T[] = ['k' => $k, 'sk' => TR_UK[$k][0], 'n' => TR_UK[$k][1], 'on' => !in_array($k, $R['vyp'], true), 'p' => $V[$k] ?? null, 'chyba' => $chyby[$id] ?? ($k === 'dluh' ? ($chyby['obyv'] ?? null) : null), 'jen_rucne' => $id === '', 'rucne' => isset($R['rucne'][$k])]; }
rz_out(['ok' => true, 'now' => $now, 'tabulka' => $T] + ['lista' => (bool)$R['lista'], 'veta' => rz_verejne($R, $now)['veta'], 'mim' => rz_verejne($R, $now)['mim'], 'skryt' => $R['skryt']]);
