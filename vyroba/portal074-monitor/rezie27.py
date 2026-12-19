"""Pořadové šablony. Grafické vrstvy mají vždy rozměr 1280 × 720."""
import json,re,subprocess as sp,unicodedata,wave,os
from pathlib import Path
from PIL import Image,ImageDraw,ImageFont
R=Path(__file__).resolve().parent
M=R/'media'
x=json.loads(Path('zprava.json').read_text(encoding='utf8'))
job=json.loads(Path('uloha25.json').read_text())
cuts=json.loads(Path('strih.json').read_text())
with wave.open('hlas25.wav') as f: duration=f.getnframes()/f.getframerate()
def plain(s):return unicodedata.normalize('NFKD',s.lower()).encode('ascii','ignore').decode()
text=plain(x['title']+' '+x['text'])
names={'pocasi':'Počasí','sport':'Sport','sachy':'Šachy','ekonomika':'Ekonomika','kultura':'Kultura','domaci':'Domácí zprávy','zahranici':'Zahraničí','veda':'Věda','zdravi':'Zdraví','region':'Regiony','film':'Film','priroda':'Příroda','bezpecnost':'Bezpečnost','historie':'Historie','show':'Magazín'}
cat=plain(x.get('c',''))
if cat not in names:cat='domaci'
for k,regex in [('sachy','sachov|velmistr|sachy|rosada'),('pocasi','pocasi|predpoved teplot|meteorolog'),('sport','dakar|hokej|fotbal|super-g|biatlon|tenisov'),('kultura','divadl|operou|koncert'),('ekonomika','inflac|urokove sazby')]:
 if re.search(regex,text):cat=k;break
if x.get('porad') in names:cat=x['porad']
assert re.fullmatch('[a-z0-9]{16}',x['id'])
custom=next((M/(x['id']+suffix) for suffix in ('.mp4','.jpg','.png') if (M/(x['id']+suffix)).is_file()),None)
bg=custom or M/(cat+'.jpg')
if not custom and (cat=='sachy' or re.search('dakar|hokej|super-g|biatlon',text)):bg=None
forecast=x.get('forecast') if cat=='pocasi' else None
lesson=cat=='sachy' and x.get('moves')==['e2e4','e7e5','g1f3','b8c6']
accent={'sachy':'#ffb25d','pocasi':'#65efda','sport':'#ff926b','kultura':'#f6a4c5'}.get(cat,'#77caff')
navy='#071B31';white='#f6fafc';muted='#c3d3de'
def font(size,b):return ImageFont.truetype(str(R/('DejaVuSans-Bold.ttf' if b else 'DejaVuSans.ttf')),size)
def label(z,s,n,color=white,b=False,maxw=1180,anchor='lt'):
 s=' '.join(str(s).split());f=font(n,b)
 while f.getlength(s)>maxw and n>14:n-=1;f=font(n,b)
 while f.getlength(s)>maxw:s=s[:-2]+'…'
 d.text(z,s,font=f,fill=color,anchor=anchor)
def para(z,s,width,size,lines=3,bold=True):
 words=s.split();rows=[];f=font(size,bold)
 for w in words:
  if not rows or f.getlength(rows[-1]+' '+w)>width:rows.append(w)
  else:rows[-1]+=' '+w
 if len(rows)>lines and size>24:return para(z,s,width,size-2,lines,bold)
 for j,row in enumerate(rows[:lines]):label((z[0],z[1]+j*(size+9)),row+('…' if j==lines-1 and len(rows)>lines else ''),size,b=bold,maxw=width)
def box(a,b,c,e,color):d.rectangle((a,b,c,e),fill=color)
def board(count,cx,cy,side):
 files='abcdefgh';rows=['♜♞♝♛♚♝♞♜','♟'*8]+[' '*8]*4+['♙'*8,'♖♘♗♕♔♗♘♖']
 pieces={files[i]+str(8-j):p for j,row in enumerate(rows) for i,p in enumerate(row)}
 for move in x['moves'][:count]:pieces[move[2:]]=pieces[move[:2]];pieces[move[:2]]=' '
 for i in range(8):
  for j in range(8):
   xx,yy=cx+i*side,cy+j*side;key=files[i]+str(8-j)
   color=('#e2e6df','#59818a')[(i+j)%2]
   if count and key in (move[:2],move[2:]):color='#f4bb66'
   box(xx,yy,xx+side-1,yy+side-1,color)
   p=pieces[key]
   if p!=' ':
    light=p in '♙♖♘♗♕♔'
    if light:p=chr(ord(p)+6)
    d.text((xx+side/2,yy+side*.48),p,font=font(int(side*.93),False),anchor='mm',fill='white' if light else navy,stroke_width=1,stroke_fill=navy)
  label((cx+(i+.5)*side,cy+side*8+14),files[i],14,muted,anchor='mm')
  label((cx-14,cy+(i+.5)*side),8-i,14,muted,anchor='mm')
