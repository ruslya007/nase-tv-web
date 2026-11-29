<?php
/* Naše TV – reklama: objednávka zájemce → moderace majitelem (e-mail, schválení jedním kliknutím) → vysílání
   ?a=objednat  POST   veřejné – objednávka reklamy
   ?a=vysila           veřejné – reklamy, které se právě smějí vysílat (&reg=KOD)
   ?a=rozhodni         veřejné, podepsaný odkaz z e-mailu (&id=&s=&ne=1): GET ukáže potvrzení, POST rozhodne
   ?a=studio           studio – seznam objednávek a nastavení; POST {akce:rozhodni|zaplaceno|smaz|nastaveni}
   Chyby vracíme se stavem 200 a ok:false (ochrana hostingu by jinak odpověď nahradila). */
header('X-Robots-Tag: noindex');
require __DIR__ . '/../lib/vstore.php';
$R = __DIR__ . '/../data/reklama'; if (!is_dir($R)) @mkdir($R, 0755, true);
function out($a) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function fail($m) { out(['ok' => false, 'error' => $m]); }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function body() { $j = json_decode((string)file_get_contents('php://input'), true); return is_array($j) ? $j : []; }

const KRAJE = ['PHA', 'STC', 'JHC', 'PLK', 'KVK', 'ULK', 'LBK', 'HKK', 'PAK', 'VYS', 'JHM', 'OLK', 'MSK', 'ZLK'];
const ZAHR = ['FR', 'IT', 'DE', 'AT', 'ES', 'HR', 'GR', 'SK', 'PL', 'EU', 'XX'];
/* témata, která se v reklamě nepřijímají nebo jdou jen po zvážení – majitel je vidí zvýrazněná */
const RE_RIZIKO = '/tabák|cigaret|vapor|e-cig|alkohol|pivo|víno|vodka|whisk|sázk|kasin|loterie|hazard|zbra[nň]|munice|politick|volb|kandidát|strana\b|hnutí|erotik|sex|půjčk|rychlé peníze|zázračn|léč[ií]|lék\b|doplněk stravy|investic|kryptoměn/iu';

function cfg() { global $R; return array_replace(['mode' => 'test', 'cena' => ['cr' => 150, 'kraj' => 60, 'zahr' => 90], 'max_za_hodinu' => 6, 'iban' => '', 'ucet' => ''], vs_json("$R/cfg.json.php", [])); }
function ads_locked($fn) { global $R; $lk = fopen("$R/ads.lock", 'c'); flock($lk, LOCK_EX); $A = vs_json("$R/ads.json.php", ['items' => []]); $r = $fn($A); if ($r !== false) vs_put("$R/ads.json.php", $A); flock($lk, LOCK_UN); fclose($lk); return $r; }
function ads_read() { global $R; return vs_json("$R/ads.json.php", ['items' => []]); }

function cena($ad, $c) { $dnu = max(1, (int)((strtotime($ad['do']) - strtotime($ad['od'])) / 86400) + 1); $sazba = 0;
  foreach ($ad['reg'] as $r) $sazba += $r === 'CR' ? $c['cena']['cr'] : (in_array($r, ZAHR, true) ? $c['cena']['zahr'] : $c['cena']['kraj']);
  if (in_array('CR', $ad['reg'], true)) $sazba = $c['cena']['cr'] + array_sum(array_map(function ($r) use ($c) { return in_array($r, ZAHR, true) ? $c['cena']['zahr'] : 0; }, $ad['reg']));
  return (int)round($dnu * $sazba * ($ad['delka'] / 10) * $ad['denne'] / 2); }
function aktivni($ad) { $t = date('Y-m-d'); return $ad['stav'] === 'vysila' && $ad['od'] <= $t && $ad['do'] >= $t; }
function mail_html($to, $subj, $html) { $hd = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: Naše TV <reklama@" . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'freecztv.online') . ">\r\n";
  return @mail($to, '=?UTF-8?B?' . base64_encode($subj) . '?=', $html, $hd); }
function reg_txt($reg) { return in_array('CR', $reg, true) && count($reg) === 1 ? 'celé Česko' : implode(', ', array_map(function ($r) { return $r === 'CR' ? 'celé Česko' : $r; }, $reg)); }

