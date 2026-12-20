"""Compile sentence cues to a shared scene timeline; no generative inference."""
from production230 import validate
def compile_scene(cues,actors,cameras,format="news"):
    if not cues: raise ValueError("empty cues")
    shots=[]
    for cue in cues:
        preferred={"dialogue":"front","explanation":"side","establishing":"wide"}.get(cue.get("intent"),"front")
        camera=cue.get("camera",preferred if preferred in cameras else next(iter(cameras)))
        shots.append({"start":cue["start"],"end":cue["end"],"camera":camera,"actors":cue.get("actors",[]),"wall":cue.get("wall")})
    return validate({"version":1,"format":format,"duration":shots[-1]["end"],"actors":actors,"cameras":cameras,"shots":shots})
