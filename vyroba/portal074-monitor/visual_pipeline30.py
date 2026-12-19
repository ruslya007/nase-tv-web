"""Offline preview pipeline; never modifies production jobs."""
import argparse
import json
from pathlib import Path
from visual_probe30 import preflight
from visual_plan30 import plan
from visual_adapter30 import adapt
from visual_speech30 import spoken_text, boundaries

def build(article, catalog, root, duration, cuts=None):
    approved = preflight(catalog, root)
    speech = spoken_text(article)
    storyboard = plan(speech, duration, approved, root, boundaries(cuts, speech, duration))
    preview = adapt(article, storyboard)
    return {"version":1,"timing":storyboard["timing"],"duration":duration,
            "media_accepted":len(approved),"media_rejected":len(catalog)-len(approved),
            "preview":preview}

def main():
    parser=argparse.ArgumentParser()
    for name in ("input","media_root","output"):
        parser.add_argument(name,type=Path)
    parser.add_argument('--spoken-text',type=Path,help='Exact speech text used to synthesize WAV')
    parser.add_argument('--strih-cuts',type=Path,help='Actual strih.json sentence starts')
    args=parser.parse_args()
    if not args.output.name.endswith(".preview30.json"):
        parser.error("Output must end in .preview30.json")
    data=json.loads(args.input.read_text(encoding="utf-8"))
    article=dict(data["article"])
    if "spoken_text" in data:
        article["spoken_text"]=data["spoken_text"]
    if args.spoken_text:
        article["spoken_text"]=args.spoken_text.read_text(encoding="utf-8")
    cuts=json.loads(args.strih_cuts.read_text(encoding="utf-8")) if args.strih_cuts else data.get("cuts")
    result=build(article,data.get("assets",[]),args.media_root,float(data["duration"]),cuts)
    with args.output.open("x",encoding="utf-8") as f:
        json.dump(result,f,ensure_ascii=False,indent=2)

if __name__=="__main__":
    main()
