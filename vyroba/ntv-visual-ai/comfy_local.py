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

def workflow(prompt,checkpoint,seed,m=None):
    """m = záznam z modely.json; bez něj původní SDXL graf (zpětná kompatibilita)."""
    def node(cls,**inputs):return {"class_type":cls,"inputs":inputs}
    m=m or {"typ":"sdxl","sirka":1344,"vyska":768,"kroky":25,"cfg":6.0,"sampler":"dpmpp_2m","scheduler":"karras"}
    if m["typ"]=="flux-gguf":
        # FLUX přes doplněk ComfyUI-GGUF; T5 a CLIP zvlášť (T5 se na 8 GB odkládá do RAM)
        return {
            "1":node("UnetLoaderGGUF",unet_name=m["soubor"]),
            "2":node("DualCLIPLoader",clip_name1=m["t5"],clip_name2=m["clip_l"],type="flux"),
            "3":node("VAELoader",vae_name=m["vae"]),
            "4":node("CLIPTextEncode",text=prompt["positive"],clip=["2",0]),
            "5":node("FluxGuidance",conditioning=["4",0],guidance=m.get("guidance",3.5)),
            "6":node("ConditioningZeroOut",conditioning=["4",0]),
            "7":node("EmptySD3LatentImage",width=m["sirka"],height=m["vyska"],batch_size=1),
            "8":node("KSampler",model=["1",0],positive=["5",0],negative=["6",0],latent_image=["7",0],seed=seed,
                     steps=m["kroky"],cfg=m["cfg"],sampler_name=m["sampler"],scheduler=m["scheduler"],denoise=1.0),
            "9":node("VAEDecode",samples=["8",0],vae=["3",0]),
            "10":node("SaveImage",images=["9",0],filename_prefix="NTV/illustration")}
    g={"1":node("CheckpointLoaderSimple",ckpt_name=checkpoint)}
    mdl,clp=["1",0],["1",1]
    for i,l in enumerate(m.get("lora",[])):
        # řetěz LoRA nad SDXL (styl, téma); síla z registru
        k="L%d"%i;g[k]=node("LoraLoader",model=mdl,clip=clp,lora_name=l["soubor"],strength_model=l.get("sila",.8),strength_clip=l.get("sila",.8))
        mdl,clp=[k,0],[k,1]
    g.update({
        "2":node("CLIPTextEncode",text=prompt["positive"],clip=clp),
        "3":node("CLIPTextEncode",text=prompt["negative"],clip=clp),
        "4":node("EmptyLatentImage",width=m["sirka"],height=m["vyska"],batch_size=1),
        "5":node("KSampler",model=mdl,positive=["2",0],negative=["3",0],latent_image=["4",0],seed=seed,steps=m["kroky"],cfg=m["cfg"],sampler_name=m["sampler"],scheduler=m["scheduler"],denoise=1.0),
        "6":node("VAEDecode",samples=["5",0],vae=["1",2]),
        "7":node("SaveImage",images=["6",0],filename_prefix="NTV/illustration")})
    return g

def dostupne():
    """Názvy souborů modelů, které lokální ComfyUI zná (checkpointy, GGUF unet, CLIP/T5, VAE)."""
    out=set()
    for cls,key in (("CheckpointLoaderSimple","ckpt_name"),("UnetLoaderGGUF","unet_name"),("VAELoader","vae_name"),
                    ("DualCLIPLoader","clip_name1"),("LoraLoader","lora_name")):
        try:out.update(request("/object_info/"+cls)[cls]["input"]["required"][key][0])
        except Exception:pass
    return out

def generate(prompt,checkpoint,timeout=600,m=None,seed=None):
    if m is None:
        available=request("/object_info/CheckpointLoaderSimple")["CheckpointLoaderSimple"]["input"]["required"]["ckpt_name"][0]
        if checkpoint not in available:raise ValueError("Checkpoint not installed in local ComfyUI")
    else:
        have=dostupne();missing=[f for f in [m[k] for k in ("soubor","clip_l","t5","vae") if m.get(k)]+[l["soubor"] for l in m.get("lora",[])] if f not in have]
        if missing:raise ValueError("Model files not installed in local ComfyUI: "+", ".join(missing))
        checkpoint=m["soubor"]
        m=dict(m,vysilani=m["vysilani"] and all(l.get("vysilani",False) for l in m.get("lora",[])))
    seed=secrets.randbits(32) if seed is None else int(seed)&0xFFFFFFFF
    result=request("/prompt",{"prompt":workflow(prompt,checkpoint,seed,m)})
    if result.get("node_errors"):raise RuntimeError(str(result["node_errors"]))
    pid=result["prompt_id"]
    deadline=time.monotonic()+timeout
    while time.monotonic()<deadline:
        record=request("/history/"+pid).get(pid)
        if record:
            if record.get("status",{}).get("status_str")!="success":raise RuntimeError("ComfyUI generation failed")
            out_node="10" if (m and m["typ"]=="flux-gguf") else "7"
            images=record.get("outputs",{}).get(out_node,{}).get("images",[])
            if not images:raise RuntimeError("No generated image")
            return {"images":images,"seed":seed,"checkpoint":checkpoint,"model":(m or {}).get("klic","sdxl"),
                    "model_license":(m or {}).get("licence","CreativeML Open RAIL++-M"),"broadcast_ok":(m or {}).get("vysilani",True),
                    "kind":"ILUSTRACE AI","review_required":True,"rights_verified":False}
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
