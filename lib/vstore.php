<?php
/* Naše TV – společné úložiště vysílání (index zveřejněných zpráv, čekající ke schválení, nastavení autopilota).
   Soubory jsou .php s GUARD hlavičkou, takže je webserver nikdy nevydá jako data. */
if (!defined('VS_GUARD')) define('VS_GUARD', "<?php http_response_code(404);exit;?>\n");
const VS_KEEP_DAYS = 30, VS_AUDIO_DAYS = 7, VS_MAX_ITEMS = 2500;
$VS = __DIR__ . '/../data/vysilani';
if (!is_dir("$VS/hlas")) @mkdir("$VS/hlas", 0755, true);

function vs_rd($f) { if (!is_file($f)) return null; return substr(file_get_contents($f), strlen(VS_GUARD)); }
function vs_wr($f, $s) { $t = $f . '.tmp' . getmypid(); file_put_contents($t, VS_GUARD . $s, LOCK_EX); rename($t, $f); }
function vs_json($f, $def) { $j = json_decode((string)vs_rd($f), true); return is_array($j) ? $j : $def; }
function vs_put($f, $a) { vs_wr($f, json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
function vs_clean($s, $max) { $s = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$s))); return mb_substr($s, 0, $max, 'UTF-8'); }
function vs_slug($s, $max = 24) { return substr(preg_replace('/[^a-z0-9_-]/i', '', (string)$s), 0, $max); }

/* tajemství pro podpis odkazů v e-mailu a pro adresu cronu – vznikne samo při prvním použití */
function vs_secret() { global $VS; $f = "$VS/secret.php"; $s = trim((string)vs_rd($f));
  if (strlen($s) < 32) { $s = bin2hex(random_bytes(24)); vs_wr($f, $s); } return $s; }
function vs_sig($id, $act) { return substr(hash_hmac('sha256', "$act|$id", vs_secret()), 0, 24); }

/* nastavení autopilota (mění se ve studiu) */
function vs_config() { global $VS; $c = vs_json("$VS/config.json.php", []);
  return $c + ['enabled' => true, 'every_h' => 2, 'email' => '', 'per_run' => 14, 'last_run' => 0, 'last' => null, 'prepis' => 'auto']; }
function vs_config_save($c) { global $VS; vs_put("$VS/config.json.php", $c); }

/* všechny zápisy do indexu a čekárny pod jedním zámkem */
function vs_locked($fn) { global $VS; $lock = fopen("$VS/index.lock", 'c'); flock($lock, LOCK_EX);
  $idx = vs_json("$VS/index.json.php", ['items' => [], 'vyrobna' => null]);
  $pend = vs_json("$VS/pending.json.php", ['items' => [], 'seen' => []]);
  $r = $fn($idx, $pend);
  if ($r !== false) {
    $cut = time() - VS_KEEP_DAYS * 86400;
    $acut = time() - VS_AUDIO_DAYS * 86400;
    foreach ($idx['items'] as $id => $it) { if ($it['ts'] < $cut) { unset($idx['items'][$id]); @unlink("$VS/hlas/$id.mp3.php"); }
      elseif ($it['ts'] < $acut && !empty($it['audio'])) { $idx['items'][$id]['audio'] = null; @unlink("$VS/hlas/$id.mp3.php"); } }
    if (count($idx['items']) > VS_MAX_ITEMS) { uasort($idx['items'], function ($a, $b) { return $b['ts'] <=> $a['ts']; });
      foreach (array_slice(array_keys($idx['items']), VS_MAX_ITEMS) as $id) { unset($idx['items'][$id]); @unlink("$VS/hlas/$id.mp3.php"); } }
    foreach ($pend['items'] as $id => $p) if ($p['ts'] < time() - 7 * 86400) unset($pend['items'][$id]);   /* neschválené po 7 dnech zmizí, jak slibuje e-mail */
    foreach ($pend['seen'] as $k => $t) if ($t < $cut) unset($pend['seen'][$k]);
    vs_put("$VS/index.json.php", $idx); vs_put("$VS/pending.json.php", $pend);
  }
  flock($lock, LOCK_UN); fclose($lock); return $r;
}