facts=x.get('facts')
times=[0]
if facts and len(cuts)>=3:times+=[cuts[1],cuts[2]]
elif lesson and len(cuts)>=5: times+=[cuts[1],cuts[1]+1.7,cuts[2]+.35,cuts[4]+.35]
elif forecast and len(cuts)>=4:times+=cuts[1:4]
elif duration>5:times+=[cuts[1] if len(cuts)>1 and cuts[1]<duration*.65 else duration*.34]
if times[-1]<duration-3.1:times.append(duration-1.95)
print('Režie',cat,times,bg,flush=True)
for i,t in enumerate(times):
 im=Image.new('RGBA',(1280,720));d=ImageDraw.Draw(im)
 studio=i==0 or (i==len(times)-1 and t>=duration-2.0)
 if studio:
  box(617,0,1279,719,(6,26,47,194 if bg else 255));box(615,0,618,719,accent)
  if facts:
   for j in range(14):
    left=646+j*48
    d.polygon([(left,64),(left+26,64),(left-87,205),(left-113,205)],fill='#173852')
  if lesson:board(0 if i==0 else 4,800,102,39)
  label((674,455 if lesson else 244),names[cat].upper(),20,accent,True)
  para((672,494 if lesson else 294),x['title'],553,37 if lesson else 45,3)
 else:
  box(0,0,1279,719,(6,26,47,255 if not bg else 110))
  if facts:
   for j in range(13):
    left=880+j*46
    d.polygon([(left,62),(left+20,62),(left-345,656),(left-365,656)],fill='#122e47')
   label((64,144),'RALLYE  /  DAKAR' if 'dakar' in text else names[cat].upper(),26,accent,True)
   para((60,221),x['title'],520,53,5)
   for j,(k,v) in enumerate(facts[:3]):
    y=154+j*145;col=accent if (i==1 and j==0 or i==2 and j>0) else muted
    box(657,y,663,y+91,col);label((685,y+2),k,19,col,True,510);label((683,y+41),v,43,white,True,530)
  elif lesson:
   board(i,657,76,68)
   label((68,166),'ŠACHOVÁ ŠKOLA',22,accent,True)
   label((64,233),['','1. e4','1. … e5','2. Jf3','2. … Jc6'][i],75,white,True)
   para((68,366),['','Bílý otevírá střed','Černý odpovídá symetricky','Útok na pěšce e5','Jezdec kryje pěšce e5'][i],485,36)
  elif forecast:
   label((58,156),'PRAHA' if x.get('demo') else names[cat].upper(),57,white,True)
   for j,(hour,temp,desc) in enumerate(forecast[:3]):
    xx=58+j*393;active=j==min(2,i-1)
    box(xx,286,xx+374,575,(6,26,47,239));box(xx,286,xx+374,293,accent if active else '#55728b')
    label((xx+23,323),hour,26,accent if active else muted,True)
    label((xx+18,382),str(temp)+' °C',74,white,True,333)
    label((xx+24,510),desc,27,muted,False,320)
  else:
   if not bg:para((65,164),x['text'],1130,40,6,False)
   box(0,478,1279,659,(6,26,47,226));para((52,504),x['title'],1160,38)
 box(0,0,1279,60,navy);box(0,0,11,60,accent)
 label((42,18),'FreeCZTV',26,white,True);label((226,21),names[cat].upper(),20,accent,True)
 label((1234,22),'UKÁZKA' if x.get('demo') else 'ILUSTRAČNÍ OBRAZ' if not custom else 'REDAKČNÍ MATERIÁL',16,muted,True,470,'rt')
 box(0,661,1279,719,navy);box(0,659,1279,661,accent)
 label((37,682),x.get('src') or 'FreeCZTV',17,white,False,620)
 label((1240,682),'AI moderátorka a hlas   /   Kasandra v3 · Ondřej Šimek · CC BY 4.0',16,muted,False,560,'rt')
 im.save('vrstva%d.png'%i)
cmd=['ffmpeg','-v','error','-y','-i','studio.mp4']
if bg:cmd+=(['-stream_loop','-1'] if bg.suffix=='.mp4' else [])+['-i',str(bg)]
fx=['[0:v]scale=-2:720,crop=618:720,setsar=1,split=2[a][clock]','[clock]pad=1280:720:0:0:color=0x071B31[canvas]']
if bg:fx+=['[1:v]scale=1280:720:force_original_aspect_ratio=increase,crop=1280:720,setsar=1[bg]','[canvas][bg]overlay=0:0[back]']
else:fx+=['[canvas]drawbox=w=iw:h=ih:color=0x071B31:t=fill[back]']
end=times[-1] if times[-1]>=duration-2 else duration
fx.append(f"[back][a]overlay=enable='lt(t,{times[1] if len(times)>1 else duration})+gte(t,{end})'[p0]")
for i,start in enumerate(times):
 cmd+=['-i','vrstva%d.png'%i]
 stop=times[i+1] if i+1<len(times) else duration+1
 fx.append(f"[p{i}][{1+int(bool(bg))+i}:v]overlay=enable='gte(t,{start})*lt(t,{stop})'[p{i+1}]")
h=job['vyska'];w=round(h*8/9)*2
fx.append(f'[p{len(times)}]scale={w}:{h},setsar=1[out]')
cmd+=['-filter_complex',';'.join(fx),'-map','[out]','-map','0:a:0','-c:a','copy','-pix_fmt','yuv420p','-movflags','+faststart']
for codec in (['h264_nvenc','libx264'] if os.name=='nt' else ['libx264']):
 opt=['-preset','p5','-cq','20','-b:v','0'] if codec=='h264_nvenc' else ['-preset','veryfast','-crf','17']
 if sp.run(cmd+['-c:v',codec]+opt+['test.mp4']).returncode==0:break
else:raise RuntimeError('Selhal střih')
