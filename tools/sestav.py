#!/usr/bin/env python3
"""Sestavení webu Naše TV ze zdrojů v src/ (čitelný kód) do nasazovaných souborů.
src/index.html          -> index.html          (vložené <script> se minifikují)
src/studio/index.php    -> studio/index.php
src/panel/index.html    -> panel/index.html   (panel výstrah; mapu vytváří tools/mapa.py)
src/kanaly/index.html   -> kanaly/index.html  (oficiální živé kanály)
src/senior/             -> senior/index.html, assets/senior.js
src/assets/svgplayer.js -> assets/svgplayer.js (+ ?v=otisk do obou stránek)
Použití: python3 tools/sestav.py   (potřebuje Node: npm i terser v adresáři tools/ nebo globálně)
Volba --zdroj vytvoří src/ zpětně z nasazených souborů (formátování přes prettier)."""
import json,re,sys,os,subprocess,hashlib,pathlib
R=pathlib.Path(__file__).resolve().parent.parent
BIN=pathlib.Path(os.environ.get('NTV_NODE_BIN',R/'tools/node_modules/.bin'))
def tool(n):
    p=BIN/n
    return str(p) if p.exists() else n
SCRIPT=re.compile(r'(<script(?![^>]*\bsrc=)[^>]*>)(.*?)(</script>)',re.S)
def run(cmd,data):
    r=subprocess.run(cmd,input=data.encode(),capture_output=True)
    if r.returncode:sys.exit('Chyba: '+' '.join(cmd[:1])+'\n'+r.stderr.decode()[-2000:])
    return r.stdout.decode()
def pretty(js):return run([tool('prettier'),'--parser','babel','--print-width','110'],js)
def mini(js):return run([tool('terser'),'-c','-m'],js).rstrip(';\n')+';' if js.strip() else js
def each_script(html,fn):
    return SCRIPT.sub(lambda m:m[1]+(fn(m[2]) if m[2].strip() else m[2])+m[3],html)
PAGES=['index.html','studio/index.php','panel/index.html','senior/index.html','kanaly/index.html']
def zdroj():
    for p in PAGES:
        s=(R/p).read_text(encoding='utf-8');o=R/'src'/p;o.parent.mkdir(parents=True,exist_ok=True)
        o.write_text(each_script(s,lambda js:'\n'+pretty(js)),encoding='utf-8');print('src/'+p)
    o=R/'src/assets/svgplayer.js';o.parent.mkdir(parents=True,exist_ok=True)
    o.write_text(pretty((R/'assets/svgplayer.js').read_text(encoding='utf-8')),encoding='utf-8');print('src/assets/svgplayer.js')
# co má v pořadu V tento den přednost (kladné) a co ustoupí (záporné); nejvyšší nalezená kladná váha + součet záporných
VAHY=[(4,r'penicilin|inzulin|vakcín|očkov|televiz|rozhlas|kosm|vesmír|družic|sond[ayu]\b|orbit|na Měsíc|batyskaf|Mariansk|\bgen|DNA|\beur[oa]\b|bitcoin|internet|počítač|Nobelov|objev|vynál|vynalez|tranzistor|transplant|rozlušti|astronaut|kosmonaut|sametov|kníže Václav|vznikla? .*Českosloven|Titanik'),
 (4,r'básní|spisovatel|dramatik|romanopis|pohádk|povídk|prozaik|autor|vyšel|vyšla|vyšlo|knih|román'),
 (3,r'vědec|fyzi[kč]|chemi[kč]|matemati|přírodověd|biolog|botani|astronom|lékař|chirurg|vědkyn|badatel|skladatel|malíř|sochař|architekt|režis|filozof|film|opera|oper[uy]\b|premiér[ua]|symfoni|divadl|muze|galeri'),
 (3,r'olymp|mistr|vyhrál|zvítězil|vítěz|rekord|hokej|fotbal|tenis|Čáslavsk|Zátop'),
 (2,r'poprvé|první|otevřen|otevřel|zahájen|samostat|svobod|Evropsk|slavnost|korunov|oslav|vznikl|založ|\bskončil|raket|pokus|koled|Vánoc|se narodil|se \S+ \S* ?narodil')]
