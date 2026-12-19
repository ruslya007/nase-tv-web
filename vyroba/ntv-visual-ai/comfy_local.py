"""Local ComfyUI SDXL API workflow; no external service or automatic model download."""
import argparse
import json
import urllib.request
import time
import secrets
import os
from pathlib import Path

BASE=os.environ.get("NTV_COMFY","http://127.0.0.1:8188")
if not BASE.startswith(("http://127.0.0.1","http://localhost")):raise SystemExit("ComfyUI must be local (127.0.0.1)")

def request(path,payload=None):
    req=urllib.request.Request(BASE+path,data=None if payload is None else json.dumps(payload).encode(),headers={"Content-Type":"application/json"})
    with urllib.request.urlopen(req,timeout=30) as response:
        body=response.read()
        return json.loads(body) if body.strip() else {}

def workflow(prompt,checkpoint,seed):
    def node(cls,**inputs):return {"class_type":cls,"inputs":inputs}
    return {
        "1":node("CheckpointLoaderSimple",ckpt_name=checkpoint),
        "2":node("CLIPTextEncode",text=prompt["positive"],clip=["1",1]),
        "3":node("CLIPTextEncode",text=prompt["negative"],clip=["1",1]),
        "4":node("EmptyLatentImage",width=1344,height=768,batch_size=1),
        "5":node("KSampler",model=["1",0],positive=["2",0],negative=["3",0],latent_image=["4",0],seed=seed,steps=25,cfg=6.0,sampler_name="dpmpp_2m",scheduler="karras",denoise=1.0),
        "6":node("VAEDecode",samples=["5",0],vae=["1",2]),
        "7":node("SaveImage",images=["6",0],filename_prefix="NTV/illustration")
    }

def generate(prompt,checkpoint,timeout=600):
    available=request("/object_info/CheckpointLoaderSimple")["CheckpointLoaderSimple"]["input"]["required"]["ckpt_name"][0]
    if checkpoint not in available:raise ValueError("Checkpoint not installed in local ComfyUI")
    seed=secrets.randbits(32)
    result=request("/prompt",{"prompt":workflow(prompt,checkpoint,seed)})
    if result.get("node_errors"):raise RuntimeError(str(result["node_errors"]))
    pid=result["prompt_id"]
    deadline=time.monotonic()+timeout
    while time.monotonic()<deadline:
        record=request("/history/"+pid).get(pid)
        if record:
            if record.get("status",{}).get("status_str")!="success":raise RuntimeError("ComfyUI generation failed")
            images=record.get("outputs",{}).get("7",{}).get("images",[])
            if not images:raise RuntimeError("No generated image")
            return {"images":images,"seed":seed,"checkpoint":checkpoint,"kind":"ILUSTRACE AI","review_required":True,"rights_verified":False}
        time.sleep(2)
    # 0.4.10: nenechat úlohu běžet po vypršení – zastavit ji a vyčistit frontu dřív, než se pustí zámek GPU
    stop()
    raise TimeoutError("Generation timed out; ComfyUI job interrupted and queue cleared")

def stop():
    """Interrupt the running job and clear the pending queue (best effort)."""
    for path,payload in (("/interrupt",{}),("/queue",{"clear":True})):
        try:request(path,payload)
        except Exception:pass

def free():
    """Unload models and free VRAM so the Rust renderer gets the GPU (ComfyUI /free)."""
    try:
        request("/free",{"unload_models":True,"free_memory":True});return True
    except Exception:
        return False

if __name__=="__main__":
    p=argparse.ArgumentParser()
    p.add_argument("prompt_json",type=Path);p.add_argument("checkpoint")
    p.add_argument("--submit",action="store_true",help="Actually generate locally")
    a=p.parse_args()
    prompt=json.loads(a.prompt_json.read_text(encoding="utf-8"))
    print(json.dumps(generate(prompt,a.checkpoint) if a.submit else workflow(prompt,a.checkpoint,0),indent=2,ensure_ascii=False))
