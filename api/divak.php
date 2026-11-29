<?php
/* Naše TV – region diváka a anonymní statistika
   ?a=odhad            GET   odhad země/kraje z IP adresy (volá se jen po souhlasu diváka; IP se neukládá)
   ?a=stat       POST  {region} anonymní započítání zvoleného regionu (jen po souhlasu; bez IP, bez identifikátoru)
   ?a=prehled          studio – součty podle regionů a dnů
   Chyby vracíme se stavem 200 a ok:false (ochrana hostingu by jinak odpověď nahradila). */
header('X-Robots-Tag: noindex');
const GUARD = "<?php http_response_code(404);exit;?>\n";
$D = __DIR__ . '/../data/stat'; if (!is_dir($D)) @mkdir($D, 0755, true);
function out($a) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function rdj($f) { if (!is_file($f)) return []; $j = json_decode(substr(file_get_contents($f), strlen(GUARD)), true); return is_array($j) ? $j : []; }

const KRAJE = ['PHA', 'STC', 'JHC', 'PLK', 'KVK', 'ULK', 'LBK', 'HKK', 'PAK', 'VYS', 'JHM', 'OLK', 'MSK', 'ZLK'];
const ZEME = ['CZ', 'FR', 'IT', 'DE', 'AT', 'ES', 'HR', 'GR', 'SK', 'PL', 'EU', 'XX'];
const EU = ['BE', 'BG', 'DK', 'EE', 'FI', 'FR', 'GR', 'IE', 'IT', 'CY', 'LV', 'LT', 'LU', 'HU', 'MT', 'NL', 'DE', 'PL', 'PT', 'AT', 'RO', 'SK', 'SI', 'ES', 'SE', 'HR'];

function kraj_z_nazvu($s) {
  $s = mb_strtolower((string)$s, 'UTF-8');
  foreach ([['prague', 'PHA'], ['praha', 'PHA'], ['central bohemia', 'STC'], ['středočeský', 'STC'], ['south bohemia', 'JHC'], ['jihočeský', 'JHC'],
    ['plze', 'PLK'], ['karlovy', 'KVK'], ['karlovar', 'KVK'], ['ústí', 'ULK'], ['usti', 'ULK'], ['liberec', 'LBK'], ['hradec', 'HKK'],
    ['pardubic', 'PAK'], ['vyso', 'VYS'], ['south moravia', 'JHM'], ['jihomoravský', 'JHM'], ['olomouc', 'OLK'], ['moravian-silesia', 'MSK'],
    ['moravskoslezský', 'MSK'], ['zlín', 'ZLK'], ['zlin', 'ZLK']] as [$k, $c]) if (strpos($s, $k) !== false) return $c;
  return '';
}

$a = (string)($_GET['a'] ?? '');

if ($a === 'odhad') {
  $cc = ''; $rn = '';
  foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY', 'GEOIP_COUNTRY_CODE'] as $h) if (!empty($_SERVER[$h]) && preg_match('/^[A-Z]{2}$/', $_SERVER[$h])) { $cc = $_SERVER[$h]; break; }
  if ($cc === '' || $cc === 'CZ') {
    $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')[0]);
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) && function_exists('curl_init')) {
      $c = curl_init('https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country_code,region,region_code&lang=en');
      curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_USERAGENT => 'NaseTV-region/1.0']);
      $j = json_decode((string)curl_exec($c), true); curl_close($c);
      if (is_array($j) && !empty($j['success'])) { $cc = strtoupper((string)($j['country_code'] ?? $cc)); $rn = (string)($j['region'] ?? ''); }
    }
  }
  if ($cc === '') out(['ok' => false, 'error' => 'Polohu se nepodařilo odhadnout.']);
  $kraj = $cc === 'CZ' ? kraj_z_nazvu($rn) : '';
  $code = $cc === 'CZ' ? ($kraj ?: 'CZ') : (in_array($cc, ZEME, true) ? $cc : (in_array($cc, EU, true) ? 'EU' : 'XX'));
  out(['ok' => true, 'country' => $cc, 'code' => $code]);
}

if ($a === 'stat') {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Jen POST.']);
  $b = json_decode((string)file_get_contents('php://input'), true); $r = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)($b['region'] ?? '')));
  if ($r !== 'CZ' && !in_array($r, KRAJE, true) && !in_array($r, ZEME, true)) out(['ok' => false, 'error' => 'Neznámý region.']);
  $f = "$D/" . date('Y-m') . '.json.php'; $lk = fopen("$D/stat.lock", 'c'); flock($lk, LOCK_EX);
  $s = rdj($f); $day = date('Y-m-d');
  $s['reg'][$r] = ($s['reg'][$r] ?? 0) + 1; $s['day'][$day][$r] = ($s['day'][$day][$r] ?? 0) + 1;
  $t = $f . '.tmp' . getmypid(); file_put_contents($t, GUARD . json_encode($s), LOCK_EX); rename($t, $f);
  flock($lk, LOCK_UN); fclose($lk); out(['ok' => true]);
}

if ($a === 'prehled') {
  session_start(); $ok = !empty($_SESSION['ntv_ok']); session_write_close();
  if (!$ok) out(['ok' => false, 'error' => 'Jen pro studio.']);
  $m = []; foreach (glob("$D/*.json.php") as $f) { $k = basename($f, '.json.php'); if (preg_match('/^\d{4}-\d{2}$/', $k)) $m[$k] = rdj($f); }
  krsort($m); $cur = reset($m) ?: []; $reg = $cur['reg'] ?? []; arsort($reg);
  $days = $cur['day'] ?? []; krsort($days);
  out(['ok' => true, 'mesic' => key($m) ?: date('Y-m'), 'regiony' => $reg, 'dny' => array_slice($days, 0, 14, true)]);
}

out(['ok' => false, 'error' => 'Neznámá akce.']);