UBER=[(-4,r'poprav|vražd|zavražd|atentát|masakr|zahynul|teror|genocid|koncentrač|vyhlazo|popraven|upálen'),(-3,r'válk|válc|bitv|bombard|útok|zaútoč|okup|invaz|vojsk|armád|kapitul|obléh|dobyl'),
 (-3,r'zemětřes|havar|havár|zřítil|potopil|ztroskot|katastrof|tragéd'),(-1,r'\bzemřel'),(-2,r'americk|amerik|Spojených stát|New York|Kaliforn|Texas|Chicag|Washington')]
def vaha(t):
    if re.search(r'kníže Václav|sametov|Českosloven\w+ (republik|stát)',t):return 4   # státní svátky
    k=max([v for v,r in VAHY if re.search(r,t,re.I)] or [0]);z=[v for v,r in UBER if re.search(r,t,re.I)]
    if k==4 and z==[-2]:z=[]   # velký objev nebo knížka má místo, i když je z Ameriky
    return max(-4,min(4,k+sum(z)))
def vyroci():
    """lib/vyroci.txt -> assets/vyroci.js; hlídá datum, tvar věty, zdvojení a že každý den v roce něco má"""
    D={};chyby=[]
    for n,l in enumerate((R/'lib/vyroci.txt').read_text(encoding='utf-8').split('\n'),1):
        if not l.strip() or l[0]=='#':continue
        p=l.split('|')
        if len(p)!=4 or not re.fullmatch(r'\d{4}',p[0]) or not re.fullmatch(r'\d{1,4}',p[1]):chyby.append(f'řádek {n}: tvar');continue
        m,d=int(p[0][:2]),int(p[0][2:])
        if not(1<=m<=12 and 1<=d<=[31,29,31,30,31,30,31,31,30,31,30,31][m-1]):chyby.append(f'řádek {n}: datum')
        if (m,d)==(2,29) and int(p[1])>1582 and not(int(p[1])%4==0 and (int(p[1])%100 or int(p[1])%400==0)):chyby.append(f'řádek {n}: nepřestupný rok')
        if not re.match(r'[a-zá-ž]',p[2]) or p[2][-1]!='.' or re.match(r'(?!se |si )\S+ (se|si) ',p[2]):chyby.append(f'řádek {n}: věta')
        k=f'{m:02}-{d:02}';D.setdefault(k,[])
        if any(x[0]==int(p[1]) and x[1][:25]==p[2][:25] for x in D[k]):chyby.append(f'řádek {n}: dvakrát')
        D[k].append([int(p[1]),p[2],1 if p[3]=='k' else 0,vaha(p[2])])
    if len(D)!=366:chyby.append(f'dnů {len(D)} místo 366')
    if min(len(x) for x in D.values())<2:chyby.append('některý den má méně než dvě události')
    if chyby:sys.exit('Chyba v lib/vyroci.txt: '+'; '.join(chyby[:12]))
    js='window.VYROCI='+json.dumps({k:sorted(D[k]) for k in sorted(D)},ensure_ascii=False,separators=(',',':'))+';'
    (R/'assets/vyroci.js').write_text(js,encoding='utf-8');v=hashlib.md5(js.encode()).hexdigest()[:8]
    print('assets/vyroci.js',len(js.encode()),'B,',sum(map(len,D.values())),'událostí, v='+v);return v
