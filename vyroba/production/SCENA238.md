# Testovací prostorový render 2.38

Ve vyroba spusťte Test238.cmd. Vyžaduje Cargo, nástroje pro portable build, Python s Pillow, FFmpeg s libx264 a ffprobe. Test vytvoří dočasné barevné plochy, vynutí chybu rozměru masky a zkontroluje deset snímků včetně střihu po pátém. Bez proměnné SCENA238 se integrační test přeskakuje.

Editor237.cmd nabízí Test MP4. Zvolte nový soubor na disku s podporou pevných odkazů (např. NTFS). Vstupy se hledají relativně ke složce vyroba. Vedle portrétu musí být stejně velká maska.png v odstínech šedi, bílá část zůstane viditelná. Grafika stěny může být PNG nebo JPEG.

Samostatné spuštění z vyroba po sestavení

    ntv-render\target\release\scena238.exe scena230.json . test.mp4 50

Používá pouze scénu, nikoli text scénáře. CPU počítá perspektivní obraz pro každý statický záběr. Podporuje střih, billboard otočený ke kameře, kvádry studia a plochu stěny orientovanou podél osy X. Pohyb, interpolace, hlas, obličejová animace, štítky a kredity chybějí. Výstup není určen k publikaci. Původní ntv-render zůstává výchozí. Výkon GPU z tohoto testu nelze vyvozovat.
