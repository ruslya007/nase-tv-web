"""Skutečná data pro pořady FreeCZTV (2.10): předpověď počasí z Open-Meteo a šachová úloha dne z Lichess.
Stahuje se jen na tomto počítači při výrobě; na web se nic neposílá.
- Open-Meteo: data CC BY 4.0, uvádí se „Open-Meteo.com“ (https://open-meteo.com/en/license).
- Lichess: databáze úloh CC0; jména hráčů se nezobrazují ani nečtou.
Výsledkem jsou zprávy ve stejném formátu jako demo27.json (forecast, sachy). Text je strojově sestavený
z čísel a před zveřejněním ho musí člověk zkontrolovat."""
import json,hashlib,datetime as dt,urllib.request as u,urllib.parse as up
from pathlib import Path
UA={'User-Agent':'FreeCZTV-vyroba/2.10 (mistni vyroba poradu)'}
MISTA={'Liberec':(50.7671,15.0562),'Jablonec nad Nisou':(50.7243,15.1711),'Česká Lípa':(50.6856,14.5377),
       'Semily':(50.6020,15.3355),'Turnov':(50.5874,15.1569),'Frýdlant':(50.9214,15.0798),'Praha':(50.0755,14.4378)}

# --- čeština -----------------------------------------------------------------
_J=['nula','jedna','dva','tři','čtyři','pět','šest','sedm','osm','devět','deset','jedenáct','dvanáct','třináct',
    'čtrnáct','patnáct','šestnáct','sedmnáct','osmnáct','devatenáct']
