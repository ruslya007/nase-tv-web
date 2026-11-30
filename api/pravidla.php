<?php
/* Naše TV – API pravidel zpráv. Veřejně: manifest (rubriky, obrázky, pozdrav) a nahrané obrázky. Ostatní jen studio. */
header('X-Robots-Tag: noindex');
require __DIR__ . '/../lib/pravidla.php';
function out($a, $c = 200) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
$a = (string)($_GET['a'] ?? '');

if ($a === 'manifest') {
  header('Cache-Control: public, max-age=300'); header('Content-Type: application/json; charset=utf-8');
  echo json_encode(pr_public(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
if ($a === 'obr') {   /* nahraný obrázek (jen z adresáře nahrávek, jméno přísně ověřené) */
  $k = ($_GET['k'] ?? '') === 'regiony' ? 'regiony' : 'rubriky'; $f = (string)($_GET['f'] ?? '');
  if (!preg_match('/^[A-Za-z0-9]+-u[a-z0-9]+\.(jpg|webp|png)$/', $f)) { http_response_code(404); exit; }
  $p = pr_upload_dir($k) . '/' . $f; if (!is_file($p)) { http_response_code(404); exit; }
  $t = ['jpg' => 'image/jpeg', 'webp' => 'image/webp', 'png' => 'image/png'][pathinfo($f, PATHINFO_EXTENSION)];
  header('Content-Type: ' . $t); header('Cache-Control: public, max-age=86400'); header('X-Content-Type-Options: nosniff'); readfile($p); exit;
}

/* ---- od tohoto místa jen přihlášené studio ---- */
session_start(); $ok = !empty($_SESSION['ntv_ok']); session_write_close();
if (!$ok) out(['ok' => false, 'error' => 'Jen pro studio.']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_X_NTV'] ?? '') !== '1') out(['ok' => false, 'error' => 'Neplatný požadavek.']);
$body = $_SERVER['REQUEST_METHOD'] === 'POST' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'json') !== false ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : [];

if ($a === 'nacti') out(['ok' => true, 'pravidla' => pr_load(true), 'vychozi' => pr_defaults(), 'moderatori' => PR_HOSTS, 'obrazky' => pr_images(), 'varovani' => pr_warnings(pr_load(true))]);
if ($a === 'uloz') { $in = array_merge(json_decode(json_encode(pr_load(true)), true), is_array($body['pravidla'] ?? null) ? $body['pravidla'] : []); list($ok2, $err) = pr_save($in, 'studio'); out(['ok' => $ok2, 'chyby' => $err, 'varovani' => pr_warnings(pr_load(true))]); }
if ($a === 'vychozi') { $d = pr_defaults(); $d['verze'] = (int)(pr_load()['verze'] ?? 1); list($ok2, $err) = pr_save($d, 'obnovení výchozích'); out(['ok' => $ok2, 'chyby' => $err]); }
if ($a === 'historie') out(['ok' => true, 'verze' => pr_history()]);
if ($a === 'obnov') { list($ok2, $err) = pr_restore($body['id'] ?? ''); out(['ok' => $ok2, 'chyby' => $err]); }
if ($a === 'test') {   /* vyzkoušej nadpis: do jaké rubriky by šel a proč */
  $t = mb_substr((string)($body['nadpis'] ?? ''), 0, 300); $x = mb_substr((string)($body['text'] ?? ''), 0, 3000); $def = preg_replace('/[^a-z0-9]/', '', (string)($body['vychozi'] ?? 'domaci'));
  $r = pr_classify($t, $x, $def ?: 'domaci', ['vikend' => !empty($body['vikend'])]); $r['titulek'] = pr_title($t); out(['ok' => true, 'vysledek' => $r]);
}
if ($a === 'nahraj') {
  $k = ($_POST['k'] ?? '') === 'regiony' ? 'regiony' : 'rubriky'; $cil = (string)($_POST['cil'] ?? '');
  if (!preg_match($k === 'regiony' ? '/^[A-Z]{2,3}$/' : '/^[a-z0-9]{2,16}$/', $cil)) out(['ok' => false, 'error' => 'Neplatný cíl.']);
  if (empty($_FILES['f']['tmp_name']) || !is_uploaded_file($_FILES['f']['tmp_name'])) out(['ok' => false, 'error' => 'Soubor nepřišel (možná je větší než limit serveru).']);
  list($ok2, $r) = pr_store_image($_FILES['f']['tmp_name'], $k, $cil); out($ok2 ? ['ok' => true, 'soubor' => $r] : ['ok' => false, 'error' => $r]);
}
if ($a === 'smaz') { $ok2 = pr_delete_image(($body['k'] ?? '') === 'regiony' ? 'regiony' : 'rubriky', (string)($body['f'] ?? '')); out(['ok' => $ok2, 'error' => $ok2 ? null : 'Smazat lze jen nahraný obrázek.']); }
out(['ok' => false, 'error' => 'Neznámá akce.']);
