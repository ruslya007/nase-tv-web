"""FreeCZTV 2.54 – tematická pozadí zpráv přes lokální ComfyUI + SDXL (žádné placené API, žádný jiný model).

  python pozadi_sdxl.py                 vygeneruje chybějící pozadí pro všechna témata → media/temata/<id>-N.jpg
  python pozadi_sdxl.py snih doprava    jen vybraná témata
  python pozadi_sdxl.py --znovu snih    přepíše i existující varianty
  python pozadi_sdxl.py --seznam        vypíše témata a stav

Pravidla, prompty a parametry SDXL jsou výslovně v temata_pozadi.json (nic se nebere z výchozích hodnot).
Negativní prompt zakazuje vlajky, hrady, text, loga a lidi. Výsledky jsou ILUSTRACE AI a tak se ve videu i označí.
Náhled všech variant: media/temata/nahled.html – nevhodnou variantu stačí smazat, výroba vezme jinou.
ComfyUI musí běžet na http://127.0.0.1:8188 s checkpointem sd_xl_base_1.0.safetensors (stejně jako rozsir_portrety.py).
"""
import json, sys, time, urllib.request, hashlib
from pathlib import Path
from PIL import Image
for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")

R = Path(__file__).resolve().parent
def _najdi_comfy():
    """ComfyUI: NTV_COMFY (např. http://127.0.0.1:8188), jinak přenosná verze 8188 nebo ComfyUI Desktop 8000."""
    import os, urllib.request
    kandidati = [os.getenv("NTV_COMFY", "").rstrip("/")] if os.getenv("NTV_COMFY") else []
    kandidati += ["http://127.0.0.1:8188", "http://127.0.0.1:8000"]
    for u in kandidati:
        try:
            urllib.request.urlopen(u + "/system_stats", timeout=3).read(); return u
        except OSError:
            continue
    return kandidati[0]
API = _najdi_comfy()
P = json.loads((R / "temata_pozadi.json").read_text(encoding="utf-8"))
SD = P["sdxl"]
OUT = R / "media" / "temata"
VYSTUP = (1920, 1080)   # cílová velikost JPEG (render je 1920×1080)
JPEG_KVALITA = 92


def req(path, data=None):
    body = None if data is None else json.dumps(data).encode()
    r = urllib.request.Request(API + path, body, {"Content-Type": "application/json"} if body else {})
    with urllib.request.urlopen(r, timeout=60) as f:
        b = f.read()
        return json.loads(b) if b.strip().startswith((b"{", b"[")) else b


def workflow(prompt, seed, styl):
    n = lambda c, **i: {"class_type": c, "inputs": i}
    return {"1": n("CheckpointLoaderSimple", ckpt_name=SD["checkpoint"]),
            "2": n("EmptyLatentImage", width=SD["sirka"], height=SD["vyska"], batch_size=1),
            "3": n("CLIPTextEncode", text=prompt + styl, clip=["1", 1]),
            "4": n("CLIPTextEncode", text=SD["negativni"], clip=["1", 1]),
            "5": n("KSampler", model=["1", 0], positive=["3", 0], negative=["4", 0], latent_image=["2", 0], seed=seed,
                   steps=SD["kroky"], cfg=SD["cfg"], sampler_name=SD["sampler"], scheduler=SD["scheduler"], denoise=1.0),
            "6": n("VAEDecode", samples=["5", 0], vae=["1", 2]),
            "7": n("SaveImage", images=["6", 0], filename_prefix="NTV/pozadi")}


