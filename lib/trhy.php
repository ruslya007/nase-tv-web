<?php
/* Naše TV 2.91 – čtení veřejných cen pro žlutou lištu. Jen zdroje, které dovolují zveřejnění:
   ropa Brent a zemní plyn Henry Hub – U.S. EIA (dílo vlády USA, volné), denní řady z github.com/datasets (PDDL)
   euro/dolar – Evropská centrální banka (volné užití s uvedením zdroje)
   benzin a nafta – Český statistický úřad, sada CENPHMT (CC BY 4.0), průměr ČR, týdenní
   inflace – ČSÚ, sada CEN0101H (CC BY 4.0), meziroční; HDP, dluh vládních institucí a počet obyvatel – Eurostat (volné užití s uvedením zdroje)
   Bitcoin se automaticky nestahuje: bezplatné služby nedovolují zobrazení na webu s reklamou, hodnotu lze zadat ručně ve Studiu.
   Akcie tu nejsou: bezplatné služby veřejné zobrazení kurzů zakazují. Viz docs/zluta-lista.md. */
const TR_ES = 'https://ec.europa.eu/eurostat/api/dissemination/statistics/1.0/data/';
const TR_ZDROJE = [
  'ropa' => ['https://raw.githubusercontent.com/datasets/oil-prices/main/data/brent-daily.csv', 'csv', 10800],
  'plyn' => ['https://raw.githubusercontent.com/datasets/natural-gas/main/data/daily.csv', 'csv', 10800],
  'kurz' => ['https://www.ecb.europa.eu/stats/eurofxref/eurofxref-hist-90d.xml', 'ecb', 3600],
  'paliva' => ['https://data.csu.gov.cz/opendata/sady/CENPHMT/distribuce/csv', 'csu', 21600],
  'inflace' => ['https://data.csu.gov.cz/opendata/sady/CEN0101H/distribuce/csv', 'infl', 21600],
  'hdp' => [TR_ES . 'namq_10_gdp?format=JSON&geo=CZ&na_item=B1GQ&s_adj=SCA&unit=CLV_PCH_SM&lastTimePeriod=8', 'es', 43200],
  'dluh' => [TR_ES . 'gov_10q_ggdebt?format=JSON&geo=CZ&na_item=GD&sector=S13&unit=MIO_NAC&lastTimePeriod=8', 'es', 43200],
  'obyv' => [TR_ES . 'namq_10_pe?format=JSON&geo=CZ&na_item=POP_NC&unit=THS_PER&s_adj=NSA&lastTimePeriod=8', 'es', 43200]];
/* ukazatel: skupina, název, meze, nejvyšší stáří ve dnech, období trendu (t týden, m měsíc, q čtvrtletí), zdroj */
const TR_UK = [
  'ropa' => ['sur', 'Ropa Brent', 5, 400, 21, 't', 'EIA'], 'plyn' => ['sur', 'Zemní plyn (USA)', 0.2, 100, 21, 't', 'EIA'],
  'benzin' => ['sur', 'Benzin Natural 95', 15, 120, 28, 't', 'ČSÚ'], 'nafta' => ['sur', 'Nafta', 15, 120, 28, 't', 'ČSÚ'],
  'eurczk' => ['men', 'Koruna k euru', 10, 60, 10, 't', 'ECB'], 'usdczk' => ['men', 'Koruna k dolaru', 8, 80, 10, 't', 'ECB'],
  'eurusd' => ['men', 'Euro k dolaru', 0.5, 2.5, 10, 't', 'ECB'], 'btc' => ['men', 'Bitcoin', 100, 100000000, 1, 't', ''],
  'inflace' => ['cr', 'Inflace', -20, 100, 100, 'm', 'ČSÚ'], 'hdp' => ['cr', 'HDP', -30, 40, 300, 'q', 'Eurostat'], 'dluh' => ['cr', 'Veřejný dluh na obyvatele', 10000, 5000000, 300, 'q', 'Eurostat']];

/* [datum => hodnota] vzestupně; řádky, které nejsou datum a kladné číslo, se přeskočí */
function tr_csv($s) { $o = []; foreach (preg_split('/\r\n|\r|\n/', (string)$s) as $r) if (preg_match('/^(\d{4}-\d\d-\d\d),\s*"?(\d+(?:\.\d+)?)"?\s*$/', $r, $m)) $o[$m[1]] = (float)$m[2]; ksort($o); return $o; }
function tr_ecb($s) { $o = ['eurusd' => [], 'eurczk' => [], 'usdczk' => []]; if (preg_match_all('~<Cube\s+time=["\'](\d{4}-\d\d-\d\d)["\']\s*>(.*?)</Cube>\s*(?=<Cube\s+time|</Cube>)~s', (string)$s, $M, PREG_SET_ORDER))
  foreach ($M as $m) { $k = []; foreach (['USD', 'CZK'] as $c) if (preg_match('~currency=["\']' . $c . '["\']\s+rate=["\']([\d.]+)["\']~', $m[2], $x) && (float)$x[1] > 0) $k[$c] = (float)$x[1];
    if (isset($k['USD'])) $o['eurusd'][$m[1]] = $k['USD']; if (isset($k['CZK'])) $o['eurczk'][$m[1]] = $k['CZK']; if (count($k) === 2) $o['usdczk'][$m[1]] = round($k['CZK'] / $k['USD'], 4); }
  foreach ($o as &$x) ksort($x); unset($x); return $o; }
