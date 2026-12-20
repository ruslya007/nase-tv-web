"""FreeCZTV 2.62 – Historická partie dne: slavné partie (tahy jsou historická fakta, bez cizího zdroje).

Každá partie: název (vždy na obrazovce), místo a rok, zápis tahů SAN, od – kolik půltahů se odehraje před ukázkou,
rozhodujici – index půltahu (od 0) s upozorněním, do – po kolik půltahů ukázka běží (None = do konce), zaver – věta na konec.
Zápisy tahů: články Wikipedie o jednotlivých partiích, ověřeno knihovnou python-chess (test_historie262.py).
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
    dict(klic='hra_stoleti', nazev='Hra století · New York 1956',
         uvod='Historická partie dne. Hra století, New York, rok tisíc devět set padesát šest. Třináctiletý Bobby Fischer hraje černými proti Donaldu Byrnovi.',
         tahy='Nf3 Nf6 c4 g6 Nc3 Bg7 d4 O-O Bf4 d5 Qb3 dxc4 Qxc4 c6 e4 Nbd7 Rd1 Nb6 Qc5 Bg4 Bg5 Na4 Qa3 Nxc3 bxc3 Nxe4 Bxe7 Qb6 Bc4 Nxc3 Bc5 Rfe8+ Kf1 Be6 Bxb6 Bxc4+ Kg1 Ne2+ Kf1 Nxd4+ Kg1 Ne2+ Kf1 Nc3+ Kg1 axb6 Qb4 Ra4 Qxb6 Nxd1 h3 Rxa2 Kh2 Nxf2 Re1 Rxe1 Qd8+ Bf8 Nxe1 Bd5 Nf3 Ne4 Qb8 b5 h4 h5 Ne5 Kg7 Kg1 Bc5+ Kf1 Ng3+ Ke1 Bb4+ Kd1 Bb3+ Kc1 Ne2+ Kb1 Nc3+ Kc1 Rc2#', od=30, rozhodujici=33, do=46, zaver='Černý získal za dámu věž, dva střelce a pěšce a partii později zakončil matem.'),
    dict(klic='kasparov_topalov', nazev='Kasparovova nesmrtelná · Wijk aan Zee 1999',
         uvod='Historická partie dne. Kasparovova nesmrtelná partie, Wijk aan Zee, rok tisíc devět set devadesát devět. Garri Kasparov bílými proti Veselinu Topalovovi.',
         tahy='e4 d6 d4 Nf6 Nc3 g6 Be3 Bg7 Qd2 c6 f3 b5 Nge2 Nbd7 Bh6 Bxh6 Qxh6 Bb7 a3 e5 O-O-O Qe7 Kb1 a6 Nc1 O-O-O Nb3 exd4 Rxd4 c5 Rd1 Nb6 g3 Kb8 Na5 Ba8 Bh3 d5 Qf4+ Ka7 Rhe1 d4 Nd5 Nbxd5 exd5 Qd6 Rxd4 cxd4 Re7+ Kb6 Qxd4+ Kxa5 b4+ Ka4 Qc3 Qxd5 Ra7 Bb7 Rxb7 Qc4 Qxf6 Kxa3 Qxa6+ Kxb4 c3+ Kxc3 Qa1+ Kd2 Qb2+ Kd1 Bf1 Rd2 Rd7 Rxd7 Bxc4 bxc4 Qxh8 Rd3 Qa8 c3 Qa4+ Ke1 f4 f5 Kc1 Rd2 Qa7', od=44, rozhodujici=46, do=60, zaver='Hon na černého krále pokračoval přes celou šachovnici a Topalov se po čtyřicátém čtvrtém tahu vzdal.'),
    dict(klic='deep_blue', nazev='Deep Blue – Kasparov · New York 1997',
         uvod='Historická partie dne. New York, rok tisíc devět set devadesát sedm, šestá partie zápasu. Počítač Deep Blue bílými proti mistru světa Garrimu Kasparovovi.',
         tahy='e4 c6 d4 d5 Nc3 dxe4 Nxe4 Nd7 Ng5 Ngf6 Bd3 e6 N1f3 h6 Nxe6 Qe7 O-O fxe6 Bg6+ Kd8 Bf4 b5 a4 Bb7 Re1 Nd5 Bg3 Kc8 axb5 cxb5 Qd3 Bc6 Bf5 exf5 Rxe7 Bxe7 c4', od=12, rozhodujici=14, do=20, zaver='Po devatenáctém tahu se Kasparov vzdal. Poprvé prohrál mistr světa zápas s počítačem.'),
    dict(klic='rubinstein', nazev='Rubinsteinova nesmrtelná · Lodž 1907',
         uvod='Historická partie dne. Rubinsteinova nesmrtelná partie, Lodž, rok tisíc devět set sedm. Akiba Rubinstein hraje černými.',
         tahy='d4 d5 Nf3 e6 e3 c5 c4 Nc6 Nc3 Nf6 dxc5 Bxc5 a3 a6 b4 Bd6 Bb2 O-O Qd2 Qe7 Bd3 dxc4 Bxc4 b5 Bd3 Rd8 Qe2 Bb7 O-O Ne5 Nxe5 Bxe5 f4 Bc7 e4 Rac8 e5 Bb6+ Kh1 Ng4 Be4 Qh4 g3 Rxc3 gxh4 Rd2 Qxd2 Bxe4+ Qg2 Rh3', od=40, rozhodujici=43, do=50, zaver='Mat je nevyhnutelný, bílý se vzdal.'),
    dict(klic='lasker_bauer', nazev='Lasker – Bauer · Amsterdam 1889',
         uvod='Historická partie dne. Amsterdam, rok osmnáct set osmdesát devět. Emanuel Lasker bílými proti Johannu Bauerovi, rodákovi z Čech.',
         tahy='f4 d5 e3 Nf6 b3 e6 Bb2 Be7 Bd3 b6 Nc3 Bb7 Nf3 Nbd7 O-O O-O Ne2 c5 Ng3 Qc7 Ne5 Nxe5 Bxe5 Qc6 Qe2 a6 Nh5 Nxh5 Bxh7+ Kxh7 Qxh5+ Kg8 Bxg7 Kxg7 Qg4+ Kh7 Rf3 e5 Rh3+ Qh6 Rxh6+ Kxh6 Qd7 Bf6 Qxb7 Kg7 Rf1 Rab8 Qd7 Rfd8 Qg4+ Kf8 fxe5 Bg7 e6 Rb7 Qg6 f6 Rxf6+ Bxf6 Qxf6+ Ke8 Qh8+ Ke7 Qg7+ Kxe6 Qxb7 Rd6 Qxa6 d4 exd4 cxd4 h4 d3 Qxd3', od=26, rozhodujici=28, do=40, zaver='Oběť obou střelců rozbila postavení černého krále a Lasker partii bezpečně dovedl k vítězství.'),
    dict(klic='anand', nazev='Anandova nesmrtelná · Wijk aan Zee 2013',
         uvod='Historická partie dne. Anandova nesmrtelná partie, Wijk aan Zee, rok dva tisíce třináct. Višvanáthan Ánand hraje černými proti Levonu Aronjanovi.',
         tahy='d4 d5 c4 c6 Nf3 Nf6 Nc3 e6 e3 Nbd7 Bd3 dxc4 Bxc4 b5 Bd3 Bd6 O-O O-O Qc2 Bb7 a3 Rc8 Ng5 c5 Nxh7 Ng4 f4 cxd4 exd4 Bc5 Be2 Nde5 Bxg4 Bxd4+ Kh1 Nxg4 Nxf8 f5 Ng6 Qf6 h3 Qxg6 Qe2 Qh5 Qd3 Be3', od=26, rozhodujici=29, do=46, zaver='Bílý nemůže zabránit vniknutí dámy a vzdal se.'),
    dict(klic='polska', nazev='Polská nesmrtelná · Varšava 1930',
         uvod='Historická partie dne. Polská nesmrtelná partie, Varšava, kolem roku tisíc devět set třicet. Mladý Miguel Najdorf obětuje všechny lehké figury.',
         tahy='d4 f5 c4 Nf6 Nc3 e6 Nf3 d5 e3 c6 Bd3 Bd6 O-O O-O Ne2 Nbd7 Ng5 Bxh2+ Kh1 Ng4 f4 Qe8 g3 Qh5 Kg2 Bg1 Nxg1 Qh2+ Kf3 e5 dxe5 Ndxe5+ fxe5 Nxe5+ Kf4 Ng6+ Kf3 f4 exf4 Bg4+ Kxg4 Ne5+ fxe5 h5#', od=24, rozhodujici=25, do=44, zaver=None),
    dict(klic='zugzwang', nazev='Nesmrtelná partie nevýhody tahu · Kodaň 1923',
         uvod='Historická partie dne. Kodaň, rok tisíc devět set dvacet tři. Aron Nimcovič černými proti Friedrichu Sämischovi. Bílý nakonec nemá žádný dobrý tah.',
         tahy='d4 Nf6 c4 e6 Nf3 b6 g3 Bb7 Bg2 Be7 Nc3 O-O O-O d5 Ne5 c6 cxd5 cxd5 Bf4 a6 Rc1 b5 Qb3 Nc6 Nxc6 Bxc6 h3 Qd7 Kh2 Nh5 Bd2 f5 Qd1 b4 Nb1 Bb5 Rg1 Bd6 e4 fxe4 Qxh5 Rxf2 Qg5 Raf8 Kh1 R8f5 Qe3 Bd3 Rce1 h6', od=42, rozhodujici=49, do=50, zaver='Bílý je v nevýhodě tahu a vzdal se.'),
]


def partie_dne(den=None):
    den = den or dt.date.today()
    return PARTIE[den.timetuple().tm_yday % len(PARTIE)]