def souvislosti():
    """src/souvislosti.txt + src/assets/souvislosti.js -> assets/souvislosti.js; hlídá délku textů, podklady a zdvojení"""
    D=[];chyby=[];vid=set()
    for n,l in enumerate((R/'src/souvislosti.txt').read_text(encoding='utf-8').split('\n'),1):
        if not l.strip() or l[0]=='#':continue
        if l[:2]=='= ':
            k,p,r=[x.strip() for x in l[2:].split(' | ',2)]
            velka=re.findall(r'\(\?-i:([^)]*)\)((?:\(\?![^)]*\))?)',r)   # zkratky psané jen velkými písmeny zvlášť
            r=re.sub(r'\|?\(\?-i:[^)]*\)(?:\(\?![^)]*\))?\|?','|',r).strip('|')
            if not all((R/f'assets/podklady/{p}-{i}.webp').exists() for i in(1,2)):chyby.append(f'řádek {n}: chybí podklad {p}')
            D.append([k,p,r,'|'.join(a+b for a,b in velka),[]]);continue
        t=l.strip()
        if not D:chyby.append(f'řádek {n}: text bez tématu');continue
        if not(170<=len(t)<=420):chyby.append(f'řádek {n}: délka {len(t)}')
        if t[-1]!='.' or not t[0].isupper():chyby.append(f'řádek {n}: věta')
        if re.search(r'\w\.(?:cz|sk|eu|com|net|org)\b|https?:',t):chyby.append(f'řádek {n}: název webu nesmí znít')
        if t in vid:chyby.append(f'řádek {n}: dvakrát')
        vid.add(t);D[-1][4].append(t)
    chyby+=[f'{d[0]}: bez textu' for d in D if not d[4]]
    if D[-1][0]!='obecne' or len({d[0] for d in D})!=len(D):chyby.append('poslední musí být obecne a klíče jedinečné')
    if chyby:sys.exit('Chyba v src/souvislosti.txt: '+'; '.join(chyby[:14]))
    js=mini((R/'src/assets/souvislosti.js').read_text(encoding='utf-8').replace('__SOUVISLOSTI__',json.dumps(D,ensure_ascii=False)))
    (R/'assets/souvislosti.js').write_text(js,encoding='utf-8');print('assets/souvislosti.js',len(js.encode()),'B,',len(D),'témat,',len(vid),'textů');return hashlib.md5(js.encode()).hexdigest()[:8]
def porady():
    """src/porady.txt -> assets/porady.js; hlídá hlavičky, moderátory, délku replik a délku pořadu"""
    lide={m['id'] for m in json.loads((R/'assets/moderatori.json').read_text(encoding='utf-8'))['moderatori']}
    D=[];chyby=[]
    for n,l in enumerate((R/'src/porady.txt').read_text(encoding='utf-8').split('\n'),1):
        l=l.strip()
        if not l or l.startswith('#'):continue
        if l.startswith('= '):
            x=[c.strip() for c in l[2:].split('|')]
            if len(x)!=7 or x[2] not in lide or x[3] not in lide or any(d['k']==x[0] for d in D):chyby.append(f'řádek {n}: hlavička');continue
            D.append({'k':x[0],'n':x[1],'cast':[x[2],x[3]],'stitek':x[4],'d':x[5],'src':x[6],'radky':[]});continue
        m=re.fullmatch(r'([12]): (.+)',l);z=re.fullmatch(r'pauza (\d+)',l)
        if D and m and len(m[2])<=320:D[-1]['radky'].append({'who':int(m[1])-1,'text':m[2]})
        elif D and z and D[-1]['radky'] and 3<=int(z[1])<=30:D[-1]['radky'][-1]['pauza']=int(z[1])
        else:chyby.append(f'řádek {n}: replika')
    chyby+=[f'pořad {d["k"]}: krátký' for d in D if sum(len(r['text']) for r in d['radky'])<1500]
    if chyby:sys.exit('Chyba v src/porady.txt: '+'; '.join(chyby[:12]))
    js='/* Dlouhé pořady, vytváří tools/sestav.py ze src/porady.txt */\nwindow.NTV_PORADY='+json.dumps(D,ensure_ascii=False,separators=(',',':'))+';'
    (R/'assets/porady.js').write_text(js,encoding='utf-8');print('assets/porady.js',len(js.encode()),'B,',len(D),'pořadů');return hashlib.md5(js.encode()).hexdigest()[:8]
