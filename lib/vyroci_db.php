<?php
/* Naše TV – V tento den: průběžné ověřování databáze lib/vyroci.txt podle stránek jednotlivých dnů na české Wikipedii.
   Bereme jen potvrzení, že se událost stala v uvedený den a rok. Texty Wikipedie se nikdy nevysílají;
   události, které nám chybí, se ukládají jako náměty pro redakci (data/vyroci/MM-DD.json.php, část navrhy). */
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }
require_once __DIR__ . '/feeds.php';
const VY_MESICE = ['ledna', 'února', 'března', 'dubna', 'května', 'června', 'července', 'srpna', 'září', 'října', 'listopadu', 'prosince'];
const VY_MESIC_WIKI = ['leden', 'únor', 'březen', 'duben', 'květen', 'červen', 'červenec', 'srpen', 'září', 'říjen', 'listopad', 'prosinec'];
const VY_PLATNOST = 180 * 86400;
function vy_soubor($md) { global $DATA; @mkdir("$DATA/vyroci", 0750, true); return "$DATA/vyroci/$md.json.php"; }
function vy_den($md) { static $D; if ($D === null) { $D = []; foreach (preg_split('/\R/', (string)@file_get_contents(__DIR__ . '/vyroci.txt')) as $l) { $p = explode('|', $l); if ($l === '' || $l[0] === '#' || count($p) !== 4) continue; $D[substr($p[0], 0, 2) . '-' . substr($p[0], 2)][] = [(int)$p[1], $p[2], $p[3] === 'k']; } } return $D[$md] ?? []; }
/* kmeny slov: vlastní jména mají přednost, bez nich delší slova */
function vy_kmeny($t, $jen = false) { $o = []; preg_match_all('/[\p{L}]+/u', $t, $m); foreach ($m[0] as $w) { if (mb_strlen($w) < 4) continue; $velke = preg_match('/^\p{Lu}/u', $w); if ($jen && !$velke) continue;
    $a = strtr(mb_strtolower($w, 'UTF-8'), ['á'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ň'=>'n','ó'=>'o','ř'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ů'=>'u','ý'=>'y','ž'=>'z','ö'=>'o','ü'=>'u','ä'=>'a','è'=>'e','ç'=>'c','ô'=>'o','ê'=>'e','ã'=>'a','ñ'=>'n']); $o[mb_substr($a, 0, 5)] = 1; } return $o; }
function vy_shoda($text, $wiki) { $j = vy_kmeny($text, true); $w = vy_kmeny($wiki); if ($j) return (bool)array_intersect_key($j, $w); return count(array_intersect_key(vy_kmeny($text), $w)) >= 2; }
/* řádky „1890 – událost“ ze stránky dne */
function vy_radky($html) { $d = web_dom($html); $o = []; if (!$d) return $o; foreach ($d->getElementsByTagName('li') as $li) { $t = trim(preg_replace(['/\[\d+\]/u', '/\s+/u'], ['', ' '], $li->textContent)); if (preg_match('/^(\d{1,4})\s*[–—-]\s*(.{8,400})/u', $t, $m)) $o[] = [(int)$m[1], $m[2]]; } return $o; }
/* „se narodil režisér Quentin Tarantino.“ → jméno osoby (jen v prvním pádě, tedy u narození) */
function vy_osoba($t) { if (!preg_match('/narodil[ai]?\s+(.+)$/u', $t, $m)) return ''; $c = preg_replace('/(,|;|\s–).*$/u', '', rtrim($m[1], '.'));
  return preg_match("/((?:\p{Lu}[\p{L}'’.-]*)(?: (?:\p{Lu}[\p{L}'’.-]*|de|von|van|da|di))+)$/u", $c, $m) && mb_strpos($c, ' a ') === false ? $m[1] : ''; }
