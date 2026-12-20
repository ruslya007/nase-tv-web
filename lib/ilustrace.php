<?php
/* Naše TV – redakční schvalování AI ilustrací (Claude 0.4.12).
   Výroba (klíč výrobny) nahrává náhledy a metadata, Studio (přihlášení) rozhoduje, výroba si rozhodnutí stáhne.
   Automatické schvalování je od začátku zapnuté (rozhodnutí správce Ruslan Bikbulatov, 2026-12-19); vypnout jde ve Studiu.
   Soubory jsou .php s GUARD hlavičkou – webserver je nikdy nevydá napřímo; náhledy vydává jen API po přihlášení. */
if (!defined('IL_GUARD')) define('IL_GUARD', "<?php http_response_code(404);exit;?>\n");
const IL_MAX_THUMB = 400000, IL_MAX_ITEMS = 5000;
$IL = __DIR__ . '/../data/ilustrace';
if (!is_dir("$IL/nahled")) @mkdir("$IL/nahled", 0755, true);

function il_rd($f) { if (!is_file($f)) return null; return substr((string)file_get_contents($f), strlen(IL_GUARD)); }
function il_wr($f, $s) { $t = $f . '.tmp' . getmypid(); file_put_contents($t, IL_GUARD . $s, LOCK_EX); rename($t, $f); }
function il_id($s) { $s = strtolower((string)$s); return preg_match('/^[0-9a-f]{64}$/', $s) ? $s : ''; }
function il_txt($s, $max) { return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$s))), 0, $max, 'UTF-8'); }

/* index pod zámkem: callback dostane pole a může ho změnit */
function il_index($fn = null) {
  global $IL; $f = "$IL/index.json.php"; $h = fopen("$IL/index.lock", 'c'); flock($h, LOCK_EX);
  $idx = json_decode((string)il_rd($f), true); if (!is_array($idx)) $idx = ['polozky' => [], 'pravidlo' => ['auto' => true, 'kdo' => 'Ruslan Bikbulatov', 'od' => '2026-12-19'], 'zmena' => 0];
  $r = $fn ? $fn($idx) : null;
  if ($fn) { $idx['zmena'] = time(); il_wr($f, json_encode($idx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
  flock($h, LOCK_UN); fclose($h);
  return $fn ? $r : $idx;
}
/* auditní záznam jen přidáním řádku (JSON Lines), nikdy se nepřepisuje */
function il_audit($id, $akce, $kdo, $detail) {
  global $IL; $f = "$IL/audit.jsonl.php";
  if (!is_file($f)) file_put_contents($f, IL_GUARD, LOCK_EX);
  file_put_contents($f, json_encode(['ts' => gmdate('c'), 'id' => $id, 'akce' => $akce, 'kdo' => $kdo, 'detail' => $detail], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}
