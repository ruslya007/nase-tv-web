<?php
/* Naše TV – PRAVIDLA ZPRÁV: jediné místo, kde je logika třídění zpráv, citlivých témat, úpravy titulků,
   moderátorů rubrik, pozdravu a plánu autopilota. Vše se upravuje ve studiu (záložka „Pravidla zpráv“),
   v kódu už není nic natvrdo. Uložená nastavení jsou v data/pravidla/pravidla.json.php (s historií verzí). */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) { http_response_code(404); exit; }
const PR_GUARD = "<?php http_response_code(404);exit;?>\n";
const PR_HOSTS = ['tereza' => 'Tereza Lipová', 'adela' => 'Adéla Jizerská', 'marek' => 'Marek Ještědský', 'ondrej' => 'Ondřej Sklenář', 'vera' => 'Věra Lipenská', 'krystof' => 'Kryštof Oblak', 'simona' => 'Simona Nisová'];
const PR_MAXKW = 400;

function pr_dir() { static $d; if ($d) return $d; $d = __DIR__ . '/../data/pravidla'; if (!is_dir("$d/historie")) @mkdir("$d/historie", 0755, true); return $d; }
function pr_rd($f) { if (!is_file($f)) return null; return substr((string)file_get_contents($f), strlen(PR_GUARD)); }
function pr_wr($f, $s) { $t = $f . '.tmp' . getmypid(); file_put_contents($t, PR_GUARD . $s, LOCK_EX); rename($t, $f); }

