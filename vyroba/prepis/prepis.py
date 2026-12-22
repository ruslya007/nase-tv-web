# -*- coding: utf-8 -*-
"""Naše TV – přepis zpráv vlastními slovy místní AI (2.71).

Stahuje z webu zprávy čekající na přepis, nechá je přeformulovat jazykovým modelem na tomto počítači
a výsledek pošle zpět. Web přepis zkontroluje (opisování, cizí čísla, jména, citace) a špatný vrátí s důvodem;
model pak zkouší znovu, nejvýš POKUSU krát. Nic se neplatí a zprávy neopouštějí počítač jinam než na váš web.

Model běží v libovolném programu s rozhraním OpenAI (LM Studio, Ollama, llama.cpp server).
Spuštění:  python prepis.py            jeden průchod
           python prepis.py --smycka   běží stále (dělá Prepis.cmd)
           python prepis.py --ukazka   přepíše vestavěnou zprávu, na web nic neposílá
Klíč a adresa webu: hlasy-moderatorek/nastaveni.ini [vyrobna]; model: prepis/nastaveni.ini [prepis] (nepovinné).
"""
import configparser, json, os, re, sys, time, urllib.request, urllib.error

VERZE = "prepis-1.0"
DIR = os.path.dirname(os.path.abspath(__file__))
POKUSU = 4
ADRESY = ["http://127.0.0.1:1234/v1", "http://127.0.0.1:11434/v1", "http://127.0.0.1:8080/v1"]  # LM Studio, Ollama, llama.cpp

PRAVIDLA = """Jsi zkušený redaktor české televize. Přepíšeš zprávu vlastními slovy tak, aby si zachovala přesný původní smysl.
Pravidla:
1. Nadpis i text napiš znovu: jiná stavba vět, jiné pořadí myšlenek, jiná slova. Nikdy neopisuj víc než 5 slov za sebou.
2. Používej jen údaje ze zdroje. Nepřidávej čísla, jména, místa, důvody ani hodnocení, které tam nejsou.
3. Všechna čísla, data, jména a názvy uveď přesně. Čísla piš číslicemi jako ve zdroji.
4. Zachovej, kdo co tvrdí a jak jistě: co zdroj uvádí jako podezření, plán nebo názor, zůstane podezřením, plánem nebo názorem. Pozor na zápor.
5. Přímou řeč převeď na nepřímou, nepoužívej uvozovky.
6. Krátké srozumitelné věty pro čtení nahlas, spisovná čeština. Délka podobná zdroji. Nadpis nejvýš 100 znaků, bez tečky na konci.
Odpověz jen objektem JSON: {"title": "...", "text": "..."}"""


def log(*a):
    print(time.strftime("%H:%M:%S"), *a, flush=True)


def nastaveni():
    c = configparser.ConfigParser(interpolation=None)
    c.read([os.path.join(DIR, "..", "hlasy-moderatorek", "nastaveni.ini"), os.path.join(DIR, "nastaveni.ini")], encoding="utf-8")
    v = c["vyrobna"] if c.has_section("vyrobna") else {}
    p = c["prepis"] if c.has_section("prepis") else {}
    web = (os.environ.get("NTV_WEB") or v.get("adresa") or "https://freecztv.online").rstrip("/")
    if not (web.startswith("https://") or web.startswith("http://127.0.0.1")):
        sys.exit("Adresa webu musí začínat https://")
    return {"web": web, "klic": (os.environ.get("NTV_KLIC") or v.get("klic") or "").strip(),
            "adresa": (os.environ.get("NTV_LLM") or p.get("adresa") or "").rstrip("/"), "model": (p.get("model") or "").strip(),
            "minuty": max(1, int(p.get("interval_minut", 5)))}


def http(url, data=None, hlavicky=None, limit=60):
    body = json.dumps(data, ensure_ascii=False).encode("utf-8") if data is not None else None
    r = urllib.request.Request(url, body, {"Content-Type": "application/json", "User-Agent": "NaseTV-Prepis/1.0", **(hlavicky or {})})
    with urllib.request.urlopen(r, timeout=limit) as f:
        return json.loads(f.read(5_000_000).decode("utf-8"))


def najdi_model(cfg):
    for a in ([cfg["adresa"]] if cfg["adresa"] else ADRESY):
        try:
            m = [x["id"] for x in http(a + "/models", limit=4).get("data", [])]
        except Exception:
            continue
        m = [x for x in m if not re.search(r"embed|rerank|whisper|clip", x, re.I)]
        if cfg["model"]:
            if cfg["model"] in m:
                return a, cfg["model"]
            log(f"Model {cfg['model']} na {a} není. K dispozici: {', '.join(m) or 'nic'}")
        elif m:
            return a, m[0]
    return None, None


def zeptej(a, model, zpravy, teplota):
    d = http(a + "/chat/completions", {"model": model, "messages": zpravy, "temperature": teplota, "top_p": 0.9, "max_tokens": 3000, "stream": False}, limit=300)
    return re.sub(r"<think>.*?</think>", "", d["choices"][0]["message"].get("content") or "", flags=re.S).strip()


def rozbal(s):
    m = re.search(r"\{.*\}", s, re.S)
    if not m:
        raise ValueError("odpověď není JSON")
    d = json.loads(m.group(0), strict=False)
    ti, te = str(d.get("title") or "").strip().rstrip("."), str(d.get("text") or "").strip()
    if not ti:
        raise ValueError("chybí nadpis")
    return re.sub(r"\s+", " ", ti), re.sub(r"\s+", " ", te)


