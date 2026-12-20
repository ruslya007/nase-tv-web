"""Srovnání modelů na stejných promptech a seedech (Claude 0.4.14). Lokální ComfyUI, žádné placené API, nic se nepublikuje.

  python srovnani.py VYSTUP_DIR [--modely sdxl,sdxl-lightning,flux-schnell] [--na-rubriku 2] [--seed 4060]

Pro každý model spustí bench_sdxl.py (pod zámkem vyroba.lock, /free po dávce) do VYSTUP_DIR/<model>,
chybějící model přeskočí. Výsledek: VYSTUP_DIR/srovnani.html (obrázky vedle sebe) a srovnani.txt.
"""
import argparse, html, json, subprocess, sys
from pathlib import Path
import comfy_local, modely


def main():
    p = argparse.ArgumentParser()
    p.add_argument("vystup", type=Path)
    p.add_argument("--modely", default="sdxl,sdxl-lightning,flux-schnell")
    p.add_argument("--na-rubriku", type=int, default=2)
    p.add_argument("--seed", type=int, default=4060)
    a = p.parse_args()
    out = a.vystup.resolve(); out.mkdir(parents=True, exist_ok=True)
    mam = comfy_local.dostupne()
    vysledky = {}
    for klic in [k.strip() for k in a.modely.split(",") if k.strip()]:
        m = modely.model(klic)
        chybi = [f for f in modely.soubory(m) if f not in mam]
        if chybi:
            vysledky[klic] = {"preskoceno": "chybí v ComfyUI: " + ", ".join(chybi)}; print(klic, "PŘESKOČENO", chybi, flush=True); continue
        print(f"== {klic} ({m['nazev']}) ==", flush=True)
        r = subprocess.run([sys.executable, str(Path(__file__).with_name("bench_sdxl.py")), m["soubor"], str(out / klic),
                            "--model", klic, "--na-rubriku", str(a.na_rubriku), "--seed", str(a.seed)])
        b = out / klic / "bench.json"
        vysledky[klic] = json.loads(b.read_text(encoding="utf-8")) if b.exists() else {"preskoceno": f"bench selhal (kód {r.returncode})"}
    # tabulka čísel
    radky = ["model | licence | vysílání | kroky | 1. obrázek s | průměr s | VRAM špička MB | chyby"]
    for k, v in vysledky.items():
        m = modely.model(k)
        if "preskoceno" in v: radky.append(f"{k} | {m['licence']} | {m['vysilani']} | – | – | – | – | {v['preskoceno']}"); continue
        radky.append(f"{k} | {m['licence']} | {m['vysilani']} | {v['kroky']} | {v.get('prvni_s')} | {v.get('prumer_bez_prvniho_s')} | {v.get('vram_spicka_mb')} | {len(v['chyby'])}")
    (out / "srovnani.txt").write_text("\n".join(radky) + "\n", encoding="utf-8"); print("\n".join(radky))
    # obrázky vedle sebe (stejný prompt i seed v řádku)
    ok = [k for k, v in vysledky.items() if "obrazky" in v]
    klice = sorted({(o["rubrika"], o["poradi"]) for k in ok for o in vysledky[k]["obrazky"]})
    h = ["<!doctype html><meta charset=utf-8><title>Srovnání modelů</title><style>body{font-family:sans-serif;background:#f4f8ff;color:#123}"
         "table{border-collapse:collapse}td,th{border:1px solid #bcd;padding:4px;vertical-align:top;background:#fff}img{width:420px}</style>",
         "<h1>Srovnání modelů – stejný prompt a seed v řádku</h1><pre>" + html.escape("\n".join(radky)) + "</pre><table><tr><th>rubrika</th>"]
    h += [f"<th>{html.escape(modely.model(k)['nazev'])}</th>" for k in ok] + ["</tr>"]
    for rub, por in klice:
        h.append(f"<tr><td>{rub} #{por}</td>")
        for k in ok:
            o = next((o for o in vysledky[k]["obrazky"] if (o["rubrika"], o["poradi"]) == (rub, por)), None)
            h.append(f"<td><img src='{k}/obrazky/{o['soubor']}'><br>{o['cas_s']} s · {o['kontrola']}</td>" if o else "<td>–</td>")
        h.append("</tr>")
    h.append("</table><p>Hodnocení: u každého řádku zapište, který model je nejlepší (kvalita, text v obraze, ruce, realističnost).</p>")
    (out / "srovnani.html").write_text("".join(h), encoding="utf-8")
    (out / "srovnani.json").write_text(json.dumps(vysledky, ensure_ascii=False, indent=1), encoding="utf-8")


if __name__ == "__main__":
    main()