/* rozhodnutí majitele (z e-mailu i ze studia) */
function decide($id, $ano) {
  $c = cfg(); $res = null;
  ads_locked(function (&$A) use ($id, $ano, $c, &$res) {
    if (!isset($A['items'][$id])) { $res = 'neexistuje'; return false; }
    $ad = &$A['items'][$id];
    if (!in_array($ad['stav'], ['nova', 'zamitnuto'], true) && $ano === false) { if ($ad['stav'] === 'vysila' || $ad['stav'] === 'ceka_platba') { $ad['stav'] = 'zamitnuto'; $ad['rozhodnuto'] = time(); $res = 'zamitnuto'; return; } }
    if ($ad['stav'] !== 'nova') { $res = 'uz:' . $ad['stav']; return false; }
    $ad['rozhodnuto'] = time();
    if (!$ano) { $ad['stav'] = 'zamitnuto'; $res = 'zamitnuto'; return; }
    if ($c['mode'] === 'test' || $ad['cena'] <= 0) { $ad['stav'] = 'vysila'; $ad['platba'] = 'test'; $res = 'vysila'; }
    else { $ad['stav'] = 'ceka_platba'; $ad['platba'] = 'ceka'; $res = 'ceka_platba'; }
  });
  return $res; }

$a = (string)($_GET['a'] ?? '');

/* ---------- veřejné: objednávka ---------- */
if ($a === 'objednat') {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Jen POST.');
  $b = body(); if (!empty($b['web2'])) out(['ok' => true, 'id' => 'x']); /* návnada pro roboty */
  $c = cfg();
  $ip = hash('sha256', date('YmdH') . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')); $rf = "$R/rate.json.php"; $rate = vs_json($rf, []);
  foreach ($rate as $k => $t) if ($t < time() - 7200) unset($rate[$k]);
  if (isset($rate[$ip]) && $rate[$ip] > time() - 120) fail('Počkejte prosím chvíli a odešlete znovu.');
  $firma = vs_clean($b['firma'] ?? '', 120); $osoba = vs_clean($b['osoba'] ?? '', 80); $email = trim((string)($b['email'] ?? '')); $tel = vs_clean($b['tel'] ?? '', 30);
  $nazev = vs_clean($b['nazev'] ?? '', 60); $text = vs_clean($b['text'] ?? '', 240); $web = trim((string)($b['web'] ?? ''));
  $od = (string)($b['od'] ?? ''); $do = (string)($b['do'] ?? ''); $delka = in_array((int)($b['delka'] ?? 15), [10, 15, 20], true) ? (int)$b['delka'] : 15; $denne = max(1, min(6, (int)($b['denne'] ?? 2)));
  $reg = array_values(array_unique(array_filter(array_map(function ($r) { return strtoupper(preg_replace('/[^A-Za-z]/', '', (string)$r)); }, (array)($b['reg'] ?? ['CR'])), function ($r) { return $r === 'CR' || in_array($r, KRAJE, true) || in_array($r, ZAHR, true); })));
  if (!$reg) $reg = ['CR'];
  if ($firma === '' || $osoba === '') fail('Vyplňte prosím firmu a kontaktní osobu.');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Zadejte platný e-mail.');
  if (mb_strlen($nazev) < 3 || mb_strlen($text) < 15) fail('Doplňte název a text reklamy (alespoň 15 znaků).');
  if ($web !== '' && !preg_match('#^https?://[^\s]+$#i', $web)) fail('Odkaz musí začínat http:// nebo https://');
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $od) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $do) || $do < $od || $od < date('Y-m-d')) fail('Zkontrolujte prosím datum od–do.');
  if ((strtotime($do) - strtotime($od)) / 86400 > 92) fail('Nejdéle na 3 měsíce. Delší kampaň domluvíme zvlášť.');
  if (empty($b['souhlas'])) fail('Potvrďte prosím podmínky a zpracování osobních údajů.');
  $id = substr(sha1($firma . $text . microtime(true) . random_int(0, 1e9)), 0, 12);
  $ad = ['id' => $id, 'ts' => time(), 'firma' => $firma, 'osoba' => $osoba, 'email' => $email, 'tel' => $tel, 'nazev' => $nazev, 'text' => $text, 'web' => $web,
    'reg' => $reg, 'od' => $od, 'do' => $do, 'delka' => $delka, 'denne' => $denne, 'stav' => 'nova', 'platba' => 'test', 'riziko' => (bool)preg_match(RE_RIZIKO, $nazev . ' ' . $text . ' ' . $firma)];
  $ad['cena'] = cena($ad, $c);
  ads_locked(function (&$A) use ($ad) { $A['items'][$ad['id']] = $ad; });
  $rate[$ip] = time(); vs_put($rf, $rate);
  /* e-mail majiteli ke schválení */
  $cf = vs_config(); $sent = false; $base = vs_base();
  if (filter_var($cf['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
    $ok = $base . '/api/reklama.php?a=rozhodni&id=' . $id . '&s=' . vs_sig($id, 'ad'); $no = $ok . '&ne=1';
    $html = '<div style="font:15px/1.5 Arial,sans-serif;color:#1f2937;max-width:640px"><h2 style="margin:0 0 6px">Nová reklama ke schválení: ' . h($nazev) . '</h2>'
      . ($ad['riziko'] ? '<p style="background:#fef3c7;border-left:4px solid #d97706;padding:8px 10px;margin:8px 0"><b>Pozor:</b> text obsahuje téma, které se v reklamě nepřijímá nebo vyžaduje zvážení (alkohol, sázky, politika, léky…). Zkontrolujte pečlivě.</p>' : '')
      . '<table style="border-collapse:collapse;font-size:14px"><tr><td style="padding:2px 12px 2px 0;color:#6b7280">Zadavatel</td><td>' . h($firma) . ', ' . h($osoba) . ', ' . h($email) . ($tel ? ', ' . h($tel) : '') . '</td></tr>'
      . '<tr><td style="color:#6b7280">Text</td><td><b>' . h($nazev) . '</b><br>' . h($text) . ($web ? '<br>' . h($web) : '') . '</td></tr>'
      . '<tr><td style="color:#6b7280">Kde a kdy</td><td>' . h(reg_txt($reg)) . ' · ' . h($od) . ' až ' . h($do) . ' · ' . $delka . ' s · ' . $denne . '× denně</td></tr>'
      . '<tr><td style="color:#6b7280">Cena</td><td>' . ($c['mode'] === 'test' ? '<b>testovací provoz – zdarma</b> (podle ceníku by to bylo ' . $ad['cena'] . ' Kč)' : '<b>' . $ad['cena'] . ' Kč</b>') . '</td></tr></table>'
      . '<p style="margin:16px 0"><a href="' . h($ok) . '" style="background:#16a34a;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;font-weight:bold">Schválit do vysílání</a> &nbsp; '
      . '<a href="' . h($no) . '" style="background:#fff;color:#b91c1c;padding:9px 15px;border:1px solid #b91c1c;border-radius:6px;text-decoration:none">Zamítnout</a></p>'
      . '<p style="color:#6b7280;font-size:13px">Odkaz otevře stránku, kde rozhodnutí ještě potvrdíte. ' . ($c['mode'] === 'test' ? 'Po schválení jde reklama hned do vysílání.' : 'Po schválení dostane zadavatel pokyny k platbě a do vysílání jde po zaplacení.') . ' Ve vysílání je vždy označená „REKLAMA“.</p></div>';
    $sent = mail_html($cf['email'], 'Naše TV: nová reklama – ' . $nazev, $html);
  }
  /* potvrzení zadavateli */
  mail_html($email, 'Naše TV: přijali jsme vaši reklamu', '<div style="font:15px/1.5 Arial,sans-serif;max-width:560px"><p>Dobrý den,</p><p>přijali jsme vaši objednávku reklamy „' . h($nazev) . '“. Každou reklamu před vysíláním schvaluje správce stanice. Ozveme se e-mailem.</p><p>Naše TV</p></div>');
  out(['ok' => true, 'id' => $id, 'cena' => $ad['cena'], 'mode' => $c['mode'], 'mail' => $sent]);
}

/* ---------- veřejné: co se vysílá ---------- */
if ($a === 'vysila') {
  $reg = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)($_GET['reg'] ?? 'CZ'))); $L = [];
  foreach (ads_read()['items'] as $ad) { if (!aktivni($ad)) continue;
    $hit = in_array('CR', $ad['reg'], true) ? !in_array($reg, ZAHR, true) || in_array($reg, $ad['reg'], true) : in_array($reg, $ad['reg'], true);
    if ($hit) $L[] = ['id' => $ad['id'], 'head' => $ad['nazev'], 'text' => $ad['text'], 'sponsor' => $ad['firma'], 'web' => $ad['web'], 'dur' => $ad['delka'], 'n' => $ad['denne']]; }
  shuffle($L); out(['ok' => true, 'ads' => array_slice($L, 0, 6)]);
}

