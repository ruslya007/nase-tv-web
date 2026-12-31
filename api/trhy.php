<?php
/* Naše TV 2.91 – ceny pro žlutou lištu (veřejné, bez cookies a záznamů). Data stahuje server, návštěvník se k cizí službě nepřipojuje.
   Při výpadku zdroje zůstává poslední známá hodnota i se svým datem; příliš stará se vynechá. */
header('X-Robots-Tag: noindex'); header('Content-Type: application/json; charset=utf-8'); header('X-Content-Type-Options: nosniff');
require __DIR__ . '/../lib/rizeni.php';
const GUARD = "<?php http_response_code(404);exit;?>\n";
$D = __DIR__ . '/../data/trhy'; if (!is_dir($D)) @mkdir($D, 0755, true);
$f = "$D/ceny.json.php"; $now = time();
$cti = function () use ($f) { $j = is_file($f) ? json_decode(substr((string)file_get_contents($f), strlen(GUARD)), true) : null; return is_array($j) ? $j : []; };
$C = $cti();
$stare = function ($C) use ($now) { foreach (TR_ZDROJE as $id => $z) if ($now - (int)($C[$id]['zkus'] ?? 0) > (empty($C[$id]['chyba']) ? $z[2] : 900)) return true; return false; };
if ($stare($C) && function_exists('curl_init') && ($z = @fopen("$D/zamek", 'c'))) {
  if (flock($z, LOCK_EX | LOCK_NB)) { $C = $cti(); $t0 = microtime(true);   /* stahuje jen jeden návštěvník, ostatní dostanou uložené */
    foreach (TR_ZDROJE as $id => [$url, , $ttl]) { if (microtime(true) - $t0 > 15) break;   /* hosting ukončí běh po 60 s; zbytek stáhne další požadavek */
      if ($now - (int)($C[$id]['zkus'] ?? 0) <= (empty($C[$id]['chyba']) ? $ttl : 900)) continue;
      $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 2, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_ENCODING => '', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'NaseTV-trhy/1.0 (+https://freecztv.online)']);
      $s = curl_exec($c); $kod = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
      $n = 0; $C[$id]['zkus'] = $now;
      if ($kod === 200 && is_string($s) && strlen($s) < 4e6) foreach (tr_rozbor($id, $s) as $k => $rada) if ($rada) { $C[$id]['rady'][$k] = array_slice($rada, -30, null, true); $n++; }
      if ($n) unset($C[$id]['chyba']); else $C[$id]['chyba'] = 'HTTP ' . $kod; }
    $t = "$f.tmp" . getmypid(); if (@file_put_contents($t, GUARD . json_encode($C), LOCK_EX)) @rename($t, $f);
    flock($z, LOCK_UN); } fclose($z); }
$rady = []; $ch = []; foreach (TR_ZDROJE as $id => $z) { if (!empty($C[$id]['chyba'])) $ch[$id] = $C[$id]['chyba']; $rady += $C[$id]['rady'] ?? []; }
$R = rz_nacti(); $V = tr_vse($rady, $now, $R['rucne']); $o = []; foreach (rz_klice($R) as $k) if (isset($V[$k])) $o[$k] = $V[$k];
header('Cache-Control: ' . ($o ? 'public, max-age=120' : 'no-store'));
echo json_encode(['ok' => true, 'ceny' => $o ?: null, 'chyby' => $ch ?: null, 'zdroje' => 'U.S. EIA; Evropská centrální banka; Český statistický úřad (CC BY 4.0); Eurostat'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
