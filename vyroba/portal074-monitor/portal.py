import os,json,re,sys,subprocess as sp,time,urllib.request as u,hashlib,threading,webbrowser,shutil,wave
from pathlib import Path
from http.server import ThreadingHTTPServer,BaseHTTPRequestHandler
os.chdir(Path(__file__).resolve().parent)
# Monitor výroby: http://127.0.0.1:8770/ (jen tento počítač). Stav popisuje STAV.md, stejný formát může vydávat i Rust výrobna.
PORT=int(os.environ.get('NTV_MONITOR_PORT','8770'))
L=threading.Lock();TED=threading.Event()
S={'ver':1,'worker':'FreeCZTV 2.12','pid':os.getpid(),'start':time.time(),'stav':'start','dalsi_cyklus':None,'aktualni':None,'fronta':[],'log':[]}
MIN_MISTO_GB=float(os.getenv('NTV_MIN_MISTO_GB','2'))
DOCASNE=('test.mp4','test-web.mp4','studio.mp4','uloha25.json','uloha29.json','prubeh.json','plan28.json','hlas25.wav','hlasky25.json','strih.json','maska_pas.png')
def nacti_chyby():
 try:return {k:v for k,v in json.load(open('vystup/chyby.json',encoding='utf8')).items() if isinstance(v,list) and len(v)==2}
 except (OSError,ValueError):return {}
def uloz_chyby():
 try:
  Path('vystup').mkdir(exist_ok=True);t=Path('vystup/chyby.json.tmp')
  t.write_text(json.dumps(CHYBY,ensure_ascii=False,indent=1),encoding='utf8');t.replace('vystup/chyby.json')
 except OSError:pass
def uklid():
 # zbytky po přerušené výrobě (pád, vypnutí PC); hotová videa ve vystup se nemažou
 for f in DOCASNE+tuple(str(p) for p in [*Path('.').glob('vrstva*.png'),*Path('.').glob('cisty*.png')]):Path(f).unlink(missing_ok=True)
 for f in Path('vystup').glob('*.tmp'):f.unlink(missing_ok=True)
def misto_gb():
 return shutil.disk_usage('.').free/1e9
CHYBY=nacti_chyby()
class Zamek:
 # jedna výroba ve složce najednou (monitor fronty + naplánovaná data); zámek pustí i pád procesu
 def __enter__(self):
  self.f=open('vyroba.lock','a+');ohlaseno=False
  while True:
   try:
    if os.name=='nt':
     import msvcrt;self.f.seek(0);msvcrt.locking(self.f.fileno(),msvcrt.LK_NBLCK,1)
    else:
     import fcntl;fcntl.flock(self.f,fcntl.LOCK_EX|fcntl.LOCK_NB)
    return self
   except OSError:
    if not ohlaseno:log('Čekám, až doběhne jiná výroba v této složce…');ohlaseno=True
    with L:S['stav']='ceka na jinou vyrobu'
    time.sleep(10)
 def __exit__(self,*a):
  try:
   if os.name=='nt':
    import msvcrt;self.f.seek(0);msvcrt.locking(self.f.fileno(),msvcrt.LK_UNLCK,1)
   else:
    import fcntl;fcntl.flock(self.f,fcntl.LOCK_UN)
  except OSError:pass
  self.f.close()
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
def moderatori():
 # 2.68: žádný seznam v programu – kdo má složku moderatorky/<id>/ a hlas, ten se vyrábí
 import hlas27
 return hlas27.pripraveni()
def duvod(x):
 if x['host'] not in moderatori():return 'moderátor '+x['host']+' nemá portrét nebo hlas'

 if not x['text'].strip():return 'prázdný text'
 if not re.fullmatch('[a-z0-9]{16}',x['id']):return 'neplatné ID'
 if len(x['text'])>550:return 'text nad 550 znaků'
 if len(x['title'])>155:return 'titulek nad 155 znaků'
 return None
