"""FreeCZTV 2.22 – logika automatické režie (vrstva rozhodování, bez renderu).

Vstup: zpráva (zprava.json), délka pořadu, začátky vět (strih.json), intervaly, kdy je v obraze studio,
a vlastnosti portrétu moderátorky. Výstup: plán režie (slovník), který se uloží do rezie222.json a jehož
části výroba předá rendereru:
  zabery_studia  – [{od, detail, rect?}]        → dnešní 2D studio (strih.rs), plynulé přechody 0.6 s
  kamery         – [{od, kamera, prechod}]       → data pro 3D studio se 6 kamerami (další vrstva, render zatím nečte)
  pohyb_tela     – 0..1                          → jemný pohyb spodní části postavy
  horni_okraj    – px v ploše 1280×720           → místo nad hlavou (pod horní lištou)
  duvody         – srozumitelné zdůvodnění každého rozhodnutí (pro Studio a kontrolu)
  varovani       – co režie nemohla splnit (např. detail bez portrétu do pasu)

Pravidla (pořadí priorit):
 1. Ruční pokyny redakce (zprava.json "zabery_studia", "kamery") mají vždy přednost; jen se ověří a seřadí.
 2. Bez portrétu do pasu se detail neplánuje (u čtvercového portrétu nemá smysl – už je to detail).
 3. Záběry jen v době, kdy je studio v obraze; min. 2.5 s, max. podle profilu, přechod 0.6 s.
 4. Profil pořadu (porad nebo rubrika c) určuje úvodní záběr, rytmus, důrazy a kamery.
 5. Důraz ve větě (otázka, vykřičník, čísla, citlivá slova) → detail, pokud to profil dovoluje.
 6. Závěr pořadu je vždy celek (rozloučení), mimořádné zprávy začínají detailem.
 7. Bezpečné zóny: okno studia nesmí zasahovat pod horní lištu (y < 30) ani do patičky (y+h > 660)
    ani za dělící čáru grafiky (x+w > 618).
Deterministické: stejný vstup = stejný plán (žádná náhoda), aby šel výsledek zkontrolovat a opakovat.
"""
import math
import re
import unicodedata

PLOCHA = (1280, 720)
STUDIO_RECT = [0, 0, 618, 720]
ZONA = dict(x0=0, y0=30, x1=618, y1=660)        # bezpečná zóna pro pohyblivé okno studia
PRECHOD = 0.6
MIN_ZABER = 2.5
KAMERY = ("polocelek", "front", "left", "right", "wide", "wall", "crane")

# Profily pořadů. uvod/zaver: "celek" | "detail"; max_zaber: s; duraz: smí důraz přepnout na detail;
# kamery: výchozí, střídání (pořadí), "zed" pro grafiku na stěně, jerab jen pro dlouhé pořady (≥ 30 s)
PROFILY = {
    "zpravy":     dict(uvod="celek",  zaver="celek", max_zaber=8.0,  duraz=True,  pohyb=0.35, kamery=["front", "left", "front", "right"], jerab=True),
    "mimoradne":  dict(uvod="detail", zaver="celek", max_zaber=6.0,  duraz=True,  pohyb=0.15, kamery=["front", "front"], jerab=False),
    "rozhovor":   dict(uvod="detail", zaver="celek", max_zaber=6.0,  duraz=True,  pohyb=0.4,  kamery=["left", "right"], jerab=False),
    "pocasi":     dict(uvod="celek",  zaver="celek", max_zaber=10.0, duraz=False, pohyb=0.5,  kamery=["wall", "wide"], jerab=False),
    "sachy":      dict(uvod="celek",  zaver="celek", max_zaber=10.0, duraz=False, pohyb=0.2,  kamery=["wall", "front"], jerab=False),
    "sport":      dict(uvod="celek",  zaver="celek", max_zaber=6.0,  duraz=True,  pohyb=0.5,  kamery=["wide", "front", "right"], jerab=True),
    "ekonomika":  dict(uvod="celek",  zaver="celek", max_zaber=8.0,  duraz=True,  pohyb=0.25, kamery=["front", "wall"], jerab=False),
    "kultura":    dict(uvod="celek",  zaver="celek", max_zaber=9.0,  duraz=True,  pohyb=0.45, kamery=["left", "front", "right"], jerab=True),
    "magazin":    dict(uvod="celek",  zaver="celek", max_zaber=9.0,  duraz=True,  pohyb=0.5,  kamery=["wide", "left", "right"], jerab=True),
}
# rubriky webu → profil
RUBRIKY = {"domaci": "zpravy", "zahranici": "zpravy", "region": "zpravy", "bezpecnost": "zpravy", "zdravi": "zpravy",
           "historie": "kultura", "veda": "zpravy", "priroda": "magazin", "film": "magazin", "show": "magazin",
           "kultura": "kultura", "sport": "sport", "ekonomika": "ekonomika", "pocasi": "pocasi", "sachy": "sachy",
           "mimoradne": "mimoradne", "mimoradne zpravy": "mimoradne", "rozhovor": "rozhovor"}
