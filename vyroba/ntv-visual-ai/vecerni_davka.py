"""Večerní dávka ilustrací (0.4.15): z ilustrace-chybi.jsonl vygeneruje chybějící ilustrace SDXL pod zámkem vyroba.lock,
uvolní VRAM a synchronizuje se Studiem (auto-schválení podle pravidla). Bez placeného API.

  python vecerni_davka.py [--limit 10] [--checkpoint sd_xl_base_1.0.safetensors]
"""
import argparse, json, sys
from pathlib import Path
from archive import Archive
from generate_batch import run_pending, DEFAULT_LOCK
import comfy_local
R = Path(__file__).resolve().parent
CHYBI = R.parent / "portal074-monitor" / "ilustrace-chybi.jsonl"


def nacti(soubor):
    seen, out = set(), []
    for radek in soubor.read_text(encoding="utf-8").splitlines() if soubor.exists() else []:
        try: p = json.loads(radek)
        except ValueError: continue
        k = (p.get("category"), p.get("topic"), bool(p.get("varianta")))
        if p.get("blocked") or k in seen: continue
        seen.add(k); out.append(p)
    return out


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--limit", type=int, default=10)
    ap.add_argument("--checkpoint", default="sd_xl_base_1.0.safetensors")
    ap.add_argument("--archiv", type=Path, default=R / "archiv-vyroba")
    ap.add_argument("--comfy-vystup", type=Path, required=True, help="složka ComfyUI\\output")
    a = ap.parse_args()
    pending = nacti(CHYBI)
    print(f"Chybí ilustrace pro {len(pending)} rubrik/témat", flush=True)
    if pending:
        try: comfy_local.request("/object_info/CheckpointLoaderSimple")
        except Exception: print("ComfyUI neběží – dávka odložena (výroba jede bez ilustrací)"); return 0
        arch = Archive(a.archiv)
        try:
            for p in pending:  # varianta: stejný prompt, jiný seed
                p.setdefault("shot", 0)
            ids = run_pending(pending, arch, a.comfy_vystup, a.checkpoint, DEFAULT_LOCK, limit=min(20, max(1, a.limit)))
            print("Vygenerováno:", len(ids), flush=True)
        finally:
            arch.close()
        CHYBI.unlink(missing_ok=True)
    ini = R.parent / "hlasy-moderatorek" / "nastaveni.ini"
    if ini.exists():
        import subprocess
        return subprocess.call([sys.executable, str(R / "studio_sync.py"), str(a.archiv)])
    print("nastaveni.ini chybí – bez synchronizace se Studiem (nic se neschválí)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
