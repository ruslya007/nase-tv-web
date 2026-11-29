<?php
/* Naše TV – místní přehled u pozdravu: počasí, vítr, ovzduší, odvozená upozornění
   ?reg=KOD   veřejné; zdroj Open-Meteo (předpověď a kvalita ovzduší), výsledek se 30 min drží v mezipaměti.
   Upozornění jsou odvozena z předpovědi (silný vítr, bouřka, mráz, vedro, ledovka…), nejde o oficiální výstrahy ČHMÚ.
   Chyby vracíme se stavem 200 a ok:false. */
header('X-Robots-Tag: noindex');
const GUARD = "<?php http_response_code(404);exit;?>\n";
$D = __DIR__ . '/../data/mistni'; if (!is_dir($D)) @mkdir($D, 0755, true);
function out($a) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=300'); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

const MISTA = [
  'CZ' => ['Praha', 50.088, 14.42], 'PHA' => ['Praha', 50.088, 14.42], 'STC' => ['Kladno', 50.147, 14.103], 'JHC' => ['České Budějovice', 48.975, 14.474],
  'PLK' => ['Plzeň', 49.747, 13.378], 'KVK' => ['Karlovy Vary', 50.232, 12.872], 'ULK' => ['Ústí nad Labem', 50.661, 14.04], 'LBK' => ['Liberec', 50.77, 15.058],
  'HKK' => ['Hradec Králové', 50.21, 15.832], 'PAK' => ['Pardubice', 50.038, 15.78], 'VYS' => ['Jihlava', 49.396, 15.59], 'JHM' => ['Brno', 49.195, 16.608],
  'OLK' => ['Olomouc', 49.594, 17.251], 'MSK' => ['Ostrava', 49.835, 18.292], 'ZLK' => ['Zlín', 49.226, 17.666],
  'FR' => ['Paříž', 48.857, 2.352], 'IT' => ['Řím', 41.9, 12.496], 'DE' => ['Berlín', 52.52, 13.405], 'AT' => ['Vídeň', 48.208, 16.373], 'ES' => ['Madrid', 40.417, -3.704],
  'HR' => ['Záhřeb', 45.815, 15.982], 'GR' => ['Athény', 37.984, 23.728], 'SK' => ['Bratislava', 48.149, 17.107], 'PL' => ['Varšava', 52.23, 21.012]];

function popis($c) { static $T = [0 => 'jasno', 1 => 'skoro jasno', 2 => 'polojasno', 3 => 'zataženo', 45 => 'mlha', 48 => 'námrazová mlha', 51 => 'mrholení', 53 => 'mrholení', 55 => 'hustší mrholení',
  56 => 'mrznoucí mrholení', 57 => 'mrznoucí mrholení', 61 => 'slabý déšť', 63 => 'déšť', 65 => 'silný déšť', 66 => 'mrznoucí déšť', 67 => 'silný mrznoucí déšť', 71 => 'slabé sněžení', 73 => 'sněžení',
  75 => 'silné sněžení', 77 => 'sněhová zrna', 80 => 'přeháňky', 81 => 'přeháňky', 82 => 'silné přeháňky', 85 => 'sněhové přeháňky', 86 => 'silné sněhové přeháňky', 95 => 'bouřka', 96 => 'bouřka s kroupami', 99 => 'silná bouřka s kroupami'];
  return $T[$c] ?? 'proměnlivo'; }
function ikona($c, $den) { if ($c >= 95) return '⛈'; if (in_array($c, [71, 73, 75, 77, 85, 86], true)) return '🌨'; if (in_array($c, [66, 67, 56, 57], true)) return '🧊'; if ($c >= 51) return '🌧'; if ($c >= 45) return '🌫'; if ($c == 3) return '☁️'; if ($c >= 1) return $den ? '⛅' : '☁️'; return $den ? '☀️' : '🌙'; }

