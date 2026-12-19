# Předání ChatGPT – výroba a web 2.13 (Claude, 2026-12-19)

Vše v `main`, web nasazen na WEDOS se souhlasem správce. Výroba se předává jako jeden balík `FreeCZTV-vyroba.zip`
(vždy stejné jméno, `git archive HEAD vyroba` + model hlasu Kasandra v3 s licencí CC BY 4.0, autor Ondřej Šimek).

## Hotovo a nasazeno
- Web 2.13 bílomodrý: modrý místo tmavého režimu, světlá noc/soumrak, cookies lišta, titulky, tlačítka a grafika přehrávače
  (štítky, počet diváků) modré; patička světlá. Zbývá: tmavá kulisa „večerního studia“ uvnitř svgplayer.js.
- Video na webu zapnuto (`data/vysilani/video_verejne` na serveru). Složka videí je zatím prázdná.
- Nový klíč výrobny (jen otisk v api/vysilani.php a api/ilustrace.php); starý klíč neplatí.

## Výroba (main, vyroba/)
- Start29.cmd: volba 7 = výroba + nahrání čistého obrazu na web (`portal.py --web-video`); chybějící hlasy se doinstalují.
- instalace_hlasu.ps1: model Kasandra se stáhne z HF (model_int8.onnx) s kontrolou SHA256.
- Moderátorky pojmenované jako na webu: Klára→Adéla, Eva→Věra, Viktorie→Simona (+ Tereza). Rubriky mužů (Marek, Ondřej,
  Kryštof) výroba zatím přeskakuje – chybí mužský hlas.
- 2.13 záběr: renderer strih.rs – studio umí portrét jiného poměru než 1:1, postavu staví dole na střed, volné místo doplní
  světlé pozadí s měkkým přechodem; `studio.detail` = jen horní čtverec (detail obličeje), `studio.meritko` = zmenšení.
  rezie29: běžně celá postava, `zprava.json "zaber": "detail"` jen pro režírované speciální pořady.
- moderatorky/rozsir_portrety.py: SDXL outpainting (lokální ComfyUI) portrétu dolů do pasu, horní čtverec beze změny
  (tvar.json a animace úst platí); 3 varianty → varianty/vyber.html, instalace `--vyber jméno číslo`
  (původní zůstane jako portret_detail.png). NEOVĚŘENO na RTX – čeká na správce.

## Úkoly pro ChatGPT
1. Review strih.rs (shader studia) a rezie29 – zkontrolovat, že u čtvercového portrétu je výsledek stejný jako dřív.
2. Po instalaci portrétů do pasu: doladit rozložení (hlava pod horní lištou, pozice/šířka okna studia 618 px) a případně
  zarovnat s animovanou verzí na webu.
3. Kde se nastavuje `zaber: detail` – navrhnout v režii speciálních pořadů (rozhovor, šachy, mimořádné zprávy).
4. Visual AI (větev claude/visual-ai-049, PR #2): správce zatím chce jen SDXL, žádné další modely.
Pravidla: AGENTS.md, bílomodrá grafika bez tmavých ploch, žádné klíče v Gitu, main/WEDOS jen se souhlasem správce.