/* ---------- podepsaný odkaz z e-mailu ---------- */
if ($a === 'rozhodni') {
  $id = vs_slug($_GET['id'] ?? '', 16); $ne = !empty($_GET['ne']); $okSig = hash_equals(vs_sig($id, 'ad'), (string)($_GET['s'] ?? ''));
  header('Content-Type: text/html; charset=UTF-8'); header('Cache-Control: no-store');
  $pg = function ($t, $b) { echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . h($t) . '</title><body style="font:16px/1.5 Arial,sans-serif;max-width:520px;margin:12vh auto;padding:0 18px;color:#1f2937"><h2>' . h($t) . '</h2>' . $b . '</body>'; exit; };
  if (!$okSig) $pg('Neplatný odkaz', '<p>Odkaz je poškozený nebo neplatí. Rozhodnout můžete i ve studiu.</p>');
  $ad = ads_read()['items'][$id] ?? null; if (!$ad) $pg('Reklama nenalezena', '<p>Tuto objednávku už nemáme.</p>');
  if ($_SERVER['REQUEST_METHOD'] === 'POST') { $r = decide($id, !$ne);
    if ($r === 'vysila') { mail_html($ad['email'], 'Naše TV: reklama schválena', '<p>Dobrý den, vaše reklama „' . h($ad['nazev']) . '“ byla schválena a vysílá se od ' . h($ad['od']) . '.</p>'); $pg('Schváleno', '<p>Reklama „' . h($ad['nazev']) . '“ jde do vysílání (' . h($ad['od']) . ' až ' . h($ad['do']) . ').</p>'); }
    if ($r === 'ceka_platba') { $c = cfg(); mail_html($ad['email'], 'Naše TV: reklama schválena, čeká na platbu', '<p>Dobrý den, vaše reklama „' . h($ad['nazev']) . '“ byla schválena. Do vysílání půjde po zaplacení ' . $ad['cena'] . ' Kč' . ($c['ucet'] ? ' na účet ' . h($c['ucet']) . ', variabilní symbol ' . h($id) : '') . '.</p>'); $pg('Schváleno – čeká na platbu', '<p>Zadavatel dostal pokyny k platbě. Do vysílání půjde po zaplacení (označíte ve studiu).</p>'); }
    if ($r === 'zamitnuto') { mail_html($ad['email'], 'Naše TV: reklamu jsme nemohli přijmout', '<p>Dobrý den, reklamu „' . h($ad['nazev']) . '“ jsme bohužel nemohli přijmout do vysílání.</p>'); $pg('Zamítnuto', '<p>Reklama „' . h($ad['nazev']) . '“ se vysílat nebude.</p>'); }
    $pg('Už vyřízeno', '<p>O této reklamě už bylo rozhodnuto (' . h((string)$r) . ').</p>'); }
  $pg($ne ? 'Zamítnout reklamu?' : 'Schválit reklamu do vysílání?', '<p><b>' . h($ad['nazev']) . '</b><br>' . h($ad['text']) . '</p><p style="color:#6b7280">' . h($ad['firma']) . ' · ' . h(reg_txt($ad['reg'])) . ' · ' . h($ad['od']) . ' až ' . h($ad['do']) . '</p>'
    . ($ad['riziko'] ? '<p style="background:#fef3c7;padding:8px">Pozor: text obsahuje citlivé téma.</p>' : '')
    . '<form method="post"><button style="font:bold 16px Arial;padding:12px 20px;border:0;border-radius:6px;color:#fff;background:' . ($ne ? '#b91c1c' : '#16a34a') . '">' . ($ne ? 'Ano, zamítnout' : 'Ano, schválit') . '</button></form>');
}

