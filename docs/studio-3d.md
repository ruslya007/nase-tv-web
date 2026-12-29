# 3D studio v animovaném vysílání (2.86)

- `src/studio3d/studio.js` + three.js 0.188 (MIT) → `python3 tools/studio3d.py` → `assets/studio3d.js` (asi 150 kB po kompresi). Potom `python3 tools/sestav.py` (otisk verze).
- Stahuje se až po startu vysílání; při úspoře dat vůbec. Vypínač: ⋯ → 3D studio.
- three.js kreslí jen kulisy (stěna, světla, rám obrazovky, stůl). Moderátor je Portrait3D, obraz k tématu je dosavadní SVG scéna vložená do rámu.
- Když zařízení nestíhá (průměr pod 24 snímků/s): menší rozlišení → poloviční počet snímků → stojící obraz. Bez WebGL nakreslený stůl a scéna přes celý obraz.
- Zkouška: `/?fps=1` ukáže snímky za sekundu, `/?3d=1` vynutí 3D i bez grafické karty.
- Moderátoři: `python3 vyroba/moderatorky/foto_web.py` převede portréty výroby na podobu pro web. Tereza, Adéla, Simona a Věra vypadají stejně jako ve videích. Ondřej a Kryštof: SDXL base 1.0 (vymyšlené postavy).