/* meziroční přírůstek spotřebitelských cen, řada 6134J05 po měsících */
function tr_infl($s) { $o = []; $h = null; foreach (preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', (string)$s)) as $r) { if ($r === '') continue; $c = str_getcsv($r, ',', '"', ''); if (!$h) { $h = array_flip($c); if (!isset($h['IndicatorType'], $h['CASRMX'], $h['Hodnota'])) return []; continue; }
  if (count($c) < count($h) || $c[$h['IndicatorType']] !== '6134J05' || !preg_match('/^\d{4}-\d\d$/', $c[$h['CASRMX']])) continue; $v = str_replace(',', '.', $c[$h['Hodnota']]); if (is_numeric($v)) $o[$c[$h['CASRMX']] . '-01'] = (float)$v; } ksort($o); return $o; }
/* Eurostat JSON-stat s jediným měnícím se rozměrem (čas); čtvrtletí = jeho první den */
function tr_es($s) { $j = json_decode((string)$s, true); $o = []; $z = $j['size'] ?? []; $i = $j['dimension']['time']['category']['index'] ?? null; if (!is_array($i) || !$z || array_product($z) !== count($i)) return [];
  foreach ($i as $q => $n) if (preg_match('/^(\d{4})-?Q([1-4])$/', (string)$q, $m) && isset($j['value'][$n]) && is_numeric($j['value'][$n])) $o[sprintf('%d-%02d-01', $m[1], $m[2] * 3 - 2)] = (float)$j['value'][$n]; ksort($o); return $o; }
/* ČSÚ: sloupce podle názvu v hlavičce; jen ceny v korunách (sada obsahuje i indexy) a jen Česko; týden = jeho pondělí */
function tr_csu($s) { $o = ['benzin' => [], 'nafta' => []]; $h = null;
  foreach (preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', (string)$s)) as $r) { if ($r === '') continue; $c = str_getcsv($r, ',', '"', ''); if (!$h) { $h = array_flip($c); if (!isset($h['Druh PHM'], $h['CASTPHM'], $h['Hodnota'], $h['MJ_SYMBOL'])) return $o; continue; }
    if (count($c) < count($h) || trim($c[$h['MJ_SYMBOL']]) !== 'Kč' || (isset($h['Území']) && $c[$h['Území']] !== 'Česko')) continue;
    if (!preg_match('/^(\d{4})-?W(\d\d)$/', $c[$h['CASTPHM']], $m)) continue; $d = $c[$h['Druh PHM']];
    $k = mb_stripos($d, 'natural 95') !== false ? 'benzin' : (mb_stripos($d, 'nafta') !== false ? 'nafta' : ''); if ($k === '') continue;
    $v = (float)str_replace(',', '.', $c[$h['Hodnota']]); if ($v > 0) $o[$k][(new DateTime('now', new DateTimeZone('UTC')))->setISODate((int)$m[1], (int)$m[2])->format('Y-m-d')] = $v; }
  foreach ($o as &$x) ksort($x); unset($x); return $o; }
/* poslední hodnota a změna: u denních a týdenních proti údaji o týden staršímu, u měsíčních a čtvrtletních proti předchozímu období */
function tr_polozka($k, $rada, $now) { if (!$rada) return null; [$sk, $n, $a, $b, $max, $per, $z] = TR_UK[$k]; $d = array_key_last($rada); $v = $rada[$d]; $t = strtotime($d . ' UTC');
  if ($v < $a || $v > $b || $t > $now + 86400 || $now - $t > $max * 86400) return null; $p = null; [$od, $do] = ['t' => [7, 16], 'm' => [28, 31], 'q' => [89, 93]][$per];
  foreach ($rada as $q => $w) { $x = $t - strtotime($q . ' UTC'); if ($x >= $od * 86400 && $x <= $do * 86400) $p = [$q, $w]; }
  $o = ['k' => $k, 'sk' => $sk, 'n' => $n, 'h' => $v, 'd' => $d, 'per' => $per, 'z' => $z]; if ($p) $o += ['proti' => $p[0], 'rozdil' => round($v - $p[1], 4), 'proc' => $p[1] != 0 ? round(($v / $p[1] - 1) * 100, 1) : 0.0]; return $o; }
function tr_rozbor($id, $s) { switch (TR_ZDROJE[$id][1]) { case 'csu': return tr_csu($s); case 'ecb': return tr_ecb($s); case 'infl': return [$id => tr_infl($s)]; case 'es': return [$id => tr_es($s)]; default: return [$id => tr_csv($s)]; } }
/* všechny ukazatele: automatické z řad, ruční hodnota má přednost; $jen = seznam klíčů pro lištu v pořadí */
function tr_vse($R, $now, $rucne = []) { $o = [];
  if (!empty($R['dluh']) && !empty($R['obyv'])) { $x = []; foreach ($R['dluh'] as $d => $v) if (!empty($R['obyv'][$d])) $x[$d] = round($v * 1000 / $R['obyv'][$d]); $R['dluh'] = $x; } else unset($R['dluh']);
  foreach (TR_UK as $k => $u) { $p = isset($rucne[$k]) ? tr_polozka($k, [$rucne[$k]['d'] => (float)$rucne[$k]['h']], $now) : null; if ($p) { $p['rucne'] = 1; $p['z'] = 'redakce'; } else $p = tr_polozka($k, $R[$k] ?? [], $now); if ($p) $o[$k] = $p; } return $o; }
