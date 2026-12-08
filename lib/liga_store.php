<?php
/* Naše hokejová liga – úložiště POTVRZENÝCH výsledků (digest záznamu utkání).
   Výsledek je jen to, co vzniklo na ledě a bylo potvrzeno zapisovatelem po skončení zápasu. Server nic nepočítá a nic neurčuje předem.
   Soubory jsou .php s GUARD hlavičkou, takže je webserver nikdy nevydá jako data. Zapisovací klíč NENÍ v repozitáři:
   leží v data/liga/klic.php (stejná GUARD hlavička + klíč na druhém řádku), zakládá ho majitel ručně mimo git. */
if (!defined('LG_GUARD')) define('LG_GUARD', "<?php http_response_code(404);exit;?>\n");
const LG_FREE_FROM = 1;          /* první sezóna, ve které se výsledky ukládají (starší zápasy se nikdy nepřepisují) */
const LG_E0 = 1796688000;         /* 2026-12-08 00:00:00 UTC – začátek sezóny 0 */
const LG_SLOT = 9000, LG_SEAS = 313, LG_MAXB = 30000;
$LG = __DIR__ . '/../data/liga';
if (!is_dir($LG)) @mkdir($LG, 0755, true);

function lg_rd($f) { if (!is_file($f)) return null; return substr(file_get_contents($f), strlen(LG_GUARD)); }
function lg_wr($f, $s) { $t = $f . '.tmp' . getmypid(); file_put_contents($t, LG_GUARD . $s, LOCK_EX); rename($t, $f); }
function lg_file($S) { global $LG; return "$LG/S" . (int)$S . '.json.php'; }
function lg_load($S) { $j = json_decode((string)lg_rd(lg_file($S)), true); return is_array($j) && isset($j['games']) ? $j : ['S' => (int)$S, 'games' => new stdClass()]; }
function lg_key() { global $LG; $r = (string)lg_rd("$LG/klic.php"); $k = trim($r); return strlen($k) >= 24 ? $k : null; }
function lg_game_end($S, $slot) { return LG_E0 + $S * LG_SEAS * LG_SLOT + $slot * LG_SLOT + LG_SLOT; }

/* kontrola vnitřní shody digestu: součet gólů, průběh skóre, délka seznamů */
function lg_validate($d, $S, $slot) {
  if (!is_array($d) || ($d['v'] ?? 0) !== 1) return 'neznámý formát';
  if ((int)($d['S'] ?? -1) !== $S || (int)($d['slot'] ?? -1) !== $slot) return 'sezóna nebo slot nesouhlasí';
  if (empty($d['ok'])) return 'záznam nesouhlasí s počtem gólů';
  if (!isset($d['hash']) || !preg_match('/^[0-9a-f]{1,8}$/', (string)$d['hash'])) return 'chybí otisk';
  $reg = $d['reg'] ?? null; $goals = $d['goals'] ?? null;
  if (!is_array($reg) || count($reg) !== 2 || !is_array($goals)) return 'chybí skóre nebo góly';
  if ($reg[0] + $reg[1] !== count($goals) || $reg[0] < 0 || $reg[1] < 0 || count($goals) > 40) return 'počet gólů neodpovídá skóre';
  $c = [0, 0];
  foreach ($goals as $g) { $s = (int)($g['s'] ?? -1); if ($s !== 0 && $s !== 1) return 'neplatná strana gólu'; $c[$s]++;
    if (($g['sc'][0] ?? -1) !== $c[0] || ($g['sc'][1] ?? -1) !== $c[1]) return 'průběh skóre nesouhlasí';
    if (isset($g['a']) && count($g['a']) > 2) return 'více než dvě asistence'; }
  $late = !empty($d['ot']) || !empty($d['soF']);
  if (!empty($d['soF']) && !empty($d['ot'])) return 'nájezdy a prodloužení zároveň';
  $gh = (int)$d['gh']; $ga = (int)$d['ga'];
  if ($late && abs($gh - $ga) !== 1) return 'rozhodnutí po prodloužení musí být o jeden gól';
  if (!$late && $reg[0] === $reg[1]) return 'remíza bez prodloužení';
  if (!$late && ($gh !== $reg[0] || $ga !== $reg[1])) return 'výsledek neodpovídá gólům';
  return null;
}
