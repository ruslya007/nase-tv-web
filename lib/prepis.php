<?php
/* Naše TV – PŘEVZATÉ ZPRÁVY: co se přepisuje, co jen odkazuje a co zůstává doslova (2.71).
   Pravidla a výjimky: lib/prevzeti.json, veřejné vysvětlení: charta/prevzate-zpravy.html.
   prepis.uziti: prepis | odkaz | doslova; prepis.trida: media | urad | firma; prepis.stav: ceka → hotovo | nejde.
   Text médií se nikdy nevysílá opsaný: bez hotového přepisu jde ven jen titulek zdroje s odkazem (px_vydej).
   Přepisuje místní AI ve výrobně (vyroba/prepis); původní znění zůstává jen na serveru v prepis.puv. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) { http_response_code(404); exit; }
const PX_ZIVA = 10800;   /* výrobna se ozvala v posledních 3 hodinách */
function px_rezim() { return (vs_config()['prepis'] ?? '') === 'prisne' ? 'prisne' : 'auto'; }
function px_ziva($idx) { return time() - (int)($idx['prepis']['kdy'] ?? 0) < PX_ZIVA; }
function px_pravidla() { static $P; return $P ?? ($P = json_decode((string)@file_get_contents(__DIR__ . '/prevzeti.json'), true) ?: []); }
function px_slovo($text, $slova) { $t = ' ' . mb_strtolower((string)$text, 'UTF-8'); foreach ((array)$slova as $w) if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote(mb_strtolower($w, 'UTF-8'), '/') . '/u', $t)) return $w; return ''; }
/* 2.73: statistiky – ven jen zajímavé zjištění. Vrací důvod, nebo prázdný text. */
function px_stat_zdroj($sid, $src = '') { $S = px_pravidla()['statistika'] ?? []; return in_array($sid, $S['zdroje'] ?? [], true) || ($src !== '' && ($S['vydavatel'] ?? '') !== '' && mb_strpos($src, $S['vydavatel']) === 0); }
function px_stat($title, $text) { $S = px_pravidla()['statistika'] ?? []; $t = $title . '. ' . $text; if (px_slovo($t, $S['nezajimave'] ?? [])) return '';
  if ($w = px_slovo($t, $S['zajimave'] ?? [])) return $w; if (preg_match_all('/(?<!\p{L})o\s+(?:téměř |skoro |více než |zhruba |asi )?(\d+(?:,\d+)?)\s?%/iu', $t, $m)) foreach ($m[1] as $x) if ((float)str_replace(',', '.', $x) >= (float)($S['min_zmena'] ?? 10)) return "změna o $x %"; return ''; }
