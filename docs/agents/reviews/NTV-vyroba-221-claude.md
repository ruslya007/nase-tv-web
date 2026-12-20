# Kontrola výroby 2.14–2.21 (Claude, 2026-12-20)

Větev `claude/review-vyroba-221` od `chatgpt/vyroba-214` (156a072). Bez změn main/WEDOS. Pouze SDXL, nic nestaženo.

## Ověřeno (Linux, llvmpipe CPU – NE RTX)
- `cargo build --release --features portable --bins` OK, `cargo test --bins` 3 + 2 OK; shader studia se kompiluje a běží.
- Python: test_director221 OK, test_rozsir_portrety OK (vč. nových testů).
- Zpětná kompatibilita: 4 moderátorky × export i čistý obraz, výroba 2.13 (main) vs 2.21 se čtvercovým portrétem
  a výchozím nastavením → **pixelově shodné** (max rozdíl 0).
- Portrét do pasu (provizorní prodloužení, ne SDXL): postava stojí dole, hlava menší, ústa synchronní u všech čtyř.
- Režie: detail 1.5–3 s plynule (0.6 s), horní okraj 65, pohyb těla 0.5 (jen spodní část, obličej beze změny).
- Prototyp kamer `studio_camera30`: 6 kamer (front, left, right, wide, wall, crane) – SVG náhledy. Je to samostatný
  perspektivní náhled krabic, **není** to integrovaný 3D renderer ani video.
- Rychlost na CPU 640×360/25: 116–134 snímků/s; 1280×720: ~21 snímků/s. RTX čísla čekají na Test-221.cmd.

## Nalezené chyby a opravy (v této větvi)
- **P1 Věra a Simona mají portrét 1672×941**, instalace portrétu do pasu je (správně) odmítala → nová `kalibruj()`:
  čtverec kolem hlavy, posun všech x v tvar.json (hlava, oči, duhovky, ústa), originály jako portret_puvodni.png /
  tvar_puvodni.json; volá se automaticky před outpaintingem, `--kalibruj` samostatně. Test KalibraceTests.
  Ověřeno renderem: oči, mrkání i ústa sedí po posunu.
- **P1 Posun okna (`rect`) odkrýval podklad za studiem** (oranžový pruh fotky). Shader nově vyplní sjednocení výchozího
  a pohyblivého obdélníku světlým pozadím studia (`studioBase`).
- **P1 Režisér 2.21 reagoval jen na `porad`**, skutečné zprávy mají rubriku v `c` → `direct()` bere `porad` nebo `c`.
  Test RubrikaTests.
- **P1 Prototyp kamer byl tmavý** (#101c29, tmavé objekty) – porušení bílomodrého pravidla → světlé pozadí, světlé
  materiály, měkčí stínování.
- Nový `vyroba/Test-221.cmd` + `portal074-monitor/test221.py`: 4 moderátorky × 3 scénáře (213 / pas / rezie),
  1920×1080 50 fps, FPS, špička VRAM, ffprobe obou výstupů, snímky, náhledy 6 kamer → `vyroba/test221/`.

## Zbývá (P2)
- Rust neověřuje pořadí a hodnoty `zabery` (spoléhá na director221.validate v Pythonu); přímý JSON s neseřazenými
  záběry by skákal. Doporučení: seřadit a odfiltrovat NaN v Comp::new.
- `rect` se může překrýt s pevnými grafickými vrstvami (lišta 0–30 px, patička 660–720) – validace hlídá jen plochu
  1280×720. Doporučení: v director221.validate omezit y ≥ 30 a y+h ≤ 660 a x+w ≤ 618 + rezerva, nebo vrstvy posouvat.
- Pohyb těla je horizontální warp spodní třetiny (sin 1.7 rad/s, ±0.8 %), na reálném SDXL portrétu ověřit, že
  nevlní okraje saka/ruce. Skutečná gesta vyžadují rig (viz níže).
- Detail u čtvercového portrétu nic nedělá (v = 1) – v pořádku, ale režisér by ho neměl plánovat bez portrétu do pasu.

## Doporučení pro 3D studio (6 kamer)
Postup: (1) studio jako glTF (stůl, stěna, obrazovka) renderované v ntv-render přes stejný GL kontext; (2) moderátorka
nejdřív jako billboard s alfa maskou (maska.png už existuje) umístěný v prostoru – kamery pak mají správnou
perspektivu bez riggingu; (3) později 2.5D: hloubková mapa portrétu (lokálně, bez nových modelů nelze – vyžaduje
souhlas správce), (4) plný rig/IK až s vlastním 3D modelem postavy. Střih kamer řídit stejnou timeline jako `zabery`.

## Čeká na správce
`vyroba/Test-221.cmd` na RTX 4060 → poslat `test221/vysledek221.txt` a `test221/vysledky221.json`.
