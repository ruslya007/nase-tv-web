# Naše TV – web (statická verze pro hosting WEDOS)

- `index.html` – hlavní stránka pro diváky
- `studio/index.php` – programové studio (administrace), přístup chráněný heslem
- `assets/svgplayer.js` – přehrávač virtuálních moderátorů

Stránky jsou sestavené a minifikované z vývojové verze. Data studia se zatím ukládají jen v prohlížeči.

## Vysílací API a domácí výrobna
- `api/vysilani.php` – studio zveřejní schválené zprávy (`📡 Zveřejnit na web` na Pultu), domácí výrobna (Windows, Piper + Argos) k nim doplní hlas MP3 s časy slov a strojové překlady, divácká stránka je přehraje.
- Data: `data/vysilani/` (mimo git). Výrobna se přihlašuje hlavičkou `X-NTV-Key` (na serveru je jen hash).

## Předpověď počasí
- `api/pocasi.php?i=0..15` – skutečná sedmidenní předpověď (Open-Meteo.com, CC BY 4.0) pro 14 krajů, Jizerské hory a Krkonoše; stahuje ji server a drží hodinu v mezipaměti, návštěvník se k cizí službě nepřipojuje. Při výpadku zdroje stránka ukáže označená ukázková data.
