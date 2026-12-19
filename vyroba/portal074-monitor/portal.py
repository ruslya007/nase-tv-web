import os,json,re,sys,subprocess as sp,time,urllib.request as u,hashlib,threading,webbrowser
from pathlib import Path
from http.server import ThreadingHTTPServer,BaseHTTPRequestHandler
os.chdir(Path(__file__).resolve().parent)
# Monitor výroby: http://127.0.0.1:8770/ (jen tento počítač). Stav popisuje STAV.md, stejný formát může vydávat i Rust výrobna.
PORT=int(os.environ.get('NTV_MONITOR_PORT','8770'))
L=threading.Lock();TED=threading.Event()
S={'ver':1,'worker':'FreeCZTV 2.9','pid':os.getpid(),'start':time.time(),'stav':'start','dalsi_cyklus':None,'aktualni':None,'fronta':[],'log':[]}
CHYBY={}
def log(t):
 print(t,flush=True)
 try:
  with open('vysledek29.txt','a',encoding='utf8') as f:f.write(time.strftime('%Y-%m-%d %H:%M:%S ')+str(t)+'\n')
 except OSError:pass
 with L:S['log'].append([round(time.time(),1),str(t)]);del S['log'][:-300]
def denik():
 d={}
 try:
  for r in open('vystup/denik.jsonl',encoding='utf8'):
   try:z=json.loads(r);d[z['key']]=z
   except ValueError:pass
 except OSError:pass
 return d
def duvod(x):
 if x['host'] not in ('tereza','klara','eva','viktorie'):return 'moderátor '+x['host']

 if not x['text'].strip():return 'prázdný text'
 if not re.fullmatch('[a-z0-9]{16}',x['id']):return 'neplatné ID'
 if len(x['text'])>550:return 'text nad 550 znaků'
 if len(x['title'])>155:return 'titulek nad 155 znaků'
 return None
def run(args):
 r=sp.run(args,capture_output=True,text=True,encoding='utf8',errors='replace')
 for line in r.stderr.splitlines():
  if line.startswith(('GPU:', 'Kodek:', 'Gesta', 'Hotovo:', 'Střih', 'NVENC', 'Úloha')):log(line)
 if r.returncode:log(r.stderr[-1500:])
 if r.returncode:raise RuntimeError((r.stderr or r.stdout or 'chyba').strip().splitlines()[-1][:300])
