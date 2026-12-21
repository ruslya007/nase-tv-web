#!/usr/bin/env python3
"""Sestavení webu Naše TV ze zdrojů v src/ (čitelný kód) do nasazovaných souborů.
src/index.html          -> index.html          (vložené <script> se minifikují)
src/studio/index.php    -> studio/index.php
src/assets/svgplayer.js -> assets/svgplayer.js (+ ?v=otisk do obou stránek)
Použití: python3 tools/sestav.py   (potřebuje Node: npm i terser v adresáři tools/ nebo globálně)
Volba --zdroj vytvoří src/ zpětně z nasazených souborů (formátování přes prettier)."""
import json,re,sys,os,subprocess,hashlib,pathlib
R=pathlib.Path(__file__).resolve().parent.parent
BIN=pathlib.Path(os.environ.get('NTV_NODE_BIN',R/'tools/node_modules/.bin'))
def tool(n):
    p=BIN/n
    return str(p) if p.exists() else n
SCRIPT=re.compile(r'(<script(?![^>]*\bsrc=)[^>]*>)(.*?)(</script>)',re.S)
def run(cmd,data):
    r=subprocess.run(cmd,input=data.encode(),capture_output=True)
    if r.returncode:sys.exit('Chyba: '+' '.join(cmd[:1])+'\n'+r.stderr.decode()[-2000:])
    return r.stdout.decode()
def pretty(js):return run([tool('prettier'),'--parser','babel','--print-width','110'],js)
def mini(js):return run([tool('terser'),'-c','-m'],js).rstrip(';\n')+';' if js.strip() else js
def each_script(html,fn):
    return SCRIPT.sub(lambda m:m[1]+(fn(m[2]) if m[2].strip() else m[2])+m[3],html)
PAGES=['index.html','studio/index.php']
def zdroj():
    for p in PAGES:
        s=(R/p).read_text(encoding='utf-8');o=R/'src'/p;o.parent.mkdir(parents=True,exist_ok=True)
        o.write_text(each_script(s,lambda js:'\n'+pretty(js)),encoding='utf-8');print('src/'+p)
    o=R/'src/assets/svgplayer.js';o.parent.mkdir(parents=True,exist_ok=True)
    o.write_text(pretty((R/'assets/svgplayer.js').read_text(encoding='utf-8')),encoding='utf-8');print('src/assets/svgplayer.js')
def sestav():
    M=json.loads((R/'assets/moderatori.json').read_text(encoding='utf-8'))['moderatori']
    for s in('specialni-projekty','dovolena','propusteni'):   # neaktivní: stav určuje složka
        for f in sorted((R/'assets/moderatori/neaktivni'/s).glob('*.json')):M.append({**json.loads(f.read_text(encoding='utf-8')),'stav':s})
    mod=json.dumps(M,ensure_ascii=False)
    sp=mini((R/'src/assets/svgplayer.js').read_text(encoding='utf-8').replace('__MODERATORI__',mod))
    (R/'assets/svgplayer.js').write_text(sp,encoding='utf-8');hv=hashlib.md5(sp.encode()).hexdigest()[:8]
    for p in PAGES:
        s=each_script((R/'src'/p).read_text(encoding='utf-8'),mini)
        s=re.sub(r'svgplayer\.js\?v=[0-9a-f]+','svgplayer.js?v='+hv,s)
        (R/p).write_text(s,encoding='utf-8');print(p,len(s.encode()),'B')
    print('assets/svgplayer.js',len(sp.encode()),'B, v='+hv)
if __name__=='__main__':zdroj() if '--zdroj' in sys.argv else sestav()
