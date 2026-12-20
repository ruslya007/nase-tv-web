"""Ilustrace z Visual AI ve výrobě (0.4.15, opt-in). Zapnutí: soubor portal074-monitor/ilustrace.zapnuto nebo NTV_ILUSTRACE=1.
Vybere schválenou ilustraci (auto-schválení nebo Studio) z archivu ntv-visual-ai, nejméně použitou.
Chybějící rubriky zapíše do ilustrace-chybi.jsonl pro večerní dávku. Jakákoli chyba = výroba pokračuje bez ilustrace."""
import json, os, shutil, sys, time
from pathlib import Path
R = Path(__file__).resolve().parent
VA = R.parent / "ntv-visual-ai"
CHYBI = R / "ilustrace-chybi.jsonl"


def zapnuto():
    return os.getenv("NTV_ILUSTRACE") == "1" or (R / "ilustrace.zapnuto").exists()


def archiv_cesta():
    return Path(os.getenv("NTV_ILUSTRACE_ARCHIV") or (VA / "archiv-vyroba"))


def _prvni_veta(text):
    return (text or "").replace("\n", " ").split(". ")[0][:300]


def vyber(x, cat, media):
    """Vrátí řádek podkladu pro obraz28 nebo None."""
    if not zapnuto():
        return None
    try:
        if str(VA) not in sys.path: sys.path.insert(0, str(VA))
        from archive import Archive
        from prompt_engine import prompt
        from quality import candidate
        p = prompt(cat, x.get("title", ""), _prvni_veta(x.get("text", "")))
        if p.get("blocked"):
            return None
        root = archiv_cesta()
        if not (root / "archive.sqlite3").exists() and not root.exists():
            _chybi(p, x); return None
        a = Archive(root)
        try:
            vse = [m for m in a.search(p["category"]) if Path(m["file"]).suffix.lower() in (".png", ".jpg", ".jpeg")
                   and m.get("broadcast_ok", True) and candidate(m, a.root, p["category"])["ok"]]
            tema = [m for m in vse if p.get("topic") and m.get("topic") == p["topic"]]
            kandidati = tema or vse
            if not kandidati:
                _chybi(p, x); return None
            item = str(x.get("id", ""))
            m = min(kandidati, key=lambda m: (a.uses(m["id"], 3, item), a.uses(m["id"], 30, item), m["id"]))
            if a.uses(m["id"], 3, item) >= 2:
                _chybi(dict(p, varianta=True), x)  # i nejméně použitá je poslední dny častá → nová varianta večer
            cil = Path(media) / "ilustrace" / (m["id"][:16] + Path(m["file"]).suffix.lower())
            if not cil.exists():
                cil.parent.mkdir(parents=True, exist_ok=True); shutil.copyfile(a.root / m["file"], cil)
            a.record_use(m["id"], item)
            model = {"sdxl": "SDXL"}.get(m.get("model", "sdxl"), m.get("model", "AI"))
            return dict(file=str(cil.relative_to(media)).replace("\\", "/"), credit="FreeCZTV / AI · " + model,
                        kind="ILUSTRACE AI", reason="Ilustrace AI • " + (p.get("topic") or p["category"]), url="")
        finally:
            a.close()
    except Exception as e:  # nikdy nezastavit výrobu
        try: print("Ilustrace AI přeskočena:", e, file=sys.stderr)
        except Exception: pass
        return None


def _chybi(p, x):
    try:
        with CHYBI.open("a", encoding="utf-8") as f:
            f.write(json.dumps(dict(p, zprava=str(x.get("id", "")), ts=time.time()), ensure_ascii=False) + "\n")
    except OSError:
        pass