CITLIVA = re.compile(r"\b(obet|zemrel|zahynul|tragedi|nehod|pozar|povoden|valk|utok|vystrah|evakua)", re.I)
# pohyb těla podle stylu moderátorky (násobek profilu; tvar.json styl.dech/kyvani se dá použít později)
STYL = {"tereza": 0.9, "adela": 1.1, "vera": 0.9, "simona": 1.15, "lucie": 1.0, "zuzana": 1.0}


def _plain(s):
    return unicodedata.normalize("NFKD", str(s).lower()).encode("ascii", "ignore").decode()


def profil(clanek):
    """Profil podle 'porad', jinak podle rubriky 'c'; mimořádná zpráva (brk) má přednost."""
    if clanek.get("brk"):
        return "mimoradne"
    for k in (clanek.get("porad"), clanek.get("c")):
        p = RUBRIKY.get(_plain(k or "").strip())
        if p:
            return p
    return "zpravy"


def vety(clanek):
    """Věty v pořadí, v jakém je čte hlas (shodně s hlas27.text + hlasy_moderatorek.spoken_text), aby index
    věty odpovídal začátkům ve strih.json. 2.50: prázdný titulek ani titulek obsažený v textu se nepřidává."""
    title = str(clanek.get("title", "")).strip(); text = str(clanek.get("text", "")).strip()
    if clanek.get("voiceover"): t = str(clanek["voiceover"])
    elif clanek.get("demo") or text.startswith(title): t = text
    else: t = re.sub(r"[.!?:]$", "", title) + ". " + text
    return [v.strip() for v in re.split(r"(?<=[.!?])\s+", t.strip()) if v.strip() and re.search(r"\w", v)]


def duraz(veta):
    """Proč si věta zaslouží detail (nebo None)."""
    if "?" in veta: return "otázka"
    if "!" in veta: return "zvolání"
    if CITLIVA.search(_plain(veta)): return "citlivé téma – klidný detail"
    if re.search(r"\d", veta): return "číslo"
    return None


def _cislo(v):
    return type(v) in (int, float) and math.isfinite(v)


def over_rect(r, zona=ZONA):
    if not (isinstance(r, list) and len(r) == 4 and all(_cislo(v) for v in r)):
        raise ValueError("rect musí být [x, y, šířka, výška]")
    x, y, w, h = r
    if w <= 0 or h <= 0: raise ValueError("rect: nulová velikost")
    if x < zona["x0"] or y < zona["y0"] or x + w > zona["x1"] or y + h > zona["y1"]:
        raise ValueError(f"rect {r} mimo bezpečnou zónu {zona}")
    return [float(v) for v in r]