/* narození: 1 = datum souhlasí s heslem osoby, -1 = heslo uvádí jiné datum narození, 0 = nevíme */
function vy_narozen($t, $r, $m, $d, $get) { $j = vy_osoba($t); if ($j === '') return 0; $u = 'https://cs.wikipedia.org/wiki/' . rawurlencode(str_replace(' ', '_', $j)); $h = (string)$get($u); if ($h === '') return 0;
  $x = preg_replace('/(?:\s|&nbsp;|&#160;|\x{00A0})+/u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8')); if (mb_strpos($x, "$d. " . VY_MESICE[$m - 1] . " $r") !== false) return 1;
  if (preg_match('/rozcestník|může být:/u', $x)) return 0;
  return preg_match('/\((?:\*|narozen[aý]?)? ?\d{1,2}\. (?:' . implode('|', VY_MESICE) . ') \d{3,4}/u', mb_substr($x, 0, 6000)) ? -1 : 0; }
function vy_over($md, $html = null, $get = null) { $cizi = $html !== null;
  [$m, $d] = array_map('intval', explode('-', $md)); if (!checkdate($m, $d, 2024)) return null;
  $u = 'https://cs.wikipedia.org/wiki/' . $d . '._' . rawurlencode(VY_MESIC_WIKI[$m - 1]);
  if ($html === null) { if (!robots_ok($u)) return null; $html = web_get($u); }
  $R = vy_radky($html); $f = vy_soubor($md);
  if (count($R) < 20) { $j = ['kdy' => time() - VY_PLATNOST + 86400, 'chyba' => 'stránku dne se nepodařilo přečíst']; wr($f, json_encode($j, JSON_UNESCAPED_UNICODE)); return $j; }   /* zítra znovu */
  $get = $get ?? ($cizi ? function () { return ''; } : function ($a) { return robots_ok($a) ? web_get($a) : ''; }); $spatne = []; $do = microtime(true) + 6;   /* hesla osob jen v krátkém čase, hosting končí po 60 s */
  $rok = []; foreach ($R as [$r, $t]) $rok[$r][] = $t; $ano = []; $ne = []; $mame = [];
  foreach (vy_den($md) as [$r, $t, $k]) { $ok = false; foreach ($rok[$r] ?? [] as $x) if (vy_shoda($t, $x)) { $ok = true; break; } $mame[$r] = 1; $kl = $r . '|' . mb_substr($t, 0, 25); $v = $ok || $k || microtime(true) > $do ? 0 : vy_narozen($t, $r, $m, $d, $get); if ($ok || $k || $v === 1) $ano[] = $kl; elseif ($v === -1) $spatne[] = $kl; else $ne[] = $kl; }
  $nav = []; foreach ($R as [$r, $t]) if (!isset($mame[$r]) && count($nav) < 60) $nav[] = "$r – " . mb_substr($t, 0, 200);
  $j = ['kdy' => time(), 'ano' => $ano, 'ne' => $ne, 'spatne' => $spatne, 'navrhy' => $nav]; wr($f, json_encode($j, JSON_UNESCAPED_UNICODE)); return $j; }
function vy_stav($md) { return json_decode((string)rd(vy_soubor($md)), true) ?: null; }
/* co dnes nevysílat: vždy to, čemu zdroj odporuje; neověřené jen když zbude aspoň pět ověřených (chybí-li událost na stránce dne, neznamená to, že je špatně) */
function vy_skryt($md) { $j = vy_stav($md); return $j ? array_merge($j['spatne'] ?? [], count($j['ano'] ?? []) >= 5 ? ($j['ne'] ?? []) : []) : []; }
/* několik nejbližších neověřených dnů – volá autopilot */
function vy_prubezne($kolik = 2) { $n = 0; for ($i = 0; $i < 366 && $n < $kolik; $i++) { $md = date('m-d', strtotime("+$i day 12:00")); $j = vy_stav($md); if ($j && time() - (int)$j['kdy'] < VY_PLATNOST) continue; vy_over($md); $n++; } return $n; }
