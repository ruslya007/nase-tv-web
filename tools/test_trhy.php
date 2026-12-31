<?php /* 2.91: čtení cen pro žlutou lištu */
require __DIR__ . '/../lib/trhy.php'; $n = 0; $je = function ($a, $b, $c) use (&$n) { $n++; if ($a !== $b) { fwrite(STDERR, "NEPROŠLO $c: " . json_encode($a) . ' ≠ ' . json_encode($b) . "\n"); exit(1); } };
$now = strtotime('2026-12-31 10:00 UTC');
$r = tr_csv("Date,Price\n2026-12-15,95\n2026-12-22,93.05\r\n2026-12-24,90.11\n2026-12-29,88.09\nchyba,1\n2026-12-30,\n");
$je(count($r), 4, 'csv'); $p = tr_polozka('ropa', $r, $now); $je([$p['h'], $p['d'], $p['proti'], $p['proc']], [88.09, '2026-12-29', '2026-12-22', -5.3], 'ropa');
$je(tr_polozka('ropa', $r, $now + 30 * 86400), null, 'staré'); $je(tr_polozka('ropa', ['2026-12-29' => 9999.0], $now), null, 'mimo meze'); $je(tr_polozka('ropa', [], $now), null, 'prázdné'); $je(isset(tr_polozka('ropa', ['2026-12-29' => 80.0], $now)['proc']), false, 'bez trendu');
$e = tr_ecb('<gesmes:Envelope><Cube><Cube time="2026-12-29"><Cube currency="USD" rate="1.0662"/><Cube currency="JPY" rate="173.57"/></Cube><Cube time="2026-12-22"><Cube currency="USD" rate="1.0700"/></Cube></Cube></gesmes:Envelope>');
$je($e, ['2026-12-22' => 1.07, '2026-12-29' => 1.0662], 'ecb');
$h = '"Ukazatel","IndicatorType","Druh PHM","CENPHM","Území","Uz0","Týdny","CASTPHM","Hodnota","MJ_TEXT","MJ_SYMBOL"' . "\n"; $x = function ($d, $w, $v, $m, $s) { return "\"Průměrná cena\",\"6621T\",\"$d\",\"0\",\"Česko\",\"CZ\",\"$w\",\"$w\",\"$v\",\"$m\",\"$s\"\n"; };
$c = tr_csu("\xEF\xBB\xBF" . $h . $x('Benzin automobilový bezolovnatý Natural 95 oktanu', '2026-W51', '38.10', 'koruna česká', 'Kč') . $x('Motorová nafta', '2026-W50', '41.78', 'koruna česká', 'Kč') . $x('Motorová nafta', '2026-W51', '40.21', 'koruna česká', 'Kč') . $x('Motorová nafta', '2026-W51', '99.8', 'procento', '%') . $x('LPG', '2026-W51', '24.54', 'koruna česká', 'Kč'));
$je($c, ['benzin' => ['2026-12-14' => 38.1], 'nafta' => ['2026-12-07' => 41.78, '2026-12-14' => 40.21]], 'čsú'); $je(tr_polozka('nafta', $c['nafta'], $now)['rozdil'], -1.57, 'nafta'); $je(tr_csu('<html>chyba</html>'), ['benzin' => [], 'nafta' => []], 'html');
echo "Ceny v pořádku ($n kontrol)\n";
