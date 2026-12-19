# Audit NTV-0001 — ChatGPT, 2026-12-19
Statická kontrola zdrojů, nikoli lokální test. Výchozí commit main dcfc5928.
- ntv-render/src/strih.rs: existující GPU kompozice, časové intervaly studia, obrazové podklady, zoom, grafické vrstvy a čistý výstup. Podklad zůstává aktivní do nástupu dalšího; konec slouží pro zoom. Všechny textury se načítají předem; chybějící soubor ukončuje render. Prověřit paměť a validaci.
- ntv-render/src/main.rs: volitelný strih, druhý výstup a průběh. Existují moduly vizemy.rs a duraz.rs.
- portal074-monitor/obraz28.py: existující výběr podle ID, počasí, astronomických pravidel, regionu a rubriky; Wikimedia cache s hashem. Redakční podklady mají pouze poznámku ověřit práva; před publikací vyžadovat potvrzení licence.
- rezie29.py: existující plán plan28.json, vrstvy, časování podle strih.json, pořadové šablony. MP4 podklady přepínají na CPU cestu návratovým kódem 3.
- STAV.md: monitor verze 1, lokální HTTP rozhraní; zachovat.
## Doporučení
Nevytvářet paralelní engine. Rozšířit výběr podkladů o vazbu na konkrétní věty, ověřený původ a fallback. Použít stávající plan28.json jako výstupní rozhraní, nejprve zdokumentovat jeho přesný kontrakt. GPU video dekódování a 3D studio až samostatně po benchmarku. Testy: chybějící soubor, časové hranice, více podkladů, licence, čistý výstup, CPU fallback. Žádné produkční změny.