def spust(args,limit=None):
 # při překročení limitu ukončí celý strom procesů (i FFmpeg spuštěný renderem nebo režií)
 kw=dict(creationflags=sp.CREATE_NEW_PROCESS_GROUP) if os.name=='nt' else dict(start_new_session=True)
 pr=sp.Popen(args,stdout=sp.PIPE,stderr=sp.PIPE,text=True,encoding='utf8',errors='replace',**kw)
 try:out,err=pr.communicate(timeout=limit)
 except sp.TimeoutExpired:
  if os.name=='nt':sp.run(['taskkill','/T','/F','/PID',str(pr.pid)],capture_output=True)
  else:
   import signal
   try:os.killpg(pr.pid,signal.SIGKILL)
   except OSError:pass
  pr.communicate()
  raise RuntimeError(f'{Path(args[-1]).name}: překročen časový limit {round(limit)} s (proces ukončen)')
 return sp.CompletedProcess(args,pr.returncode,out,err)
def run(args,limit=None):
 r=spust(args,limit)
 for line in r.stderr.splitlines():
  if line.startswith(('GPU:', 'Kodek:', 'Gesta', 'Hotovo:', 'Střih', 'NVENC', 'Úloha', 'Čistý')):log(line)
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
 if misto_gb()<MIN_MISTO_GB:raise RuntimeError(f'Málo místa na disku ({misto_gb():.1f} GB, potřeba {MIN_MISTO_GB} GB)')
 casy={}
 krok('hlas');t1=time.time();run([sys.executable,'hlas27.py'],limit=int(os.getenv('NTV_LIMIT_HLAS','600')));casy['hlas']=time.time()-t1
 with wave.open('hlas25.wav') as w:delka=w.getnframes()/w.getframerate()
 # limit renderu: 3 min + 20× délka pořadu (RTX zvládá kolem 0,1×, CPU llvmpipe kolem 3×)
 lim=int(os.getenv('NTV_LIMIT_RENDER','0')) or 180+20*delka
 krok('render');t1=time.time()
 exe=os.getenv('NTV_RENDER') or ('../ntv-render/target/release/ntv-render'+('.exe' if os.name=='nt' else ''))
 job=dict(moderatorka='../moderatorky/'+x['host'],zvuk='hlas25.wav',hlasky='hlasky25.json',vystup='studio.mp4',prubeh='prubeh.json',oznaceni_ai=False,fps=int(os.getenv('NTV_FPS','50')),vyska=int(os.getenv('NTV_HEIGHT','1080')))
 Path('uloha25.json').write_text(json.dumps(job),encoding='utf8')
 for f in ('test.mp4','test-web.mp4','uloha29.json'):Path(f).unlink(missing_ok=True)
 # 2.9: grafika a střih na GPU v jednom průchodu; při chybě nebo video podkladu dosavadní CPU cesta 2.8
 r=spust([sys.executable,'rezie29.py'],300)
 if r.returncode not in (0,3):log(r.stderr[-1500:]);raise RuntimeError('Režie: '+((r.stderr or r.stdout or 'chyba').strip().splitlines() or ['chyba'])[-1][:300])
 gpu=r.returncode==0 and Path('uloha29.json').exists()
 if gpu:
  try:log('Střih pořadu 16:9 na GPU');run([exe,'uloha29.json'],limit=lim)
  except RuntimeError as ex:log('GPU střih selhal, přepínám na CPU: '+str(ex));gpu=False;Path('test.mp4').unlink(missing_ok=True);Path('test-web.mp4').unlink(missing_ok=True)
 if not gpu:
  log('Střih pořadu 16:9 na CPU (2.8) – bez čistého obrazu pro web')
  run([exe,'uloha25.json'],limit=lim)
  run([sys.executable,'rezie28.py'],limit=lim)
 Path('studio.mp4').unlink(missing_ok=True)
 casy['render']=time.time()-t1
 krok('kontrola')
 def stopy(f):
  q=json.loads(sp.check_output(['ffprobe','-v','error','-show_entries','stream=codec_name,duration','-of','json',f],timeout=60))['streams']
  if len(q)!=2 or any('duration' not in i for i in q) or set(i['codec_name'] for i in q)!={'aac','h264'} or abs(float(q[0]['duration'])-float(q[1]['duration']))>.2:raise ValueError('Chyba stop '+f)
  return q
 q=stopy('test.mp4')
 web=Path('test-web.mp4').exists()
 if web:stopy('test-web.mp4')
 Path('plan28.json').replace(dest.with_suffix('.json'))
 if web:Path('test-web.mp4').replace(dest.with_name(e['key']+'-web.mp4'))
 Path('test.mp4').replace(dest)
 z={'key':e['key'],'id':e['id'],'title':e['title'],'trvani':round(time.time()-t0,1),'casy':{k:round(v,1) for k,v in casy.items()},'strih':'gpu' if gpu else 'cpu','web':web,'delka':round(float(q[0]['duration']),2),'velikost':dest.stat().st_size,'cas':round(time.time())}
 with open('vystup/denik.jsonl','a',encoding='utf8') as f:f.write(json.dumps(z,ensure_ascii=False)+'\n')
 if CHYBY.pop(e['key'],None):uloz_chyby()
 with L:e.update(z);e['stav']='hotovo';S['aktualni']=None
 log(f"Hotovo {dest.name}: {z['delka']} s videa za {z['trvani']} s (hlas {z['casy']['hlas']} s, render a střih {z['casy']['render']} s, střih {z['strih'].upper()}{', + čistý obraz pro web' if web else ''})")
