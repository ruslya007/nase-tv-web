"""Create an isolated, non-publishable Rust preview job from existing assets."""
import argparse
import json
import wave
from pathlib import Path
from visual_gpu30 import compile_strih

def build_job(base, preview, media_root, workdir, output_dir, height=1080):
    if height not in (720,1080):
        raise ValueError('Only 720p or 1080p supported')
    workdir=Path(workdir).resolve()
    output_dir=Path(output_dir).resolve()
    def existing(key):
        p=(workdir/base[key]).resolve()
        if not p.exists():
            raise ValueError("Missing "+key)
        return p
    presenter=existing("moderatorka")
    for name in ("portret.png","tvar.json"):
        if not (presenter/name).is_file():
            raise ValueError("Missing presenter asset "+name)
    audio=existing("zvuk")
    with wave.open(str(audio),"rb") as w:
        duration=w.getnframes()/w.getframerate()
    shots=preview["shots"]
    if not shots or abs(float(shots[-1]["do"])-duration)>.05:
        raise ValueError("Storyboard does not match WAV duration")
    fps=int(base.get("fps",50))
    if not 1<=fps<=60:
        raise ValueError("Unsupported fps")
    composition=compile_strih(preview,media_root,width=round(height*16/9),height=height)
    composition['cisty']={'vystup':str(output_dir/'experimental30-web.mp4'),'vrstvy':[]}
    job=dict(moderatorka=str(presenter),zvuk=str(audio),fps=fps,vyska=height,
             vystup=str(output_dir/"experimental30.mp4"),kodek="auto",
             oznaceni_ai=False,strih=composition)
    if base.get("hlasky"):
        job["hlasky"]=str(existing("hlasky"))
    return job

def main():
    p=argparse.ArgumentParser()
    for name in ("base_job","preview","media_root","output_dir"):
        p.add_argument(name,type=Path)
    p.add_argument('--auto-layout',action='store_true')
    p.add_argument('--height',type=int,choices=(720,1080),default=1080)
    a=p.parse_args()
    base=json.loads(a.base_job.read_text(encoding="utf-8"))
    preview=json.loads(a.preview.read_text(encoding="utf-8"))["preview"]
    if a.auto_layout:
        from visual_direction30 import direct
        preview=direct(preview)
    job=build_job(base,preview,a.media_root,a.base_job.parent,a.output_dir,height=a.height)
    a.output_dir.mkdir(parents=True,exist_ok=False)
    from visual_graphics30 import overlays
    name=base.get("host") or Path(job["moderatorka"]).name
    job["strih"]["vrstvy"]=overlays(preview,a.output_dir,name,width=job["strih"]["sirka"],height=a.height)
    job["strih"]["cisty"]["vrstvy"]=overlays(preview,a.output_dir,name,clean=True,width=job["strih"]["sirka"],height=a.height)
    with (a.output_dir/"experimental30.json").open("x",encoding="utf-8") as f:
        json.dump(job,f,ensure_ascii=False,indent=2)

if __name__=="__main__":
    main()
