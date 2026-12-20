"""FreeCZTV 2.61 – nový moderátor šachových pořadů (vymyšlená postava) přes lokální ComfyUI + SDXL.

  python novy_moderator.py                      4 varianty portrétu → varianty_moderator/vyber.html
  python novy_moderator.py --vyber 3            nainstaluje variantu 3 do moderatorky/<JMENO>/ (portret.png + maska.png)
  python novy_moderator.py --kalibrace          otevře stránku, kde klikáním označíte oči, ústa a hlavu → tvar.json

Postava je vymyšlená (žádná skutečná osoba), výstup je ILUSTRACE AI. Parametry SDXL jsou níže výslovně.
Pro použití ve výrobě: nastaveni.ini → [sachy] moderator = <JMENO> (až bude mužský hlas, viz větev vlastních hlasů).
"""
import json, random, sys, time, threading, webbrowser, io
from http.server import ThreadingHTTPServer, BaseHTTPRequestHandler
from pathlib import Path
from PIL import Image
for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")

R = Path(__file__).resolve().parent
JMENO = "vaclav"                      # složka moderátora (bez diakritiky)
ZOBRAZENE_JMENO = "Václav"
def _najdi_comfy():
    """ComfyUI: NTV_COMFY (např. http://127.0.0.1:8188), jinak přenosná verze 8188 nebo ComfyUI Desktop 8000."""
    import os, urllib.request
    kandidati = [os.getenv("NTV_COMFY", "").rstrip("/")] if os.getenv("NTV_COMFY") else []
    kandidati += ["http://127.0.0.1:8188", "http://127.0.0.1:8000"]
    for u in kandidati:
        try:
            urllib.request.urlopen(u + "/system_stats", timeout=3).read(); return u
        except OSError:
            continue
    return kandidati[0]
API = _najdi_comfy()
CKPT = "sd_xl_base_1.0.safetensors"
GEN = (896, 1344)                     # SDXL na výšku, poměr 2:3 (portrét do pasu)
KROKY, CFG, SAMPLER, SCHEDULER = 34, 6.0, "dpmpp_2m", "karras"
VARIANT = 4
PROMPT = ("waist-up photograph of a fictional distinguished Czech television chess commentator, man around sixty, "
          "short grey hair, neatly trimmed grey beard, thin-rimmed glasses, dark navy suit, white shirt, burgundy tie, "
          "calm trustworthy friendly expression, looking straight into the camera, mouth closed, hands together at waist level, "
          "bright light blue television studio background, soft even broadcast lighting, photorealistic, sharp focus, natural proportions")
NEG = ("text, logo, watermark, celebrity, famous person, extra arms, extra hands, deformed hands, extra fingers, cropped head, "
       "open mouth, teeth, sunglasses, dark background, desk, microphone stand, chess board, nsfw")
STYL = {"hlava": 0.6, "kyvani": 0.55, "dech": 1, "seed": 11, "duraz": 0.2, "pohled": 1, "usmev": 0.35}   # klidnější mužský projev
OUT = R / "varianty_moderator"


def req(path, data=None):
    body = None if data is None else json.dumps(data).encode()
    import urllib.request
    r = urllib.request.Request(API + path, body, {"Content-Type": "application/json"} if body else {})
    with urllib.request.urlopen(r, timeout=60) as f:
        b = f.read(); return json.loads(b) if b.strip().startswith((b"{", b"[")) else b