VERZE_OBRAZU='2.55 stala skladba '+os.getenv('NTV_SKLADBA','stala')+' meritko '+os.getenv('NTV_MERITKO','0.75')+' temata '+hashlib.sha256(open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'temata_pozadi.json'),'rb').read()).hexdigest()[:8]
def fronta_studia():
 """2.51: zprávy, které majitel ve Studiu poslal k výrobě videa (s vybranou moderátorkou). Bez klíče nebo sítě = prázdná fronta."""
 import urllib.request as ur
 sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'hlasy-moderatorek'))
 import hlasy_moderatorek as hl
 cfg=hl.nastaveni()
 if not cfg['klic']:return []
 if not (cfg['url'].startswith('https://') or cfg['url'].startswith('http://127.0.0.1')):raise ValueError('Adresa webu musí být https')
 req=ur.Request(cfg['url']+'/api/vysilani.php?a=vyroba_fronta',headers={'X-NTV-Key':cfg['klic']})
 with ur.urlopen(req,timeout=35) as f:d=json.loads(f.read(10000000))
 if not d.get('ok'):raise ValueError(d.get('error') or 'server odmítl frontu')
 out=[]
 for x in d['items']:
  if x.get('host') in moderatori() and re.fullmatch('[a-z0-9]{16}',str(x.get('id',''))):out.append(dict(x,_fronta=True))
 return out
def moderator_sachu():
 """2.61: nastaveni.ini [sachy] moderator = vaclav → šachové pořady uvádí moderátor šachů. Použije se jen, když je
 moderátor úplně připravený (portrét, maska, tvar.json) a má vlastní hlas (profil v hlas27); jinak beze změny."""
 import configparser
 c=configparser.ConfigParser();c.read(Path(__file__).resolve().parents[1]/'hlasy-moderatorek'/'nastaveni.ini',encoding='utf-8')
 m=c.get('sachy','moderator',fallback='').strip().lower()
 if not m:return None
 d=Path(__file__).resolve().parents[1]/'moderatorky'/m
 try:
  import hlas27;hlas_ok=m in hlas27.profily()
 except Exception:hlas_ok=False
 if all((d/f).is_file() for f in ('portret.png','maska.png','tvar.json')) and hlas_ok:return m
 log(f'Moderátor šachů {m} ještě není připravený (portrét, maska, tvar.json nebo hlas) – šachy uvádí moderátorka.')
 return None
def spoj_frontu(items,fronta):
 """Fronta Studia první (v pořadí zadání), s moderátorkou podle volby majitele; ostatní zprávy beze změny za ní."""
 f={x['id']:x for x in fronta}
 out=[f[x['id']] for x in fronta]+[x for x in items if x['id'] not in f]
 m=moderator_sachu()
 if m:
  for x in out:
   if x.get('c')=='sachy' and not x.get('_fronta'):x['host']=m
 return out
