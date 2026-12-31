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
require_once __DIR__ . '/../lib/magazin.php'; mz_mesicne();   /* konec měsíce: návrh magazínu ke schválení */
$cfg = vs_config();
if (empty($cfg['enabled']) && empty($_GET['force'])) done(['ok' => true, 'skip' => 'vypnuto']);
if (empty($_GET['force']) && time() - (int)$cfg['last_run'] < max(1, (float)$cfg['every_h']) * 3600 - 120) done(['ok' => true, 'skip' => 'ještě není čas']);
$run = fopen("$VS/auto.lock", 'c'); if (!flock($run, LOCK_EX | LOCK_NB)) done(['ok' => true, 'skip' => 'právě běží']);
/* 1) obnovit zdroje a kanály. Dva kroky: hosting běh po 60 s ukončí, a pomalé zdroje by pak vzaly čas na zařazení zpráv.
   Starší kanály se obnoví v jednom běhu, zařazuje až další spuštění. Každý krok se zapíše předem, takže ani ukončený běh nic nezablokuje. */
$kan = json_decode((string)rd("$DATA/channels/index.json.php"), true); $stari = time() - (int)($kan['built'] ?? 0);
if ($stari > 1200 && time() - (int)($cfg['obnova'] ?? 0) > 600) { $cfg['obnova'] = time(); vs_config_save($cfg); build_channels(12); done(['ok' => true, 'krok' => 'zdroje', 'skip' => 'zdroje obnoveny, zprávy zařadí další spuštění']); }
$cfg['last_run'] = time(); vs_config_save($cfg);   /* hned, ať ho souběžné požadavky nespouští znovu */
$purged = vs_purge_public();

/* 2) kandidáti z kanálů (jen česky psané zprávy – cizí jazyk by moderátor četl česky) */
require_once __DIR__ . '/../lib/pravidla.php';
require_once __DIR__ . '/../lib/sezony.php';
require_once __DIR__ . '/../lib/prepis.php';
require_once __DIR__ . '/../lib/vyroci_db.php';
$IDX0 = vs_json("$VS/index.json.php", ['items' => []]); $PX = px_ziva($IDX0);   /* běží přepis? pak lze brát i firmy a angličtinu */
$SEZ = sz_active();   /* období roku (Vánoce, Silvestr, Velikonoce…): sezónní zprávy jdou v kanálu lehce dopředu */
$PR = pr_load();   /* všechna pravidla třídění se nastavují ve studiu: záložka Pravidla zpráv */
$PLAN = []; $REGCODE = []; foreach ($PR['plan'] as $ch => $q) { if ((int)$q['pocet'] > 0) $PLAN[$ch] = [(int)$q['pocet'], $q['rub']]; if (!empty($q['reg'])) $REGCODE[$ch] = $q['reg']; }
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

$firMax = max(1, (int)(px_pravidla()['denne_firem_na_kraj_dulezite'] ?? 4));   /* strop firemních zpráv na kraj, i když jsou důležité */
$cand = []; $used = []; $zVyd = []; $medV = []; foreach ($REG as $r0) if (($r0['cat'] ?? '') !== 'firmy' && mb_stripos((string)($r0['owner'] ?? ''), 'úřad') === false) $medV[$r0['name'] ?? ''] = 1;   /* názvy zpravodajských médií */
$vcera = (new DateTime('yesterday', new DateTimeZone('Europe/Prague')))->getTimestamp();
/* stejná událost s jiným titulkem (dva zdroje, dva kanály): porovnání slovních kmenů titulku i textu */
$have = []; foreach ($IDX0['items'] as $it) { $have[] = norm_tokens($it['title'] . ' ' . $it['text']);
  if (!empty($it['prepis']['puv'])) $have[] = norm_tokens($it['prepis']['puv']['title'] . ' ' . $it['prepis']['puv']['text']); }
