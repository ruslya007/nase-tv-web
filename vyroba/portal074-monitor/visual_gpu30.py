"""Experimental compiler for existing strih.rs; no rendering or publishing."""
from pathlib import Path
import math

def compile_strih(preview, root, width=1280, height=720):
    if width<=0 or height<=0 or width%2 or height%2:
        raise ValueError("Invalid output dimensions")
    root=Path(root).resolve()
    studio=[]
    backgrounds=[]
    end=0.0
    for shot in preview["shots"]:
        a,b=float(shot["od"]),float(shot["do"])
        if not math.isfinite(a) or not math.isfinite(b) or abs(a-end)>1e-6 or b<=a:
            raise ValueError("Invalid timeline")
        if shot["typ"]=="Studio":
            studio.append([a,b])
        elif shot["typ"]=="Obraz":
            asset=shot["podklad"]
            if asset.get("rights_verified") is not True or not asset.get("credit") or not asset.get("kind") or not asset.get("license"):
                raise ValueError("Unverified media")
            p=(root/asset["file"]).resolve()
            if not p.is_relative_to(root) or not p.is_file():
                raise ValueError("Missing or unsafe media")
            if p.suffix.lower() not in {".jpg",".jpeg",".png"}:
                raise ValueError("Video requires existing CPU fallback")
            backgrounds.append(dict(soubor=str(p),rect=[0,0,1280,720],fit=False,od=a,konec=b,pohyb=.04))
        else:
            raise ValueError("Unsupported shot")
        end=b
    if not end:
        raise ValueError("Empty timeline")
    # Full-frame studio intentionally covers the persistent background.
    return dict(sirka=width,vyska=height,plocha=[1280,720],
                studio=dict(rect=[0,0,1280,720],intervaly=studio),
                podklady=backgrounds,vrstvy=[],cisty=None)

# Deliberately not a complete render job: editorial overlays and audio
# must be supplied by the existing production system before rendering.
