"""FreeCZTV 2.9 – pořadové šablony pro střih na GPU.
Stejná režie a grafika jako rezie28.py (souřadnice v ploše 1280 × 720), vrstvy se ale kreslí rovnou
ve výstupním rozlišení (ostřejší písmo) a místo FFmpeg střihu vznikne uloha29.json pro ntv-render.
Když je podkladem video (MP4), skončí kódem 3 a portal.py použije dosavadní CPU cestu (rezie28.py)."""
import json,re,subprocess as sp,unicodedata,wave,os
from pathlib import Path
from PIL import Image,ImageDraw,ImageFont
R=Path(__file__).resolve().parent
M=R/'media'
x=json.loads(Path('zprava.json').read_text(encoding='utf8'))
job=json.loads(Path('uloha25.json').read_text())
cuts=json.loads(Path('strih.json').read_text())
# 2.13: běžné zprávy – moderátorka do pasu (portrét do pasu, viz moderatorky/rozsir_portrety.py);
# detail obličeje jen u režírovaných pořadů (zprava.json "zaber": "detail")
DETAIL=x.get('zaber')=='detail'
from director221 import validate, direct, visible_intervals
ZABERY=validate(x.get('zabery_studia',[]))
# 2.53: moderátorka na 65 % výšky okna studia (přání majitele – velký obličej v televizi působí tíživě);
# pod a vedle postavy se doplní světlé pozadí portrétu. Start29.cmd nastavuje NTV_MERITKO výslovně.
MERITKO=float(os.getenv('NTV_MERITKO','0.75'))
if not 0.3<=MERITKO<=1.0:raise SystemExit('NTV_MERITKO musí být 0.3–1.0')
HORNI_OKRAJ=float(os.getenv('NTV_HORNI_OKRAJ','0'))
OUT_H=job['vyska'];OUT_W=round(OUT_H*8/9)*2;S=OUT_W/1280
with wave.open('hlas25.wav') as f: duration=f.getnframes()/f.getframerate()
if os.getenv('NTV_REZIE221')=='1': ZABERY=direct(x,duration)
POHYB_TELA=float(os.getenv('NTV_POHYB_TELA','0'))
def plain(s):return unicodedata.normalize('NFKD',s.lower()).encode('ascii','ignore').decode()
text=plain(x['title']+' '+x['text'])
names={'pocasi':'Počasí','sport':'Sport','sachy':'Šachy','ekonomika':'Ekonomika','kultura':'Kultura','domaci':'Domácí zprávy','zahranici':'Zahraničí','veda':'Věda','zdravi':'Zdraví','region':'Regiony','film':'Film','priroda':'Příroda','bezpecnost':'Bezpečnost','historie':'Historie','show':'Magazín'}
cat=plain(x.get('c',''))
if cat not in names:cat='domaci'
for k,regex in [('sachy','sachov|velmistr|sachy|rosada'),('pocasi','pocasi|predpoved teplot|meteorolog'),('sport','dakar|hokej|fotbal|super-g|biatlon|tenisov'),('kultura','divadl|operou|koncert'),('ekonomika','inflac|urokove sazby')]:
 if re.search(regex,text):cat=k;break
