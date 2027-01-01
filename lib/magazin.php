<?php
/* Naše TV – měsíční magazín „U okna“. Díly: lib/magazin-RRRR-MM.json (připravené redakcí) a data/magazin/*.json.php (úložiště serveru).
   Na konci měsíce se ze šablony a čísel serveru sestaví návrh dalšího dílu (bez AI). Vysílá se jen schválený díl. */
require_once __DIR__ . '/vstore.php';
$MZ = __DIR__ . '/../data/magazin';
if (!is_dir($MZ)) @mkdir($MZ, 0755, true);

/* n-tá neděle měsíce v 19:00 pražského času; peníze mají první, kino druhou, instituce třetí */
const MZ_SERIE = ['penize' => 1, 'kino' => 2, 'inst' => 3];
function mz_nedele($rok, $mes, $n = 1) { $d = new DateTime(sprintf('%04d-%02d-01 19:00', $rok, $mes), new DateTimeZone('Europe/Prague'));
  while ($d->format('w') !== '0') $d->modify('+1 day'); $d->modify('+' . ($n - 1) . ' week'); return $d->getTimestamp(); }
function mz_termin($ted, $serie = 'penize') { $n = MZ_SERIE[$serie]; $d = (new DateTime('@' . $ted))->setTimezone(new DateTimeZone('Europe/Prague')); $t = mz_nedele((int)$d->format('Y'), (int)$d->format('n'), $n);
  if ($ted > $t + 900) { $d->modify('first day of next month'); $t = mz_nedele((int)$d->format('Y'), (int)$d->format('n'), $n); } return $t; }

/* mimořádný díl má pevné časy vysílání; po posledním vrací 0 */
function mz_pevny($d, $ted) { foreach ((array)($d['vysilani'] ?? []) as $v) { $t = (new DateTime($v, new DateTimeZone('Europe/Prague')))->getTimestamp(); if ($ted <= $t + 900) return $t; } return 0; }

function mz_cti($id) { global $MZ; return vs_json("$MZ/$id.json.php", []); }
/* díly z repozitáře se při prvním čtení (a po opravě) zapíší do úložiště */
function mz_import() { global $MZ;
  foreach (glob(__DIR__ . '/magazin-*.json') ?: [] as $f) { $id = substr(basename($f, '.json'), 8); if ($id === 'sablona') continue; $c = "$MZ/$id.json.php";
    if (is_file($c) && filemtime($c) >= filemtime($f)) continue;
    $j = json_decode((string)file_get_contents($f), true); if (is_array($j) && !empty($j['radky'])) vs_put($c, $j); } }
function mz_posledni($serie = 'penize') { global $MZ; mz_import(); $s = glob("$MZ/" . ($serie === 'penize' ? '2*' : $serie . '-*') . '.json.php') ?: []; rsort($s);
  foreach ($s as $f) { $d = vs_json($f, []); if (!empty($d['schvaleno'])) return $d; } return null; }

function mz_cislo($x, $des = 2) { return str_replace('.', ',', rtrim(rtrim(number_format((float)$x, $des, '.', ''), '0'), '.')); }
/* poslední a nejstarší uložená hodnota řady z data/trhy */
function mz_rada($C, $k) { foreach ($C as $x) if (!empty($x['rady'][$k])) { $r = $x['rady'][$k]; ksort($r); $a = reset($r); $b = end($r);
    return [(float)(is_array($b) ? ($b[0] ?? 0) : $b), (float)(is_array($a) ? ($a[0] ?? 0) : $a)]; } return null; }
/* návrh dílu ze šablony – jen čísla, která server opravdu má */
function mz_sestav($id) {
  $f = __DIR__ . '/../data/trhy/ceny.json.php';
  $C = is_file($f) ? (json_decode(substr((string)file_get_contents($f), strlen(VS_GUARD)), true) ?: []) : [];
  $T = json_decode((string)file_get_contents(__DIR__ . '/magazin-sablona.json'), true); $karta = []; $vety = [];
  foreach ($T['rady'] as $k => $p) { $r = mz_rada($C, $k); if (!$r || !$r[0] || !$r[1]) continue; [$ted, $drive] = $r;
    $smer = abs($ted - $drive) / $drive < 0.01 ? 'se skoro nezměnila' : ($ted > $drive ? 'vzrostla' : 'klesla');
    $karta[] = [$p['n'], mz_cislo($ted) . ' ' . $p['j']];
    $vety[] = ['who' => 1, 'text' => "{$p['veta']} $smer. Poslední údaj je " . mz_cislo($ted) . " {$p['slovy']}."]; }
  if (count($vety) < 3) return null;
  $vety[0]['karta'] = ['n' => 'Čísla měsíce', 'r' => array_slice($karta, 0, 4)];
  $R = array_merge($T['uvod'], $vety, $T['zaver']);
  return ['id' => $id, 'n' => $T['n'], 'd' => $T['d'], 'schvaleno' => false, 'udaje' => date('j. n. Y'), 'cast' => $T['cast'], 'jmena' => $T['jmena'], 'role' => $T['role'],
    'stitek' => $T['stitek'], 'src' => 'U.S. EIA, ECB, ČSÚ, Eurostat; sestaveno šablonou ' . date('j. n. Y'), 'radky' => $R]; }
/* volá autopilot: poslední tři dny v měsíci připraví návrh, pokud díl ještě není */
function mz_mesicne($ted = null) { global $MZ; $ted = $ted ?: time(); mz_import(); $id = date('Y-m', $ted);
  if ((int)date('j', $ted) < (int)date('t', $ted) - 2 || mz_cti($id)) return null;
  $d = mz_sestav($id); if (!$d) return null; vs_put("$MZ/$id.json.php", $d);
  $m = (string)(vs_config()['email'] ?? '');
  if ($m !== '' && function_exists('mail')) { $h = (string)($_SERVER['HTTP_HOST'] ?? 'freecztv.online');
    @mail($m, '=?UTF-8?B?' . base64_encode('Naše TV: návrh magazínu ke schválení') . '?=',
      "Návrh dílu $id:\nhttps://$h/api/magazin.php?a=nahled&id=$id&k=" . vs_sig($id, 'magazin') . "\n", "Content-Type: text/plain; charset=UTF-8"); }
  return $id; }
