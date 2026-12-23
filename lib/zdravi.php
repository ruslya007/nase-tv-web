<?php
/* Naše TV – stav kanálů pro záložku „Vysílání teď“. Rozhoduje DOKONČENÝ běh autopilota, ne jeho spuštění.
   Barva: ok (zelená) | pozor (žlutá) | chyba (červená) | vypnuto. */
function zd_pred($t, $now) { if (!$t) return 'nikdy'; $m = (int)round(max(0, $now - $t) / 60); return $m < 1 ? 'právě teď' : ($m < 60 ? "před $m min" : ($m < 2880 ? 'před ' . (int)round($m / 60) . ' h' : 'před ' . (int)round($m / 1440) . ' dny')); }
/* $c = nastavení autopilota, $nej = čas poslední vydané zprávy, $verejne = kolik jich smí ven, $F = fronta výstrah */
function zd_stav($c, $nej, $verejne, $F, $now) { $hod = max(1, (float)($c['every_h'] ?? 2)); $hot = (int)($c['last']['kdy'] ?? 0); $spu = (int)($c['last_run'] ?? 0); $stari = $now - $hot;
  if (empty($c['enabled'])) $a = ['vypnuto', 'Autopilot je vypnutý. Nové zprávy nepřibývají.'];
  elseif ($spu > $hot + 5 && $now - $spu > 180) $a = ['chyba', 'Poslední běh autopilota nedoběhl. Klepněte na „Načíst nové zprávy“.'];
  elseif ($stari > ($hod + 4) * 3600) $a = ['chyba', 'Nové zprávy se dlouho nenačítaly. Klepněte na „Načíst nové zprávy“.'];
  elseif ($stari > ($hod + 0.5) * 3600) $a = ['pozor', 'Zprávy čekají na načtení. Spustí se samy, až někdo otevře web.'];
  elseif ($verejne < 10) $a = ['pozor', 'Ve vysílání je málo zpráv, budou se opakovat.'];
  else $a = ['ok', 'Vše běží.'];
  $sest = (int)($F['sestaveno'] ?? 0); $chmu = (int)($F['stav']['chmu'] ?? 0); $vy = 0; foreach ($F['polozky'] ?? [] as $p) if ($p['druh'] === 'vystraha' && (!$p['do'] || $p['do'] > $now)) $vy++;
  $svet = min((int)($F['stav']['usgs'] ?? 0), (int)($F['stav']['gdacs'] ?? 0));
  if (!$sest || $now - $sest > 900) $p = ['pozor', 'Výstrahy teď nikdo neobnovuje. Obnoví se, jakmile někde poběží panel.'];
  elseif ($now - $chmu > 1800) $p = ['chyba', 'Výstrahy ČHMÚ se nedaří načíst.'];
  elseif ($now - $svet > 3 * 3600) $p = ['pozor', 'Výstrahy ČHMÚ jsou v pořádku, události ze světa se nedaří načíst.'];
  else $p = ['ok', $vy ? ($vy === 1 ? 'Platí jedna výstraha ČHMÚ.' : "Platných výstrah ČHMÚ: $vy.") : 'Žádná výstraha ČHMÚ teď neplatí.'];
  return [['id' => 'tv', 'nazev' => 'Naše TV', 'adresa' => '/', 'stav' => $a[0], 'veta' => $a[1], 'cas' => 'Poslední načtení ' . zd_pred($hot, $now) . ', nejnovější zpráva ' . zd_pred($nej, $now) . ', ve vysílání ' . $verejne . '.'],
    ['id' => 'panel', 'nazev' => 'Panel výstrah', 'adresa' => '/panel/', 'stav' => $p[0], 'veta' => $p[1], 'cas' => 'ČHMÚ ověřeno ' . zd_pred($chmu, $now) . '.'],
    ['id' => 'senior', 'nazev' => 'Senior TV', 'adresa' => '/senior/', 'stav' => 'ok', 'veta' => 'Má vlastní obsah, běží i bez nových zpráv.', 'cas' => $p[0] === 'ok' ? 'Pruh s výstrahami je čerstvý.' : 'Pruh s výstrahami se obnoví, až pořad někde poběží.']]; }
