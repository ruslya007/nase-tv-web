"""FreeCZTV – korpus vět pro nahrávání vlastních hlasů.

  python korpus.py            doplní korpus.txt (stávající věty a jejich čísla zůstávají – nahrávky platí dál)
  python korpus.py --bez-webu jen vlastní věty (pořady Naše TV), bez stažení zpráv

Zdroje: (1) vlastní šablony pořadů Naše TV – počasí, šachy, čísla, data, pozdravy; (2) zprávy z freecztv.online
(seznam vysílání) rozdělené na věty. Věty se jen čtou pro trénink, nikam se nezveřejňují.
Filtry: 4–22 slov, bez číslic a zkratek, bez uvozovek a závorek, bez duplicit. Cíl: TARGET vět.
"""
import json, re, sys, random, unicodedata, urllib.request
from pathlib import Path
for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")

R = Path(__file__).resolve().parent
OUT = R / "korpus.txt"
TARGET = 1500
SEED = 2026
WEB = "https://freecztv.online/api/vysilani.php?a=seznam"

MESTA = ["Liberci", "Praze", "Brně", "Ostravě", "Plzni", "Olomouci", "Českých Budějovicích", "Hradci Králové", "Ústí nad Labem",
         "Pardubicích", "Zlíně", "Jihlavě", "Karlových Varech", "Jablonci nad Nisou", "Turnově", "Frýdlantu", "Děčíně", "Trutnově"]
POCASI = ["bude polojasno a místy přeháňky", "očekáváme sněžení a náledí na silnicích", "bude slunečno a velmi teplo",
          "přijde déšť a silný vítr", "ráno bude mlha, odpoledne se vyjasní", "hrozí bouřky s kroupami", "bude zataženo a chladno",
          "na horách napadne až dvacet centimetrů sněhu", "teploty klesnou pod bod mrazu", "bude převážně jasno a beze srážek"]
CISLA = ["jedna", "dva", "tři", "čtyři", "pět", "šest", "sedm", "osm", "devět", "deset", "jedenáct", "dvanáct", "patnáct",
         "dvacet", "třicet", "čtyřicet", "padesát", "sto", "dvě stě", "tisíc"]
DNY = ["pondělí", "úterý", "středu", "čtvrtek", "pátek", "sobotu", "neděli"]
MESICE = ["ledna", "února", "března", "dubna", "května", "června", "července", "srpna", "září", "října", "listopadu", "prosince"]
RADOVE = ["prvního", "druhého", "třetího", "pátého", "desátého", "patnáctého", "dvacátého", "třicátého"]
FIGURY = [("pěšcem", "pěšce"), ("jezdcem", "jezdce"), ("střelcem", "střelce"), ("věží", "věž"), ("dámou", "dámu"), ("králem", "krále")]
SLOUPCE = ["á", "bé", "cé", "dé", "é", "ef", "gé", "há"]
RADY = ["jedna", "dva", "tři", "čtyři", "pět", "šest", "sedm", "osm"]
ZAHAJENI = ["Sicilská obrana", "Španělská hra", "Italská hra", "Dámský gambit", "Francouzská obrana", "Caro-Kannova obrana",
            "Královská indická obrana", "Anglická hra", "Skotská hra", "Holandská obrana", "Slovanská obrana", "Londýnský systém"]
PEVNE = [
    "Dobrý večer, vítejte u zpráv Naše TV.", "Hezký den, právě začíná šachová úloha dne.", "To je pro dnešek vše, děkujeme za pozornost.",
    "A teď pozor, přichází rozhodující tah!", "Zkuste to nejdřív sami, řešení přijde za chvíli.", "Na tahu je bílý a dá mat ve dvou tazích.",
    "Na tahu je černý a najde nejlepší pokračování.", "Tohle je krásná ukázka dušeného matu.", "Výborně, to byl správný tah.",
    "Vidlička jezdcem napadá krále i dámu zároveň.", "Vazba znamená, že figura nesmí ustoupit.", "Oběť dámy vede k nevyhnutelnému matu.",
    "Koncovka věže proti věži je velmi častá.", "Bílý rošuje na královské křídlo.", "Černý brání pěšce na é pět.",
    "Řeřicha, žížala, ďábel, čtvrť, kůň, ťukání, ňouma, dědeček.", "Příliš žluťoučký kůň úpěl ďábelské ódy.",
    "Chrochtající prasátko ochutnalo chřest a chřipka odešla.", "Džbán s džemem stál na dřevěné poličce.",
    "Ještě že jsme šli šestou cestou přes široký most.", "Zítra bude čtvrtek a pozítří pátek.",
    "Meteorologové varují před silným větrem na horách.", "Řidiči by měli počítat s kolonami na dálnici.",
    "Divadlo uvede premiéru nové komedie v sobotu večer.", "Koncert filharmonie začne přesně v osm hodin.",
    "Pacienti se mohou objednat i telefonicky.", "Hasiči zasahovali u požáru rodinného domu.",
    "Ekonomové očekávají mírný pokles inflace.", "Studenti se připravují na maturitní zkoušky.",
]


