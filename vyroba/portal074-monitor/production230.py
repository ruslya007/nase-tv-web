"""Experimental shared production scene contract, independent of rendering backend."""
import math

def number(v):
    return type(v) in (int,float) and math.isfinite(v)

def vector(v,n):
    return isinstance(v,list) and len(v)==n and all(number(x) for x in v)

def validate(project):
    # 2.30b (Claude): každý chybný vstup = ValueError s českou zprávou, nikdy KeyError/TypeError
    if not isinstance(project,dict): raise ValueError("projekt musí být objekt")
    if not isinstance(project.get("shots"),list) or not project["shots"]: raise ValueError("shots: neprázdný seznam")
    if not isinstance(project.get("actors",{}),dict) or not isinstance(project.get("cameras",{}),dict) or not project.get("cameras"): raise ValueError("actors/cameras")
    for shot in project["shots"]:
        if not isinstance(shot,dict) or not {"start","end","camera"}<=shot.keys(): raise ValueError("shot: start, end, camera")
        if not isinstance(shot.get("actors",[]),list) or not all(isinstance(a,dict) and "id" in a and "position" in a for a in shot.get("actors",[])): raise ValueError("shot actors")
    if project.get("version")!=1 or project.get("format") not in ("news","documentary","film","series","anime"):
        raise ValueError("project format")
    duration=project.get("duration")
    if not number(duration) or duration<=0: raise ValueError("duration")
    actors=project.get("actors",{})
    cameras=project.get("cameras",{})
    for name,c in cameras.items():
        if not isinstance(name,str) or not isinstance(c,dict): raise ValueError("camera object")
        if not vector(c.get("position"),3) or not vector(c.get("target"),3) or c["position"]==c["target"]: raise ValueError("camera "+name)
        if not number(c.get("fov")) or not 10<=c["fov"]<=100: raise ValueError("fov")
    last=0
    for shot in project["shots"]:
        a,b=shot["start"],shot["end"]
        if not number(a) or not number(b) or a!=last or not a<b<=duration: raise ValueError("shot timing")
        if not isinstance(shot["camera"],str) or shot["camera"] not in cameras: raise ValueError("camera reference")
        for actor in shot.get("actors",[]):
            if not isinstance(actor["id"],str) or actor["id"] not in actors or not vector(actor["position"],3) or not number(actor.get("yaw",0)): raise ValueError("actor reference or transform")
            if "track" in actor:   # 2.43: dráha herce v čase záběru (stejná pravidla jako scena238.rs over_drahu)
                tr=actor["track"]
                if not isinstance(tr,list) or len(tr)<2 or not all(isinstance(k,dict) and number(k.get("time")) and vector(k.get("position"),3) for k in tr): raise ValueError("track")
                if any(k["time"]<0 or k["time"]>b-a+1e-9 for k in tr) or any(q["time"]<=p["time"] for p,q in zip(tr,tr[1:])): raise ValueError("track timing")
        last=b
    if last!=duration: raise ValueError("incomplete timeline")
    return project

def sample(project,t):
    validate(project)
    if not number(t) or not 0<=t<project["duration"]: raise ValueError("time")
    shot=next(s for s in project["shots"] if s["start"]<=t<s["end"])
    return {"camera":project["cameras"][shot["camera"]],"actors":shot.get("actors",[]),"wall":shot.get("wall"),"local_time":t-shot["start"]}
