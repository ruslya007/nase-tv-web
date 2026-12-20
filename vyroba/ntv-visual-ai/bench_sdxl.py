"""Skutečný test SDXL přes lokální ComfyUI na RTX 4060 (Claude 0.4.10). Žádné placené API, nic se nepublikuje.

  python bench_sdxl.py CHECKPOINT VYSTUP_DIR [--na-rubriku 2] [--lock ../portal074-monitor/vyroba.lock]

Pro rubriky sport, ekonomika, region, zdravi, kultura vygeneruje ilustrace (1344×768, 25 kroků),
změří čas každého obrázku, špičku VRAM (nvidia-smi každých 0,25 s), VRAM po uvolnění modelu (/free)
a uloží je do archivu jako NESCHVÁLENÉ. Výsledek: VYSTUP_DIR/bench.json, bench.txt, ke-schvaleni.html.
"""
import argparse
import json
import subprocess
import threading
import time
import urllib.parse
from pathlib import Path
import comfy_local
import modely
from archive import Archive
from gpu_lease import lease
from prompt_engine import prompt
from quality import inspect_image
from schvaleni import prehled

VZORY = {
    "sport": ("Rallye Dakar", "Český tým vyrazí na Rallye Dakar s novým kamionem."),
    "ekonomika": ("Inflace zpomalila", "Ceny v obchodech letos rostly pomaleji než loni."),
    "region": ("Liberecký kraj opraví silnice", "Kraj letos opraví desítky kilometrů silnic v podhůří."),
    "zdravi": ("Praktičtí lékaři", "Ordinace praktických lékařů rozšíří očkování proti chřipce."),
    "kultura": ("Vánoční koncert", "Orchestr odehrál vánoční koncert v zaplněném sále."),
}


def vram_mb():
    try:
        out = subprocess.check_output(["nvidia-smi", "--query-gpu=memory.used,memory.total", "--format=csv,noheader,nounits"], text=True, timeout=5)
        used, total = out.strip().splitlines()[0].split(",")
        return int(used), int(total)
    except Exception:
        return None, None


class Spicka(threading.Thread):
    def __init__(self):
        super().__init__(daemon=True); self.max = 0; self.run_ = True
    def run(self):
        while self.run_:
            u, _ = vram_mb()
            if u: self.max = max(self.max, u)
            time.sleep(0.25)


def stahni(image, cil):
    q = urllib.parse.urlencode({"filename": image["filename"], "subfolder": image.get("subfolder", ""), "type": image.get("type", "output")})
    with comfy_local.urllib.request.urlopen(comfy_local.BASE + "/view?" + q, timeout=60) as r:
        cil.write_bytes(r.read())
    return cil


def main():
    p = argparse.ArgumentParser()
    p.add_argument("checkpoint"); p.add_argument("vystup", type=Path)
    p.add_argument("--na-rubriku", type=int, default=2)
    p.add_argument("--model", help="klíč z modely.json (sdxl, sdxl-lightning, flux-schnell, flux-dev); bez něj CHECKPOINT jako SDXL")
    p.add_argument("--seed", type=int, help="pevný základ seedu (stejné seedy pro všechny modely při srovnání)")
    p.add_argument("--lock", type=Path, default=Path(__file__).resolve().parent.parent / "portal074-monitor" / "vyroba.lock")
    a = p.parse_args()
    out = a.vystup.resolve(); (out / "obrazky").mkdir(parents=True, exist_ok=True)
    arch = Archive(out / "archiv")
    zaznam = {"model": a.model or "sdxl", "checkpoint": a.checkpoint, "rozliseni": "1344x768", "kroky": (modely.model(a.model)["kroky"] if a.model else 25), "obrazky": [], "chyby": []}
    u0, total = vram_mb(); zaznam["vram_celkem_mb"] = total; zaznam["vram_pred_mb"] = u0
    t_all = time.monotonic()
    with lease(a.lock, timeout=1800):
        try:
            for rubrika, (titul, veta) in VZORY.items():
                pr = prompt(rubrika, titul, veta)
                for k in range(a.na_rubriku):
                    sp = Spicka(); sp.start(); t = time.monotonic()
                    try:
                        r = comfy_local.generate(pr, a.checkpoint, timeout=900, m=modely.model(a.model) if a.model else None,
                                                  seed=None if a.seed is None else a.seed + 1000 * list(VZORY).index(rubrika) + k)
                        dt = time.monotonic() - t
                        soubor = stahni(r["images"][0], out / "obrazky" / f"{rubrika}-{k + 1}.png")
                        q = inspect_image(soubor)
                        i = arch.ingest(soubor, dict(category=pr["category"], topic=pr["topic"], kind="ILUSTRACE AI",
                                                     description=veta, credit="FreeCZTV / AI", license="",
                                                     checkpoint=a.checkpoint, seed=r["seed"], model=r.get("model","sdxl"), model_license=r.get("model_license"), broadcast_ok=r.get("broadcast_ok",True), positive=pr["positive"], negative=pr["negative"]))
                        zaznam["obrazky"].append(dict(rubrika=rubrika, poradi=k + 1, cas_s=round(dt, 1), vram_spicka_mb=sp.max,
                                                      seed=r["seed"], kontrola=q, archiv=i[:12], soubor=soubor.name))
                        print(f"{rubrika} #{k + 1}: {dt:.1f} s, špička VRAM {sp.max} MB, {q}", flush=True)
                    except Exception as e:
                        zaznam["chyby"].append(f"{rubrika} #{k + 1}: {e}"); print("CHYBA", rubrika, e, flush=True)
                    finally:
                        sp.run_ = False; sp.join()
        finally:
            time.sleep(1); u1, _ = vram_mb()
            ok = comfy_local.free(); time.sleep(3); u2, _ = vram_mb()
            zaznam.update(vram_po_davce_mb=u1, free_ok=ok, vram_po_free_mb=u2)
    zaznam["celkem_s"] = round(time.monotonic() - t_all, 1)
    casy = [o["cas_s"] for o in zaznam["obrazky"]]
    if casy:
        zaznam["prvni_s"] = casy[0]; zaznam["prumer_bez_prvniho_s"] = round(sum(casy[1:]) / max(1, len(casy) - 1), 1)
        zaznam["vram_spicka_mb"] = max(o["vram_spicka_mb"] for o in zaznam["obrazky"])
    n = prehled(arch, out / "ke-schvaleni.html"); arch.close()
    (out / "bench.json").write_text(json.dumps(zaznam, ensure_ascii=False, indent=1), encoding="utf-8")
    radky = [f"Test {zaznam['model']}: {a.checkpoint}, {len(casy)} obrázků, chyb {len(zaznam['chyby'])}, celkem {zaznam['celkem_s']} s",
             f"první obrázek (načtení modelu) {zaznam.get('prvni_s')} s, další průměrně {zaznam.get('prumer_bez_prvniho_s')} s",
             f"VRAM: celkem {total} MB, před {u0}, špička {zaznam.get('vram_spicka_mb')}, po dávce {zaznam['vram_po_davce_mb']}, po /free {zaznam['vram_po_free_mb']} (free_ok={ok})",
             f"Ke schválení: {n} ilustrací → ke-schvaleni.html (nic není schválené)"] + zaznam["chyby"]
    (out / "bench.txt").write_text("\n".join(radky) + "\n", encoding="utf-8"); print("\n".join(radky))


if __name__ == "__main__":
    main()