def zpracuj(e,x):
 content=x['title'].strip().rstrip('.')+'. '+x['text'].strip()
 dest=Path('vystup')/(e['key']+'.mp4');dest.parent.mkdir(exist_ok=True)
 Path('text.txt').write_text(content,encoding='utf8')
 Path('zprava.json').write_text(json.dumps(x,ensure_ascii=False),encoding='utf8')
 t0=time.time()
 def krok(k):
  with L:S['aktualni']={'key':e['key'],'id':e['id'],'title':e['title'],'host':e['host'],'c':e['c'],'znaky':e['znaky'],'zacatek':t0,'krok':k,'krok_zacatek':time.time()}
  try:os.remove('prubeh.json')
  except OSError:pass
 with L:e['stav']='zpracovava'
 log('Začínám: '+e['title'][:90])
 casy={}
 krok('hlas');t1=time.time();run([sys.executable,'hlas27.py']);casy['hlas']=time.time()-t1
 krok('render');t1=time.time()
 exe=os.getenv('NTV_RENDER') or ('../ntv-render/target/release/ntv-render'+('.exe' if os.name=='nt' else ''))
 job=dict(moderatorka='../moderatorky/'+x['host'],zvuk='hlas25.wav',hlasky='hlasky25.json',vystup='studio.mp4',prubeh='prubeh.json',oznaceni_ai=False,fps=int(os.getenv('NTV_FPS','50')),vyska=int(os.getenv('NTV_HEIGHT','1080')))
 Path('uloha25.json').write_text(json.dumps(job),encoding='utf8')
 for f in ('test.mp4','uloha29.json'):Path(f).unlink(missing_ok=True)
 # 2.9: grafika a střih na GPU v jednom průchodu; při chybě nebo video podkladu dosavadní CPU cesta 2.8
 r=sp.run([sys.executable,'rezie29.py'],capture_output=True,text=True,encoding='utf8',errors='replace')
 if r.returncode not in (0,3):log(r.stderr[-1500:]);raise RuntimeError('Režie: '+((r.stderr or r.stdout or 'chyba').strip().splitlines() or ['chyba'])[-1][:300])
 gpu=r.returncode==0 and Path('uloha29.json').exists()
 if gpu:
  try:log('Střih pořadu 16:9 na GPU');run([exe,'uloha29.json'])
  except RuntimeError as ex:log('GPU střih selhal, přepínám na CPU: '+str(ex));gpu=False;Path('test.mp4').unlink(missing_ok=True)
 if not gpu:
  log('Střih pořadu 16:9 na CPU (2.8)')
  run([exe,'uloha25.json'])
  run([sys.executable,'rezie28.py'])
 Path('studio.mp4').unlink(missing_ok=True)
 casy['render']=time.time()-t1
 krok('kontrola')
 q=json.loads(sp.check_output(['ffprobe','-v','error','-show_entries','stream=codec_name,duration','-of','json','test.mp4']))['streams']
 if len(q)!=2 or set(i['codec_name'] for i in q)!={'aac','h264'} or abs(float(q[0]['duration'])-float(q[1]['duration']))>.2:raise ValueError('Chyba stop')
 Path('plan28.json').replace(dest.with_suffix('.json'))
 Path('test.mp4').replace(dest)
 z={'key':e['key'],'id':e['id'],'title':e['title'],'trvani':round(time.time()-t0,1),'casy':{k:round(v,1) for k,v in casy.items()},'strih':'gpu' if gpu else 'cpu','delka':round(float(q[0]['duration']),2),'velikost':dest.stat().st_size,'cas':round(time.time())}
 with open('vystup/denik.jsonl','a',encoding='utf8') as f:f.write(json.dumps(z,ensure_ascii=False)+'\n')
 with L:e.update(z);e['stav']='hotovo';S['aktualni']=None
 log(f"Hotovo {dest.name}: {z['delka']} s videa za {z['trvani']} s (hlas {z['casy']['hlas']} s, render a střih {z['casy']['render']} s, střih {z['strih'].upper()})")
def cycle(items,vse):
 D=denik();fr=[]
 for x in items:
  key=x['id']+'-'+hashlib.sha256((x['title']+'\n'+x['text']).encode()).hexdigest()[:12]
  e={'key':key,'id':x['id'],'title':x['title'],'host':x['host'],'c':x.get('c',''),'ts':x.get('ts'),'znaky':len(x['title'])+len(x['text']),'stav':'ceka','duvod':None}
  r=duvod(x);dest=Path('vystup')/(key+'.mp4')
  if r:e['stav']='preskoceno';e['duvod']=r
  elif dest.exists():e['stav']='hotovo';e.update(D.get(key,{}));e['velikost']=dest.stat().st_size
  elif CHYBY.get(key,[0])[0]>=3:e['stav']='chyba';e['duvod']=CHYBY[key][1]
  fr.append((e,x))
 with L:S['fronta']=[e for e,_ in fr]
 for e,x in fr:
  if e['stav']!='ceka':continue
  try:zpracuj(e,x)
  except Exception as ex:
   n=CHYBY.get(e['key'],[0])[0]+1;CHYBY[e['key']]=[n,str(ex)]
   with L:e['stav']='chyba';e['duvod']=str(ex);S['aktualni']=None
   log(f'Chyba ({n}/3) {e["id"]}: {ex}')
  if not vse:break
 if '--nahled075' in sys.argv and os.getenv('NTV_VIDEO_KEY') and '--demo' not in sys.argv:
  from prenos import upload
  for e,x in fr:
   if e['stav']!='hotovo' or x['host']!='tereza':continue
   try:e['prenos']=upload(Path('vystup')/(e['key']+'.mp4'))
   except Exception as exc:
    e['prenos']='opakovat'
    log('Přenos '+e['id']+': '+str(exc)[:120])
   else:
    if e['prenos']=='přijato':log('Náhled přijat: '+e['id'])
