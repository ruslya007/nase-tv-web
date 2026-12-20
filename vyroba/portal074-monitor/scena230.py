"""Most mezi logikou režie 2.22 a společným formátem scény 2.30 (Claude, 2.30b).

Plán z rezie222 (časová osa `kamery` a `zabery_studia`) + studio s kamerami (ntv-render/studios/news30.json)
→ projekt production230 (souvislé záběry, kamery, herec), který čte náhled three.js (vyroba/nahled3d)
a později i 3D renderer. Jediný formát kamer pro všechny vrstvy.
"""
import json
from pathlib import Path
import production230

STUDIO = Path(__file__).resolve().parent.parent / "ntv-render" / "studios" / "news30.json"
FORMAT = {"zpravy": "news", "mimoradne": "news", "rozhovor": "news", "pocasi": "news", "sachy": "news", "sport": "news",
          "ekonomika": "news", "kultura": "documentary", "magazin": "documentary"}
POZICE = [0.0, 0.0, -1.25]   # moderátorka za stolem (Y nahoru, metry)


def nacti_studio(cesta=STUDIO):
    d = json.loads(Path(cesta).read_text(encoding="utf-8"))
    kamery = {c["id"]: {"position": c["position"], "target": c["target"], "fov": c["fov"]} for c in d["cameras"]}
    return kamery, d.get("objects", [])


def scena_z_planu(plan, delka, host="tereza", studio=STUDIO, stena=None):
    """plan = výstup rezie222.planuj; vrací ověřený projekt production230 (+ studio objekty a detail záběry)."""
    if not (isinstance(delka, (int, float)) and delka > 0): raise ValueError("délka")
    kamery, objekty = nacti_studio(studio)
    osa = [k for k in plan.get("kamery", []) if k["od"] < delka] or [{"od": 0.0, "kamera": "front", "prechod": "strih"}]
    if osa[0]["od"] > 0: osa.insert(0, {"od": 0.0, "kamera": osa[0]["kamera"], "prechod": "strih"})
    shots = []
    for i, k in enumerate(osa):
        if k["kamera"] not in kamery: raise ValueError(f"kamera {k['kamera']} není ve studiu")
        konec = osa[i + 1]["od"] if i + 1 < len(osa) else delka
        if konec <= k["od"]: continue
        s = {"start": float(k["od"]), "end": float(konec), "camera": k["kamera"], "transition": k.get("prechod", "strih"),
             "actors": [{"id": host, "position": list(POZICE), "yaw": 0}]}
        if k["kamera"] == "wall" or stena: s["wall"] = {"asset": stena}
        shots.append(s)
    shots[0]["start"] = 0.0; shots[-1]["end"] = float(delka)
    for a, b in zip(shots, shots[1:]): b["start"] = a["end"]
    projekt = {"version": 1, "format": FORMAT.get(plan.get("profil"), "news"), "duration": float(delka),
               "actors": {host: {"asset": None, "portrait": f"moderatorky/{host}/portret.png"}}, "cameras": kamery, "shots": shots,
               "studio": {"objects": objekty}, "detail": plan.get("zabery_studia", []), "rezie": {"profil": plan.get("profil"), "duvody": plan.get("duvody", [])}}
    return production230.validate(projekt)


if __name__ == "__main__":
    import sys
    plan = json.loads(Path(sys.argv[1] if len(sys.argv) > 1 else "rezie222.json").read_text(encoding="utf-8"))
    delka = float(sys.argv[2]) if len(sys.argv) > 2 else max([k["od"] for k in plan["kamery"]] + [10]) + 4
    Path("scena230.json").write_text(json.dumps(scena_z_planu(plan, delka), ensure_ascii=False, indent=1), encoding="utf-8")
    print("scena230.json")
