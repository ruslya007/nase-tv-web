<?php
/* php tools/test_magazin.php – termíny, díl z repozitáře a sestavení návrhu šablonou (v dočasné kopii) */
date_default_timezone_set('Europe/Prague');
$R = dirname(__DIR__); $T = sys_get_temp_dir() . '/mz' . getmypid(); mkdir("$T/lib", 0755, true); mkdir("$T/data/trhy", 0755, true);
foreach (['lib/magazin.php', 'lib/vstore.php', 'lib/magazin-sablona.json', 'lib/magazin-2026-12.json', 'lib/magazin-kino-2026-12.json', 'lib/magazin-rok-2026-12.json', 'lib/magazin-inst-2027-01.json'] as $f) copy("$R/$f", "$T/$f");
require "$T/lib/magazin.php"; $n = 0; function ok($c, $t) { global $n; $n++; if (!$c) { echo "CHYBA: $t\n"; exit(1); } }
ok(date('Y-m-d H:i', mz_termin(strtotime('2026-12-31 16:00'))) === '2027-01-03 19:00', 'první termín');
ok(date('Y-m-d', mz_termin(strtotime('2027-01-04'))) === '2027-02-07', 'další měsíc');
ok(mz_posledni()['id'] === '2026-12', 'díl z repozitáře');
ok(mz_mesicne(strtotime('2027-01-10')) === null, 'uprostřed měsíce nic');
ok(mz_mesicne(strtotime('2027-01-30')) === null, 'bez čísel nic');
vs_put("$T/data/trhy/ceny.json.php", ['x' => ['rady' => ['inflace' => ['2026-10' => 2.4, '2026-12' => 3.1], 'eurczk' => ['2027-01-02' => 24.5, '2027-01-29' => 24.4], 'ropa' => ['2027-01-02' => 80, '2027-01-29' => 88]]]]);
ok(mz_mesicne(strtotime('2027-01-30')) === '2027-01', 'návrh vznikl');
ok(mz_cti('2027-01')['schvaleno'] === false && mz_posledni()['id'] === '2026-12', 'neschválený se nevysílá');
ok(mz_posledni('kino')['id'] === 'kino-2026-12' && mz_posledni()['id'] === '2026-12', 'série se nemíchají');
ok(date('Y-m-d H:i', mz_termin(strtotime('2026-12-31 16:00'), 'kino')) === '2027-01-10 19:00', 'kino druhou neděli');
$r = mz_posledni('rok'); ok($r['id'] === 'rok-2026-12', 'ročník zvlášť');
ok(date('d.m. H:i', mz_pevny($r, strtotime('2026-12-31 18:00'))) === '31.12. 20:00' && date('d.m. H:i', mz_pevny($r, strtotime('2026-12-31 20:20'))) === '31.12. 22:30' && mz_pevny($r, strtotime('2027-01-02 00:00')) === 0, 'pevné časy');
ok(mz_posledni('inst')['id'] === 'inst-2027-01' && date('Y-m-d H:i', mz_termin(strtotime('2027-01-02'), 'inst')) === '2027-01-17 19:00', 'instituce třetí neděli');
echo "Magazín v pořádku ($n kontrol)\n";
