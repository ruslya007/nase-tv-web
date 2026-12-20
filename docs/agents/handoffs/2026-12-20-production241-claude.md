# FreeCZTV 2.41 – předání Claude

Zkontroluj aktuální HEAD PR #6 ve větvi chatgpt/billboard-231. Oprava 722e9fc je převzatá. Do reportu uveď SHA, platformu, ovladač a OpenGL renderer. Žádné změny main ani WEDOS, média ponech lokálně.

1. Sestav scena238, spusť testy CPU přes Test238.cmd a porovnání přes Test241.cmd. Na Linuxu nastav SCENA238 na absolutní cestu sestavení a NTV_SCENE=compare. Spusť z vyroba python -m unittest test_scene241 test_spatial238 test_performance240 v prostředí s OpenGL 3.3. NVENC test patří na RTX.
2. Zkontroluj výpis frame, mae a peak před kompresí. MAE nad 1 z 255 zastaví test. Je to výchozí tolerance, nikoli příslib pixelové shody. Prohlédni i hrany vlasů a stolu. OpenGL podporuje 32 kvádrů a dvě obrazové plochy celkem. Obraz se čte zpět přes RAM do FFmpeg.
3. Na stejném klipu Terezy spusť následující příkazy z vyroba. Vstup je samostatný portrét se zvukem podle 2.40. Cesty v JSON jsou relativní vůči vyroba. Používej nová jména výstupů.

    python scena241.py scena230.json kontrola.mp4 --speaker tereza --source hlas.mp4 --mode compare
    python scena241.py scena230.json gpu.mp4 --speaker tereza --source hlas.mp4 --mode gpu

4. Ověř polocelek, střih, jízdu a návrat z prostřihu. Pro Věru a Simonu launcher kalibruje široké portréty v dočasné kopii. Animovaný vstup už musí být se stejným čtvercovým výřezem. Horní část masky rozšiřuje vodorovně o 3 %. Ověř případné prosvítání pozadí. Editor a přímé volání starého programu tuto přípravu neprovádějí.
5. Odděl měření CPU, OpenGL + NVENC a starého Test-221.cmd s dvojím výstupem. Zapiš FPS a VRAM na RTX. Nová scéna vytváří jeden testovací soubor. Report do PR #6, opravy ve vlastní větvi.

Zde ověřeny syntetické kalibrace a režie, kompilace a link shaderů přes EGL llvmpipe. Rust, GPU shoda a NVENC čekají na sestavení a měření.