if re.search('slunovrat|rovnodennost',text):cat='veda'
if x.get('porad') in names:cat=x['porad']
assert re.fullmatch('[a-z0-9]{16}',x['id'])
from obraz28 import select
assets=select(x,text,cat)
custom=assets and assets[0]['kind']=='REDAKČNÍ PODKLAD'
bg=M/assets[0]['file'] if assets else None
astro=assets and assets[0]['kind']=='ARCHIV NASA'
forecast=x.get('forecast') if cat=='pocasi' else None
lesson=cat=='sachy' and x.get('moves')==['e2e4','e7e5','g1f3','b8c6']
uloha=(x.get('sachy') or {}).get('snimky') if cat=='sachy' else None
accent={'sachy':'#d9730d','pocasi':'#0e8f87','sport':'#d9532b','kultura':'#c13f7a'}.get(cat,'#2f6fd6')  # 2.12: světlá grafika
# 2.12 bílomodrá grafika: žádné tmavé plochy; tmavě modrý je jen text a černé figurky
navy='#1E2440';ink='#1E2440';muted='#4D5B7C';PANEL='#EEF4FB';BAR='#2F5FB3';BILA='#ffffff';BARTXT='#dce8fb'
def font(size,b):return ImageFont.truetype(str(R/('DejaVuSans-Bold.ttf' if b else 'DejaVuSans.ttf')),max(1,round(size*S)))
def label(z,s,n,color=ink,b=False,maxw=1180,anchor='lt'):
 s=' '.join(str(s).split());f=font(n,b)
 while f.getlength(s)/S>maxw and n>14:n-=1;f=font(n,b)
 while f.getlength(s)/S>maxw:s=s[:-2]+'…'
 d.text((z[0]*S,z[1]*S),s,font=f,fill=color,anchor=anchor)
def para(z,s,width,size,lines=3,bold=True):
 words=[w for w in re.sub(r'[ \t\r\n]+',' ',s).split(' ') if w];rows=[];f=font(size,bold)  # NBSP drží „1 °C“ pohromadě
 for w in words:
  if not rows or f.getlength(rows[-1]+' '+w)/S>width:rows.append(w)
  else:rows[-1]+=' '+w
 if len(rows)>lines and size>24:return para(z,s,width,size-2,lines,bold)
 for j,row in enumerate(rows[:lines]):label((z[0],z[1]+j*(size+9)),row+('…' if j==lines-1 and len(rows)>lines else ''),size,b=bold,maxw=width)
def box(a,b,c,e,color):d.rectangle((round(a*S),round(b*S),round((c+1)*S)-1,round((e+1)*S)-1),fill=color)
def poly(pts,color):d.polygon([(px*S,py*S) for px,py in pts],fill=color)
def board(count,cx,cy,side):
 files='abcdefgh';rows=['♜♞♝♛♚♝♞♜','♟'*8]+[' '*8]*4+['♙'*8,'♖♘♗♕♔♗♘♖']
 pieces={files[i]+str(8-j):p for j,row in enumerate(rows) for i,p in enumerate(row)}
 for move in x['moves'][:count]:pieces[move[2:]]=pieces[move[:2]];pieces[move[:2]]=' '
 for i in range(8):
  for j in range(8):
   xx,yy=cx+i*side,cy+j*side;key=files[i]+str(8-j)
   color=('#f4f7fb','#86a9d4')[(i+j)%2]
   if count and key in (move[:2],move[2:]):color='#f4bb66'
   box(xx,yy,xx+side-1,yy+side-1,color)
   p=pieces[key]
   if p!=' ':
    light=p in '♙♖♘♗♕♔'
    if light:p=chr(ord(p)+6)
    d.text(((xx+side/2)*S,(yy+side*.48)*S),p,font=font(int(side*.93),False),anchor='mm',fill='#ffffff' if light else navy,stroke_width=max(1,round(S)),stroke_fill=navy)
  label((cx+(i+.5)*side,cy+side*8+14),files[i],14,muted,anchor='mm')
  label((cx-14,cy+(i+.5)*side),8-i,14,muted,anchor='mm')
