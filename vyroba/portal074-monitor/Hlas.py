import sys,os
name=sys.argv[1]
def P(**k):
 try:
  open('prubeh.tmp','w').write(json.dumps(k));os.replace('prubeh.tmp','prubeh.json')
 except OSError:pass
import json
P(krok='hlas',i=0,n=0,pozn='načítám model')
import wave,onnx,onnxruntime as ort,numpy as np
from piper_tts.phonemize_espeak import EspeakPhonemizer
p=EspeakPhonemizer()
cfg=json.load(open('config.json',encoding='utf8'))
m=onnx.load('Eva.onnx')
m.graph.output.append(onnx.helper.make_tensor_value_info('/Ceil_output_0',onnx.TensorProto.FLOAT,[1,1,None]))
s=ort.InferenceSession(m.SerializeToString())
rate=22050
audio=np.zeros(11025)
keys=[]
lines=list(p.phonemize('cs',open('text.txt',encoding='utf-8-sig').read().strip()))
for k,line in enumerate(lines):
 P(krok='hlas',i=k,n=len(lines))
 tokens=['^']+[z for ch in line for z in (ch,'_')]+['$']
 ids=np.array([[cfg['phoneme_id_map'][c] for c in tokens]],dtype='int64')
 sound,dur=s.run(None,{'input':ids,'input_lengths':np.array([len(tokens)],dtype='int64'),'scales':np.array([.54,1.30 if name=='Klara' else 1.39,.72],dtype='f')})
 sound=sound.flatten()
 pass
 assert len(sound)==sum(dur.flatten())*256
 pos=len(audio)
 for ch,n in zip(tokens,dur.flatten()):
  if ch not in '_^ˈˌː':keys.append([pos/rate,ch if ch.isalpha() else '_'])
  pos+=float(n)*256
 audio=np.concatenate([audio,sound,np.zeros(4300 if name=='Klara' else 6700)])
audio=np.append(audio,np.zeros(18000))
keys.append([len(audio)/rate,'_'])
json.dump(keys,open(name+'.json','w'))
with wave.open(name+'Raw.wav','wb') as f:
 f.setparams((1,2,rate,0,'NONE',''))
 f.writeframes((audio*28300/np.max(abs(audio))).astype('<i2').tobytes())