/* Konkurence: ČT24 a další veřejnoprávní česká média se nepoužívají. Odstraní je ze všech uložených záznamů. */
const VS_PUB_RE = '/ČT\s?24|ČT\s?sport|ČT\s?art|Česk[áé]\s+televiz|Česk[ýé]\s+rozhlas|iROZHLAS|Radio\s+Prague|Radiožurnál|ČRo\b|ct24\.|ceskatelevize|irozhlas|radio\.cz/iu';
function vs_pub_strip($src) { $a = array_values(array_filter(array_map('trim', explode(',', (string)$src)), function ($s) { return $s !== '' && !preg_match(VS_PUB_RE, $s); })); return implode(', ', $a); }
function vs_purge_public() { global $VS; $n = 0;
  vs_locked(function (&$idx, &$pend) use (&$n, $VS) {
    foreach ($idx['items'] as $id => $it) { $s = (string)($it['src'] ?? ''); if ($s === '' || !preg_match(VS_PUB_RE, $s)) continue;
      $first = trim(explode(',', $s)[0]);
      if (preg_match(VS_PUB_RE, $first) || vs_pub_strip($s) === '') { unset($idx['items'][$id]); @unlink("$VS/hlas/$id.mp3.php"); $n++; }
      else { $idx['items'][$id]['src'] = vs_pub_strip($s); $n++; } }
    foreach ($pend['items'] as $id => $p) { $s = (string)($p['x']['src'] ?? ''); if ($s === '' || !preg_match(VS_PUB_RE, $s)) continue;
      $first = trim(explode(',', $s)[0]);
      if (preg_match(VS_PUB_RE, $first) || vs_pub_strip($s) === '') { unset($pend['items'][$id]); $n++; }
      else { $pend['items'][$id]['x']['src'] = vs_pub_strip($s); $n++; } }
  });
  foreach (glob("$VS/../feedcache/{ct24-hlavni,irozhlas,rpi-cz,rpi-en,ct-art,vltava,ct-sport}.xml.php", GLOB_BRACE) ?: [] as $f) @unlink($f);
  return $n; }

/* jedna zpráva do vysílání (stejný tvar jako zveřejnění ze studia) */
/* čas zprávy = čas vydání u zdroje (ne okamžik vložení); neplatný nebo budoucí čas → teď, starší než 48 h → teď */
function vs_ts($t) { $t = (int)$t; $n = time(); return ($t > $n - 172800 && $t <= $n) ? $t : $n; }
function vs_item($x, $old = null) {
  require_once __DIR__ . '/pravidla.php'; $C = array_merge(array_column(pr_load()['rubriky'], 'id'), ['ostatni']);   /* rubriky ze studia (dříve chybně chyběly film a show) */
  $title = vs_clean($x['title'] ?? '', 300); $text = vs_clean($x['text'] ?? '', 3000); $host = vs_slug($x['host'] ?? 'tereza', 20) ?: 'tereza';
  $id = substr(sha1($title . "\n" . $text . "\n" . $host), 0, 16);
  return [$id, ['id' => $id, 'ts' => $old['ts'] ?? vs_ts($x['ts'] ?? null), 'vyd' => (int)($old['vyd'] ?? (($x['ts'] ?? 0) > 0 ? min((int)$x['ts'], time()) : time())), 'c' => in_array($x['c'] ?? '', $C, true) ? $x['c'] : 'ostatni',
    'p' => vs_slug($x['p'] ?? 'info', 16) ?: 'info', 't' => vs_slug($x['t'] ?? 'neutral', 16) ?: 'neutral', 'title' => $title, 'text' => $text,
    'src' => vs_clean($x['src'] ?? '', 300), 'url' => (preg_match('~^https?://[^\s"<>]+$~i', (string)($x['url'] ?? '')) ? mb_substr((string)$x['url'], 0, 500) : ($old['url'] ?? '')), 'host' => $host, 'brk' => !empty($x['brk']), 'mt' => vs_clean($x['mt'] ?? '', 40),
    'auto' => !empty($x['auto']), 'reg' => vs_slug($x['reg'] ?? '', 4), 'audio' => $old['audio'] ?? null, 'tr' => $old['tr'] ?? new stdClass()]
    /* 2.71: zpráva z cizího zdroje čeká na přepis vlastními slovy (lib/prepis.php) */
    + (!empty($x['prepis']) ? ['prepis' => $x['prepis']] : [])];
}
function vs_base() { $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
  return $s . '://' . ($_SERVER['HTTP_HOST'] ?? 'freecztv.online'); }

/* „cron chudých“: když je autopilot po termínu, po odeslání odpovědi ho na pozadí spustíme */
function vs_kick_if_due() { $c = vs_config(); if (empty($c['enabled'])) return;
  if (time() - (int)$c['last_run'] < max(1, (float)$c['every_h']) * 3600) return;
  register_shutdown_function(function () {
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    $u = vs_base() . '/api/auto.php?k=' . vs_sig('cron', 'run');
    $ch = curl_init($u); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2, CURLOPT_NOSIGNAL => 1, CURLOPT_USERAGENT => 'NaseTV-autopilot']); @curl_exec($ch); curl_close($ch);
  });
}
