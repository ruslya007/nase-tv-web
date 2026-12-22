"""FreeCZTV – kontrola kvality nahrávek pro vlastní hlasy (Piper).

  python kontrola.py                       zkontroluje všechny mluvčí v nahravky/
  python kontrola.py --mluvci ruslan       jen jednoho mluvčího (lze opakovat)
  python kontrola.py --nahravky D --korpus K --vystup V   jiné cesty (testy)

Čte nahravky/<mluvci>/<id>.wav (22 050 Hz, 16 bit, mono) a korpus.txt (id|věta). NIC nemění ani nemaže.
Výstup (složka kontrola/):
  index.html                        přehled všech mluvčích
  <mluvci>/report.html              tabulka, barvy, vlna a přehrávač u problémových vět
  <mluvci>/prenahrat.txt            řádky id|věta|důvod – věty k přenahrání (stav PŘENAHRAT)
  <mluvci>/kontrola.csv             všechna měření (středník, UTF-8 s BOM – otevře Excel)
Jen numpy + standardní knihovna, bez internetu, bez logů. Všechny prahy jsou konstanty níže.
"""
import argparse, csv, html, math, os, re, sys, wave
from pathlib import Path
try:
    import numpy as np
except ImportError:
    raise SystemExit("Chybí balíček numpy – nainstalujte: python -m pip install numpy")

for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"):
        _p.reconfigure(encoding="utf-8", errors="replace")

R = Path(__file__).resolve().parent
MLUVCI = re.compile(r"^[a-z][a-z0-9_-]{1,30}$")

# ---------------------------------------------------------------- parametry (vše výslovně)
VZORKOVANI = 22050          # Hz – formát Piper „medium“, shodný se studiem
OKNO = 220                  # vzorků = 10 ms, okno pro obálku
OKRAJ = 110                 # vzorků = 5 ms – kontrola useknutí na samém kraji
PRAH_NAD_SUMEM_DB = 12.0    # řeč = okno o tolik dB nad hladinou šumu
PRAH_MIN_DBFS = -60.0       # řeč nikdy pod touto hladinou
PERCENTIL_SUMU = 5          # pojistka: šum nesmí být vyšší než 5. percentil hladin oken
OKNA_OKRAJE = 8             # oken (80 ms) na každém kraji, odkud se měří šum v tichu (studio nechává 0,15 s ticha)
PODLAHA_DBFS = -100.0       # digitální ticho

# (varování, chyba) – „n/d“ = dvojice mezí (dolní, horní), kde hodnota mimo = nález
HLADINA_RMS = dict(var=(-30.0, -16.0), chyba=(-38.0, -10.0))   # RMS řeči, dBFS
SPICKA_CHYBA_DBFS = -0.5    # špička nad touto hodnotou = přebuzení
SPICKA_VAR_HORNI = -2.0
OREZ_VZORKU_VAR = 1         # počet vzorků na plné škále: varování od
OREZ_VZORKU_CHYBA = 10      # … chyba od
OREZ_SERIE_CHYBA = 3        # … nebo série tolika po sobě jdoucích
SUM_VAR_DBFS, SUM_CHYBA_DBFS = -55.0, -45.0
SNR_VAR_DB, SNR_CHYBA_DB = 35.0, 25.0
OKRAJ_CIL_S = 0.15          # studio ořezává ticho na 0,15 s
OKRAJ_VAR_S, OKRAJ_CHYBA_S = 0.10, 0.05    # kratší než … = varování / chyba (možná useknuté slovo)
OKRAJ_DLOUHE_S = 0.60       # delší ticho na kraji = varování
PAUZA_VAR_S, PAUZA_CHYBA_S = 1.2, 2.5      # nejdelší ticho uvnitř věty
RYCHLOST_SLABIK = dict(var=(3.5, 7.5), chyba=(2.5, 9.0))       # slabik / s řeči
RYCHLOST_SLOV = dict(var=(0.9, 4.2), chyba=(0.5, 5.5))         # slov / s řeči
SS_ODCHYLKA_HLASITOSTI_DB = (4.0, 8.0)     # od mediánu mluvčího: varování, chyba
SS_ODCHYLKA_RYCHLOSTI = (0.25, 0.45)       # relativně k mediánu mluvčího
DC_VAR = 0.01               # stejnosměrná složka (podíl plné škály)
DELKA_MIN_S, DELKA_MAX_S = 0.6, 25.0       # stejně jako studio
VLNA_BODU = 140             # šířka náhledu vlny

