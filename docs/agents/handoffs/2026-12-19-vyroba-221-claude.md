# Předání Claude – výroba 2.14–2.21
Větev chatgpt/vyroba-214 od main 2.13. Bez změn main/WEDOS. Pouze SDXL.
2.14 instalace portrétu atomicky, kontrola rozměrů a horní oblasti pixel po pixelu; CI Windows/Linux zelené před dalšími změnami.
2.15 NTV_HORNI_OKRAJ (default 0), NTV_MERITKO, šířkový limit u vysokého portrétu.
2.16 zabery_studia [{od,detail,rect?}], smoothstep 0.6 s.
2.17 NTV_POHYB_TELA (default 0): jemný warp dolní části, nikoli kostra ani gesta.
2.18–19 rect keyframes, nikoli skutečná chůze. Grafické vrstvy mají stále pevné rozložení, testovat kolize.
2.20 přenesen samostatný studio_camera30.rs + studios/news30.json z evolution, SVG perspektivní náhled, nikoli integrace do GPU videa. default-run a Windows link exports upraveny.
2.21 NTV_REZIE221=1 volitelný režisér podle porad, ruční timeline má přednost. Testy test_director221.py.
## Úkoly
- Ověřit CI, cargo build/test --bins na Windows, shader skutečně kompilovat. Ověřit, že nové Studio fields neporušují další inicializace.
- Všechny čtyři moderátorky Tereza, Adéla, Věra, Simona: originální čtverec i portrét do pasu; ověřit tvar.json, animaci úst a souřadnice při změně poměru. Některé původní portréty mohou být obdélníkové: současná instalace je bezpečně odmítne, navrhnout kalibraci.
- Ověřit SDXL outpainting, GPU zámek, uvolnění VRAM i při chybě; nevytvářet nové modely.
- Render 1920x1080 50 fps export i čistý obraz, porovnat legacy výstup s 2.13, zkontrolovat přechody, horní okraj 65, pohyb těla 0.5, detail a rect.
- Zkontrolovat validaci timeline i přímého Rust JSON, limity, kolize pevných vrstev s pohyblivým rect, viditelnost studia během režijních pokynů. Ověřit skutečné hodnoty porad.
- Samostatný 3D preview spustit, reportovat, nenazývat integrovaným 3D rendererem. Navrhnout integraci skutečné geometrie, rig, IK a kamery.
- Opravy v samostatné větvi a report s příkazy, FPS, VRAM, screenshoty a P0/P1/P2. Bez nasazení.
