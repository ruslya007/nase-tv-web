# FreeCZTV 2.40 – předání pro Claude

Prosím zkontroluj aktuální HEAD větve chatgpt/billboard-231 v PR #6. Zapiš přesné SHA do výsledků. Nezasahuj do main ani WEDOS, případné opravy nabídni na vlastní větvi. Nepřidávej portréty, hlasy ani videa do Gitu.

## Co ověřit na Windows

1. Z adresáře vyroba spusť Test238.cmd a následně node nahled3d/test-camera239.mjs. Zkontroluj Cargo test i release build, výsledky všech 20 testů Pythonu a případné přeskočené případy. Předpoklady jsou Rust s nástroji pro portable sestavení, Python s Pillow, FFmpeg s libx264, ffprobe a Node.
2. V test_rust_return_from_cutaway musí být v centru nejdřív červená, pak studio a od snímku 10 modrá. Zelená po návratu znamená zastavenou časovou osu. Další testy kontrolují masku, zakrytí stolem, mediální stěnu a jízdu.
3. Připrav samostatné MP4 moderátorky z původního ntv-render s hlasem a hláskami, bez strih a bez studia. Použij stejný výřez jako portret.png. Ve složce portrétu musí být stejně velká maska.png. Ze scény v Editor237.cmd exportuj JSON s ID tereza, se stejnou délkou a snímkovou frekvencí jako klip. Vlož střih i jízdu. Pro prostřih bez moderátorky nastav v kopii scény u prostředního záběru prázdné pole actors.
4. Spusť z vyroba následující příkaz s vlastními cestami a novým výstupem na NTFS.

    python performance240.py scena230.json tereza portret-se-zvukem.mp4 kontrola240.mp4 --fps 50

5. Porovnej pohyb rtů, mrkání a hlas před a po střihu i na konci. Sleduj okraje vlasů při pohybu hlavy. Maska je statická. Uveď délku, FPS, počet snímků, čas běhu a přesné chyby. Zvlášť zkontroluj původní výrobu přes Test-221.cmd, pokud máš k dispozici vstupy. Výkon CPU scény vykazuj zvlášť od NVENC. Výsledek přidej do PR #6.

## Rozsah a dosavadní ověření

Nová cesta je příkazová pro jednu mluvící postavu. Test MP4 v editoru stále spouští tichou variantu. Animace je převzatá ze vstupního klipu, nevytváří se z textu. Rust spotřebuje RGB snímek i během prostřihu. FFmpeg pak připojí zvuk z téhož klipu. Požaduje se konstantní FPS a shodný počet snímků. Kontrola metadat sama neprokazuje synchronizaci rtů. Bez kreditů a označení není testovací výstup určen k publikaci.

Lokálně prošlo 17 testů Pythonu včetně skutečného FFmpeg na syntetickém klipu a test křivky v Node. Tři integrační testy přeskočeny kvůli chybějícímu sestavení Rustu. Neověřené zůstávají Windows, skutečné portréty, RTX a výsledná synchronizace.
