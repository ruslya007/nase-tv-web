# Delší zprávy a 3D podklady (2.87)

## Každá čtená zpráva má aspoň 21 vteřin
- Média dovolují vysílat jen titulek (text neopisujeme). Moderátor proto po titulku řekne vlastní souvislosti ze `src/souvislosti.txt`: krátké texty s trvale platnými fakty.
- Téma se pozná podle slov v titulku (pořadí v souboru = přednost), potom podle kraje. Vybírá se text, který zazněl nejdávněji. Když téma chybí, řekne se obecná rada, jak zprávu ověřit.
- Na obrazovce je u zdroje napsáno „souvislosti: Naše TV, připravila AI“. Texty úřadů a hotová videa se nemění, delší zprávy se nedoplňují.
- Přidání tématu: `= klíč | podklad | slova`, pod to věty (170 až 420 znaků). Pak `python3 tools/sestav.py` a `node tools/test_souvislosti.js`.

## Podklady k tématům
- `assets/podklady/<tema>-1.webp` a `-2.webp`: 3D miniatury počítané v Blenderu (Cycles), střídají se po 11 vteřinách. Vyrábí je `vyroba/podklady/sada.py` (`--nahled <tema>` = rychlý náhled do /tmp). Vlastní geometrie, bez cizích modelů a log; pevniny Natural Earth (volné dílo).
- Když se obraz nenačte, zůstane kreslená scéna.

## 3D studio
- Znělka běží na velké obrazovce ve studiu a kamera od ní přejede k moderátorovi. Zprávy střídají čtyři nájezdy kamery.
- Podoba podle pořadu: zprávy, sport, počasí, region, kultura (`stylStudia` v `svgplayer.js`).
- Výstraha ČHMÚ: prostorová mapa krajů, dotčené kraje se zvednou a zbarví podle stupně (`src/studio3d/kraje.json`).
- Šachy zůstávají 2D.