class H(BaseHTTPRequestHandler):
 def log_message(self,*a):pass
 def send(self,code,body,typ):
  self.send_response(code);self.send_header('Content-Type',typ);self.send_header('Cache-Control','no-store');self.send_header('Content-Length',str(len(body)));self.end_headers();self.wfile.write(body)
 def do_GET(self):
  p=self.path.split('?')[0]
  if p in('/','/monitor.html'):return self.send(200,Path('monitor.html').read_bytes(),'text/html; charset=utf-8')
  preview=re.fullmatch(r'/plan/([a-z0-9]{16}-[0-9a-f]{12}\.json)',p)
  if preview:
   path=Path('vystup')/preview[1]
   if path.is_file():return self.send(200,path.read_bytes(),'application/json; charset=utf-8')
   return self.send(404,b'{}','application/json')
  if p=='/stav.json':
   with L:o=json.loads(json.dumps(S))
   if o['aktualni']:
    try:o['aktualni']['prubeh']=json.load(open('prubeh.json',encoding='utf8'))
    except (OSError,ValueError):pass
   o['ts']=time.time();return self.send(200,json.dumps(o,ensure_ascii=False).encode(),'application/json; charset=utf-8')
  m=re.fullmatch(r'/video/([a-z0-9]{16}-[0-9a-f]{12}\.mp4)',p)
  if m and (Path('vystup')/m[1]).exists():return self.video(Path('vystup')/m[1])
  self.send(404,b'nenalezeno','text/plain')
 def do_POST(self):
  if self.path=='/ted':TED.set();return self.send(200,b'{"ok":true}','application/json')
  self.send(404,b'','text/plain')
 def video(self,f):
  size=f.stat().st_size;a,b=0,size-1;m=re.match(r'bytes=(\d*)-(\d*)',self.headers.get('Range') or '')
  if m and (m[1] or m[2]):
   if m[1]:a=int(m[1]);b=min(size-1,int(m[2])) if m[2] else size-1
   else:a=max(0,size-int(m[2]))
  self.send_response(206 if m else 200);self.send_header('Content-Type','video/mp4');self.send_header('Accept-Ranges','bytes');self.send_header('Content-Length',str(b-a+1))
  if m:self.send_header('Content-Range',f'bytes {a}-{b}/{size}')
  self.end_headers()
  with open(f,'rb') as h:
   h.seek(a);n=b-a+1
   while n>0:
    d=h.read(min(n,1<<16))
    if not d:break
    try:self.wfile.write(d)
    except OSError:break
    n-=len(d)
if __name__=='__main__':
 vse='--vse' in sys.argv;once='--once' in sys.argv
 try:
  srv=ThreadingHTTPServer(('127.0.0.1',PORT),H);threading.Thread(target=srv.serve_forever,daemon=True).start()
  log(f'Monitor výroby: http://127.0.0.1:{PORT}/')
  if '--bez-prohlizece' not in sys.argv:webbrowser.open(f'http://127.0.0.1:{PORT}/')
 except OSError as ex:raise SystemExit(f'Monitor se nespustil (port {PORT}): {ex}')
 if '--archiv' in sys.argv:
  S['stav']='ceka'
  for entry in denik().values():
   if not re.fullmatch('[a-z0-9]{16}-[0-9a-f]{12}',entry['key']):continue
   if not (Path('vystup')/(entry['key']+'.mp4')).is_file():continue
   S['fronta'].append(dict(entry,stav='hotovo',c='Archiv',znaky=0,ts=entry['cas'],duvod=None))
  while True:time.sleep(3600)
 while True:
  with L:S['stav']='stahuji';S['dalsi_cyklus']=None
  try:
   if '--demo' in sys.argv:
    items=json.loads(Path('demo27.json' if '--skola' in sys.argv else 'demo28.json').read_text(encoding='utf8'))
    once=vse=True
   else:
    with u.urlopen('https://freecztv.online/api/vysilani.php?a=seznam',timeout=35) as f:items=json.loads(f.read(10000000))['items']
   with L:S['stav']='pracuje'
   cycle(items,vse)
   if once and any(e['stav']=='chyba' for e in S['fronta']):raise RuntimeError('Výroba selhala')
  except Exception as e:
   log(e);S['stav']='chyba'
   if once:raise
  if once:break
  with L:S['stav']='ceka' if S['stav']!='chyba' else 'chyba';S['dalsi_cyklus']=time.time()+900
  TED.wait(900);TED.clear()
