<?php
/* Naše TV – API schvalování AI ilustrací (Claude 0.4.12)
   Výroba (hlavička X-NTV-Key = klíč výrobny):
     POST ?a=nahraj          {id, meta{...}, stav:"ceka"|"schvaleno", auto:bool, pravidlo, nahled: base64 JPEG}
     GET  ?a=rozhodnuti&od=  rozhodnutí ze Studia změněná od času (unix)
     GET  ?a=pravidlo        stav pravidla automatického schvalování
   Studio (přihlášení heslem ve Studiu, session ntv_ok, token proti CSRF):
     GET  ?a=token | ?a=seznam&filtr=ceka|schvaleno|zamitnuto|vse | ?a=nahled&id= | ?a=audit&id=
     POST ?a=rozhodni        {id, akce: schvalit|zamitnout|stahnout|obnovit, kdo, duvod}
     POST ?a=pravidlo_nastav {auto:bool, kdo}
   Nic se odtud nezveřejňuje divákům; ilustrace používá jen lokální výroba. */
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Strict', 'path' => '/']);
require __DIR__ . '/../lib/ilustrace.php';
header('Content-Type: application/json; charset=utf-8'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
const VYR_KEY_HASH = '3b9282c425c3fadbcc98b89b5a777f52b893c393687e8aaa96d560a2da2946ba';
function out($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function fail($m, $c = 400) { http_response_code($c); out(['ok' => false, 'error' => $m]); }
$a = (string)($_GET['a'] ?? '');
$key = (string)($_SERVER['HTTP_X_NTV_KEY'] ?? '');
$vyr = $key !== '' && hash_equals(VYR_KEY_HASH, hash('sha256', $key));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$body = $post ? json_decode((string)file_get_contents('php://input', false, null, 0, 1000000), true) : null;

/* ---------- výroba ---------- */
if ($a === 'nahraj') {
  if (!$vyr) fail('Jen výrobna.', 403);
  if (!$post || !is_array($body)) fail('Chybí data.');
  $id = il_id($body['id'] ?? ''); if ($id === '') fail('Neplatné id.');
  $jpg = base64_decode((string)($body['nahled'] ?? ''), true);
  if ($jpg === false || strlen($jpg) < 500 || strlen($jpg) > IL_MAX_THUMB || substr($jpg, 0, 3) !== "\xFF\xD8\xFF") fail('Náhled musí být JPEG do 400 kB.');
  $m = (array)($body['meta'] ?? []);
  $meta = ['rubrika' => il_txt($m['category'] ?? '', 30), 'tema' => il_txt($m['topic'] ?? '', 40), 'popis' => il_txt($m['description'] ?? '', 300),
           'model' => il_txt($m['model'] ?? '', 40), 'licence' => il_txt($m['model_license'] ?? '', 80), 'vysilani' => ($m['broadcast_ok'] ?? true) !== false,
           'oznaceni' => il_txt($m['kind'] ?? '', 30), 'seed' => (int)($m['seed'] ?? 0), 'prompt' => il_txt($m['positive'] ?? '', 500)];
  $stav = ($body['stav'] ?? '') === 'schvaleno' && $meta['vysilani'] && strpos($meta['oznaceni'], 'AI') !== false ? 'schvaleno' : 'ceka';
  $auto = !empty($body['auto']) && $stav === 'schvaleno';
  il_wr("$IL/nahled/$id.jpg.php", $jpg);
  $r = il_index(function (&$idx) use ($id, $meta, $stav, $auto, $body) {
    $old = $idx['polozky'][$id] ?? null;
    if ($old) {
      $idx['polozky'][$id] = array_merge($old, $meta);
      // jediná změna stavu z výroby: čekající → automaticky schváleno (lidské rozhodnutí se nikdy nepřepisuje)
      if ($auto && $old['stav'] === 'ceka' && empty($old['rozhodl'])) {
        $idx['polozky'][$id] = array_merge($idx['polozky'][$id], ['stav' => 'schvaleno', 'auto' => true, 'zmena' => time(), 'rozhodl' => il_txt($body['pravidlo'] ?? 'automaticky', 120)]);
        il_audit($id, 'auto-schvaleni', il_txt($body['pravidlo'] ?? '', 120), ['rubrika' => $meta['rubrika'], 'model' => $meta['model']]);
        return 'schvaleno';
      }
      return $old['stav'];
    }
    if (count($idx['polozky']) >= IL_MAX_ITEMS) return null;
    $idx['polozky'][$id] = $meta + ['stav' => $stav, 'auto' => $auto, 'nahrano' => time(), 'zmena' => time(),
      'rozhodl' => $auto ? il_txt($body['pravidlo'] ?? 'automaticky', 120) : '', 'duvod' => ''];
    il_audit($id, $auto ? 'auto-schvaleni' : 'nahrani', $auto ? il_txt($body['pravidlo'] ?? '', 120) : 'výroba', ['rubrika' => $meta['rubrika'], 'model' => $meta['model']]);
    return $stav;
  });
  if ($r === null) fail('Archiv ilustrací je plný.');
  out(['ok' => true, 'id' => $id, 'stav' => $r]);
}
if ($a === 'rozhodnuti') {
  if (!$vyr) fail('Jen výrobna.', 403);
  $od = (int)($_GET['od'] ?? 0); $idx = il_index(); $o = [];
  foreach ($idx['polozky'] as $id => $p) if (($p['zmena'] ?? 0) > $od) $o[] = ['id' => $id, 'stav' => $p['stav'], 'rozhodl' => $p['rozhodl'] ?? '', 'duvod' => $p['duvod'] ?? '', 'zmena' => $p['zmena']];
  out(['ok' => true, 'ted' => time(), 'rozhodnuti' => $o]);
}
if ($a === 'pravidlo' && $vyr) { out(['ok' => true, 'pravidlo' => il_index()['pravidlo']]); }

/* ---------- Studio ---------- */
session_start();
if (empty($_SESSION['ntv_ok'])) fail('Přihlaste se ve Studiu.', 401);
if (empty($_SESSION['il_token'])) $_SESSION['il_token'] = bin2hex(random_bytes(16));
if ($post && !hash_equals($_SESSION['il_token'], (string)($_SERVER['HTTP_X_NTV_TOKEN'] ?? ''))) fail('Neplatný token.', 403);
if ($a === 'token') out(['ok' => true, 'token' => $_SESSION['il_token']]);
if ($a === 'seznam') {
  $f = (string)($_GET['filtr'] ?? 'ceka'); $idx = il_index(); $o = []; $poc = ['ceka' => 0, 'schvaleno' => 0, 'zamitnuto' => 0, 'stazeno' => 0];
  foreach ($idx['polozky'] as $id => $p) { $poc[$p['stav']] = ($poc[$p['stav']] ?? 0) + 1;
    if ($f === 'vse' || $p['stav'] === $f || ($f === 'zamitnuto' && $p['stav'] === 'stazeno')) $o[] = ['id' => $id] + $p; }
  usort($o, function ($x, $y) { return $y['nahrano'] <=> $x['nahrano']; });
  out(['ok' => true, 'pocty' => $poc, 'pravidlo' => $idx['pravidlo'], 'polozky' => array_slice($o, 0, 300)]);
}
if ($a === 'nahled') {
  $id = il_id($_GET['id'] ?? ''); $jpg = $id ? il_rd("$IL/nahled/$id.jpg.php") : null;
  if ($jpg === null) fail('Nenalezeno.', 404);
  header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=86400'); echo $jpg; exit;
}
if ($a === 'audit') {
  $id = il_id($_GET['id'] ?? ''); $rows = [];
  foreach (explode("\n", (string)il_rd("$IL/audit.jsonl.php")) as $l) { $j = json_decode($l, true); if ($j && (!$id || $j['id'] === $id)) $rows[] = $j; }
  out(['ok' => true, 'audit' => array_slice($rows, -200)]);
}
if ($a === 'rozhodni') {
  if (!$post || !is_array($body)) fail('Chybí data.');
  $id = il_id($body['id'] ?? ''); $akce = (string)($body['akce'] ?? ''); $kdo = il_txt($body['kdo'] ?? '', 80); $duvod = il_txt($body['duvod'] ?? '', 300);
  $nove = ['schvalit' => 'schvaleno', 'zamitnout' => 'zamitnuto', 'stahnout' => 'stazeno', 'obnovit' => 'schvaleno'][$akce] ?? '';
  if ($id === '' || $nove === '' || $kdo === '') fail('Chybí id, akce nebo jméno.');
  if (in_array($akce, ['zamitnout', 'stahnout'], true) && $duvod === '') fail('Uveďte důvod.');
  $r = il_index(function (&$idx) use ($id, $nove, $akce, $kdo, $duvod) {
    if (!isset($idx['polozky'][$id])) return 'Nenalezeno.';
    $p = &$idx['polozky'][$id];
    if ($nove === 'schvaleno' && empty($p['vysilani'])) return 'Licence modelu nedovoluje vysílání (' . $p['licence'] . ').';
    $p['stav'] = $nove; $p['auto'] = false; $p['rozhodl'] = $kdo; $p['duvod'] = $duvod; $p['zmena'] = time();
    il_audit($id, $akce, $kdo, ['duvod' => $duvod]); return true;
  });
  $r === true ? out(['ok' => true]) : fail($r);
}
if ($a === 'pravidlo_nastav') {
  if (!$post || !is_array($body)) fail('Chybí data.');
  $kdo = il_txt($body['kdo'] ?? '', 80); if ($kdo === '') fail('Uveďte jméno.');
  $auto = !empty($body['auto']);
  il_index(function (&$idx) use ($auto, $kdo) { $idx['pravidlo'] = ['auto' => $auto, 'kdo' => $kdo, 'od' => gmdate('Y-m-d')]; il_audit('-', $auto ? 'pravidlo-zapnuto' : 'pravidlo-vypnuto', $kdo, []); return true; });
  out(['ok' => true]);
}
fail('Neznámá akce.');
