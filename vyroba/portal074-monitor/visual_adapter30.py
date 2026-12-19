"""Preview adapter only: never writes legacy jobs or publishes media."""
import argparse
import json
import math
from pathlib import Path

def adapt(article, plan):
    duration = float(plan["duration"])
    if plan.get("version") != 1 or not math.isfinite(duration) or duration <= 0:
        raise ValueError("Invalid plan")
    if article.get("forecast") or article.get("sachy") or article.get("moves") or article.get("facts") or article.get("c") in ("pocasi","sachy"):
        raise ValueError("Special template must use legacy direction")
    shots = []
    end = 0.0
    for shot in plan["shots"]:
        a,b = float(shot["od"]),float(shot["do"])
        if not math.isfinite(a) or not math.isfinite(b) or abs(a-end)>1e-6 or b<=a or b>duration+1e-6:
            raise ValueError("Invalid timeline")
        asset = shot.get("podklad")
        kind = shot["typ"]
        if kind not in ("Studio","Obraz"):
            raise ValueError("Unsupported shot")
        if kind == "Obraz":
            if not asset or asset.get("rights_verified") is not True or not asset.get("credit") or not asset.get("license"):
                raise ValueError("Unverified media")
            if not asset.get("kind"):
                raise ValueError("Missing editorial media label")
        else:
            asset = None
        shots.append(dict(od=a, **{"do":b}, typ=kind, podklad=asset))
        end=b
    if not shots or abs(end-duration)>1e-6:
        raise ValueError("Incomplete timeline")
    return dict(title=article["title"],source=article.get("src"),url=article.get("url"),shots=shots)

def main():
    p=argparse.ArgumentParser()
    for name in ("article","plan","output"):
        p.add_argument(name,type=Path)
    a=p.parse_args()
    if a.output.name.lower() in {"plan28.json","uloha29.json","uloha25.json"}:
        p.error("Use a separate preview filename")
    result=adapt(json.loads(a.article.read_text(encoding="utf-8")),json.loads(a.plan.read_text(encoding="utf-8")))
    with a.output.open("x",encoding="utf-8") as f:
        json.dump(result,f,ensure_ascii=False,indent=2)

if __name__=="__main__":
    main()
