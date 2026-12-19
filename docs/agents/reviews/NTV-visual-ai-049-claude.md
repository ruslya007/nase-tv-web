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

## Skutečný test u správce – 2026-12-19 21:39 (Windows, RTX 4060 Laptop 8 GB, ovladač 621.47)
Spuštěno: vyroba\Test-visual-ai.cmd (větev claude/visual-ai-049), ComfyUI portable, sd_xl_base_1.0.safetensors.
- Build ntv-render (--bin) OK; testy na Windows: preview30 28/28, visual-ai 28/28.
- SDXL 1344×768, 25 kroků, dpmpp_2m karras: **10/10 ilustrací, 0 chyb, celkem 204,4 s**
  (sport, ekonomika, region, zdravi, kultura × 2). První 28,2 s (načtení modelu), další průměrně **18,7 s** (18,1–20,2).
- VRAM: před 83 MB, **špička 7 013 MB z 8 188**, po dávce 4 645 MB (model zůstává), **po /free 165 MB** (free_ok).
- Předání GPU: render pod stejným zámkem vyroba.lock hned po dávce: VRAM před renderem 165 MiB,
  GPU RTX 4060, **NVENC**, 1920×1080, 50 fps, 506 snímků, export + čistý obraz, **105,4 snímků/s, 2,11× reálný čas**.
- Všechny ilustrace prošly technickou kontrolou (rozlišení, formát, poměr); v archivu NESCHVÁLENÉ (10 ke schválení).
- Neověřeno: vizuální kvalita a vhodnost ilustrací (čeká na správce, ke-schvaleni.html); FLUX a SDXL Lightning (nestaženo).

## Závěr
Lokální výrobna funguje end-to-end na RTX 4060: generování SDXL → archiv → schvalování → plán → Rust GPU render (NVENC,
oba Full HD výstupy) se sekvenčním předáním GPU. Bez placeného API. Integrace do běžné výroby až po vizuální kontrole
ilustrací a dořešení P2 (opakování obrázků napříč zprávami).

## 0.4.12 – schvalování ve Studiu (požadavek správce 2026-12-19)
- api/ilustrace.php + lib/ilustrace.php: výroba (klíč výrobny) nahrává náhled JPEG ≤400 kB + metadata a stahuje rozhodnutí;
  Studio (session ntv_ok + token proti CSRF) – seznam, náhledy jen po přihlášení, rozhodnutí, audit (JSON Lines, jen přidávání).
  Data v data/ilustrace s GUARD hlavičkou (přímý přístup 404). Nic se nezobrazuje divákům.
- Studio: záložka „🖼 Ilustrace“ (Pořady a výroba) – filtr Čeká/Schválené/Zamítnuté/Vše, Schválit / Zamítnout (důvod) /
  Stáhnout z vysílání (důvod) / Znovu schválit, zapnutí a vypnutí automatického schvalování se jménem.
- Automatické schvalování (rozhodnutí správce, včetně ilustrací s obličeji): licence modelu pro vysílání, ILUSTRACE AI,
  technická kontrola, rubrika není blokovaná. Podpis v auditu „automaticky (pravidlo zapnul <jméno>, <datum>)“.
  Server přijme od výroby jen změnu čeká → automaticky schváleno; lidské rozhodnutí nepřepíše. FLUX dev schválit nejde (server i archiv).
- vyroba/ntv-visual-ai/studio_sync.py: pravidlo → auto-schválení → nahrání náhledů → převzetí rozhodnutí do archivu.
- Ověřeno lokálně (PHP 8 + Chrome): přihlášení, CSRF, 401 bez přihlášení, 404 na data, auto-schválení 3 SDXL, FLUX dev zůstal
  čekat a nešel schválit, zamítnutí bez důvodu odmítnuto, stažení a obnovení se propsalo do archivu výroby, audit kompletní.
  Testy visual-ai 29/29. NENASAZENO na WEDOS.
