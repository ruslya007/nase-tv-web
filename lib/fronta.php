<?php
/* Naše TV – fronta výstrah a mimořádných zpráv pro samostatný panel (/panel/). Obnovuje se zvlášť a před běžnými zprávami.
   Do fronty patří jen: 1) platné výstrahy ČHMÚ, 2) velké přírodní události ve světě (USGS, GDACS),
   3) zprávy, které redakce označila jako mimořádné, nebo je potvrdily aspoň tři nezávislé redakce. Citlivé zprávy až po schválení ve Studiu.
   Každá položka: id, druh (vystraha|udalost|zprava), st 1–3, titul, text, misto, la, lo, kr[], od, do (0 = do odvolání), kdy, zdroj, url. */
require_once __DIR__ . '/feeds.php'; require_once __DIR__ . '/vstore.php'; require_once __DIR__ . '/pravidla.php'; require_once __DIR__ . '/prepis.php';
const FR_KRAJE = ['11' => 'PHA', '21' => 'STC', '31' => 'JHC', '32' => 'PLK', '41' => 'KVK', '42' => 'ULK', '51' => 'LBK', '52' => 'HKK', '53' => 'PAK', '61' => 'VYS', '62' => 'JHM', '71' => 'OLK', '72' => 'ZLK', '81' => 'MSK'];
const FR_SVET = ['usgs' => ['https://earthquake.usgs.gov/earthquakes/feed/v1.0/summary/4.5_day.geojson', 300], 'gdacs' => ['https://www.gdacs.org/xml/rss.xml', 900]];
const FR_OTRES_SVET = 6.5; const FR_OTRES_EVROPA = 5.0;   /* od jaké síly je zemětřesení událost pro panel */
$FRD = $DATA . '/fronta'; if (!is_dir($FRD)) @mkdir($FRD, 0750, true);
function fr_mista() { static $M; return $M ?? ($M = json_decode((string)file_get_contents(__DIR__ . '/mista.json'), true)); }
/* najde místo v českém titulku: obec → světové město → kraj → země; uvnitř skupiny to, které je v textu první */
function fr_misto($text) { $N = [];
  foreach (fr_mista()['mista'] as $m) { $t = $m['t']; if (!preg_match('/(?<![\p{L}])(?:' . $m['v'] . ')(?![\p{L}])/u', $text, $q, PREG_OFFSET_CAPTURE)) continue; if (!isset($N[$t]) || $q[0][1] < $N[$t][0]) $N[$t] = [$q[0][1], $m]; }
  if (($N['obec'][1]['n'] ?? '') === 'Praha' && ((isset($N['zeme']) && $N['zeme'][1]['a'] !== 'CZE') || isset($N['mesto']))) unset($N['obec']);   /* „Praha pomůže Ukrajině“ se netýká města */
  foreach (['obec', 'mesto', 'kraj', 'zeme'] as $t) if (isset($N[$t])) { $m = $N[$t][1]; return ['misto' => $m['n'], 'la' => $m['la'], 'lo' => $m['lo'], 'typ' => $t] + (isset($m['k']) ? ['kr' => [$m['k']]] : []); }
  return null; }
function fr_zeme($a) { foreach (fr_mista()['mista'] as $m) if (($m['a'] ?? '') === $a) return $m['n']; return ''; }
function fr_zeme_en($en) { $a = fr_mista()['en'][mb_strtolower(trim((string)$en))] ?? ''; return $a !== '' ? fr_zeme($a) : ''; }
function fr_cislo($x, $d = 1) { return number_format((float)$x, $d, ',', ' '); }
/* ---------- výstrahy ČHMÚ ---------- */
function fr_vystrahy($meta, $now) { $o = []; if ($now - (int)($meta['cap']['kdy'] ?? 0) > 6 * 3600) return $o;   /* neověřené výstrahy neukazujeme */
  foreach ($meta['cap']['platne'] ?? [] as $t => $p) { if (!isset($p['kr']) || ($p['do'] && $p['do'] <= $now)) continue; $kr = []; foreach ($p['kr'] as $k) if (isset(FR_KRAJE[$k])) $kr[] = FR_KRAJE[$k];
    $kde = preg_match('/ – (.+), do (?:odvolání|\d)/u', $t, $m) ? $m[1] : 'Česko'; $K = fr_mista()['kraje']; $la = $lo = 0; foreach ($kr as $k) { $la += $K[$k][1]; $lo += $K[$k][2]; } $n = count($kr); if ($n > 1 && $n < 6) $kde = 'kraje ' . $kde;
    $jen = trim(preg_replace('/^Stupeň nebezpečí je [^.]+\.\s*Výstraha platí od .*?(?:odvolání|\d:\d\d)(?: v těchto krajích: [^.]+)?\.\s*/u', '', $p['x']));
    $o[] = ['id' => 'v' . substr(md5($t), 0, 12), 'druh' => 'vystraha', 'st' => (int)$p['st'], 'titul' => $p['jev'], 'text' => $jen, 'misto' => mb_strtoupper(mb_substr($kde, 0, 1)) . mb_substr($kde, 1), 'la' => $n ? round($la / $n, 2) : 49.8, 'lo' => $n ? round($lo / $n, 2) : 15.5,
      'typ' => 'kraj', 'kr' => $kr, 'od' => (int)$p['zac'], 'do' => (int)$p['do'], 'kdy' => (int)$p['od'], 'zdroj' => 'ČHMÚ', 'url' => 'https://www.chmi.cz/']; }
  return $o; }
