"""Synchronizace archivu ilustrací se Studiem (Claude 0.4.12).

  python studio_sync.py ARCHIV [--adresa https://freecztv.online] [--klic-ini ../hlasy-moderatorek/nastaveni.ini]

1. stáhne pravidlo automatického schvalování ze Studia,
2. je-li zapnuté, schválí čekající ilustrace, které splní pravidlo (licence modelu pro vysílání, ILUSTRACE AI,
   technická kontrola, povolená rubrika); v auditu je jméno a datum toho, kdo pravidlo zapnul,
3. nahraje do Studia náhledy (JPEG 640×360) všech nových ilustrací se stavem,
4. převezme rozhodnutí ze Studia (schválit, zamítnout, stáhnout, obnovit) do lokálního archivu.
Klíč výrobny se čte z nastaveni.ini (jako hlasy moderátorek); do Gitu nepatří.
"""
import argparse
import base64
import configparser
import io
import json
import urllib.request
from pathlib import Path
from PIL import Image
from archive import Archive
from quality import inspect_image
from prompt_engine import prompt

BLOKOVANE = set(json.loads(Path(__file__).with_name("profiles.json").read_text(encoding="utf-8")).get("blocked", {}))


class Studio:
    def __init__(self, adresa, klic):
        if not (adresa.startswith("https://") or adresa.startswith("http://127.0.0.1")):
            raise ValueError("Adresa Studia musí být https")
        self.adresa, self.klic = adresa.rstrip("/"), klic

    def _req(self, a, data=None, params=""):
        req = urllib.request.Request(f"{self.adresa}/api/ilustrace.php?a={a}{params}",
                                     data=None if data is None else json.dumps(data).encode(),
                                     headers={"X-NTV-Key": self.klic, "Content-Type": "application/json"})
        with urllib.request.urlopen(req, timeout=60) as r:
            d = json.loads(r.read(2_000_000))
        if not d.get("ok"):
            raise RuntimeError(d.get("error") or "Studio odmítlo požadavek")
        return d

    def pravidlo(self): return self._req("pravidlo")["pravidlo"]
    def nahraj(self, data): return self._req("nahraj", data)
    def rozhodnuti(self, od): return self._req("rozhodnuti", params=f"&od={int(od)}")


def splnuje_pravidlo(m, root):
    """Automatické kritérium (obličeje povoleny rozhodnutím správce 2026-12-19)."""
    if m.get("rejected") or not m.get("review_required"):
        return False, "není čekající"
    if m.get("broadcast_ok") is False:
        return False, "licence modelu nedovoluje vysílání"
    if "AI" not in str(m.get("kind", "")):
        return False, "chybí označení ILUSTRACE AI"
    if m.get("category") in BLOKOVANE:
        return False, "zakázaná rubrika"
    q = inspect_image(Path(root) / m["file"])
    return (True, "ok") if q["ok"] else (False, q.get("reason", "technická kontrola"))


def licence_text(m):
    return f"AI ilustrace FreeCZTV, {m.get('model') or 'SDXL'} ({m.get('model_license') or 'CreativeML Open RAIL++-M'})"


def nahled(path):
    with Image.open(path) as im:
        im = im.convert("RGB"); im.thumbnail((640, 360))
        b = io.BytesIO(); im.save(b, "JPEG", quality=80)
    return base64.b64encode(b.getvalue()).decode()


def sync(archive, studio, stav_soubor):
    stav = json.loads(stav_soubor.read_text(encoding="utf-8")) if stav_soubor.exists() else {"nahrano": {}, "od": 0}
    hlaseni = {"auto": 0, "nahrano": 0, "prevzato": 0}
    pr = studio.pravidlo()
    if pr.get("auto"):
        podpis = f"automaticky (pravidlo zapnul {pr.get('kdo')}, {pr.get('od')})"
        for m in archive.search(pending=True):
            ok, _ = splnuje_pravidlo(m, archive.root)
            if ok:
                archive.approve(m["id"], podpis, licence_text(m), True, note="pravidlo Studia"); hlaseni["auto"] += 1
    if isinstance(stav["nahrano"], list):  # starší formát
        stav["nahrano"] = {i: "ceka" for i in stav["nahrano"]}
    for m in archive.search():
        if Path(m["file"]).suffix.lower() == ".mp4":
            continue
        auto = not m.get("review_required") and str(m.get("reviewed_by", "")).startswith("automaticky")
        chci = "schvaleno" if auto else "ceka"
        if stav["nahrano"].get(m["id"]) in (chci, "schvaleno") or (m["id"] in stav["nahrano"] and not auto):
            continue
        r = studio.nahraj({"id": m["id"], "meta": m, "stav": chci, "auto": auto,
                           "pravidlo": m.get("reviewed_by", ""), "nahled": nahled(archive.root / m["file"])})
        stav["nahrano"][m["id"]] = r.get("stav", chci); hlaseni["nahrano"] += 1
    d = studio.rozhodnuti(stav["od"])
    for r in d["rozhodnuti"]:
        try:
            m = archive.get(r["id"])
        except KeyError:
            continue
        kdo = f"{r['rozhodl']} (Studio)"
        if r["stav"] == "schvaleno" and (m.get("review_required") or m.get("rejected")):
            if str(r["rozhodl"]).startswith("automaticky"):
                continue
            archive.approve(r["id"], kdo, licence_text(m), True, note="schváleno ve Studiu", allow_rejected=True); hlaseni["prevzato"] += 1
        elif r["stav"] in ("zamitnuto", "stazeno") and not m.get("rejected"):
            archive.reject(r["id"], kdo, r.get("duvod") or r["stav"]); hlaseni["prevzato"] += 1
    stav["od"] = d["ted"] - 5
    stav_soubor.write_text(json.dumps(stav), encoding="utf-8")
    return hlaseni


def main():
    p = argparse.ArgumentParser()
    p.add_argument("archiv", type=Path)
    p.add_argument("--adresa")
    p.add_argument("--klic-ini", type=Path, default=Path(__file__).resolve().parent.parent / "hlasy-moderatorek" / "nastaveni.ini")
    a = p.parse_args()
    c = configparser.ConfigParser(); c.read(a.klic_ini, encoding="utf-8")
    s = c["vyrobna"] if c.has_section("vyrobna") else {}
    klic = (s.get("klic") or "").strip()
    if not klic:
        raise SystemExit("Chybí klíč výrobny v " + str(a.klic_ini))
    studio = Studio(a.adresa or (s.get("adresa") or "https://freecztv.online"), klic)
    arch = Archive(a.archiv)
    try:
        print(json.dumps(sync(arch, studio, a.archiv / "studio_sync.json"), ensure_ascii=False))
    finally:
        arch.close()


if __name__ == "__main__":
    main()
