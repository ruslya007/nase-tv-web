<?php
/* Zkouška kontroly přepisu a čtení stránek bez RSS: php tools/test_prepis.php */
error_reporting(E_ALL & ~E_DEPRECATED); set_error_handler(function ($n, $m, $f, $l) { if (error_reporting() & $n) { echo "CHYBA $m $f:$l\n"; exit(1); } });
$T = sys_get_temp_dir() . '/ntv-prepis-' . getmypid(); mkdir("$T/lib", 0777, true); mkdir("$T/data", 0777, true);
foreach (glob(__DIR__ . '/../lib/*') as $f) copy($f, "$T/lib/" . basename($f));
$_SERVER['SCRIPT_FILENAME'] = __FILE__; require "$T/lib/feeds.php"; require "$T/lib/vstore.php"; require "$T/lib/prepis.php";
$n = 0; function je($ok, $co) { global $n; if (!$ok) { echo "NEPROŠLO: $co\n"; exit(1); } $n++; }
$P = ['lang' => 'cs', 'src' => 'ČTK', 'firma' => '', 'title' => 'Křetínského EPH koupil německého producenta ropy a plynu Neptune Energy',
  'text' => 'Energetický a průmyslový holding miliardáře Daniela Křetínského koupil německou společnost Neptune Energy za 1,2 miliardy eur. Transakci musí ještě schválit úřady, uvedla firma v pondělí.'];
