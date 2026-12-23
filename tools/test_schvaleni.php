<?php
/* Zprávy ke schválení: pořadí, stáří, vrácení. Spuštění: php tools/test_schvaleni.php */
$n = 0; function je($c, $t) { global $n; $n++; if (!$c) { fwrite(STDERR, "✗ $t\n"); exit(1); } }
function vs_config() { return []; }
require __DIR__ . '/../lib/prepis.php'; require __DIR__ . '/../lib/schvaleni.php';
$t = 1800000000; $P = function ($id, $st, $x) use ($t) { return ['id' => $id, 'ts' => $t - $st, 'why' => 'soud, policie', 'x' => $x + ['title' => "T$id", 'text' => 'Text zdroje.', 'src' => 'A', 'c' => 'film', 'p' => 'info', 'auto' => 1, 'url' => 'https://a.cz/1', 'ts' => $t - $st, 'prepis' => ['trida' => 'media', 'uziti' => 'odkaz', 'stav' => '']]]; };
$pend = ['items' => ['a' => $P('a', 60, []), 'b' => $P('b', 7200, ['src' => 'A, B, C', 'c' => 'domaci']), 'c' => $P('c', 3600, ['p' => 'varovani', 'c' => 'bezpecnost', 'src' => 'A, B']), 'd' => $P('d', SC_CERSTVE, ['src' => 'A, B, C, D, E'])]]; $idx = ['items' => []];
$s = sc_seznam($pend, $t); je(array_column($s['zpravy'], 'id') === ['c', 'b', 'a'], 'pořadí podle důležitosti'); je($s['stare'] === 1, 'stará se nenabízí');
je($s['zpravy'][0]['jen_titulek'] && $s['zpravy'][0]['text'] === '' && $s['zpravy'][0]['puvodni'] === 'Text zdroje.', 'text média jen jako podklad'); je($s['zpravy'][1]['proc'] === 'píší o tom 3 zdroje' && $s['zpravy'][2]['proc'] === 'má ji jen jeden zdroj', 'důvod slovy'); je($s['zpet'] === null, 'není co vracet');
$p = $pend['items']['b']; unset($pend['items']['b']); $idx['items']['b'] = ['id' => 'b']; sc_zapamatuj($pend, $p, true, $t);
$q = $pend['items']['a']; unset($pend['items']['a']); sc_zapamatuj($pend, $q, false, $t + 5);
je(sc_seznam($pend, $t + 6)['zpet'] === ['title' => 'Ta', 'ok' => false], 'poslední krok'); je(sc_vrat($idx, $pend, $t + 6) === 'a' && isset($pend['items']['a']), 'vrácení odmítnuté');
je(sc_vrat($idx, $pend, $t + 6) === 'b' && !isset($idx['items']['b']) && $pend['items']['b']['ts'] === $p['ts'], 'vrácení schválené ji stáhne z vysílání'); je(sc_vrat($idx, $pend, $t + 6) === null, 'víc vrátit nejde');
sc_zapamatuj($pend, $q, false, $t); je(sc_vrat($idx, $pend, $t + SC_ZPET) === null, 'po hodině už ne'); for ($i = 0; $i < 30; $i++) sc_zapamatuj($pend, $q, false, $t); je(count($pend['zpet']) === 20, 'nejvýš 20');
je(sc_vyrad_stare($pend, $t) === 1 && !isset($pend['items']['d']) && isset($pend['items']['c']), 'vyřazení starých nechá čerstvé');
echo "Zprávy ke schválení v pořádku ($n kontrol)\n";
