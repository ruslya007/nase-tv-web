"""2.62: všechny historické partie jsou platné, končí matem a mají název, rozhodující tah i správné indexy vět."""
import sys
for _p in (sys.stdout, sys.stderr):
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")
import sys,datetime as dt
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parent))
import data_dnes,rezie222,sachy_historie as h
for i in range(len(h.PARTIE)):
 d=dt.date(2026,1,1)+dt.timedelta(days=next(x for x in range(1,60) if x%len(h.PARTIE)==i)-1)
 assert h.partie_dne(d)['klic']==h.PARTIE[i]['klic']
 z=data_dnes.historie(d);v=rezie222.vety(z)
 assert z['sachy']['nazev'] and z['src']=='FreeCZTV' and 'lichess' not in z['voiceover'].lower()
 assert v[z['sachy']['pozor']].startswith('A teď pozor')
 for sn in z['sachy']['snimky'][1:]:assert v[sn['veta']].startswith(('Bílý','Černý')),(sn,v[sn['veta']])
 p=h.PARTIE[i]
 assert p['od']<=p['rozhodujici']<(p.get('do') or 999),p['klic']
 assert any(sn['popis']=='Rozhodující tah' for sn in z['sachy']['snimky']),p['klic']
 assert z['sachy']['snimky'][-1]['tah'].endswith('#') or p.get('zaver'),p['klic']
 assert len(z['sachy']['snimky'])<=22,(p['klic'],'příliš dlouhá ukázka')
print('test_historie262 OK',len(h.PARTIE),'partií')
