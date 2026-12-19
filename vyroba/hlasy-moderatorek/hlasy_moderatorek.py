# -*- coding: utf-8 -*-
"""Naše TV – hlasy moderátorek (doplněk domácí výrobny).

Namlouvá zprávy moderátorek (Tereza, Adéla, Věra, Simona) českým neuronovým hlasem
Kasandra v3 (Ondřej Šimek, CC BY 4.0) a nahrává MP3 s časy slov na web, stejně jako
stávající výrobna u Marka a Ondřeje. Běží vedle ní, překlady neřeší.
Každá moderátorka má vlastní výšku hlasu a tempo (nastaveni_hlasu.ini).

Spuštění:  python hlasy_moderatorek.py            jeden průchod
           python hlasy_moderatorek.py --smycka   běží stále
           python hlasy_moderatorek.py --ukazka   jen namluví ukázky do slozky ukazky (nic nenahrává)
Klíč a adresu webu bere z nastaveni.ini stávající výrobny (stejná složka), nebo z nastaveni_hlasu.ini.
"""
import base64, configparser, json, os, re, sys, time, traceback, urllib.request, urllib.error

VERZE = "hlasy-moderatorek-1.0"
DIR = os.path.dirname(os.path.abspath(__file__))
LOG = os.path.join(DIR, "hlasy_moderatorek.log")
KREDIT = "kasandra-v3 (Ondřej Šimek, CC BY 4.0)"


def log(*a):
    s = time.strftime("%Y-%m-%d %H:%M:%S ") + " ".join(str(x) for x in a)
    print(s, flush=True)
    try:
        with open(LOG, "a", encoding="utf-8") as f:
            f.write(s + "\n")
        if os.path.getsize(LOG) > 2_000_000:
            os.replace(LOG, LOG + ".old")
    except OSError:
        pass


def nastaveni():
    c = configparser.ConfigParser()
    c.read([os.path.join(DIR, "nastaveni.ini"), os.path.join(DIR, "nastaveni_hlasu.ini")], encoding="utf-8")
    s = c["vyrobna"] if c.has_section("vyrobna") else {}
    m = c["moderatorky"] if c.has_section("moderatorky") else {}
    hlasy = {}
    for k, v in m.items():  # tereza = 0.97, -1.5   (tempo, půltóny)
        p = [x.strip() for x in v.split(",")]
        if p[0] and p[0] != "-":
            hlasy[k] = {"tempo": float(p[0]), "pt": float(p[1]) if len(p) > 1 and p[1] else -1.0}
    g = c["kasandra"] if c.has_section("kasandra") else {}
    return {
        "url": (s.get("adresa") or "https://freecztv.online").rstrip("/"),
        "klic": (s.get("klic") or "").strip(),
        "minuty": max(2, int(s.get("interval_minut", 10))),
        "kbps": int(s.get("mp3_kbps", 48)),
        "hlasy": hlasy,
        "model": os.path.join(DIR, "hlasy", g.get("model", "kasandra-v3") + ".onnx"),
        "noise": float(g.get("noise", 0.567)), "noise_w": float(g.get("noise_w", 0.8)),
        "delka": float(g.get("delka", 1.22)), "teplo_db": float(g.get("teplo_db", 3.0)),
    }


def api(cfg, akce, data=None, params=""):
    url = f"{cfg['url']}/api/vysilani.php?a={akce}{params}"
    body = json.dumps(data).encode("utf-8") if data is not None else None
    req = urllib.request.Request(url, data=body, method="POST" if body else "GET", headers={
        "X-NTV-Key": cfg["klic"], "X-NTV-Verze": VERZE, "Content-Type": "application/json",
        "User-Agent": "NaseTV-HlasyModeratorek/1.0"})
    with urllib.request.urlopen(req, timeout=60) as r:
        j = json.loads(r.read().decode("utf-8"))
    if not j.get("ok"):
        raise RuntimeError(j.get("error") or "chyba serveru")
    return j


# ---------------- hlas Kasandra (ONNX přímo, s délkami hlásek) ----------------
_m = {}