/* ---------- výchozí pravidla (to, co web dělal doposud, jen na jednom místě) ---------- */
function pr_defaults() {
  $R = function ($id, $n, $host, $kw, $ico = '') { return ['id' => $id, 'n' => $n, 'on' => true, 'host' => $host, 'ico' => $ico, 'kw' => $kw, 'vlastni' => false]; };
  return [
    'verze' => 1,
    'rubriky' => [
      $R('domaci', 'Domácí', 'tereza', [], '🏛'),
      $R('region', 'Region', 'adela', ['liberec', 'jablon', 'česká lípa', 'české lípě', 'semil', 'turnov', 'frýdlant', 'ještěd', 'jizer', 'tanvald', 'nový bor', 'hrádek nad nisou', 'chrastav', 'raspenav', 'liberecký kraj', 'libereckém kraji'], '📍'),
      $R('zahranici', 'Zahraničí', 'ondrej', [], '🌍'),
      $R('ekonomika', 'Ekonomika', 'ondrej', ['inflac', 'hdp', 'koruna', 'ekonomik', 'rozpočet', 'daň', 'daně', 'ceny', 'mzd', 'úrok', 'čnb', 'burz', 'akci', 'firm', 'market', 'stocks', 'economy', 'inflation', 'gdp', 'shares', 'earnings'], '📈'),
      $R('zdravi', 'Zdraví', 'vera', ['nemocnic', 'lékař', 'zdravot', 'očkov', 'súkl', 'pacient', 'chřipk', 'epidemi', 'léky', 'léčiv', 'hospital', 'health', 'vaccine', 'virus', 'ambulanc', 'záchrank', 'zzs'], '🩺'),
      $R('kultura', 'Kultura', 'vera', ['výstav', 'koncert', 'divadl', 'festival', 'galeri', 'muze', 'knih', 'opera', 'balet', 'umělec', 'umění', 'malíř', 'sochař', 'exhibition', 'theatre', 'museum'], '🎭'),
      $R('film', 'Film a kino', 'simona', ['film', 'kino', 'režisér', 'herec', 'herečk', 'oscar', 'premiér', 'seriál', 'netflix', 'cinema', 'movie', 'box office', 'hollywood', 'cannes', 'berlinale', 'karlovy vary', 'trailer'], '🎬'),
      $R('show', 'Show-byznys', 'simona', ['hudb', 'zpěv', 'album', 'turné', 'celebrit', 'showbyznys', 'show-byznys', 'hvězd', 'dj', 'klub', 'noční život', 'music', 'singer', 'pop', 'rock', 'rapper'], '🎤'),
      $R('sport', 'Sport', 'marek', ['hokej', 'fotbal', 'extralig', 'nhl', 'tipsport', 'utkání', 'zápas', 'olympi', 'tenis', 'biatlon', 'mistrovství světa', 'reprezent', 'bílí tygři', 'slovan liberec', 'gól', 'trenér', 'kapitán', 'sparť', 'slavia', 'plzeň', 'jablonec', 'liga ', 'střelc', 'brankář', 'hráč', 'fanoušk', 'prohrál', 'remíz', 'play-off', 'šipk', 'hockey', 'football', 'soccer', 'match', 'championship', 'tournament', 'league'], '⚽'),
      $R('pocasi', 'Počasí', 'adela', ['výstrah', 'počasí', 'sníh', 'vichřic', 'povod', 'čhmú', 'mráz', 'náledí', 'bouř', 'vítr', 'teplot', 'smog', 'weather', 'storm', 'flood'], '⛅'),
      $R('bezpecnost', 'Bezpečnost', 'tereza', ['hasič', 'požár', 'záchranář', 'záchranná služba', 'nehod', 'havári', 'evakuac', 'kalamit', 'výpadek proudu', 'krizov', 'blackout'], '🚒'),
      $R('historie', 'Historie', 'vera', ['historie', 'historick', 'historik', 'výročí', 'pamětn', 'archeolog', 'středověk', 'pravěk', 'pomník'], '📜'),
      $R('veda', 'Věda a technologie', 'krystof', ['vědec', 'věda', 'vědeck', 'výzkum', 'univerzit', 'objev', 'vesmír', 'družic', 'umělá inteligen', 'robot', 'technolog', 'vynález', 'laborato', 'astronom', 'nasa', 'genetick'], '🔬'),
      $R('priroda', 'Příroda', 'adela', ['příroda', 'přírod', 'chráněn', 'národní park', 'zvěř', 'zvířat', 'lesní', 'lesy', 'řeka', 'ekolog', 'recykl', 'odpad', 'klima', 'sucho', 'biodivers'], '🌿'),
    ],
    /* jak se rozhoduje (body): slovo v nadpisu / slovo v textu / bonus výchozí rubriky kanálu */
    'body' => ['nadpis' => 3, 'text' => 1, 'vychozi' => 2],
    /* zprávy, které autopilot nezařadí sám, ale pošle ke schválení (stačí základ slova) */
    'citliva' => ['zemř', 'zahyn', 'úmrt', 'mrtv', 'obět', 'tragéd', 'tragick', 'popra', 'vražd', 'zabil', 'zabit', 'zastřel', 'postřel', 'smrt', 'pohřb', 'sebevra', 'znásil', 'sexuál', 'pedofil', 'zneuží', 'týrán', 'teror', 'útok', 'střelb', 'bomb', 'výbuch', 'válk', 'vojsk', 'armád', 'raket', 'dron', 'ukrajin', 'rusk', 'putin', 'izrael', 'gaza', 'gazy', 'gazu', 'hamás', 'íránu', 'migra', 'uprchl', 'islám', 'náboženst', 'soud', 'obžal', 'obvin', 'policie', 'zadrž', 'kriminal', 'podvod', 'korupc', 'úplat', 'vazb', 'vězen', 'babiš', 'fiala', 'okamura', 'rakušan', 'vláda', 'vládní', 'premiér', 'ministr', 'prezident', 'poslan', 'senát', 'sněmovn', 'opozic', 'koalic', 'volb', 'hnutí ano', 'pirát', 'stačilo', 'politi', 'demonstr', 'protest', 'stávk', 'česká televiz', 'poplat', 'dezinform', 'epidemi', 'očkov'],
    'zkratky_stran' => ['ODS', 'SPD', 'STAN', 'ANO', 'TOP 09', 'KDU-ČSL', 'ČSSD'],
    'radost' => ['vyhrál', 'vítěz', 'zvítěz', 'ocenění', 'cenu za', 'cena za', 'ceny za', 'úspěch', 'rekord', 'otevř', 'výstav', 'festival', 'koncert', 'oslav', 'jubile', 'narodil', 'pomoc', 'sbírk', 'dobrovol', 'zachránil', 'nový park', 'obnov', 'opraven', 'zdarma', 'vánoč', 'advent', 'jarmark', 'tradic'],
    'varovani' => ['výstrah', 'varov', 'uzavř', 'uzavír', 'omezen', 'objížď', 'nehod', 'náledí', 'vichřic', 'povod', 'požár', 'smog', 'mráz', 'sněh', 'kalamit', 'výpadek', 'odstáv', 'nebezpeč'],
    'titulek' => [
      'max' => 140, 'opravit_velka' => true, 'odstranit_zdroj' => true,
      'predpony' => ['VIDEO:', 'FOTO:', 'FOTO A VIDEO:', 'AKTUALIZACE:', 'AKTUALIZOVÁNO:', 'ŽIVĚ:', 'EXKLUZIVNĚ:', 'KOMENTÁŘ:', 'PŘEHLEDNĚ:'],
      'zdroje' => ['iDNES.cz', 'Novinky.cz', 'Novinky', 'Seznam Zprávy', 'Aktuálně.cz', 'Blesk.cz', 'Lidovky.cz', 'Deník.cz', 'Deník', 'ČTK', 'E15', 'Forbes', 'Reflex', 'Respekt', 'Týden', 'DVTV', 'Echo24', 'iROZHLAS', 'Seznam Zprávy.cz', 'Liberecký deník', 'Zdravotnický deník', 'BBC News', 'Reuters', 'The Guardian'],
    ],
    /* zprávy vysílá moderátor podle rubriky; o víkendu čte kulturu a veselé zprávy tento moderátor (prázdné = nikdo) */
    'vikend_host' => 'simona',
    /* kolik zpráv autopilot bere z kterého kanálu a do které rubriky je ve výchozím stavu řadí */
    'plan' => [
      'hlavni' => ['n' => 'Hlavní zprávy', 'pocet' => 6, 'rub' => 'domaci'], 'domov' => ['n' => 'Z domova', 'pocet' => 3, 'rub' => 'domaci'],
      'liberecko' => ['n' => 'Liberecký kraj', 'pocet' => 4, 'rub' => 'region', 'reg' => 'LBK'],
      'svet' => ['n' => 'Ze světa', 'pocet' => 2, 'rub' => 'zahranici'],
      'pocasi' => ['n' => 'Počasí a varování', 'pocet' => 2, 'rub' => 'pocasi'], 'zdravi' => ['n' => 'Zdraví', 'pocet' => 2, 'rub' => 'zdravi'],
      'urady' => ['n' => 'Úřady a ministerstva', 'pocet' => 3, 'rub' => 'domaci'], 'firmy' => ['n' => 'Firmy a technologie celostátní (jen přepsané)', 'pocet' => 2, 'rub' => 'ekonomika'],
      'ekonomika' => ['n' => 'Ekonomika a trhy', 'pocet' => 2, 'rub' => 'ekonomika'], 'sport' => ['n' => 'Sport', 'pocet' => 2, 'rub' => 'sport'],
      'kultura' => ['n' => 'Kultura a umění', 'pocet' => 2, 'rub' => 'kultura'], 'film' => ['n' => 'Film a kino', 'pocet' => 2, 'rub' => 'film'], 'show' => ['n' => 'Show-byznys a hudba', 'pocet' => 2, 'rub' => 'show'],
      'kraj-pha' => ['n' => 'Praha', 'pocet' => 2, 'rub' => 'region', 'reg' => 'PHA'], 'kraj-stc' => ['n' => 'Středočeský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'STC'], 'kraj-jhc' => ['n' => 'Jihočeský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'JHC'],
      'kraj-plk' => ['n' => 'Plzeňský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'PLK'], 'kraj-kvk' => ['n' => 'Karlovarský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'KVK'],
      'kraj-ulk' => ['n' => 'Ústecký kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'ULK'], 'kraj-hkk' => ['n' => 'Královéhradecký kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'HKK'],
      'kraj-pak' => ['n' => 'Pardubický kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'PAK'], 'kraj-vys' => ['n' => 'Kraj Vysočina', 'pocet' => 2, 'rub' => 'region', 'reg' => 'VYS'],
      'kraj-jhm' => ['n' => 'Jihomoravský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'JHM'], 'kraj-olk' => ['n' => 'Olomoucký kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'OLK'],
      'kraj-msk' => ['n' => 'Moravskoslezský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'MSK'], 'kraj-zlk' => ['n' => 'Zlínský kraj', 'pocet' => 2, 'rub' => 'region', 'reg' => 'ZLK'],
    ],
    /* chování v relaci: co moderátor říká kromě samotné zprávy */
    'chovani' => [
      'rozlouceni' => [['od' => 0, 'slovo' => 'Dobrou noc'], ['od' => 5, 'slovo' => 'Hezké dopoledne'], ['od' => 12, 'slovo' => 'Příjemné odpoledne'], ['od' => 18, 'slovo' => 'Hezký večer']],
      'varovani' => ['on' => true, 'text' => 'Důležité upozornění.'],
      'radost' => ['on' => true, 'text' => 'A teď dobrá zpráva.'],
      'prechody' => ['on' => true, 'fraze' => ['Dále ve zprávách.', 'Pokračujeme.', 'Další zpráva.', 'A co se děje jinde.']],
      'uvod_pocet' => 3,
      'zaver' => 'To byly zprávy Naší TV. Stanici platí diváci – pokud se vám vysílání líbí, podpořte nás.',
    ],
    /* úpravy profilů moderátorů (jen to, co se vyplní, přepíše vestavěné hodnoty) */
    'profily' => new stdClass(),
    /* fiktivní hosté pro rozhovory a kulaté stoly – vždy označeni jako virtuální postavy */
    'hoste' => [
      ['id' => 'h1', 'name' => 'MUDr. Alena Horská', 'role' => 'Host – lékařka (fiktivní postava)', 'g' => 'f', 'age' => 47, 'skin' => '#efc6a5', 'hair' => '#6b3a22', 'hs' => 'bob', 'glasses' => true, 'eye' => '#4b5f3a'],
      ['id' => 'h2', 'name' => 'Ing. Tomáš Brázda', 'role' => 'Host – ekonom (fiktivní postava)', 'g' => 'm', 'age' => 44, 'skin' => '#e7b894', 'hair' => '#2d241d', 'hs' => 'side', 'eye' => '#3b4f6b'],
      ['id' => 'h3', 'name' => 'Mgr. Petra Králová', 'role' => 'Host – učitelka (fiktivní postava)', 'g' => 'f', 'age' => 38, 'skin' => '#f2cdb0', 'hair' => '#1f1a17', 'hs' => 'ponytail', 'eye' => '#3a2a20'],
      ['id' => 'h4', 'name' => 'Karel Dvořák', 'role' => 'Host – starosta obce (fiktivní postava)', 'g' => 'm', 'age' => 58, 'skin' => '#eac2a2', 'hair' => '#9a9a9a', 'gray' => true, 'hs' => 'side', 'beard' => 'stubble', 'eye' => '#4b3a2a'],
      ['id' => 'h5', 'name' => 'Jakub Němec', 'role' => 'Host – student (fiktivní postava)', 'g' => 'm', 'age' => 21, 'skin' => '#f0c9aa', 'hair' => '#5a3b20', 'hs' => 'curly', 'eye' => '#3b4f6b'],
      ['id' => 'h6', 'name' => 'Ing. Marta Svobodová', 'role' => 'Host – podnikatelka (fiktivní postava)', 'g' => 'f', 'age' => 52, 'skin' => '#f0c7a9', 'hair' => '#a65f2e', 'hs' => 'long', 'eye' => '#4f6d8a'],
    ],
    /* pořady s více postavami: typ = interview (moderátor/ka a host), stul (kulatý stůl, víc hostů), pohovor (host ve studiu).
       radky: [{who: pořadí v obsazení, text}] – čtou se postupně, každý svým hlasem */
    'dialogy' => [
      ['id' => 'dezinfo', 'n' => 'Kulatý stůl: Jak poznat dezinformaci', 'typ' => 'stul', 'on' => true, 'popis' => 'Ukázkový pořad – moderátor Kryštof a dva fiktivní hosté o ověřování zpráv.', 'cast' => ['krystof', 'h3', 'h5'],
        'radky' => [
          ['who' => 0, 'text' => 'Dobrý den, vítejte u kulatého stolu Naší TV. Dnes si povíme, jak poznat zprávu, které se nedá věřit.'],
          ['who' => 1, 'text' => 'Já se žáky začínám jednoduše: kdo to napsal, kdy a kde se to dá ověřit.'],
          ['who' => 2, 'text' => 'Mně pomáhá hledat tutéž informaci aspoň ve dvou nezávislých zdrojích.'],
          ['who' => 0, 'text' => 'Dobré pravidlo. A co emoce? Když nás zpráva rozzlobí, měli bychom zpomalit.'],
          ['who' => 1, 'text' => 'Přesně tak. Zprávy, které chtějí hlavně vyvolat vztek, bývají nejnespolehlivější.'],
          ['who' => 2, 'text' => 'A než něco pošlu dál, podívám se, jestli to není starý příběh s novým nadpisem.'],
          ['who' => 0, 'text' => 'Děkuji oběma. Nevěř, ověř. Na shledanou u dalšího kulatého stolu.'],
        ]],
      ['id' => 'pohovor', 'n' => 'Pohovor ve studiu: Zdraví v zimě', 'typ' => 'pohovor', 'on' => true, 'popis' => 'Ukázkový pohovor – moderátorka Věra a fiktivní hostka lékařka.', 'cast' => ['vera', 'h1'],
        'radky' => [
          ['who' => 0, 'text' => 'Vítejte u pohovoru ve studiu. Dnes se mnou je lékařka, která poradí, jak přežít zimu ve zdraví.'],
          ['who' => 1, 'text' => 'Děkuji za pozvání. V zimě stačí dbát na spánek, pohyb na čerstvém vzduchu a časté větrání.'],
          ['who' => 0, 'text' => 'A kdy už je správné zavolat lékaři?'],
          ['who' => 1, 'text' => 'Když horečka trvá déle než tři dny, nebo když se objeví dušnost či prudká bolest. Pak neváhejte.'],
          ['who' => 0, 'text' => 'Děkuji vám. Pozor, tento pořad je ukázkový a nenahrazuje radu vašeho lékaře.'],
        ]],
    ],
    /* pozdrav na hlavní stránce: od které hodiny platí které slovo */
    'pozdrav' => [['od' => 0, 'slovo' => 'Dobrou noc'], ['od' => 5, 'slovo' => 'Dobré ráno'], ['od' => 10, 'slovo' => 'Dobrý den'], ['od' => 18, 'slovo' => 'Dobrý večer']],
    /* obrázky: skryté soubory (nepoužijí se) a ohniska výřezu pozadí regionů („vodorovně% svisle%“) */
    'skryte' => [],
    'ohniska' => ['LBK' => '46% 22%', 'FR' => '60% 12%', 'PHA' => '52% 10%', 'GR' => '50% 38%', 'ES' => '50% 36%', 'DE' => '50% 32%', 'AT' => '50% 42%', 'MSK' => '58% 32%', 'ZLK' => '62% 30%', 'OLK' => '50% 36%', 'JHM' => '55% 36%', 'VYS' => '55% 40%', 'PAK' => '58% 38%', 'HKK' => '72% 36%', 'ULK' => '42% 36%', 'KVK' => '52% 40%', 'PLK' => '35% 34%', 'JHC' => '55% 30%', 'STC' => '50% 36%', 'XX' => '50% 50%', 'EU' => '40% 40%', 'PL' => '50% 36%', 'SK' => '50% 40%', 'HR' => '42% 40%', 'IT' => '38% 40%', 'CZ' => '50% 40%'],
  ];
}

/* ---------- načtení a uložení ---------- */
function pr_load($fresh = false) {
  static $C; if ($C && !$fresh) return $C;
  $D = pr_defaults(); $S = json_decode((string)pr_rd(pr_dir() . '/pravidla.json.php'), true);
  if (!is_array($S)) { return $C = $D; }
  list($clean) = pr_validate($S, $D);   /* i uložené se vždy projde kontrolou – rozbitý soubor web nezastaví */
  return $C = $clean;
}
function pr_save($in, $kdo = 'studio') {
  list($clean, $err) = pr_validate($in, pr_defaults());
  if ($err) return [false, $err];
  $f = pr_dir() . '/pravidla.json.php'; $old = pr_rd($f);
  if ($old !== null && trim($old) !== '') pr_wr(pr_dir() . '/historie/' . date('Ymd-His') . '.json.php', $old);
  $h = glob(pr_dir() . '/historie/*.json.php') ?: []; sort($h); foreach (array_slice($h, 0, max(0, count($h) - 20)) as $x) @unlink($x);
  $clean['verze'] = (int)($clean['verze'] ?? 1) + 1; $clean['ulozeno'] = time(); $clean['kdo'] = substr((string)$kdo, 0, 40);
  pr_wr($f, json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  pr_load(true); return [true, []];
}
function pr_history() { $o = []; foreach (array_reverse(glob(pr_dir() . '/historie/*.json.php') ?: []) as $f) { $j = json_decode((string)pr_rd($f), true); $o[] = ['id' => basename($f, '.json.php'), 'kdy' => $j['ulozeno'] ?? null, 'kdo' => $j['kdo'] ?? '', 'verze' => $j['verze'] ?? null]; } return $o; }
function pr_restore($id) { $id = preg_replace('/[^0-9-]/', '', (string)$id); $f = pr_dir() . "/historie/$id.json.php"; $j = json_decode((string)pr_rd($f), true); if (!is_array($j)) return [false, ['Verze nenalezena.']]; return pr_save($j, 'obnovení verze'); }

/* ---------- kontrola vstupu: nikdy nepustí rozbitá nebo nebezpečná data ---------- */
function pr_words($a, $max = PR_MAXKW, $len = 40) {
  if (is_string($a)) $a = preg_split('/[\r\n,;]+/u', $a); if (!is_array($a)) return [];
  $o = []; foreach ($a as $w) { $w = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$w))); if ($w === '' || mb_strlen($w) > $len) continue; if (!preg_match('/^[\p{L}\p{N} .\-+!]+$/u', $w)) continue; $o[mb_strtolower($w, 'UTF-8') . '|' . $w] = $w; }
  return array_slice(array_values(array_unique($o)), 0, $max); }