def normalizuj_zabery(zabery, delka=None):
    """Ověří a seřadí záběry; mezery < 0.6 s a duplicity vyřadí (posledni vyhrává). Rust pak dostane čistá data."""
    if not isinstance(zabery, list): raise ValueError("zabery_studia musí být seznam")
    out = []
    for z in sorted((z for z in zabery if isinstance(z, dict)), key=lambda z: z.get("od", -1) if _cislo(z.get("od")) else -1):
        if not _cislo(z.get("od")) or z["od"] < 0: raise ValueError("od")
        if type(z.get("detail")) is not bool: raise ValueError("detail")
        if delka is not None and z["od"] >= delka: continue
        n = {"od": round(float(z["od"]), 3), "detail": z["detail"]}
        if "rect" in z: n["rect"] = over_rect(z["rect"])
        if out and n["od"] - out[-1]["od"] < PRECHOD: out[-1] = n
        else: out.append(n)
    return out


def normalizuj_kamery(kamery, delka=None):
    if not isinstance(kamery, list): raise ValueError("kamery musí být seznam")
    out = []
    for k in sorted((k for k in kamery if isinstance(k, dict) and _cislo(k.get("od"))), key=lambda k: k["od"]):
        if k.get("kamera") not in KAMERY: raise ValueError(f"neznámá kamera {k.get('kamera')}")
        if delka is not None and k["od"] >= delka: continue
        n = {"od": round(float(k["od"]), 3), "kamera": k["kamera"], "prechod": k.get("prechod", "strih")}
        if n["prechod"] not in ("strih", "jizda"): raise ValueError("prechod: strih | jizda")
        if out and n["od"] - out[-1]["od"] < MIN_ZABER: continue
        if out and n["kamera"] == out[-1]["kamera"]: continue   # stejná kamera za sebou = žádný střih
        out.append(n)
    return out


def _ve_studiu(t, intervaly):
    return any(a <= t < b for a, b in intervaly)