def model(cfg):
    if not _m:
        import onnx, onnxruntime as ort
        try:
            from piper_tts.phonemize_espeak import EspeakPhonemizer
        except ImportError:
            from piper.phonemize_espeak import EspeakPhonemizer
        p = cfg["model"]
        if not os.path.exists(p):
            raise RuntimeError("chybí model hlasu " + p)
        conf = json.load(open(os.path.splitext(p)[0] + ".json", encoding="utf-8"))
        g = onnx.load(p)
        names = {n.output[0] for n in g.graph.node}
        dur_out = "/Ceil_output_0" if "/Ceil_output_0" in names else None
        if dur_out:
            g.graph.output.append(onnx.helper.make_tensor_value_info(dur_out, onnx.TensorProto.FLOAT, [1, 1, None]))
        _m.update(s=ort.InferenceSession(g.SerializeToString(), providers=["CPUExecutionProvider"]),
                  ids=conf["phoneme_id_map"], rate=conf["audio"]["sample_rate"], hop=conf.get("hop_length", 256),
                  dur=bool(dur_out), ph=EspeakPhonemizer())
    return _m


def sentences(text):
    out = [s.strip() for s in re.findall(r"[^.!?…]+[.!?…]*", text) if s.strip()]
    return out or [text.strip()]


def weight(w):  # stejný odhad jako na divácké stránce (záloha, když nesedí počty slov)
    x = len(w) + 1.5
    if re.search(r"[.!?…]$", w):
        x += 5
    elif re.search(r"[,;:–]$", w):
        x += 2.5
    return x


def spoken_text(item):
    title = re.sub(r"[.!?:]$", "", item["title"].strip())
    return (title + ". " + item["text"].strip()).strip()


def veta(cfg, text, ls, events=None):
    """Jedna věta -> (zvuk float32, začátky fonetických slov v sekundách)."""
    import numpy as np
    M = model(cfg)
    audio, starts, pos = [], [], 0
    for line in M["ph"].phonemize("cs", text):
        toks = ["^"] + [z for ch in line for z in (ch, "_")] + ["$"]
        ids = [M["ids"][c] for c in toks if c in M["ids"]]
        toks = [c for c in toks if c in M["ids"]]
        out = M["s"].run(None, {"input": np.array([ids], dtype="int64"), "input_lengths": np.array([len(ids)], dtype="int64"),
                                "scales": np.array([cfg["noise"], ls, cfg["noise_w"]], dtype="float32")})
        a = out[0].flatten().astype("float32")
        if M["dur"] and len(out) > 1:
            d = out[1].flatten()
            p, new = pos, True
            for c, n in zip(toks, d):
                if events is not None and c not in "^_ˈˌː":
                    events.append([p / M["rate"], c if c.isalpha() else "_"])
                if c == " ":
                    new = True
                elif c not in "^_$ˈˌː" and new and (c.isalpha() or c in "ɲʃʒɦɾʔ"):
                    starts.append(p / M["rate"]); new = False
                p += float(n) * M["hop"]
        audio.append(a); pos += len(a)
        pz = np.zeros(int(M["rate"] * 0.09), dtype="float32"); audio.append(pz); pos += len(pz)
    return (np.concatenate(audio) if audio else np.zeros(1, "float32")), starts


def teplo(x, rate, db):
    """Teplejší zabarvení: jemné zvýraznění basů pod ~250 Hz a ztlumení sykavek nad 7 kHz (filtr ve frekvenční oblasti)."""
    import numpy as np
    if db <= 0:
        return x
    n = len(x); F = np.fft.rfft(x, n); f = np.fft.rfftfreq(n, 1 / rate)
    g = 1 + (10 ** (db / 20) - 1) / (1 + (f / 250.0) ** 2)
    g *= 1 - (1 - 10 ** (-1.5 / 20)) / (1 + (7000.0 / np.maximum(f, 1)) ** 4)
    return np.fft.irfft(F * g, n).astype("float32")


