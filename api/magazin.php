<?php
/* ?              – poslední schválený díl a nejbližší termín (veřejné)
   ?a=nahled&id&k  – text návrhu s tlačítkem Schválit; ?a=schvalit (POST) ho zveřejní. Klíč posílá server e-mailem. */
header('X-Robots-Tag: noindex'); header('X-Content-Type-Options: nosniff');
require __DIR__ . '/../lib/magazin.php';
$a = (string)($_GET['a'] ?? '');
if ($a === 'nahled' || $a === 'schvalit') {
  header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
  $id = (string)($_GET['id'] ?? ''); $k = (string)($_GET['k'] ?? '');
  if (!preg_match('/^(kino-|rok-|inst-)?\d{4}-\d{2}$/', $id) || !hash_equals(vs_sig($id, 'magazin'), $k) || !($d = mz_cti($id))) { http_response_code(403); exit('Neplatný odkaz.'); }
  if ($a === 'schvalit' && $_SERVER['REQUEST_METHOD'] === 'POST') { $d['schvaleno'] = true; $d['premiera'] = date('Y-m-d', mz_termin(time(), $d['serie'] ?? 'penize')); vs_put("$MZ/$id.json.php", $d); }
  $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
  echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font:18px/1.5 sans-serif;max-width:44em;margin:auto;padding:16px"><h1>' . $e($d['n']) . ' – ' . $e($id) . '</h1>';
  foreach ($d['radky'] as $r) echo '<p><b>' . $e($d['jmena'][$r['who']] ?? '') . ':</b> ' . $e($r['text']) . '</p>';
  echo !empty($d['schvaleno']) ? '<p><b>Schváleno, díl se bude vysílat.</b></p>' : '<form method="post" action="?a=schvalit&amp;id=' . $e($id) . '&amp;k=' . $e($k) . '"><button style="font:inherit;padding:10px 24px">Schválit k vysílání</button></form>';
  exit; }
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=300');
$d = mz_posledni(); $k = mz_posledni('kino'); $r = mz_posledni('rok'); $i = mz_posledni('inst');
echo json_encode(['ok' => (bool)$d, 'dil' => $d, 'termin' => mz_termin(time()), 'kino' => ['dil' => $k, 'termin' => mz_termin(time(), 'kino')], 'rok' => ['dil' => $r, 'termin' => mz_pevny($r ?: [], time())], 'inst' => ['dil' => $i, 'termin' => mz_termin(time(), 'inst')], 'now' => time()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
