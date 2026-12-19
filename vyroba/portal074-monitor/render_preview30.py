"""Run an experimental job locally and verify the resulting video."""
import argparse
import json
import subprocess
from pathlib import Path

def main():
    p=argparse.ArgumentParser()
    p.add_argument("renderer",type=Path)
    p.add_argument("job",type=Path)
    a=p.parse_args()
    renderer=a.renderer.resolve(strict=True)
    job=a.job.resolve(strict=True)
    if job.name!="experimental30.json":
        p.error("Only experimental30.json is supported")
    data=json.loads(job.read_text(encoding="utf-8"))
    output=Path(data["vystup"]).resolve()
    if output!=job.parent/"experimental30.mp4" or output.exists():
        p.error("Unsafe or existing output")
    if not data.get("oznaceni_ai") or not data.get("strih",{}).get("vrstvy"):
        p.error("Missing experimental editorial overlays")
    with (job.parent/"render30.log").open("xb") as log:
        subprocess.run([str(renderer),str(job)],cwd=job.parent,stdout=log,stderr=subprocess.STDOUT,check=True)
    r=subprocess.run(["ffprobe","-v","error","-show_streams","-show_format","-of","json",str(output)],capture_output=True,text=True,check=True)
    meta=json.loads(r.stdout)
    if not any(s.get("codec_type")=="video" for s in meta["streams"]) or not any(s.get("codec_type")=="audio" for s in meta["streams"]):
        raise RuntimeError("Missing video or audio stream")
    with (job.parent/"render30.probe.json").open("x",encoding="utf-8") as f:
        json.dump(meta,f,indent=2)
    print(output)

if __name__=="__main__":
    main()
