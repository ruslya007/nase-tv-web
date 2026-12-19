"""Generate a synthetic test report, never real news or production output."""
import json
import subprocess
import tempfile
from pathlib import Path
from visual_pipeline30 import build

def demo(root):
    root=Path(root)
    root.mkdir(parents=True,exist_ok=True)
    assets=[]
    for name,color,tag in [("vlak","blue","vlak"),("radnice","green","radnice")]:
        p=root/(name+".png")
        subprocess.run(["ffmpeg","-v","error","-nostdin","-n","-f","lavfi","-i","color=c="+color+":s=1280x720","-frames:v","1","-threads","1",str(p)],check=True)
        assets.append(dict(file=p.name,description=tag,kind="TESTOVACI GRAFIKA",credit="Synthetic test fixture",license="CC0",rights_verified=True))
    result=build({"title":"TEST – nevysílat","text":"Vlak přijel. Radnice otevřela. Prší.","demo":True},assets,root,12,[0,4,8,12])
    assert [s["typ"] for s in result["preview"]["shots"]]==["Obraz","Obraz","Studio"],result
    with (root/"demo.preview30.json").open("x",encoding="utf-8") as f:
        json.dump(result,f,ensure_ascii=False,indent=2)
    return result

if __name__=="__main__":
    with tempfile.TemporaryDirectory(prefix="ntv-visual30-") as d:
        print(json.dumps(demo(d),ensure_ascii=False,indent=2))
