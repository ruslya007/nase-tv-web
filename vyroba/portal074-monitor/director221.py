"""Opt-in director for existing 2D compositor. Times are seconds."""
import math

def validate(shots):
    if not isinstance(shots,list): raise ValueError("zabery_studia")
    last=-1
    for z in shots:
        if not isinstance(z,dict) or type(z.get("detail")) is not bool: raise ValueError("detail")
        t=z.get("od")
        if type(t) not in (int,float) or not math.isfinite(t) or t<0 or t-last<0.6: raise ValueError("od")
        last=t
        if "rect" in z:
            r=z["rect"]
            if not isinstance(r,list) or len(r)!=4 or any(type(v) not in (int,float) or not math.isfinite(v) for v in r): raise ValueError("rect")
            x,y,w,h=r
            if min(x,y)<0 or min(w,h)<=0 or x+w>1280 or y+h>720: raise ValueError("rect bounds")
    return shots

def direct(article,duration):
    if "zabery_studia" in article: return validate(article["zabery_studia"])
    if duration<8: return []
    kind=str(article.get("porad") or article.get("c") or "").lower()  # 2.21b: skutečné zprávy mají rubriku v "c"
    if kind in ("rozhovor","mimoradne","mimořádné zprávy"):
        return validate([{"od":0,"detail":True},{"od":round(duration*.4,2),"detail":False}])
    if kind in ("sachy","šachy","pocasi","počasí","ekonomika","sport"):
        return validate([{"od":0,"detail":False}])
    return []
