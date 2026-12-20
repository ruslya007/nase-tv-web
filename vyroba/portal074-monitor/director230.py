"""Compile sentence cues to a shared scene timeline; no generative inference."""
from production230 import validate
def compile_scene(cues,actors,cameras,format="news"):
    if not cues: raise ValueError("empty cues")
    if not cameras: raise ValueError("no cameras")
    if not all(isinstance(c,dict) and "start" in c and "end" in c for c in cues): raise ValueError("cue: start, end")
    shots=[]
    for cue in sorted(cues,key=lambda c:c["start"]):
        preferred={"dialogue":"front","explanation":"side","establishing":"wide"}.get(cue.get("intent"),"front")
        camera=cue.get("camera",preferred if preferred in cameras else next(iter(cameras)))
        shots.append({"start":cue["start"],"end":cue["end"],"camera":camera,"actors":cue.get("actors",[]),"wall":cue.get("wall")})
    return validate({"version":1,"format":format,"duration":shots[-1]["end"],"actors":actors,"cameras":cameras,"shots":shots})
