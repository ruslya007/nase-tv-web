"""Technical image validation and conservative editorial routing.
Metadata match is not visual semantic verification or licensing approval.
"""
import math
from pathlib import Path
from PIL import Image
from prompt_engine import tokens

def inspect_image(path):
    try:
        with Image.open(path) as im:
            w,h=im.size
            if im.format not in ("PNG","JPEG","WEBP") or not (1<=w<=8192 and 1<=h<=8192):
                return {"ok":False,"reason":"unsupported format or dimensions"}
            im.verify()
        with Image.open(path) as im:
            im.load()
        if w<960 or h<540:
            return {"ok":False,"reason":"resolution below 960x540"}
        if abs(w/h-16/9)>0.15:
            return {"ok":False,"reason":"aspect ratio requires editorial crop"}
        return {"ok":True,"width":w,"height":h}
    except (OSError,ValueError,Image.DecompressionBombError):
        return {"ok":False,"reason":"invalid image"}

def candidate(asset,root,category,topic=None):
    if asset.get("rights_verified") is not True or asset.get("review_required") is not False:
        return {"ok":False,"reason":"editorial approval missing"}
    if not all(isinstance(asset.get(k),str) and asset[k].strip() for k in ("credit","license","file","kind")):
        return {"ok":False,"reason":"metadata incomplete"}
    if asset.get("category")!=category or (topic and asset.get("topic")!=topic):
        return {"ok":False,"reason":"topic mismatch"}
    root=Path(root).resolve()
    path=(root/asset["file"]).resolve()
    if not path.is_relative_to(root):
        return {"ok":False,"reason":"outside archive"}
    return inspect_image(path)
