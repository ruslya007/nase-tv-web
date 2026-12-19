import json,sys,wave,subprocess as sp
from pathlib import Path
import numpy as np
root=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(root/'hlasy-moderatorek'))
import hlasy_moderatorek as hl
cfg=hl.nastaveni()
item=json.loads(Path('zprava.json').read_text(encoding='utf8'))
name=item['host']
# Text pro čtení může editor odlišit od titulku stránky.
title=item['title'].strip()
text=item.get('voiceover') or (item['text'] if item.get('demo') or item['text'].startswith(title) else hl.spoken_text(item))
parts=hl.sentences(text)
rate=hl.model(cfg)['rate']
tempo,pt={'klara':(1.02,-0.65),'tereza':(.965,-1.45),'eva':(.99,-.95),'viktorie':(.98,-1.2)}[name]
cfg.update(noise=.49,noise_w=.61)
audio=[np.zeros(round(rate*.35))];pos=len(audio[0]);events=[];cuts=[]
for i,s in enumerate(parts):
    line=[]
    speed=tempo*(1.025 if len(s)>68 else .98 if len(s)<35 else 1.)
    a,_=hl.veta(cfg,s,1.19/speed,line)
    if not line:raise ValueError('Chybí časování')
    cuts.append(round(pos/rate,4))
    events.extend([[pos/rate+t,c] for t,c in line])
    audio.append(a);pos+=len(a)
    events.append([pos/rate,'_'])
    silence=.42 if i==len(parts)-1 else .27 if s.endswith('?') else .18 if len(s)<38 else .24
    gap=np.zeros(round(rate*silence));audio.append(gap);pos+=len(gap)
events.append([pos/rate,'_'])
a=hl.teplo(np.concatenate(audio),rate,1.35)
pcm=(a*28000/max(.001,np.max(abs(a)))).astype('<i2').tobytes()
fmt=['-f','s16le','-ar',str(rate),'-ac','1']
fx=f'highpass=f=70,rubberband=pitch={2**(pt/12):.9f}:formant=preserved:pitchq=quality,acompressor=threshold=0.13:ratio=2:attack=18:release=145:makeup=1.6,alimiter=limit=0.92:latency=true'
out=sp.run(['ffmpeg','-v','error',*fmt,'-i','pipe:0','-af',fx,*fmt,'pipe:1'],input=pcm,stdout=sp.PIPE,check=True).stdout
if abs(len(out)-len(pcm))>rate*.25:raise ValueError('Délka hlasu')
with wave.open('hlas25.wav','wb') as f:
 f.setparams((1,2,rate,0,'NONE',''));f.writeframes(out[:len(pcm)].ljust(len(pcm),b'\0'))
Path('hlasky25.json').write_text(json.dumps(events))
Path('strih.json').write_text(json.dumps(cuts))
