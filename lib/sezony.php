<?php
/* Naše TV – roční kalendář témat. Lehce upřednostní zprávy, které se hodí k období (Vánoce, Silvestr, Velikonoce…).
   Nic nepřidává ani nezakazuje: v každém kanálu se jen seřadí kandidáti tak, že sezónní jdou o kousek dopředu.
   Nastavuje se ve studiu (záložka Sezóny); výchozí hodnoty jsou níže. {rok}, {minuly}, {pristi} se v klíčových slovech nahradí letopočtem. */
const SZ_GUARD = "<?php http_response_code(404);exit;?>\n";
function sz_file() { $d = __DIR__ . '/../data'; if (!is_dir($d)) @mkdir($d, 0755, true); return "$d/sezony.json.php"; }
function sz_defaults() {
  $D = function ($id, $n, $od, $do, $w, $kw, $typ = 'datum') { return ['id' => $id, 'n' => $n, 'typ' => $typ, 'od' => $od, 'do' => $do, 'w' => $w, 'on' => true, 'kw' => $kw]; };
  return ['zapnuto' => true, 'obdobi' => [
    $D('mikulas', 'Mikuláš', '12-01', '12-06', 3, 'mikuláš, čert, anděl, nadílk'),
    $D('advent', 'Advent', '11-29', '12-23', 2, 'advent, vánoční trh, vánoční strom, vánoční výzdob, rozsvícení, betlém, cukroví, vánoční dárk, dárky'),
    $D('vanoce', 'Vánoce', '12-18', '12-26', 4, 'vánoc, štědrý, ježíšek, kapr, bramborový salát, půlnoční, vánočk, o svátcích, svátečn'),
    $D('konec-roku', 'Konec roku', '12-25', '12-31', 4, 'souhrn, ohlédnutí, bilanc, rok {minuly}, rok {rok}, za rok, nejdůležitější události, události roku, anketa, osobnost roku, žebříček, předsevzet, plány na, co nás čeká, rok {pristi}, nový rok, novoroční'),
    $D('silvestr', 'Silvestr', '12-27', '01-02', 4, 'silvestr, ohňostroj, petard, oslav, novoroční, půlnoc, zábava, party, pyrotechnik'),
    $D('novy-rok', 'Nový rok', '01-01', '01-06', 3, 'nový rok, novoroční, předsevzet, tři králové, první miminko, první dítě, změny od, od 1. ledna'),
    $D('zima', 'Zima', '01-07', '02-15', 1, 'lyž, sjezdov, sníh, mráz, zimní sport, olympi, hokej, ples, maturitní'),
    $D('valentyn', 'Valentýn', '02-01', '02-14', 2, 'valentýn, láska, zamilovan'),
    $D('masopust', 'Masopust', '02-15', '03-15', 1, 'masopust, maškar, ples, jarní prázdniny'),
    $D('mdz', 'Mezinárodní den žen', '03-01', '03-08', 1, 'mezinárodní den žen, ženy, ženám'),
    $D('velikonoce', 'Velikonoce', '-7', '1', 4, 'velikonoc, pomlázk, mazanec, kraslic, vejce, jehně, květná neděle, škaredá středa, bílá sobota', 'velikonoce'),
    $D('carodejnice', 'Čarodějnice', '04-20', '04-30', 2, 'čarodějnic, pálení, májk'),
    $D('maj', 'Máj', '05-01', '05-10', 2, 'svátek práce, 1. máj, osvobozen, den vítězství, májov'),
    $D('matky', 'Den matek', '05-08', '05-14', 2, 'den matek, maminky, matkám'),
    $D('skola-konec', 'Konec školního roku', '05-21', '06-30', 1, 'vysvědčen, konec školního roku, prázdnin, maturit, přijímač'),
    $D('leto', 'Léto', '07-01', '08-31', 1, 'léto, dovolen, koupališt, vedro, horko, tropick, festival, prázdnin, výlet, moře, kemp'),
    $D('skola', 'Začátek školy', '08-25', '09-10', 2, 'začátek školního roku, školák, prvňáč, první třída, škol'),
    $D('podzim', 'Podzim', '09-15', '10-15', 1, 'podzim, houby, sklizeň, vinobraní, burčák, drak, dýně'),
    $D('dusicky', 'Dušičky', '10-25', '11-02', 2, 'dušičk, hřbitov, halloween, dýně, zádušní, vzpomín'),
    $D('listopad', '17. listopad', '11-05', '11-17', 2, '17. listopadu, sametová, svoboda, svatomartin, martinská husa'),
  ]];
}
function sz_load() {
  $f = sz_file(); $D = sz_defaults(); if (!is_file($f)) return $D;
  $j = json_decode(substr((string)file_get_contents($f), strlen(SZ_GUARD)), true); if (!is_array($j) || !is_array($j['obdobi'] ?? null)) return $D;
  return ['zapnuto' => !isset($j['zapnuto']) || !empty($j['zapnuto']), 'obdobi' => $j['obdobi']];
}
function sz_validate($in) {
  $L = []; $seen = [];
  foreach ((array)($in['obdobi'] ?? []) as $q) { if (!is_array($q)) continue;
    $id = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($q['id'] ?? ''))) ?: 'o' . count($L); if (isset($seen[$id])) $id .= count($L); $seen[$id] = 1;
    $typ = ($q['typ'] ?? '') === 'velikonoce' ? 'velikonoce' : 'datum';
    $ok = function ($s) use ($typ) { $s = trim((string)$s); return $typ === 'velikonoce' ? (preg_match('/^-?\d{1,2}$/', $s) ? $s : '0') : (preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $s) ? $s : null); };
    $od = $ok($q['od'] ?? ''); $do = $ok($q['do'] ?? ''); if ($od === null || $do === null) return [null, 'Období „' . mb_substr((string)($q['n'] ?? $id), 0, 40) . '“: datum zadejte jako MM-DD (např. 12-24).'];
    $kw = array_values(array_filter(array_map(function ($w) { return mb_substr(trim($w), 0, 40); }, preg_split('/[,\n]+/u', (string)(is_array($q['kw'] ?? null) ? implode(',', $q['kw']) : ($q['kw'] ?? ''))) ?: []), function ($w) { return $w !== ''; }));
    $L[] = ['id' => $id, 'n' => mb_substr(trim((string)($q['n'] ?? $id)), 0, 40) ?: $id, 'typ' => $typ, 'od' => $od, 'do' => $do, 'w' => max(1, min(5, (int)($q['w'] ?? 1))), 'on' => !empty($q['on']), 'kw' => implode(', ', array_slice($kw, 0, 40))]; }
  if (count($L) > 40) return [null, 'Období může být nejvýš 40.'];
  return [['zapnuto' => !empty($in['zapnuto']), 'obdobi' => $L], null];
}
function sz_save($in) { [$o, $err] = sz_validate($in); if (!$o) return [false, $err]; $f = sz_file(); $t = $f . '.tmp' . getmypid(); file_put_contents($t, SZ_GUARD . json_encode($o, JSON_UNESCAPED_UNICODE), LOCK_EX); rename($t, $f); return [true, null]; }
function sz_easter($y) { $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
  $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
  $mo = intdiv($h + $l - 7 * $m + 114, 31); $da = (($h + $l - 7 * $m + 114) % 31) + 1; return mktime(12, 0, 0, $mo, $da, $y); }
