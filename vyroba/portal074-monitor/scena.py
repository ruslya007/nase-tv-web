import numpy as np, cv2 as cv, subprocess as sp, json,wave,os
def P(**k):
 try:
  open('prubeh.tmp','w').write(json.dumps(k));os.replace('prubeh.tmp','prubeh.json')
 except OSError:pass
from math import exp,sin,ceil
from PIL import Image,ImageDraw,ImageFont
cv.setNumThreads(2)
def S(x):
 z=np.clip(x,0,1);return z*z*(3-2*z)
def B(x):return np.exp(-x*x)
mouth=cv.imread('Mouth.png')
names=['Klara','Tereza']
def track(name):
 events=json.load(open(name+'.json'))
 shapes={'a':(.70,1.02),'e':(.43,1.045),'o':(.48,.97),'u':(.29,.94),'i':(.24,1.055),'s':(.14,1.02),'ʃ':(.21,.98),'v':(.105,1),'f':(.105,1),'m':(0,1),'p':(0,1),'b':(0,1),'_':(0,1)}
 ts=np.arange(0,events[-1][0]+.3,.002)
 motion=np.zeros((len(ts),2));motion[:,1]=1
 contacts=[]
 for (t,s),(end,_) in zip(events,events[1:]):
  if s=='_' and end-t<.125:continue
  motion[(ts>=t-.025)&(ts<end-.025)]=shapes.get(s,(.245,1.01))
  if s in 'bmp':contacts.append((t-.015,end-.028))
 for i,sigma in enumerate([.043,.074]):
  g=np.exp(-.5*(np.arange(-130,131)*.002/sigma)**2)
  motion[:,i]=np.convolve(np.pad(motion[:,i],130,mode='edge'),g/g.sum(),'valid')
 for start,end in contacts:
  motion[:,0]*=S(np.maximum(start-ts,ts-max(start+.01,end))/.088)
 vowels=np.zeros((len(ts),4))
 for (t,c),(end,_) in zip(events,events[1:]):
  if c in ['o','e','u','i']:
   i='oeui'.index(c)
   vowels[:,i]+=B((ts-(end+t)*.5+.017)/max(.04,min(.078,(end-t)*.55)))
 return np.hstack([motion,vowels/np.maximum(1,vowels.sum(1,keepdims=True))])
tracks=[None,track('Tereza')]
portraits=[None,cv.resize(cv.imread('Tereza.png'),(627,627),interpolation=cv.INTER_AREA)]
with wave.open('TerezaRaw.wav') as f:duration=f.getnframes()/f.getframerate()
times=[0,0,duration]
Y,X=np.mgrid[:627,:627].astype('f')
depths=[]
for i in range(2):
 q=((X-318)/[165,146][i])**2+((Y-[180,210][i])/207)**2
 depths.append((S((1.7-q)/.8)*S(Y/46),115*np.sqrt(np.maximum(0,1-q))))
