"""Choose layouts without modifying the source storyboard."""
from copy import deepcopy

def direct(preview):
    result=deepcopy(preview)
    walls=0
    previous_wall=False
    for shot in result["shots"]:
        if shot["typ"]!="Obraz":
            previous_wall=False
            continue
        duration=float(shot["do"])-float(shot["od"])
        if "layout" in shot:
            previous_wall=shot["layout"] in {"wall","wall_left","wall_right"}
            continue
        asset=shot["podklad"]
        kind=str(asset.get("kind","")).casefold()
        detailed=any(k in kind for k in ("map","graf","chart","tabul","document","dokument"))
        if duration>=4 and not detailed and not previous_wall:
            shot["layout"]="wall_left" if walls%2==0 else "wall_right"
            walls+=1
            previous_wall=True
        else:
            shot["layout"]="full"
            previous_wall=False
    return result
