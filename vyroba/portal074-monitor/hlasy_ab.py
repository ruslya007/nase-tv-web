"""Porovnání výšky hlasu moderátorek: stejná věta ve třech výškách, výsledek v ab/index.html.
Výběr se zapíše ručně do hlasy.json (pole vyska). Nic se neodesílá."""
import json,sys,html,subprocess as sp
from pathlib import Path
here=Path(__file__).resolve().parent
sys.path.insert(0,str(here))
import hlas27
TEXT=('Dobrý večer, vítejte u zpráv FreeCZTV. Dnes nastává zimní slunovrat, nejkratší den roku. '
      'Od zítřka se budou dny zase pomalu prodlužovat. Jaké počasí nás čeká o víkendu?')
JMENA={'adela':'Adéla','tereza':'Tereza','vera':'Věra','simona':'Simona','lucie':'Lucie','zuzana':'Zuzana'}
out=here/'ab';out.mkdir(exist_ok=True)
prof=hlas27.profily()
radky=[]
for host,jm in JMENA.items():
    nyni=prof[host]['vyska']
    varianty=[('nižší – nyní',nyni) if nyni<0 else ('nižší',-1.2),('beze změny',0.0),('vyšší',1.5) if nyni<=0 else ('vyšší – nyní',nyni)]
    bunky=[]
    for popis,v in varianty:
        pcm,rate,_,_=hlas27.namluv(TEXT,host,vyska=v)
        mp3=out/f'{host}_{v:+.2f}.mp3'
        sp.run(['ffmpeg','-v','error','-y','-f','s16le','-ar',str(rate),'-ac','1','-i','pipe:0','-b:a','128k',str(mp3)],input=pcm,check=True)
        bunky.append(f'<td><b>{html.escape(popis)}</b><br>{v:+.2f} půltónu<br><audio controls preload="none" src="{mp3.name}"></audio></td>')
        print(jm,popis,v,flush=True)
    radky.append(f'<tr><th>{jm}<br><small>tempo {prof[host]["tempo"]}</small></th>{"".join(bunky)}</tr>')
(out/'index.html').write_text(f'''<!doctype html><meta charset="utf-8"><title>Hlasy A/B – FreeCZTV</title>
<style>body{{font:16px system-ui,sans-serif;background:#eef4fb;color:#1e2440;margin:2rem}}table{{border-collapse:collapse}}
td,th{{border:1px solid #b9cce6;padding:.8rem;text-align:left;vertical-align:top}}th{{width:8rem}}audio{{width:15rem;margin-top:.4rem}}</style>
<h1>Výška hlasu moderátorek</h1>
<p>Věta: „{html.escape(TEXT)}“</p>
<table>{"".join(radky)}</table>
<p>Vybranou hodnotu zapište do <code>portal074-monitor\\hlasy.json</code> jako <code>vyska</code>. Hlas Kasandra v3, autor Ondřej Šimek, ONNX TigreGotico Lda, CC BY 4.0.</p>''',encoding='utf8')
print('Hotovo:',out/'index.html')
