<?php
/* Naše TV – roční kalendář témat. Lehce upřednostní zprávy, které se hodí k období (Vánoce, Silvestr, Velikonoce…).
   Nic nepřidává ani nezakazuje: v každém kanálu se jen seřadí kandidáti tak, že sezónní jdou o kousek dopředu. */
function sz_easter($y) { $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
  $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
  $mo = intdiv($h + $l - 7 * $m + 114, 31); $da = (($h + $l - 7 * $m + 114) % 31) + 1; return mktime(12, 0, 0, $mo, $da, $y); }
/* vrací seznam aktivních období: [název, regulární výraz, váha] */
function sz_active($ts = null) {
  $ts = $ts ?: time(); $y = (int)date('Y', $ts); $md = (int)date('n', $ts) * 100 + (int)date('j', $ts); $day = 86400; $E = sz_easter($y);
  $in = function ($a, $b) use ($md) { return $a <= $b ? ($md >= $a && $md <= $b) : ($md >= $a || $md <= $b); };
  $out = []; $ny = $y + ((int)date('n', $ts) === 12 ? 1 : 0); $oy = $ny - 1;
  if ($in(1201, 1206)) $out[] = ['Mikuláš', 'mikul[aá]š|čert|anděl|nadílk', 3];
  if ($in(1129, 1223)) $out[] = ['Advent', 'advent|vánoční trh|vánoční strom|vánoční výzdob|rozsvíc|betlém|cukroví|vánoční dárk|dárky|nákup', 2];
  if ($in(1218, 1226)) $out[] = ['Vánoce', 'vánoc|štědrý|štědrého|ježíšek|kapr|bramborový salát|půlnoční|vánočk|svátk|silnic.*(svátk|vánoc)|dopravní situace', 4];
  if ($in(1225, 1231)) $out[] = ['Konec roku', "souhrn|ohlédnut|bilanc|rok $oy|za rok|nejdůležitější|události roku|anketa|osobnost roku|žeb[řr]íček|výsledky roku|předsevzet|plány na|co nás čeká|rok $ny|nový rok|novoroční", 4];
  if ($in(1227, 1231) || $in(101, 102)) $out[] = ['Silvestr', 'silvestr|ohňostroj|petard|oslav|novoroční|půlnoc|zábava|party|rakety|pyrotechnik|bezpečn.*(silvestr|petard)', 4];
  if ($in(101, 106)) $out[] = ['Nový rok', 'nový rok|novoroční|předsevzet|tři králov|plány|první dít|první miminko|co se mění|změny od|od 1\. ledna|rok ' . $y, 3];
  if ($in(107, 215)) $out[] = ['Zima', 'lyž|sjezdov|sníh|mráz|zimní sport|olympi|hokej|ples|maturitní', 1];
  if ($in(201, 214)) $out[] = ['Valentýn', 'valentýn|láska|zamilovan', 2];
  if ($in(215, 315)) $out[] = ['Masopust', 'masopust|maškar|ples|jarní prázdniny', 1];
  if ($in(301, 308)) $out[] = ['MDŽ', 'mezinárodní den žen|ženy|ženám', 1];
  $es = (int)date('n', $E - 7 * $day) * 100 + (int)date('j', $E - 7 * $day); $ee = (int)date('n', $E + $day) * 100 + (int)date('j', $E + $day);
  if ($in($es, $ee)) $out[] = ['Velikonoce', 'velikonoc|pomlázk|mazanec|kraslic|vejce|jehně|květná neděle|škaredá|bílá sobota|hod', 4];
  if ($in(420, 430)) $out[] = ['Čarodějnice', 'čarodějnic|pálení|ohně|májk', 2];
  if ($in(501, 510)) $out[] = ['Máj', 'svátek práce|1\. máj|osvobozen|den vítězství|májov', 2];
  if ($in(508, 514)) $out[] = ['Den matek', 'den matek|maminky|matkám', 2];
  if ($in(521, 630)) $out[] = ['Konec školy', 'vysvědčen|konec školního roku|prázdnin|maturit|přijímač', 1];
  if ($in(701, 831)) $out[] = ['Léto', 'léto|dovolen|koupališt|vedro|horko|tropick|festival|prázdnin|výlet|moře|kemp', 1];
  if ($in(825, 910)) $out[] = ['Škola', 'začátek školního roku|školák|prvňáč|první třída|škol', 2];
  if ($in(915, 1015)) $out[] = ['Podzim', 'podzim|houby|sklizeň|vinobraní|burčák|drak|dýně', 1];
  if ($in(1025, 1102)) $out[] = ['Dušičky', 'dušičk|hřbitov|halloween|dýně|zádušní|vzpomín', 2];
  if ($in(1105, 1117)) $out[] = ['Listopad', '17\. listopadu|sametová|svoboda|svatomartin|martinsk[áé] (husa|víno)', 2];
  return $out;
}
/* bodové skóre zprávy podle aktivních období (0 = nic nesedí) */
function sz_score($text, $active) { $s = 0; foreach ($active as [$n, $re, $w]) if (preg_match('/' . $re . '/iu', $text)) $s += $w; return min(8, $s); }
