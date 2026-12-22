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
/* hledání aktualit na webu úřadu: vlastní malé weby na portech 8961–8966 */
$W = "$T/weby"; mkdir($W); $cl = ''; foreach (['Kraj opraví letos dvacet kilometrů silnic', 'Nemocnice dostane nový přístroj na vyšetření', 'Hejtman ocenil dobrovolné hasiče z regionu', 'Nová školka otevře v září sto míst', 'Město vysadí v parku padesát stromů'] as $i => $t) $cl .= "<a href=\"/aktuality/zprava-$i\"><span>21. 12. 2026</span><h3>$t</h3> Číst více</a>";
$rss = '<rss version="2.0"><channel><title>a</title><item><title>První zpráva města</title><link>http://127.0.0.1/1</link><pubDate>' . date(DATE_RSS) . '</pubDate></item><item><title>Druhá zpráva města</title><link>http://127.0.0.1/2</link><pubDate>' . date(DATE_RSS) . '</pubDate></item></channel></rss>';
file_put_contents("$W/r.php", '<?php $u=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH);$p=(int)$_SERVER["SERVER_PORT"];$rob=[8963=>"User-agent: *\nDisallow: /",8966=>"User-agent: *\nDisallow: /aktuality\n\nUser-agent: NaseTV-FeedBot\nAllow: /"];
if($u==="/robots.txt"){if(isset($rob[$p])){header("Content-Type: text/plain");echo $rob[$p];}else http_response_code(404);exit;}
$cl=' . var_export($cl, true) . ';$n="<title>Město Lipov</title><a href=\"/kontakty\">Kontakty</a><a href=\"/aktuality\">Aktuality</a>";
if($p===8961&&$u==="/rss.xml"){header("Content-Type: application/rss+xml");echo ' . var_export($rss, true) . ';exit;}
if($p===8961){echo "<link rel=\"alternate\" type=\"application/rss+xml\" href=\"/rss.xml\">$n";exit;}
if($p===8964){echo "<title>Prodej domén</title>$cl";exit;}if($p===8965){echo "<title>Lipov</title>$cl";exit;}
if($u==="/aktuality/zprava-7"){echo "<title>x</title><script type=\"application/ld+json\">{\"datePublished\":\"2024-05-01\"}</script><p>Starý článek</p>";exit;}
echo $u==="/aktuality"?"$n$cl".(is_file(__DIR__."/stara")?"<a href=\"/aktuality/zprava-7\">Vzpomínka na loňské oslavy výročí města</a>":"").(is_file(__DIR__."/nova")?"<a href=\"/aktuality/zprava-9\">Lipov otevřel nový most přes řeku</a>":""):$n;');
$pr = []; foreach (range(8961, 8966) as $po) $pr[] = proc_open([PHP_BINARY, '-S', "127.0.0.1:$po", "$W/r.php"], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $rury); usleep(900000);
$hl = function ($po, $kl = 'lipov') { $ch = ''; $r = najdi_aktuality("http://127.0.0.1:$po/", $kl, $ch); return $r ? $r['typ'] . ' ' . parse_url($r['url'], PHP_URL_PATH) : $ch; };
je($hl(8961) === 'rss /rss.xml', 'RSS z hlavičky'); je($hl(8962) === 'web /aktuality', 'stránka aktualit'); je(strpos($hl(8963), 'robots.txt') !== false, 'zákaz v robots.txt');
je(strpos($hl(8964), 'jiný web') !== false, 'cizí web'); je($hl(8965) === 'web /', 'aktuality na úvodní stránce'); je($hl(8966) === 'web /aktuality', 'výjimka pro našeho robota');
$REG['zk'] = ['name' => 'Lipov', 'pub' => 'Lipov', 'url' => 'http://127.0.0.1:8962/', 'typ' => 'auto', 'klic' => 'lipov', 'cat' => 'urady', 'region' => 'Zlínský kraj', 'lang' => 'cs', 'trust' => 3, 'owner' => 'úřad / instituce', 'every' => 60];
@mkdir("$DATA/feedcache", 0777, true); $o = fetch_one('zk'); je($o['ok'] && parse_items($o['xml']) === [], 'první načtení'); touch("$W/nova"); $o = fetch_one('zk', true); $p = parse_items($o['xml']);
je(count($p) === 1 && $p[0]['title'] === 'Lipov otevřel nový most přes řeku', 'nová zpráva města'); je(array_values(json_decode(rd("$DATA/feedcache/zk.meta.php"), true)['videno'])[1]['t'] === 'Kraj opraví letos dvacet kilometrů silnic', 'titulek bez data a „číst více“');
$REG['zk2'] = ['url' => 'http://127.0.0.1:8963/'] + $REG['zk']; je(strpos(fetch_one('zk2')['error'], 'robots') !== false && strpos(fetch_one('zk2')['error'], 'další pokus') !== false, 'zakázaný web se nečte');
/* 2.72 aktivita webu: tvary dat opsané z webů skutečných firem, spící zdroj, článek vytažený z archivu */
$mn = ''; foreach (['Odbor školství mládeže a tělovýchovy', 'Usnesení z jednání výborů zastupitelstva', 'Komise pro kulturu a památkovou péči', 'Metodiky a informace pro obce kraje'] as $i => $t) $mn .= "<li><a href=\"/urad/odbor-$i\">$t</a></li>";
$nv = ''; foreach (['Kraj opraví letos dvacet kilometrů silnic', 'Nemocnice dostane nový přístroj na vyšetření', 'Hejtman ocenil dobrovolné hasiče z regionu', 'Nová školka otevře v září sto míst', 'Město vysadí v parku padesát stromů'] as $i => $t) $nv .= "<div><a href=\"/novinky/zprava-$i\"><span>$t</span> <span>$t</span></a></div>";
$ov = web_odkazy("<html><body><div class=\"main-menu\"><ul>$mn</ul></div><div><a href=\"/hejtman\">Životopis pana hejtmana Jana Nováka</a>$nv</div></body></html>", 'https://kraj.cz/novinky'); je(count($ov) === 5 && reset($ov) === 'Kraj opraví letos dvacet kilometrů silnic', 'menu a zdvojený titulek: ' . reset($ov));
je(count(web_odkazy("<html><body><nav>$mn</nav></body></html>", 'https://kraj.cz/')) === 4, 'web jen s menu'); je(web_jednou('Kraj realizuje opravy silnic s koordinací staveb kanalizací Kraj realizuje opravy silnic s koordinací staveb kanali...') === 'Kraj realizuje opravy silnic s koordinací staveb kanalizací' && web_jednou('Praha a Praha 6 opraví silnici') === 'Praha a Praha 6 opraví silnici', 'zdvojený zkrácený titulek');
$den = function ($s) { $x = web_data($s); return $x ? gmdate('Y-m-d', $x[0]) : ''; }; $r0 = (int)gmdate('Y') - 1;
foreach (["<b>středa 16. listopadu $r0</b>" => "$r0-11-16", "18. 12. $r0" => "$r0-12-18", "17/12/$r0" => "$r0-12-17", "<i>24 lis $r0</i>" => "$r0-11-24", "DECEMBER 11, $r0" => "$r0-12-11", "7 Oct $r0" => "$r0-10-07", "$r0/09/24" => "$r0-09-24", "Vytvořeno: 31. srpen $r0" => "$r0-08-31", "11.06. $r0" => "$r0-06-11", "5. červenec $r0" => "$r0-07-05", "5. června $r0" => "$r0-06-05", '<time datetime="' . $r0 . '-03-04T08:00">včera</time>' => "$r0-03-04", "Dnes je úterý 22. 12. $r0" => '', "úterý 22. prosince $r0, svátek má Šimon" => '', '<script>var d="1. 2. ' . $r0 . '"</script>' => '', 'Akce 1. 1. ' . ($r0 + 3) => ''] as $vst => $ma) je($den($vst) === $ma, "datum: $vst → " . $den($vst));
$REG['zf'] = ['cat' => 'firmy', 'typ' => 'auto', 'every' => 240, 'region' => 'Liberecký kraj'] + $REG['zk']; $dn = 86400; $t0 = time(); $st = function ($a) { return zdroj_stav('zf', ['akt' => $a + ['od' => time()]])[0]; };
je($st(['n' => $t0 - 5 * $dn, 'r' => 8]) === 'zivy', 'živý web'); je($st(['n' => $t0 - 200 * $dn, 'r' => 8]) === 'spi', 'starý web spí'); je($st(['n' => $t0 - 5 * $dn, 'r' => 1]) === 'spi', 'jediná novinka za rok nestačí'); je($st([]) === 'sleduje' && $st(['od' => $t0 - 100 * $dn]) === 'spi', 'web bez dat'); je($st(['n' => $t0 - 200 * $dn, 'r' => 8, 'nov' => $t0]) === 'zivy', 'probuzený web');
je(zdroj_every('zf', ['nalezeno' => 1, 'akt' => ['od' => $t0, 'n' => $t0 - 200 * $dn, 'r' => 8]]) === 10080 && zdroj_every('zf', ['nalezeno' => 1, 'akt' => ['od' => $t0, 'n' => $t0, 'r' => 8]]) === 240, 'spící web se čte jednou týdně');
je(zdroj_every('mzd', ['chyb' => 2]) === 60 && zdroj_every('idnes-zpravy', ['chyb' => 3]) === 30 && zdroj_every('idnes-zpravy', ['chyb' => 9]) === 360, 'opakovaně neodpovídající zdroj čeká déle');
$mk = json_decode(rd("$DATA/feedcache/zk.meta.php"), true); je(isset($mk['akt']['n']) && $mk['akt']['nov'] > $t0 - 60, 'aktivita se změří při čtení');
touch("$W/stara"); $o = fetch_one('zk', true); je(count(parse_items($o['xml'])) === 1, 'článek z archivu není novinka');
$mz = json_decode(rd("$DATA/feedcache/zk.meta.php"), true); $mz['hv'] = 1; $mz['nalezeno'] = ['typ' => 'web', 'url' => 'http://127.0.0.1:8964/', 'kdy' => time()]; wr("$DATA/feedcache/zk.meta.php", json_encode($mz)); fetch_one('zk'); $mz = json_decode(rd("$DATA/feedcache/zk.meta.php"), true); je($mz['nalezeno']['url'] === 'http://127.0.0.1:8962/aktuality' && $mz['hv'] === HLEDANI_VERZE && parse_items(rd("$DATA/feedcache/zk.xml.php")) === [], 'nová verze hledání začne znovu a nic starého nevydá');
foreach ($pr as $q) proc_terminate($q);
je(!robots_smi(robots_pravidla("User-agent: *\nDisallow: /*.pdf$\nDisallow: /admin\nAllow: /admin/verejne"), '/admin/x') && robots_smi(robots_pravidla("User-agent: *\nDisallow: /admin\nAllow: /admin/verejne"), '/admin/verejne/1') && !robots_smi(robots_pravidla("User-agent: *\nDisallow: /*.pdf$"), '/a/b.pdf'), 'pravidla robots');
$kraje = []; foreach ($REG as $id => $r) if (($r['druh'] ?? '') !== '') $kraje[$r['region']][$r['druh']] = 1; $kraje['Liberecký kraj']['kraj'] = isset($REG['kraj-lbc']);
je(count($kraje) === 14 && !array_filter($kraje, function ($k) { return empty($k['kraj']) || empty($k['mesto']); }), 'každý kraj má úřad i města'); je(!isset($REG['nestle']) && isset($CHANNELS['kraj-stc']), 'vypnutý zdroj a Středočeský kraj');
foreach ($CHANNELS as $k => $c) foreach ($c['regions'] ?? [] as $rg) $maKanal[$rg] = 1; je(!array_diff(array_keys($kraje), array_keys($maKanal)), 'každý kraj má kanál');
/* 2.73 statistiky: skutečné titulky ČSÚ z prosince 2026 */
foreach ([['Indexy cen výrobců - listopad 2026', 'Ceny průmyslových výrobců v listopadu vzrostly meziročně o 4,7 %', 0], ['Průmysl - říjen 2026', 'Průmyslová produkce v říjnu meziročně vzrostla', 0], ['Živočišná výroba - 3. čtvrtletí 2026', 'Výroba vepřového a drůbežího klesla, hovězího se vyrobilo více', 0],
  ['Pohyb obyvatelstva - 1. – 3. čtvrtletí 2026', 'Přirozený úbytek obyvatel se letos dále prohlubuje', 1], ['Spotřeba potravin v Česku dosáhla v roce 2025 historického maxima', 'Celková spotřeba potravin dosáhla 834 kg na obyvatele.', 1], ['Firmy vynaložily na výzkum téměř čtyřikrát více než před deseti lety', 'Podniky v Česku vynaložily 39 miliard korun.', 1],
  ['Vyšla Statistická ročenka 2026, letos naposledy v tištěné podobě', 'Letošní ročenka prošla výraznou obsahovou změnou.', 0], ['Stavebnictví - říjen 2026', 'Počet zahájených bytů klesl o 23 %', 1], ['V Česku žije přes 1,13 milionu cizinců', 'Jejich podíl se tak zvýšil na 10,4 %.', 0]] as [$ti, $tx, $ma]) je((px_stat($ti, $tx) !== '') === (bool)$ma, "statistika: $ti → " . px_stat($ti, $tx));
je(px_stat_uprav('Pohyb obyvatelstva - 1. – 3. čtvrtletí 2026', 'Přirozený úbytek obyvatel se letos dále prohlubuje')[0] === 'Přirozený úbytek obyvatel se letos dále prohlubuje', 'zjištění jako titulek: ' . px_stat_uprav('Pohyb obyvatelstva - 1. – 3. čtvrtletí 2026', 'Přirozený úbytek obyvatel se letos dále prohlubuje')[0]);
$ux = px_stat_uprav('AI používají tři čtvrtiny velkých firem', 'Podíl se meziročně zdvojnásobil. V roce 2026 šlo o 75 % velkých, 50 % středních a 30 % malých firem z 1 200 dotázaných. Dalších 12 % ji zvažuje a 7 % odmítá.')[1]; je(count(px_cisla($ux)) <= 5 && strpos($ux, 'zdvojnásobil') !== false, 'méně čísel');
je(!px_ven(['src' => 'Český statistický úřad', 'auto' => 1, 'title' => '09. 11. 2026 Cestovní ruch - 3. čtvrtletí 2026', 'text' => 'Hlavní turistická sezóna byla úspěšná', 'url' => 'https://csu.gov.cz/x'], []) && $roz('csu', $REG['csu'], 1, 'Průmysl - říjen 2026', 'Průmyslová produkce v říjnu meziročně vzrostla') === 'nepouzivat', 'staré a nudné statistiky neprojdou');
$pi = parse_items('<rss version="2.0"><channel><item><title>16. 12. 2026 Indexy cen výrobců - listopad 2026</title><link>https://a.cz/1</link></item></channel></rss>'); je($pi[0]['title'] === 'Indexy cen výrobců - listopad 2026' && date('Y-m-d', $pi[0]['ts']) === '2026-12-16', 'datum z titulku');
je(!kw_hit(' Confident in victory, bona fides ', $KW['sachy']) && kw_hit(' Kongres FIDE rozhodl ', $KW['sachy']), 'šachy nejsou confident');
/* 2.73 druh zdroje: Zprávy dne jen z médií */
$dr = function ($trida, $src = 'ČTK', $x = [], $auto = 1) { return px_druh(['auto' => $auto, 'src' => $src, 'title' => 'T', 'text' => '', 'prepis' => ['trida' => $trida] + $x]); };
je($dr('media') === 'media' && $dr('urad', 'Úřad práce ČR') === 'urad' && $dr('firma', 'Crytur') === 'firma' && $dr('urad', 'Český statistický úřad') === 'stat' && $dr('media', 'x', [], 0) === 'redakce', 'druh zdroje');
je($dr('urad', 'Ministerstvo zdravotnictví ČR', ['media' => 1]) === 'media' && px_druh(['auto' => 1, 'src' => 'Ministerstvo životního prostředí ČR', 'title' => 'T', 'text' => '']) === 'urad' && px_druh(['auto' => 1, 'src' => 'iDNES.cz', 'title' => 'T', 'text' => '']) === 'media', 'úřad potvrzený médiem a starší zprávy');
[, $vi] = vs_item(['title' => 'Stará zpráva', 'text' => 'Text.', 'ts' => time() - 5 * 86400, 'auto' => 1]); je($vi['ts'] > time() - 60 && $vi['vyd'] < time() - 4 * 86400, 'čas vydání se nepřepíše časem vložení');
je(px_zbyva(0, 0, 60, 12) === 5 && px_zbyva(0, 750, 60, 12) === 12 && px_zbyva(36, 740, 60, 12) === 0 && px_zbyva(36, 1200, 60, 12) === 12 && px_zbyva(60, 1439, 60, 12) === 0, 'denní strop se uvolňuje během dne');
/* 2.75 Sindre a Zuzana: zpráva podle tématu */
$KO = dirname(__DIR__); require_once "$KO/api/moderatori.php"; $mz = function ($t, $h = 'marek', $x = [], $c = 'sport') { return moderator_zpravy(['title' => $t, 'host' => $h, 'c' => $c] + $x); };
je($mz('Biatlonistky ovládly sprint v Le Grand-Bornand') === 'sindre' && $mz('České lyžařky bodovaly') === 'sindre' && $mz('Kvitová se vrací na tenisový kurt') === 'zuzana' && $mz('Cyklisté pojedou přes Alpy') === 'zuzana', 'sport podle tématu');
je($mz('Sparta otočila zápas s Plzní') === 'daniel' && $mz('Atlético Madrid vyhrálo') === 'daniel' && $mz('Hokejisté porazili Švédsko') === 'daniel' && $mz('Vodní slalom: Češi berou zlato') === 'zuzana', 'fotbal a hokej zůstávají Danielovi');
je($mz('Biatlon: sprint žen', 'marek', ['audio' => ['v' => 1]]) === 'marek' && $mz('Biatlon: sprint žen', 'tereza') === 'tereza' && $mz('Biatlon a zdraví', 'vera', [], 'zdravi') === 'lucie', 'hotový hlas, volba majitele a jiné rubriky beze změny');
foreach (['sindre', 'zuzana'] as $q) { $x = array_values(array_filter(moderatori(), function ($y) use ($q) { return $y['id'] === $q; }))[0] ?? []; je(is_file("$KO/assets/" . ($x['foto']['cut'] ?? '-')) && is_file("$KO/assets/" . ($x['foto']['depth'] ?? '-')), "obrázky $q"); }
je(in_array('zuzana', video_hosts(), true) && !in_array('sindre', video_hosts(), true), 'video umí jen kdo má hlas');
/* 2.73 V tento den */
require_once "$T/lib/vyroci_db.php"; $nd = 0; $nu = 0; for ($i = 0; $i < 366; $i++) { $x = vy_den(gmdate('m-d', gmmktime(12, 0, 0, 1, 1 + $i, 2024))); $nd += count($x) >= 2; $nu += count($x); } je($nd === 366 && $nu > 1300, "databáze: $nd dnů, $nu událostí");
$li = ''; for ($i = 0; $i < 25; $i++) $li .= '<li>' . (1500 + $i) . ' – zcela jiná událost číslo ' . $i . '</li>'; $wh = "<ul>$li<li>1808 – Ve Vídni měly premiéru Beethovenova 5. a 6. symfonie</li><li>1858 – Giacomo Puccini, italský skladatel († 29. listopadu 1924)[3]</li><li>1639 – Jean Racine, francouzský dramatik</li><li>1849 – Fjodor Michajlovič Dostojevskij byl omilostněn</li><li>1989 – V Rumunsku byl svržen Nicolae Ceaușescu</li></ul>";
$vo = vy_over('12-22', $wh); je(in_array('1808|' . mb_substr('zazněla ve Vídni na jednom dlouhém koncertě', 0, 25), $vo['ano'], true) && count($vo['ano']) >= 4 && count(vy_skryt('12-22')) === (count($vo['ano']) >= 5 ? count($vo['ne']) : 0) && $vo['ne'], 'ověření dne: ' . json_encode($vo['ne'], JSON_UNESCAPED_UNICODE)); je(vy_osoba('se narodil režisér Quentin Tarantino.') === 'Quentin Tarantino' && vy_osoba('se narodil J. R. R. Tolkien, autor Hobita a Pána prstenů.') === 'J. R. R. Tolkien' && vy_osoba('vznikl první blok bitcoinu.') === '', 'jméno osoby u narození');
$hes = function ($u) { return strpos($u, 'Tarantino') ? '<p><b>Quentin Tarantino</b> (*&nbsp;27.&nbsp;března 1963, Knoxville)</p>' : (strpos($u, 'Henry') ? '<p>O. Henry (* 1. března 1862)</p>' : ''); };
$vt = vy_over('03-27', "<ul>$li</ul>", $hes); je(in_array('1963|' . mb_substr('se narodil režisér Quentin Tarantino', 0, 25), $vt['ano'], true) && !$vt['spatne'] && count(vy_over('09-11', "<ul>$li</ul>", $hes)['spatne']) === 1 && count(vy_skryt('09-11')) === 1, 'narození podle hesla osoby: ' . json_encode([$vt['ano'], $vt['ne'], $vt['spatne']], JSON_UNESCAPED_UNICODE));
je(vy_over('12-23', '<p>chyba</p>')['chyba'] !== '' && vy_skryt('12-23') === [], 'nečitelná stránka nic neskryje');
$Fi = $REG['lbk-crytur'];
foreach (['Výzkum s technologií CRYTUR uspěl v mezinárodní soutěži' => 'prepis', 'Vánoční otevírací doba prodejen' => 'nepouzivat', 'Black Friday s Leander: nakupování se slevou 30 %' => 'nepouzivat', 'Celozávodní dovolená 2026' => 'nepouzivat', 'Litovelský pivovar vstupuje do nové éry' => 'nepouzivat', 'Dcera zakladatele převzala rodinnou sklárnu' => 'prepis'] as $ti => $ma) je($roz('lbk-crytur', $Fi, 1, $ti) === $ma, "firma: $ti");
je(px_firma_body('Crytur otevřel novou halu', 'Stála 120 milionů korun a přinese 30 pracovních míst.') >= 2 && px_firma_body('Dcera zakladatele vypráví o porcelánu', 'Povídání o barvách.') === 0 && px_firma_body('BRM AERO is the Czech Company of the Year', '') === 1 && px_firma_body('Zahoření interní trafostanice', 'Požár omezil výrobu.') >= 1, 'důležitost firemní zprávy');
$fk = []; $ob = 0; foreach ($REG as $r) if (($r['druh'] ?? '') === 'firma') { $fk[$r['region']] = ($fk[$r['region']] ?? 0) + 1; if (empty($r['obor'])) $ob++; } je(count($fk) === 14 && min($fk) >= 6 && !$ob, 'každý kraj má aspoň 6 firem s oborem');
je($roz('ulk-most', $Ur, 1, 'Výběrové řízení na úředníka odboru dopravy') === 'nepouzivat', 'provozní oznámení úřadu');
exec('rm -rf ' . escapeshellarg($T)); echo "Přepis a zdroje v pořádku ($n kontrol)\n";
