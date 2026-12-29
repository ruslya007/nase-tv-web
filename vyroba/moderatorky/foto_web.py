"""Naše TV 2.86 – z portrétů výroby (portret.png, maska.png, tvar.json) vytvoří podobu pro animované vysílání na webu:
assets/foto/<id>-cut.webp (výřez s průhledným pozadím), <id>-hloubka.png a body očí a úst v assets/moderatori.json.
Spuštění: python vyroba/moderatorky/foto_web.py          (potřebuje Pillow a numpy)
  orez    použitá část obrázku x0, y0, x1, y1
  protah  od kterého řádku a kolikrát se prodlouží oblečení dole (postava pak sahá až pod hranu stolu)
  ramena  o kolik bodů se zaoblí rukáv tam, kde ho obrázek na kraji uřízl"""
import json
from pathlib import Path
import numpy as np
from PIL import Image, ImageFilter
R = Path(__file__).resolve().parent; W = R.parent.parent
P = {"tereza": dict(orez=(0, 0, 1254, 1254), protah=(1120, 2.2), ramena=90),
     "adela": dict(orez=(0, 0, 1254, 1254), protah=(1130, 2.2), ramena=70),
     "simona": dict(orez=(300, 0, 1400, 941), protah=(850, 2.0), ramena=0),
     "vera": dict(orez=(400, 0, 1310, 941), protah=(850, 1.8), ramena=0),
     "ondrej": dict(orez=(0, 0, 768, 1024), protah=(800, 2.0), ramena=70, vlasy=16),
     "krystof": dict(orez=(60, 0, 740, 600), protah=None, ramena=0, lem=5)}
VYSKA = 1000   # výška výsledného výřezu v bodech

def yy0(a): return np.arange(a.shape[0])[:, None] + np.zeros((1, a.shape[1]))

def roz(a, r):   # Gaussovo rozostření desetinného obrazu
    k = np.exp(-0.5 * (np.arange(-3 * r, 3 * r + 1) / r) ** 2); k /= k.sum(); p = 3 * r
    for osa in (0, 1):
        q = np.pad(a, [(p, p) if i == osa else (0, 0) for i in (0, 1)]); a = sum(c * np.take(q, range(i, i + a.shape[osa]), axis=osa) for i, c in enumerate(k))
    return a.astype(np.float32)

