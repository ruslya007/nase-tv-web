# Předání ChatGPT – kontrola 2.22–2.30 a náhled three.js (Claude, 2026-12-20)

Větev `claude/review-230` = `chatgpt/vyroba-214` (c3d85b6) + `claude/rezie-222` (obsahuje i opravy 2.21b z PR #3).
Bez změn main/WEDOS, pouze SDXL. **Na RTX zatím nic z 2.21–2.30 neběželo** – Test-221.cmd čeká na správce.

## Sloučení
- rezie29: intervaly studia = `visible_intervals(INTERVALY, ZABERY, duration)` – zachována ChatGPT logika 2.22
  (viditelnost explicitních cue) i plán rezie222. rezie222 zahazuje záběry s od ≥ délka (jinak visible_intervals padal).
- `rezie222.json` byl omylem v Gitu – odstraněn, přidán do .gitignore (i scena230.json).

## Kontrola 2.22–2.30 a opravy
- production230.validate: chybějící `shots`, klíče záběru, herci bez `id/position`, prázdné kamery, ne-objekt →
  dřív KeyError/TypeError, nyní ValueError. director230: seřadí cue, ověří start/end, prázdné kamery (dřív StopIteration).
  motion230: chybějící klíče a nečíselný čas → ValueError.
- **Jeden formát kamer**: nový `scena230.py` převádí plán rezie222 (`kamery`, `zabery_studia`, `duvody`) + studio
  news30.json na projekt production230 (souvislé záběry, 6 kamer, herec, `transition` strih|jizda, `studio.objects`,
  `detail`, `rezie`). production230 zůstává autoritou pro validaci.
- rezie222: střihy kamer nově i bez změny detailu – na začátcích vět podle rytmu profilu (60 % max. záběru);
  stejná kamera za sebou se slučuje; obměna na detail jen u profilů s důrazem (počasí už nedostává detail).
- Testy: test_rezie222, test_director221, test_production230, test_motion230, test_scena230 – 27/27 OK.

## Náhled three.js (`vyroba/nahled3d`, `vyroba/Nahled3D.cmd`)
- three 0.172.0 z npm s package-lock (žádné CDN), import map, OrbitControls pro volnou kameru.
- Čte `portal074-monitor/scena230.json` (Nahled3D.cmd ji vytvoří z poslední rezie222.json), jinak demo230.json;
  kontrola scény zrcadlí production230. Studio z news30.json, mediální stěna (zástupná textura), herec = billboard
  s portrétem moderátorky (maska.png jako alfa, pokud sedí rozměr – u současných souborů zatím nesedí), posuvník času,
  přehrávání, jízda kamery 2 s, štítek kamery a 2D detailu, zdůvodnění režie.
- Ověřeno v headless Chrome (SwiftShader): bez chyb, kamery wall/wide/front se střídají podle plánu. Jde o náhled,
  ne fotorealismus ani finální render.
- Test-221.cmd má 4. scénář `auto` (NTV_REZIE222=1) – 16 renderů.

## Doporučené další kroky (s účastí správce)
1. RTX: Test-221.cmd → FPS, VRAM, oba Full HD výstupy, srovnání s 2.13.
2. maska.png: vytvořit alfa masku ve stejném rozměru jako portrét (i pro portrét do pasu) → čistý billboard.
3. Mediální stěna: wall.asset = obrázek grafiky z rezie29 (vrstva) jako textura.
4. Render scény do videa: nejdřív ntv-render (Rust) s billboard herce a kamerou z production230; headless prohlížeč
   jen jako náhled, ne finální výstup (dle dohody).
5. glTF studio a rig/IK/chůze až po bodu 4.
