# Předání vývoje FreeCZTV (Naše TV) pro ChatGPT

**Ahoj ChatGPT,** během pauzy v práci s tebou se vývojář (prom. lékař Ruslan Bikbulatov) snažil pokračovat přes Claude (Anthropic). Tento dokument shrnuje, co se mezitím udělalo, jak je projekt teď uspořádaný a jak navázat, aby se práce nezdvojovala ani nepřepisovala. Stav k **19. 12. 2026**. Odpovídej mu česky.

---

## 1. Nejdůležitější pravidlo: jediný zdroj pravdy je GitHub

Repozitář: **https://github.com/ruslya007/nase-tv-web**, větev `main`. Web: **freecztv.online** (WEDOS, web UID 1100398, PHP 8.4).

1. **Upravuj jen `src/`** (čitelný kód): `src/index.html` (divácká stránka), `src/studio/index.php` (programové studio), `src/assets/svgplayer.js` (přehrávač). Soubory `index.html`, `studio/index.php` a `assets/svgplayer.js` v kořeni jsou **výstup sestavení**, ručně je neměň.
2. Sestavení: `cd tools && npm i` (jednou), pak `python3 tools/sestav.py`. Minifikuje vložené skripty a doplní `svgplayer.js?v=otisk` (kvůli cache prohlížečů).
3. Commit a `git push` do `main`. Teprve potom nasazení na WEDOS přes **git deploy** z tohoto repozitáře. Před nasazením vždy **záloha**.
4. **Na server nic nenahrávej mimo Git.** Výjimky: běhová data v `data/`, tajné klíče (`data/liga/klic.php`) a velká videa ve `studio/nahled074/`.
5. Soubor, který na serveru přibyl mimo Git, nejdřív převezmi do repozitáře. Přesně to se stalo s tvým `studio/nahled074.php`, který je teď v Gitu.
6. Git deploy **nemaže** cizí složky ve www (`anime/`, `buh/`, `fajnportal/`, `hlasy/`, `medpraktika/`, `oko/`, `ordinace/`, `subdom/`). Jsou to samostatné projekty.

**Pozor:** původní vývojové šablony webu se ztratily. `src/` vznikl 19. 12. zpětně z nasazené verze (prettier), proto mají vnitřní proměnné krátká jména z minifikace. Sestavení ze `src/` bylo ověřeno proti produkci: stejné chování na kanálech Naše TV, Hokej a Kultura, bez chyb, PHP i JS v pořádku.

Podrobnosti jsou v `README.md` v repozitáři.

---

## 2. Co Claude udělal (chronologicky, commity v `main`)

| Commit | Co |
|---|---|
| `01555f5`–`ec9d356` | **Kanál Kultura**: kulturní kartotéka (`assets/kultura_db.js`), V tento den, hudební pořad. Databáze skladeb `assets/hudba/hudba_db.js` (obě vánoční): *Zapalme ohně* (klip oheň → vesmír → zdroj světla) a *Bezpečný brod* (klip z AI obrázků kostela). Klipy (`assets/kultura_klip.js`) jsou scénou přehrávače se stejným rámem a ovládáním jako zprávy. Hokej live a Valhalla jsou skryté v přepínači, kód zůstal. Cache-buster pro `svgplayer.js`. |
| `de820fc` | **Jediný zdroj pravdy**: `src/`, `tools/sestav.py`, převzaté `studio/nahled074.php`, `rozvoj/v1/` (návrh úvodní stránky, zatím bez odkazu), `sitemap.xml`. Pravidla v README. |
| `569bc44` | **Hlasy moderátorek na serveru**: `api/vysilani.php?a=ukoly` slučuje stav víc výroben, které se ozvaly za poslední hodinu (`idx['vyrobny']`). Seznam vydává `audio.voice`. Zápatí zpráv s hlasem Kasandra uvádí autora (CC BY 4.0). |
| `02db371`–`421f687` | **ntv-render** (Rust + OpenGL 3.3, krok 2.1 a 2.2), viz kapitola 4. |

Mimo web vznikly ještě tyto programy, všechny jsou teď v repozitáři ve složce `vyroba/`:

