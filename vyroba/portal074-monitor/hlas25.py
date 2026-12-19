import subprocess,math,configparser
import json,sys,wave
from pathlib import Path
root=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(root/'hlasy-moderatorek'))
import hlasy_moderatorek as hl
cfg=hl.nastaveni()
item=json.loads(Path('zprava.json').read_text(encoding='utf8'))
name=item['host']
profiles={'klara':(1.04,2.0),'eva':(1.0,1.25),'viktorie':(.98,1.75)}
if name in profiles and name not in cfg['hlasy']:
    tempo,pt=profiles[name]
    cfg['hlasy'][name]=dict(tempo=tempo,pt=pt)
profile=configparser.ConfigParser()
profile.read(root/'hlasy-moderatorek'/'video26.ini',encoding='utf8')
pt=profile.getfloat('pultony',name)
if not math.isfinite(pt) or abs(pt)>4:raise ValueError("Výška hlasu mimo rozsah")
voice=dict(cfg['hlasy'][name],pt=0.0)
rate,pcm,events=hl.synth(item,voice,cfg,video=True)
# Preserve vocal tract resonances and keep the original phoneme clock.
fmt=['-f','s16le','-ar',str(rate),'-ac','1']
fx=f"rubberband=pitch={2**(pt/12):.9f}:formant=preserved:pitchq=quality,alimiter=limit=0.93:latency=true"
shifted=subprocess.run(['ffmpeg','-v','error',*fmt,'-i','pipe:0','-af',fx,*fmt,'pipe:1'],input=pcm,stdout=subprocess.PIPE,check=True).stdout
if abs(len(shifted)-len(pcm))>rate*0.25:raise ValueError("Chybná délka hlasu")
pcm=shifted[:len(pcm)].ljust(len(pcm),b'\0')
with wave.open('hlas25.wav','wb') as f:
    f.setparams((1,2,rate,0,'NONE',''))
    f.writeframes(pcm)
Path('hlasky25.json').write_text(json.dumps(events),encoding='utf8')