def plain(s):
    return unicodedata.normalize("NFKD", s.lower()).encode("ascii", "ignore").decode()


def V(den):
    return ("Ve " if den in ("středu", "čtvrtek") else "V ") + den


def vlastni(rng):
    v = list(PEVNE)
    for m in MESTA:
        for p in POCASI:
            v.append(f"Zítra v {m} {p}.")
    for d in DNY:
        for c in CISLA[:12]:
            v.append(f"{V(d)} vystoupí teploty až na {c} stupňů.")
            v.append(f"{V(d)} ráno bude kolem mínus {c} stupňů.")
    for r_ in RADOVE:
        for mes in MESICE:
            v.append(f"Akce se koná {r_} {mes}.")
    for i in range(320):
        f1, _ = rng.choice(FIGURY); s, r_ = rng.choice(SLOUPCE), rng.choice(RADY)
        strana = rng.choice(["Bílý", "Černý"])
        v.append(rng.choice([f"{strana} táhne {f1} na {s} {r_}.", f"{strana} bere {f1} na {s} {r_}, šach.",
                             f"{strana} táhne {f1} na {s} {r_}, mat."]))
    for z in ZAHAJENI:
        v.append(f"Dnes si ukážeme zahájení {z}.")
        v.append(f"Partie začala jako {z} a brzy se zostřila.")
    for c in CISLA:
        v.append(f"Cena vzrostla o {c} procent.")
    return v


def z_webu():
    try:
        with urllib.request.urlopen(urllib.request.Request(WEB, headers={"User-Agent": "FreeCZTV-korpus"}), timeout=20) as f:
            d = json.loads(f.read().decode("utf-8"))
    except (OSError, ValueError) as e:
        print("Web nedostupný, jen vlastní věty:", e); return []
    it = d.get("items") or d
    out = []
    for x in it if isinstance(it, list) else []:
        t = (x.get("text") or "") if isinstance(x, dict) else ""
        out += re.split(r"(?<=[.!?])\s+", t)
    return out


def vhodna(s):
    s = " ".join(s.split())
    n = len(s.split())
    if not 4 <= n <= 22 or re.search(r"[0-9\"„“”'()\[\]/%&@#*_|<>]", s): return None
    if re.search(r"\b[A-ZÁČĎÉĚÍŇÓŘŠŤÚŮÝŽ]{2,}\b", s): return None          # zkratky (ČT, EU, NATO…) – špatná výslovnost
    if re.search(r"\b\w{1,3}\.\s\S", s): return None                       # zkratka uprostřed věty (tzv., např.)
    if not s[0].isupper() or s[-1] not in ".!?": return None
    return s


def main():
    rng = random.Random(SEED)
    stare = {}
    if OUT.is_file():
        for r_ in OUT.read_text(encoding="utf-8").splitlines():
            if "|" in r_: i, t = r_.split("|", 1); stare[i] = t
    znam = {plain(t) for t in stare.values()}
    kandidati = vlastni(rng) + ([] if "--bez-webu" in sys.argv else z_webu())
    nove = []
    for s in kandidati:
        s = vhodna(s)
        if s and plain(s) not in znam:
            znam.add(plain(s)); nove.append(s)
    rng.shuffle(nove)                     # promíchat: pestré pořadí při nahrávání
    cislo = max([int(i[1:]) for i in stare if re.fullmatch(r"v\d{5}", i)] + [0])
    radky = [f"{i}|{t}" for i, t in stare.items()]
    for s in nove[:max(0, TARGET - len(stare))]:
        cislo += 1; radky.append(f"v{cislo:05d}|{s}")
    OUT.write_text("\n".join(radky) + "\n", encoding="utf-8")
    txt = plain(" ".join(r_.split("|", 1)[1] for r_ in radky))
    print(f"Korpus: {len(radky)} vět (nových {len(radky) - len(stare)}), cíl {TARGET}.")
    if len(radky) < TARGET:
        print("Méně než cíl – spusťte znovu za pár dní (přibudou nové zprávy), nahrávat lze hned.")
    chybi = [h for h in ("ř", "ů", "ď", "ť", "ň", "ch", "dž", "ě") if h not in " ".join(r_ for r_ in radky)]
    if chybi: print("Pozor, chybí hlásky:", chybi)


if __name__ == "__main__":
    main()
