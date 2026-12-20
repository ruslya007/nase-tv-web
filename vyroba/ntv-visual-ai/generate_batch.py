"""Explicit local generation batch; imported results remain unapproved."""
import argparse
import json
from pathlib import Path
from archive import Archive
from comfy_local import generate, free, stop
from gpu_lease import lease
from quality import inspect_image
# Renderer (portal074-monitor, Zamek) zamyká stejný soubor; generování a render se tak nikdy nepřekrývají.
DEFAULT_LOCK=Path(__file__).resolve().parent.parent/"portal074-monitor"/"vyroba.lock"

def run_pending(pending,archive,output_root,checkpoint,lock,limit=3):
    if not 1<=limit<=20:raise ValueError("limit must be 1..20")
    root=Path(output_root).resolve()
    results=[]
    seen=set()
    with lease(lock):
      try:
        for p in pending:
            if p.get("blocked"):continue
            key=(p["positive"],p["negative"],p.get("shot") if p.get("varianta") else None)
            if key in seen:continue
            if len(seen)>=limit:break
            seen.add(key)
            result=generate(p,checkpoint)
            for image in result["images"]:
                if image.get("type")!="output":continue
                path=(root/image.get("subfolder","")/image["filename"]).resolve()
                if not path.is_relative_to(root):raise ValueError("Invalid output path")
                quality=inspect_image(path)
                if not quality["ok"]:raise ValueError(str(quality))
                meta=dict(category=p["category"],topic=p.get("topic"),kind="ILUSTRACE AI",
                          description=p["source_sentence"],tags=[],credit="FreeCZTV / AI",
                          license="",checkpoint=checkpoint,seed=result["seed"],model=result.get("model","sdxl"),model_license=result.get("model_license"),broadcast_ok=result.get("broadcast_ok",True),
                          positive=p["positive"],negative=p["negative"])
                results.append(archive.ingest(path,meta))
      except BaseException:
        stop();raise
      finally:
        # uvolnit model z VRAM dřív, než zámek dostane renderer
        free()
    return results

if __name__=="__main__":
    p=argparse.ArgumentParser()
    for name in ("preview","archive","comfy_output"):p.add_argument(name,type=Path)
    p.add_argument("--lock",type=Path,default=DEFAULT_LOCK)
    p.add_argument("checkpoint");p.add_argument("--limit",type=int,default=3)
    p.add_argument("--submit",action="store_true")
    a=p.parse_args()
    pending=json.loads(a.preview.read_text(encoding="utf-8"))["pending_generation"]
    if not a.submit:
        print(json.dumps({"pending":len(pending),"limit":a.limit,"submitted":False}))
    else:
        archive=Archive(a.archive)
        try:print(json.dumps(run_pending(pending,archive,a.comfy_output,a.checkpoint,a.lock,a.limit)))
        finally:archive.close()
