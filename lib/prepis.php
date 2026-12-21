<?php
/* Naše TV – PŘEPIS ZPRÁV VLASTNÍMI SLOVY (2.71).
   Přepisuje místní AI ve výrobně (vyroba/prepis), web jen hlídá výsledek: nesmí být opsaný, nesmí přidat čísla,
   jména ani citace, které ve zdroji nejsou. Původní znění zůstává jen na serveru v poli prepis.puv.
   Stav zprávy: ceka → hotovo | nejde. Režim (Studio): auto | prisne | vypnuto. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) { http_response_code(404); exit; }
const PX_ZIVA = 10800;   /* výrobna se ozvala v posledních 3 hodinách */
function px_rezim() { $r = (string)(vs_config()['prepis'] ?? 'auto'); return in_array($r, ['auto', 'prisne', 'vypnuto'], true) ? $r : 'auto'; }
function px_ziva($idx) { return time() - (int)($idx['prepis']['kdy'] ?? 0) < PX_ZIVA; }
/* smí zpráva ven v současném znění? */
function px_ven($it, $idx, $rezim = null) {
  $s = $it['prepis']['stav'] ?? ''; if ($s === '' || $s === 'hotovo') return true;
  if (!empty($it['prepis']['jen'])) return false;          /* cizojazyčné a firemní jdou ven jen přepsané */
  $r = $rezim ?? px_rezim(); if ($r === 'vypnuto') return true; if ($r === 'prisne' || $s === 'nejde') return false;
  return !px_ziva($idx); }                                 /* auto: když výrobna neběží, vysílání nezůstane prázdné */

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
  foreach ($idx['items'] as $it) { if ($it['ts'] < $cut || !empty($it['audio']) || !empty($it['video'])) continue; $s = $it['prepis']['stav'] ?? '';
    if ($s === 'hotovo' || $s === 'nejde' || ($s === '' && empty($it['url']))) continue;
    $p = px_puv($it); $L[] = ['id' => $it['id'], 'ts' => $it['ts'], 'lang' => $p['lang'], 'title' => $p['title'], 'text' => $p['text'], 'src' => $p['src'], 'firma' => $p['firma']]; }
  usort($L, function ($a, $b) { return $b['ts'] <=> $a['ts']; }); return array_slice($L, 0, $n); }
function px_puv($it) { return ($it['prepis']['puv'] ?? []) + ['title' => $it['title'], 'text' => $it['text'], 'lang' => 'cs', 'src' => $it['src'], 'firma' => '']; }
function px_uloz($id, $in) { $vysl = null;
  vs_locked(function (&$idx, &$pend) use ($id, $in, &$vysl) {
    $it = $idx['items'][$id] ?? null; if (!$it) { $vysl = ['ok' => false, 'konec' => 1, 'error' => 'Položka už neexistuje.']; return false; }
    if (!empty($it['audio']) || !empty($it['video'])) { $vysl = ['ok' => false, 'konec' => 1, 'error' => 'Zpráva už má hlas nebo video.']; return false; }
    $puv = px_puv($it); $P = $it['prepis'] ?? []; $idx['prepis']['kdy'] = time();
    if (!empty($in['nejde'])) { $idx['items'][$id]['prepis'] = ['stav' => 'nejde', 'puv' => $puv, 'proc' => vs_clean($in['duvod'] ?? '', 300)] + $P; $vysl = ['ok' => true, 'stav' => 'nejde']; return true; }
    $title = vs_clean($in['title'] ?? '', 300); $text = vs_clean($in['text'] ?? '', 3000);
    $e = px_zkontroluj($puv, $title, $text); if ($e) { $vysl = ['ok' => false, 'duvody' => $e, 'error' => 'Přepis neprošel kontrolou: ' . implode('; ', $e)]; return true; }
    $n = $it; $n['title'] = $title; $n['text'] = $text; $n['tr'] = new stdClass();
    $n['prepis'] = ['stav' => 'hotovo', 'puv' => $puv, 'kdy' => time(), 'model' => vs_clean($in['model'] ?? '', 60)] + $P;
    if (!empty($P['jen'])) { require_once __DIR__ . '/pravidla.php'; $k = pr_classify($title, $text, $it['c'], []); $n['c'] = $k['c']; $n['p'] = $k['p']; $n['host'] = $k['host'];
      /* cizojazyčná zpráva se dá na citlivá témata posoudit až česky → čekárna ve Studiu */
      if ($k['citliva']) { unset($idx['items'][$id]); $pend['items'][$id] = ['id' => $id, 'ts' => time(), 'why' => implode(', ', $k['citliva_slova']), 'x' => $n]; $vysl = ['ok' => true, 'stav' => 'ke_schvaleni']; return true; } }
    $idx['items'][$id] = $n; $vysl = ['ok' => true, 'stav' => 'hotovo']; return true; });
  return $vysl; }
function px_prehled($idx) { $o = ['ceka' => 0, 'hotovo' => 0, 'nejde' => 0]; $cut = time() - 172800; foreach ($idx['items'] as $it) if ($it['ts'] >= $cut && isset($o[$it['prepis']['stav'] ?? ''])) $o[$it['prepis']['stav']]++;
  return $o + ['rezim' => px_rezim(), 'ziva' => px_ziva($idx), 'kdy' => $idx['prepis']['kdy'] ?? null, 'model' => $idx['prepis']['model'] ?? '']; }