$dobry = ['EPH získává německou těžařskou firmu Neptune Energy', 'Daniel Křetínský rozšiřuje svůj holding o firmu z Německa, která těží ropu a plyn. Za Neptune Energy zaplatí 1,2 miliardy eur. Obchod zatím čeká na souhlas úřadů.'];
je(px_zkontroluj($P, ...$dobry) === [], 'dobrý přepis: ' . implode('; ', px_zkontroluj($P, ...$dobry)));
$ma = function ($t, $x, $co, $p = null) use ($P) { $e = implode('; ', px_zkontroluj($p ?? $P, $t, $x)); je(strpos($e, $co) !== false, "$co ← $e"); };
$ma($P['title'], $dobry[1], 'nadpis je skoro'); $ma($dobry[0], $P['text'], 'opsáno');
$ma($dobry[0], str_replace('1,2', '1,5', $dobry[1]), 'číslo'); $ma($dobry[0], $dobry[1] . ' Souhlasí s tím ministr Novotný.', 'jméno');
$ma($dobry[0], $dobry[1] . ' „Jsme velmi spokojeni s obchodem,“ řekl.', 'citace'); $ma($dobry[0], 'Firma koupila jinou.', 'krátký');
$A = ['lang' => 'en', 'src' => 'BMW', 'firma' => 'BMW', 'title' => 'BMW Group produces its two-millionth all-electric vehicle', 'text' => 'The BMW Group has built its two-millionth electric vehicle at Plant Dingolfing in Germany. The company sold 442,000 electric cars last year.'];
$ce = ['BMW vyrobilo dvoumiliontý elektromobil', 'Automobilka BMW uvádí, že v závodě Dingolfing v Německu sestavila dvoumiliontý elektromobil. Loni prodala 442 000 elektrických aut.'];
je(px_zkontroluj($A, ...$ce) === [], 'překlad: ' . implode('; ', px_zkontroluj($A, ...$ce))); $ma('Automobilka slaví výrobu elektromobilů', 'Automobilka uvádí, že sestavila další velký počet elektrických aut v závodě v Německu.', 'sdělení firmy', $A);
/* rozhodování: co přepsat, co jen odkázat, co nechat */
$M = ['owner' => 'soukromé / ostatní', 'cat' => 'zpravy-cr']; $Ur = ['owner' => 'úřad / instituce', 'cat' => 'urady'];
$roz = function ($sid, $r, $k, $t, $x = 'Text zprávy.', $l = 'https://a.cz/1', $cit = false, $ur = false) { return px_rozhodni($sid, $r, $k, $ur, $t, $x, $l, $cit)['uziti']; };
je($roz('novinky', $M, 2, 'Vláda schválila rozpočet') === 'prepis', 'dva vydavatelé → přepis'); je($roz('novinky', $M, 1, 'Vláda schválila rozpočet') === 'odkaz', 'jeden vydavatel → odkaz');
je($roz('novinky', $M, 1, 'Vláda schválila rozpočet', 'x y', 'https://a.cz/1', false, true) === 'prepis', 'potvrzeno úřadem → přepis');
je($roz('novinky', $M, 3, 'Komentář: Rozpočet je omyl') === 'odkaz' && $roz('novinky', $M, 3, 'Jak to vidí ministr', 'x', 'https://a.cz/rozhovor/ministr') === 'odkaz', 'komentář a rozhovor → odkaz');
je($roz('novinky', $M, 3, 'Při nehodě zemřel řidič', 'x', 'https://a.cz/1', true) === 'odkaz', 'citlivé AI nepřepisuje'); je($roz('seznamzpravy', $M, 4, 'Vláda schválila rozpočet') === 'odkaz', 'výjimka zdroje');
je($roz('mzd', $Ur, 1, 'Nový portál') === 'prepis' && $roz('mzd', $Ur, 1, 'Epidemie', 'x', 'https://a.cz/1', true) === 'doslova' && $roz('chmu-cap', $Ur, 1, 'Výstraha') === 'doslova', 'úřady a výstrahy');
je($roz('novinky', $M, 5, 'Horoskop na úterý') === 'nepouzivat', 'horoskop ne'); je($roz('skoda-auto', ['cat' => 'firmy', 'owner' => 'firma'], 1, 'Nový vůz') === 'prepis', 'firma jen přepsaná');
/* stavy, viditelnost a vydané znění */
$ted = time(); $I = function ($s, $k = []) use ($ted) { return ['id' => 'a', 'ts' => $ted, 'title' => 'Titulek', 'text' => 'Opsaný text.', 'src' => 'Novinky.cz, iDNES.cz', 'url' => 'https://a.cz', 'auto' => 1, 'prepis' => $k + ['stav' => $s, 'uziti' => 'prepis', 'trida' => 'media']]; };
$ziva = ['prepis' => ['kdy' => $ted]]; $mrtva = ['prepis' => ['kdy' => $ted - 90000]];
je(px_ven($I('ceka'), $mrtva, 'auto') && !px_ven($I('ceka'), $ziva, 'auto') && px_ven($I('hotovo'), $ziva, 'prisne') && px_ven($I('nejde'), $ziva, 'auto'), 'viditelnost auto');
je(!px_ven($I('ceka'), $mrtva, 'prisne') && px_ven($I('', ['uziti' => 'odkaz']), $mrtva, 'prisne') && !px_ven($I('ceka', ['jen' => 1, 'trida' => 'firma']), $mrtva, 'auto'), 'viditelnost přísně a firmy');
foreach ([$I('ceka'), $I('nejde'), $I('', ['uziti' => 'odkaz']), array_diff_key($I('ceka'), ['prepis' => 1])] as $q) je(strpos(px_vydej($q)['text'], 'Opsaný') === false && strpos(px_vydej($q)['text'], 'Novinky.cz') !== false, 'text média nejde ven opsaný');
je(px_vydej($I('hotovo'))['text'] === 'Opsaný text.' && px_vydej($I('ceka', ['trida' => 'urad']))['text'] === 'Opsaný text.', 'přepsané a úřední celé'); je(px_vydej(['title' => 'a', 'text' => 'Vlastní', 'src' => 'redakce', 'url' => ''])['text'] === 'Vlastní', 'vlastní zpráva redakce');
$ma($dobry[0], $dobry[1] . str_repeat(' Obchod zatím čeká na souhlas.', 9), 'nejvýš 60 slov', ['trida' => 'media'] + $P);
/* uložení */
[$id, $it] = vs_item(['title' => $P['title'], 'text' => $P['text'], 'src' => 'ČTK', 'url' => 'https://a.cz/1', 'host' => 'tereza', 'c' => 'ekonomika', 'auto' => 1, 'prepis' => ['stav' => 'ceka', 'uziti' => 'prepis', 'trida' => 'media']]);
[$ie, $en] = vs_item(['title' => $A['title'], 'text' => $A['text'], 'src' => 'BMW', 'url' => 'https://a.cz/2', 'host' => 'ondrej', 'c' => 'ekonomika', 'auto' => 1, 'prepis' => ['stav' => 'ceka', 'uziti' => 'prepis', 'trida' => 'firma', 'jen' => 1, 'puv' => $A]]);
vs_locked(function (&$x, &$p) use ($id, $it, $ie, $en) { $x['items'] = [$id => $it, $ie => $en]; });
$u = px_ukoly(vs_json("$VS/index.json.php", [])); je(count($u) === 2 && $u[1]['firma'] . $u[0]['firma'] === 'BMW', 'úkoly');
$r = px_uloz($id, ['title' => $P['title'], 'text' => $P['text']]); je(!$r['ok'] && $r['duvody'], 'opsané se neuloží');
$r = px_uloz($id, ['title' => $dobry[0], 'text' => $dobry[1], 'model' => 'm']); je($r['ok'], 'uložení');
$r = px_uloz($ie, ['title' => $ce[0], 'text' => $ce[1]]); je($r['ok'], 'uložení překladu');
$x = vs_json("$VS/index.json.php", []); je($x['items'][$id]['title'] === $dobry[0] && $x['items'][$id]['prepis']['puv']['title'] === $P['title'], 'původní znění zůstává na serveru');
je(!empty($x['items'][$ie]['mt']), 'překlad označen'); je(px_ukoly($x) === [] && px_prehled($x)['hotovo'] === 2, 'hotovo');
/* ruční zveřejnění opsaného textu ze Studia */
@mkdir("$T/data/channels", 0777, true); $c = ['title' => $P['title'], 'link' => 'https://a.cz/x?a=1&b=2', 'desc' => $P['text'], 'main' => 'novinky', 'srcs' => ['novinky'], 'last' => time(), 'lang' => 'cs'];
wr("$T/data/channels/hlavni.xml.php", channel_xml('hlavni', $CHANNELS['hlavni'], [$c], function () { return 2; }, function () { return 0; }));
$q = px_ze_studia($c['link'], $P['title'], $P['text']); je($q && $q['uziti'] === 'prepis' && $q['stav'] === 'ceka', 'Studio: opsaný text'); je(px_ze_studia($c['link'], $dobry[0], $dobry[1]) === null, 'Studio: vlastní text redakce');
/* stránka bez RSS */
$html = function ($a) { $s = '<html><body><nav><a href="/">Úvodní stránka krajského úřadu kraje</a><a href="/kontakty">Kontakty na odbory krajského úřadu</a></nav>'; foreach ($a as $k => $t) $s .= "<a href=\"/aktuality/$k\"><h3>$t</h3></a>"; return $s . '</body></html>'; };
$m = []; $z = ['clanek-1' => 'Kraj opraví letos dvacet kilometrů silnic', 'clanek-2' => 'Nemocnice dostane nový přístroj na vyšetření', 'clanek-3' => 'Hejtman ocenil dobrovolné hasiče z regionu', 'c4' => 'Krátké'];
$xml = web_na_rss($html($z), 'https://neexistuje.invalid/aktuality', $m); je(parse_items($xml) === [] && count($m['videno']) === 3, 'první načtení nic nehlásí');
$z['clanek-5'] = 'Kraj vyhlašuje dotace pro sportovní kluby'; $xml = web_na_rss($html($z), 'https://neexistuje.invalid/aktuality', $m); $p = parse_items($xml);
je(count($p) === 1 && $p[0]['title'] === $z['clanek-5'] && $p[0]['link'] === 'https://neexistuje.invalid/aktuality/clanek-5', 'nová aktualita');
je(web_popis('<html><head><meta name="description" content="' . str_repeat('Kraj rozdělí peníze sportovcům. ', 4) . '"></head></html>') !== '', 'popis');
je(isset($REG['mzd'], $REG['openai'], $REG['kraj-lbc'], $CHANNELS['urady'], $CHANNELS['firmy']) && count(array_unique(array_column($REG, 'url'))) >= count($REG) - 1, 'registr');
exec('rm -rf ' . escapeshellarg($T)); echo "Přepis a zdroje v pořádku ($n kontrol)\n";
