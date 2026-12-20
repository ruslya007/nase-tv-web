"""FreeCZTV 2.57 – české názvy šachových zahájení (vlastní tabulka, bez externího zdroje) a název pozice úlohy.

nazev_zahajeni(["e4","c5","Nf3"]) → "Sicilská obrana" (nejdelší shoda začátku partie).
"""
ZAHAJENI = {
    "e4": "Královský pěšec",
    "e4 e5": "Otevřená hra",
    "e4 e5 Nf3": "Hra královským jezdcem",
    "e4 e5 Nf3 Nc6": "Hra královským jezdcem",
    "e4 e5 Nf3 Nc6 Bc4": "Italská hra",
    "e4 e5 Nf3 Nc6 Bc4 Bc5": "Italská hra – Giuoco piano",
    "e4 e5 Nf3 Nc6 Bc4 Bc5 b4": "Evansův gambit",
    "e4 e5 Nf3 Nc6 Bc4 Nf6": "Obrana dvou jezdců",
    "e4 e5 Nf3 Nc6 Bb5": "Španělská hra",
    "e4 e5 Nf3 Nc6 Bb5 a6": "Španělská hra – Morphyho obrana",
    "e4 e5 Nf3 Nc6 Bb5 Nf6": "Španělská hra – Berlínská obrana",
    "e4 e5 Nf3 Nc6 d4": "Skotská hra",
    "e4 e5 Nf3 Nc6 Nc3 Nf6": "Hra čtyř jezdců",
    "e4 e5 Nf3 Nf6": "Ruská obrana (Petrovova)",
    "e4 e5 Nf3 d6": "Philidorova obrana",
    "e4 e5 f4": "Královský gambit",
    "e4 e5 Nc3": "Vídeňská hra",
    "e4 e5 Bc4": "Hra střelcem",
    "e4 c5": "Sicilská obrana",
    "e4 c5 Nf3 d6 d4 cxd4 Nxd4 Nf6 Nc3 a6": "Sicilská obrana – Najdorfova varianta",
    "e4 c5 Nf3 d6 d4 cxd4 Nxd4 Nf6 Nc3 g6": "Sicilská obrana – dračí varianta",
    "e4 c5 Nf3 Nc6 d4 cxd4 Nxd4 Nf6 Nc3 e5": "Sicilská obrana – Svešnikovova varianta",
    "e4 c5 c3": "Sicilská obrana – Alapinova varianta",
    "e4 c5 Nc3": "Sicilská obrana – uzavřená varianta",
    "e4 e6": "Francouzská obrana",
    "e4 e6 d4 d5 Nc3 Bb4": "Francouzská obrana – Winawerova varianta",
    "e4 e6 d4 d5 e5": "Francouzská obrana – postupová varianta",
    "e4 c6": "Caro-Kannova obrana",
    "e4 c6 d4 d5 e5": "Caro-Kannova obrana – postupová varianta",
    "e4 d5": "Skandinávská obrana",
    "e4 d6": "Pircova obrana",
    "e4 g6": "Moderní obrana",
    "e4 Nf6": "Aljechinova obrana",
    "d4": "Dámský pěšec",
    "d4 d5": "Uzavřená hra",
    "d4 d5 c4": "Dámský gambit",
    "d4 d5 c4 dxc4": "Přijatý dámský gambit",
    "d4 d5 c4 e6": "Odmítnutý dámský gambit",
    "d4 d5 c4 c6": "Slovanská obrana",
    "d4 d5 c4 e6 Nc3 c6 Nf3 Nf6": "Poloslovanská obrana",
    "d4 d5 Bf4": "Londýnský systém",
    "d4 Nf6 Bf4": "Londýnský systém",
    "d4 d5 Nf3 Nf6 Bf4": "Londýnský systém",
    "d4 Nf6": "Indická obrana",
    "d4 Nf6 c4 g6": "Indická obrana",
    "d4 Nf6 c4 g6 Nc3 Bg7 e4 d6": "Královská indická obrana",
    "d4 Nf6 c4 g6 Nc3 d5": "Grünfeldova indická obrana",
    "d4 Nf6 c4 e6 Nc3 Bb4": "Nimcovičova indická obrana",
    "d4 Nf6 c4 e6 Nf3 b6": "Dámská indická obrana",
    "d4 Nf6 c4 e6 g3": "Katalánské zahájení",
    "d4 Nf6 c4 c5 d5 b5": "Volžský gambit (Benkův)",
    "d4 Nf6 c4 c5 d5 e6": "Moderní Benoni",
    "d4 f5": "Holandská obrana",
    "c4": "Anglická hra",
    "Nf3": "Rétiho zahájení",
    "Nf3 d5 c4": "Rétiho zahájení",
    "g3": "Zahájení s fianchettem",
    "b3": "Larsenovo zahájení",
    "f4": "Birdovo zahájení",
}

TEMATA = {
    "mateIn1": "mat jedním tahem", "mateIn2": "mat dvěma tahy", "mateIn3": "mat třemi tahy", "mateIn4": "mat čtyřmi tahy",
    "fork": "vidlička", "pin": "vazba", "skewer": "rentgen", "discoveredAttack": "odtažný útok", "sacrifice": "oběť",
    "backRankMate": "mat na poslední řadě", "smotheredMate": "dušený mat", "promotion": "proměna pěšce",
    "endgame": "koncovka", "middlegame": "střední hra", "opening": "zahájení", "deflection": "odlákání",
    "attraction": "vlákání", "hangingPiece": "nekrytá figura", "trappedPiece": "chycená figura", "zugzwang": "nevýhoda tahu",
    "doubleCheck": "dvojitý šach", "quietMove": "tichý tah", "rookEndgame": "věžová koncovka", "pawnEndgame": "pěšcová koncovka",
}
PORADI = ["mateIn1", "mateIn2", "mateIn3", "mateIn4", "smotheredMate", "backRankMate", "doubleCheck", "sacrifice", "fork",
          "pin", "skewer", "discoveredAttack", "deflection", "attraction", "zugzwang", "quietMove", "promotion",
          "trappedPiece", "hangingPiece", "rookEndgame", "pawnEndgame", "endgame", "middlegame", "opening"]


def nazev_zahajeni(tahy):
    best = None
    for k in range(1, min(len(tahy), 12) + 1):
        best = ZAHAJENI.get(" ".join(tahy[:k]), best)
    return best


def nazev_ulohy(tahy, temata):
    """Název na obrazovku: zahájení partie a hlavní motiv úlohy, např. „Sicilská obrana · vidlička“."""
    z = nazev_zahajeni(tahy)
    m = next((TEMATA[t] for t in PORADI if t in set(temata)), None)
    return " · ".join(v for v in (z, m) if v) or "Šachová úloha"
