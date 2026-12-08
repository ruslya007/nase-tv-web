<?php
/* Naše hokejová liga – potvrzené výsledky.
   GET  ?S=1            → {"S":1,"games":{"slot":digest,…}}  (veřejné, bez cookies, bez záznamu návštěvníků)
   POST (JSON {S,slot,digest}, hlavička X-Liga-Klic) → uloží digest; jednou uloženo je nezměnitelné.
   Klíč je v data/liga/klic.php mimo repozitář. Bez klíče server zápis odmítne (503). */
require __DIR__ . '/../lib/liga_store.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
function out($code, $a) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $S = (int)($_GET['S'] ?? -1);
  if ($S < LG_FREE_FROM || $S > 500) out(200, ['S' => $S, 'games' => new stdClass(), 'poznamka' => 'Výsledky se ukládají od sezóny ' . LG_FREE_FROM . '.']);
  out(200, lg_load($S));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['chyba' => 'metoda']);

$key = lg_key();
if ($key === null) out(503, ['chyba' => 'zapisovací klíč není na serveru nastaven']);
$sent = (string)($_SERVER['HTTP_X_LIGA_KLIC'] ?? '');
if (!hash_equals($key, $sent)) out(403, ['chyba' => 'neplatný klíč']);
$raw = file_get_contents('php://input', false, null, 0, LG_MAXB + 1);
if ($raw === false || strlen($raw) > LG_MAXB) out(413, ['chyba' => 'příliš velký záznam']);
$j = json_decode($raw, true);
if (!is_array($j)) out(400, ['chyba' => 'neplatný JSON']);
$S = (int)($j['S'] ?? -1); $slot = (int)($j['slot'] ?? -1); $d = $j['digest'] ?? null;
if ($S < LG_FREE_FROM) out(409, ['chyba' => 'výsledky starších sezón se nepřepisují (od sezóny ' . LG_FREE_FROM . ')']);
if ($slot < 0 || $slot >= LG_SEAS) out(400, ['chyba' => 'neplatný slot']);
if (time() < lg_game_end($S, $slot)) out(425, ['chyba' => 'zápas ještě neskončil – výsledek nelze potvrdit předem']);
$bad = lg_validate($d, $S, $slot);
if ($bad !== null) out(422, ['chyba' => $bad]);

$lock = fopen($LG . '/zapis.lock', 'c'); flock($lock, LOCK_EX);
$cur = lg_load($S); $games = (array)$cur['games'];
if (isset($games[$slot])) { flock($lock, LOCK_UN); fclose($lock);
  if (($games[$slot]['hash'] ?? '') === $d['hash']) out(200, ['ok' => true, 'poznamka' => 'už uloženo, stejný otisk']);
  out(409, ['chyba' => 'výsledek tohoto zápasu je už potvrzen a nemění se']); }
$games[$slot] = $d; ksort($games);
lg_wr(lg_file($S), json_encode(['S' => $S, 'games' => $games], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
flock($lock, LOCK_UN); fclose($lock);
out(201, ['ok' => true]);
