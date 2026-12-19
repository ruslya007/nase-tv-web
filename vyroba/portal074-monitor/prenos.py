"""Jednosměrný přenos náhledů. Přesměrování by mohlo předat přístupový klíč jinému serveru."""
import os,re,json,hashlib,subprocess,urllib.request as http
from pathlib import Path
class BezPresmerovani(http.HTTPRedirectHandler):
 def redirect_request(self,*args):return None
def upload(file):
 token=os.environ.get('NTV_VIDEO_KEY','')
 if not token:return 'přenos vypnut'
 if not re.fullmatch('[a-f0-9]{64}',token):raise ValueError('Neplatný formát klíče')
 if not re.fullmatch('[a-z0-9]{16}-[a-f0-9]{12}',file.stem) or file.is_symlink():raise ValueError('Chyba identifikátoru')
 if file.stat().st_size>12582912:raise ValueError('MP4 nad 12 MiB')
 data=file.read_bytes()
 digest=hashlib.sha256(data).hexdigest()
 mark=file.with_suffix('.odeslano')
 if mark.exists() and mark.read_text()==digest:return 'potvrzeno'
 info=json.loads(subprocess.check_output(['ffprobe','-v','error','-show_entries','stream=codec_name,duration','-of','json',str(file)],timeout=30))['streams']
 if len(info)!=2 or {s['codec_name'] for s in info}!={'h264','aac'} or not 1<=float(info[0]['duration'])<=180 or abs(float(info[0]['duration'])-float(info[1]['duration']))>.2:raise ValueError('Chyba stop')
 req=http.Request('https://freecztv.online/studio/video075.php?op=upload&id='+file.stem,data,{'Content-Type':'video/mp4','X-NTV-Video':token,'X-NTV-Digest':digest})
 with http.build_opener(BezPresmerovani()).open(req,timeout=90) as r:
  reply=json.loads(r.read(4096))
 if reply.get('id')!=file.stem:raise ValueError('Chybí potvrzení')
 mark.write_text(digest)
 return 'přijato'

def web_video(item_id,file):
 """2.12: nahraje čistý obraz (<klíč>-web.mp4) k položce vysílání. Na webu se zobrazí až po zveřejnění
 majitelem (soubor data/vysilani/video_verejne na serveru). Klíč a adresa z hlasy-moderatorek/nastaveni.ini."""
 import sys
 sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'hlasy-moderatorek'))
 import hlasy_moderatorek as hl
 cfg=hl.nastaveni()
 if not cfg['klic']:return 'chybí klíč výrobny (nastaveni.ini)'
 if not re.fullmatch('[a-z0-9]{16}',item_id) or file.is_symlink() or not file.name.endswith('-web.mp4'):raise ValueError('Chyba identifikátoru')
 if not cfg['url'].startswith('https://') and not cfg['url'].startswith('http://127.0.0.1'):raise ValueError('Adresa musí být https')
 if file.stat().st_size>41943040:raise ValueError('MP4 nad 40 MiB')
 data=file.read_bytes();digest=hashlib.sha256(data).hexdigest()
 mark=file.with_suffix('.web-odeslano')
 if mark.exists() and mark.read_text()==item_id+' '+digest:return 'už odesláno'
 info=json.loads(subprocess.check_output(['ffprobe','-v','error','-show_entries','stream=codec_name,duration','-of','json',str(file)],timeout=30))['streams']
 if len(info)!=2 or {s['codec_name'] for s in info}!={'h264','aac'}:raise ValueError('Chyba stop')
 dur=round(float(info[0]['duration']),2)
 req=http.Request(f"{cfg['url']}/api/vysilani.php?a=video_nahraj&id={item_id}&dur={dur}",data,{'Content-Type':'video/mp4','X-NTV-Key':cfg['klic']})
 with http.build_opener(BezPresmerovani()).open(req,timeout=180) as r:
  reply=json.loads(r.read(4096))
 if not reply.get('ok'):raise ValueError(reply.get('error') or 'server odmítl')
 mark.write_text(item_id+' '+digest)
 return 'nahráno (na webu viditelné)' if reply.get('verejne') else 'nahráno (čeká na zveřejnění majitelem)'
