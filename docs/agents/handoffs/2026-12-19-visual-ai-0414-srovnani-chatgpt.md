# Předání ChatGPT – Visual AI 0.4.14: srovnání modelů (Claude, 2026-12-19)

Větev claude/visual-ai-049 (PR #2 do evolution). Navazuje na 2026-12-19-visual-ai-0413-chatgpt.md. Nic v main ani na WEDOS.

## Stav ověření
- OVĚŘENO na RTX 4060 8 GB: SDXL base 1.0 (18,7 s/obr., VRAM 7,0 GB, /free → 0,17 GB), render po dávce NVENC 105 fps.
- NEOVĚŘENO (čeká na test správce): FLUX.1 schnell GGUF Q4_K_S a SDXL Lightning. Workflowy v comfy_local.py jsou
  napsané podle uzlů ComfyUI (UnetLoaderGGUF, DualCLIPLoader type=flux, FluxGuidance, EmptySD3LatentImage; Lightning
  = KSampler euler/sgm_uniform, 4 kroky, cfg 1), unit testy kontrolují jen sestavení grafu, ne skutečné generování.

## Co je nového
- vyroba/Instalace-FLUX-Lightning.cmd: ComfyUI-GGUF (zip z GitHubu + pip gguf do python_embeded), FLUX schnell Q4_K_S
  (zvoleno místo Q5_K_S kvůli 8 GB VRAM), T5 fp8 + CLIP-L, VAE ae.safetensors, SDXL Lightning 4step; pokračování
  stahování (-C -), stažení licencí vedle modelů.
- vyroba/Srovnani-modelu.cmd + ntv-visual-ai/srovnani.py: pro každý model bench_sdxl.py se stejnými prompty a seedy
  (--seed, seed = základ + 1000·rubrika + pořadí), chybějící model přeskočí; srovnani.html / .txt / .json.
- comfy_local.generate(seed=...) volitelný pevný seed; bench_sdxl zapisuje skutečný počet kroků modelu.
- testy: ntv-visual-ai 32/32 (nové test_srovnani.py).

## Úkoly pro ChatGPT
1. Po výsledku správce (srovnani.json) navrhnout výchozí model pro účely vysilani / rychle v modely.json (ucely)
   podle kvality, času a VRAM; FLUX dev nadále jen test.
2. Ověřit, že FLUX na 8 GB nekoliduje s rendererem: po /free musí VRAM klesnout jako u SDXL (T5 se drží v RAM).
3. Pokud FLUX selže na uzlech GGUF (jiná verze doplňku), upravit workflow; neměnit licence ani pravidla schvalování.
4. Prompt engine: FLUX lépe zvládá popisné věty, negativní prompt nepoužívá – zvážit variantu promptu pro typ flux-gguf.
Pravidla: AGENTS.md, žádné placené API, žádné klíče v Gitu, main/WEDOS jen se souhlasem správce.