def cycle(items,vse):
 D=denik();fr=[]
 for x in items:
  # 2.51: zpráva z fronty Studia má v klíči i moderátorku (jiná moderátorka = nové video, staré se nepoužije)
  # 2.53: VERZE_OBRAZU v klíči – po změně vzhledu (menší moderátorka) se videa vyrobí a nahrají znovu
  key=x['id']+'-'+hashlib.sha256((VERZE_OBRAZU+'\n'+x['title']+'\n'+x['text']+('\n'+x['host'] if x.get('_fronta') or x.get('c')=='sachy' else '')).encode()).hexdigest()[:12]
  e={'key':key,'id':x['id'],'title':x['title'],'host':x['host'],'c':x.get('c',''),'ts':x.get('ts'),'znaky':len(x['title'])+len(x['text']),'stav':'ceka','duvod':None,'fronta':bool(x.get('_fronta'))}
  r=duvod(x);dest=Path('vystup')/(key+'.mp4')
  if r:e['stav']='preskoceno';e['duvod']=r
  elif dest.exists():e['stav']='hotovo';e.update(D.get(key,{}));e['velikost']=dest.stat().st_size
  elif '--demo' not in sys.argv and CHYBY.get(key,[0])[0]>=3:e['stav']='chyba';e['duvod']=CHYBY[key][1]
  fr.append((e,x))
 with L:S['fronta']=[e for e,_ in fr]
 for e,x in fr:
  if e['stav']!='ceka':continue
  if misto_gb()<MIN_MISTO_GB:
   log(f'Výroba pozastavena: na disku zbývá {misto_gb():.1f} GB (minimum {MIN_MISTO_GB} GB, NTV_MIN_MISTO_GB)');break
  try:
   with Zamek():
    with L:S['stav']='pracuje'
    if (Path('vystup')/(e['key']+'.mp4')).exists():e['stav']='hotovo';continue  # mezitím vyrobila jiná výroba
    try:zpracuj(e,x)
    except Exception:uklid();raise
  except Exception as ex:
   n=CHYBY.get(e['key'],[0])[0]+1;CHYBY[e['key']]=[n,str(ex)];uloz_chyby()
   with L:e['stav']='chyba';e['duvod']=str(ex);S['aktualni']=None
   log(f'Chyba ({n}/3) {e["id"]}: {ex}')
  if not vse:break
 if '--web-video' in sys.argv and '--demo' not in sys.argv and '--data' not in sys.argv:
  # 2.12: čistý obraz k položkám vysílání (jen s parametrem --web-video; zveřejnění zapíná majitel na serveru)
  from prenos import web_video
  for e,x in fr:
   w=Path('vystup')/(e['key']+'-web.mp4')
   if e['stav']!='hotovo' or not w.exists():continue
   try:log('Web video '+e['id']+': '+web_video(x['id'],w))
   except Exception as exc:log('Web video '+e['id']+': '+str(exc)[:160])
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
 if '--archiv' not in sys.argv:
  with Zamek():uklid()
  if CHYBY:log(f'Z minula {len(CHYBY)} chybných zpráv (vystup/chyby.json; po 3 pokusech se přeskakují, smazáním souboru se zkusí znovu)')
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
   elif '--data' in sys.argv:
    # 2.10: skutečná data (Open-Meteo, Lichess) jen pro místní výrobu; NTV_MISTA="Liberec,Turnov"
    import data_dnes
    mista=[m.strip() for m in os.getenv('NTV_MISTA','Liberec').split(',') if m.strip() in data_dnes.MISTA] or ['Liberec']
    items=data_dnes.ziskej(mista,vzor='--vzor' in sys.argv,log=log)
    Path('data_dnes.json').write_text(json.dumps(items,ensure_ascii=False,indent=1),encoding='utf8')
    log('Data – počet pořadů %d: %s'%(len(items),' | '.join(i['title'] for i in items)))
    if not items:raise RuntimeError('Žádná data (zkontrolujte připojení k internetu)')
    once=vse=True
   else:
    with u.urlopen('https://freecztv.online/api/vysilani.php?a=seznam',timeout=35) as f:items=json.loads(f.read(10000000))['items']
    try:
     fr=fronta_studia()
     if fr:log('Fronta Studia: %d zpráv k výrobě videa (%s)'%(len(fr),', '.join(x['host']+': '+x['title'][:40] for x in fr)))
     items=spoj_frontu(items,fr)
    except Exception as exc:log('Fronta Studia nedostupná: '+str(exc)[:160])
   with L:S['stav']='pracuje'
   cycle(items,vse)
   if once and any(e['stav']=='chyba' for e in S['fronta']):raise RuntimeError('Výroba selhala')
   pauza=900
  except Exception as e:
   log(e);S['stav']='chyba'
   if once:raise
   # výpadek sítě nebo serveru: zkusit dřív, nejvýš po 15 minutách
   pauza=180 if isinstance(e,(OSError,ValueError)) else 900
  if once:break
  with L:S['stav']='ceka' if S['stav']!='chyba' else 'chyba';S['dalsi_cyklus']=time.time()+pauza
  TED.wait(pauza);TED.clear()
