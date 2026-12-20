# FreeCZTV 2.42 – GPU renderer scény: výslovná konfigurace, textury, 4 plochy, okraj vlasů (Claude, 2026-12-20)

Větev `claude/review-241` (navazuje na 5b2d6d1 + opravy 2.41b). Linux, OpenGL llvmpipe (software), bez NVENC –
cílem je RTX 4060; rychlost emulace není měřítko. Main/WEDOS beze změny.
Postup (pokyn správce): každá změna 2× prošla – jako senior programátor, pak jako přísný tester; žádné výchozí hodnoty.

## Změny
- **`production/render242.json`** – výslovné nastavení: obraz 1920×1080, yuv420p, BT.709 (colorspace, primaries, trc,
  tv range), GPU (OpenGL 3.3 core, max 4 plochy, 32 kvádrů, filtr linear, okraj vlasů 2 texely), NVENC (p5, hq, high,
  vbr cq 19, 12/16/24 Mb, bf 2, GOP 2 s, spatial AQ), x264 (medium, high, crf 18, bf 2, GOP 2 s), kodek
  `auto_nvenc|nvenc|x264`, max MAE porovnání. `deny_unknown_fields`, každý klíč povinný, rozsahy kontrolované.
- scena238 vyžaduje **NTV_SCENE** a **NTV_RENDER** (bez výchozích hodnot); FFmpeg dostává úplné parametry kodeku,
  `-fps_mode cfr`, vstup RGB plný rozsah a **převod maticí BT.709** (`scale=out_color_matrix=bt709:out_range=tv`) –
  dřív swscale použil BT.601 a soubor nesl značku BT.709 (barevný posun).
- `kodek=nvenc` selže, pokud NVENC nefunguje; `auto_nvenc` přejde na libx264 s hlášením. Výpis: režim, kodek, OpenGL renderer.
- **GPU**: textury se nahrávají jen při změně (generace snímku moderátorky; TexSubImage2D při stejném rozměru),
  při novém záběru se mezipaměť zneplatní (jinak by nový obrázek se stejnou adresou zůstal starý). CLAMP_TO_EDGE,
  bez mipmap, zarovnání 1 B, vypnuté blend/depth/sRGB/dither výslovně.
- **4 plochy** (stěna + až 3 herci), skládání odzadu dopředu – v shaderu i CPU referenci.
- **Okraj vlasů**: u poloprůhledných texelů se barva bere 2 texely blíž ke středu → bez světlého lemu pozadí;
  stejná funkce `vzorek()` v CPU referenci i shaderu (shoda compare).
- editor237 (Test MP4) a scena241.py (`--mode`, `--fps`, `--konfig` povinné) nastavují vše výslovně; Test238/241.cmd
  nastavují NTV_RENDER.
- Nový test: 2 postavy + mediální stěna v režimu compare.

## Ověření
- cargo build/test OK; Python: test_scene241, test_spatial238, test_performance240, test_editor237, test_production236
  – **23/23 OK** v režimech cpu, compare, gpu (test 2 postav jen v compare); sady 2.22–2.30 27/27.
- Tereza 798 snímků, 1920×1080/50: výstup H.264 High, **BT.709 / tv**, 50/1 CFR, 798 snímků, zvuk 15.975 s.
- Compare (linear + okraj vlasů): **699 snímků, max MAE 0.182/255**.
- Synchronizace GPU (kódovaný klip): **453/453 snímků posun 0** včetně návratu z prostřihu.
- Okraj vlasů: světlý lem zmizel (srovnání 2.41 vs 2.42).

## Na RTX (správce): Test238.cmd → Test241.cmd → Test-221.cmd
Ve výpisu musí být „OpenGL NVIDIA…“ a „kodek h264_nvenc“. Zapsat FPS (řádek „gpu h264_nvenc: … fps“) a VRAM.

## 2.43 – pohyb postav po dráze a grafika výroby na mediální stěně
- Formát scény: herec v záběru může mít `track: [{time, position}]` (čas od začátku záběru, metry). Ověření shodně
  v Pythonu (production230) i Rustu (`over_drahu`: ≥ 2 klíče, konečná čísla, ostře rostoucí čas v rozsahu záběru).
- scena238 (CPU i GPU): poloha každý snímek `na_draze` (smoothstep, shodně s motion230.py); záběr s pohybem se
  renderuje každý snímek (mezipaměť podle kamery by jinak pohyb zastavila); billboard se dál natáčí ke kameře.
- rezie222: `prichod` (dlouhé pořady s jeřábem, bez ručních záběrů). scena230 ho provede **jen pro celou postavu**
  (`cela_postava=True`) – poprsí za stolem by „plulo“ vzduchem; dnešní portréty jsou poprsí, proto se nepoužije.
- scena230 `vrstvy=[{soubor, od, do}]` (grafika rezie29) → mediální stěna každého záběru dostane grafiku platnou v jeho
  začátku (`stena_v_case`).
- Testy: Rust `draha_hercu` (2/2), Python 30/30 (+3 pohyb/stěna), render 24/24 v cpu/compare/gpu včetně nového testu
  dráhy v režimu compare (herec zleva ke středu, CPU = GPU).
- Skutečná chůze (kroky, kostra) vyžaduje celopostavový model – další etapa (glTF + skinning na GPU).