foreach ((vs_json("$VS/pending.json.php", ['items' => []])['items']) as $it) $have[] = norm_tokens($it['x']['title'] . ' ' . $it['x']['text']);
function dup_of($tok, $have) { foreach ($have as $h) { $sh = count(array_intersect($tok, $h)); $u = count(array_unique(array_merge($tok, $h)));
    if ($sh >= 4 && $u && $sh / $u >= 0.22) return true; } return false; }
foreach ($PLAN as $ch => [$n, $cat]) {
  $xml = rd("$DATA/channels/$ch.xml.php"); if (!$xml) continue;
  $d = new DOMDocument(); if (!@$d->loadXML($xml)) continue;
  $got = 0; $gotF = 0; $its = [];   /* firem vybereme víc, o pořadí rozhodnou body důležitosti v kroku 3 */
  foreach ($d->getElementsByTagName('item') as $i0 => $it0) { $tx = ''; foreach (['title', 'description'] as $tg) { $e0 = $it0->getElementsByTagName($tg)->item(0); if ($e0) $tx .= ' ' . $e0->textContent; }
    $sr0 = $it0->getElementsByTagNameNS(NTV_NS, 'source')->item(0); $its[] = [($sr0 && $sr0->getAttribute('id') === 'chmu-cap' ? 1000 : 0) + ($SEZ ? sz_score($tx, $SEZ) : 0), $i0, $it0]; }   /* platná výstraha jde první */
  usort($its, function ($a, $b) { return $b[0] <=> $a[0] ?: $a[1] <=> $b[1]; });   /* stejně vhodné zůstávají ve starém pořadí */
  foreach (array_map(function ($x) { return $x[2]; }, $its) as $it) {
    if ($got >= $n && ($gotF >= $firMax * 5 || !isset($REGCODE[$ch]))) break;
    $g = function ($t) use ($it) { $e = $it->getElementsByTagName($t)->item(0); return $e ? trim($e->textContent) : ''; };
    $title = clean_text($g('title'), 300); $guid = $g('guid');
    $src = $it->getElementsByTagNameNS(NTV_NS, 'source')->item(0); $lang = $src ? $src->getAttribute('lang') : 'cs';
    $sid = $src ? $src->getAttribute('id') : ''; $firma = ($REG[$sid]['cat'] ?? '') === 'firmy' ? $REG[$sid]['pub'] : ''; $jen = $firma !== '';
    if ($title === '' || isset($used[$guid]) || ($jen && !$PX)) continue;   /* firemní sdělení jen přepsané a označené */
    $doma = isset($REGCODE[$ch]) && in_array($REG[$sid]['region'] ?? '', $CHANNELS[$ch]['regions'] ?? [], true);
    $mistF = $jen && $REG[$sid]['region'] !== 'ČR'; if ($jen && ($mistF ? !$doma || $gotF >= $firMax * 5 : $ch !== 'firmy')) continue; if (!$jen && $got >= $n) continue;   /* místní výrobce patří do svého kraje, nad běžné množství jen důležité (krok 3) */
    $mistni = ($REG[$sid]['cat'] ?? '') === 'urady' && $REG[$sid]['region'] !== 'ČR'; if ($mistni && !$doma) continue;   /* místní úřad jen do kanálu svého kraje, i když zapadá do jiného tématu */
    if (!($jen && $lang === 'en') && ($lang !== 'cs' || foreign($title . ' ' . $g('description')))) continue;
    $cap = $sid === 'chmu-cap'; $text = $cap ? clean_text($g('description'), 700) : news_text($title, clean_text($g('description'), 1200));
    if (px_stat_zdroj($sid) && px_stat($title, $text) !== '') [$title, $text] = px_stat_uprav($title, $text) ;
    $tok = norm_tokens($title . ' ' . $text); if (!$cap && dup_of($tok, $have)) { $used[$guid] = 1; continue; } $have[] = $tok;
    $also = $it->getElementsByTagNameNS(NTV_NS, 'also')->item(0);
    $srcName = vs_pub_strip($g('source') . ($also ? ', ' . trim($also->textContent) : ''));
    if ($srcName === '' || preg_match(VS_PUB_RE, $g('source') . ' ' . $g('link'))) continue;
    $all = $title . ' ' . $text;
    $cl = pr_classify($title, $text, $cat, ['vikend' => $weekend]);   /* rubrika, účel, citlivost a moderátor podle pravidel ze studia */
    $c = $cl['c']; $p = $cl['p']; $sens = $cl['citliva']; $title = $cap ? $title : pr_title($title); if (mb_strlen($title) < 8) continue;
    if ($cap) { $c = 'pocasi'; $p = 'varovani'; $sens = []; foreach (pr_load()['rubriky'] as $r9) if ($r9['id'] === 'pocasi') $cl['host'] = $r9['host']; }   /* úřední výstraha: doslova, bez čekání na schválení */
    if ($mistni || $mistF) $c = 'region';   /* zpráva krajského nebo městského úřadu patří do svého kraje */
    /* 2.71: co smíme použít – přepis, jen odkaz, doslova, nebo nic (lib/prevzeti.json) */
    $kf = $it->getElementsByTagNameNS(NTV_NS, 'confirmed')->item(0); $potv = $kf ? (int)$kf->textContent : 1; $ur = $it->getElementsByTagNameNS(NTV_NS, 'official')->length > 0;
    $U = px_rozhodni($sid, $REG[$sid] ?? [], $potv, $ur, $title, $text, $g('link'), $sens); $used[$guid] = 1;
    if ($U['uziti'] === 'nepouzivat') continue;
    $vyd = $REG[$sid]['pub'] ?? $sid; if ($U['trida'] === 'media' && ($zVyd[$vyd] = ($zVyd[$vyd] ?? 0) + 1) > (int)(px_pravidla()['media_max_z_jednoho_vydavatele'] ?? 3)) continue;
    if ($mistF) $gotF++; else $got++;
    $body = $jen ? px_firma_body($title, $text) : 0; $medi = $U['trida'] === 'urad' && $also && array_filter(array_map('trim', explode(',', $also->textContent)), function ($q) use ($medV) { return isset($medV[$q]); });
    $cerstva = ($U['trida'] === 'media' || $medi) && (int)strtotime($g('pubDate')) >= $vcera;   /* do Zpráv dne jde jen dnešek a včerejšek ze zpravodajských médií */
    $cand[] = ['guid' => $guid, 'cap' => $cap, 'body' => $body, 'prio' => min(3, $body) + ($cerstva ? 3 : 0) + min(4, $potv) + ($U['uziti'] === 'odkaz' ? 0 : 2) + ($cap ? 20 : ($p === 'varovani' ? 3 : 0)), 'sens' => $sens, 'why' => $sens ? implode(', ', $cl['citliva_slova']) : '',
      'x' => ['title' => $title, 'text' => $text, 'c' => $c, 'p' => $p, 't' => $sens ? 'sporne' : 'neutral', 'src' => $srcName, 'url' => (preg_match('~^https?://~i', $g('link')) ? mb_substr(trim($g('link')), 0, 500) : ''), 'host' => $cl['host'], 'auto' => 1, 'ts' => (int)strtotime($g('pubDate')), 'reg' => $c === 'region' ? ($REGCODE[$ch] ?? 'LBK') : '']
      + ['prepis' => ['stav' => $U['uziti'] === 'prepis' ? 'ceka' : '', 'puv' => ['title' => $title, 'text' => $text, 'lang' => $lang, 'src' => $srcName, 'firma' => $firma, 'trida' => $U['trida']]] + $U + ($medi ? ['media' => 1] : []) + ($jen ? ['jen' => 1] : [])]];
  }
}

