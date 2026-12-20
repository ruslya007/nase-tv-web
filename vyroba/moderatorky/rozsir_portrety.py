"""FreeCZTV 2.13 – rozšíření portrétů moderátorek dolů až do pasu (lokální ComfyUI + SDXL, žádné placené API).

  python rozsir_portrety.py              vytvoří 3 varianty pro každou moderátorku → varianty\vyber.html
  python rozsir_portrety.py --vyber tereza 2   nainstaluje variantu 2 (původní portrét zůstane jako portret_detail.png)

Horní čtverec portrétu (obličej, ústa, oči) zůstává beze změny, takže tvar.json a animace úst platí dál.
Doplní se jen spodní část (ramena, ruce, pas). Výsledek je ILUSTRACE AI stejně jako původní portrét.
"""
import io, json, random, sys, time, urllib.request, uuid, os
from PIL import ImageChops
from pathlib import Path
from PIL import Image, ImageFilter
for _p in (sys.stdout, sys.stderr):   # Windows konzole cp1250/cp1252: čeština nesmí shodit výrobu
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
CKPT = "sd_xl_base_1.0.safetensors"
MOD = ["tereza", "adela", "vera", "simona"]
POMER = 1.5                     # výška / šířka po rozšíření (1254 → 1881 px)
GEN = (832, 1248)               # velikost pro SDXL
PROMPT = ("waist-up photograph of a female television news presenter standing in a bright light blue television studio, "
          "same clothing continues down to the waist, arms relaxed, hands together at waist level, professional broadcast lighting, "
          "photorealistic, sharp focus, natural proportions")
NEG = "text, logo, watermark, extra arms, extra hands, deformed hands, extra fingers, cropped, dark background, desk, microphone stand, nsfw"


def req(path, data=None, ctype="application/json"):
    body = data if isinstance(data, (bytes, type(None))) else json.dumps(data).encode()
    r = urllib.request.Request(API + path, body, {"Content-Type": ctype} if body is not None else {})
    with urllib.request.urlopen(r, timeout=60) as f:
        b = f.read(); return json.loads(b) if b.strip().startswith((b"{", b"[")) else b


def nahraj(img, jmeno):
    buf = io.BytesIO(); img.save(buf, "PNG"); hr = "----ntv" + uuid.uuid4().hex
    body = (f"--{hr}\r\nContent-Disposition: form-data; name=\"image\"; filename=\"{jmeno}\"\r\nContent-Type: image/png\r\n\r\n").encode() \
        + buf.getvalue() + f"\r\n--{hr}\r\nContent-Disposition: form-data; name=\"overwrite\"\r\n\r\ntrue\r\n--{hr}--\r\n".encode()
    return req("/upload/image", body, "multipart/form-data; boundary=" + hr)["name"]


def workflow(obr, maska, seed):
    n = lambda c, **i: {"class_type": c, "inputs": i}
    return {"1": n("CheckpointLoaderSimple", ckpt_name=CKPT),
            "2": n("LoadImage", image=obr), "3": n("LoadImage", image=maska),
            "4": n("ImageToMask", image=["3", 0], channel="red"),
            "5": n("VAEEncodeForInpaint", pixels=["2", 0], vae=["1", 2], mask=["4", 0], grow_mask_by=16),
            "6": n("CLIPTextEncode", text=PROMPT, clip=["1", 1]), "7": n("CLIPTextEncode", text=NEG, clip=["1", 1]),
            "8": n("KSampler", model=["1", 0], positive=["6", 0], negative=["7", 0], latent_image=["5", 0], seed=seed,
                   steps=30, cfg=6.5, sampler_name="dpmpp_2m", scheduler="karras", denoise=1.0),
            "9": n("VAEDecode", samples=["8", 0], vae=["1", 2]), "10": n("SaveImage", images=["9", 0], filename_prefix="NTV/portret")}