/* „Průmysl - říjen 2026“ + zjištění → zjištění je titulek a název tabulky jde do vysvětlení; příliš mnoho čísel se zkrátí */
function px_stat_uprav($title, $text) { $S = px_pravidla()['statistika'] ?? []; $max = (int)($S['max_cisel'] ?? 4);
  if (preg_match('/^(.{3,120}?)\s+-\s+([^-]{4,40}20\d\d)$/u', $title, $m) && mb_strlen(trim($text)) >= 12) return [rtrim(preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u', trim($text))[0], '. '), 'Vyplývá to z nových údajů Českého statistického úřadu za období ' . $m[2] . '.'];
  $o = []; $n = 0; foreach (preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u', trim($text)) ?: [] as $v) { $c = count(px_cisla($v)); if ($o && $n + $c > $max) break; $o[] = $v; $n += $c; } $k = implode(' ', $o); return [$title, px_stat($title, $k) !== '' ? $k : $text]; }   /* zkrácení nesmí vypustit to zajímavé */
/* 2.90: titulky, které mají smysl jen na webu (kvíz, ONLINE přenos, odpověď na žádost o informace); slova v lib/prevzeti.json */
function px_mimo_tv($title) { return px_slovo($title, px_pravidla()['nadpis_nepouzivat_slova'] ?? []) !== ''; }
/* 2.90: „30. prosince 2026 Začátek nového roku…“ → datum vydání, které web přilepil před titulek, se nečte. Datum vzdálené víc než tři dny od vydání je součást zprávy a zůstává. */
const PX_MESICE = ['ledna', 'února', 'března', 'dubna', 'května', 'června', 'července', 'srpna', 'září', 'října', 'listopadu', 'prosince'];
function px_bez_data($title, $kdy) { $title = (string)$title;
  if (!preg_match('/^(\d{1,2})\.\s*(?:(' . implode('|', PX_MESICE) . ')|(\d{1,2})\.)\s*(20\d\d)\s*[-–:|]?\s+(?=\p{Lu})/u', $title, $m)) return $title;
  $me = $m[2] !== '' ? array_search($m[2], PX_MESICE, true) + 1 : (int)$m[3];
  return abs(mktime(12, 0, 0, $me, (int)$m[1], (int)$m[4]) - (int)$kdy) > 3 * 86400 ? $title : substr($title, strlen($m[0])); }
/* ROZHODNUTÍ o jedné zprávě. $r = záznam zdroje z registru, $potvrdilo = počet nezávislých vydavatelů, $urad = potvrzuje ji úřad */
function px_rozhodni($sid, $r, $potvrdilo, $urad, $title, $text, $link, $citliva) {
  $P = px_pravidla(); $cat = $r['cat'] ?? ''; $trida = $cat === 'firmy' ? 'firma' : (mb_stripos((string)($r['owner'] ?? ''), 'úřad') !== false ? 'urad' : 'media');
  if (px_slovo($title . ' ' . $text, $P['nepouzivat_slova'] ?? [])) return ['trida' => $trida, 'uziti' => 'nepouzivat', 'proc' => 'reklama, soutěž nebo horoskop'];
  if (px_mimo_tv($title)) return ['trida' => $trida, 'uziti' => 'nepouzivat', 'proc' => 'internetový kvíz, průběžný přenos nebo odpověď úřadu na dotaz – v televizi nedává smysl'];
  if (px_stat_zdroj($sid) && px_stat($title, $text) === '') return ['trida' => $trida, 'uziti' => 'nepouzivat', 'proc' => 'běžný statistický údaj bez zajímavého zjištění'];
  if ($trida === 'urad' && !$citliva && px_slovo($title, $P['urad_nepouzivat_slova'] ?? [])) return ['trida' => $trida, 'uziti' => 'nepouzivat', 'proc' => 'provozní oznámení úřadu'];
  if ($trida === 'firma' && (px_slovo($title, $P['firma_nepouzivat_slova'] ?? []) || px_slovo($title . ' ' . $text, $P['firma_alkohol_slova'] ?? []))) return ['trida' => $trida, 'uziti' => 'nepouzivat', 'proc' => 'prodejní nebo provozní sdělení firmy, nebo alkohol'];
  $v = $P['zdroje'][$sid] ?? ''; if ($v) return ['trida' => $trida, 'uziti' => $v, 'proc' => 'pravidlo pro tento zdroj'];
  if ($trida === 'firma') return ['trida' => $trida, 'uziti' => 'prepis', 'proc' => 'sdělení firmy – jen přepsané a s uvedením firmy'];
  if ($trida === 'urad') return ['trida' => $trida, 'uziti' => $citliva ? 'doslova' : 'prepis', 'proc' => $citliva ? 'citlivé téma – AI do znění úřadu nezasahuje' : 'zpráva úřadu'];
  if ($citliva) return ['trida' => $trida, 'uziti' => 'odkaz', 'proc' => 'citlivé téma – AI nepřepisuje'];
  if ($w = px_slovo($title . ' ' . preg_replace('~[-_/]~', ' ', (string)parse_url($link, PHP_URL_PATH)), $P['jen_odkaz_slova'] ?? [])) return ['trida' => $trida, 'uziti' => 'odkaz', 'proc' => 'autorský žánr („' . $w . '“)'];
  if ($potvrdilo < (int)($P['media_prepis_od_vydavatelu'] ?? 2) && !$urad) return ['trida' => $trida, 'uziti' => 'odkaz', 'proc' => 'zprávu má jen jeden vydavatel – je to jeho práce'];
  if (trim($text) === '') return ['trida' => $trida, 'uziti' => 'odkaz', 'proc' => 'zdroj uvádí jen titulek'];
  return ['trida' => $trida, 'uziti' => 'prepis', 'proc' => 'událost potvrzují nejméně dva zdroje']; }
/* 2.72: kolik má firemní zpráva důvodů, aby šla do vysílání i nad běžné množství (skupiny slov v lib/prevzeti.json) */
function px_firma_body($title, $text) { $n = 0; foreach ((array)(px_pravidla()['firma_dulezite']['skupiny'] ?? []) as $slova) if (px_slovo($title . ' ' . $text, $slova)) $n++; return $n; }
/* údaje o převzetí; starší zprávy ze zdrojů bez rozhodnutí = jen titulek a odkaz (už namluvené se nemění) */
function px_info($it) { if (!empty($it['prepis'])) return $it['prepis'] + ['stav' => '', 'uziti' => 'odkaz', 'trida' => 'media'];
  if (empty($it['url']) || empty($it['auto']) || !empty($it['audio']) || !empty($it['video'])) return null; return ['stav' => '', 'uziti' => 'odkaz', 'trida' => 'media']; }
/* 2.73: druh zdroje pro skladbu vysílání. „Zprávy dne“ berou jen media (redakce = vlastní zpráva ze studia); urad, firma a stat jdou do tematických pořadů.
   Událost, o které vedle úřadu informuje i zpravodajské médium, je běžná zpráva. */
function px_druh($it) { $src = (string)($it['src'] ?? ''); if (empty($it['auto'])) return 'redakce'; if (px_stat_zdroj('', $src)) return 'stat'; $t = $it['prepis']['trida'] ?? '';
  if ($t === '' || $t === 'media') return $t === '' && preg_match('/^(Ministerstv|Úřad |ČHMÚ|Český hydromet|Krajský úřad|Magistrát)/u', $src) ? 'urad' : 'media'; return $t === 'urad' && !empty($it['prepis']['media']) ? 'media' : $t; }
/* 2.73.1: kolik celostátních zpráv z médií smí autopilot přidat teď. Denní strop se uvolňuje postupně během dne (s náskokem 2 hodin), aby zbylo i na odpoledne a večer. */
function px_zbyva($dnes, $minuta, $strop = null, $naBeh = null) { $P = px_pravidla(); $strop = $strop ?? (int)($P['denni_limit'] ?? 60); $naBeh = $naBeh ?? (int)($P['zprav_na_beh'] ?? 12);
  return max(0, min($naBeh, (int)ceil($strop * min(1440, $minuta + 120) / 1440) - $dnes)); }
/* 2.76: výstraha ČHMÚ se vysílá, jen dokud platí. Když ji ústav změní nebo odvolá, zmizí hned po dalším načtení. */
function px_cap_plati($it, $meta = null) { if (strpos((string)($it['src'] ?? ''), 'ČHMÚ – výstrahy') !== 0 || empty($it['auto'])) return true;
  static $M = null; if ($meta === null) { if ($M === null) { $s = (string)@file_get_contents(__DIR__ . '/../data/feedcache/chmu-cap.meta.php'); $M = json_decode(substr($s, (int)strpos($s, '{')), true) ?: []; } $meta = $M; }
  $p = $meta['cap']['platne'][$it['prepis']['puv']['title'] ?? $it['title']] ?? null; return $p !== null && ($p['do'] ? $p['do'] > time() : (int)($meta['cap']['kdy'] ?? 0) > time() - 6 * 3600); }   /* „do odvolání“ jen když jsme seznam úspěšně četli v posledních 6 hodinách */
/* smí zpráva ven? */
function px_ven($it, $idx, $rezim = null) { if (!empty($it['auto']) && px_mimo_tv($it['title'] ?? '')) return false; if (px_stat_zdroj('', (string)($it['src'] ?? '')) && !empty($it['auto'])) {   /* i starší statistiky, zařazené před tímto pravidlem */
    if (preg_match('/^(\d{1,2})\.\s*(\d{1,2})\.\s*(20\d\d)\s/u', (string)$it['title'], $m) && mktime(0, 0, 0, (int)$m[2], (int)$m[1], (int)$m[3]) < time() - 7 * 86400) return false; if (px_stat($it['prepis']['puv']['title'] ?? $it['title'], $it['prepis']['puv']['text'] ?? $it['text']) === '') return false; }
  $p = px_info($it); if (!$p || $p['uziti'] !== 'prepis' || $p['stav'] === 'hotovo') return true;
  if (!empty($p['jen']) || ($rezim ?? px_rezim()) === 'prisne') return false;
  return !($p['stav'] === 'ceka' && px_ziva($idx)); }   /* přepis právě běží → počkat na něj */
/* 2.82: jméno webu nebo ČTK v textu → nenahrávat hlas předem; přehrávač ho při živém čtení vynechá (ntvBezWebu) */
function px_jmenuje_web($it) { return (bool)preg_match('/[\p{L}\d-]+\.(?:cz|sk|eu|com|info|net|org|tv)(?![\p{L}\d])|ČTK/u', $it['title'] . ' ' . $it['text']); }
/* znění, které jde ven */
function px_vydej($it) { if (px_stat_zdroj('', (string)($it['src'] ?? ''))) $it['title'] = preg_replace('/^\d{1,2}\.\s*\d{1,2}\.\s*20\d\d\s+/u', '', (string)$it['title']);
  if (!empty($it['auto']) && empty($it['audio']) && empty($it['video'])) $it['title'] = px_bez_data($it['title'], $it['vyd'] ?? $it['ts'] ?? time());   /* hotový hlas už datum čte, tam titulek zůstane */
  $p = px_info($it); if (!$p || $p['stav'] === 'hotovo' || $p['uziti'] === 'doslova' || $p['trida'] === 'urad') return $it;
  $it['text'] = ''; $it['jen_odkaz'] = 1; return $it; }   /* 2.82: jen titulek. Zdroj je napsaný na obrazovce a u odkazu, nahlas se nečte */

function px_ascii($s) { return strtr(mb_strtolower((string)$s, 'UTF-8'), ['á'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ň'=>'n','ó'=>'o','ř'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ů'=>'u','ý'=>'y','ž'=>'z','ä'=>'a','ö'=>'o','ü'=>'u','ľ'=>'l','ĺ'=>'l','ô'=>'o']); }
function px_slova($s) { return preg_split('/[^\p{L}\p{N}]+/u', px_ascii($s), -1, PREG_SPLIT_NO_EMPTY) ?: []; }
const PX_CIT = '/[„“"»«]([^„“”"»«]{3,}?)[“”"«»]/u';
function px_bez_citaci($s) { return preg_replace(PX_CIT, ' ~ ', (string)$s); }
/* nejdelší společný úsek slov za sebou */
function px_usek($a, $b) { $m = 0; $p = []; foreach ($a as $x) { $q = []; foreach ($b as $j => $y) if ($x === $y) { $q[$j] = ($p[$j - 1] ?? 0) + 1; if ($q[$j] > $m) $m = $q[$j]; } $p = $q; } return $m; }
/* podíl čtveřic slov převzatých ze zdroje */
function px_podil($a, $b) { $g = function ($w) { $o = []; for ($i = 0; $i + 4 <= count($w); $i++) $o[implode(' ', array_slice($w, $i, 4))] = 1; return $o; };
  $x = $g($a); $y = $g($b); return $x ? count(array_intersect_key($x, $y)) / count($x) : 0; }
function px_cisla($s) { $s = preg_replace('/(?<=\d)[\s\x{00a0}\x{202f}](?=\d{3}(?!\d))/u', '', (string)$s); preg_match_all('/\d+(?:[.,:]\d+)*/u', $s, $m);
  return array_values(array_unique(array_map(function ($x) { return preg_replace('/\D/', '', $x); }, $m[0]))); }
const PX_CISLOVKY = ['jeden|jedna|jedno|one|first|prvni'=>'1','dva|dve|dvou|two|second'=>'2','tri|tretí|three|third'=>'3','ctyri|four'=>'4','pet|five'=>'5','sest|six'=>'6','sedm|seven'=>'7','osm|eight'=>'8','devet|nine'=>'9','deset|ten'=>'10','jedenact|eleven'=>'11','dvanact|twelve'=>'12'];
/* jména zemí a pojmů, která při překladu mění podobu */
const PX_PREKLAD = 'cesk|cech|evrop|nemec|franc|brit|angl|spoj|stat|amer|cin|jap|jizn|kore|ital|spane|pols|slove|raks|madar|ukraj|svyc|nizoz|belg|dan|sved|nors|fins|recko|recku|turec|indi|kanad|austr|braz|mexi|afri|asi|asij|lond|pari|berl|vid|vars|nov|unie|svet|spole|zeme|velk|kalif|mnich|zenev|prah|praz|taiw|tchaj|malaj|singa|izrae|rusk|vanoc|silves|velik';
function px_zkontroluj($puv, $title, $text) {
  $e = []; $title = trim((string)$title); $text = trim((string)$text); $zdroj = $puv['title'] . '. ' . $puv['text']; $cizi = ($puv['lang'] ?? 'cs') !== 'cs';
  if (mb_strlen($title) < 12 || mb_strlen($title) > 160) $e[] = 'nadpis musí mít 12 až 160 znaků';
  if (!preg_match('/[ěščřžýáíéůúňťďĚŠČŘŽÝÁÍÉŮÚŇŤĎ]/u', $title . $text)) $e[] = 'text není česky';
  if (preg_match('/[<>{}\[\]*#]|https?:/u', $title . $text)) $e[] = 'text obsahuje značky nebo odkaz';
  $wo = count(px_slova($puv['text'])); $wn = count(px_slova($text));
  if ($wo === 0 ? $wn > 0 : ($wn < min(8, $wo * 0.35) || $wn < $wo * 0.3)) $e[] = $wo === 0 ? 'zdroj má jen nadpis, text musí zůstat prázdný' : 'text je příliš krátký, chybí důležité údaje';
  if ($wn > $wo * 1.5 + 12) $e[] = 'text je delší než zdroj, nic si nepřidávejte';
  if (($puv['trida'] ?? '') === 'media' && $wn > ($mx = (int)(px_pravidla()['media_max_slov'] ?? 60))) $e[] = "text smí mít nejvýš $mx slov";
  if (!$cizi) {
    $nt = px_slova($title); $ot = px_slova($puv['title']); $u = px_usek($nt, $ot);
    if ($nt === $ot || ($u >= 5 && $u >= 0.6 * count($nt))) $e[] = 'nadpis je skoro stejný jako ve zdroji';
    $a = px_slova(px_bez_citaci($text)); $b = px_slova(px_bez_citaci($zdroj)); $u = px_usek($a, $b); $p = px_podil($a, $b);
    if ($u >= 8) $e[] = "opsáno $u slov za sebou"; elseif ($p > 0.3) $e[] = 'příliš mnoho převzatých slovních spojení (' . round($p * 100) . ' %)';
  }
  /* citace jen doslovná ze zdroje; u překladu žádná */
  $zs = ' ' . implode(' ', px_slova($zdroj)) . ' '; preg_match_all(PX_CIT, $title . ' ' . $text, $m);
  foreach ($m[1] as $c) { if (count(px_slova($c)) < 3) continue; if ($cizi || strpos($zs, ' ' . implode(' ', px_slova($c)) . ' ') === false) { $e[] = 'citace není doslova ve zdroji'; break; } }
  $cs = px_cisla($zdroj); foreach (PX_CISLOVKY as $re => $n) if (preg_match('/\b(' . $re . ')\b/', px_ascii($zdroj))) $cs[] = $n;
  $nova = array_diff(px_cisla($title . '. ' . $text), $cs); if ($nova) $e[] = 'číslo, které ve zdroji není: ' . implode(', ', array_slice($nova, 0, 4));
  /* jména: velké písmeno uvnitř věty musí mít oporu ve zdroji (stačí začátek slova kvůli pádům) */
  $zk = []; foreach (px_slova($zdroj . ' ' . ($puv['firma'] ?? '') . ' ' . ($puv['src'] ?? '')) as $w) $zk[mb_substr($w, 0, 3)] = 1;
  preg_match_all('/(?<![.!?…:„“"–-]\s)(?<![.!?…:„“"])(?<=[\p{L}\p{N},)“]\s)\p{Lu}[\p{L}\p{N}]{2,}/u', $title . ' . ' . $text, $m); $cizi_jm = [];
  foreach ($m[0] as $w) { $x = px_ascii($w); if (isset($zk[mb_substr($x, 0, 3)])) continue; if ($cizi && preg_match('/^(' . PX_PREKLAD . ')/', $x)) continue; $cizi_jm[$w] = 1; }
  if ($cizi_jm) $e[] = 'jméno, které ve zdroji není: ' . implode(', ', array_slice(array_keys($cizi_jm), 0, 4));
  if (!empty($puv['firma']) && mb_strpos(px_ascii($title . ' ' . $text), mb_substr(px_ascii($puv['firma']), 0, 4)) === false) $e[] = 'chybí, že jde o sdělení firmy ' . $puv['firma'];
  return $e; }
/* zprávy, které má výrobna přepsat (nejnovější první; namluvené a natočené se už nemění) */
function px_ukoly($idx, $n = 20) { $L = []; $cut = time() - 172800;
  foreach ($idx['items'] as $it) { if ($it['ts'] < $cut || !empty($it['audio']) || !empty($it['video']) || ($it['prepis']['uziti'] ?? '') !== 'prepis' || $it['prepis']['stav'] !== 'ceka') continue;
    $p = px_puv($it); $L[] = ['id' => $it['id'], 'ts' => $it['ts'], 'lang' => $p['lang'], 'title' => $p['title'], 'text' => $p['text'], 'src' => $p['src'], 'firma' => $p['firma'], 'trida' => $p['trida']]; }
  usort($L, function ($a, $b) { return $b['ts'] <=> $a['ts']; }); return array_slice($L, 0, $n); }
function px_puv($it) { return ($it['prepis']['puv'] ?? []) + ['title' => $it['title'], 'text' => $it['text'], 'lang' => 'cs', 'src' => $it['src'], 'firma' => '', 'trida' => $it['prepis']['trida'] ?? 'media']; }
function px_uloz($id, $in) { $vysl = null;
  vs_locked(function (&$idx, &$pend) use ($id, $in, &$vysl) {
    $it = $idx['items'][$id] ?? null; if (!$it) { $vysl = ['ok' => false, 'konec' => 1, 'error' => 'Položka už neexistuje.']; return false; }
    if (!empty($it['audio']) || !empty($it['video'])) { $vysl = ['ok' => false, 'konec' => 1, 'error' => 'Zpráva už má hlas nebo video.']; return false; }
    if (($it['prepis']['uziti'] ?? '') !== 'prepis') { $vysl = ['ok' => false, 'konec' => 1, 'error' => 'Tato zpráva se podle pravidel nepřepisuje.']; return false; }
    $puv = px_puv($it); $P = $it['prepis']; $idx['prepis']['kdy'] = time();
    if (!empty($in['nejde'])) { $idx['items'][$id]['prepis'] = ['stav' => 'nejde', 'puv' => $puv, 'proc' => vs_clean($in['duvod'] ?? '', 300)] + $P; $vysl = ['ok' => true, 'stav' => 'nejde']; return true; }
    $title = vs_clean($in['title'] ?? '', 300); $text = vs_clean($in['text'] ?? '', 3000);
    $e = px_zkontroluj($puv, $title, $text); if ($e) { $vysl = ['ok' => false, 'duvody' => $e, 'error' => 'Přepis neprošel kontrolou: ' . implode('; ', $e)]; return true; }
    $n = $it; $n['title'] = $title; $n['text'] = $text; $n['tr'] = new stdClass();
    $n['prepis'] = ['stav' => 'hotovo', 'puv' => $puv, 'kdy' => time(), 'model' => vs_clean($in['model'] ?? '', 60)] + $P;
    if ($puv['lang'] !== 'cs') $n['mt'] = 'strojový překlad';   /* charta čl. 5: strojové překlady jsou označené */
    if (!empty($P['jen'])) { require_once __DIR__ . '/pravidla.php'; $k = pr_classify($title, $text, $it['c'], []); $n['c'] = $k['c']; $n['p'] = $k['p']; $n['host'] = $k['host'];
      /* cizojazyčná zpráva se dá na citlivá témata posoudit až česky → čekárna ve Studiu */
      if ($k['citliva']) { unset($idx['items'][$id]); $pend['items'][$id] = ['id' => $id, 'ts' => time(), 'why' => implode(', ', $k['citliva_slova']), 'x' => $n]; $vysl = ['ok' => true, 'stav' => 'ke_schvaleni']; return true; } }
    $idx['items'][$id] = $n; $vysl = ['ok' => true, 'stav' => 'hotovo']; return true; });
  return $vysl; }
function px_prehled($idx) { $o = ['ceka' => 0, 'hotovo' => 0, 'nejde' => 0, 'odkaz' => 0, 'doslova' => 0]; $cut = time() - 172800;
  foreach ($idx['items'] as $it) { if ($it['ts'] < $cut || !($p = px_info($it))) continue; $k = $p['uziti'] === 'prepis' ? $p['stav'] : $p['uziti']; if (isset($o[$k])) $o[$k]++; }
  return $o + ['rezim' => px_rezim(), 'ziva' => px_ziva($idx), 'kdy' => $idx['prepis']['kdy'] ?? null, 'model' => $idx['prepis']['model'] ?? '']; }
/* ruční zveřejnění ze Studia: opsaný text zdroje se pozná podle odkazu v kanálech a platí pro něj stejná pravidla; vlastní text redakce zůstává */
function px_ze_studia($url, $title, $text) { global $VS; if ($url === '') return null; require_once __DIR__ . '/pravidla.php'; $ns = 'https://freecztv.online/ns/ntv';
  $ciste = function ($t) { return vs_clean(html_entity_decode((string)$t, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 1200); };
  foreach (glob("$VS/../channels/*.xml.php") ?: [] as $f) { $x = vs_rd($f); if (!$x || strpos($x, htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8')) === false) continue; $d = new DOMDocument(); if (!@$d->loadXML($x)) continue;
    foreach ($d->getElementsByTagName('item') as $n) { $g = function ($t) use ($n) { $e = $n->getElementsByTagName($t)->item(0); return $e ? trim($e->textContent) : ''; }; if ($g('link') !== $url) continue;
      $zx = $ciste($g('description')); if (px_usek(px_slova($text), px_slova($zx)) < 8) return null;
      $s = $n->getElementsByTagNameNS($ns, 'source')->item(0); $sid = $s ? $s->getAttribute('id') : ''; $ow = $s ? $s->getAttribute('owner') : ''; $k = $n->getElementsByTagNameNS($ns, 'confirmed')->item(0);
      $u = px_rozhodni($sid, ['owner' => $ow, 'cat' => strpos($ow, 'firma') === 0 ? 'firmy' : ''], $k ? (int)$k->textContent : 1, $n->getElementsByTagNameNS($ns, 'official')->length > 0, $ciste($g('title')), $zx, $url, (bool)pr_classify($title, $text)['citliva']);
      if ($u['uziti'] === 'nepouzivat') $u['uziti'] = 'odkaz'; $fi = $u['trida'] === 'firma' ? trim(preg_replace('/\(.*\)/u', '', $g('source'))) : '';
      return ['stav' => $u['uziti'] === 'prepis' ? 'ceka' : '', 'puv' => ['title' => $title, 'text' => $text, 'lang' => 'cs', 'src' => $g('source'), 'firma' => $fi, 'trida' => $u['trida']]] + $u + ($fi ? ['jen' => 1] : []); } }
  return null; }
