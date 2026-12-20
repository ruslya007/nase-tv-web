"""2.54: přísná tematická pozadí – žádná vlajka/hrad, správné téma, neutrální studio bez shody."""
import sys
for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")
import sys,json
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parent))
from obraz28 import tema,PRAVIDLA,zakazany,varianty
P=[("na jestedu napadl snih a hrozi naledi",'pocasi','snih'),("divadlo f. x. saldy uvede premieru hry",'kultura','divadlo'),
   ("na d1 u brna stoji kolona kamionu",'domaci','doprava'),("prsi a hladiny rek stoupaji, hrozi povodne",'pocasi','dest'),
   ("koncert ceske filharmonie",'kultura','koncert'),("pardubice v dramatu skolily slavii",'domaci',None),
   ("ceska ai pomuze lekarum v nemocnici",'zdravi','zdravi'),("hokejiste liberce vyhrali v extralize",'sport',None),
   ("starosta otevrel novou knihovnu",'domaci',None),("izraelske utoky v gaze",'zahranici','svet')]
for text,cat,ok in P:
 t=tema(text,cat);got=t and t['id']
 assert got==ok,(text,got,ok)
for t in PRAVIDLA['temata']:
 assert not t.get('obrazek') or not zakazany(t['obrazek']),t['id']
 assert all(not zakazany(str(p.relative_to(p.parents[1] if 'temata' in p.parts else p.parent))) for p in varianty(t,'0'*16))
assert zakazany('domaci.jpg') and zakazany('regiony/CZ.jpg') and not zakazany('kultura.jpg')
neg=PRAVIDLA['sdxl']['negativni']
for w in ('flag','castle','text','logo','people'):assert w in neg,w
print('test_temata254 OK',len(P),'případů')