def board_fen(fen,cx,cy,side,zvyraz,bily_dole=True):
 # šachovnice z FEN (úloha dne); zvýrazněná pole posledního tahu, otočení podle strany na tahu
 g={'K':'♔','Q':'♕','R':'♖','B':'♗','N':'♘','P':'♙','k':'♚','q':'♛','r':'♜','b':'♝','n':'♞','p':'♟'}
 files='abcdefgh';pieces={}
 for j,row in enumerate(fen.split()[0].split('/')):
  i=0
  for ch in row:
   if ch.isdigit():i+=int(ch)
   else:pieces[files[i]+str(8-j)]=g[ch];i+=1
 for c in range(8):
  for r in range(8):
   fi,rk=(c,7-r) if bily_dole else (7-c,r)
   key=files[fi]+str(rk+1);xx,yy=cx+c*side,cy+r*side
   color='#f4bb66' if key in zvyraz else ('#f4f7fb','#86a9d4')[(c+r)%2]
   box(xx,yy,xx+side-1,yy+side-1,color)
   p=pieces.get(key)
   if p:
    light=p in '♙♖♘♗♕♔'
    if light:p=chr(ord(p)+6)
    d.text(((xx+side/2)*S,(yy+side*.48)*S),p,font=font(int(side*.93),False),anchor='mm',fill='#ffffff' if light else navy,stroke_width=max(1,round(S)),stroke_fill=navy)
  label((cx+(c+.5)*side,cy+side*8+14),files[c if bily_dole else 7-c],14,muted,anchor='mm')
  label((cx-14,cy+(c+.5)*side),(8-c) if bily_dole else (c+1),14,muted,anchor='mm')
facts=x.get('facts')
times=[0]
if astro and duration>5:
 times+=[duration*.21,duration*.54]
 if facts and len(cuts)>3:times.append(cuts[3])
elif facts and len(cuts)>=3:times+=[cuts[1],cuts[2]]
elif lesson and len(cuts)>=5: times+=[cuts[1],cuts[1]+1.7,cuts[2]+.35,cuts[4]+.35]
elif uloha:
 for k,sn in enumerate(uloha):
  tt=cuts[sn['veta']] if sn['veta']<len(cuts) else duration*(.15+.7*k/len(uloha))
  times.append(max(tt,times[-1]+.8))
elif forecast and len(cuts)>=4:times+=cuts[1:4]
elif duration>5:times+=[cuts[1] if len(cuts)>1 and cuts[1]<duration*.65 else duration*.34]
if len(assets)>1 and not astro and not lesson and not uloha and not forecast and not facts and duration>6:
 times=[0]+[duration*(.22+.60*k/len(assets)) for k in range(len(assets))]