def generuj(seed):
    n = lambda c, **i: {"class_type": c, "inputs": i}
    wf = {"1": n("CheckpointLoaderSimple", ckpt_name=CKPT), "2": n("EmptyLatentImage", width=GEN[0], height=GEN[1], batch_size=1),
          "3": n("CLIPTextEncode", text=PROMPT, clip=["1", 1]), "4": n("CLIPTextEncode", text=NEG, clip=["1", 1]),
          "5": n("KSampler", model=["1", 0], positive=["3", 0], negative=["4", 0], latent_image=["2", 0], seed=seed, steps=KROKY,
                 cfg=CFG, sampler_name=SAMPLER, scheduler=SCHEDULER, denoise=1.0),
          "6": n("VAEDecode", samples=["5", 0], vae=["1", 2]), "7": n("SaveImage", images=["6", 0], filename_prefix="NTV/moderator")}
    pid = req("/prompt", {"prompt": wf})["prompt_id"]
    for _ in range(900):
        h = req("/history/" + pid)
        if pid in h and h[pid].get("outputs"):
            i = h[pid]["outputs"]["7"]["images"][0]
            return Image.open(io.BytesIO(req(f"/view?filename={i['filename']}&subfolder={i['subfolder']}&type={i['type']}"))).convert("RGB")
        time.sleep(1)
    raise TimeoutError("SDXL nedokončil portrét do 15 minut")


def varianty():
    try: req("/system_stats")
    except OSError: raise SystemExit("ComfyUI neběží (zkoušeno 127.0.0.1:8188 i :8000). Spusťte ComfyUI; jiný port: set NTV_COMFY=http://127.0.0.1:PORT")
    OUT.mkdir(exist_ok=True); html = ["<!doctype html><meta charset=utf-8><title>Moderátor šachů</title><style>body{font-family:sans-serif;background:#eef4fb}img{height:520px;margin:6px;border:2px solid #bcd}</style>",
                                      f"<h1>Moderátor šachů – vyberte variantu</h1><p>Instalace: <code>python novy_moderator.py --vyber ČÍSLO</code></p>"]
    for v in range(1, VARIANT + 1):
        seed = random.randrange(2**31); print(f"varianta {v} (seed {seed})…", flush=True)
        generuj(seed).save(OUT / f"moderator-{v}.png")
        html.append(f"<figure style='display:inline-block'><img src='moderator-{v}.png'><figcaption>{v} · seed {seed}</figcaption></figure>")
    req("/free", {"unload_models": True, "free_memory": True})
    (OUT / "vyber.html").write_text("".join(html), encoding="utf-8"); webbrowser.open((OUT / "vyber.html").as_uri())


def vyber(n):
    src = OUT / f"moderator-{n}.png"
    if not src.is_file(): raise SystemExit(f"Varianta {n} neexistuje – spusťte nejdřív bez parametrů.")
    d = R / JMENO; d.mkdir(exist_ok=True)
    Image.open(src).convert("RGB").save(d / "portret.png")
    # maska stejným postupem jako u moderátorek (svetle_pozadi.py: rembg + alpha matting)
    import subprocess, importlib.util
    if not (importlib.util.find_spec("rembg") and importlib.util.find_spec("pymatting")):
        print("Instaluji rembg a pymatting (vyříznutí postavy, stejné jako u moderátorek)…", flush=True)
        subprocess.run([sys.executable, "-m", "pip", "install", "rembg[cpu]==2.0.59", "pymatting==1.1.12"], check=True)
    subprocess.run([sys.executable, str(R / "svetle_pozadi.py"), str(d / "portret.png")], check=True)
    print("Nainstalováno do", d, "– teď spusťte: python novy_moderator.py --kalibrace")