/* ---------- zemětřesení (USGS, volné dílo) ---------- */
function fr_usgs($json, $now) { $j = json_decode((string)$json, true); if (!is_array($j['features'] ?? null)) return null; $o = [];
  foreach ($j['features'] as $f) { $p = $f['properties'] ?? []; $g = $f['geometry']['coordinates'] ?? null; if (!$g || ($p['type'] ?? '') !== 'earthquake' || ($p['status'] ?? '') === 'deleted') continue;
    $m = (float)$p['mag']; $lo = (float)$g[0]; $la = (float)$g[1]; $al = $p['alert'] ?? ''; $kdy = (int)($p['time'] / 1000); if ($now - $kdy > 86400) continue;
    $ev = $la > 34 && $la < 72 && $lo > -25 && $lo < 45; if ($m < ($ev ? FR_OTRES_EVROPA : FR_OTRES_SVET) && !in_array($al, ['orange', 'red'], true)) continue;
    $pl = (string)($p['place'] ?? ''); $kus = explode(',', $pl); $z = fr_zeme_en(end($kus)); $misto = $z !== '' ? $z : $pl; $more = !preg_match('/\bkm\b/', $pl);
    $o[] = ['id' => 'z' . preg_replace('/\W/', '', (string)$f['id']) . ($al === 'red' ? 3 : ($al === 'orange' ? 2 : '')), 'druh' => 'udalost', 'st' => $al === 'red' ? 3 : ($al === 'orange' || $m >= 7.5 ? 2 : 1), 'titul' => 'Zemětřesení o síle ' . fr_cislo($m),
      'text' => ($more && $z !== '' ? 'Ohnisko leží u pobřeží nebo v širší oblasti země. ' : '') . 'Hloubka ohniska ' . fr_cislo($g[2] ?? 0, 0) . ' km.' . (($p['status'] ?? '') === 'reviewed' ? '' : ' Údaje jsou předběžné.'), 'misto' => $misto, 'la' => round($la, 2), 'lo' => round($lo, 2), 'typ' => 'bod', 'kr' => [],
      'od' => $kdy, 'do' => $kdy + 86400, 'kdy' => $kdy, 'zdroj' => 'USGS', 'url' => preg_match('~^https://earthquake\.usgs\.gov/~', (string)($p['url'] ?? '')) ? $p['url'] : 'https://earthquake.usgs.gov/']; }
  return $o; }
