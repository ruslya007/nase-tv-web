"""Offline media preflight; no downloads or production writes."""
import json
import subprocess
from pathlib import Path

def probe(asset, root, timeout=10):
    root=Path(root).resolve()
    p=(root/asset["file"]).resolve()
    if not p.is_relative_to(root) or not p.is_file():
        return None
    if p.suffix.lower() not in {".jpg",".jpeg",".png",".mp4"}:
        return None
    try:
        r=subprocess.run(["ffprobe","-v","error","-select_streams","v:0","-show_entries","stream=width,height,codec_name:format=duration","-of","json",str(p)],capture_output=True,text=True,timeout=timeout,check=True)
        data=json.loads(r.stdout)
        stream=data["streams"][0]
        if not (0 < int(stream["width"]) <= 8192 and 0 < int(stream["height"]) <= 8192):
            return None
        return dict(width=stream["width"],height=stream["height"],codec=stream.get("codec_name"),duration=data.get("format",{}).get("duration"))
    except (OSError,ValueError,KeyError,IndexError,TypeError,subprocess.SubprocessError):
        return None

def preflight(assets,root):
    accepted=[]
    for asset in assets:
        if asset.get("rights_verified") is not True:
            continue
        metadata=probe(asset,root)
        if metadata is not None:
            accepted.append(dict(asset,probe=metadata))
    return accepted
