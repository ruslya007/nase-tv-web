<?php
/* Naše TV – autopilot vysílání.
   Každé 2 hodiny (cron WEDOS, nebo sám, když web někdo otevře): obnoví zdroje, vybere nové české zprávy,
   běžné rovnou zařadí do vysílání, citlivé a sporné pošle e-mailem ke schválení.
   Spuštění: /api/auto.php?k=<klíč z nastavení studia>   (&force=1 = i před termínem) */
header('X-Robots-Tag: noindex'); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
require __DIR__ . '/../lib/feeds.php';
require __DIR__ . '/../lib/vstore.php';
function done($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

$k = (string)($_GET['k'] ?? '');
if (!hash_equals(vs_sig('cron', 'run'), $k)) done(['ok' => false, 'error' => 'Neplatný klíč.']);
ignore_user_abort(true); @set_time_limit(60);
$cfg = vs_config();
if (empty($cfg['enabled']) && empty($_GET['force'])) done(['ok' => true, 'skip' => 'vypnuto']);
if (empty($_GET['force']) && time() - (int)$cfg['last_run'] < max(1, (float)$cfg['every_h']) * 3600 - 120) done(['ok' => true, 'skip' => 'ještě není čas']);
$run = fopen("$VS/auto.lock", 'c'); if (!flock($run, LOCK_EX | LOCK_NB)) done(['ok' => true, 'skip' => 'právě běží']);
$cfg['last_run'] = time(); vs_config_save($cfg);   /* hned, ať ho souběžné požadavky nespouští znovu */

/* 1) obnovit zdroje a kanály */
$purged = vs_purge_public();
build_channels(20);

/* 2) kandidáti z kanálů (jen česky psané zprávy – cizí jazyk by moderátor četl česky) */
$PLAN = [ // kanál => [kolik, kategorie]
  'hlavni' => [6, 'domaci'], 'liberecko' => [4, 'region'], 'pocasi' => [2, 'pocasi'], 'zdravi' => [2, 'zdravi'],
  'ekonomika' => [2, 'ekonomika'], 'sport' => [2, 'sport'], 'kultura' => [2, 'kultura'], 'film' => [2, 'film'], 'show' => [2, 'show'], 'domov' => [3, 'domaci'], 'svet' => [2, 'zahranici'], 'kraj-pha' => [2, 'region'], 'kraj-jhc' => [2, 'region'], 'kraj-plk' => [2, 'region'], 'kraj-kvk' => [2, 'region'], 'kraj-ulk' => [2, 'region'], 'kraj-hkk' => [2, 'region'], 'kraj-pak' => [2, 'region'], 'kraj-vys' => [2, 'region'], 'kraj-jhm' => [2, 'region'], 'kraj-olk' => [2, 'region'], 'kraj-msk' => [2, 'region'], 'kraj-zlk' => [2, 'region']];
$REGCODE = ['liberecko' => 'LBK', 'kraj-pha' => 'PHA', 'kraj-jhc' => 'JHC', 'kraj-plk' => 'PLK', 'kraj-kvk' => 'KVK', 'kraj-ulk' => 'ULK', 'kraj-hkk' => 'HKK', 'kraj-pak' => 'PAK', 'kraj-vys' => 'VYS', 'kraj-jhm' => 'JHM', 'kraj-olk' => 'OLK', 'kraj-msk' => 'MSK', 'kraj-zlk' => 'ZLK'];
$RE_SENS = '/zemř|zahyn|úmrt|mrtv|obět|tragéd|tragick|popra|vražd|zabil|zabit|smrt|pohřb|sebevra|znásil|sexuál|pedofil|zneuží|týrán|teror|útok|střelb|bomb|výbuch|válk|vojsk|armád|raket|dron|ukrajin|rusk|putin|izrael|gaz|hamás|íránu|migra|uprchl|islám|náboženst|soud|obžal|obvin|policie|zadrž|kriminal|podvod|korupc|úplat|vazb|vězen|babiš|fiala|okamura|rakušan|vláda|vládní|premiér|ministr|prezident|poslan|senát|sněmovn|opozic|koalic|volb|hnutí ano|pirát|stačilo!|politi|demonstr|protest|stávk|česká televiz|poplat|dezinform|epidemi|očkov/iu';
$RE_PARTY = '/\b(ODS|SPD|STAN|ANO|TOP 09|KDU-ČSL|ČSSD)\b/u'; /* zkratky stran jen jako celá slova a velkými písmeny */
$RE_POS = '/vyhrál|vítěz|zvítěz|ocenění|cen[auy] za|úspěch|rekord|otevř|výstav|festival|koncert|oslav|jubile|narodil|pomoc|sbírk|dobrovol|zachránil|nový park|obnov|opraven|zdarma|vánoč|advent|jarmark|tradic/iu';
$RE_WARN = '/výstrah|varov|uzavř|uzavír|omezen|objížď|nehod|náledí|vichřic|povod|požár|smog|mráz|sněh|kalamit|výpadek|odstáv|nebezpeč/iu';
$RE_KUL = '/výstav|koncert|divadl|festival|galeri|muze|kniha|film|kino|kultur|hudb/iu';
/* česky psaná zpráva má vždy českou diakritiku; bez ní (nebo s azbukou, CJK, arabštinou) jde o cizí jazyk */
function foreign($t) { if (preg_match('/[\p{Cyrillic}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Arabic}]/u', $t)) return true;
  return !preg_match('/[ěščřžýáíéůúňťďĚŠČŘŽÝÁÍÉŮÚŇŤĎ]/u', $t); }
function sentences_cs($s) { preg_match_all('/[^.!?…]+(?:[.!?…]+|$)/u', $s, $m); $o = [];
  foreach ($m[0] as $x) { $x = trim($x); if ($x === '') continue;
    /* „27.“ nebo „20. listopadu“: řadová číslovka není konec věty */
    if ($o && preg_match('/\d\.$/u', end($o)) && preg_match('/^[a-zá-ž0-9]/u', $x)) { $o[count($o) - 1] .= ' ' . $x; continue; }
    $o[] = $x; } return $o; }
function news_text($title, $desc) {
  $L = array_filter(sentences_cs((string)$desc), function ($x) use ($title) {
    return !preg_match('/(…|\.\.\.)\s*$/u', $x) && mb_stripos($x, mb_substr($title, 0, 30)) === false && mb_strlen($x) > 12; });
  return implode(' ', array_slice(array_values($L), 0, 3));
}
$weekend = in_array((int)date('N'), [6, 7], true);
function host_for($c, $p, $weekend, $text) { global $RE_KUL;
  if ($weekend && $c !== 'sport' && ($c === 'kultura' || $p === 'radost' || preg_match($RE_KUL, $text))) return 'simona';
  return ['domaci' => 'tereza', 'region' => 'adela', 'pocasi' => 'adela', 'zahranici' => 'ondrej', 'ekonomika' => 'ondrej', 'sport' => 'marek', 'zdravi' => 'vera', 'kultura' => 'vera', 'film' => 'simona', 'show' => 'simona'][$c] ?? 'tereza'; }

$cand = []; $used = [];
/* stejná událost s jiným titulkem (dva zdroje, dva kanály): porovnání slovních kmenů titulku i textu */
$have = []; foreach ((vs_json("$VS/index.json.php", ['items' => []])['items']) as $it) $have[] = norm_tokens($it['title'] . ' ' . $it['text']);
foreach ((vs_json("$VS/pending.json.php", ['items' => []])['items']) as $it) $have[] = norm_tokens($it['x']['title'] . ' ' . $it['x']['text']);
function dup_of($tok, $have) { foreach ($have as $h) { $sh = count(array_intersect($tok, $h)); $u = count(array_unique(array_merge($tok, $h)));
    if ($sh >= 4 && $u && $sh / $u >= 0.22) return true; } return false; }
foreach ($PLAN as $ch => [$n, $cat]) {
  $xml = rd("$DATA/channels/$ch.xml.php"); if (!$xml) continue;
  $d = new DOMDocument(); if (!@$d->loadXML($xml)) continue;
  $got = 0;
  foreach ($d->getElementsByTagName('item') as $it) {
    if ($got >= $n) break;
    $g = function ($t) use ($it) { $e = $it->getElementsByTagName($t)->item(0); return $e ? trim($e->textContent) : ''; };
    $title = clean_text($g('title'), 300); $guid = $g('guid');
    $src = $it->getElementsByTagNameNS(NTV_NS, 'source')->item(0); $lang = $src ? $src->getAttribute('lang') : 'cs';
    if ($lang !== 'cs' || $title === '' || isset($used[$guid]) || foreign($title . ' ' . $g('description'))) continue;
    $text = news_text($title, clean_text($g('description'), 1200));
    $tok = norm_tokens($title . ' ' . $text); if (dup_of($tok, $have)) { $used[$guid] = 1; continue; } $have[] = $tok;
    $also = $it->getElementsByTagNameNS(NTV_NS, 'also')->item(0);
    $srcName = vs_pub_strip($g('source') . ($also ? ', ' . trim($also->textContent) : ''));
    if ($srcName === '' || preg_match(VS_PUB_RE, $g('source') . ' ' . $g('link'))) continue;
    $all = $title . ' ' . $text;
    $c = $cat; if ($ch === 'hlavni' && kw_hit($all, $KW['region'])) $c = 'region';
    if (in_array($c, ['domaci', 'region'], true) && kw_hit($all, $KW['sport'])) $c = 'sport';
    elseif ($c === 'domaci' && preg_match($RE_KUL, $all)) $c = 'kultura';
    $p = preg_match($RE_WARN, $all) ? 'varovani' : (preg_match($RE_POS, $all) ? 'radost' : 'info');
    $sens = (bool)preg_match($RE_SENS, $all) || (bool)preg_match($RE_PARTY, $all);
    $used[$guid] = 1; $got++;
    $cand[] = ['guid' => $guid, 'sens' => $sens, 'why' => $sens ? (preg_match($RE_SENS, $all, $mm) || preg_match($RE_PARTY, $all, $mm) ? $mm[0] : '') : '',
      'x' => ['title' => $title, 'text' => $text, 'c' => $c, 'p' => $p, 't' => $sens ? 'sporne' : 'neutral', 'src' => $srcName, 'host' => host_for($c, $p, $weekend, $all), 'auto' => 1, 'reg' => $c === 'region' ? ($REGCODE[$ch] ?? 'LBK') : '']];
  }
}

/* 3) zapsat: běžné do vysílání, citlivé do čekárny (každou zprávu jen jednou) */
$cfgMax = (int)($cfg['per_run'] ?? 14); $pub = 0; $wait = []; $skip = 0;
vs_locked(function (&$idx, &$pend) use ($cand, $cfgMax, &$pub, &$wait, &$skip) {
  foreach ($cand as $k) {
    if (isset($pend['seen'][$k['guid']])) { $skip++; continue; }
    $pend['seen'][$k['guid']] = time();
    [$id, $item] = vs_item($k['x'], null);
    if (isset($idx['items'][$id])) { $skip++; continue; }
    if ($k['sens']) { $pend['items'][$id] = ['id' => $id, 'ts' => time(), 'why' => $k['why'], 'x' => $k['x']]; $wait[] = $id; continue; }
    if ($pub >= $cfgMax) continue;
    $idx['items'][$id] = $item; $pub++;
  }
});

/* 4) e-mail ke schválení */
$mailed = false;
if ($wait && filter_var($cfg['email'], FILTER_VALIDATE_EMAIL)) {
  $pend = vs_json("$VS/pending.json.php", ['items' => []]); $b = vs_base();
  $h = '<div style="font:15px/1.5 Arial,sans-serif;color:#1f2937;max-width:640px"><h2 style="margin:0 0 6px">Naše TV: ' . count($wait) . ' ' . (count($wait) === 1 ? 'zpráva čeká' : 'zprávy čekají') . ' na schválení</h2>'
    . '<p style="color:#6b7280;margin:0 0 16px">Tyto zprávy autopilot nezařadil sám, protože se týkají citlivého nebo sporného tématu. Po schválení půjdou hned do vysílání.</p>';
  foreach ($wait as $id) { $p = $pend['items'][$id] ?? null; if (!$p) continue; $x = $p['x'];
    $ok = $b . '/api/vysilani.php?a=schvalit&id=' . $id . '&s=' . vs_sig($id, 'ok');
    $no = $b . '/api/vysilani.php?a=schvalit&id=' . $id . '&s=' . vs_sig($id, 'no') . '&ne=1';
    $h .= '<div style="border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;margin:0 0 12px"><b style="font-size:16px">' . htmlspecialchars($x['title']) . '</b>'
      . '<p style="margin:6px 0">' . htmlspecialchars($x['text']) . '</p><p style="margin:0 0 10px;color:#6b7280;font-size:13px">Zdroj: ' . htmlspecialchars($x['src']) . ' · téma: „' . htmlspecialchars($p['why']) . '“</p>'
      . '<a href="' . $ok . '" style="display:inline-block;background:#16a34a;color:#fff;text-decoration:none;padding:9px 18px;border-radius:8px;font-weight:bold">Schválit do vysílání</a> &nbsp; '
      . '<a href="' . $no . '" style="color:#6b7280">Nevysílat</a></div>'; }
  $h .= '<p style="color:#9ca3af;font-size:12px">Odkaz otevře stránku, kde volbu potvrdíte jedním kliknutím. Neschválené zprávy po 7 dnech zmizí.</p></div>';
  $subj = '=?UTF-8?B?' . base64_encode('Naše TV – ke schválení: ' . count($wait)) . '?=';
  $hdr = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: =?UTF-8?B?" . base64_encode('Naše TV – autopilot') . "?= <noreply@" . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'freecztv.online') . ">";
  $mailed = @mail($cfg['email'], $subj, $h, $hdr);
}
$cfg = vs_config(); $cfg['last'] = ['kdy' => time(), 'zverejneno' => $pub, 'ke_schvaleni' => count($wait), 'email' => $mailed, 'preskoceno' => $skip]; vs_config_save($cfg);
flock($run, LOCK_UN);
done(['ok' => true] + $cfg['last']);