/* aktivní období v daný okamžik: [název, [slova], váha] */
function sz_active($ts = null, $cfg = null) {
  $ts = $ts ?: time(); $cfg = $cfg ?: sz_load(); if (empty($cfg['zapnuto'])) return [];
  $y = (int)date('Y', $ts); $m = (int)date('n', $ts); $md = $m * 100 + (int)date('j', $ts); $E = sz_easter($y); $day = 86400;
  $oy = $y - ($m <= 2 ? 1 : 0); $ny = $y + ($m === 12 ? 1 : 0); $oy = $m === 12 ? $y : $y - 1; $nyr = $m === 12 ? $y + 1 : $y;
  $num = function ($s) { return (int)substr($s, 0, 2) * 100 + (int)substr($s, 3, 2); };
  $out = [];
  foreach ($cfg['obdobi'] as $q) { if (empty($q['on'])) continue;
    if ($q['typ'] === 'velikonoce') { $a = $E + (int)$q['od'] * $day; $b = $E + (int)$q['do'] * $day; $A = (int)date('n', $a) * 100 + (int)date('j', $a); $B = (int)date('n', $b) * 100 + (int)date('j', $b); }
    else { $A = $num($q['od']); $B = $num($q['do']); }
    $hit = $A <= $B ? ($md >= $A && $md <= $B) : ($md >= $A || $md <= $B); if (!$hit) continue;
    $w = array_values(array_filter(array_map('trim', explode(',', str_replace(['{rok}', '{minuly}', '{pristi}'], [(string)$y, (string)($y - 1), (string)($y + 1)], (string)$q['kw']))), function ($x) { return $x !== ''; }));
    $out[] = [$q['n'], $w, (int)$q['w']]; }
  return $out;
}
/* bodové skóre zprávy podle aktivních období (0 = nic nesedí) */
function sz_score($text, $active) { $s = 0; foreach ($active as [$n, $words, $w]) foreach ($words as $x) if ($x !== '' && mb_stripos($text, $x) !== false) { $s += $w; break; } return min(8, $s); }