def generuj(m, seed):
    p = Image.open(R / m / "portret.png").convert("RGB"); w, h = p.size
    H = round(w * POMER)
    plat = Image.new("RGB", (w, H), p.getpixel((w // 2, 5)))
    plat.paste(p, (0, 0))
    # spodní pruh původního obrázku rozmazaně protáhnout jako výchozí barvy (lepší navázání oblečení)
    pruh = p.crop((0, h - 8, w, h)).resize((w, H - h)).filter(ImageFilter.GaussianBlur(25)); plat.paste(pruh, (0, h))
    mask = Image.new("L", (w, H), 0); mask.paste(255, (0, h - 24, w, H))
    gw, gh = GEN
    o = nahraj(plat.resize((gw, gh), Image.LANCZOS), f"ntv_{m}.png")
    k = nahraj(mask.resize((gw, gh)).convert("RGB"), f"ntv_{m}_maska.png")
    pid = req("/prompt", {"prompt": workflow(o, k, seed)})["prompt_id"]
    for _ in range(600):
        h_ = req("/history/" + pid).get(pid)
        if h_:
            im = h_["outputs"]["10"]["images"][0]
            data = req(f"/view?filename={im['filename']}&subfolder={im['subfolder']}&type=output")
            g = Image.open(io.BytesIO(data)).convert("RGB").resize((w, H), Image.LANCZOS)
            # horní část přesně původní, měkký přechod 40 px
            prechod = Image.new("L", (w, H), 0); prechod.paste(255, (0, 0, w, h - 40))
            for i in range(40): prechod.paste(255 - round(255 * i / 40), (0, h - 40 + i, w, h - 39 + i))
            vysl = Image.composite(plat.crop((0, 0, w, H)), g, prechod)
            vysl.paste(p.crop((0, 0, w, h - 40)), (0, 0))
            return vysl
        time.sleep(1.5)
    raise TimeoutError(m)


def instaluj(root, m, n):
    if m not in MOD or n not in (1, 2, 3):
        raise ValueError("Neplatná moderátorka nebo varianta")
    d = root / m
    current = d / "portret.png"
    backup = d / "portret_detail.png"
    original = backup if backup.exists() else current
    with Image.open(original) as im:
        p = im.convert("RGB")
    with Image.open(root / "varianty" / f"{m}-{n}.png") as im:
        v = im.convert("RGB")
    w, h = p.size
    if w != h or v.size != (w, round(w * POMER)):
        raise ValueError("Neplatné rozměry portrétu")
    if ImageChops.difference(p.crop((0,0,w,h-40)),v.crop((0,0,w,h-40))).getbbox():
        raise ValueError("Varianta mění původní obličej")
    if not backup.exists():
        tmp = d / (uuid.uuid4().hex + ".png")
        try:
            p.save(tmp, "PNG")
            os.replace(tmp, backup)
        finally:
            tmp.unlink(missing_ok=True)
    tmp = d / (uuid.uuid4().hex + ".png")
    try:
        v.save(tmp, "PNG")
        os.replace(tmp, current)
    finally:
        tmp.unlink(missing_ok=True)

def kalibruj(root, m):
    """2.21b: obdélníkový portrét (Věra, Simona 1672×941) → čtverec kolem hlavy; tvar.json posunout o dx.
    Originály zůstanou jako portret_puvodni.png a tvar_puvodni.json. Vrací dx (0 = beze změny)."""
    d = root / m
    with Image.open(d / "portret.png") as im:
        p = im.convert("RGB")
    w, h = p.size
    if w == h:
        return 0
    if w < h:
        raise ValueError(f"{m}: portrét na výšku neumím kalibrovat")
    t = json.loads((d / "tvar.json").read_text(encoding="utf-8"))
    dx = int(min(max(t["hlava"]["stred"][0] - h // 2, 0), w - h))
    def posun(b):
        b[0] -= dx
    posun(t["hlava"]["stred"])
    for o in t.get("oci", []):
        for k in ("vnejsi", "vnitrni", "duhovka"):
            if k in o: posun(o[k])
    if t.get("usta"): posun(t["usta"])
    if not (d / "portret_puvodni.png").exists():
        p.save(d / "portret_puvodni.png"); (d / "tvar_puvodni.json").write_text((d / "tvar.json").read_text(encoding="utf-8"), encoding="utf-8")
    p.crop((dx, 0, dx + h, h)).save(d / "portret.png")
    (d / "tvar.json").write_text(json.dumps(t, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"{m}: kalibrace na čtverec {h}×{h} (posun {dx} px)")
    return dx


def main():
    if "--kalibruj" in sys.argv:
        for m in (sys.argv[2:] or MOD):
            if m not in MOD:
                raise ValueError(m)
            mask = R / m / "maska.png"
            if mask.exists():
                with Image.open(mask) as im, Image.open(mask.with_name("portret.png")) as portrait:
                    if im.size != portrait.size:
                        raise ValueError("Nesouhlasí maska")
                    alpha = im.copy()
                w, h = alpha.size
                if w > h:
                    backup = mask.with_name("maska_puvodni.png")
                    if not backup.exists():
                        alpha.save(backup)
                    dx = kalibruj(R, m)
                    alpha.crop((dx, 0, dx+h, h)).save(mask)
                    continue
            kalibruj(R, m)
        return
    if "--vyber" in sys.argv:
        i = sys.argv.index("--vyber"); m, n = sys.argv[i + 1], int(sys.argv[i + 2])
        instaluj(R, m, n); print("Nainstalováno:", m, "varianta", n); return
    out = R / "varianty"; out.mkdir(exist_ok=True)
    html = ["<!doctype html><meta charset=utf-8><title>Portréty do pasu</title><style>body{font-family:sans-serif;background:#eef4fb}"
            "img{height:480px;margin:4px;border:2px solid #bcd}</style><h1>Vyberte variantu pro každou moderátorku</h1>"
            "<p>Instalace: <code>python rozsir_portrety.py --vyber JMENO ČÍSLO</code></p>"]
    for m in MOD:
        if not (R / m / "portret.png").exists(): continue
        kalibruj(R, m)
        if Image.open(R / m / "portret.png").size[1] > Image.open(R / m / "portret.png").size[0] * 1.2:
            print(m, "už má portrét do pasu, přeskakuji"); continue
        html.append(f"<h2>{m}</h2>")
        for v in (1, 2, 3):
            print(f"{m} varianta {v}...", flush=True)
            generuj(m, random.randrange(2**31)).save(out / f"{m}-{v}.png")
            html.append(f"<figure style='display:inline-block'><img src='{m}-{v}.png'><figcaption>{m} {v}</figcaption></figure>")
    req("/free", {"unload_models": True, "free_memory": True})
    (out / "vyber.html").write_text("".join(html), encoding="utf-8"); print("Hotovo:", out / "vyber.html")


if __name__ == "__main__":
    main()