def udelej(mid, orez, protah, ramena, vlasy=0, lem=0):
    t = json.loads((R / mid / "tvar.json").read_text(encoding="utf-8"))
    im = np.asarray(Image.open(R / mid / "portret.png").convert("RGB")).astype(np.float32)
    m = np.asarray(Image.open(R / mid / "maska.png").convert("L").filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(1.8))).astype(np.float32) / 255
    m = ((m - 0.42) / 0.5).clip(0, 1); x0, y0, x1, y1 = orez; im, m = im[y0:y1, x0:x1], m[y0:y1, x0:x1]; h, w = m.shape
    # barva pozadí nesmí prosvítat na okraji: okraj převezme barvu zevnitř postavy
    vnit = (m > 0.97).astype(np.float32); b, v = im * vnit[..., None], vnit.copy()
    for r in (2, 4, 8):
        bb = np.stack([roz(b[..., i], r) for i in range(3)], -1)
        vv = roz(v, r)
        nov = (v < 0.5) & (vv > 0.02); b[nov] = bb[nov] / vv[nov][:, None]; v[nov] = 1
    im = np.where((m < 0.97)[..., None] & (v > 0.5)[..., None], b, im)
    if lem:   # tmavé vlasy na barevném pozadí: odstín pozadí pryč i kousek uvnitř okraje
        uvn = np.asarray(Image.fromarray((m * 255).astype(np.uint8)).filter(ImageFilter.MinFilter(4 * lem + 1))) / 255 > 0.9; sed = im.mean(-1, keepdims=True); tma = (sed[..., 0] < 105) & (im[..., 2] > im[..., 0] - 6)
        im = np.where((~uvn & tma & (yy0(im) < 260))[..., None], sed * np.array([1.0, 0.93, 0.88]) * 0.8, im)
    if protah:
        od, k = protah; od -= y0
        ys = np.concatenate([np.arange(od), od + np.arange(int((h - od) * k)) / k]).clip(0, h - 1.001)
        a = np.floor(ys).astype(int); f = (ys - a)[:, None]
        m = m[a] * (1 - f) + m[a + 1] * f; im = im[a] * (1 - f[..., None]) + im[a + 1] * f[..., None]; h = m.shape[0]
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    if ramena:   # u kraje, kde je rukáv uříznutý, mírný oblouk místo svislé hrany
        for strana in (0, 1):
            d = xx if strana == 0 else w - 1 - xx; q = m > 0.5; q = q if strana == 0 else q[:, ::-1]
            odsaz = np.where(q.any(1), q.argmax(1), w)   # jak daleko od kraje začíná postava v každém řádku
            if odsaz[-1] > 3: continue
            vr = int(np.where(odsaz <= ramena)[0][0]); u = ((yy - vr) / (h - vr)).clip(0, 1)
            m = np.where(yy >= vr, m * ((d - ramena * (1 - u) ** 2 - 4) / 2.5).clip(0, 1), m)
    if vlasy:   # vlasy uříznuté horním okrajem: nízký oblouk
        r = np.where(m[2] > 0.4)[0]; cx, pul = (r[0] + r[-1]) / 2, (r[-1] - r[0]) / 2 + 40
        m = m * ((yy - vlasy * ((xx - cx) / pul) ** 2 * 1.6 - 2) / 3).clip(0, 1)
    s = VYSKA / h; vel = (round(w * s), VYSKA)
    rgba = Image.fromarray(np.dstack([im.clip(0, 255), m * 255]).astype(np.uint8), "RGBA").resize(vel, Image.LANCZOS)
    rgba.save(W / f"assets/foto/{mid}-cut.webp", quality=88, alpha_quality=92, method=6)
    al = rgba.getchannel("A").resize((vel[0] // 4, vel[1] // 4)).filter(ImageFilter.GaussianBlur(7))
    al.point(lambda a: int(51 + a / 255 * 112)).save(W / f"assets/foto/{mid}-hloubka.png", optimize=True)
    X, Y = lambda x: (x - x0) / w, lambda y: (y - y0) / h
    oci = []
    for o in t["oci"]:
        (ax, ay), (bx, by) = o["vnejsi"], o["vnitrni"]; hh = (o["horni"] + o["dolni"]) / 1.73; ly = (ay + by) / 2
        oci.append([round(X((ax + bx) / 2), 4), round(Y(ly - o["horni"] + 0.95 * hh), 4), round(abs(ax - bx) / 2 / w * 1.04, 4), round(hh / h, 4)])
    ux, uy = t["usta"]; k = t["krivka"]
    usta = [round(X(ux), 4), round(Y(uy), 4), round(k[0] / w, 4), round(k[2] / (2 * k[0]) * w / h, 4), round(-k[3] / h, 4)]
    return {"cut": f"foto/{mid}-cut.webp", "depth": f"foto/{mid}-hloubka.png", "eyes": oci, "mouth": usta, "focus": [0.5, 0], "pomer": f"{vel[0]}/{vel[1]}"}

if __name__ == "__main__":
    for c in [W / "assets/moderatori.json", *sorted((W / "assets/moderatori/neaktivni").glob("*/*.json"))]:
        J = json.loads(c.read_text(encoding="utf-8")); L = J.get("moderatori", [J]); zmena = False
        for z in L:
            if z.get("id") in P: z["foto"] = udelej(z["id"], **P[z["id"]]); zmena = True; print(z["id"], z["foto"]["eyes"], z["foto"]["mouth"], z["foto"]["pomer"])
        if zmena: c.write_text(json.dumps(J, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