/* 2b) doplnit odkaz na originál zprávám, které ho ještě nemají (shoda titulku s položkou v kanálech) */
$LINKS = [];
foreach (glob("$DATA/channels/*.xml.php") ?: [] as $f) { $xml = rd($f); if (!$xml) continue; $d2 = new DOMDocument(); if (!@$d2->loadXML($xml)) continue;
  foreach ($d2->getElementsByTagName('item') as $it2) { $t2 = $it2->getElementsByTagName('title')->item(0); $l2 = $it2->getElementsByTagName('link')->item(0);
    if ($t2 && $l2 && preg_match('~^https?://~i', trim($l2->textContent))) $LINKS[] = [norm_tokens(clean_text($t2->textContent, 300)), trim($l2->textContent)]; } }

/* 3) zapsat: běžné do vysílání, citlivé do čekárny (každou zprávu jen jednou) */
usort($cand, function ($a, $b) { return $b['prio'] <=> $a['prio']; });   /* raději méně a důležitější: potvrzené a úřední napřed, denní strop */
$den = ($cfg['den']['d'] ?? '') === date('Y-m-d') ? (int)$cfg['den']['n'] : 0;
$denK = ($cfg['den']['d'] ?? '') === date('Y-m-d') ? (array)($cfg['den']['kraje'] ?? []) : []; $naKraj = (int)(px_pravidla()['denne_na_kraj'] ?? 2); $pubK = 0; $firKraj = (int)(px_pravidla()['denne_firem_na_kraj'] ?? 1); $firBody = max(1, (int)(px_pravidla()['firma_dulezite']['min_bodu'] ?? 1));   /* kraje mají vlastní strop, aby nevytlačily celostátní zprávy */
$ted = new DateTime('now', new DateTimeZone('Europe/Prague')); $cfgMax = min((int)($cfg['per_run'] ?? 14), px_zbyva((int)($denK['ZP'] ?? 0), 60 * (int)$ted->format('G') + (int)$ted->format('i'))); $pub = 0; $zp = 0;   /* ZP = dnešní celostátní zprávy z médií; úřady, firmy a kraje mají vlastní stropy */ $wait = []; $skip = 0;
vs_locked(function (&$idx, &$pend) use ($cand, $cfgMax, &$pub, &$wait, &$skip, $LINKS, &$denK, $naKraj, $firKraj, $firMax, $firBody, &$pubK, &$zp) {
  $ufMax = (int)(px_pravidla()['denne_uradu_a_firem_celostatne'] ?? 12);
  foreach ($idx['items'] as $bid => $bit) { if (!empty($bit['url']) || !$LINKS) continue; $bt = norm_tokens($bit['title']); if (count($bt) < 3) continue;
    foreach ($LINKS as [$lt, $lu]) { $sh = count(array_intersect($bt, $lt)); $u = count(array_unique(array_merge($bt, $lt))); if ($u && $sh >= 3 && $sh / $u >= 0.6) { $idx['items'][$bid]['url'] = mb_substr($lu, 0, 500); break; } } }
  foreach ($cand as $k) {
    if (isset($pend['seen'][$k['guid']])) { $skip++; continue; }
    $kr = $k['x']['reg'] ?? ''; $tr = $k['x']['prepis']['trida'] ?? ''; $fk = $kr !== '' && $tr === 'firma'; $kc = $fk ? $kr . '-F' : $kr; $sebou = !$k['sens'];
    $uf = $kr === '' && $tr !== 'media' && empty($k['x']['prepis']['media']) && empty($k['cap']); if ($sebou && $uf && ($denK['UF'] ?? 0) >= $ufMax) { $skip++; continue; }   /* celostátní úřady a firmy nesmějí vytlačit zpravodajství */
    if ($sebou && ($kr !== '' ? ($denK[$kc] ?? 0) >= ($fk ? ($k['body'] >= $firBody ? $firMax : $firKraj) : $naKraj) : !$uf && empty($k['cap']) && $zp >= $cfgMax)) { $skip++; continue; }   /* na co se dnes nedostalo, může přijít příště */
    $pend['seen'][$k['guid']] = time();
    [$id, $item] = vs_item($k['x'], null);
    if (isset($idx['items'][$id])) { $skip++; continue; }
    if ($k['sens']) { $pend['items'][$id] = ['id' => $id, 'ts' => time(), 'why' => $k['why'], 'x' => $k['x']]; $wait[] = $id; continue; }
    $idx['items'][$id] = $item; if ($kr !== '') { $denK[$kc] = ($denK[$kc] ?? 0) + 1; $pubK++; } else { $pub++; if ($uf) $denK['UF'] = ($denK['UF'] ?? 0) + 1; elseif (empty($k['cap'])) { $zp++; $denK['ZP'] = ($denK['ZP'] ?? 0) + 1; } }
  }
});

