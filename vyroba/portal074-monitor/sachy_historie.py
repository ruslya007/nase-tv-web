"""FreeCZTV 2.62 – Historická partie dne: slavné partie (tahy jsou historická fakta, bez cizího zdroje).

Každá partie: název (vždy na obrazovce), místo a rok, zápis tahů SAN a od kterého tahu se ukazuje závěrečná kombinace.
Pořad: výchozí pozice kombinace → upozornění před rozhodujícím tahem → tahy kombinace až do konce.
Výběr partie podle dne v roce (stabilně, střídají se dokola).
"""
import datetime as dt

PARTIE = [
    dict(klic="operni", nazev="Operní partie · Paříž 1858",
         uvod="Historická partie dne. Operní partie, Paříž, rok osmnáct set padesát osm, hraná v lóži opery během představení.",
         tahy="e4 e5 Nf3 d6 d4 Bg4 dxe5 Bxf3 Qxf3 dxe5 Bc4 Nf6 Qb3 Qe7 Nc3 c6 Bg5 b5 Nxb5 cxb5 Bxb5+ Nbd7 O-O-O Rd8 "
              "Rxd7 Rxd7 Rd1 Qe6 Bxd7+ Nxd7 Qb8+ Nxb8 Rd8#", od=18, rozhodujici=30),
    dict(klic="nesmrtelna", nazev="Nesmrtelná partie · Londýn 1851",
         uvod="Historická partie dne. Nesmrtelná partie, Londýn, rok osmnáct set padesát jedna. Bílý obětuje obě věže i dámu.",
         tahy="e4 e5 f4 exf4 Bc4 Qh4+ Kf1 b5 Bxb5 Nf6 Nf3 Qh6 d3 Nh5 Nh4 Qg5 Nf5 c6 g4 Nf6 Rg1 cxb5 h4 Qg6 h5 Qg5 "
              "Qf3 Ng8 Bxf4 Qf6 Nc3 Bc5 Nd5 Qxb2 Bd6 Bxg1 e5 Qxa1+ Ke2 Na6 Nxg7+ Kd8 Qf6+ Nxf6 Be7#", od=32, rozhodujici=34),
    dict(klic="vecne_zelena", nazev="Věčně zelená partie · Berlín 1852",
         uvod="Historická partie dne. Věčně zelená partie, Berlín, rok osmnáct set padesát dva, Evansův gambit.",
         tahy="e4 e5 Nf3 Nc6 Bc4 Bc5 b4 Bxb4 c3 Ba5 d4 exd4 O-O d3 Qb3 Qf6 e5 Qg6 Re1 Nge7 Ba3 b5 Qxb5 Rb8 Qa4 Bb6 "
              "Nbd2 Bb7 Ne4 Qf5 Bxd3 Qh5 Nf6+ gxf6 exf6 Rg8 Rad1 Qxf3 Rxe7+ Nxe7 Qxd7+ Kxd7 Bf5+ Ke8 Bd7+ Kf8 Bxe7#",
         od=36, rozhodujici=40),
    dict(klic="legal", nazev="Légalův mat · Paříž 1750",
         uvod="Historická partie dne. Légalův mat, Paříž, kolem roku sedmnáct set padesát. Bílý obětuje dámu a dá mat třemi lehkými figurami.",
         tahy="e4 e5 Nf3 d6 Bc4 Bg4 Nc3 g6 Nxe5 Bxd1 Bxf7+ Ke7 Nd5#", od=8, rozhodujici=8),
]


def partie_dne(den=None):
    den = den or dt.date.today()
    return PARTIE[den.timetuple().tm_yday % len(PARTIE)]
