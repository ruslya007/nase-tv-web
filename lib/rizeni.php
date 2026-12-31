<?php
/* Naše TV 2.92 – nastavení řízení vysílání (Studio → Řízení vysílání): žlutá lišta, vlastní věta a mimořádné hlášení. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) { http_response_code(404); exit; }
require_once __DIR__ . '/trhy.php';
const RZ_GUARD = "<?php http_response_code(404);exit;?>\n";
function rz_dir() { $d = __DIR__ . '/../data/rizeni'; if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }
function rz_vychozi() { return ['lista' => true, 'poradi' => array_keys(TR_UK), 'vyp' => [], 'rucne' => [], 'veta' => null, 'skryt' => [], 'mim' => null]; }
function rz_nacti($f = null) { $f = $f ?? rz_dir() . '/rizeni.json.php'; $j = is_file($f) ? json_decode(substr((string)file_get_contents($f), strlen(RZ_GUARD)), true) : null; return (is_array($j) ? $j : []) + rz_vychozi(); }
function rz_text($s, $max) { return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$s))), 0, $max, 'UTF-8'); }
/* jedna změna ze Studia; vrací text chyby, nebo '' */
function rz_zmen(&$R, $z, $now) { if (!is_array($z)) return 'Neplatná změna.';
  $co = (string)($z['co'] ?? ''); $k = (string)($z['k'] ?? '');
  if (in_array($co, ['ukazatel', 'posun', 'rucne', 'auto'], true) && !isset(TR_UK[$k])) return 'Neznámý ukazatel.';
  $R['poradi'] = array_values(array_unique(array_merge(array_values(array_intersect($R['poradi'], array_keys(TR_UK))), array_keys(TR_UK))));
  if ($co === 'lista') { $R['lista'] = !empty($z['on']); return ''; }
  if ($co === 'ukazatel') { $R['vyp'] = array_values(array_diff($R['vyp'], [$k])); if (empty($z['on'])) $R['vyp'][] = $k; return ''; }
  if ($co === 'posun') { $S = array_values(array_filter($R['poradi'], function ($x) use ($k) { return TR_UK[$x][0] === TR_UK[$k][0]; })); $i = array_search($k, $S, true); $c = $S[$i + (($z['o'] ?? 0) < 0 ? -1 : 1)] ?? null; if ($c === null) return '';
    $a = array_search($k, $R['poradi'], true); $b = array_search($c, $R['poradi'], true); $R['poradi'][$a] = $c; $R['poradi'][$b] = $k; return ''; }
  if ($co === 'auto') { unset($R['rucne'][$k]); return ''; }
  if ($co === 'rucne') { $h = str_replace([' ', "\u{a0}", "\u{202f}", ','], ['', '', '', '.'], (string)($z['h'] ?? '')); if (!is_numeric($h) || (float)$h < TR_UK[$k][2] || (float)$h > TR_UK[$k][3]) return 'Hodnota není číslo v očekávaném rozmezí.';
    $d = new DateTime('@' . $now); $d->setTimezone(new DateTimeZone('Europe/Prague')); $R['rucne'][$k] = ['h' => (float)$h, 'd' => $d->format('Y-m-d')]; return ''; }
  if ($co === 'veta' || $co === 'mim') { $t = rz_text($z['t'] ?? '', $co === 'mim' ? 120 : 160); if ($t === '') { $R[$co] = null; return ''; } if (mb_strlen($t) < 5) return 'Text je příliš krátký.';
    $m = (int)($z['min'] ?? 0); $max = $co === 'mim' ? 720 : 4320; if ($m < 5 || $m > $max) return 'Neplatná doba.'; $R[$co] = ['t' => $t, 'od' => $now, 'do' => $now + $m * 60]; return ''; }
  if ($co === 'skryt' || $co === 'vratit') { $u = (string)($z['uid'] ?? ''); if (!preg_match('/^[a-z0-9_-]{4,40}$/i', $u)) return 'Neplatná zpráva.'; $R['skryt'] = array_values(array_diff($R['skryt'], [$u])); if ($co === 'skryt') $R['skryt'][] = $u; $R['skryt'] = array_slice($R['skryt'], -200); return ''; }
  return 'Neznámá změna.'; }
function rz_uloz($z, $now, $f = null) { $f = $f ?? rz_dir() . '/rizeni.json.php'; $l = fopen("$f.zamek", 'c'); if (!$l || !flock($l, LOCK_EX)) return 'Nastavení je právě zamčené.'; $R = rz_nacti($f); $e = rz_zmen($R, $z, $now);
  if ($e === '') { $t = "$f.tmp" . getmypid(); if (file_put_contents($t, RZ_GUARD . json_encode($R, JSON_UNESCAPED_UNICODE), LOCK_EX) === false || !rename($t, $f)) $e = 'Nastavení se nepodařilo uložit.'; } flock($l, LOCK_UN); fclose($l); return $e; }
/* co smí vidět divák: jen platné věci, bez vnitřních údajů */
function rz_verejne($R, $now) { $p = function ($x) use ($now) { return is_array($x) && $x['do'] > $now ? ['t' => $x['t'], 'do' => $x['do']] : null; };
  return ['lista' => (bool)$R['lista'], 'veta' => $p($R['veta']), 'mim' => $p($R['mim']), 'skryt' => array_values($R['skryt'])]; }
function rz_klice($R) { return array_values(array_diff(array_unique(array_merge(array_intersect($R['poradi'], array_keys(TR_UK)), array_keys(TR_UK))), $R['vyp'])); }
