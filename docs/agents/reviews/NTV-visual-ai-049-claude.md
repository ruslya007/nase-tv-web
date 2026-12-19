# Review Visual AI 0.4.9 → oprava 0.4.10 — Claude, 2026-12-19
Větev: claude/visual-ai-049 (od evolution 91b487d). Bez změn main a WEDOS.

## Ověřeno (skutečně spuštěno)
- evolution 91b487d: visual-ai 12/12, preview30 28/28 testů OK (Linux); CI Linux+Windows zelené.
- Po opravách: visual-ai 22/22 (z toho 10 nových), preview30 28/28.
- build.rs oprava (link-arg-bin=ntv-render) je v evolution (d89ed52) – Windows build ověří Test-visual-ai.cmd.
- Kategorie zpráv na produkci (vzorek 1 658 položek): region 493, domaci 281, sport 253, kultura 122, pocasi 111,
  ekonomika 99, show 86, zdravi 69, film 57, bezpecnost 28, ostatni 21, veda 16, priroda 15, historie 7.

## Simulace (mock) – NEJDE o skutečné generování
- Všechny původní testy ComfyUI jsou mock. bench_sdxl.py jsem proběhl proti napodobenému ComfyUI serveru
  (stejné API: object_info, prompt, history, view, free): tok odeslání → stažení → archiv → přehled → /free funguje.
- Skutečné SDXL na RTX 4060: čeká na správce (Test-visual-ai.cmd). Žádná čísla o rychlosti/VRAM zde nejsou.

## Nálezy a opravy
- P0 schvalování chybělo: archiv vše ukládal neschválené a nic nešlo schválit → generovaný obraz se nikdy nedostal do pořadu.
  Oprava: Archive.approve/reject + schvaleni.py (HTML přehled s náhledy, seznam, schval, zamitni, audit). Schválení vyžaduje
  jméno, text licence a výslovné --potvrzuji-prava; generovaný obraz musí mít ILUSTRACE AI; zamítnutý nejde schválit;
  audit je append-only (SQLite triggery blokují UPDATE/DELETE).
- P0 GPU koordinace: renderer nebyl účastníkem zámku; timeout uvolnil zámek při běžící úloze; model zůstával ve VRAM.
  Oprava: výchozí zámek generování = portal074-monitor/vyroba.lock (stejný jako Zamek výroby → render a generování se
  vylučují, test ověřuje kompatibilitu flock/msvcrt); při chybě/timeoutu /interrupt + /queue clear před uvolněním zámku;
  po dávce vždy /free (unload_models, free_memory). Preview30 render v testu běží přes gpu_lease se stejným zámkem.
- P1 archiv: neatomický zápis (pád → trvalé „Archive corruption“), tichá ztráta odlišných metadat.
  Oprava: dočasný soubor + fsync + os.replace, proudové hashování, limit 512 MiB, odmítnutí symlinků, konflikt metadat
  se vrací (last_conflict) a zapisuje do auditu.
- P1 profily: chyběly rubriky show, film, bezpecnost, ostatni (≈190 zpráv padalo na „domaci“) → doplněny.
  pocasi: generování zablokováno (vlastní datová grafika; pravidlo „žádné vymyšlené předpovědi“), bridge nechá studio.
- P1 comfy_local: /free a /interrupt vrací prázdné tělo → json.load by padal; opraveno. BASE jen lokální (127.0.0.1).
- P2 (neopraveno): generické prompty rubriky → po schválení se jeden obraz opakuje napříč zprávami (uses jen v rámci
  jedné zprávy). Návrh: počítat použití v archivu a preferovat nejméně použité / více variant na rubriku.
- P2: shoda metadat ≠ vizuální relevance; schvalovatel musí obraz vidět (proto HTML přehled).

## Reprodukce
vyroba/ntv-visual-ai: python -m unittest discover
Skutečný test (Windows, ComfyUI běží): vyroba\Test-visual-ai.cmd [checkpoint] → test-visual-ai\vysledek-visual-ai.txt,
test-visual-ai\sdxl\bench.json, ke-schvaleni.html. Instalace: vyroba/ntv-visual-ai/NAVOD-SDXL.txt.