/* ---------- cyklony, povodně, sopky a požáry (GDACS; jen oranžový a červený stupeň, zemětřesení bereme od USGS) ---------- */
function fr_gdacs($xml, $now) { $d = new DOMDocument(); if (!@$d->loadXML((string)$xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || !$d->getElementsByTagName('channel')->length) return null; $o = [];
  $T = ['TC' => 'Tropická cyklona', 'FL' => 'Povodně', 'VO' => 'Sopečná činnost', 'WF' => 'Rozsáhlé požáry'];
  foreach ($d->getElementsByTagName('item') as $i) { $h = function ($n) use ($i) { $e = $i->getElementsByTagNameNS('*', $n)->item(0); return $e ? trim($e->textContent) : ''; };
    $ty = $h('eventtype'); $al = $h('alertlevel'); if (!isset($T[$ty]) || !in_array($al, ['Orange', 'Red'], true) || $h('iscurrent') !== 'true') continue;
    $zm = strtotime($h('datemodified')) ?: strtotime($h('pubDate')); $la = $h('lat'); $lo = $h('long'); if (!$zm || $now - $zm > 3 * 86400 || $la === '' || $lo === '') continue;
    $z = []; foreach (preg_split('/\s*,\s*/', $h('country'), -1, PREG_SPLIT_NO_EMPTY) as $c) $z[] = fr_zeme_en($c) ?: $c; if (!$z && $h('iso3') !== '') $z[] = fr_zeme_en($h('iso3')); $z = array_values(array_unique(array_filter($z)));
    $misto = $z ? implode(', ', array_slice($z, 0, 3)) . (count($z) > 3 ? ' a další' : '') : 'otevřené moře'; $e = $i->getElementsByTagNameNS('*', 'severity')->item(0); $v = $e ? (float)$e->getAttribute('value') : 0;
    $o[] = ['id' => 'g' . $ty . preg_replace('/\D/', '', $h('eventid')) . ($al === 'Red' ? 3 : 2), 'druh' => 'udalost', 'st' => $al === 'Red' ? 3 : 2, 'titul' => $T[$ty] . ($ty === 'TC' && $h('eventname') !== '' ? ' ' . preg_replace('/-\d+$/', '', $h('eventname')) : ''),
      'text' => ($ty === 'TC' && $v > 0 ? 'Vítr dosahuje až ' . fr_cislo($v, 0) . ' km/h. ' : '') . 'Automatické hlášení, není to úřední výstraha.', 'misto' => $misto, 'la' => round((float)$la, 2), 'lo' => round((float)$lo, 2), 'typ' => 'oblast', 'kr' => [],
      'od' => strtotime($h('fromdate')) ?: $zm, 'do' => $zm + 3 * 86400, 'kdy' => $zm, 'zdroj' => 'GDACS (OSN a Evropská komise)', 'url' => 'https://www.gdacs.org/']; }
  return $o; }
/* ---------- mimořádné zprávy ---------- */
function fr_stopa($t) { $k = array_keys(array_flip(array_map('strval', norm_tokens($t)))); sort($k); return $k; }
function fr_redakci($src) { global $REG; $J = []; foreach ($REG as $r) $J[$r['name']] = $r['pub'] ?: $r['name']; $p = []; foreach (preg_split('/,\s+/', (string)$src) as $s) { $s = trim($s); if ($s !== '') $p[$J[$s] ?? $s] = 1; } return count($p); }
function fr_zpravy($idx, $kanal, $now) { global $REG; $o = []; $st = []; $mimo = ['sport', 'kultura', 'show', 'film', 'pocasi', 'historie'];
  $pridej = function ($puv, $titul, $src, $url, $kdy, $brk, $txt = '') use (&$o, &$st, $now) { $s = fr_stopa($puv); foreach ($st as $x) { $n = count(array_intersect($s, $x)); if ($n >= 3 && $n / max(1, count($s) + count($x) - $n) >= 0.45) return; } $st[] = $s;
    $titul = trim(preg_replace('/^\s*(ŽIVĚ|ONLINE|VIDEO|FOTO|OBRAZEM|AKTUALIZOVÁNO|AKTUÁLNĚ)\s*[:|–-]\s*/iu', '', $titul)); $m = fr_misto($titul . ' ' . $txt);
    $o[] = ['id' => 'n' . substr(md5(implode(' ', $s)), 0, 12), 'druh' => 'zprava', 'st' => $brk ? 2 : 1, 'titul' => $titul, 'text' => '', 'misto' => $m['misto'] ?? '', 'la' => $m['la'] ?? null, 'lo' => $m['lo'] ?? null, 'typ' => $m['typ'] ?? '', 'kr' => $m['kr'] ?? [],
      'od' => $kdy, 'do' => $kdy + ($brk ? 12 : 6) * 3600, 'kdy' => $kdy, 'zdroj' => implode(', ', array_slice(preg_split('/,\s+/', $src), 0, 3)), 'url' => $url]; };
  foreach ($idx['items'] ?? [] as $it) { $kdy = (int)($it['vyd'] ?? $it['ts']); $brk = !empty($it['brk']); if ($now - $kdy > ($brk ? 12 : 6) * 3600 || trim((string)$it['title']) === '' || !px_ven($it, $idx) || !in_array(px_druh($it), ['media', 'redakce'], true)) continue;
    $puv = (string)($it['prepis']['puv']['title'] ?? $it['title']); $var = $it['p'] === 'varovani' && pr_varovani_smi($puv) && !preg_match('/meteorolog|čhmú|výstrah|chmi/iu', $puv);
    if (!$brk && (in_array($it['c'], $mimo, true) || (fr_redakci($it['src']) < 3 && !$var))) continue; $v = px_vydej($it); $pridej($puv, $v['title'], (string)$it['src'], (string)($it['url'] ?? ''), $kdy, $brk, $brk ? (string)$v['text'] : ''); }
  $d = new DOMDocument(); if ($kanal && @$d->loadXML($kanal, LIBXML_NONET)) foreach ($d->getElementsByTagName('item') as $i) { $h = function ($n) use ($i) { $e = $i->getElementsByTagName($n)->item(0); return $e ? trim($e->textContent) : ''; };
    $s = $i->getElementsByTagNameNS(NTV_NS, 'source')->item(0); $c = $i->getElementsByTagNameNS(NTV_NS, 'confirmed')->item(0); $kdy = (int)strtotime($h('pubDate')); if (!$s || !$c || (int)$c->textContent < 3 || $now - $kdy > 3 * 3600) continue;
    $sid = $s->getAttribute('id'); $r = $REG[$sid] ?? null; $t = $h('title'); if (!$r || $s->getAttribute('lang') !== 'cs') continue; $k = pr_classify($t, $h('description'), 'domaci'); if ($k['citliva'] || in_array($k['c'], $mimo, true)) continue;
    $u = px_rozhodni($sid, $r, (int)$c->textContent, false, $t, $h('description'), $h('link'), false); if ($u['trida'] !== 'media' || $u['uziti'] === 'nepouzivat') continue;
    $a = $i->getElementsByTagNameNS(NTV_NS, 'also')->item(0); $pridej($t, $t, $h('source') . ($a ? ', ' . trim($a->textContent) : ''), $h('link'), $kdy, false); }
  usort($o, function ($a, $b) { return $b['st'] <=> $a['st'] ?: $b['kdy'] <=> $a['kdy']; }); return array_slice($o, 0, 6); }
/* ---------- obnova a výdej ---------- */
function fr_obnov($now = null) { global $FRD, $DATA; $now = $now ?? time(); $z = fopen("$FRD/.lock", 'c'); if (!flock($z, LOCK_EX | LOCK_NB)) return false; @set_time_limit(50); ignore_user_abort(true);
  $S = json_decode((string)rd("$FRD/zdroje.json.php"), true) ?: []; fetch_one('chmu-cap');
  foreach (FR_SVET as $id => [$u, $per]) { $s = $S[$id] ?? []; if ($now - (int)($s['zkus'] ?? 0) < $per) continue; $s['zkus'] = $now; $L = null; $e = '';
    if (!robots_ok($u)) $e = 'web automatické čtení zakazuje (robots.txt)'; else { $b = web_get($u, $kod); $L = $b === '' ? null : ($id === 'usgs' ? fr_usgs($b, $now) : fr_gdacs($b, $now)); if ($L === null) $e = $b === '' ? 'neodpovídá (HTTP ' . $kod . ')' : 'nečekaný formát'; }
    if ($L !== null) { $s['ok'] = $now; $s['pol'] = $L; unset($s['err']); } else $s['err'] = $e; $S[$id] = $s; }
  wr("$FRD/zdroje.json.php", json_encode($S, JSON_UNESCAPED_UNICODE)); fr_sestav($S, $now); flock($z, LOCK_UN); return true; }
function fr_sestav($S, $now) { global $FRD, $DATA, $VS; $m = json_decode((string)rd("$DATA/feedcache/chmu-cap.meta.php"), true) ?: []; $P = fr_vystrahy($m, $now); $sv = [];
  foreach (FR_SVET as $id => $q) if ($now - (int)($S[$id]['ok'] ?? 0) < 3 * 3600) foreach ($S[$id]['pol'] ?? [] as $x) $sv[] = $x;
  usort($sv, function ($a, $b) { return $b['st'] <=> $a['st'] ?: $b['kdy'] <=> $a['kdy']; }); $n = fr_zpravy(vs_json("$VS/index.json.php", ['items' => []]), rd("$DATA/channels/hlavni.xml.php"), $now);
  $F = ['sestaveno' => $now, 'stav' => ['chmu' => (int)($m['cap']['kdy'] ?? 0), 'usgs' => (int)($S['usgs']['ok'] ?? 0), 'gdacs' => (int)($S['gdacs']['ok'] ?? 0)], 'polozky' => array_merge($P, array_slice($sv, 0, 6), $n)];
  wr("$FRD/fronta.json.php", json_encode($F, JSON_UNESCAPED_UNICODE)); return $F; }
function fr_vydej($now = null) { global $FRD; $now = $now ?? time(); $F = json_decode((string)rd("$FRD/fronta.json.php"), true); if (!$F) return null; $F['polozky'] = array_values(array_filter($F['polozky'], function ($p) use ($now) { return !$p['do'] || $p['do'] > $now; })); return $F; }