function pr_validate($in, $D) {
  $err = []; $o = $D; if (!is_array($in)) return [$D, ['Neplatná data.']];
  $hosts = array_keys(PR_HOSTS);
  /* rubriky */
  if (isset($in['rubriky']) && is_array($in['rubriky'])) {
    $rub = []; $seen = []; $defById = []; foreach ($D['rubriky'] as $r) $defById[$r['id']] = $r;
    foreach ($in['rubriky'] as $r) { if (!is_array($r)) continue;
      $id = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)($r['id'] ?? ''))); if (strlen($id) < 2 || strlen($id) > 16 || isset($seen[$id])) continue; $seen[$id] = 1;
      $n = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($r['n'] ?? '')))); if ($n === '' || mb_strlen($n) > 40) { $err[] = "Rubrika „{$id}“ potřebuje název (nejvýš 40 znaků)."; continue; }
      $host = in_array($r['host'] ?? '', $hosts, true) ? $r['host'] : ($defById[$id]['host'] ?? 'tereza');
      $rub[] = ['id' => $id, 'n' => $n, 'on' => !array_key_exists('on', $r) || !empty($r['on']), 'host' => $host, 'ico' => mb_substr(trim((string)($r['ico'] ?? '')), 0, 4), 'kw' => pr_words($r['kw'] ?? []), 'vlastni' => !isset($defById[$id])]; }
    foreach ($defById as $id => $r) if (!isset($seen[$id])) { $r['on'] = false; $rub[] = $r; } /* vestavěné rubriky se nemažou, jen vypínají */
    if (count($rub) > 30) $err[] = 'Rubrik může být nejvýš 30.';
    $o['rubriky'] = $rub; }
  /* body */
  if (isset($in['body']) && is_array($in['body'])) foreach (['nadpis', 'text', 'vychozi'] as $k) if (isset($in['body'][$k])) { $v = (int)$in['body'][$k]; if ($v < 0 || $v > 20) $err[] = 'Body musí být 0 až 20.'; else $o['body'][$k] = $v; }
  foreach (['citliva', 'radost', 'varovani'] as $k) if (isset($in[$k])) $o[$k] = pr_words($in[$k], 600);
  if (isset($in['zkratky_stran'])) $o['zkratky_stran'] = array_map(function ($w) { return mb_substr($w, 0, 20); }, pr_words($in['zkratky_stran'], 80, 20));
  /* titulky */
  if (isset($in['titulek']) && is_array($in['titulek'])) { $t = $in['titulek'];
    if (isset($t['max'])) { $m = (int)$t['max']; if ($m < 60 || $m > 300) $err[] = 'Nejdelší titulek musí být 60 až 300 znaků.'; else $o['titulek']['max'] = $m; }
    foreach (['opravit_velka', 'odstranit_zdroj'] as $k) if (array_key_exists($k, $t)) $o['titulek'][$k] = !empty($t[$k]);
    foreach (['predpony', 'zdroje'] as $k) if (isset($t[$k])) $o['titulek'][$k] = pr_words($t[$k], 200, 60); }
  if (array_key_exists('vikend_host', $in)) $o['vikend_host'] = in_array($in['vikend_host'], $hosts, true) ? $in['vikend_host'] : '';
  /* plán autopilota */
  if (isset($in['plan']) && is_array($in['plan'])) { $ids = array_column($o['rubriky'], 'id');
    foreach ($o['plan'] as $ch => $p) { $q = $in['plan'][$ch] ?? null; if (!is_array($q)) continue;
      $n = (int)($q['pocet'] ?? $p['pocet']); if ($n < 0 || $n > 20) { $err[] = "Počet zpráv u kanálu „{$p['n']}“ musí být 0 až 20."; $n = $p['pocet']; }
      $o['plan'][$ch]['pocet'] = $n; $r = (string)($q['rub'] ?? $p['rub']); $o['plan'][$ch]['rub'] = in_array($r, $ids, true) ? $r : $p['rub']; } }
  /* pozdrav */
  if (isset($in['pozdrav']) && is_array($in['pozdrav'])) { $z = []; foreach ($in['pozdrav'] as $q) { $h = (int)($q['od'] ?? -1); $s = trim(strip_tags((string)($q['slovo'] ?? ''))); if ($h < 0 || $h > 23 || $s === '' || mb_strlen($s) > 30) continue; $z[$h] = ['od' => $h, 'slovo' => $s]; }
    if (!isset($z[0])) $err[] = 'Pozdrav musí mít položku od 0:00 (jinak by o půlnoci nebylo co říct).'; ksort($z); if (count($z) >= 1 && isset($z[0])) $o['pozdrav'] = array_values($z); }
  /* obrázky */
  if (isset($in['skryte']) && is_array($in['skryte'])) $o['skryte'] = array_slice(array_values(array_filter(array_map(function ($f) { return preg_match('/^[A-Za-z0-9_-]{1,40}\.(jpg|webp|png)$/', (string)$f) ? (string)$f : null; }, $in['skryte']))), 0, 400);
  if (isset($in['ohniska']) && is_array($in['ohniska'])) foreach ($in['ohniska'] as $k => $v) { if (!preg_match('/^[A-Z]{2,3}$/', (string)$k)) continue;
    if (!preg_match('/^\s*(\d{1,3})%?\s+(\d{1,3})%?\s*$/', (string)$v, $m) || $m[1] > 100 || $m[2] > 100) { $err[] = "Ohnisko u „{$k}“ zadejte jako dvě čísla 0–100 (např. 50 30)."; continue; }
    $o['ohniska'][$k] = $m[1] . '% ' . $m[2] . '%'; }
  /* chování v relaci */
  if (isset($in['chovani']) && is_array($in['chovani'])) { $c = $in['chovani']; $d = $D['chovani'];
    $txt = function ($v, $max) { return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))), 0, $max); };
    if (isset($c['rozlouceni']) && is_array($c['rozlouceni'])) { $z = []; foreach ($c['rozlouceni'] as $q) { $h = (int)($q['od'] ?? -1); $w = $txt($q['slovo'] ?? '', 40); if ($h < 0 || $h > 23 || $w === '') continue; $z[$h] = ['od' => $h, 'slovo' => $w]; }
      if (!isset($z[0])) $err[] = 'Rozloučení musí mít položku od 0:00.'; else { ksort($z); $d['rozlouceni'] = array_values($z); } }
    foreach (['varovani', 'radost'] as $k) if (isset($c[$k]) && is_array($c[$k])) { $t = $txt($c[$k]['text'] ?? '', 120); $d[$k] = ['on' => !empty($c[$k]['on']), 'text' => $t !== '' ? $t : $D['chovani'][$k]['text']]; }
    if (isset($c['prechody']) && is_array($c['prechody'])) { $f = []; foreach ((array)($c['prechody']['fraze'] ?? []) as $x) { $x = $txt($x, 80); if ($x !== '') $f[] = $x; } $d['prechody'] = ['on' => !empty($c['prechody']['on']), 'fraze' => array_slice($f ?: $D['chovani']['prechody']['fraze'], 0, 12)]; }
    if (isset($c['uvod_pocet'])) { $n = (int)$c['uvod_pocet']; if ($n < 0 || $n > 6) $err[] = 'Počet zpráv v úvodu musí být 0 až 6.'; else $d['uvod_pocet'] = $n; }
    if (isset($c['zaver'])) $d['zaver'] = $txt($c['zaver'], 300);
    $o['chovani'] = $d; }
  /* profily moderátorů */
  if (isset($in['profily']) && is_array($in['profily'])) { $pf = [];
    foreach ($in['profily'] as $id => $q) { if (!isset(PR_HOSTS[$id]) || !is_array($q)) continue; $r = [];
      foreach (['name' => 40, 'role' => 80, 'bio' => 500, 'motto' => 120] as $k => $max) if (isset($q[$k])) { $t = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$q[$k]))), 0, $max); if ($t !== '') $r[$k] = $t; }
      foreach (['pitch' => [0.6, 1.5], 'rate' => [0.7, 1.3]] as $k => $lim) if (isset($q[$k]) && $q[$k] !== '') { $v = (float)$q[$k]; if ($v < $lim[0] || $v > $lim[1]) $err[] = "Hlas ($k) u " . PR_HOSTS[$id] . " musí být " . $lim[0] . " až " . $lim[1] . '.'; else $r[$k] = round($v, 2); }
      if ($r) $pf[$id] = $r; }
    $o['profily'] = $pf ?: new stdClass(); }
  /* hosté: jméno a role jdou upravit, vzhled je pevný */
  if (isset($in['hoste']) && is_array($in['hoste'])) { $byId = []; foreach ($in['hoste'] as $q) if (is_array($q) && isset($q['id'])) $byId[$q['id']] = $q;
    foreach ($o['hoste'] as $i => $h) { $q = $byId[$h['id']] ?? null; if (!$q) continue;
      foreach (['name' => 40, 'role' => 80] as $k => $max) if (isset($q[$k])) { $t = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$q[$k]))), 0, $max); if ($t !== '') $o['hoste'][$i][$k] = $t; }
      if (!preg_match('/fiktivní/u', $o['hoste'][$i]['role'])) $o['hoste'][$i]['role'] .= ' (fiktivní postava)'; } }
  /* dialogy: pořady s více postavami */
  if (isset($in['dialogy']) && is_array($in['dialogy'])) { $ok = array_merge(array_keys(PR_HOSTS), array_column($o['hoste'], 'id')); $L = []; $seen = [];
    foreach ($in['dialogy'] as $q) { if (!is_array($q)) continue;
      $id = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)($q['id'] ?? ''))); if (strlen($id) < 2 || strlen($id) > 20 || isset($seen[$id])) continue; $seen[$id] = 1;
      $n = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)($q['n'] ?? '')))), 0, 80); if ($n === '') { $err[] = "Pořad „{$id}“ potřebuje název."; continue; }
      $typ = in_array($q['typ'] ?? '', ['interview', 'stul', 'pohovor'], true) ? $q['typ'] : 'interview';
      $cast = []; foreach ((array)($q['cast'] ?? []) as $c) if (in_array($c, $ok, true) && !in_array($c, $cast, true)) $cast[] = $c;
      $moderators = array_filter($cast, function ($c) { return isset(PR_HOSTS[$c]); });
      if (count($cast) < 2 || count($cast) > 5) { $err[] = "Pořad „{$n}“: obsazení musí mít 2 až 5 postav."; continue; }
      if (!$moderators) { $err[] = "Pořad „{$n}“: v obsazení musí být aspoň jeden moderátor nebo moderátorka."; continue; }
      $rad = []; foreach ((array)($q['radky'] ?? []) as $r) { $w = (int)($r['who'] ?? -1); $t = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)($r['text'] ?? '')))), 0, 600); if ($w < 0 || $w >= count($cast) || $t === '') continue; $rad[] = ['who' => $w, 'text' => $t]; }
      if (count($rad) < 2) { $err[] = "Pořad „{$n}“ potřebuje aspoň dva řádky dialogu."; continue; }
      if (count($rad) > 80) $rad = array_slice($rad, 0, 80);
      $L[] = ['id' => $id, 'n' => $n, 'typ' => $typ, 'on' => !array_key_exists('on', $q) || !empty($q['on']), 'popis' => mb_substr(trim(strip_tags((string)($q['popis'] ?? ''))), 0, 200), 'cast' => $cast, 'radky' => $rad]; }
    if (count($L) > 30) $err[] = 'Pořadů s více postavami může být nejvýš 30.'; $o['dialogy'] = array_slice($L, 0, 30); }
  foreach (['verze', 'ulozeno', 'kdo'] as $k) if (isset($in[$k])) $o[$k] = $in[$k];
  /* varování bez blokace: stejné slovo ve dvou rubrikách */
  return [$o, $err];
}
function pr_warnings($R) {
  $w = []; $own = [];
  foreach ($R['rubriky'] as $r) { if (empty($r['on'])) continue; foreach ($r['kw'] as $k) { $nk = pr_norm($k); $own[$nk][] = $r['n']; if (mb_strlen($nk) < 2) $w[] = "Slovo „{$k}“ (rubrika {$r['n']}) je příliš krátké."; } }
  foreach ($own as $k => $L) if (count($L) > 1) $w[] = 'Slovo „' . $k . '“ je ve více rubrikách (' . implode(', ', array_unique($L)) . ') – rozhodnou body.';
  return array_slice($w, 0, 30); }

