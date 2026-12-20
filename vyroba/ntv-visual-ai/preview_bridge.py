"""Opt-in bridge to existing preview30; no production writes or generation."""
import argparse
import json
import sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parent.parent/"portal074-monitor"))
from visual_speech30 import spoken_text, sentences, boundaries
from visual_plan30 import plan
from visual_adapter30 import adapt
from archive import Archive
from quality import candidate
from prompt_engine import prompt

VARIANTA_PO=2  # obrázek použitý v ≥2 jiných zprávách za 3 dny → vygenerovat novou variantu

def zapis_pouziti(archive,result,item):
    """Po vyrobení pořadu zapsat, které obrázky se použily (volá výroba, ne náhled)."""
    for s in result["preview"]["shots"]:
        a=s.get("podklad") or {}
        if a.get("id"):archive.record_use(a["id"],item)

def build(article,category,archive,duration,cuts=None,item=None):
    speech=spoken_text(article)
    parts=sentences(speech)
    board=plan(speech,duration,[],archive.root,boundaries(cuts,speech,duration))
    pending=[]
    uses={}
    for i,(sentence,shot) in enumerate(zip(parts,board["shots"])):
        p=prompt(category,article["title"],sentence)
        if p.get("blocked"):continue  # počasí: bez AI obrazu, shot zůstává studio
        matches=[a for a in archive.search(p["category"],p["topic"]) if Path(a["file"]).suffix.lower() in (".png",".jpg",".jpeg") and candidate(a,archive.root,p["category"],p["topic"])["ok"]]
        if matches:
            # nejméně použitý obrázek: nejdřív v této zprávě, pak napříč zprávami (30 dní), pak v posledních 3 dnech
            asset=min(matches,key=lambda a:(uses.get(a["file"],0),archive.uses(a["id"],3,item) if "id" in a else 0,
                                           archive.uses(a["id"],30,item) if "id" in a else 0,a["file"]))
            uses[asset["file"]]=uses.get(asset["file"],0)+1
            shot.update(typ="Obraz",podklad=asset)
            if "id" in asset and archive.uses(asset["id"],3,item)>=VARIANTA_PO:
                # všechny vhodné obrázky jsou poslední dny použité jinde → naplánovat novou variantu
                pending.append(dict(p,shot=i,od=shot["od"],do=shot["do"],varianta=True))
        else:
            pending.append(dict(p,shot=i,od=shot["od"],do=shot["do"]))
    return {"version":1,"timing":board["timing"],"duration":duration,"preview":adapt(article,board),"pending_generation":pending}

def main():
    p=argparse.ArgumentParser()
    for name in ("input","archive","output"):p.add_argument(name,type=Path)
    a=p.parse_args()
    if not a.output.name.endswith(".preview30.json"):p.error("Use .preview30.json output")
    d=json.loads(a.input.read_text(encoding="utf-8"))
    archive=Archive(a.archive)
    try:result=build(d["article"],d["category"],archive,float(d["duration"]),d.get("cuts"),d.get("id"))
    finally:archive.close()
    with a.output.open("x",encoding="utf-8") as f:json.dump(result,f,ensure_ascii=False,indent=2)

if __name__=="__main__":main()