- **`vyroba/hlasy-moderatorek/`**: samostatný doplněk domácí výrobny. Namlouvá zprávy moderátorek (Tereza, Adéla, Věra, Simona) hlasem **Kasandra v3** a nahrává MP3 s časy slov přes `api/vysilani.php?a=hlas`, se stejným klíčem jako stávající výrobna. Stávající výrobnu Marka a Ondřeje (Piper Jirka, překlady Argos) nemění, běží vedle ní. Časy slov počítá z délek hlásek modelu (výstup `/Ceil_output_0`). Model se do repozitáře nedává, viz `MODEL-STAHNOUT.txt`.
- **`vyroba/portal074-monitor/`**: tvůj Portal 0.7.4 doplněný o **lokální monitor výroby** (http://127.0.0.1:8770, fronta, kroky, průběh po snímcích, ETA, přehrání hotového videa, tlačítko „Zpracovat teď“, volba `--vse`). Formát stavu je popsán v `STAV.md`, aby ho mohla vydávat i Rust výrobna.

---

## 3. Moderátorky a hlasy

**Přiřazení fotorealistických portrétů k moderátorkám webu** (vývojář odsouhlasil):

| Web (SVG persona) | Portrét (`vyroba/moderatorky/…`) | Výška hlasu | Tempo |
|---|---|---|---|
| Tereza | `tereza` (1254×1254) | +1,5 půltónu | 0,97 |
| Simona | `klara` (1254×1254) | +2 | 1,02 |
| Adéla | `eva` (1672×941) | +2 | 1,04 |
| Věra | `viktorie` (1672×941) | +1 | 0,98 |

Hlasy jsou nastavené v `vyroba/hlasy-moderatorek/nastaveni_hlasu.ini`: Kasandra v3, výška se posouvá převzorkováním s vyrovnaným tempem a teplo (basy) je +1 dB. **Vývojář chce u žen vyšší hlas, ne nižší.** Nad +3 půltóny hlas zní uměle.

**Pravidla k osobám:** žádná podoba se skutečnými lidmi. Moderátorka podle manželky vývojáře se do veřejného vysílání smí jen s jejím souhlasem, v repozitáři není. Každá moderátorka a každý syntetický hlas musí být viditelně označený jako AI. U hlasu Kasandra je povinné uvést autora (Ondřej Šimek, CC BY 4.0).

---

## 4. ntv-render: GPU výroba videí moderátorek (fáze 2)

Složka `vyroba/ntv-render` (Rust 2021: `gl`, `sdl2` s funkcí `portable`, `png`, `serde_json`). Kostra je převzatá z tvého **Afterglow**, který prokazatelně běží na RTX 4060 vývojáře.

**Úloha (JSON):** `moderatorka` (složka s `portret.png` a `tvar.json`), `zvuk` (WAV), `hlasky` (`[[čas, znak], …]` z Hlas.py), `vystup`, `fps` (50), `vyska` (1080), `prubeh` (soubor pro monitor), `kodek` (`auto`/`nvenc`/`x264`), `zpomaleni`, `od`, `do`.
Snímky bez videa: `ntv-render uloha.json --snimky 0.5,3`.

**`tvar.json`** (souřadnice v pixelech portrétu): `hlava.stred`, `hlava.polomer`. Dále `oci[]` s položkami `vnejsi`, `vnitrni` (koutky), `horni` a `dolni` (výška víček v px) a `duhovka` [x, y, r]. Nakonec `usta` a `styl` (`hlava`, `kyvani`, `dech`, `seed`, `duraz`, `pohled`). Zatím je hotová jen Tereza.

**Shader `src/tvar.frag`** dělá všechno v jednom průchodu, bikubicky (Catmull-Rom) z plného rozlišení portrétu:
- natáčení a kývání hlavy s elipsoidní hloubkou a dýchání (matematika převzatá z tvého `scena.py`),
- mrkání: horní víčko jde po celé šířce, pás řas se posouvá beze změny tloušťky a natahuje se kůže nad ním, spodní víčko se zvedne o 28 %, okraj víčka je vyhlazený dvojím vzorkováním,
- otevření očí po mrknutí (`aper`) a drobné pohyby pohledu (`gaze`).

**Plán pohybů v Rustu** (deterministický podle `seed`):
- nepravidelné pulzy roll a yaw s klidovými pauzami,
- přikývnutí na pozdrav a v delších pauzách řeči,
- mrkání podle **schválené verze 0.2.7**: zavření 60–71 ms, zavřeno 10–14 ms, otevření 102–119 ms, druhé oko o 2 ms později, mrkání v pauzách mezi větami, nejpozději po 5,3 s a nejdříve po 1,45 s; po mrknutí většinou klidné přivření, v 20 % případů důraz.

**Windows:** `vyroba/Zkouska.cmd` sestaví program a vyrenderuje test do `vyroba/test/` (i 6× zpomalený detail mrknutí). Celý výpis uloží do `vyroba/vysledek.txt`. Opravy prostředí, které už jsou v projektu:
- `CMAKE_POLICY_VERSION_MINIMUM=3.5` v `.cargo/config.toml` (CMake 4.x odmítá starý předpis SDL2),
- `advapi32` v `build.rs`,
- export `NvOptimusEnablement`, aby se automaticky vybrala RTX místo Intelu.

**Naměřeno u vývojáře:** RTX 4060, 1080×1080 při 50 fps, x264: 30 s videa za 5,4 s (279 snímků/s, 5,6× rychleji než reálný čas). NVENC selhal kvůli starému ovladači (API 12.2, FFmpeg 9.1 chce ≥ 610). **Vývojář ovladač aktualizoval, NVENC ale zatím nikdo znovu neověřil.**

---

## 5. Co dál (navržený a odsouhlasený plán)

**Fáze 2: renderer**
- **2.3 Ústa:** převést rty, čelist a tváře z `Eva34.py`/`Eva38.py` (Eva-038.zip) do shaderu, řídit je vizémy z časů hlásek.
  - Schválená pravidla: rty se pohybují měkce a táhnou s sebou tváře, bradu a čelist, šířka úst se nemění, viditelné tvary o/e/u/i, sevření rtů u m/b/p, pohyb nesmí být příliš rychlý.
  - Textura zubů: `Mouth.png`.
- **2.4 Gesta a styl:**
  - `tvar.json` pro Kláru, Evu a Viktorii; Eva a Viktorie mají poměr 16:9, ústa a oči je potřeba změřit.
  - Styl podle `Rezie.txt` z FreeCZTV-039: Klára živější, Tereza střídmá.
  - Kývání podle důrazů v řeči (výška hlasu a energie), mírné pohyby hlavy s klidovými pauzami. Ani „vyšetřovatelka“, ani přehnané kývání.
  - Úsměv na začátku a oči otevřené od prvního snímku.
- **2.5 Napojení na Portal a monitor:** `ntv-render` nahradí `scena.py`, hlas půjde z `hlasy_moderatorek` (stejná výška a tempo jako ve vysílání), průběh se zapisuje do `prubeh.json`.

**Fáze 3: videa ve vysílání** (podle tvého auditu 0.7.3)
- API pro nahrání MP4 se samostatným oprávněním a kvótou, s kontrolou typu, délky a vazby na platné ID zprávy a verzi textu.
- Scéna videa v přehrávači, a když video chybí nebo selže, okamžitý návrat na SVG moderátorku.
- Žádný dvojí zvuk, viditelné označení „AI moderátorka“, nejdřív neveřejný náhled ve studiu.

**Fáze 4:** šablony pořadů (počasí, sport, šachy, kulatý stůl, reportér v terénu) a střídání kamer.

---

## 6. Známé chyby a otevřené body

- Kliknutí na tučný titulek zprávy v sekci „Zprávy“ hodí JS chybu `Cannot read properties of undefined (reading 'c')`. Stejně se chová i původní produkce. Zpětný přehled (`#archList a[data-ar]`) funguje.
- **`data/liga/klic.php`** musí vývojář vytvořit na serveru do **9. 1. 2027**. Klíč nesmí být v repozitáři a hlasování v lize je vypnuté.
- V Nočních šachách je natvrdo napsáno „259 partií“. Chybí PGN nejnovějších partií mistrovství světa.
- Kultura: z kartotéky (39 karet) se vystřídá jen pár dní a data výročí by bylo dobré ověřit.
- NVENC po aktualizaci ovladače znovu ověřit spuštěním `Zkouska.cmd`.

## 7. Zásady obsahu (zachovat)

- Reklama vždy označená (REKLAMA), AI obsah vždy označený, zakázaná média se nepřebírají, ve fikci žádní skuteční lidé.
- Žádné logy o uživatelích, cookies a úložiště až po souhlasu, žádná volání třetích stran bez souhlasu.
- Cizí loga, postavy a filmy jen s licencí. Nekopírovat reálné dresy reprezentace ani EA/NHL.
- Commity nemají obsahovat tajné klíče (klíč výrobny je na serveru jen jako hash `VYR_KEY_HASH`).