_D={2:'dvacet',3:'třicet',4:'čtyřicet',5:'padesát'}
def slovy(n):
    n=int(n)
    if n<0:return 'minus '+slovy(-n)
    if n<20:return _J[n]
    if n<60:return _D[n//10]+('' if n%10==0 else ' '+_J[n%10])
    return str(n)
def stupne(t):
    t=round(t);a=abs(t)
    w='jeden' if a==1 else slovy(a)
    if t<0:w='minus '+w
    return w+' '+('stupeň' if a==1 else 'stupně' if 2<=a<=4 else 'stupňů')
# WMO kód: (krátký popis na obrazovku, věta „… bude …“)
WMO={0:('Jasno','jasno'),1:('Skoro jasno','skoro jasno'),2:('Polojasno','polojasno'),3:('Zataženo','zataženo'),
     45:('Mlha','mlha'),48:('Mlha, námraza','mlha s námrazou'),51:('Slabé mrholení','slabé mrholení'),
     53:('Mrholení','mrholení'),55:('Silné mrholení','silné mrholení'),56:('Mrznoucí mrholení','mrznoucí mrholení'),
     57:('Mrznoucí mrholení','mrznoucí mrholení'),61:('Slabý déšť','slabý déšť'),63:('Déšť','déšť'),65:('Silný déšť','silný déšť'),
     66:('Mrznoucí déšť','mrznoucí déšť'),67:('Mrznoucí déšť','silný mrznoucí déšť'),71:('Slabé sněžení','slabé sněžení'),
     73:('Sněžení','sněžení'),75:('Silné sněžení','silné sněžení'),77:('Sněhová zrna','sněhová zrna'),
     80:('Přeháňky','přeháňky'),81:('Přeháňky','vydatné přeháňky'),82:('Silné přeháňky','silné přeháňky'),
     85:('Sněhové přeháňky','sněhové přeháňky'),86:('Sněhové přeháňky','vydatné sněhové přeháňky'),
     95:('Bouřka','bouřka'),96:('Bouřka, kroupy','bouřka s kroupami'),99:('Bouřka, kroupy','silná bouřka s kroupami')}
def wmo(c):return WMO.get(int(c),('Proměnlivo','proměnlivo'))
def _id(*k):return hashlib.sha1('|'.join(map(str,k)).encode()).hexdigest()[:16]
def _get(url,timeout=25):
    with u.urlopen(u.Request(url,headers=UA),timeout=timeout) as f:return json.loads(f.read(5_000_000))

# --- počasí -----------------------------------------------------------------
def open_meteo(lat,lon):
    q=dict(latitude=lat,longitude=lon,hourly='temperature_2m,weather_code,precipitation_probability,wind_speed_10m',
           timezone='Europe/Prague',forecast_days=2)
    return _get('https://api.open-meteo.com/v1/forecast?'+up.urlencode(q))

def pocasi(misto='Liberec',data=None,ted=None,host='adela'):
    lat,lon=MISTA[misto]
    data=data or open_meteo(lat,lon)
    h=dict(data['hourly']);h.setdefault('weather_code',h.get('weathercode'));idx={t:i for i,t in enumerate(h['time'])}
    if not h['weather_code']:raise ValueError('Open-Meteo: chybí weather_code')
    ted=ted or dt.datetime.now()
    zitra=ted.date()+dt.timedelta(days=1)
    kandidati=[(ted.date(),h) for h in (7,13,19) if h>ted.hour and ted.hour<14]+[(zitra,h) for h in (7,13,19)]
    sloty=kandidati[:3]
    kdy='dnes' if sloty[0][0]==ted.date() else 'zítra'
    kdy4='dnešek' if kdy=='dnes' else 'zítra'
    jmena={7:'ráno',13:'odpoledne',19:'večer'}
    body=[]
    for d,hod in sloty:
        i=idx.get(f'{d.isoformat()}T{hod:02d}:00')
        if i is None:raise ValueError(f'Open-Meteo: chybí čas {d} {hod}:00')
        t=h['temperature_2m'][i];c=h['weather_code'][i]
        if t is None or c is None:raise ValueError('Open-Meteo: neúplná data')
        sl=jmena[hod] if (d==sloty[0][0]) else ('zítra '+jmena[hod] if kdy=='dnes' else jmena[hod])
        pp=h.get('precipitation_probability');vv=h.get('wind_speed_10m')
        body.append(dict(hod=hod,slovo=sl,t=round(t),kod=int(c),srazky=pp[i] if pp else None,vitr=vv[i] if vv else None))
    vety=[f'Předpověď počasí pro {misto_4p(misto)} na {kdy4}.']
    for b in body:
        v=f'{b["slovo"][0].upper()+b["slovo"][1:]} bude {wmo(b["kod"])[1]} a teploměr ukáže {stupne(b["t"])}'
        if b['srazky'] is not None and b['srazky']>=60 and b['kod']<51:v+=', se srážkami je třeba počítat'
        if b['vitr'] is not None and b['vitr']>=35:v+=', vítr až '+slovy(round(b['vitr']))+' kilometrů za hodinu'
        vety.append(v+'.')
    tep=[b['t'] for b in body];tt=lambda n:str(n).replace('-','−')
    rozsah=f'{tt(min(tep))} až {tt(max(tep))}\u00a0°C' if min(tep)!=max(tep) else f'{tt(tep[0])}\u00a0°C'
    titul=f'{misto}: {kdy} {rozsah}, {wmo(body[1]["kod"])[0].lower()}'
    text=f'Předpověď pro {misto_4p(misto)} na {kdy4}. '+' '.join(f'{b["slovo"][0].upper()+b["slovo"][1:]} {tt(b["t"])} °C, {wmo(b["kod"])[0].lower()}.' for b in body)
    zid=_id('pocasi',misto,sloty[0][0],*tep,*(b['kod'] for b in body))
    try:
        import pocasi_grafika
        pocasi_grafika.pozadi([b['kod'] for b in body],Path(__file__).resolve().parent/'media'/'grafika'/f'{zid}.jpg',zid)
        graf=f'grafika/{zid}.jpg'
    except Exception:graf=None   # bez grafiky se použije ilustrace rubriky
    return dict(id=zid,grafika=graf,host=host,c='pocasi',
                title=titul,misto=misto,text=text,voiceover=' '.join(vety),src=f'Open-Meteo.com (CC BY 4.0)  •  {misto}',data=True,
                forecast=[[f'{b["hod"]:02d}.00',b['t'],wmo(b['kod'])[0]] for b in body])
_2P={'Liberec':'Liberec','Praha':'Prahu','Česká Lípa':'Českou Lípu','Jablonec nad Nisou':'Jablonec nad Nisou',
     'Semily':'Semily','Turnov':'Turnov','Frýdlant':'Frýdlant'}
def misto_4p(m):return _2P.get(m,m)   # „pro Liberec, pro Prahu“ (4. pád)

# --- šachy ------------------------------------------------------------------
FIG={'K':'K','Q':'D','R':'V','B':'S','N':'J'}
FIG7={'K':'králem','Q':'dámou','R':'věží','B':'střelcem','N':'jezdcem'}
FIG4={'Q':'dámu','R':'věž','B':'střelce','N':'jezdce'}
SL={'a':'á','b':'bé','c':'cé','d':'dé','e':'é','f':'ef','g':'gé','h':'há'}
def cz_san(san):
    s=''.join(FIG.get(ch,ch) if (i==0 or san[i-1]=='=') else ch for i,ch in enumerate(san))
    return s.replace('O-O-O','0-0-0').replace('O-O','0-0')
def pole(sq):return SL[sq[0]]+' '+slovy(int(sq[1]))
def tah_slovy(board,mv):
    import chess
    strana='Bílý' if board.turn else 'Černý'
    san=board.san(mv);p=board.piece_at(mv.from_square).symbol().upper()
    if board.is_castling(mv):v=f'{strana} provede {"malou" if chess.square_file(mv.to_square)==6 else "velkou"} rošádu'
    else:
        kam=pole(chess.square_name(mv.to_square))
        kym=FIG7.get(p,'pěšcem')
        v=f'{strana} {"bere" if board.is_capture(mv) else "táhne"} {kym} na {kam}'
        if mv.promotion:v+=f' a promění pěšce v {FIG4[chess.piece_symbol(mv.promotion).upper()]}'
    if san.endswith('#'):v+=', mat'
    elif san.endswith('+'):v+=', šach'
    return v+'.'
def lichess_daily():return _get('https://lichess.org/api/puzzle/daily')
def _pozice_ulohy(pgn_tahy,ply,reseni):
    import chess
    # Lichess: pgn končí tahem, po kterém úloha začíná; pro jistotu ověřit i pozici o tah dřív
    for n in (len(pgn_tahy),ply+1,ply):
        b=chess.Board()
        try:
            for s in pgn_tahy[:n]:b.push_san(s)
            t=b.copy()
            for m in reseni:t.push_uci(m)
            return b
        except ValueError:continue
    raise ValueError('Lichess: řešení úlohy nesedí na pozici')
def sachy(data=None,host='tereza',max_tahu=6):
    import chess
    data=data or lichess_daily()
    pz=data['puzzle'];reseni=pz['solution'][:max_tahu]
    import re
    tahy=[t for t in data['game']['pgn'].split() if not re.fullmatch(r'\d+\.+|\d+\.\.\.|1-0|0-1|1/2-1/2|\*',t)]
    tahy=[re.sub(r'^\d+\.+','',t) for t in tahy]
    b=_pozice_ulohy(tahy,int(pz['initialPly']),reseni)
    na_tahu='bílý' if b.turn else 'černý'
    temata=set(pz.get('themes',[]))
    matv={'mateIn1':1,'mateIn2':2,'mateIn3':3,'mateIn4':4,'mateIn5':5}
    m=next((v for k,v in matv.items() if k in temata),None)
    cil=(f'dá mat {"jedním tahem" if m==1 else "ve "+{2:"dvou",3:"třech",4:"čtyřech",5:"pěti"}[m]+" tazích"}') if m else 'najde nejlepší pokračování'
    snimky=[dict(fen=b.board_fen(),tah='',popis=f'Na tahu je {na_tahu}',zvyraz=[],veta=1)]
    vety=['Šachová úloha dne.',f'Na tahu je {na_tahu} a {cil}.','Zkuste to nejdřív sami.']
    t=b.copy();pozor=None
    for k,uci in enumerate(reseni):
        mv=chess.Move.from_uci(uci)
        cislo=f'{t.fullmove_number}. ' if t.turn else f'{t.fullmove_number}. … '
        if k==0:   # 2.60: moderátor před rozhodujícím tahem upozorní (s úsměvem, zvýraznění v obraze)
            vety.append('A teď pozor, přichází rozhodující tah!');pozor=len(vety)-1
        san=t.san(mv);vety.append(tah_slovy(t,mv));t.push(mv)
        snimky.append(dict(fen=t.board_fen(),tah=cislo+cz_san(san),popis='Řešení' if k==0 else ('Mat' if san.endswith('#') else 'Pokračování'),
                           zvyraz=[uci[:2],uci[2:4]],veta=len(vety)-1))
    # 2.57: úlohy jsou volné dílo (CC0) – zdroj se v pořadu neuvádí; na obrazovce je vždy název pozice
    from sachy_nazvy import nazev_ulohy
    nazev=nazev_ulohy(tahy,pz.get('themes',[]))
    titul=f'Úloha dne: {na_tahu} {cil}'
    return dict(id=_id('sachy',pz['id']),host=host,c='sachy',title=titul[0].upper()+titul[1:],
                text=f'Šachová úloha dne. Na tahu je {na_tahu}. Řešení: '+', '.join(s['tah'] for s in snimky[1:])+'.',
                voiceover=' '.join(vety),src='FreeCZTV',data=True,
                sachy=dict(nazev=nazev,pozor=pozor,snimky=snimky,uloha=pz['id'],rating=pz.get('rating'),bily_dole=bool(b.turn)))

def ziskej(mista=('Liberec',),uloha=True,vzor=False,log=print):
    """Vrátí seznam zpráv. Chyba jednoho zdroje nezastaví ostatní."""
    out=[];V=Path(__file__).resolve().parent/'test'
    for m in mista:
        try:out.append(pocasi(m,data=json.loads((V/'open_meteo_vzor.json').read_text(encoding='utf8')) if vzor else None,
                              ted=dt.datetime(2026,12,19,17,0) if vzor else None))
        except Exception as e:log(f'Počasí {m}: {e}')
    if uloha:
        try:out.append(sachy(json.loads((V/'lichess_vzor.json').read_text(encoding='utf8')) if vzor else None))
        except Exception as e:log(f'Šachová úloha: {e}')
        try:out.append(historie(dt.date(2026,12,19) if vzor else None))   # 2.62: historická partie dne
        except Exception as e:log(f'Historická partie: {e}')
    return out


def historie(den=None,host='tereza'):
    """2.62: Historická partie dne – závěrečná kombinace slavné partie, název vždy na obrazovce, upozornění před rozhodujícím tahem."""
    import chess
    from sachy_historie import partie_dne
    p=partie_dne(den);tahy=p['tahy'].split()
    b=chess.Board()
    for san in tahy[:p['od']]:b.push_san(san)
    vety=[p['uvod'],f'Na tahu je {"bílý" if b.turn else "černý"}. Sledujte, jak partie skončila.']
    snimky=[dict(fen=b.board_fen(),tah='Sledujte závěr partie',popis='',zvyraz=[],veta=1)]
    pozor=None
    for k,san in enumerate(tahy[p['od']:p.get('do') or len(tahy)],p['od']):
        mv=b.parse_san(san)
        if k==p['rozhodujici']:vety.append('A teď pozor, přichází rozhodující tah!');pozor=len(vety)-1
        cislo=f'{b.fullmove_number}. ' if b.turn else f'{b.fullmove_number}. … '
        vety.append(tah_slovy(b,mv));uci=mv.uci();b.push(mv)
        snimky.append(dict(fen=b.board_fen(),tah=cislo+cz_san(san),popis='Mat' if san.endswith('#') else ('Rozhodující tah' if k==p['rozhodujici'] else ''),
                           zvyraz=[uci[:2],uci[2:4]],veta=len(vety)-1))
    if not p.get('do') and not b.is_checkmate() and not p.get('zaver'):raise ValueError('Historická partie nekončí matem ani nemá závěr: '+p['klic'])
    if p.get('zaver'):vety.append(p['zaver'])
    vety.append('Krásná ukázka šachového umění. Na shledanou u další partie.')
    # indexy vět přepočítat na věty tak, jak je dělí hlas (rezie222.vety – úvod má víc vět)
    import re
    poc=lambda i:len([v for v in re.split(r'(?<=[.!?])\s+',' '.join(vety[:i]).strip()) if v.strip() and re.search(r'\w',v)])
    for sn in snimky:sn['veta']=poc(sn['veta'])
    pozor=poc(pozor) if pozor is not None else None
    return dict(id=_id('historie',p['klic'],(den or dt.date.today()).isoformat()),host=host,c='sachy',porad='sachy',title='Historická partie: '+p['nazev'],
                text=p['uvod']+' Závěr: '+', '.join(s['tah'] for s in snimky[1:])+'.',voiceover=' '.join(vety),src='FreeCZTV',data=True,
                sachy=dict(nazev=p['nazev'],pozor=pozor,snimky=snimky,bily_dole=True))

if __name__=='__main__':
    import sys
    print(json.dumps(ziskej(vzor='--vzor' in sys.argv),ensure_ascii=False,indent=1))