/* z odpovědí Open-Meteo sestaví přehled (oddělené kvůli zkoušení bez sítě) */
function slozit($place, $w, $aq) {
  $c = $w['current'] ?? null; if (!$c) return null; $d = $w['daily'] ?? [];
  $t = round($c['temperature_2m']); $feel = round($c['apparent_temperature'] ?? $t); $wind = round($c['wind_speed_10m'] ?? 0); $gust = round($c['wind_gusts_10m'] ?? 0); $code = (int)($c['weather_code'] ?? 0);
  $rain = (float)($c['precipitation'] ?? 0); $den = !empty($c['is_day']); $maxG = max(array_merge([$gust], array_map('round', $d['wind_gusts_10m_max'] ?? []))); $tmin = isset($d['temperature_2m_min'][0]) ? round($d['temperature_2m_min'][0]) : $t; $tmax = isset($d['temperature_2m_max'][0]) ? round($d['temperature_2m_max'][0]) : $t;
  $aqi = isset($aq['current']['european_aqi']) ? (int)round($aq['current']['european_aqi']) : null; $dn = (array)($d['weather_code'] ?? []);
  $v = [];
  if ($maxG >= 90) $v[] = 'velmi silný vítr, nárazy až ' . $maxG . ' km/h'; elseif ($maxG >= 70) $v[] = 'silný vítr, nárazy až ' . $maxG . ' km/h';
  if (array_intersect([95, 96, 99], array_merge([$code], $dn))) $v[] = 'bouřky';
  if (array_intersect([66, 67, 56, 57], array_merge([$code], $dn))) $v[] = 'riziko ledovky';
  if (array_intersect([75, 86], array_merge([$code], $dn))) $v[] = 'silné sněžení';
  if (in_array($code, [65, 82], true)) $v[] = 'silný déšť';
  if ($tmin <= -15) $v[] = 'silný mráz do ' . $tmin . ' °C'; elseif ($tmax >= 34) $v[] = 'vedro až ' . $tmax . ' °C';
  if ($aqi !== null && $aqi > 80) $v[] = 'zhoršená kvalita ovzduší';
  $aqt = $aqi === null ? null : ($aqi <= 20 ? 'velmi dobré' : ($aqi <= 40 ? 'dobré' : ($aqi <= 60 ? 'střední' : ($aqi <= 80 ? 'zhoršené' : 'špatné'))));
  return ['ok' => true, 'place' => $place, 'temp' => $t, 'feels' => $feel, 'wind' => $wind, 'gust' => $gust, 'rain' => $rain, 'text' => popis($code), 'ico' => ikona($code, $den),
    'min' => $tmin, 'max' => $tmax, 'sunrise' => substr((string)($d['sunrise'][0] ?? ''), 11, 5), 'sunset' => substr((string)($d['sunset'][0] ?? ''), 11, 5), 'aqi' => $aqi, 'aqt' => $aqt, 'warn' => $v, 'ts' => time()];
}
function get($url) { $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_USERAGENT => 'NaseTV-mistni/1.0']);
  $r = curl_exec($c); curl_close($c); $j = json_decode((string)$r, true); return is_array($j) ? $j : null; }

if (isset($_GET['test'])) return; /* pro zkoušku bez sítě */
$reg = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)($_GET['reg'] ?? 'CZ')));
if (!isset(MISTA[$reg])) out(['ok' => false, 'error' => 'Pro tento region místní přehled nemáme.']);
[$place, $lat, $lon] = MISTA[$reg]; $f = "$D/$reg.json.php";
if (is_file($f)) { $j = json_decode(substr(file_get_contents($f), strlen(GUARD)), true); if (is_array($j) && time() - ($j['ts'] ?? 0) < 1800) out($j); }
if (!function_exists('curl_init')) out(['ok' => false, 'error' => 'Služba není dostupná.']);
$w = get("https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m,wind_gusts_10m,is_day&daily=temperature_2m_max,temperature_2m_min,weather_code,wind_gusts_10m_max,sunrise,sunset&timezone=auto&forecast_days=2");
$aq = get("https://air-quality-api.open-meteo.com/v1/air-quality?latitude=$lat&longitude=$lon&current=european_aqi&timezone=auto");
$r = $w ? slozit($place, $w, $aq) : null;
if (!$r) { if (isset($j) && is_array($j)) out($j); out(['ok' => false, 'error' => 'Počasí se nepodařilo načíst.']); }
$t = $f . '.tmp' . getmypid(); file_put_contents($t, GUARD . json_encode($r, JSON_UNESCAPED_UNICODE), LOCK_EX); rename($t, $f);
out($r);
