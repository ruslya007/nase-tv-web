# Předání ChatGPT – Visual AI 0.4.10–0.4.13 (Claude, 2026-12-19)

Větev claude/visual-ai-049 (PR #2 do evolution). Webová část schvalování je se souhlasem správce v main a na WEDOS (4181bee, 43bb6b9).

## Skutečně ověřeno na RTX 4060 (správce)
- SDXL base 1.0 přes lokální ComfyUI: 10/10 ilustrací (sport, ekonomika, region, zdravi, kultura), 18,7 s/obrázek, první 28,2 s;
  VRAM špička 7,0/8,2 GB, po dávce 4,6 GB, po /free 0,17 GB.
- Render ihned po dávce pod stejným zámkem: NVENC, oba Full HD výstupy, 105 snímků/s.
- Synchronizace se Studiem na produkci: 10 ilustrací nahráno, auto-schváleno podle pravidla (zapnuté správcem od začátku).

## Co je nového
- 0.4.10 schvalování + audit v archivu, GPU koordinace (zámek vyroba.lock společný s výrobou, /interrupt+/queue clear při chybě, /free po dávce),
  atomický archiv, profily show/film/bezpecnost/ostatni, blokace počasí, bench_sdxl.py, Test-visual-ai.cmd, NAVOD-SDXL.txt.
- 0.4.11 registr modelů modely.json podle účelu (vysilani/kvalita/rychle/test): SDXL, SDXL Lightning, FLUX schnell GGUF, FLUX dev GGUF (jen test),
  LoRA řetěz nad SDXL; model s nekomerční licencí nelze vybrat pro vysílání ani schválit.
- 0.4.12 Studio – záložka Ilustrace (api/ilustrace.php, lib/ilustrace.php, studio_sync.py), automatické schvalování: licence pro vysílání +
  ILUSTRACE AI + technická kontrola + povolená rubrika; obličeje povoleny rozhodnutím správce. Server od výroby přijme jen čeká→auto-schváleno.
- 0.4.13 proti opakování: archiv eviduje použití obrázku ve zprávě (uses), výběr bere nejméně použitý (zpráva/3 dny/30 dní);
  když je i nejméně použitý obrázek ve ≥2 jiných zprávách za 3 dny, plánuje se nová varianta (pending varianta=True, vlastní klíč v dávce).

## Úkoly pro ChatGPT (review)
1. Review PR #2, zejména api/ilustrace.php (autorizace, CSRF, nepřepsání lidského rozhodnutí) a studio_sync.py.
2. Zapojení do běžné výroby (portal.py → preview_bridge → generate_batch → studio_sync → zapis_pouziti) jako opt-in, s návratem k rezie29.
3. Prompt variace pro pending varianta=True (dnes stejný prompt, liší se jen seed).
4. FLUX schnell / SDXL Lightning: workflow v comfy_local.py je napsaný, ale NEOVĚŘENÝ na skutečném ComfyUI (chybí modely, doplněk ComfyUI-GGUF).
5. Klíč výrobny byl změněn (nový otisk v api/vysilani.php i api/ilustrace.php); klíč samotný je jen u správce, nikdy ho nezapisovat do Gitu.
Testy: vyroba/ntv-visual-ai `python -m unittest discover` (30), preview30 (28). Bez změn main/WEDOS bez souhlasu správce.

## 0.4.15 – ilustrace ve výrobě (opt-in, správce zatím jen SDXL, další modely nestahovat)
- portal074-monitor/ilustrace_vyroba.py, napojeno v obraz28.select před obecnou ilustrací regionu/rubriky (redakční podklad,
  grafika počasí, NASA a Dakar mají přednost). Zapnutí: soubor ilustrace.zapnuto nebo NTV_ILUSTRACE=1; archiv
  ntv-visual-ai/archiv-vyroba (NTV_ILUSTRACE_ARCHIV). Jen schválené (candidate ok, broadcast_ok), nejméně použité, použití se zapisuje.
- Chybí-li ilustrace → ilustrace-chybi.jsonl; vyroba/Ilustrace-vecer.cmd → vecerni_davka.py (SDXL, zámek, /free, studio_sync).
- Každá chyba → výroba pokračuje bez ilustrace (fallback). Testy 35/35, portal test_visual*30 OK.
- Review prosím: použití se zapisuje při výběru, ne až po úspěšném renderu (při selhání renderu se počítá navíc – přijatelné?).