if times[-1]<duration-3.1:times.append(duration-1.95)
print('Režie',cat,times,bg,flush=True)
plan=[]
# 2.11: dvě sady vrstev – export (lišta a patička v obraze) a čistý obraz pro web (lišty kreslí přehrávač)
# bezpečné zóny čistého obrazu v ploše 1280×720: nahoře 100 px (logo, rubrika, diváci), dole od 633 (ticker, zdroj)
for CISTY in (False,True) if os.getenv('NTV_CISTY','1')!='0' else (False,):
 LD=40 if CISTY else 0  # spodní titulek výš, nad ticker přehrávače
 for i,t in enumerate(times):
  im=Image.new('RGBA',(OUT_W,OUT_H));d=ImageDraw.Draw(im)
  studio=i==0 or (i==len(times)-1 and t>=duration-2.0)
  ai=min(max(i-1,0),len(assets)-1)
  asset=assets[ai] if assets else None
  shot=asset and not studio and not lesson and not uloha and not forecast and (not facts or i==1 or (astro and i==2))
  (None if CISTY else plan.append(dict(od=round(t,2),do=round(times[i+1] if i+1<len(times) else duration,2),typ='Studio' if studio else 'Obraz' if shot else 'Grafika',podklad=asset)))
  if studio:
   box(617,0,1279,719,(238,244,251,232 if bg else 255));box(615,0,618,719,accent)
   if facts:
    for j in range(14):
     left=646+j*48
     poly([(left,64),(left+26,64),(left-87,205),(left-113,205)],'#d3e3f6')
   if lesson:board(0 if i==0 else 4,800,102,39)
   if uloha:board_fen(uloha[0 if i==0 else -1]['fen'],800,102,39,[] if i==0 else uloha[-1]['zvyraz'],x['sachy'].get('bily_dole',True))
   label((674,455 if lesson or uloha else 244),names[cat].upper(),20,accent,True)
   para((672,494 if lesson or uloha else 294),x['title'],553,37 if lesson or uloha else 45,3)
  else:
   box(0,0,1279,719,(238,244,251,255 if not bg else 0 if shot else 215))
   if shot:
    if astro:
     box(0,61,611,658,PANEL)
     label((55,172),'ASTRONOMIE',22,accent,True)
     para((55,227),x['title'],505,46,5)
     label((55,536),'Země  /  Apollo 17' if asset['file'].endswith('earth.jpg') else 'Slunce  /  SDO',24,ink,True,510)
    else:
     box(0,507-LD,1279,658-LD,(255,255,255,232));para((52,534-LD),x['title'],1160,36)
   elif facts:
    for j in range(13):
     left=880+j*46
     poly([(left,62),(left+20,62),(left-345,656),(left-365,656)],'#dbe8f7')
    label((64,144),'RALLYE  /  DAKAR' if 'dakar' in text else names[cat].upper(),26,accent,True)
    para((60,221),x['title'],520,53,5)
    for j,(k,v) in enumerate(facts[:3]):
     y=154+j*145;col=accent if (i==1 and j==0 or i==2 and j>0) else muted
     box(657,y,663,y+91,col);label((685,y+2),k,19,col,True,510);label((683,y+41),v,43,ink,True,530)
   elif uloha:
    s=uloha[min(i,len(uloha))-1];bd=x['sachy'].get('bily_dole',True)
    board_fen(s['fen'],657,76,68,s['zvyraz'],bd)
    label((68,166),'ŠACHY  /  ÚLOHA DNE',22,accent,True)
    label((64,233),s['tah'] or 'Najděte tah',62 if s['tah'] else 52,ink,True,560)
    para((68,366),s['popis'],485,36)
    if x['sachy'].get('rating'):label((68,590),'Obtížnost '+str(x['sachy']['rating'])+'  /  Lichess',20,muted)
   elif lesson:
    board(i,657,76,68)
    label((68,166),'ŠACHOVÁ ŠKOLA',22,accent,True)
    label((64,233),['','1. e4','1. … e5','2. Jf3','2. … Jc6'][i],75,ink,True)
    para((68,366),['','Bílý otevírá střed','Černý odpovídá symetricky','Útok na pěšce e5','Jezdec kryje pěšce e5'][i],485,36)
   elif forecast:
    label((58,156),(x.get('misto') or ('Praha' if x.get('demo') else names[cat])).upper(),57,ink,True)
    for j,(hour,temp,desc) in enumerate(forecast[:3]):
     xx=58+j*393;active=j==min(2,i-1)
     box(xx,286,xx+374,575,(255,255,255,238));box(xx,286,xx+374,293,accent if active else '#9db6d8')
     label((xx+23,323),hour,26,accent if active else muted,True)
     label((xx+18,382),str(temp).replace('-','−')+' °C',74,ink,True,333)
     label((xx+24,510),desc,27,muted,False,320)
   else:
    if not bg:para((65,164),x['text'],1130,40,6,False)
    box(0,478-LD,1279,659-LD,(255,255,255,232));para((52,504-LD),x['title'],1160,38)
  if CISTY and shot and asset and 'AI' in asset['kind']:
   # označení AI obrázku zůstává v obraze i bez lišty (pod horní zónou přehrávače, vpravo)
   f=font(15,True);w=f.getlength(asset['kind'])/S
   box(1234-w-16,106,1234,132,(255,255,255,232));label((1234-8,111),asset['kind'],15,ink,True,400,'rt')
  if not CISTY:box(0,0,1279,60,BAR);box(0,0,11,60,accent)
  if not CISTY:label((42,18),'FreeCZTV',26,BILA,True);label((226,21),names[cat].upper(),20,BARTXT,True)
  if not CISTY:label((1234,22),('UKÁZKA  /  ' if x.get('demo') else '')+(asset['kind'] if asset else 'GRAFIKA'),16,BARTXT,True,470,'rt')
  if not CISTY:box(0,661,1279,719,BAR);box(0,659,1279,661,accent)
  if not CISTY:label((37,682),(x.get('src') or 'FreeCZTV')+('  •  '+asset['credit'] if asset else ''),17,BILA,False,620)
  if not CISTY:label((1240,682),'AI moderátorka a hlas   /   Kasandra v3 · Ondřej Šimek · CC BY 4.0',16,BARTXT,False,560,'rt')
  im.save(('cisty%d.png' if CISTY else 'vrstva%d.png')%i)
