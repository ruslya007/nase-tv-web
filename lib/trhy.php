<?php
/* Naše TV 2.91 – čtení veřejných cen pro žlutou lištu. Jen zdroje, které dovolují zveřejnění:
   ropa Brent a zemní plyn Henry Hub – U.S. EIA (dílo vlády USA, volné), denní řady z github.com/datasets (PDDL)
   euro/dolar – Evropská centrální banka (volné užití s uvedením zdroje)
   benzin a nafta – Český statistický úřad, sada CENPHMT (CC BY 4.0), průměr ČR, týdenní
   Akcie tu nejsou: bezplatné služby veřejné zobrazení kurzů zakazují. Viz docs/zluta-lista.md. */
const TR_ZDROJE = [
  'ropa' => ['https://raw.githubusercontent.com/datasets/oil-prices/main/data/brent-daily.csv', 'csv', 10800],
  'plyn' => ['https://raw.githubusercontent.com/datasets/natural-gas/main/data/daily.csv', 'csv', 10800],
  'kurz' => ['https://www.ecb.europa.eu/stats/eurofxref/eurofxref-hist-90d.xml', 'ecb', 3600],
  'paliva' => ['https://data.csu.gov.cz/opendata/sady/CENPHMT/distribuce/csv', 'csu', 21600]];
const TR_MEZE = ['ropa' => [5, 400], 'plyn' => [0.2, 100], 'eurusd' => [0.5, 2.5], 'benzin' => [15, 120], 'nafta' => [15, 120]];
const TR_STARI = ['ropa' => 21, 'plyn' => 21, 'eurusd' => 10, 'benzin' => 28, 'nafta' => 28];   /* starší údaj se už neukáže (dny) */

/* [datum => hodnota] vzestupně; řádky, které nejsou datum a kladné číslo, se přeskočí */
function tr_csv($s) { $o = []; foreach (preg_split('/\r\n|\r|\n/', (string)$s) as $r) if (preg_match('/^(\d{4}-\d\d-\d\d),\s*"?(\d+(?:\.\d+)?)"?\s*$/', $r, $m)) $o[$m[1]] = (float)$m[2]; ksort($o); return $o; }
function tr_ecb($s) { $o = []; if (preg_match_all('~<Cube\s+time=["\'](\d{4}-\d\d-\d\d)["\']\s*>(.*?)</Cube>\s*(?=<Cube\s+time|</Cube>)~s', (string)$s, $M, PREG_SET_ORDER))
  foreach ($M as $m) if (preg_match('~currency=["\']USD["\']\s+rate=["\']([\d.]+)["\']~', $m[2], $x)) $o[$m[1]] = (float)$x[1]; ksort($o); return $o; }
/* ČSÚ: sloupce podle názvu v hlavičce; jen ceny v korunách (sada obsahuje i indexy) a jen Česko; týden = jeho pondělí */
function tr_csu($s) { $o = ['benzin' => [], 'nafta' => []]; $h = null;
  foreach (preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', (string)$s)) as $r) { if ($r === '') continue; $c = str_getcsv($r, ',', '"', ''); if (!$h) { $h = array_flip($c); if (!isset($h['Druh PHM'], $h['CASTPHM'], $h['Hodnota'], $h['MJ_SYMBOL'])) return $o; continue; }
    if (count($c) < count($h) || trim($c[$h['MJ_SYMBOL']]) !== 'Kč' || (isset($h['Území']) && $c[$h['Území']] !== 'Česko')) continue;
    if (!preg_match('/^(\d{4})-?W(\d\d)$/', $c[$h['CASTPHM']], $m)) continue; $d = $c[$h['Druh PHM']];
    $k = mb_stripos($d, 'natural 95') !== false ? 'benzin' : (mb_stripos($d, 'nafta') !== false ? 'nafta' : ''); if ($k === '') continue;
    $v = (float)str_replace(',', '.', $c[$h['Hodnota']]); if ($v > 0) $o[$k][(new DateTime('now', new DateTimeZone('UTC')))->setISODate((int)$m[1], (int)$m[2])->format('Y-m-d')] = $v; }
  foreach ($o as &$x) ksort($x); unset($x); return $o; }
/* poslední hodnota a změna proti hodnotě nejméně o týden starší (nejvýš o 16 dní) */
function tr_polozka($k, $rada, $now) { if (!$rada) return null; $d = array_key_last($rada); $v = $rada[$d]; [$a, $b] = TR_MEZE[$k]; $t = strtotime($d . ' UTC');
  if ($v < $a || $v > $b || $t > $now + 86400 || $now - $t > TR_STARI[$k] * 86400) return null; $p = null;
  foreach ($rada as $q => $w) { $x = $t - strtotime($q . ' UTC'); if ($x >= 7 * 86400 && $x <= 16 * 86400) $p = [$q, $w]; }
  $o = ['k' => $k, 'h' => $v, 'd' => $d]; if ($p) $o += ['proti' => $p[0], 'rozdil' => round($v - $p[1], 4), 'proc' => round(($v / $p[1] - 1) * 100, 1)]; return $o; }
function tr_rozbor($id, $s) { $t = TR_ZDROJE[$id][1]; if ($t === 'csu') return tr_csu($s); return [$id === 'kurz' ? 'eurusd' : $id => $t === 'ecb' ? tr_ecb($s) : tr_csv($s)]; }
