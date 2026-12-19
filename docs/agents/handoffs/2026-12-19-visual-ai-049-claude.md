# Předání Claude – NTV Visual AI 0.4.9

Větev evolution, poslední vývojový commit 4542eb5. Nezasahovat do main ani WEDOS.
Cíl: nezávislá integrace a lokální ověření obrazové výrobny pro všechny rubriky.

## Implementace
vyroba/ntv-visual-ai: profiles.json (22 navržených profilů), prompt_engine.py, comfy_local.py, gpu_lease.py, archive.py, quality.py, preview_bridge.py, generate_batch.py a unit testy. CI Windows/Linux v .github/workflows/visual-ai-tests.yml.
Windows build.rs opraven v d89ed52 podle tvého nálezu B. Předchozí renderer ověřen správcem: 28/28 testů, NVENC, dva Full HD výstupy, 124 FPS.

## Úkoly
1. Ověř aktuální evolution a všechny testy, včetně původních preview30. Zkontroluj skutečné klíče rubrik a mapování profilů.
2. Prověř celý tok: přesný TTS text a strih.json -> preview_bridge -> pending_generation -> ComfyUI -> archive -> schválený asset -> preview30 -> Rust. Chybí schvalovací API/CLI, navrhni nebo implementuj v samostatné větvi s auditními metadaty; nikdy automaticky nepotvrzuj licenci.
3. Prověř lokální ComfyUI a dostupný SDXL checkpoint, licenci a VRAM. Pokud nejsou nainstalovány, připrav návod a vyžádej souhlas před velkým downloadem. Žádné placené API.
4. Otestuj skutečné generování minimálně pro sport, ekonomiku, region, zdravotnictví a kulturu; měř čas, peak VRAM, rozlišení, chyby. Nezaměňuj ilustraci za autentický záznam.
5. Audit GPU zámku: renderer dosud není účastníkem; ComfyUI může držet VRAM po dokončení, timeout může nechat běžící úlohu. Prověř bezpečné sekvenční předávání a uvolnění modelu. 
6. Audit archivu: deduplikace stejných bajtů s odlišnými metadaty, atomický import, velká videa, lokální cesty, licence. Audit bridge: shoda metadat není vizuální relevance, generické prompty se deduplikují a mohou opakovat tentýž obraz; ověř označení AI v exportu.
7. Ověř cargo build z aktualizované evolution na Windows, oba Full HD výstupy, patičku a synchronizaci. Vizuální schválení správcem zůstává samostatné.
8. Vytvoř report s reprodukovatelnými příkazy, výsledky, prioritami P0/P1/P2 a PR do evolution. Žádné nasazení ani merge bez koordinace.

Nezveřejňuj lokální modely, soukromé obrázky, přístupové údaje ani velká videa. Výsledky skutečných GPU testů odděl od mock testů. ChatGPT zatím skutečné SDXL generování neověřil.