/* 3b) V tento den: ověřit nejbližší dny databáze */
try { vy_prubezne(2); } catch (Throwable $e) {}

/* 4) e-mail ke schválení */
$mailed = false;
if ($wait && filter_var($cfg['email'], FILTER_VALIDATE_EMAIL)) {
  $pend = vs_json("$VS/pending.json.php", ['items' => []]); $b = vs_base();
  $h = '<div style="font:15px/1.5 Arial,sans-serif;color:#1f2937;max-width:640px"><h2 style="margin:0 0 6px">Naše TV: ' . count($wait) . ' ' . (count($wait) === 1 ? 'zpráva čeká' : 'zprávy čekají') . ' na schválení</h2>'
    . '<p style="color:#6b7280;margin:0 0 16px">Tyto zprávy autopilot nezařadil sám, protože se týkají citlivého nebo sporného tématu. Po schválení půjdou hned do vysílání.</p>';
  foreach ($wait as $id) { $p = $pend['items'][$id] ?? null; if (!$p) continue; $x = px_vydej($p['x']); if (!empty($x['jen_odkaz'])) $x['text'] = '(Ve vysílání zazní jen titulek, zdroj bude napsaný na obrazovce.)';
    $ok = $b . '/api/vysilani.php?a=schvalit&id=' . $id . '&s=' . vs_sig($id, 'ok');
    $no = $b . '/api/vysilani.php?a=schvalit&id=' . $id . '&s=' . vs_sig($id, 'no') . '&ne=1';
    $h .= '<div style="border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;margin:0 0 12px"><b style="font-size:16px">' . htmlspecialchars($x['title']) . '</b>'
      . '<p style="margin:6px 0">' . htmlspecialchars($x['text']) . '</p><p style="margin:0 0 10px;color:#6b7280;font-size:13px">Zdroj: ' . htmlspecialchars($x['src']) . ' · téma: „' . htmlspecialchars($p['why']) . '“</p>'
      . '<a href="' . $ok . '" style="display:inline-block;background:#16a34a;color:#fff;text-decoration:none;padding:9px 18px;border-radius:8px;font-weight:bold">Schválit do vysílání</a> &nbsp; '
      . '<a href="' . $no . '" style="color:#6b7280">Nevysílat</a></div>'; }
  $h .= '<p style="color:#9ca3af;font-size:12px">Klepnutí na odkaz zprávu rovnou vyřídí a pošle vám potvrzení. Neschválené zprávy po 7 dnech zmizí.</p></div>';
  $subj = '=?UTF-8?B?' . base64_encode('Naše TV – ke schválení: ' . count($wait)) . '?=';
  $hdr = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: =?UTF-8?B?" . base64_encode('Naše TV – autopilot') . "?= <noreply@" . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'freecztv.online') . ">";
  $mailed = @mail($cfg['email'], $subj, $h, $hdr);
}
$cfg = vs_config(); $cfg['den'] = ['d' => date('Y-m-d'), 'n' => $den + $pub, 'kraje' => $denK]; $pub += $pubK; $cfg['last'] = ['kdy' => time(), 'zverejneno' => $pub, 'ke_schvaleni' => count($wait), 'email' => $mailed, 'preskoceno' => $skip, 'obdobi' => array_map(function ($x) { return $x[0]; }, $SEZ)]; vs_config_save($cfg);
flock($run, LOCK_UN);
done(['ok' => true] + $cfg['last']);
