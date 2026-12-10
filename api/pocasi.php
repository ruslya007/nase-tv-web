<?php
/* Naše TV – skutečná předpověď počasí na 7 dní pro 16 oblastí (kraje + Jizerské hory a Krkonoše).
   GET ?i=0..15   veřejné, bez cookies a bez záznamu návštěvníků; zdroj Open-Meteo.com (CC BY 4.0).
   Návštěvník se k cizí službě nepřipojuje: data stahuje server a drží je 1 hodinu v mezipaměti (při výpadku zdroje až 12 hodin).
   Chyby vracíme se stavem 200 a ok:false, stránka pak ukáže označená ukázková data. */
header('X-Robots-Tag: noindex');
const GUARD = "<?php http_response_code(404);exit;?>\n";
$D = __DIR__ . '/../data/pocasi'; if (!is_dir($D)) @mkdir($D, 0755, true);
function out($a) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=600'); header('X-Content-Type-Options: nosniff'); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
const OBL = [['Hlavní město Praha', 50.08, 14.42], ['Středočeský kraj', 50.15, 14.10], ['Jihočeský kraj', 48.97, 14.47], ['Plzeňský kraj', 49.75, 13.38], ['Karlovarský kraj', 50.23, 12.87], ['Ústecký kraj', 50.66, 14.03],
  ['Liberecký kraj', 50.77, 15.06], ['Královéhradecký kraj', 50.21, 15.83], ['Pardubický kraj', 50.04, 15.78], ['Kraj Vysočina', 49.40, 15.59], ['Jihomoravský kraj', 49.20, 16.61], ['Olomoucký kraj', 49.59, 17.25],
  ['Zlínský kraj', 49.22, 17.67], ['Moravskoslezský kraj', 49.82, 18.26], ['Jizerské hory', 50.82, 15.25], ['Krkonoše', 50.70, 15.60]];
$i = (int)($_GET['i'] ?? -1); if ($i < 0 || $i >= count(OBL)) out(['ok' => false, 'error' => 'neznámá oblast']);
$f = "$D/$i.json.php"; $old = null;
if (is_file($f)) { $old = json_decode(substr((string)file_get_contents($f), strlen(GUARD)), true); if (is_array($old) && time() - ($old['ts'] ?? 0) < 3600) out($old); }
[$nm, $lat, $lon] = OBL[$i];
$url = 'https://api.open-meteo.com/v1/forecast?latitude=' . $lat . '&longitude=' . $lon . '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,wind_speed_10m_max&timezone=Europe%2FPrague&forecast_days=7';
$j = null;
if (function_exists('curl_init')) { $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_USERAGENT => 'NaseTV-pocasi/1.0']);
  $r = curl_exec($c); curl_close($c); $j = json_decode((string)$r, true); }
$d = is_array($j) ? ($j['daily'] ?? null) : null;
if (!$d || empty($d['time']) || !isset($d['temperature_2m_max'])) {
  if (is_array($old) && time() - ($old['ts'] ?? 0) < 43200) out($old);   /* zdroj nedostupný: starší předpověď (do 12 h) je lepší než nic */
  out(['ok' => false, 'error' => 'Zdroj předpovědi je dočasně nedostupný.']); }
$days = []; foreach ($d['time'] as $k => $t) { $days[] = ['d' => $t, 'code' => (int)(($d['weather_code'] ?? [])[$k] ?? 3), 'max' => round((float)$d['temperature_2m_max'][$k], 1), 'min' => round((float)$d['temperature_2m_min'][$k], 1),
  'prec' => round((float)(($d['precipitation_sum'] ?? [])[$k] ?? 0), 1), 'wind' => round((float)(($d['wind_speed_10m_max'] ?? [])[$k] ?? 0))]; }
$res = ['ok' => true, 'ts' => time(), 'oblast' => $nm, 'zdroj' => 'Open-Meteo.com (CC BY 4.0)', 'days' => $days];
@file_put_contents($f, GUARD . json_encode($res, JSON_UNESCAPED_UNICODE), LOCK_EX);
out($res);
