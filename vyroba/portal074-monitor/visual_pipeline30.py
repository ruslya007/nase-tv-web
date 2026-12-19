"""Offline preview pipeline; never modifies production jobs."""
import argparse
import json
from pathlib import Path
from visual_probe30 import preflight
from visual_plan30 import plan
from visual_adapter30 import adapt

def build(article, catalog, root, duration, cuts=None):
    approved = preflight(catalog, root)
    storyboard = plan(article["text"], duration, approved, root, cuts)
    preview = adapt(article, storyboard)
    return {"version":1,"timing":storyboard["timing"],"duration":duration,
            "media_accepted":len(approved),"media_rejected":len(catalog)-len(approved),
            "preview":preview}

def main():
    parser=argparse.ArgumentParser()
    for name in ("input","media_root","output"):
        parser.add_argument(name,type=Path)
    args=parser.parse_args()
    if not args.output.name.endswith(".preview30.json"):
        parser.error("Output must end in .preview30.json")
    data=json.loads(args.input.read_text(encoding="utf-8"))
    result=build(data["article"],data.get("assets",[]),args.media_root,float(data["duration"]),data.get("cuts"))
    with args.output.open("x",encoding="utf-8") as f:
        json.dump(result,f,ensure_ascii=False,indent=2)

if __name__=="__main__":
    main()
