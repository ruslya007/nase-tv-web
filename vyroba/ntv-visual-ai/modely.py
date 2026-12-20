"""Výběr modelu podle potřeby (Claude 0.4.11).

vyber(ucel, dostupne) vrátí první model z pořadí pro daný účel, který je nainstalovaný v ComfyUI.
Pro účel „vysilani“ (a vše kromě „test“) se nikdy nevybere model s nekomerční licencí.
"""
import json
from pathlib import Path

CFG = json.loads(Path(__file__).with_name("modely.json").read_text(encoding="utf-8"))


def model(klic):
    m = dict(CFG["modely"][klic]); m["klic"] = klic
    return m


def soubory(m):
    """Soubory, které musí ComfyUI mít, aby model šel použít."""
    return [m[k] for k in ("soubor", "clip_l", "t5", "vae") if m.get(k)] + [l["soubor"] for l in m.get("lora", [])]


def vyber(ucel, dostupne):
    """dostupne = množina názvů souborů známých ComfyUI (checkpointy, unet, clip, vae)."""
    if ucel not in CFG["ucely"]:
        raise ValueError("Neznámý účel: " + ucel)
    for klic in CFG["ucely"][ucel]:
        m = model(klic)
        if m.get("aktivni") is False:
            continue
        # LoRA s nekomerční licencí zablokuje vysílání celého modelu
        vysilani = m["vysilani"] and all(l.get("vysilani", False) for l in m.get("lora", []))
        if ucel != "test" and not vysilani:
            continue
        if all(f in dostupne for f in soubory(m)):
            return m
    raise LookupError(f"Pro účel '{ucel}' není nainstalován žádný vhodný model (viz NAVOD-SDXL.txt)")
