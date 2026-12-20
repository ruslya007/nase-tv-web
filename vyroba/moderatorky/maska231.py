"""Prepare a manually approved grayscale alpha mask; no additional AI models.
Usage: python maska231.py portrait.png approved-mask.png
"""
import argparse, os, tempfile
from pathlib import Path
from PIL import Image

def install(portrait, source):
    portrait=Path(portrait)
    with Image.open(portrait) as p: size=p.size
    with Image.open(source) as m:
        if m.size!=size: raise ValueError("Maska musí mít přesný rozměr portrétu; nepřepočítává se automaticky.")
        if m.mode not in ("1","L"): raise ValueError("Maska musí být jednokanálová.")
        alpha=m.convert("L")
    lo,hi=alpha.getextrema()
    if lo==hi: raise ValueError("Prázdná nebo plná maska")
    target=portrait.with_name("maska.png")
    fd,tmp=tempfile.mkstemp(suffix=".png",dir=portrait.parent)
    os.close(fd)
    try:
        alpha.save(tmp,"PNG")
        os.replace(tmp,target)
    finally:
        Path(tmp).unlink(missing_ok=True)
    return target

if __name__=="__main__":
    p=argparse.ArgumentParser()
    p.add_argument("portrait")
    p.add_argument("mask")
    a=p.parse_args()
    print(install(a.portrait,a.mask))
