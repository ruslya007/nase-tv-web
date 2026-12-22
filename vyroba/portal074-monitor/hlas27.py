"""Hlas moderátorky pro pořad: Kasandra v3 (Ondřej Šimek, CC BY 4.0, ONNX TigreGotico Lda).
Tempo a výška každé moderátorky jsou v hlasy.json (výška v půltónech, záporná = nižší).
Spuštění bez parametrů čte zprava.json a zapisuje hlas25.wav, hlasky25.json a strih.json."""
import json,sys,wave,subprocess as sp
from pathlib import Path
import numpy as np
here=Path(__file__).resolve().parent
root=here.parent
sys.path.insert(0,str(root/'hlasy-moderatorek'))
import hlasy_moderatorek as hl
VYCHOZI={'adela':{'tempo':1.02,'vyska':-0.65},'tereza':{'tempo':.965,'vyska':-1.45},
         'vera':{'tempo':.99,'vyska':-.95},'simona':{'tempo':.98,'vyska':-1.2},'lucie':{'tempo':1.0,'vyska':-0.8},'zuzana':{'tempo':.99,'vyska':-.35}}

def pripraveni():
    """2.68: moderátor ve výrobě = složka moderatorky/<id>/ (portret.png, tvar.json) a hlas (hlasy.json, nebo "hlas":{tempo,vyska} v tvar.json)."""
    return {k for k in profily() if all((root/'moderatorky'/k/f).is_file() for f in ('portret.png','tvar.json'))}

def profily():
    p=here/'hlasy.json'
    data={k:dict(v) for k,v in VYCHOZI.items()}
    if p.exists():
        for k,v in json.loads(p.read_text(encoding='utf8')).get('moderatorky',{}).items():
            data.setdefault(k,{}).update({a:float(v[a]) for a in ('tempo','vyska') if a in v})
    for t in sorted((root/'moderatorky').glob('*/tvar.json')):
        try:h=json.loads(t.read_text(encoding='utf8')).get('hlas')
        except ValueError:continue
        if h and t.parent.name not in data:data[t.parent.name]={'tempo':float(h.get('tempo',1.0)),'vyska':float(h.get('vyska',0.0))}
    return data

def text_zpravy(item):
    title=item['title'].strip()
    return item.get('voiceover') or (item['text'] if item.get('demo') or item['text'].startswith(title) else hl.spoken_text(item))

def namluv(text,host,vyska=None,tempo=None,cfg=None):
    """Vrátí (pcm16 bytes, rate, events, cuts)."""
    cfg=cfg or hl.nastaveni()
    prof=profily()[host]
    tempo=prof['tempo'] if tempo is None else tempo
    pt=prof['vyska'] if vyska is None else vyska
    parts=hl.sentences(text)
    rate=hl.model(cfg)['rate']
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
    return out[:len(pcm)].ljust(len(pcm),b'\0'),rate,events,cuts

def uloz_wav(path,pcm,rate):
    with wave.open(str(path),'wb') as f:
        f.setparams((1,2,rate,0,'NONE',''));f.writeframes(pcm)

if __name__=='__main__':
    item=json.loads(Path('zprava.json').read_text(encoding='utf8'))
    pcm,rate,events,cuts=namluv(text_zpravy(item),item['host'])
    uloz_wav('hlas25.wav',pcm,rate)
    Path('hlasky25.json').write_text(json.dumps(events))
    Path('strih.json').write_text(json.dumps(cuts))
