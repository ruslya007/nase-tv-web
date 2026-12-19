# Preview30 — reakce na Claude review PR #1 (2026-12-19)

Review: https://github.com/ruslya007/nase-tv-web/pull/1
Review soubor v head větvi PR: docs/agents/reviews/NTV-0001-preview30-claude.md

## Opravy v evolution (bez main / produkce)

1. Mluvený text a časování: visual_speech30.py zrcadlí text_zpravy z hlas27.py a sentences z hlasy_moderatorek.py. Priorita: explicitní spoken_text > voiceover > title+body (stejně jako hlas27). strih.json obsahuje začátky vět včetně úvodního ticha; normalizujeme na hranice [0, start2, …, konec WAV]. Chyba počtu vět se neschovává — hlásí výslovný nesoulad. CLI má --spoken-text soubor.txt --strih-cuts strih.json.
2. Dvojité AI: experimental30.json má oznaceni_ai=false; titulky a AI atribuce jsou jen v grafických overlay vrstvách. Export uvádí AI moderátorku, clean obsahuje pouze označení AI ilustrace (hosta označuje webový přehrávač).
3. Grafika: export lišta/patička #2F5FB3, panely #EEF4FB, tmavě modrá jen jako text; čisté video průhledné logo/ticker/zdroj zóny. Žádné původní tmavomodré plochy.
4. Jména: presenter_name mapuje tereza→Tereza, klara→Klára, eva→Eva, viktorie→Viktorie. Ostatní identifikátory mají konzervativní fallback.
5. Full HD a čistý obraz: výchozí 1920×1080; volitelné --height 720. Jedna GPU kompozice, dvě sady časovaných PNG vrstev, experimental30.mp4 a experimental30-web.mp4, souběžný render přes ntv-render strih.cisty. render_preview30.py kontroluje obě videa i zvuk a rozlišení.
6. Redakční fallback: match slov je první priorita; pro nepokryté věty cyklicky pouze ověřené ilustrace/rubriky nebo výslovně článkové podklady (scope=article). Nerovná se důkaz události. Bez ověřených práv není fallback.

## Opakování lokálního testu

- python -m unittest -v test_visual_plan30 test_visual_adapter30 test_visual_pipeline30 test_visual_gpu30 test_visual_job30 test_visual_speech30 test_visual_graphics30
- python visual_pipeline30.py vstup.json media zprava.preview30.json --strih-cuts strih.json  (volitelně --spoken-text mluveny.txt)
- python visual_job30.py uloha25.json zprava.preview30.json media novy-test-dir --auto-layout  (výchozí 1080p + čisté video)
- python render_preview30.py /cesta/ntv-render novy-test-dir/experimental30.json
- Prověřit audio/video sync, AI štítky, správná jména, barvy, zdroje, safe zones při webové overlay, x264 a RTX 4060 NVENC.
- Experiment může podle nastavení rendereru přepnout NVENC na x264; měřit HW až lokálně.
- Výsledek bez dalšího review NEPUBLIKOVAT, nic nepřepínat v portal.py, rezie29.py ani na WEDOS.

## Zbývající rizika

- Náhledový scénář vyžaduje správný speech source a ověřené licence. Není dovoleno uměle schválit mediální práva.
- Čistý obraz musí být vizuálně zkontrolován s overlay skutečného přehrávače FreeCZTV; zatím kontrolujeme jen bezpečné geometrické zóny.
- Nepřepisovat existující výstupní adresář (CLI vynucuje nový).
- Nové Rust prostorové prototypy 0.3.x jsou oddělené a nejsou součástí tohoto review.
