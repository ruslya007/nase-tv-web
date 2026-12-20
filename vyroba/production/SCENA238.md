# Testovací prostorový render 2.38–2.39

Ve vyroba spusťte Test238.cmd. Vyžaduje Cargo, nástroje pro portable build, Python s Pillow, FFmpeg s libx264 a ffprobe. Test vytvoří dočasné barevné plochy, vynutí chybu rozměru masky a zkontroluje deset snímků včetně střihu po pátém. Bez proměnné SCENA238 se integrační test přeskakuje.

Editor237.cmd nabízí Test MP4. Zvolte nový soubor na disku s podporou pevných odkazů (např. NTFS). Vstupy se hledají relativně ke složce vyroba. Vedle portrétu musí být stejně velká maska.png v odstínech šedi, bílá část zůstane viditelná. Grafika stěny může být PNG nebo JPEG.

Samostatné spuštění z vyroba po sestavení

    ntv-render\target\release\scena238.exe scena230.json . test.mp4 50

Používá pouze scénu, nikoli text scénáře. CPU přepočítá obraz při pohybu kamery. Statické snímky a textury v záběru používá opakovaně. Podporuje střih, billboard otočený ke kameře, kvádry studia a plochu stěny orientovanou podél osy X. Pohyb postav, hlas, obličejová animace, štítky a kredity chybějí. Výstup není určen k publikaci. Původní ntv-render zůstává výchozí. Výkon GPU z tohoto testu nelze vyvozovat.

## Jízda kamery 2.39

V editoru na kartě Kamery a stěna rozdělte záběr přes Přidat. Dvojklikem na druhý záběr zvolte jinou kameru a potvrďte jízdu. První záběr vždy začíná ve své cílové poloze. Jízda mění polohu, cíl a zorné pole s pozvolným rozjezdem a zastavením. Trvá nejvýše dvě sekundy a u kratších záběrů končí na jejich hranici. Obsah stěny se mění okamžitě na začátku záběru.

Test238.cmd spouští i test interpolace v Rustu a druhý test MP4 s pohybem stěny v obraze. Křivku náhledu ověřte z vyroba příkazem `node nahled3d/test-camera239.mjs`. Při ověřování používejte stejné časy střihu na hranicích snímků.
