# Kontrola FreeCZTV 2.31–2.40 (Claude, 2026-12-20)

Kontrolováno: `chatgpt/billboard-231` @ **b3ca0fe** (PR #6). Oprava ve větvi `claude/review-240`.
Prostředí: Linux, 2 jádra CPU, bez GPU (llvmpipe). **Windows ani RTX 4060 neověřeny.** Main/WEDOS beze změny.

## Testy
- `cargo test --bin scena238` OK, `cargo build --release --bins` OK (bez varování v scena238).
- Python (Test238 sada): test_editor237, test_production236, test_spatial238, test_performance240 – **20/20 OK, 0 přeskočeno**
  (se sestaveným scena238 běží i 3 integrační testy). Další sady 2.22–2.30: 27/27 OK.
- `node nahled3d/test-camera239.mjs` OK.

## Skutečný render (Tereza, skutečný portrét 1254×1254 + maska.png stejného rozměru)
- Klip moderátorky z původního ntv-render (uloha25, hlas Kasandra, hlásky, bez strih/studia): 720×720, 50 fps,
  798 snímků (15.96 s), 55.7 snímků/s.
- Scéna (scena230 z plánu rezie222, news30): front 0–5 s (střih) → **prostřih bez moderátorky** wall 5–8 s →
  left 8–12 s (**jízda**) → wide 12–15.96 s.
- `performance240.py … --fps 50` → kontrola240.mp4: H.264 1920×1080, 50/1, **798 snímků**, start 0, video 15.960 s,
  AAC 15.975 s. Čas běhu **108 s** (CPU raytracing + libx264, ≈7.4 snímků/s) – NVENC se nepoužívá, scéna je CPU.
- Maska, zakrytí stolem, mediální stěna, prostřih i jízda kamery fungují.

## Synchronizace po prostřihu – ověřeno měřením
Zdrojový klip nahrazen kódovaným videem (každý snímek nese své číslo v barvě, bezztrátově) se stejným zvukem;
po renderu se číslo čte z postavy ve výstupu: **528/528 čitelných snímků přesně posun 0** (před prostřihem,
po návratu z prostřihu i na konci). Časová osa portrétu běží i během prostřihu, zvuk je z téhož klipu a délky sedí.
(Pohled na rty v Full HD je kvůli malé postavě nevhodný pro automatické měření – proto kódování.)

## Nalezená chyba a oprava
- **P1 Billboard měl pevný rozměr 0.9×1.35 m** bez ohledu na portrét → čtvercový portrét natažený na výšku 1.5×,
  Věra/Simona (1672×941) by byly 2.7×. Oprava `scena238.rs`: šířka 0.75 m, výška podle poměru stran; hlava a ramena
  (prvních 0.75 m) nad deskou stolu, delší portrét do pasu pokračuje pod ni. Testy dál OK, render ověřen.
  Věra a Simona mají projít `rozsir_portrety.py --kalibruj` (čtverec kolem hlavy), jinak budou malé.

## Doporučení (P2)
- Kompozice: kamera `front` (z 4.4 m, FOV 40) dává malou postavu; pro zprávy přidat `polocelek` (např. z 3.0 m, FOV 26)
  a použít ho v rezie222 pro detail místo 2D detailu.
- maska.png a portréty nejsou v Gitu (správně) – Test238/Editor237 předpokládají lokální soubory; Test-221 je kopíruje.
- Test238.cmd volá systémový `python` – na Windows použít `portal074-monitor\.venv25\Scripts\python.exe` (Pillow).
- Výkon: CPU scéna ≈7.4 snímků/s na 2 jádrech; i9-13900HX bude rychlejší, ale pro výrobu doporučuji GPU verzi
  (stejný shader přístup jako strih.rs) – další etapa před kostrou postavy.
- Statická maska: okraje vlasů při pohybu hlavy (ntv-render hýbe hlavou ±) mohou být oříznuty – na RTX zkontrolovat
  v detailu; řešení: maska rozšířená o 2–4 % nebo maska z alfa kanálu renderu moderátorky.