def frame(i,T):
 t=T-times[i];active=0<=t<times[i+1]-times[i]
 P=lambda center,width:exp(-((t-center)/width)**2)
 A=lambda center,width:exp(-((T-center)/width)**2)
 f=portraits[i].copy()
 if not i:
  roll=.043*P(1,.8)-.034*P(4.5,1.3)+.038*P(8.7,1.6)-.023*P(12,.8)+.026*A(17,2)-.018*A(24,2.1)
  yaw=-.025*P(3,1)+.022*P(9.7,1.2)+.052*S((t-12.4)/.9)
  nod=4*P(1.05,.24)+3*P(6.7,.26)+3.5*P(12.32,.33)+4*A(17.6,.33)+2.4*A(25.2,.3)
  smile=.17+.47*P(.74,.67)+.39*P(5.5,.9)+.51*P(12.66,.78)+.22*A(22,1.6)
  brow=2.6*P(.79,.3)+2.1*P(3.43,.31)+1.8*P(9.7,.35)+1.6*A(18.9,.45)
  eyes=[(274,193),(360,191)];cx,cy=321,285
  blinks=[2.96,5.25,8.52,12.67,16.3,20.23,23.91,27.75]
  gaze=1.5*S((T-12.6)/.22)-1.2*A(19,.58)
 else:
  roll=-.016*A(4.2,2)+.014*A(10,1.5)-.021*P(2.3,1.15)+.018*P(7.7,1.45)-.02*P(13,1.7)
  yaw=-.045*(1-S((t+.58)/.83))+.021*P(4,1.3)-.019*P(10,.94)
  nod=2.6*A(3.42,.4)+3.4*A(10.3,.46)+3*P(3.23,.33)+2.4*P(7.98,.27)+3.5*P(14.25,.4)
  smile=.09+.28*A(6.4,1.1)+.46*P(.68,.72)+.33*P(14.68,.74)
  brow=1.7*P(1.7,.33)+1.9*P(8.65,.43)+1.1*A(11,.6)
  eyes=[(267,222),(369,218)];cx,cy=324,332
  blinks=[1.73,6.17,10.48,13.16,16.87,21.5,25.9]+list(np.arange(30,duration,4.27))#]
  gaze=-1.85*(1-S((t+.65)/.25))+1.35*A(7,.47)
 a,w,o,e,uu,ee=tracks[i][min(len(tracks[i])-1,max(0,round(t*500)))] if active else (0,1,0,0,0,0)
 a+=S(a/.18)*((.62-a)*o+(.48-a)*e+(.36-a)*uu+(.24-a)*ee)*.91
 a*=.92 if i else 1.03
 # Lip margins, cheek and lower jaw
 y,x=np.mgrid[cy-68:cy+106,cx-120:cx+120].astype('f');x-=cx
 corners=B((abs(x)-41)/26)*B((y-cy)/29)
 cheeks=B((abs(x)-57)/34)*B((y-cy+31)/32)
 pull=smile+.61*ee+.37*e-.85*o-1.08*uu
 u=x-np.tanh(x/22)*(4*pull*corners+smile*cheeks)
 lift=(4.8*smile+.7*pull)*corners+2.6*smile*cheeks
 seam=cy+np.interp(u,[-46,-38,-25,-10,0,12,26,38,46],([280,281,283,284,285,284,282,278,277],[332,333,333,333,332,332,331,329,328])[i])-cy
 z=y+lift-seam
 q=u/([37,41][i]-10*o-15*uu)
 arc=np.maximum(0,1-q*q)**.77
 hi=-(5+2*uu+1.6*ee)*a*arc;lo=18*a*arc
 sy=y+lift-10*a*B(u/69)*S((z+5)/44)*S((105-z)/35)+np.where(z<hi,-hi*B((z-hi)/16),np.where(z>lo,-lo*B((z-lo)/25),-z))
 face=cv.remap(f,(u+cx).astype('f'),sy.astype('f'),cv.INTER_CUBIC)
 q=q.clip(-1,1);r=(np.clip((z-hi)/np.maximum(.05,lo-hi),0,1))**1.17
 teeth=cv.remap(mouth,((198+38*q)*mouth.shape[1]/384).astype('f'),((160+5*uu-2*q+8*q*q+r*(29-5*uu-20*q*q))*mouth.shape[0]/288).astype('f'),cv.INTER_LINEAR)
 mix=(S((z-hi+.5)/1.35)*S((lo-z+.5)/1.35)*S((lo-hi)/1.9))[:,:,None]
 f[cy-68:cy+106,cx-120:cx+120]=face*(1-mix)+teeth*mix*(.71+.28*S(a/.4))
 for side,(ex,ey) in enumerate(eyes):
  yy,xx=np.mgrid[ey-55:ey+26,ex-39:ex+39].astype('f')
  d=min((T-k for k in blinks),key=abs)
  blink=S(1+d/.072) if d<0 else 1-S((d-.016)/(.123+.022*i))
  q=(xx-ex)/(23+3*i);arc=np.maximum(0,1-q*q)**.74
  top=ey+2-(8+3*i)*arc-2*q*(side*2-1)
  edge=top+(12+4*i)*blink*arc
  sy=yy-(edge-top)*S((yy-top+12)/(12+edge-top))*S((edge+2-yy)/2)+brow*B((yy-ey+24)/10)*B(q)
  eye=cv.remap(f,(xx-gaze*B(q*1.6)*B((yy-ey)/7)).astype('f'),sy.astype('f'),cv.INTER_CUBIC)
  f[ey-55:ey+26,ex-39:ex+39]=eye*(1-(.65*blink*arc*B((yy-edge)/1.55))[:,:,None])
 mask,depth=depths[i]
 breath=sin(T*(1.59-.26*i)+i)*2.1
 dx=mask*((.65*depth+34)*yaw-(Y-260)*roll)+1.8*sin(T*.83+i)*S(Y/180)
 dy=mask*((.007*depth+.36)*nod+(X-318)*roll)-breath*S(Y/410)
 return cv.remap(f,(X-dx).astype('f'),(Y-dy).astype('f'),cv.INTER_CUBIC,borderMode=cv.BORDER_REFLECT)
item=json.load(open('zprava.json',encoding='utf8'))
g=Image.new('RGB',(1280,720),'#091c31');d=ImageDraw.Draw(g)
def label(x,y,t,z,color='white',b=False):
 d.text((x,y),t,font=ImageFont.truetype('DejaVuSans'+('-Bold' if b else '')+'.ttf',z),fill=color,anchor='lt')
a='#68e1cf'
label(770,55,'FreeCZTV',32,'white',True)
label(770,165,'ZPRÁVY   /   '+item['c'].upper(),20,a,True)
d.rectangle((770,211,825,215),a)
for z in range(40,17,-1):
 lines=[''];f=ImageFont.truetype('DejaVuSans-Bold.ttf',z)
 for word in item['title'].split():
  new=(lines[-1]+' '+word).strip()
  if f.getlength(new)>460:lines.append(word)
  else:lines[-1]=new
 if len(lines)*z*1.25<260:break
for i,line in enumerate(lines):label(769,249+i*int(z*1.25),line,z,'white',True)
import textwrap,datetime
for i,line in enumerate(textwrap.wrap(item['src'],42)[:2]):label(770,535+i*26,line,17,'#c7daee')
label(770,635,'TEREZA   /   VIRTUÁLNÍ MODERÁTORKA',17,a,True)
label(770,667,'NÁHLED    '+datetime.datetime.fromtimestamp(item['ts']).strftime('%d. %m. %Y'),16)
img=np.array(g)[:,:,::-1].copy()
args='ffmpeg -v error -y -f rawvideo -pix_fmt bgr24 -s 1280x720 -r 25 -i - -i TerezaRaw.wav -af pan=stereo|c0=c0|c1=c0,loudnorm=I=-16:TP=-1.5:LRA=7,aresample=44100 -c:v libx264 -threads 4 -preset veryfast -crf 19 -pix_fmt yuv420p -c:a aac -b:a 160k -movflags +faststart test.mp4'.split()
p=sp.Popen(args,stdin=sp.PIPE)
N=ceil(duration*25)
for n in range(N):
 if n%10==0:P(krok='render',i=n,n=N,delka=duration)
 img[:,:720]=cv.resize(frame(1,n/25),(720,720),interpolation=cv.INTER_CUBIC)
 p.stdin.write(img.tobytes())
p.stdin.close()
assert not p.wait()