/* ---------- studio ---------- */
session_start(); $studio = !empty($_SESSION['ntv_ok']); session_write_close();
if ($a === 'studio') {
  if (!$studio) fail('Jen pro studio.');
  if ($_SERVER['REQUEST_METHOD'] === 'POST') { $b = body(); $ak = (string)($b['akce'] ?? ''); $id = vs_slug($b['id'] ?? '', 16);
    if ($ak === 'rozhodni') { $r = decide($id, !empty($b['ano'])); out(['ok' => true, 'vysledek' => $r]); }
    if ($ak === 'zaplaceno') { ads_locked(function (&$A) use ($id) { if (isset($A['items'][$id]) && $A['items'][$id]['stav'] === 'ceka_platba') { $A['items'][$id]['stav'] = 'vysila'; $A['items'][$id]['platba'] = 'zaplaceno'; } else return false; }); out(['ok' => true]); }
    if ($ak === 'smaz') { ads_locked(function (&$A) use ($id) { unset($A['items'][$id]); }); out(['ok' => true]); }
    if ($ak === 'nastaveni') { $c = cfg(); $n = $b['nastaveni'] ?? [];
      if (in_array($n['mode'] ?? '', ['test', 'live'], true)) $c['mode'] = $n['mode'];
      foreach (['cr', 'kraj', 'zahr'] as $k) if (isset($n['cena'][$k])) $c['cena'][$k] = max(0, min(100000, (int)$n['cena'][$k]));
      if (isset($n['ucet'])) $c['ucet'] = vs_clean($n['ucet'], 60);
      vs_put("$R/cfg.json.php", $c); out(['ok' => true, 'cfg' => $c]); }
    fail('Neznámá akce.'); }
  $L = array_values(ads_read()['items']); usort($L, function ($x, $y) { return $y['ts'] <=> $x['ts']; });
  out(['ok' => true, 'cfg' => cfg(), 'ads' => array_map(function ($ad) { unset($ad['tel']); $ad['aktivni'] = aktivni($ad); return $ad; }, array_slice($L, 0, 100))]);
}
fail('Neznámá akce.');
