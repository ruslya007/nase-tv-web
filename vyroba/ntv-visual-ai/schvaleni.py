"""Redakční schvalování ilustrací v archivu (Claude 0.4.10).

  python schvaleni.py ARCHIV prehled [vystup.html]       – HTML s náhledy čekajících ilustrací
  python schvaleni.py ARCHIV seznam                       – čekající (id, rubrika, téma, prompt)
  python schvaleni.py ARCHIV schval ID --kdo JMENO --licence "TEXT" --potvrzuji-prava [--kredit TEXT] [--poznamka TEXT]
  python schvaleni.py ARCHIV zamitni ID --kdo JMENO --duvod "TEXT"
  python schvaleni.py ARCHIV audit [ID]

Schválení nikdy neproběhne automaticky: vyžaduje jméno, text licence a výslovné --potvrzuji-prava.
Ilustrace z generátoru musí zůstat označená ILUSTRACE AI. Každý krok se zapíše do auditu (nelze přepsat).
"""
import argparse
import html
import json
import sys
from pathlib import Path
from archive import Archive


def najdi(archive, prefix):
    rows = [r for r in archive.search() if r["id"].startswith(prefix)]
    if len(prefix) < 8 or len(rows) != 1:
        raise SystemExit("ID nenalezeno nebo není jednoznačné (zadejte aspoň 8 znaků)")
    return rows[0]["id"]


def prehled(archive, out):
    rows = archive.search(pending=True)
    karty = []
    for r in rows:
        img = (archive.root / r["file"]).as_uri()
        karty.append(
            f'<figure><img src="{html.escape(img)}" loading="lazy"><figcaption><b>{html.escape(r["id"][:12])}</b> · '
            f'{html.escape(str(r.get("category")))} / {html.escape(str(r.get("topic") or "rubrika"))} · {html.escape(str(r.get("kind")))}<br>'
            f'<small>{html.escape(str(r.get("description", "")))}</small><br>'
            f'<small>seed {html.escape(str(r.get("seed")))} · {html.escape(str(r.get("checkpoint")))}</small><br>'
            f'<code>python schvaleni.py ARCHIV schval {html.escape(r["id"][:12])} --kdo JMENO --licence "..." --potvrzuji-prava</code></figcaption></figure>')
    out.write_text(
        '<!doctype html><meta charset="utf-8"><title>Ilustrace ke schválení</title>'
        '<style>body{font:15px system-ui;background:#eef4fb;color:#1e2440;margin:24px}'
        'main{display:grid;grid-template-columns:repeat(auto-fill,minmax(420px,1fr));gap:18px}'
        'figure{margin:0;background:#fff;border:1px solid #c9d9ee;border-radius:8px;overflow:hidden}'
        'img{width:100%;display:block}figcaption{padding:10px}code{font-size:12px;word-break:break-all}</style>'
        f'<h1>Ilustrace ke schválení ({len(rows)})</h1>'
        '<p>Ilustrace jsou smyšlené (AI). Neschvalujte obraz, který vypadá jako skutečná událost, skutečná osoba, '
        'logo, text nebo vymyšlený graf.</p><main>' + "".join(karty) + '</main>', encoding="utf-8")
    return len(rows)


def main(argv=None):
    p = argparse.ArgumentParser(description="Redakční schvalování ilustrací")
    p.add_argument("archiv", type=Path)
    s = p.add_subparsers(dest="cmd", required=True)
    a = s.add_parser("prehled"); a.add_argument("vystup", type=Path, nargs="?", default=Path("ke-schvaleni.html"))
    s.add_parser("seznam")
    a = s.add_parser("schval"); a.add_argument("id"); a.add_argument("--kdo", required=True); a.add_argument("--licence", required=True)
    a.add_argument("--potvrzuji-prava", action="store_true"); a.add_argument("--kredit"); a.add_argument("--poznamka", default="")
    a = s.add_parser("zamitni"); a.add_argument("id"); a.add_argument("--kdo", required=True); a.add_argument("--duvod", required=True)
    a = s.add_parser("audit"); a.add_argument("id", nargs="?")
    a = p.parse_args(argv)
    arch = Archive(a.archiv)
    try:
        if a.cmd == "prehled":
            print(f"Ke schválení: {prehled(arch, a.vystup)} → {a.vystup}")
        elif a.cmd == "seznam":
            for r in arch.search(pending=True):
                print(r["id"][:12], r.get("category"), r.get("topic") or "-", (r.get("description") or "")[:60])
        elif a.cmd == "schval":
            if not a.potvrzuji_prava:
                raise SystemExit("Schválení vyžaduje --potvrzuji-prava (potvrzujete, že ilustraci smíme použít).")
            m = arch.approve(najdi(arch, a.id), a.kdo, a.licence, True, a.kredit, a.poznamka)
            print("Schváleno:", a.id, m["license"], m["credit"])
        elif a.cmd == "zamitni":
            arch.reject(najdi(arch, a.id), a.kdo, a.duvod)
            print("Zamítnuto:", a.id)
        elif a.cmd == "audit":
            for r in arch.audit(najdi(arch, a.id) if a.id else None):
                print(json.dumps(r, ensure_ascii=False))
    except ValueError as e:
        raise SystemExit("Chyba: " + str(e))
    finally:
        arch.close()


if __name__ == "__main__":
    main()