STRANKA = """<!doctype html><meta charset=utf-8><title>Kalibrace tváře</title>
<style>body{font-family:sans-serif;background:#eef4fb;color:#0B2D6B;margin:16px}#c{cursor:crosshair;border:2px solid #9bd;max-height:86vh}b{color:#C9302C}</style>
<p>Klikněte postupně: <b id=k></b> &nbsp; <button onclick=zpet()>Zpět</button> <button id=ul onclick=uloz() disabled>Uložit tvar.json</button> <span id=s></span></p>
<canvas id=c></canvas><script>
const B=[['střed hlavy','stred'],['pravý okraj hlavy (u ucha)','okrajX'],['brada','okrajY'],['levé oko – vnější koutek (z vašeho pohledu vlevo)','o1v'],['levé oko – vnitřní koutek','o1i'],['levé oko – střed duhovky','o1d'],
['pravé oko – vnější koutek','o2v'],['pravé oko – vnitřní koutek','o2i'],['pravé oko – střed duhovky','o2d'],['střed úst','usta']];
let P=[],im=new Image();const c=document.getElementById('c'),x=c.getContext('2d');
im.onload=()=>{c.width=im.width;c.height=im.height;kresli()};im.src='/portret.png';
function kresli(){x.drawImage(im,0,0);x.fillStyle='#C9302C';P.forEach(p=>{x.beginPath();x.arc(p[0],p[1],Math.max(4,im.width/250),0,7);x.fill()});
 document.getElementById('k').textContent=P.length<B.length?(P.length+1)+'. '+B[P.length][0]:'hotovo';document.getElementById('ul').disabled=P.length<B.length}
c.onclick=e=>{if(P.length>=B.length)return;const r=c.getBoundingClientRect();P.push([Math.round((e.clientX-r.left)*c.width/r.width),Math.round((e.clientY-r.top)*c.height/r.height)]);kresli()};
function zpet(){P.pop();kresli()}
async function uloz(){const r=await fetch('/uloz',{method:'POST',body:JSON.stringify(P)});document.getElementById('s').textContent=(await r.json()).zprava}
</script>"""


def kalibrace():
    d = R / JMENO; portret = d / "portret.png"
    if not portret.is_file(): raise SystemExit("Chybí portrét – nejdřív --vyber.")

    class H(BaseHTTPRequestHandler):
        def log_message(self, *a): pass
        def posli(self, b, typ):
            self.send_response(200); self.send_header("Content-Type", typ); self.end_headers(); self.wfile.write(b)
        def do_GET(self):
            self.posli(portret.read_bytes(), "image/png") if self.path == "/portret.png" else self.posli(STRANKA.encode(), "text/html; charset=utf-8")
        def do_POST(self):
            p = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
            if len(p) != 10: return self.posli(json.dumps({"zprava": "chybí body"}).encode(), "application/json")
            st, ox, oy, o1v, o1i, o1d, o2v, o2i, o2d, us = p
            sirka_oka = lambda a, b: abs(a[0] - b[0])
            tvar = {"jmeno": ZOBRAZENE_JMENO,
                    "hlava": {"stred": st, "polomer": [abs(ox[0] - st[0]), abs(oy[1] - st[1])]},
                    "oci": [{"vnejsi": o1v, "vnitrni": o1i, "horni": round(sirka_oka(o1v, o1i) * .17, 1), "dolni": round(sirka_oka(o1v, o1i) * .08, 1),
                             "duhovka": [o1d[0], o1d[1], round(sirka_oka(o1v, o1i) * .16)]},
                            {"vnejsi": o2v, "vnitrni": o2i, "horni": round(sirka_oka(o2v, o2i) * .17, 1), "dolni": round(sirka_oka(o2v, o2i) * .08, 1),
                             "duhovka": [o2d[0], o2d[1], round(sirka_oka(o2v, o2i) * .16)]}],
                    "usta": us, "krivka": [round(abs(o2v[0] - o1v[0]) * .27), 1, 0, -7], "styl": STYL}
            (d / "tvar.json").write_text(json.dumps(tvar, ensure_ascii=False, indent=2), encoding="utf-8")
            self.posli(json.dumps({"zprava": "Uloženo: " + str(d / "tvar.json")}, ensure_ascii=False).encode(), "application/json")

    srv = ThreadingHTTPServer(("127.0.0.1", 8791), H)
    threading.Timer(.8, lambda: webbrowser.open("http://127.0.0.1:8791/")).start()
    print("Kalibrace běží na http://127.0.0.1:8791/ (ukončení Ctrl+C)")
    try: srv.serve_forever()
    except KeyboardInterrupt: pass


if __name__ == "__main__":
    if "--vyber" in sys.argv: vyber(int(sys.argv[sys.argv.index("--vyber") + 1]))
    elif "--kalibrace" in sys.argv: kalibrace()
    else: varianty()
