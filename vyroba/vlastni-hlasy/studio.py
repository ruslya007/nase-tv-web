"""FreeCZTV – domácí nahrávací studio pro vlastní hlasy (Piper).

  python studio.py              otevře http://127.0.0.1:8790 v prohlížeči
  python studio.py --port 8791  jiný port

Jen místní počítač (127.0.0.1), žádný internet, žádné logy. Nahrávky: nahravky/<mluvci>/<id>.wav
(22 050 Hz, 16 bit, mono – převod dělá prohlížeč) a nahravky/<mluvci>/metadata.csv ve formátu Piper (id|věta).
"""
import json, re, sys, wave, io, webbrowser, threading
from http.server import ThreadingHTTPServer, BaseHTTPRequestHandler
from pathlib import Path
for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")

R = Path(__file__).resolve().parent
NAHR = R / "nahravky"
KORPUS = R / "korpus.txt"
VZORKOVANI = 22050
MLUVCI = re.compile(r"^[a-z][a-z0-9_-]{1,30}$")
MAX_WAV = 8 * 1024 * 1024          # 8 MB ~ 3 min mono 22 kHz


def vety():
    if not KORPUS.is_file():
        raise SystemExit("Chybí korpus.txt – spusťte nejdřív: python korpus.py")
    out = []
    for radek in KORPUS.read_text(encoding="utf-8").splitlines():
        if "|" in radek:
            i, t = radek.split("|", 1)
            out.append((i.strip(), t.strip()))
    return out


def stav(mluvci):
    d = NAHR / mluvci
    return sorted(p.stem for p in d.glob("*.wav")) if d.is_dir() else []


def zapis_metadata(mluvci):
    d = NAHR / mluvci
    hotove = set(stav(mluvci))
    radky = [f"{i}|{t}" for i, t in vety() if i in hotove]
    (d / "metadata.csv").write_text("\n".join(radky) + "\n", encoding="utf-8")


class H(BaseHTTPRequestHandler):
    def log_message(self, *a):  # žádné logy
        pass

    def posli(self, kod, data, typ="application/json; charset=utf-8"):
        b = data if isinstance(data, bytes) else json.dumps(data, ensure_ascii=False).encode()
        self.send_response(kod); self.send_header("Content-Type", typ); self.send_header("Content-Length", str(len(b)))
        self.send_header("Cache-Control", "no-store"); self.end_headers(); self.wfile.write(b)

    def do_GET(self):
        if self.path in ("/", "/index.html"):
            return self.posli(200, (R / "studio.html").read_bytes(), "text/html; charset=utf-8")
        if self.path == "/api/vety":
            return self.posli(200, [dict(id=i, text=t) for i, t in vety()])
        m = re.fullmatch(r"/api/stav/([a-z0-9_-]+)", self.path)
        if m and MLUVCI.match(m[1]):
            return self.posli(200, stav(m[1]))
        m = re.fullmatch(r"/api/wav/([a-z0-9_-]+)/([a-z0-9_]+)", self.path)
        if m and MLUVCI.match(m[1]):
            p = NAHR / m[1] / (m[2] + ".wav")
            if p.is_file():
                return self.posli(200, p.read_bytes(), "audio/wav")
        self.posli(404, {"chyba": "nenalezeno"})

    def do_POST(self):
        m = re.fullmatch(r"/api/uloz/([a-z0-9_-]+)/([a-z0-9_]+)", self.path)
        if not (m and MLUVCI.match(m[1]) and self.headers.get("Origin", "http://127.0.0.1").startswith(("http://127.0.0.1", "http://localhost"))):
            return self.posli(400, {"chyba": "neplatný požadavek"})
        if m[2] not in {i for i, _ in vety()}:
            return self.posli(400, {"chyba": "neznámá věta"})
        n = int(self.headers.get("Content-Length", "0"))
        if not 1000 < n <= MAX_WAV:
            return self.posli(400, {"chyba": "nahrávka je prázdná nebo příliš dlouhá"})
        data = self.rfile.read(n)
        try:
            with wave.open(io.BytesIO(data)) as w:
                ok = (w.getframerate(), w.getnchannels(), w.getsampwidth()) == (VZORKOVANI, 1, 2)
                delka = w.getnframes() / w.getframerate()
        except wave.Error:
            ok = False
        if not ok or not 0.6 <= delka <= 25:
            return self.posli(400, {"chyba": "nahrávka musí být 0,6–25 s, 22 050 Hz mono 16 bit"})
        d = NAHR / m[1]; d.mkdir(parents=True, exist_ok=True)
        tmp = d / (m[2] + ".tmp"); tmp.write_bytes(data); tmp.replace(d / (m[2] + ".wav"))
        zapis_metadata(m[1])
        self.posli(200, {"ok": True, "delka": round(delka, 2), "pocet": len(stav(m[1]))})


def main():
    port = int(sys.argv[sys.argv.index("--port") + 1]) if "--port" in sys.argv else 8790
    vety()
    srv = ThreadingHTTPServer(("127.0.0.1", port), H)
    url = f"http://127.0.0.1:{port}/"
    print("Nahrávací studio běží:", url, "(ukončení Ctrl+C)")
    threading.Timer(0.8, lambda: webbrowser.open(url)).start()
    try:
        srv.serve_forever()
    except KeyboardInterrupt:
        pass


if __name__ == "__main__":
    main()
