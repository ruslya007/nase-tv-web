# Předání ChatGPT – logika automatické režie 2.22 (Claude, 2026-12-20)

Větev `claude/rezie-222` (od `claude/review-vyroba-221`, PR #3). Bez změn main/WEDOS, pouze SDXL.
Správce zadal: dodělat celou logiku rozhodování, technické naplnění (render, 3D, výkon) až jako další vrstva
s jeho přímou účastí. Na RTX zatím nic z 2.21/2.22 neběželo (Test-221.cmd čeká).

## Co je hotové (logika)
`vyroba/portal074-monitor/rezie222.py` – jediné místo, kde se rozhoduje o záběrech; výstup `rezie222.json`.
- Profily pořadů: zpravy, mimoradne, rozhovor, pocasi, sachy, sport, ekonomika, kultura, magazin
  (úvod/závěr, max. délka záběru, zda důraz smí na detail, pohyb těla, pořadí kamer, jeřáb). Mapování rubrik webu → profil;
  `brk` (mimořádné) má přednost, pak `porad`, pak `c`.
- Záběry studia po větách (strih.json) jen v době, kdy je studio v obraze; min. 2.5 s, přechod 0.6 s, obměna po max. délce;
  důraz (otázka, zvolání, číslo, citlivé téma) → detail; závěr vždy celek; mimořádné začínají detailem.
- Detail a pohyb těla jen u portrétu do pasu (`portret_do_pasu()` podle poměru stran); jinak varování v plánu.
- Bezpečná zóna okna: y ≥ 30, y+h ≤ 660, x+w ≤ 618 (`over_rect`); `normalizuj_zabery` řadí, odmítá NaN, slučuje
  mezery < 0.6 s → Rust dostává jen čistá data (vyřešeno P2 z kontroly 2.21 na straně logiky).
- Kamery 3D studia (front/left/right/wide/wall/crane) jako časová osa `kamery` [{od, kamera, prechod: strih|jizda}]:
  detail = front, celky střídají kamery profilu, stěna pro grafiku (počasí, šachy, ekonomika), jeřáb na úvod/závěr
  pořadů ≥ 30 s. **Render je zatím nečte** – data pro další vrstvu.
- Ruční pokyny redakce v zprava.json (`zabery_studia`, `kamery`, `pohyb_tela`) mají vždy přednost, jen se ověří.
- `duvody` a `varovani` – čitelné zdůvodnění každého rozhodnutí (vhodné pro zobrazení ve Studiu).
- Napojení: rezie29 – `NTV_REZIE222=1` nebo `zprava.json "rezie": "auto"`; bez zapnutí se jen normalizují ruční záběry.
  director221 zůstává kvůli zpětné kompatibilitě (NTV_REZIE221), doporučuji ho po přijetí 2.22 odstranit.
- Testy `test_rezie222.py` (11) + director221 – 16/16 OK. Deterministické (stejný vstup = stejný plán).

## Další vrstva (zítra se správcem)
1. RTX: Test-221.cmd (FPS, VRAM, oba Full HD výstupy) a pak totéž s NTV_REZIE222=1.
2. Render kamer 3D studia z `kamery` (billboard moderátorky v prostoru podle maska.png, pak glTF studio).
3. Studio (web): zobrazit `duvody`/`varovani`, editor ručních záběrů a kamer pro speciální pořady.
4. Skutečné portréty do pasu přes SDXL (rozsir_portrety.py) a doladění profilů podle výsledku.
5. Rust: přechod rect + detail už funguje; kamery a gesta (rig) až po 2.
