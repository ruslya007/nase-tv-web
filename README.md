# Naše TV – web (statická verze pro hosting WEDOS)

- `index.html` – hlavní stránka pro diváky
- `studio/index.php` – programové studio (administrace), přístup chráněný heslem
- `assets/svgplayer.js` – přehrávač virtuálních moderátorů

Data studia se zatím ukládají jen v prohlížeči.

## Jediný zdroj pravdy: tento repozitář
Platí pro každého, kdo na webu pracuje (člověk i AI asistent):
1. **Upravuje se jen `src/`** (čitelný kód), nikdy přímo `index.html`, `studio/index.php` ani `assets/svgplayer.js` – ty jsou výstup sestavení.
2. Sestavení: `cd tools && npm i` (jednou), pak `python3 tools/sestav.py` (minifikuje skripty a doplní `svgplayer.js?v=otisk`).
3. Commit a `git push` do `main`, teprve potom nasazení na WEDOS (git deploy). Před nasazením záloha.
4. **Na server se nic nenahrává mimo Git** (výjimka: běhová data v `data/`, tajné klíče jako `data/liga/klic.php`, velká videa ve `studio/nahled074/`).
5. Soubor, který na serveru přibyl mimo Git, se nejdřív převezme do repozitáře.

`src/` a `tools/` jsou na webu nepřístupné (`.htaccess`). `src/` vznikl 19. 12. 2026 z nasazené verze (formátování přes prettier); původní vývojové šablony se ztratily, proto mají vnitřní proměnné krátká jména z minifikace.

## Další části ve www (mimo tento repozitář)
`anime/`, `buh/`, `fajnportal/`, `hlasy/`, `medpraktika/`, `oko/`, `ordinace/`, `subdom/` jsou samostatné projekty na stejném hostingu; nasazení Naší TV je nemaže.

## Soukromý náhled výroby videí
`studio/nahled074.php` (jen po přihlášení do studia) – test moderátorky Tereza z domácí výrobny Portal 0.7.4. Video `studio/nahled074/*.mp4` je jen na serveru (adresář chráněn `Require all denied`).
`rozvoj/v1/` – návrh úvodní stránky (zatím neodkazovaný).

## Vysílací API a domácí výrobna
- `api/vysilani.php` – studio zveřejní schválené zprávy (`📡 Zveřejnit na web` na Pultu), domácí výrobna (Windows, Piper + Argos) k nim doplní hlas MP3 s časy slov a strojové překlady, divácká stránka je přehraje.
- Data: `data/vysilani/` (mimo git). Výrobna se přihlašuje hlavičkou `X-NTV-Key` (na serveru je jen hash).

## Předpověď počasí
- `api/pocasi.php?i=0..15` – skutečná sedmidenní předpověď (Open-Meteo.com, CC BY 4.0) pro 14 krajů, Jizerské hory a Krkonoše; stahuje ji server a drží hodinu v mezipaměti, návštěvník se k cizí službě nepřipojuje. Při výpadku zdroje stránka ukáže označená ukázková data.