def synth(item, h, cfg, video=False):
    """MP3, délka, časy slov. Výška se snižuje převzorkováním (o h['pt'] půltónů), tempo se předem vyrovná."""
    import numpy as np, lameenc
    k = 2 ** (-h["pt"] / 12.0)  # >1 pro hlubší hlas
    ls = cfg["delka"] / max(0.5, min(2.0, h["tempo"])) / k
    rate = model(cfg)["rate"]
    pcm, words, t = [], [], 0.0
    pause = np.zeros(int(rate * 0.28), dtype="float32")
    events = []
    for s in sentences(spoken_text(item)):
        line = []
        a, st = veta(cfg, s, ls, line if video else None)
        events.extend([[(t + when) * k, ph] for when, ph in line])
        d = len(a) / rate
        toks = s.split()
        if len(st) == len(toks):  # přesné časy z délek hlásek
            for w, x in zip(toks, st):
                words.append([w, round((t + x) * k, 3)])
        else:  # záloha: rozložení podle délky slov
            ws = [weight(x) for x in toks]; tot = sum(ws) or 1; acc = 0.0
            a0, b0 = t + 0.06, t + d - 0.12
            for w, wt in zip(toks, ws):
                words.append([w, round((a0 + (b0 - a0) * acc / tot) * k, 3)]); acc += wt
        pcm += [a, pause]; t += d + len(pause) / rate
    if not pcm:
        raise RuntimeError("prázdný zvuk")
    x = np.concatenate(pcm)
    if abs(k - 1) > 1e-3:
        x = np.interp(np.arange(int(len(x) * k)) / k, np.arange(len(x)), x).astype("float32")
    x = teplo(x, rate, cfg["teplo_db"])
    rms = float(np.sqrt(np.mean(x[np.abs(x) > 1e-3] ** 2))) if np.any(np.abs(x) > 1e-3) else 1.0
    x = x * min(0.1 / max(rms, 1e-6), 0.89 / max(1e-6, float(np.max(np.abs(x)))))  # stejná hlasitost, bez přebuzení
    if video:
        if not events:
            raise RuntimeError("Model nedodal časování hlásek")
        pad = int(rate * 0.48)
        x = np.pad(x, (pad, pad))
        return rate, (np.clip(x,-1,1)*32767).astype("<i2").tobytes(), [[t+pad/rate,c] for t,c in events]+[[len(x)/rate,"_"]]
    enc = lameenc.Encoder(); enc.set_bit_rate(cfg["kbps"]); enc.set_in_sample_rate(rate); enc.set_channels(1); enc.set_quality(2)
    mp3 = enc.encode((np.clip(x, -1, 1) * 32767).astype("<i2").tobytes()) + enc.flush()
    return bytes(mp3), round(len(x) / rate, 2), words


# ---------------- průchod ----------------
def pruchod(cfg):
    j = api(cfg, "ukoly", params="&hlasy=" + ",".join(cfg["hlasy"]) + "&jazyky=")
    ukoly = [u for u in j["ukoly"] if u["hlas"] and u["host"] in cfg["hlasy"]]
    if not ukoly:
        log("nic nového"); return 0
    log(f"úkolů: {len(ukoly)}")
    n = 0
    for u in ukoly:
        try:
            t0 = time.time()
            mp3, dur, words = synth(u, cfg["hlasy"][u["host"]], cfg)
            api(cfg, "hlas", {"id": u["id"], "mp3": base64.b64encode(mp3).decode(), "dur": dur, "words": words, "voice": KREDIT})
            log(f"  hlas  {u['host']:8} {dur:5.1f} s  ({time.time() - t0:.1f} s práce)  {u['title'][:60]}")
            n += 1
        except urllib.error.URLError as e:
            log("  spojení selhalo:", e); break
        except Exception as e:
            log("  chyba u", u["id"], ":", e); traceback.print_exc()
    return n


def ukazka(cfg):
    d = os.path.join(DIR, "ukazky"); os.makedirs(d, exist_ok=True)
    it = {"title": "Zkouška hlasu Naší televize", "text": "Dobrý večer, vítám vás u zpráv. V pondělí nastane zimní slunovrat a dny se začnou pozvolna prodlužovat. Meteorologové očekávají na horách sníh."}
    for k, h in cfg["hlasy"].items():
        t0 = time.time(); mp3, dur, w = synth(it, h, cfg)
        open(os.path.join(d, k + ".mp3"), "wb").write(mp3)
        log(f"{k}: {dur} s, {len(w)} slov, {time.time() - t0:.1f} s práce -> ukazky/{k}.mp3")


def zamek():
    p = os.path.join(DIR, "hlasy_moderatorek.lock")
    try:
        if os.path.exists(p) and time.time() - os.path.getmtime(p) < 1800:
            return None
        open(p, "w").write(str(os.getpid())); return p
    except OSError:
        return None


def main():
    cfg = nastaveni()
    if not cfg["hlasy"]:
        sys.exit("V nastaveni_hlasu.ini chybí sekce [moderatorky].")
    if "--ukazka" in sys.argv:
        return ukazka(cfg)
    if not cfg["klic"]:
        sys.exit("Chybí klíč výrobny (nastaveni.ini stávající výrobny, sekce [vyrobna], položka klic).")
    lock = zamek()
    if not lock:
        log("už běží, končím"); return
    try:
        if "--smycka" in sys.argv:
            log("hlasy moderátorek běží, průchod každých", cfg["minuty"], "min")
            while True:
                try:
                    pruchod(cfg)
                except Exception as e:
                    log("průchod selhal:", e)
                os.utime(lock); time.sleep(cfg["minuty"] * 60)
        else:
            pruchod(cfg)
    finally:
        try:
            os.remove(lock)
        except OSError:
            pass


if __name__ == "__main__":
    main()