def planuj(clanek, delka, zacatky_vet, intervaly_studia, portret_do_pasu, host=None):
    """Hlavní funkce: vrátí plán režie."""
    pk = profil(clanek); P = PROFILY[pk]
    duvody, varovani = [], []
    # --- 1. ruční pokyny redakce ---
    if "zabery_studia" in clanek:
        zab = normalizuj_zabery(clanek["zabery_studia"], delka); duvody.append("záběry studia: ruční pokyn redakce")
        if not portret_do_pasu and any(z["detail"] for z in zab):
            varovani.append("detail v ručních pokynech, ale portrét není do pasu – detail nebude vidět")
    else:
        zab = []
        vs = vety(clanek); zv = list(zacatky_vet or [])
        uvod = P["uvod"]
        if uvod == "detail" and not portret_do_pasu:
            varovani.append("profil chce úvodní detail, portrét není do pasu – celek"); uvod = "celek"
        zab.append({"od": 0.0, "detail": uvod == "detail"}); duvody.append(f"0.0 s: úvod {uvod} (profil {pk})")
        posledni = 0.0
        for i, t in enumerate(zv):
            if t <= 0 or t >= delka - MIN_ZABER or not _ve_studiu(t, intervaly_studia): continue
            veta = vs[i] if i < len(vs) else ""
            d = duraz(veta) if (P["duraz"] and portret_do_pasu) else None
            chce = bool(d)
            if P["duraz"] and t - posledni >= P["max_zaber"] and zab[-1]["detail"] == chce:
                chce = not chce; d = d or "obměna – záběr byl dlouhý"
            if chce != zab[-1]["detail"] and t - posledni >= MIN_ZABER and (chce is False or portret_do_pasu):
                zab.append({"od": round(t, 3), "detail": chce}); posledni = t
                duvody.append(f"{t:.1f} s: {'detail' if chce else 'celek'} – {d or 'návrat do celku'}")
        # závěr: celek na posledním studiovém intervalu
        if intervaly_studia:
            konec = intervaly_studia[-1][0]
            if 0 < konec < delka and zab[-1]["detail"]:
                zab.append({"od": round(konec, 3), "detail": False}); duvody.append(f"{konec:.1f} s: závěr celek (rozloučení)")
        zab = normalizuj_zabery(zab, delka)
    # --- kamery pro 3D studio (další vrstva) ---
    if "kamery" in clanek:
        kam = normalizuj_kamery(clanek["kamery"], delka); duvody.append("kamery: ruční pokyn redakce")
    else:
        kam = []; poradi = P["kamery"]; dlouhy = delka >= 30 and P["jerab"]
        if dlouhy:
            kam.append({"od": 0.0, "kamera": "crane", "prechod": "jizda"}); duvody.append("kamera: jeřáb na úvod dlouhého pořadu")
        # střihy kamer: na začátcích vět, nejdřív po rytmu profilu (60 % max. záběru); detail = polocelek
        rytmus = max(MIN_ZABER, 0.6 * P["max_zaber"]); body = sorted({0.0, *[z["od"] for z in zab], *[t for t in (zacatky_vet or []) if 0 < t < delka]})
        j = 0; posl = -1e9
        for t in body:
            if dlouhy and t < MIN_ZABER: continue
            d = next((z["detail"] for z in reversed(zab) if z["od"] <= t), False)
            zmena_detailu = any(abs(z["od"] - t) < 1e-6 for z in zab)
            if not zmena_detailu and t - posl < rytmus: continue
            k = "polocelek" if d else poradi[j % len(poradi)]
            if not d: j += 1
            kam.append({"od": round(t, 3), "kamera": k, "prechod": "strih"}); posl = t
        if pk in ("pocasi", "sachy", "ekonomika"):
            # grafika na stěně: první věta po úvodu
            t = next((t for t in (zacatky_vet or []) if t >= MIN_ZABER), None)
            if t is not None and t < delka - MIN_ZABER:
                kam.append({"od": round(t, 3), "kamera": "wall", "prechod": "jizda"}); duvody.append(f"{t:.1f} s: kamera na stěnu s grafikou")
        if dlouhy and delka - 4 > MIN_ZABER:
            kam.append({"od": round(delka - 4, 3), "kamera": "crane", "prechod": "jizda"}); duvody.append("kamera: jeřáb na závěr")
        kam = normalizuj_kamery(kam, delka)
    # --- pohyb těla a horní okraj ---
    pohyb = 0.0
    if portret_do_pasu:
        pohyb = round(min(1.0, P["pohyb"] * STYL.get(host or clanek.get("host", ""), 1.0)), 2)
    if "pohyb_tela" in clanek and _cislo(clanek["pohyb_tela"]):
        pohyb = max(0.0, min(1.0, float(clanek["pohyb_tela"]))); duvody.append("pohyb těla: ruční pokyn")
    okraj = 65.0 if portret_do_pasu else 0.0
    # 2.43: příchod moderátorky ke stolu na začátku dlouhých pořadů (provede se jen u celé postavy, viz scena230)
    prichod = bool(delka >= 30 and P["jerab"] and "zabery_studia" not in clanek)
    if prichod: duvody.append("0.0 s: příchod ke stolu (jen celá postava)")
    return {"verze": "2.22", "profil": pk, "prichod": prichod, "zabery_studia": zab, "kamery": kam, "pohyb_tela": pohyb,
            "horni_okraj": okraj, "portret_do_pasu": bool(portret_do_pasu), "duvody": duvody, "varovani": varovani}


def portret_do_pasu(cesta_moderatorky):
    """True, pokud je portrét výrazně vyšší než širší (portrét do pasu)."""
    from pathlib import Path
    from PIL import Image
    with Image.open(Path(cesta_moderatorky) / "portret.png") as im:
        w, h = im.size
    return h > w * 1.2
