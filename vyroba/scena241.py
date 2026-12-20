"""Local staging for CPU, OpenGL comparison and NVENC."""
import argparse
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

from PIL import Image
from performance240 import render
for _p in (sys.stdout, sys.stderr):   # Windows konzole cp1250/cp1252: čeština nesmí shodit výrobu
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")

BASE = Path(__file__).resolve().parent


def stage(scene, root, work):
    def copy(name):
        src = (root / name).resolve(strict=True)
        dst = (work / name).resolve()
        if root not in src.parents or work not in dst.parents:
            raise ValueError(name)
        dst.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(src, dst)
        return dst

    calibration = work / "moderatorky" / "rozsir_portrety.py"
    targets = []
    for key, actor in scene.get("actors", {}).items():
        path = Path(actor["portrait"])
        portrait = copy(path)
        mask = copy(path.with_name("maska.png"))
        with Image.open(portrait) as im, Image.open(mask) as alpha:
            w, h = im.size
            if alpha.size != im.size:
                raise ValueError("Maska neodpovídá portrétu")
        if key in ("vera", "simona") and w > h:
            if portrait.parent != calibration.parent / key:
                raise ValueError("Použijte moderatorky/<id>/portret.png")
            copy(path.with_name("tvar.json"))
            targets.append(key)
    if targets:
        shutil.copyfile(BASE / "moderatorky/rozsir_portrety.py", calibration)
        subprocess.run([sys.executable, calibration, "--kalibruj", *targets], check=True)
    # Expand only the upper outline by 3% of the portrait width in total.
    for path in {work / Path(a["portrait"]).with_name("maska.png")
                 for a in scene.get("actors", {}).values()}:
        with Image.open(path) as image:
            alpha = image.convert("L")
        w, h = alpha.size
        top = min(h, int(w * 0.55))
        wide = alpha.resize((round(w * 1.03), h), Image.Resampling.BILINEAR)
        x = (wide.width-w)//2
        from PIL import ImageChops
        alpha.paste(ImageChops.lighter(alpha.crop((0,0,w,top)), wide.crop((x,0,x+w,top))), (0,0))
        alpha.save(path)
    for shot in scene["shots"]:
        name = (shot.get("wall") or {}).get("asset")
        if name:
            copy(name)


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("scene", type=Path)
    parser.add_argument("output", type=Path)
    parser.add_argument("--mode", choices=["cpu", "compare", "gpu"], required=True)
    parser.add_argument("--fps", type=int, required=True)
    parser.add_argument("--konfig", type=Path, required=True, help="production/render242.json")
    parser.add_argument("--speaker")
    parser.add_argument("--source", type=Path)
    args = parser.parse_args()
    if bool(args.speaker) != bool(args.source):
        parser.error("--speaker a --source patří k sobě")
    binary = BASE / "ntv-render/target/release" / ("scena238.exe" if os.name == "nt" else "scena238")
    os.environ["NTV_SCENE"] = args.mode
    os.environ["NTV_RENDER"] = str(args.konfig.resolve(strict=True))
    with tempfile.TemporaryDirectory() as tmp:
        work = Path(tmp).resolve()
        stage(json.loads(args.scene.read_text(encoding="utf-8-sig")), BASE, work)
        if args.source:
            render(args.scene, work, args.speaker, args.source, args.output, args.fps, binary)
        else:
            subprocess.run([binary, args.scene, work, args.output, str(args.fps)], check=True)
