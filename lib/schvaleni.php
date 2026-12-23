<?php
/* Naše TV – ZPRÁVY KE SCHVÁLENÍ (2.83): pořadí, důvody a vrácení posledního rozhodnutí. Obrazovka: Studio → Ke schválení. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) { http_response_code(404); exit; }
const SC_CERSTVE = 172800;   /* starší zprávy se už nenabízejí: po schválení by šly ven jako nové */
const SC_ZPET = 3600;        /* rozhodnutí jde vzít zpět hodinu, nejvýš 20 posledních */
/* důležitost: varování, úřad, kolik vydavatelů událost potvrzuje, rubrika; stáří mírně ubírá */
function sc_dulezitost($p, $ted) {
  $x = $p['x']; $n = count(array_filter(array_map('trim', explode(',', (string)($x['src'] ?? ''))))); $b = min(4, $n) * 3; $proc = [];
  if (($x['p'] ?? '') === 'varovani') { $b += 5; $proc[] = 'varování'; }
  if (($x['prepis']['trida'] ?? '') === 'urad') { $b += 3; $proc[] = 'zpráva úřadu'; }
  $proc[] = $n >= 5 ? "píše o tom $n zdrojů" : ($n > 1 ? "píší o tom $n zdroje" : 'má ji jen jeden zdroj');
  $b += ['bezpecnost' => 3, 'zdravi' => 3, 'domaci' => 2, 'zahranici' => 2, 'ekonomika' => 2, 'region' => 1][$x['c'] ?? ''] ?? 0;
  return [$b - max(0, $ted - (int)$p['ts']) / 43200, implode(', ', $proc)]; }
function sc_seznam($pend, $ted) {
  $L = []; $stare = 0;
  foreach ($pend['items'] as $p) {
    if ($ted - (int)$p['ts'] >= SC_CERSTVE) { $stare++; continue; }
    [$b, $proc] = sc_dulezitost($p, $ted); $v = px_vydej($p['x']);
    $L[] = ['b' => $b, 'id' => $p['id'], 'ts' => (int)$p['ts'], 'vyd' => (int)($p['x']['ts'] ?? $p['ts']), 'why' => array_values(array_filter(array_map('trim', explode(',', (string)$p['why'])))), 'proc' => $proc,
      'title' => $v['title'], 'text' => $v['text'], 'jen_titulek' => !empty($v['jen_odkaz']), 'puvodni' => !empty($v['jen_odkaz']) ? (string)$p['x']['text'] : '',
      'src' => (string)$p['x']['src'], 'url' => preg_match('~^https?://~i', (string)($p['x']['url'] ?? '')) ? $p['x']['url'] : '']; }
  usort($L, function ($a, $b) { return ($b['b'] <=> $a['b']) ?: ($b['ts'] <=> $a['ts']); });
  $z = sc_zpet_platne($pend, $ted); $k = end($z);
  return ['zpravy' => $L, 'stare' => $stare, 'zpet' => $k ? ['title' => $k['p']['x']['title'], 'ok' => $k['ok']] : null]; }
function sc_zpet_platne($pend, $ted) { return array_values(array_filter($pend['zpet'] ?? [], function ($z) use ($ted) { return $ted - (int)$z['ts'] < SC_ZPET; })); }
/* zapamatovat rozhodnutí, aby šlo vrátit */
function sc_zapamatuj(&$pend, $p, $ok, $ted) { $z = sc_zpet_platne($pend, $ted); $z[] = ['p' => $p, 'ok' => (bool)$ok, 'ts' => $ted]; $pend['zpet'] = array_slice($z, -20); }
/* vrátí poslední rozhodnutí: zpráva zmizí z vysílání a znovu čeká */
function sc_vrat(&$idx, &$pend, $ted) { $z = sc_zpet_platne($pend, $ted); $k = array_pop($z); $pend['zpet'] = $z; if (!$k) return null;
  $id = $k['p']['id']; if ($k['ok']) unset($idx['items'][$id]); $pend['items'][$id] = $k['p']; return $id; }
function sc_vyrad_stare(&$pend, $ted) { $n = 0; foreach ($pend['items'] as $id => $p) if ($ted - (int)$p['ts'] >= SC_CERSTVE) { unset($pend['items'][$id]); $n++; } return $n; }
