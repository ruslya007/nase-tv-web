from pathlib import Path
import json,re,hashlib,urllib.request,urllib.parse,subprocess
R=Path(__file__).resolve().parent
M=R/'media'
def cache(row):
 p=M/'zdroje'/row['file']
 if not p.is_file():
  if urllib.parse.urlsplit(row['url']).netloc!='upload.wikimedia.org' or not row['url'].startswith('https://'):return
  with urllib.request.urlopen(urllib.request.Request(row['url'],headers={'User-Agent':'FreeCZTV/2.8 (https://freecztv.online)'}),timeout=15) as f:
   data=f.read(20000001)
  if len(data)>20000000 or hashlib.sha256(data).hexdigest()!=row['sha256']:return
  p.parent.mkdir(exist_ok=True);p.write_bytes(data)
 if hashlib.sha256(p.read_bytes()).hexdigest()==row['sha256']:return p
def select(x,text,cat):
 rows=[]
 def add(p,credit,kind,reason,url=''):
  if not p or not p.is_file():return
  try:
   if not subprocess.check_output(['ffprobe','-v','error','-select_streams','v:0','-show_entries','stream=width','-of','csv=p=0',str(p)],timeout=8).strip():return
  except (OSError,subprocess.SubprocessError):return
  rows.append(dict(file=str(p.relative_to(M)),credit=credit,kind=kind,reason=reason,url=url))
 for suffix in ['','-2','-3']:
  for ext in ('.mp4','.jpg','.png'):
   p=M/(x['id']+suffix+ext)
   if p.exists():
    add(p,'FreeCZTV • ověřit práva','REDAKČNÍ PODKLAD','Shoda s ID zprávy')
    break
 if rows:return rows
 if isinstance(x.get('grafika'),str) and re.fullmatch(r'grafika/[0-9a-f]{16}\.jpg',x['grafika']):
  add(M/x['grafika'],'FreeCZTV · grafika podle předpovědi','GRAFIKA','Počasí podle předpovědi')
  if rows:return rows
 if re.search(r'\b(slunovrat\w*|rovnodennost\w*|astronomick\w* zim\w*)',text):
  for row in json.loads((R/'zdroje28.json').read_text()):
   try:add(cache(row),row['by']+' · '+row['license'],'ARCHIV NASA','Astronomie • ilustrační snímek',row['link'])
   except OSError:continue
 if 'dakar' in text and re.search('rally|loprais|kamion',text):
  add(M/'dakar.png','FreeCZTV · fiktivní vůz','ILUSTRACE AI','Rallye Dakar')
 if rows:return rows
 # 0.4.15: schválená ilustrace AI (opt-in) před obecnou ilustrací regionu/rubriky
 try:
  from ilustrace_vyroba import vyber
  r=vyber(x,cat,M)
  if r:add(M/r['file'],r['credit'],r['kind'],r['reason'])
 except Exception:pass
 if rows:return rows
 reg=x.get('reg','')
 if isinstance(reg,str) and re.fullmatch('[A-Z]{2,3}',reg):
  add(M/'regiony'/(reg+'.jpg'),'FreeCZTV · '+reg,'ILUSTRACE','Region portálu')
 if cat!='sachy' and not re.search('hokej|dakar|super-g|biatlon',text):
  add(M/(cat+'.jpg'),'FreeCZTV · '+cat,'ILUSTRACE','Rubrika')
 return rows