def generuj(prompt, seed, styl):
    pid = req("/prompt", {"prompt": workflow(prompt, seed, styl)})["prompt_id"]
    for _ in range(900):                       # max. 15 minut na obrázek
        h = req("/history/" + pid)
        if pid in h and h[pid].get("outputs"):
            img = h[pid]["outputs"]["7"]["images"][0]
            data = req(f"/view?filename={img['filename']}&subfolder={img['subfolder']}&type={img['type']}")
            from io import BytesIO
            return Image.open(BytesIO(data)).convert("RGB")
        if pid in h and h[pid].get("status", {}).get("status_str") == "error":
            raise RuntimeError("ComfyUI hlásí chybu: " + json.dumps(h[pid]["status"])[:500])
        time.sleep(1)
    raise TimeoutError("SDXL nedokončil obrázek do 15 minut")


def svetlost_ok(im):
    """Bílomodrá grafika: příliš tmavý obrázek se zahodí a zkusí se jiný seed."""
    g = im.convert("L").resize((64, 36))
    return sum(g.getdata()) / (64 * 36) >= 105


def nahled():
    rows = ["<!doctype html><meta charset=utf-8><title>Tematická pozadí</title>"
            "<style>body{font-family:sans-serif;background:#eef4fb}img{width:384px;margin:4px;border:2px solid #bcd}</style>"
            "<h1>Tematická pozadí (ILUSTRACE AI)</h1><p>Nevhodný obrázek smažte, výroba použije jinou variantu.</p>"]
    for t in P["temata"]:
        fs = sorted(OUT.glob(t["id"] + "-*.jpg"))
        if fs:
            rows.append(f"<h2>{t['id']}</h2>" + "".join(f"<img src='{f.name}' title='{f.name}'>" for f in fs))
    (OUT / "nahled.html").write_text("".join(rows), encoding="utf-8")


def main():
    a = sys.argv[1:]
    znovu = "--znovu" in a
    ids = [x for x in a if not x.startswith("--")]
    zname = {t["id"] for t in P["temata"]}
    for i in ids:
        if i not in zname:
            raise SystemExit(f"Neznámé téma: {i}. Platná: {', '.join(sorted(zname))}")
    if "--seznam" in a:
        for t in P["temata"]:
            print(f"{t['id']:12} {len(list(OUT.glob(t['id'] + '-*.jpg')))} vygenerováno, záloha: {t.get('obrazek') or '-'}")
        return
    try:
        req("/system_stats")
    except OSError:
        raise SystemExit("ComfyUI neběží (zkoušeno 127.0.0.1:8188 i :8000). Spusťte ComfyUI a počkejte, až vypíše adresu; jiný port nastavte: set NTV_COMFY=http://127.0.0.1:PORT")
    OUT.mkdir(parents=True, exist_ok=True)
    for t in P["temata"]:
        if ids and t["id"] not in ids:
            continue
        prompty = t.get("prompty") or [t["prompt"]]          # 2.60: téma může mít více promptů (každá varianta jiné místo)
        for v in range(1, t.get("variant", SD["variant"]) + 1):
            cil = OUT / f"{t['id']}-{v}.jpg"
            if cil.exists() and not znovu:
                continue
            base = int(hashlib.sha256(f"{t['id']}-{v}".encode()).hexdigest()[:8], 16)
            for pokus in range(4):
                seed = base + pokus * 7919
                print(f"{t['id']} varianta {v} (seed {seed})...", flush=True)
                zab = SD.get("zabery") or [""]
                # 2.64: pestrost – prompt (místo) × záběr (úhel, kompozice) se střídají, každá varianta má jiný seed
                prompt = prompty[(v - 1) % len(prompty)] + ", " + zab[((v - 1) // len(prompty)) % len(zab)]
                im = generuj(prompt, seed, t.get("styl", SD["styl"]))
                if svetlost_ok(im):
                    break
                print("  příliš tmavé, zkouším jiný seed", flush=True)
            im.resize(VYSTUP, Image.LANCZOS).save(cil, "JPEG", quality=JPEG_KVALITA)
    req("/free", {"unload_models": True, "free_memory": True})
    nahled()
    print("Hotovo:", OUT / "nahled.html")


if __name__ == "__main__":
    main()
