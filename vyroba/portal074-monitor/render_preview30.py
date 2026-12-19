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
    composition=data.get("strih",{})
    clean=composition.get("cisty") or {}
    weboutput=Path(clean.get("vystup","")).resolve() if clean.get("vystup") else None
    if data.get("oznaceni_ai") is not False or not composition.get("vrstvy") or not clean.get("vrstvy"):
        p.error("Missing overlays or duplicate AI badge")
    if weboutput!=job.parent/"experimental30-web.mp4" or weboutput.exists():
        p.error("Unsafe or existing clean output")
    with (job.parent/"render30.log").open("xb") as log:
        subprocess.run([str(renderer),str(job)],cwd=job.parent,stdout=log,stderr=subprocess.STDOUT,check=True)
    results={}
    for name,file in (("export",output),("web",weboutput)):
        r=subprocess.run(["ffprobe","-v","error","-show_streams","-show_format","-of","json",str(file)],capture_output=True,text=True,check=True)
        meta=json.loads(r.stdout)
        video=next((s for s in meta["streams"] if s.get("codec_type")=="video"),None)
        audio=next((s for s in meta["streams"] if s.get("codec_type")=="audio"),None)
        if not video or not audio:
            raise RuntimeError("Missing video or audio in "+name)
        if (int(video["width"]),int(video["height"]))!=(int(composition["sirka"]),int(composition["vyska"])):
            raise RuntimeError("Wrong video dimensions in "+name)
        results[name]=meta
    with (job.parent/"render30.probe.json").open("x",encoding="utf-8") as f:
        json.dump(results,f,indent=2)
    print(output)
    print(weboutput)

if __name__=="__main__":
    main()
