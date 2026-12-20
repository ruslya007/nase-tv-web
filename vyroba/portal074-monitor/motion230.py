"""Backend-neutral motion sampling. Root motion only; no IK or skinning."""
import math
def interpolate(keys,t):
    if not keys: raise ValueError("empty track")
    if not isinstance(t,(int,float)) or not math.isfinite(t): raise ValueError("time")
    if any(not isinstance(k,dict) or not isinstance(k.get("time"),(int,float)) or not isinstance(k.get("position"),list) for k in keys): raise ValueError("invalid track")
    if any(not math.isfinite(k["time"]) or len(k["position"])!=3 or not all(math.isfinite(v) for v in k["position"]) or not math.isfinite(k.get("yaw",0)) for k in keys): raise ValueError("invalid track")
    if any(b["time"]<=a["time"] for a,b in zip(keys,keys[1:])): raise ValueError("unordered track")
    if t<=keys[0]["time"]: return dict(keys[0])
    if t>=keys[-1]["time"]: return dict(keys[-1])
    a,b=next((a,b) for a,b in zip(keys,keys[1:]) if a["time"]<=t<b["time"])
    u=(t-a["time"])/(b["time"]-a["time"])
    e=u*u*(3-2*u)
    yaw=a.get("yaw",0)
    delta=(b.get("yaw",0)-yaw+180)%360-180
    return {"time":t,"position":[x+(y-x)*e for x,y in zip(a["position"],b["position"])],"yaw":yaw+delta*e}