/* ---------- porovnávání slov ---------- */
function pr_norm($s) {
  return strtr(mb_strtolower((string)$s, 'UTF-8'), ['á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n', 'ó' => 'o', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ľ' => 'l', 'ĺ' => 'l', 'ô' => 'o', 'ŕ' => 'r']); }
function pr_tokens($norm) { return preg_split('/[^\p{L}\p{N}]+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: []; }
/* Slovo se hledá jako začátek slova v textu (takže „nemocnic“ najde „nemocnice“, „nemocnici“…). Slova do 3 písmen jen celá.
   Fráze s mezerou se hledá v textu od začátku slova. */
function pr_hits($kws, $norm, $tokens) {
  $o = []; $hay = ' ' . implode(' ', $tokens) . ' ';
  foreach ($kws as $k) { $n = trim(pr_norm($k)); if ($n === '') continue; $hit = false;
    if (strpos($n, ' ') !== false || strpos($n, '-') !== false) { $nn = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $n)); $hit = strpos($hay, ' ' . $nn) !== false; }
    elseif (mb_strlen($n) <= 3) { $hit = in_array($n, $tokens, true); }
    else { $len = strlen($n); foreach ($tokens as $t) if (strncmp($t, $n, $len) === 0) { $hit = true; break; } }
    if ($hit) $o[] = $k; }
  return $o; }

/* 2.76: „varování“ je jen to, podle čeho se má divák zařídit – výstraha, varování úřadu, uzavírka nebo omezení, stažený výrobek.
   Nehoda, požár, „nebezpečně moc“ nebo „uzavřelo memorandum“ jsou obyčejné zprávy. Rozhoduje hlavně titulek. */
function pr_varovani($title, $text = '') { $t = ' ' . mb_strtolower((string)$title, 'UTF-8') . ' '; $L = '(?<![\p{L}\p{N}])';
  $kdo = 'polici|hasič|hygien|úřad|inspekc|čoi|szpi|súkl|chmú|čhmú|meteorolog|ministerstv|lékař|záchran|energeti|vodár|horsk|veterin|núkib|bank|řsd|dopravc|dopravní';
  if (preg_match("/{$L}výstrah/u", $t) && !preg_match("/{$L}(falešn|planá|bez výstrah)/u", $t)) return true;
  if (preg_match("/{$L}(varuj|varoval|varování)/u", $t) && preg_match("/{$L}($kdo)/u", $t)) return true;
  if (preg_match("/{$L}(smogov(á|é|ou) situac|smogov(á|é) regulac|stav (sucha|ohrožení|nebezpečí)|povodňov(ý|é|á|ého|ém|ým) (stup|poh)|kalamitní stav|evakuac)/u", $t)) return true;
  if (preg_match("/{$L}(náledí|ledovk|vichřic|povodn|povodeň|sněhov|sněžen|silný vítr|silné bouřk|mrazy|silný mráz)/u", $t) && preg_match("/{$L}(hrozí|pozor|čeká|čekejte|očekáv|přijde|přijdou|dorazí|zasáhne|zasáhnou|komplikuj|zítra|dnes|v noci|platí)/u", $t)) return true;
  $co = 'silnic|dálnic|tunel|most|ulic|doprav|vlak|trať|trat(i|ě)|metro|tramvaj|autobus|linky|provoz|nádraž|letišt|škol|vod(a|y|u|ovod)|elektř|elektřin|proud|plyn|tepl|průjezd|přejezd|křižovat|sjezd|d\d{1,2}(?!\p{L})|i\/\d+';
  if (preg_match("/{$L}(uzavír|uzavře(?!l[aoi]? (smlouv|dohod|memorand|partner|obchod))|zavře|neprůjezdn|objížď|objízdn|omezen|výluk|výpad(ek|k)|odstáv|přeruš|nepojed|nejezd|nepoteče|bez (proudu|elektřiny|vody|tepla|plynu))/u", $t) && preg_match("/{$L}($co)/u", $t)) return true;
  if (preg_match("/{$L}(stahuj|stáhl|staženy?|nepoužívejte|nekonzumujte|nejezte|závadn|zdravotně nebezpečn)/u", $t) && preg_match("/{$L}(potravin|výrob|lék|hračk|mas(o|a|em)|sýr|salám|šarž|z prodeje|z trhu|z oběhu|aut)/u", $t)) return true;
  return false; }
/* štítek smí mít zpráva se skutečným varováním, nebo se slovem, které si majitel přidal sám ve Studiu (to platí vždy) */
function pr_varovani_smi($title, $text = '', $R = null) { if (pr_varovani($title, $text)) return true; $R = $R ?? pr_load();
  $vl = array_values(array_diff($R['varovani'] ?? [], pr_defaults()['varovani'])); if (!$vl) return false; $n = pr_norm($title . ' ' . $text); return (bool)pr_hits($vl, $n, pr_tokens($n)); }
/* 2.84: citlivé slovo se hledá jako začátek slova bez háčků, proto „premiér“ našlo i filmovou premiéru, „popra“ slovo popřál a „poslan“ poslání.
   Vrací true, jen když KAŽDÝ výskyt má prokazatelně jiný význam; při pochybnosti zpráva dál čeká na schválení. */
function pr_jiny_vyznam($stem, $all) {
  $t = mb_strtolower((string)$all, 'UTF-8'); $k = pr_norm($stem); if (!in_array($k, ['premier', 'popra', 'poslan'], true)) return false;
  if ($k === 'premier') $t = preg_replace('/(?<![\p{L}\p{N}])premier league(?![\p{L}\p{N}])/u', ' ', $t);
  $sl = preg_split('/[^\p{L}\p{N}]+/u', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [];
  $umeni = (bool)preg_match('/(?<![\p{L}\p{N}])(film|kin(o|a|ech|ům|u)(?!\p{L})|divad|seriál|inscenac|muzikál|režis|opern|opera|opeře|balet|komedi)/u', $t);
  foreach ($sl as $i => $w) { if (strncmp(pr_norm($w), $k, strlen($k)) !== 0) continue;
    if ($k === 'popra') { if (preg_match('/^(popř[áe]|poprask|popraš|popravdě$)/u', $w)) continue; return false; }
    if ($k === 'poslan') { if (preg_match('/^(poslání|posláních?|posláním|poslán[aoy]?|poslan[ýáéíou]\p{L}*)$/u', $w)) continue; return false; }
    if (preg_match('/^premiér(u|ou|ách|ám|ami|ov(ý|á|é|ou|ého|ém|ému|ých|ým|ými|aný|aná|ané))$/u', $w) || $w === 'premiéře') continue;   /* tyto tvary má jen premiéra díla */
    /* „premiéra“, „premiéry“ může být i politik: uznáme jen v textu o filmu nebo divadle a ne před jménem */
    if ($umeni && preg_match('/^premiér(a|y)$/u', $w) && !preg_match('/(?<!\p{L})[Pp]remiér(a|y)\s+(?:\p{Lu}\p{Ll}+\s+)?\p{Lu}\p{Ll}+/u', (string)$all)) continue;
    return false; }
  return true; }
/* ---------- třídění jedné zprávy (s vysvětlením) ---------- */
/* 2.90: „premiér“ je i předseda vlády, Cannes a Karlovy Vary jsou i města – do rubriky Film patří, jen když je řeč o filmu, divadle nebo festivalu */
const PR_FILM_DVOJI = ['premiér', 'cannes', 'karlovy vary'];
function pr_je_film($all) { return (bool)preg_match('/(?<![\p{L}\p{N}])(film|kin(?:o|a|ech|ům|u|em)(?!\p{L})|seriál|režis|herec|hereč|herc|festival|snímek|snímk|premiér(?:a|u|y|ou|ě|e)?\s+(?:film|seriál|snímk|pohádk|komedi|inscenac))/iu', (string)$all); }
function pr_classify($title, $text, $def = 'domaci', $o = []) {
  $R = pr_load(); $B = $R['body'];
  $nt = pr_norm($title); $nx = pr_norm($text); $tt = pr_tokens($nt); $tx = pr_tokens($nx);
  $ids = array_column($R['rubriky'], 'id'); $byId = []; foreach ($R['rubriky'] as $i => $r) { $r['poradi'] = $i; $byId[$r['id']] = $r; }
  if (!isset($byId[$def]) || empty($byId[$def]['on'])) $def = isset($byId['domaci']) ? 'domaci' : $ids[0];
  /* výchozí rubrika kanálu (např. Počasí, Sport) platí jen s důkazem: když v nadpisu ani textu není žádné její klíčové slovo,
     zpráva se nezařadí do úzké rubriky jen proto, že ji kanál přinesl (dříve skončil třeba spor miliardářů v Počasí) */
  if ($def === 'film' && !pr_je_film($title . ' ' . $text)) $byId['film']['kw'] = array_values(array_diff($byId['film']['kw'], PR_FILM_DVOJI));
  if (!in_array($def, ['domaci', 'region', 'zahranici', 'ostatni'], true) && !empty($byId[$def]['kw'])
      && !pr_hits($byId[$def]['kw'], $nt, $tt) && !pr_hits($byId[$def]['kw'], $nx, $tx) && isset($byId['domaci']) && !empty($byId['domaci']['on'])) $def = 'domaci';
  $sc = []; $why = []; $film = pr_je_film($title . ' ' . $text);
  foreach ($R['rubriky'] as $r) { if (empty($r['on'])) continue; if ($r['id'] === 'film' && !$film) $r['kw'] = array_values(array_diff($r['kw'], PR_FILM_DVOJI));
    $ht = $r['kw'] ? pr_hits($r['kw'], $nt, $tt) : []; $hx = $r['kw'] ? array_values(array_diff(pr_hits($r['kw'], $nx, $tx), $ht)) : [];
    $s = $B['nadpis'] * count($ht) + $B['text'] * count($hx) + ($r['id'] === $def ? $B['vychozi'] : 0);
    $sc[$r['id']] = $s; $why[$r['id']] = ['nadpis' => $ht, 'text' => $hx, 'vychozi' => $r['id'] === $def]; }
  /* nejvyšší body; při shodě vyhrává výchozí rubrika kanálu, potom ta, která je v seznamu výš */
  $best = $def; $bs = $sc[$def] ?? 0;
  foreach ($R['rubriky'] as $r) { $id = $r['id']; if (!isset($sc[$id]) || $id === $def) continue; if ($sc[$id] > $bs) { $best = $id; $bs = $sc[$id]; } }
  /* účel zprávy a citlivost */
  $all = $title . ' ' . $text; $na = pr_norm($all); $ta = pr_tokens($na);
  $warn = pr_hits($R['varovani'], $na, $ta); $joy = pr_hits($R['radost'], $na, $ta);
  if ($warn && !pr_varovani_smi($title, $text, $R)) $warn = [];
  $p = $warn ? 'varovani' : ($joy ? 'radost' : 'info');
  $sens = array_values(array_filter(pr_hits($R['citliva'], $na, $ta), function ($k) use ($all) { return !pr_jiny_vyznam($k, $all); }));
  if ($R['zkratky_stran']) { $re = '/(?<![\p{L}\p{N}])(' . implode('|', array_map(function ($z) { return preg_quote($z, '/'); }, $R['zkratky_stran'])) . ')(?![\p{L}\p{N}])/u'; if (preg_match($re, $all, $m)) $sens[] = $m[1]; }
  /* moderátor */
  $host = $byId[$best]['host'] ?? 'tereza';
  $vik = !empty($o['vikend']) ? $R['vikend_host'] : '';
  if ($vik && $best !== 'sport' && ($best === 'kultura' || $p === 'radost' || !empty($why['kultura']['nadpis']) || !empty($why['kultura']['text']))) $host = $vik;
  /* vysvětlení lidskou řečí */
  $r = $byId[$best]; $parts = [];
  if ($best !== $def && ($why[$best]['nadpis'] || $why[$best]['text'])) { if ($why[$best]['nadpis']) $parts[] = 'nadpis obsahuje „' . implode('“, „', $why[$best]['nadpis']) . '“ (' . $B['nadpis'] . ' b. za slovo)'; if ($why[$best]['text']) $parts[] = 'text obsahuje „' . implode('“, „', $why[$best]['text']) . '“ (' . $B['text'] . ' b. za slovo)';
    $duvod = 'Rubrika „' . $r['n'] . '“ – ' . implode(' a ', $parts) . ' = ' . $bs . ' b., výchozí rubrika kanálu „' . $byId[$def]['n'] . '“ má ' . ($sc[$def] ?? 0) . ' b.'; }
  else $duvod = 'Rubrika „' . $r['n'] . '“ – zůstává výchozí rubrika kanálu' . (($sc[$def] ?? 0) > 0 ? ' (' . ($sc[$def]) . ' b.)' : '') . '; žádná jiná rubrika nezískala víc bodů.';
  return ['c' => $best, 'n' => $r['n'], 'body' => $sc, 'shody' => $why, 'duvod' => $duvod, 'p' => $p, 'p_slova' => $warn ?: $joy, 'citliva' => (bool)$sens, 'citliva_slova' => array_values(array_unique($sens)), 'host' => $host];
}

/* ---------- úprava titulku ---------- */
function pr_title($t) {
  $R = pr_load()['titulek']; $t = html_entity_decode(strip_tags((string)$t), ENT_QUOTES | ENT_HTML5, 'UTF-8'); $t = trim(preg_replace('/\s+/u', ' ', $t));
  foreach ($R['predpony'] as $p) { if ($p !== '' && mb_stripos($t, $p) === 0 && mb_strlen($t) > mb_strlen($p) + 8) { $t = ltrim(mb_substr($t, mb_strlen($p)), " \t-–—:"); } }
  if (!empty($R['odstranit_zdroj'])) {
    $t = preg_replace('/\s*\((?:foto|video|foto a video|audio|galerie)\)\s*$/iu', '', $t);
    foreach ($R['zdroje'] as $z) { $q = preg_quote($z, '/'); $n = preg_replace('/\s*[|–—-]\s*' . $q . '\s*$/iu', '', $t); if ($n !== $t && mb_strlen($n) >= 12) { $t = $n; break; } }
    $n = preg_replace('/\s*[|–—-]\s*[\p{L}\p{N}-]{2,30}\.(?:cz|sk|com|eu|org|net)\s*$/iu', '', $t); if (mb_strlen($n) >= 12) $t = $n; }
  /* celý titulek velkými písmeny → běžná velikost písmen */
  if (!empty($R['opravit_velka'])) { preg_match_all('/\p{L}/u', $t, $L); $all = count($L[0]); if ($all >= 12) { preg_match_all('/\p{Lu}/u', $t, $U); if (count($U[0]) / $all > 0.7) { $t = mb_strtolower($t, 'UTF-8'); $t = mb_strtoupper(mb_substr($t, 0, 1), 'UTF-8') . mb_substr($t, 1); } } }
  $max = (int)$R['max']; if (mb_strlen($t) > $max) { $c = mb_substr($t, 0, $max - 1); $sp = mb_strrpos($c, ' '); if ($sp !== false && $sp > $max * 0.6) $c = mb_substr($c, 0, $sp); $t = rtrim($c, " ,;:–—-.") . '…'; }
  return trim($t, " \t\n\r\"'");
}

function pr_greeting($hour) { $R = pr_load()['pozdrav']; $w = $R[0]['slovo'] ?? 'Dobrý den'; foreach ($R as $q) if ($q['od'] <= $hour) $w = $q['slovo']; return $w; }

/* ---------- obrázky: seznam souborů (jeden zdroj pravdy pro web i studio) ---------- */
function pr_img_root() { return dirname(__DIR__); }
function pr_upload_dir($k) { $d = pr_img_root() . '/data/obrazky/' . ($k === 'regiony' ? 'regiony' : 'rubriky'); if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }
function pr_images() {
  static $M; if ($M) return $M; $R = pr_load(); $hid = array_flip($R['skryte']); $root = pr_img_root();
  $M = ['rubriky' => [], 'regiony' => []];
  foreach (glob("$root/img/rubriky/*.{jpg,webp,png}", GLOB_BRACE) ?: [] as $f) { $b = basename($f); if (!preg_match('/^([a-z0-9]+)(?:-(\d+))?\.(jpg|webp|png)$/', $b, $m)) continue;
    $M['rubriky'][$m[1]][] = ['f' => $b, 'u' => 'img/rubriky/' . $b, 'up' => 0, 'skryt' => isset($hid[$b]), 'n' => (int)($m[2] ?: 1)]; }
  foreach (glob(pr_upload_dir('rubriky') . '/*.{jpg,webp,png}', GLOB_BRACE) ?: [] as $f) { $b = basename($f); if (!preg_match('/^([a-z0-9]+)-u[a-z0-9]+\.(jpg|webp|png)$/', $b, $m)) continue;
    $M['rubriky'][$m[1]][] = ['f' => $b, 'u' => 'api/pravidla.php?a=obr&k=rubriky&f=' . $b, 'up' => 1, 'skryt' => isset($hid[$b]), 'n' => 900 + (int)(filemtime($f) % 100000)]; }
  foreach ($M['rubriky'] as &$L) usort($L, function ($a, $b) { return $a['n'] <=> $b['n']; }); unset($L);
  /* regiony: nahraná fotografie má přednost před vestavěnou */
  foreach (glob("$root/img/regiony/*.{jpg,webp,png}", GLOB_BRACE) ?: [] as $f) { $b = basename($f); if (preg_match('/^([A-Z]{2,3})\.(jpg|webp|png)$/', $b, $m)) $M['regiony'][$m[1]] = ['u' => 'img/regiony/' . $b, 'up' => 0]; }
  $best = []; foreach (glob(pr_upload_dir('regiony') . '/*.{jpg,webp,png}', GLOB_BRACE) ?: [] as $f) { $b = basename($f); if (preg_match('/^([A-Z]{2,3})-u[a-z0-9]+\.(jpg|webp|png)$/', $b, $m) && (!isset($best[$m[1]]) || filemtime($f) > $best[$m[1]][0])) $best[$m[1]] = [filemtime($f), $b]; }
  foreach ($best as $k => $v) $M['regiony'][$k] = ['u' => 'api/pravidla.php?a=obr&k=regiony&f=' . $v[1], 'up' => 1];
  return $M; }

/* uložení nahraného obrázku: zkontroluje, zmenší, převede na WebP (bez EXIF a skrytého obsahu) */
function pr_store_image($tmp, $kind, $target) {
  if (!is_file($tmp) || filesize($tmp) > 12 * 1048576) return [false, 'Soubor je větší než 12 MB.'];
  $i = @getimagesize($tmp); if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return [false, 'Povolené jsou jen obrázky JPG, PNG nebo WebP.'];
  if ($i[0] * $i[1] > 40000000) return [false, 'Obrázek má příliš mnoho pixelů.'];
  if ($i[0] < 800 || $i[1] < 400) return [false, 'Obrázek je malý – potřebuji aspoň 800 × 400 px.'];
  if ($i[0] / $i[1] < 1.3) return [false, 'Obrázek musí být na šířku (např. 16:9).'];
  $src = $i[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($tmp) : ($i[2] === IMAGETYPE_PNG ? @imagecreatefrompng($tmp) : @imagecreatefromwebp($tmp)); if (!$src) return [false, 'Obrázek se nepodařilo přečíst.'];
  $w = $i[0]; $h = $i[1]; $max = 1600; if ($w > $max) { $nh = (int)round($h * $max / $w); $dst = imagecreatetruecolor($max, $nh); imagecopyresampled($dst, $src, 0, 0, 0, 0, $max, $nh, $w, $h); imagedestroy($src); $src = $dst; }
  $name = $target . '-u' . base_convert((string)time(), 10, 36) . '.webp'; $path = pr_upload_dir($kind) . '/' . $name;
  if (!function_exists('imagewebp') || !imagewebp($src, $path, 82)) { $name = preg_replace('/\.webp$/', '.jpg', $name); $path = pr_upload_dir($kind) . '/' . $name; imagejpeg($src, $path, 84); }
  imagedestroy($src); if (!is_file($path)) return [false, 'Obrázek se nepodařilo uložit.'];
  if ($kind === 'regiony') foreach (glob(pr_upload_dir('regiony') . '/' . $target . '-u*.*') ?: [] as $o) if ($o !== $path) @unlink($o);  /* u regionu zůstává jen nejnovější */
  return [true, $name]; }
function pr_delete_image($kind, $f) { if (!preg_match('/^[A-Za-z0-9]+-u[a-z0-9]+\.(jpg|webp|png)$/', $f)) return false; $p = pr_upload_dir($kind) . '/' . $f; return is_file($p) && @unlink($p); }

/* veřejný výtah pro web: jen to, co divák potřebuje (žádná klíčová slova ani citlivá témata) */
function pr_public() {
  $R = pr_load(); $M = pr_images(); $hid = array_flip($R['skryte']); $o = ['v' => (int)($R['verze'] ?? 1), 'rubriky' => [], 'regiony' => [], 'ohniska' => $R['ohniska'], 'pozdrav' => $R['pozdrav'], 'chovani' => $R['chovani'], 'profily' => $R['profily'], 'hoste' => $R['hoste'], 'dialogy' => array_values(array_filter($R['dialogy'], function ($d) { return !empty($d['on']); }))];
  foreach ($R['rubriky'] as $r) { if (empty($r['on'])) continue; $im = []; foreach ($M['rubriky'][$r['id']] ?? [] as $x) if (empty($x['skryt'])) $im[] = $x['u'];
    $o['rubriky'][] = ['id' => $r['id'], 'n' => $r['n'], 'ico' => $r['ico'], 'obr' => $im]; }
  foreach ($M['regiony'] as $k => $x) $o['regiony'][$k] = $x['u'];
  return $o; }