VAR, CHYBA = 1, 2
STAV_TEXT = {0: "OK", VAR: "VAROVÁNÍ", CHYBA: "PŘENAHRAT"}


# ---------------------------------------------------------------- korpus a text
def nacti_korpus(cesta):
    if not cesta.is_file():
        raise SystemExit(f"Chybí {cesta} – spusťte nejdřív: python korpus.py")
    out = {}
    for radek in cesta.read_text(encoding="utf-8").splitlines():
        if "|" in radek:
            i, t = radek.split("|", 1)
            out[i.strip()] = t.strip()
    return out


_SAMOHLASKY = set("aeiouyáéíóúůýě")


def slabiky_slova(slovo):
    """Hrubý odhad počtu slabik českého slova (samohlásky, dvojhlásky ou/au/eu, slabikotvorné r/l, sedm/osm)."""
    s = re.sub(r"[^a-záéíóúůýěčďňřšťž]", "", slovo.lower())
    if not s:
        return 0
    s = s.replace("ou", "o").replace("au", "a").replace("eu", "e")
    n = sum(1 for c in s if c in _SAMOHLASKY)
    for i, c in enumerate(s):
        if c in "rl":
            pred = s[i - 1] if i > 0 else " "
            po = s[i + 1] if i + 1 < len(s) else " "
            if pred not in _SAMOHLASKY and po not in _SAMOHLASKY and len(s) > 1:
                n += 1
    if s.startswith(("sedm", "osm")) or s.endswith("osm"):
        n += 1
    return n


def rozbor_textu(text):
    slova = re.findall(r"\w+", text)
    return len(slova), sum(slabiky_slova(w) for w in slova)


# ---------------------------------------------------------------- měření
def nejdelsi_serie(maska):
    """Délka nejdelší série True v poli (vzorky/okna)."""
    if not maska.any():
        return 0
    d = np.diff(np.concatenate(([0], maska.astype(np.int8), [0])))
    return int((np.flatnonzero(d == -1) - np.flatnonzero(d == 1)).max())


def db(x):
    return 20.0 * math.log10(max(float(x), 1e-12))


def hodnoceni(hodnota, meze, nalezy, kod, text_nizke, text_vysoke):
    """meze = dict(var=(dolní,horní), chyba=(dolní,horní)); přidá nález podle nejhorší překročené meze."""
    for uroven, klic in ((CHYBA, "chyba"), (VAR, "var")):
        lo, hi = meze[klic]
        if hodnota < lo:
            nalezy.append((uroven, kod, text_nizke)); return
        if hodnota > hi:
            nalezy.append((uroven, kod, text_vysoke)); return