Path('plan28.json').write_text(json.dumps(dict(title=x['title'],source=x.get('src'),url=x.get('url'),shots=plan),ensure_ascii=False,indent=2),encoding='utf8')
if any((M/a['file']).suffix.lower()=='.mp4' for a in assets) or os.getenv('NTV_STRIH','gpu')=='cpu':
 print('Střih na CPU (video podklad nebo NTV_STRIH=cpu)',flush=True);raise SystemExit(3)
end=times[-1] if times[-1]>=duration-2 else duration
podklady=[]
for asset in assets:
 shots=[k for k in plan if k['podklad']==asset and k['typ']!='Studio']
 start=next((k['od'] for k in plan if k['podklad']==asset),duration)  # jako 2.8: od prvního výskytu, i pod studiem
 konec=shots[-1]['do'] if shots else duration
 podklady.append(dict(soubor=str((M/asset['file']).resolve()),rect=[680,100,520,520] if astro else [0,0,1280,720],fit=bool(astro),od=start,konec=konec,pohyb=0 if astro else .06))
INTERVALY=[[0,times[1] if len(times)>1 else duration+1],[end,duration+1]]
# 2.22: logika automatické režie (rezie222) – zapíná NTV_REZIE222=1 nebo zprava.json "rezie": "auto";
# ruční pokyny redakce mají přednost; plán se ukládá do rezie222.json, render zatím čte jen 2D část
if os.getenv('NTV_REZIE222')=='1' or x.get('rezie')=='auto':
 import rezie222
 try:pas=rezie222.portret_do_pasu(Path(job['moderatorka']))
 except OSError:pas=False
 PLAN=rezie222.planuj(x,duration,cuts,INTERVALY,pas,x.get('host'))
 Path('rezie222.json').write_text(json.dumps(PLAN,ensure_ascii=False,indent=1),encoding='utf8')
 ZABERY=PLAN['zabery_studia'];POHYB_TELA=PLAN['pohyb_tela'];HORNI_OKRAJ=float(os.getenv('NTV_HORNI_OKRAJ',PLAN['horni_okraj']))
 print('Režie 2.22:',PLAN['profil'],len(ZABERY),'záběrů,',len(PLAN['kamery']),'kamer',*(('pozor: '+v) for v in PLAN['varovani']),flush=True)
else:
 import rezie222;ZABERY=rezie222.normalizuj_zabery(ZABERY,duration)
uloha=dict(job,vystup='test.mp4',oznaceni_ai=False,strih=dict(sirka=OUT_W,vyska=OUT_H,plocha=[1280,720],zaklad=[238/255,244/255,251/255],
 studio=dict(rect=[0,0,618,720],meritko=MERITKO,detail=DETAIL,horni_okraj=HORNI_OKRAJ,zabery=ZABERY,pohyb_tela=POHYB_TELA,intervaly=visible_intervals(INTERVALY,ZABERY,duration)),
 podklady=podklady,vrstvy=[dict(soubor='vrstva%d.png'%i,od=t,**{'do':times[i+1] if i+1<len(times) else duration+1}) for i,t in enumerate(times)],
 cisty=dict(vystup='test-web.mp4',vrstvy=[dict(soubor='cisty%d.png'%i,od=t,**{'do':times[i+1] if i+1<len(times) else duration+1}) for i,t in enumerate(times)]) if os.getenv('NTV_CISTY','1')!='0' else None))
Path('uloha29.json').write_text(json.dumps(uloha,ensure_ascii=False,indent=1),encoding='utf8')
print('Úloha střihu na GPU: uloha29.json',flush=True)
