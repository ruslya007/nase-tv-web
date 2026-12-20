"""FreeCZTV 2.21 – skutečný test na GPU (RTX 4060). Spouští Test-221.cmd. Nic se nepublikuje.
Pro každou moderátorku (Tereza, Adéla, Věra, Simona) vyrenderuje 1920×1080 50 fps (export + čistý obraz):
  213   = původní čtvercový portrét, výchozí nastavení (musí odpovídat výrobě 2.13)
  pas   = portrét do pasu (provizorní prodloužení, není SDXL – jen geometrie záběru)
  rezie = portrét do pasu + horní okraj 65 + pohyb těla 0.5 + detail 1.5–3 s + posun okna 3 s
Měří FPS renderu, špičku VRAM (nvidia-smi), ověří stopy obou výstupů a uloží snímky do test221/."""
import json, os, shutil, subprocess as sp, sys, threading, time
from pathlib import Path
R = Path(__file__).resolve().parent; V = R.parent; O = V / "test221"
EXE = V / "ntv-render" / "target" / "release" / ("ntv-render.exe" if os.name == "nt" else "ntv-render")
CAM = EXE.with_name("studio_camera30" + (".exe" if os.name == "nt" else ""))
sys.path.insert(0, str(V / "moderatorky"))


def vram():
    try:
        return int(sp.check_output(["nvidia-smi", "--query-gpu=memory.used", "--format=csv,noheader,nounits"], text=True, timeout=5).split()[0])
    except Exception:
        return None


class Spicka(threading.Thread):
    def __init__(s): super().__init__(daemon=True); s.max = 0; s.bez = True
    def run(s):
        while s.bez:
            v = vram(); s.max = max(s.max, v or 0); time.sleep(.25)


def pripravit_portrety():
    import rozsir_portrety as rp
    from PIL import Image, ImageFilter
    m0 = O / "moderatorky"
    if m0.exists(): shutil.rmtree(m0)
    shutil.copytree(V / "moderatorky", m0, ignore=shutil.ignore_patterns("varianty", "__pycache__"))
    for m in rp.MOD:
        rp.kalibruj(m0, m)
        shutil.copytree(m0 / m, m0 / (m + "_pas"))
        p = Image.open(m0 / m / "portret.png").convert("RGB"); w, h = p.size; H = round(w * 1.5)
        q = Image.new("RGB", (w, H)); q.paste(p, (0, 0))
        q.paste(p.crop((0, h - 8, w, h)).resize((w, H - h)).filter(ImageFilter.GaussianBlur(20)), (0, h))
        q.save(m0 / (m + "_pas") / "portret.png")
    return m0


def main():
    O.mkdir(exist_ok=True); os.chdir(R)
    m0 = pripravit_portrety()
    x = json.loads((R / "demo28.json").read_text(encoding="utf8"))[0]
    try:
        gpu = sp.run(["nvidia-smi", "--query-gpu=name,driver_version,memory.total", "--format=csv,noheader"], capture_output=True, text=True).stdout.strip()
    except OSError:
        gpu = "bez nvidia-smi"
    vys = {"gpu": gpu, "vysledky": []}
    for m in ["tereza", "adela", "vera", "simona"]:
        x["host"] = m
        (R / "zprava.json").write_text(json.dumps(x, ensure_ascii=False), encoding="utf8")
        sp.run([sys.executable, "hlas27.py"], check=True)
        for sc, mod, env, zab in (("213", m, {}, None), ("pas", m + "_pas", {}, None),
                                  ("rezie", m + "_pas", {"NTV_HORNI_OKRAJ": "65", "NTV_POHYB_TELA": "0.5"},
                                   [{"od": 0, "detail": False}, {"od": 1.5, "detail": True}, {"od": 3.0, "detail": False, "rect": [40, 40, 560, 600]}]),
                                  ("auto", m + "_pas", {"NTV_REZIE222": "1"}, None)):
            y = dict(x); y.pop("zabery_studia", None)
            if zab: y["zabery_studia"] = zab
            (R / "zprava.json").write_text(json.dumps(y, ensure_ascii=False), encoding="utf8")
            (R / "uloha25.json").write_text(json.dumps(dict(moderatorka=str(m0 / mod), zvuk="hlas25.wav", hlasky="hlasky25.json", vystup="studio.mp4",
                                                          prubeh="prubeh.json", oznaceni_ai=False, fps=int(os.getenv("T221_FPS", "50")), vyska=int(os.getenv("T221_H", "1080")))), encoding="utf8")
            sp.run([sys.executable, "rezie29.py"], check=True, env=dict(os.environ, **env))
            v0 = vram(); sp_ = Spicka(); sp_.start(); t = time.time()
            r = sp.run([str(EXE), "uloha29.json"], capture_output=True, text=True)
            sp_.bez = False; sp_.join()
            log = [l for l in r.stderr.splitlines() if l.startswith(("GPU:", "Kodek", "Hotovo", "Čistý", "NVENC"))]
            vyst = {}
            for f in ("test.mp4", "test-web.mp4"):
                try:
                    q = json.loads(sp.check_output(["ffprobe", "-v", "error", "-show_entries", "stream=codec_name,width,height,duration,r_frame_rate", "-of", "json", f]))["streams"]
                except Exception as e:
                    q = str(e)
                vyst[f] = q
                for ss in (1, 2.5, 3.5):
                    sp.run(["ffmpeg", "-v", "error", "-y", "-ss", str(ss), "-i", f, "-frames:v", "1", "-vf", "scale=960:-1", str(O / f"{m}-{sc}-{f[:-4]}-{ss}.jpg")])
            z = dict(moderatorka=m, scenar=sc, rc=r.returncode, cas_s=round(time.time() - t, 1), vram_pred=v0, vram_spicka=sp_.max, log=log, vystupy=vyst,
                     chyba=r.stderr[-800:] if r.returncode else "")
            vys["vysledky"].append(z); print(m, sc, r.returncode, *log, f"VRAM {sp_.max} MB", flush=True)
    for c in ("front", "left", "right", "wide", "wall", "crane"):
        sp.run([str(CAM), str(V / "ntv-render" / "studios" / "news30.json"), str(O / f"kamera-{c}.svg"), c, "solid"])
    (O / "vysledky221.json").write_text(json.dumps(vys, ensure_ascii=False, indent=1), encoding="utf8")
    print("Hotovo:", O / "vysledky221.json")


if __name__ == "__main__":
    main()