def silvestr():
    """src/silvestr.txt + src/assets/silvestr.js -> assets/silvestr.js; hlídá moderátory, podklady, délku textů a neznějící názvy webů"""
    lide={p.stem.replace('-cut','') for p in (R/'assets/foto').glob('*-cut.webp')};D=[];chyby=[]
    for n,l in enumerate((R/'src/silvestr.txt').read_text(encoding='utf-8').split('\n'),1):
        if not l.strip() or l[0]=='#':continue
        x=[y.strip() for y in (l[2:] if l[:2]=='= ' else l).split(' | ')]
        if l[:2]=='= ':
            if len(x)!=6 or x[2] not in lide or not re.fullmatch(r'(oba|silvestr|novyrok)( \d{4})?|\d{4}',x[4]):chyby.append(f'řádek {n}: pořad');continue
            D.append({'k':x[0],'n':x[1],'host':x[2],'pod':x[3],'kdy':x[4],'d':x[5],'radky':[]});pod=x[3]
        else:
            if not D or not 3<=len(x)<=5 or x[0] not in lide:chyby.append(f'řádek {n}: tvar');continue
            if not 110<=len(x[2])<=420 or x[2][-1] not in '.?!':chyby.append(f'řádek {n}: délka {len(x[2])}')
            if re.search(r'\w\.(?:cz|sk|eu|com|net|org)\b|https?:',x[2]):chyby.append(f'řádek {n}: název webu nesmí znít')
            pod=x[3] if len(x)>3 else ''
            D[-1]['radky'].append(x[:3]+([pod] if len(x)>3 else [])+([int(x[4])] if len(x)>4 else []))
        if pod and not (R/f'assets/podklady/{pod}-1.webp').exists():chyby.append(f'řádek {n}: chybí podklad {pod}')
    if len({d['k'] for d in D})!=len(D) or not all(d['radky'] for d in D):chyby.append('klíče musí být jedinečné a každý pořad mít text')
    if chyby:sys.exit('Chyba v src/silvestr.txt: '+'; '.join(chyby[:14]))
    js=mini((R/'src/assets/silvestr.js').read_text(encoding='utf-8').replace('__SILVESTR__',json.dumps(D,ensure_ascii=False)))
    (R/'assets/silvestr.js').write_text(js,encoding='utf-8');print('assets/silvestr.js',len(js.encode()),'B,',len(D),'pořadů');return hashlib.md5(js.encode()).hexdigest()[:8]
POLI={'prislovi':2,'hadanka':2,'nepatri':2,'skupina':2,'protiklad':2,'pisnicka':2,'vzpominka':1,'pohyb':3,'pranostika':3}
def senior():
    """src/senior/obsah.txt + jmena.json -> assets/senior.js; hlídá počet polí, zdvojení a úplnost"""
    O={k:[] for k in POLI};k='';chyby=[]
    for n,l in enumerate((R/'src/senior/obsah.txt').read_text(encoding='utf-8').split('\n'),1):
        if not l.strip() or l[0]=='#':continue
        m=re.match(r'\[(\w+)\]',l)
        if m:k=m[1];continue
        p=[x.strip() for x in l.split('|')]
        if len(p)!=POLI.get(k,0) or not all(p):chyby.append(f'řádek {n}: pole');continue
        if p in O[k]:chyby.append(f'řádek {n}: dvakrát')
        if k=='nepatri' and len(p[0].split(', '))!=4 or k=='skupina' and len(p[1].split(', '))!=5:chyby.append(f'řádek {n}: počet slov')
        O[k].append(p[0] if POLI[k]==1 else p)
    if {int(x[0]) for x in O['pranostika']}!=set(range(1,13)):chyby.append('pranostika chybí pro některý měsíc')
    if chyby:sys.exit('Chyba v src/senior/obsah.txt: '+'; '.join(chyby[:12]))
    J=json.loads((R/'src/senior/jmena.json').read_text(encoding='utf-8'))
    js='/* Obsah Senior TV, vytváří tools/sestav.py. Jmeniny: '+J['zdroj']+' */\nwindow.NTV_SENIOR='+json.dumps({**O,'jmena':J['jmena']},ensure_ascii=False,separators=(',',':'))+';'
    (R/'assets/senior.js').write_text(js,encoding='utf-8');print('assets/senior.js',len(js.encode()),'B,',sum(map(len,O.values())),'položek');return hashlib.md5(js.encode()).hexdigest()[:8]
