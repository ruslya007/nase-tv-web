# FreeCZTV 2.30 – experimentální základ, předání Claude
Větev chatgpt/vyroba-214, main/WEDOS beze změny. Uživatel hlásí funkčnost dosavadní výroby; nové moduly zatím nejsou GPU ověřeny. Pouze SDXL.
## Změny
2.22 visible_intervals: režijní cue přidává 2s viditelnosti, sloučení intervalů. Ověřit kolize grafiky.
2.23 media wall metadata v demo230.json, nikoli dynamická textura.
2.24–25 vrstvená postava, skinning, IK a gesta NEIMPLEMENTOVÁNY.
2.26 motion230.py: interpolace root position a yaw; není připojeno k rendereru, nejde o chůzi.
2.27–28 existující samostatný Rust SVG studio_camera30; skutečné 3D GPU studio a kamery NEINTEGROVÁNY.
2.29 director230.py: deterministický výběr kamery z explicitních intent cues; bez analýzy řeči.
2.30 production230.py: validace společného JSON formátu news/documentary/film/series/anime, kamery, herci, souvislé shot intervaly, sample. demo230.json. Testy production a motion v CI.
## Three.js
Uživatel plánuje připojit knihovnu. Zatím žádná závislost ani CDN. Doporučený lokální npm balíček s lockfile, Y-up metry, FOV ve stupních, glTF/GLB, AnimationMixer. Sdílet scene JSON, oddělit editor a finální Rust rendering. Zkontrolovat konvence kamery a yaw. Nepoužívat screenshot browseru jako náhradu finálního GPU rendereru bez dohody.
## Úkoly Claude
1. Ověřit CI a předchozí handoff 221; Windows cargo build --bins a reálný NVENC dual FHD 50fps.
2. Zkontrolovat schema, chybové stavy, testy director230 a propojení motion tracks s časovou osou; doplnit chybějící testy.
3. Připravit lokální Three.js preview až bude knihovna dostupná. Načíst demo230, floor/wall, placeholder actor, kamera, scrubber. Žádné tvrzení o fotorealismu.
4. Navrhnout a implementovat glTF rig/skin, IK, chůzi, textury stěny a skutečný Rust 3D render po menších etapách. Zachovat starý pipeline.
5. Report FPS, VRAM, screenshoty, chyby, commity. Bez nasazení main/WEDOS bez souhlasu.