def zmer(cesta, text):
    """Vrátí (metriky dict, nálezy list[(úroveň, kód, text)], obálka list[float v dBFS])."""
    m, nal = {}, []
    try:
        with wave.open(str(cesta)) as w:
            fmt = (w.getframerate(), w.getnchannels(), w.getsampwidth())
            raw = w.readframes(w.getnframes())
    except (wave.Error, EOFError, OSError) as e:
        return m, [(CHYBA, "format", f"soubor nelze přečíst ({e})")], []
    if fmt != (VZORKOVANI, 1, 2):
        return m, [(CHYBA, "format", f"špatný formát {fmt[0]} Hz, {fmt[1]} kan., {8*fmt[2]} bit (má být {VZORKOVANI} Hz, 1, 16)")], []
    pcm = np.frombuffer(raw[: len(raw) // 2 * 2], dtype="<i2").astype(np.int32)
    n = len(pcm)
    m["delka"] = n / VZORKOVANI
    if not DELKA_MIN_S <= m["delka"] <= DELKA_MAX_S:
        nal.append((CHYBA, "delka", f"délka {m['delka']:.2f} s mimo {DELKA_MIN_S}–{DELKA_MAX_S} s"))
    if n < 4 * OKNO:
        return m, nal + [(CHYBA, "delka", "nahrávka je příliš krátká na rozbor")], []
    x = pcm.astype(np.float64) / 32768.0

    # špička, přebuzení, stejnosměrná složka
    m["spicka"] = db(np.abs(x).max())
    sat = np.abs(pcm) >= 32767
    pocet_sat, serie_sat = int(sat.sum()), nejdelsi_serie(sat)
    if pocet_sat >= OREZ_VZORKU_CHYBA or serie_sat >= OREZ_SERIE_CHYBA:
        nal.append((CHYBA, "orez", f"přebuzení: {pocet_sat} vzorků na plné škále (série {serie_sat}) – snížit zesílení"))
    elif pocet_sat >= OREZ_VZORKU_VAR:
        nal.append((VAR, "orez", f"{pocet_sat} vzorků na plné škále"))
    elif m["spicka"] > SPICKA_CHYBA_DBFS:
        nal.append((CHYBA, "spicka", f"špička {m['spicka']:.1f} dBFS – těsně před přebuzením"))
    elif m["spicka"] > SPICKA_VAR_HORNI:
        nal.append((VAR, "spicka", f"špička {m['spicka']:.1f} dBFS – málo rezervy"))
    m["dc"] = float(x.mean())
    if abs(m["dc"]) > DC_VAR:
        nal.append((VAR, "dc", f"stejnosměrná složka {m['dc']:+.3f} – vadný mikrofon/vstup"))

    # obálka po 10 ms
    nf = n // OKNO
    ramce = x[: nf * OKNO].reshape(nf, OKNO)
    rms = np.sqrt((ramce ** 2).mean(axis=1))
    hl = np.maximum(20.0 * np.log10(np.maximum(rms, 1e-12)), PODLAHA_DBFS)
    # šum = hladina tichých okrajů (klidnější z obou stran, takže useknutý jeden kraj nevadí); pojistka percentilem
    m["sum"] = min(float(np.median(hl[:OKNA_OKRAJE])), float(np.median(hl[-OKNA_OKRAJE:])),
                   float(np.percentile(hl, PERCENTIL_SUMU)))
    prah = max(m["sum"] + PRAH_NAD_SUMEM_DB, PRAH_MIN_DBFS)
    aktivni = hl > prah
    if aktivni.sum() < 5:
        return m, nal + [(CHYBA, "ticho", "v nahrávce není slyšitelná řeč (nebo je pod hladinou šumu)")], list(hl)
    m["rms"] = 10.0 * math.log10(float((rms[aktivni] ** 2).mean()))
    m["snr"] = m["rms"] - m["sum"]
    prvni, posledni = int(np.argmax(aktivni)), nf - 1 - int(np.argmax(aktivni[::-1]))
    m["rec"] = max((posledni - prvni + 1) * OKNO / VZORKOVANI, 1e-3)    # délka řeči včetně pauz uvnitř
    m["ticho_zac"] = prvni * OKNO / VZORKOVANI
    m["ticho_kon"] = (n - (posledni + 1) * OKNO) / VZORKOVANI

    # hladina a šum
    hodnoceni(m["rms"], {"var": HLADINA_RMS["var"], "chyba": HLADINA_RMS["chyba"]}, nal, "hladina",
              f"řeč příliš tichá ({m['rms']:.1f} dBFS RMS)", f"řeč příliš hlasitá ({m['rms']:.1f} dBFS RMS)")
    if m["sum"] > SUM_CHYBA_DBFS:
        nal.append((CHYBA, "sum", f"hlasitý šum v tichu ({m['sum']:.1f} dBFS)"))
    elif m["sum"] > SUM_VAR_DBFS:
        nal.append((VAR, "sum", f"zvýšený šum v tichu ({m['sum']:.1f} dBFS)"))
    if m["snr"] < SNR_CHYBA_DB:
        nal.append((CHYBA, "snr", f"odstup signál/šum jen {m['snr']:.0f} dB"))
    elif m["snr"] < SNR_VAR_DB:
        nal.append((VAR, "snr", f"odstup signál/šum {m['snr']:.0f} dB (cíl ≥ {SNR_VAR_DB:.0f})"))

    # okraje: ticho a useknutí
    for strana, ticho, usek in (("začátku", m["ticho_zac"], x[:OKRAJ]), ("konci", m["ticho_kon"], x[-OKRAJ:])):
        if db(math.sqrt(float((usek ** 2).mean()))) > prah:
            nal.append((CHYBA, "usek", f"věta je useknutá na {strana} (řeč sahá až na kraj souboru)"))
        elif ticho < OKRAJ_CHYBA_S:
            nal.append((CHYBA, "okraj", f"ticho na {strana} jen {ticho:.2f} s – možná useknuté slovo"))
        elif ticho < OKRAJ_VAR_S:
            nal.append((VAR, "okraj", f"ticho na {strana} {ticho:.2f} s (cíl ≈ {OKRAJ_CIL_S} s)"))
        elif ticho > OKRAJ_DLOUHE_S:
            nal.append((VAR, "okraj", f"ticho na {strana} {ticho:.2f} s – příliš dlouhé"))

    # pauzy uvnitř věty
    uvnitr = ~aktivni[prvni:posledni + 1]
    m["pauza"] = nejdelsi_serie(uvnitr) * OKNO / VZORKOVANI
    if m["pauza"] > PAUZA_CHYBA_S:
        nal.append((CHYBA, "pauza", f"pauza uprostřed věty {m['pauza']:.1f} s – zaváhání?"))
    elif m["pauza"] > PAUZA_VAR_S:
        nal.append((VAR, "pauza", f"pauza uprostřed věty {m['pauza']:.1f} s"))

    # rychlost řeči
    slov, slabik = rozbor_textu(text)
    m["slov_s"] = slov / m["rec"]
    m["slabik_s"] = slabik / m["rec"] if slabik else float("nan")
    if slabik:
        hodnoceni(m["slabik_s"], RYCHLOST_SLABIK, nal, "tempo",
                  f"příliš pomalé tempo ({m['slabik_s']:.1f} slabik/s)",
                  f"příliš rychlé tempo ({m['slabik_s']:.1f} slabik/s) – věta možná není celá")
    hodnoceni(m["slov_s"], RYCHLOST_SLOV, nal, "slova",
              f"málo slov na sekundu ({m['slov_s']:.1f}) – nesedí na text?",
              f"moc slov na sekundu ({m['slov_s']:.1f}) – věta nesedí na text?")
    if re.search(r"\d", text):
        nal.append((VAR, "text", "věta obsahuje číslice – tempo je jen odhad"))
    return m, nal, list(hl)


# ---------------------------------------------------------------- hodnocení mluvčího
def median(hodnoty):
    h = [v for v in hodnoty if v is not None and not math.isnan(v)]
    return float(np.median(h)) if h else float("nan")


def stav_z_nalezu(nal):
    return max((u for u, _, _ in nal), default=0)


def zkontroluj_mluvciho(slozka, korpus):
    vysledky = []
    for wav in sorted(slozka.glob("*.wav")):
        id_ = wav.stem
        if id_ not in korpus:
            vysledky.append(dict(id=id_, text="(věta není v korpusu)", m={}, nal=[(VAR, "korpus", "id není v korpus.txt")], hl=[]))
            continue
        m, nal, hl = zmer(wav, korpus[id_])
        vysledky.append(dict(id=id_, text=korpus[id_], m=m, nal=nal, hl=hl))
    # konzistence vůči mediánu mluvčího – pro trénink důležitější než absolutní hodnota
    med_rms = median(v["m"].get("rms") for v in vysledky)
    med_tempo = median(v["m"].get("slabik_s") for v in vysledky)
    for v in vysledky:
        m = v["m"]
        if "rms" in m and not math.isnan(med_rms):
            d = abs(m["rms"] - med_rms)
            if d > SS_ODCHYLKA_HLASITOSTI_DB[1]:
                v["nal"].append((CHYBA, "stejnost", f"hlasitost se liší o {d:.0f} dB od ostatních vět"))
            elif d > SS_ODCHYLKA_HLASITOSTI_DB[0]:
                v["nal"].append((VAR, "stejnost", f"hlasitost se liší o {d:.0f} dB od ostatních vět"))
        if "slabik_s" in m and not math.isnan(m["slabik_s"]) and med_tempo > 0:
            r = abs(m["slabik_s"] / med_tempo - 1.0)
            if r > SS_ODCHYLKA_RYCHLOSTI[1]:
                v["nal"].append((CHYBA, "stejnost", f"tempo se liší o {r*100:.0f} % od ostatních vět"))
            elif r > SS_ODCHYLKA_RYCHLOSTI[0]:
                v["nal"].append((VAR, "stejnost", f"tempo se liší o {r*100:.0f} % od ostatních vět"))
        v["stav"] = stav_z_nalezu(v["nal"])
    return vysledky, med_rms, med_tempo


# ---------------------------------------------------------------- výstup
CSS = """body{font:14px/1.4 system-ui,sans-serif;margin:20px;background:#fafafa;color:#222}
h1{font-size:20px}table{border-collapse:collapse;width:100%;background:#fff}
th,td{border:1px solid #ddd;padding:4px 6px;vertical-align:top}th{background:#eee;position:sticky;top:0}
.c{text-align:right;white-space:nowrap}.OK{background:#e9f7ec}.v{background:#fff6dc}.e{background:#fde4e4}
ul{margin:0;padding-left:16px}li.e{color:#b00020}li.v{color:#8a6100}svg{display:block}
.k{display:inline-block;margin:0 10px 10px 0;padding:8px 12px;background:#fff;border:1px solid #ddd;border-radius:6px}
audio{height:28px;width:200px}"""


def f1(v, nd=1, jednotka=""):
    return "–" if v is None or (isinstance(v, float) and math.isnan(v)) else f"{v:.{nd}f}{jednotka}"


def vlna_svg(hl):
    if not len(hl):
        return ""
    h = np.array(hl)
    seg = max(len(h) // VLNA_BODU, 1)
    k = len(h) // seg
    env = h[: k * seg].reshape(k, seg).max(axis=1)
    vyska = np.clip((env + 60.0) / 60.0, 0.03, 1.0) * 18.0
    horni = [f"{i * 1.0:.0f},{18 - y:.1f}" for i, y in enumerate(vyska)]
    dolni = [f"{i * 1.0:.0f},{18 + y:.1f}" for i, y in reversed(list(enumerate(vyska)))]
    return f'<svg width="{k}" height="36" viewBox="0 0 {k} 36"><polygon points="{" ".join(horni + dolni)}" fill="#4a7"/></svg>'


def delka_hms(s):
    s = int(round(s)); return f"{s // 3600}:{s % 3600 // 60:02d}:{s % 60:02d}"


def souhrn(vysledky):
    celk = len(vysledky)
    ok = sum(1 for v in vysledky if v["stav"] == 0)
    var = sum(1 for v in vysledky if v["stav"] == VAR)
    chy = sum(1 for v in vysledky if v["stav"] == CHYBA)
    dl = sum(v["m"].get("delka", 0.0) for v in vysledky)
    return dict(celkem=celk, ok=ok, var=var, chyba=chy, delka=dl)


def zapis_mluvciho(mluvci, vysledky, med_rms, med_tempo, vystup, nahravky):
    d = vystup / mluvci
    d.mkdir(parents=True, exist_ok=True)
    s = souhrn(vysledky)
    poradi = sorted(vysledky, key=lambda v: (-v["stav"], v["id"]))

    radky = []
    for v in poradi:
        m, trida = v["m"], {0: "OK", VAR: "v", CHYBA: "e"}[v["stav"]]
        nalezy = "<ul>" + "".join(f'<li class="{"e" if u == CHYBA else "v"}">{html.escape(t)}</li>' for u, _, t in v["nal"]) + "</ul>" if v["nal"] else ""
        extra = ""
        if v["stav"]:
            rel = os.path.relpath(nahravky / mluvci / (v["id"] + ".wav"), d).replace(os.sep, "/")
            extra = f'<audio controls preload="none" src="{html.escape(rel, quote=True)}"></audio>' + vlna_svg(v["hl"])
        radky.append(
            f'<tr class="{trida}" data-s="{v["stav"]}"><td>{STAV_TEXT[v["stav"]]}</td><td>{html.escape(v["id"])}</td><td>{html.escape(v["text"])}</td>'
            f'<td class="c">{f1(m.get("delka"), 2)}</td><td class="c">{f1(m.get("spicka"))}</td><td class="c">{f1(m.get("rms"))}</td>'
            f'<td class="c">{f1(m.get("sum"))}</td><td class="c">{f1(m.get("snr"), 0)}</td><td class="c">{f1(m.get("slabik_s"))}</td>'
            f'<td>{nalezy}</td><td>{extra}</td></tr>')
    stranka = (
        f'<!doctype html><html lang="cs"><meta charset="utf-8"><title>Kontrola – {mluvci}</title><style>{CSS}</style>'
        f'<h1>Kontrola nahrávek – {html.escape(mluvci)}</h1>'
        f'<div class="k">vět: <b>{s["celkem"]}</b> ({delka_hms(s["delka"])})</div>'
        f'<div class="k" style="background:#e9f7ec">OK: <b>{s["ok"]}</b></div>'
        f'<div class="k" style="background:#fff6dc">varování: <b>{s["var"]}</b></div>'
        f'<div class="k" style="background:#fde4e4">přenahrát: <b>{s["chyba"]}</b></div>'
        f'<div class="k">medián hlasitosti: <b>{f1(med_rms)} dBFS</b>, tempo: <b>{f1(med_tempo)} slabik/s</b></div>'
        '<p><label><input type="checkbox" id="jen" checked> jen problémy</label></p>'
        '<table><tr><th>stav</th><th>id</th><th>věta</th><th>délka s</th><th>špička dBFS</th><th>RMS dBFS</th><th>šum dBFS</th>'
        '<th>SNR dB</th><th>slabik/s</th><th>nálezy</th><th>poslech</th></tr>' + "".join(radky) + '</table>'
        '<script>var c=document.getElementById("jen");function f(){document.querySelectorAll("tr[data-s]").forEach(function(r){'
        'r.style.display=(c.checked&&r.dataset.s==="0")?"none":""})}c.onchange=f;f();</script></html>')
    (d / "report.html").write_text(stranka, encoding="utf-8")

    with (d / "kontrola.csv").open("w", encoding="utf-8-sig", newline="") as fh:
        w = csv.writer(fh, delimiter=";")
        w.writerow(["mluvci", "id", "stav", "delka_s", "spicka_dbfs", "rms_dbfs", "sum_dbfs", "snr_db", "slabik_za_s",
                    "slov_za_s", "ticho_zacatek_s", "ticho_konec_s", "nalezy"])
        for v in sorted(vysledky, key=lambda v: v["id"]):
            m = v["m"]
            w.writerow([mluvci, v["id"], STAV_TEXT[v["stav"]]] + [f1(m.get(k), 3) if k in m else "" for k in
                       ("delka", "spicka", "rms", "sum", "snr", "slabik_s", "slov_s", "ticho_zac", "ticho_kon")]
                       + [" | ".join(t for _, _, t in v["nal"])])

    pren = [f'{v["id"]}|{v["text"]}|' + "; ".join(t for u, _, t in v["nal"] if u == CHYBA)
            for v in sorted(vysledky, key=lambda v: v["id"]) if v["stav"] == CHYBA]
    (d / "prenahrat.txt").write_text("\n".join(pren) + ("\n" if pren else ""), encoding="utf-8")
    return s


def zapis_index(prehled, vystup):
    radky = "".join(
        f'<tr><td><a href="{m}/report.html">{html.escape(m)}</a></td><td class="c">{s["celkem"]}</td><td class="c">{delka_hms(s["delka"])}</td>'
        f'<td class="c OK">{s["ok"]}</td><td class="c v">{s["var"]}</td><td class="c e">{s["chyba"]}</td></tr>' for m, s in prehled)
    (vystup / "index.html").write_text(
        f'<!doctype html><html lang="cs"><meta charset="utf-8"><title>Kontrola nahrávek</title><style>{CSS}</style>'
        '<h1>Kontrola nahrávek – přehled mluvčích</h1><table><tr><th>mluvčí</th><th>vět</th><th>délka</th><th>OK</th>'
        f'<th>varování</th><th>přenahrát</th></tr>{radky}</table></html>', encoding="utf-8")


def main(argv=None):
    ap = argparse.ArgumentParser(description="Kontrola kvality nahrávek pro vlastní hlasy.")
    ap.add_argument("--nahravky", type=Path, default=R / "nahravky")
    ap.add_argument("--korpus", type=Path, default=R / "korpus.txt")
    ap.add_argument("--vystup", type=Path, default=R / "kontrola")
    ap.add_argument("--mluvci", action="append", default=[], help="jen tito mluvčí (lze opakovat)")
    a = ap.parse_args(argv)
    korpus = nacti_korpus(a.korpus)
    if not a.nahravky.is_dir():
        print(f"Složka {a.nahravky} neexistuje – nejdřív nahrajte věty ve studiu."); return 2
    cile = [p for p in sorted(a.nahravky.iterdir()) if p.is_dir() and MLUVCI.match(p.name) and (not a.mluvci or p.name in a.mluvci)]
    cile = [p for p in cile if any(p.glob("*.wav"))]
    if not cile:
        print("Žádné nahrávky ke kontrole."); return 2
    a.vystup.mkdir(parents=True, exist_ok=True)
    prehled = []
    for p in cile:
        vysledky, med_rms, med_tempo = zkontroluj_mluvciho(p, korpus)
        s = zapis_mluvciho(p.name, vysledky, med_rms, med_tempo, a.vystup, a.nahravky)
        prehled.append((p.name, s))
        print(f"{p.name}: {s['celkem']} vět ({delka_hms(s['delka'])}) – OK {s['ok']}, varování {s['var']}, přenahrát {s['chyba']}"
              f"  → {a.vystup / p.name / 'report.html'}")
    zapis_index(prehled, a.vystup)
    return 0


if __name__ == "__main__":
    sys.exit(main())