def zadani(z):
    s = "Zdroj: " + z["src"] + "\n"
    if z["lang"] != "cs":
        s += "Zpráva je v cizím jazyce. Napiš ji česky.\n"
    if z.get("firma"):
        s += f"Jde o vlastní sdělení firmy {z['firma']}. V textu musí být, že to uvádí firma {z['firma']}. Vynech reklamní chválu.\n"
    if z.get("trida") == "media":
        s += "Napiš jen krátké shrnutí hlavní události: nejvýš 3 věty a 50 slov. Podrobnosti nech zdroji.\n"
    if not z["text"].strip():
        s += 'Zdroj má jen nadpis. Přepiš jen nadpis, "text" nech prázdný.\n'
    return s + "\nNADPIS: " + z["title"] + "\nTEXT: " + z["text"]


def smysl(a, model, z, ti, te):
    """Druhé čtení: model porovná přepis se zdrojem. Vrací '' nebo popis rozporu."""
    o = zeptej(a, model, [{"role": "system", "content": "Jsi pečlivý korektor faktů. Porovnáš zdroj a přepis. Hledej jen věcné rozpory: změněný smysl, obrácený zápor, "
               "zaměněné osoby nebo čísla, tvrzení navíc, podezření podané jako fakt. Jiná slova ani vynechané podrobnosti nejsou rozpor. "
               "Když je přepis v pořádku, odpověz jen OK. Jinak napiš ROZPOR: a jednou větou jaký."},
               {"role": "user", "content": f"ZDROJ:\n{z['title']}. {z['text']}\n\nPŘEPIS:\n{ti}. {te}"}], 0.0)
    m = re.search(r"ROZPOR\s*:?\s*(.+)", o, re.S)
    if m:
        return m.group(1).strip()[:300]
    return "" if re.search(r"\bOK\b", o) else "kontrola smyslu nedala jasnou odpověď"


def prepis(a, model, z, odesli):
    """odesli(title, text) -> (ok, duvod, konec). Vrací True, když web přepis přijal."""
    zp = [{"role": "system", "content": PRAVIDLA}, {"role": "user", "content": zadani(z)}]
    duvod = ""
    for i in range(POKUSU):
        o = zeptej(a, model, zp, 0.4 + 0.15 * i)
        try:
            ti, te = rozbal(o)
            duvod = smysl(a, model, z, ti, te)
            if not duvod:
                ok, duvod, konec = odesli(ti, te)
                if ok or konec:
                    return ok, duvod
        except ValueError as e:
            duvod = str(e)
        log(f"   pokus {i + 1}: {duvod}")
        zp = zp[:2] + [{"role": "assistant", "content": o[:4000]}, {"role": "user", "content": f"Přepis neprošel kontrolou: {duvod}. Oprav to a pošli znovu celý JSON."}]
    return False, duvod


def pruchod(cfg):
    a, model = najdi_model(cfg)
    if not a:
        log("Jazykový model neběží. Spusťte LM Studio (záložka serveru, Start) nebo Ollamu a nahrajte model.")
        return
    h = {"X-NTV-Key": cfg["klic"], "X-NTV-Verze": VERZE}
    api = cfg["web"] + "/api/vysilani.php?a="
    d = http(api + "prepis_ukoly&model=" + urllib.request.quote(model), hlavicky=h)
    if not d.get("ok"):
        raise RuntimeError(d.get("error") or "web odmítl požadavek")
    log(f"{len(d['ukoly'])} zpráv k přepsání · {model}")
    for z in d["ukoly"]:
        log(" ", z["title"][:80])

        def odesli(ti, te):
            r = http(api + "prepis", {"id": z["id"], "title": ti, "text": te, "model": model}, h)
            return bool(r.get("ok")), r.get("error") or "", bool(r.get("konec"))
        try:
            ok, duvod = prepis(a, model, z, odesli)
        except (urllib.error.URLError, TimeoutError, KeyError) as e:   # výpadek modelu nebo sítě: zkusí se v dalším průchodu
            log("   přerušeno:", e)
            return
        if ok:
            log("   přepsáno")
        else:
            http(api + "prepis", {"id": z["id"], "nejde": 1, "duvod": duvod}, h)
            log("   neprošlo, zpráva se nepřepíše")


UKAZKA = {"id": "ukazka", "lang": "cs", "firma": "", "src": "Ukázka (smyšlená zpráva)", "title": "Město Lipov otevře v lednu novou knihovnu za 48 milionů korun",
          "text": "Nová městská knihovna v Lipově se čtenářům otevře 12. ledna. Stavba trvala dva roky a stála 48 milionů korun, polovinu zaplatil kraj. Podle starosty Jana Vávry nabídne 60 000 svazků a dětské oddělení."}


def main():
    cfg = nastaveni()
    if "--ukazka" in sys.argv:
        a, model = najdi_model(cfg)
        if not a:
            sys.exit("Jazykový model neběží (LM Studio, Ollama nebo llama.cpp server).")
        log("Model:", model); log("ZDROJ:", UKAZKA["title"], "|", UKAZKA["text"])
        t = time.time()
        prepis(a, model, UKAZKA, lambda ti, te: (log("NADPIS:", ti), log("TEXT:", te), (True, "", True))[2])
        log(f"Trvalo {time.time() - t:.0f} s"); return
    if not cfg["klic"]:
        sys.exit("Chybí klíč výrobny (hlasy-moderatorek\\nastaveni.ini, sekce [vyrobna], položka klic).")
    while True:
        try:
            pruchod(cfg)
        except Exception as e:
            log("průchod selhal:", e)
        if "--smycka" not in sys.argv:
            return
        time.sleep(cfg["minuty"] * 60)


if __name__ == "__main__":
    main()
