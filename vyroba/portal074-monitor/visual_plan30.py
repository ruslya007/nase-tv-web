"""Experimental offline visual planner. Does not publish or modify legacy jobs."""
import argparse
import json
import math
import re
import unicodedata
from pathlib import Path
from visual_speech30 import sentences

STOP = set("a i se s z v ve na do je jsou byl byla bude pro po o k ke že ze to ten tato jako ale nebo při pri od".split())

def tokens(text):
    text = unicodedata.normalize("NFKD", text.lower())
    text = "".join(c for c in text if not unicodedata.combining(c))
    return {w for w in re.findall(r"[a-z0-9]+", text) if len(w) > 2 and w not in STOP}

def plan(text, duration, assets, root, cuts=None):
    if not math.isfinite(duration) or duration <= 0:
        raise ValueError("Invalid duration")
    parts = sentences(text)
    if not parts:
        raise ValueError("Empty script")
    root = Path(root).resolve()
    eligible = []
    for a in assets:
        if not a.get("rights_verified") is True or not a.get("credit") or not a.get("license"):
            continue
        p = (root / a["file"]).resolve()
        if not p.is_relative_to(root) or not p.is_file():
            continue
        if p.suffix.lower() not in {".jpg", ".jpeg", ".png", ".mp4"}:
            continue
        eligible.append(a)
    if cuts is not None:
        bounds = [float(t) for t in cuts]
        if len(bounds) != len(parts)+1 or bounds[0] != 0 or bounds[-1] != duration or any(not math.isfinite(t) for t in bounds) or any(b <= a for a,b in zip(bounds,bounds[1:])):
            raise ValueError("Invalid sentence boundaries")
        timing = "provided"
    else:
        weights = [max(1,len(s.split())) for s in parts]
        bounds = [0.0]
        for w in weights:
            bounds.append(bounds[-1]+duration*w/sum(weights))
        bounds[-1] = duration
        timing = "estimated"
    shots = []
    uses = {}
    for i,s in enumerate(parts):
        words = tokens(s)
        def score(a):
            meta=str(a.get("description",""))+" "+" ".join(a.get("tags",[]))
            return len(words & tokens(meta))
        ranked = sorted(eligible,key=lambda a:(-score(a),uses.get(a["file"],0),a["file"]))
        asset = ranked[0] if ranked and score(ranked[0]) else None
        if asset is None:
            # Fallback is strictly a clearly labelled illustration / rubric,
            # or article-scoped editorial asset: never an arbitrary unrelated photo.
            fallback=[a for a in eligible if (
                "ILUSTRAC" in unicodedata.normalize("NFKD",str(a.get("kind","")).upper()).encode("ascii","ignore").decode()
                or "RUBRIK" in unicodedata.normalize("NFKD",str(a.get("kind","")).upper()).encode("ascii","ignore").decode()
                or a.get("scope")=="article"
            )]
            if fallback:
                asset=min(fallback,key=lambda a:(uses.get(a["file"],0),a["file"]))
        if asset:
            uses[asset["file"]]=uses.get(asset["file"],0)+1
        shots.append({"od":bounds[i],"do":bounds[i+1],"typ":"Obraz" if asset else "Studio","text":s,"podklad":asset})
    return {"version":1,"timing":timing,"duration":duration,"shots":shots}

def main():
    p=argparse.ArgumentParser()
    p.add_argument("input",type=Path)
    p.add_argument("media_root",type=Path)
    p.add_argument("output",type=Path)
    a=p.parse_args()
    data=json.loads(a.input.read_text(encoding="utf-8"))
    result=plan(data["text"],float(data["duration"]),data.get("assets",[]),a.media_root,data.get("cuts"))
    with a.output.open("x",encoding="utf-8") as f:
        json.dump(result,f,ensure_ascii=False,indent=2)

if __name__=="__main__":
    main()