def sestav():
    se=senior()
    vy=vyroci()
    so=souvislosti()
    si=silvestr()
    po=porady()
    M=json.loads((R/'assets/moderatori.json').read_text(encoding='utf-8'))['moderatori']
    for s in('specialni-projekty','dovolena','propusteni'):   # neaktivní: stav určuje složka
        for f in sorted((R/'assets/moderatori/neaktivni'/s).glob('*.json')):M.append({**json.loads(f.read_text(encoding='utf-8')),'stav':s})
    mod=json.dumps(M,ensure_ascii=False)
    sp=mini((R/'src/assets/svgplayer.js').read_text(encoding='utf-8').replace('__MODERATORI__',mod))
    (R/'assets/svgplayer.js').write_text(sp,encoding='utf-8');hv=hashlib.md5(sp.encode()).hexdigest()[:8]
    pj=mini((R/'src/assets/pas.js').read_text(encoding='utf-8'));(R/'assets/pas.js').write_text(pj,encoding='utf-8');pa=hashlib.md5(pj.encode()).hexdigest()[:8];print('assets/pas.js',len(pj.encode()),'B')
    ok=mini((R/'src/assets/okno.js').read_text(encoding='utf-8'));(R/'assets/okno.js').write_text(ok,encoding='utf-8');ov=hashlib.md5(ok.encode()).hexdigest()[:8];print('assets/okno.js',len(ok.encode()),'B')
    for p in PAGES:
        s=each_script((R/'src'/p).read_text(encoding='utf-8'),mini)
        s=re.sub(r'svgplayer\.js\?v=[0-9a-f]+','svgplayer.js?v='+hv,s);s=re.sub(r'vyroci\.js\?v=[0-9a-f]+','vyroci.js?v='+vy,s)
        s=re.sub(r'studio3d\.js\?v=[0-9a-f]+','studio3d.js?v='+hashlib.md5((R/'assets/studio3d.js').read_bytes()).hexdigest()[:8],s)
        s=re.sub(r'souvislosti\.js\?v=[0-9a-f]+','souvislosti.js?v='+so,s)
        s=re.sub(r'pas\.js\?v=[0-9a-f]+','pas.js?v='+pa,s)
        s=re.sub(r'okno\.js\?v=[0-9a-f]+','okno.js?v='+ov,s)
        s=re.sub(r'porady\.js\?v=[0-9a-f]+','porady.js?v='+po,s)
        s=re.sub(r'silvestr\.js\?v=[0-9a-f]+','silvestr.js?v='+si,s)
        s=re.sub(r'senior\.js\?v=[0-9a-f]+','senior.js?v='+se,s)
        s=re.sub(r'mapa\.js\?v=[0-9a-f]+','mapa.js?v='+hashlib.md5((R/'assets/mapa.js').read_bytes()).hexdigest()[:8],s)
        (R/p).parent.mkdir(exist_ok=True);(R/p).write_text(s,encoding='utf-8');print(p,len(s.encode()),'B')
    print('assets/svgplayer.js',len(sp.encode()),'B, v='+hv)
if __name__=='__main__':zdroj() if '--zdroj' in sys.argv else sestav()
