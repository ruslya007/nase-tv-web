"""Vlastní pozadí pro předpověď počasí podle WMO kódu (2.11): jasno, polojasno, zataženo, mlha, déšť, sníh, bouřka.
Kreslí se programem (žádné cizí fotografie ani AI), výsledek 1920×1080 JPEG do media/grafika/."""
import random
from pathlib import Path
from PIL import Image,ImageDraw,ImageFilter
W,H=1920,1080
def druh(kody):
    """Nejvýraznější jev ze tří časů předpovědi."""
    def k(c):
        c=int(c)
        if c>=95:return 6,'bourka'
        if c in (71,73,75,77,85,86):return 5,'snih'
        if 51<=c<=67 or 80<=c<=82:return 4,'dest'
        if c in (45,48):return 3,'mlha'
        if c==3:return 2,'zatazeno'
        if c in (1,2):return 1,'polojasno'
        return 0,'jasno'
    return max(k(c) for c in kody)[1]
OBLOHA={'jasno':((120,180,236),(214,234,252)),'polojasno':((132,182,230),(220,236,250)),'zatazeno':((168,188,212),(226,234,244)),
        'mlha':((200,212,224),(238,242,247)),'dest':((150,174,204),(214,226,240)),'snih':((176,198,226),(238,244,252)),'bourka':((128,152,190),(200,214,234))}
# 2.12: jen světlé bílomodré tóny – žádná tmavá obloha ani u deště a bouřky
def _gradient(top,bot):
    g=Image.new('RGB',(1,H))
    for y in range(H):
        t=y/(H-1);g.putpixel((0,y),tuple(round(a+(b-a)*t) for a,b in zip(top,bot)))
    return g.resize((W,H))
def _mraky(im,rnd,n,barva,alfa,vyska=(0,.55)):
    # měkké mraky: elipsy kreslené ve čtvrtinovém rozlišení a rozmazané
    m=Image.new('L',(W//4,H//4),0);d=ImageDraw.Draw(m)
    for _ in range(n):
        cx=rnd.uniform(-.1,1.1)*W/4;cy=rnd.uniform(*vyska)*H/4;r=rnd.uniform(25,70)
        for _ in range(6):
            ox,oy=rnd.uniform(-1.6,1.6)*r,rnd.uniform(-.35,.35)*r;rr=r*rnd.uniform(.5,1)
            d.ellipse((cx+ox-rr,cy+oy-rr*.6,cx+ox+rr,cy+oy+rr*.6),fill=alfa)
    m=m.filter(ImageFilter.GaussianBlur(9)).resize((W,H),Image.BILINEAR)
    im.paste(Image.new('RGB',(W,H),barva),(0,0),m)
def _slunce(im,x,y,sila=1.):
    m=Image.new('L',(W//4,H//4),0);d=ImageDraw.Draw(m)
    for r,a in ((90,40),(55,80),(30,170),(18,255)):
        d.ellipse((x/4-r,y/4-r,x/4+r,y/4+r),fill=round(a*sila))
    m=m.filter(ImageFilter.GaussianBlur(6)).resize((W,H),Image.BILINEAR)
    im.paste(Image.new('RGB',(W,H),(255,226,150)),(0,0),m)
def pozadi(kody,cesta,seed=0):
    typ=druh(kody);rnd=random.Random(f'{seed}-{typ}')
    im=_gradient(*OBLOHA[typ])
    if typ=='jasno':_slunce(im,W*.78,H*.22)
    if typ=='polojasno':_slunce(im,W*.74,H*.24,.85);_mraky(im,rnd,9,(214,224,236),190,(.1,.6))
    if typ in ('zatazeno','dest','snih','bourka'):
        _mraky(im,rnd,18,(214,224,238) if typ!='bourka' else (176,192,218),215,(-.05,.5))
        _mraky(im,rnd,10,(236,242,250) if typ!='bourka' else (196,208,230),150,(.05,.45))
    if typ=='mlha':
        m=Image.new('L',(W//4,H//4),0);d=ImageDraw.Draw(m)
        for k in range(9):
            y=rnd.uniform(.25,1)*H/4;d.rectangle((0,y,W/4,y+rnd.uniform(8,22)),fill=rnd.randint(90,170))
        m=m.filter(ImageFilter.GaussianBlur(12)).resize((W,H),Image.BILINEAR)
        im.paste(Image.new('RGB',(W,H),(246,248,251)),(0,0),m)
    d=ImageDraw.Draw(im,'RGBA')
    if typ in ('dest','bourka'):
        for _ in range(900):
            x=rnd.uniform(-200,W);y=rnd.uniform(H*.2,H);l=rnd.uniform(25,60)
            d.line((x,y,x+l*.28,y+l),fill=(98,136,190,rnd.randint(70,140)),width=2)
    if typ=='bourka':
        x,y=W*rnd.uniform(.55,.8),H*.28;pts=[(x,y)]
        while y<H*.85:
            x+=rnd.uniform(-60,60);y+=rnd.uniform(40,90);pts.append((x,y))
        for w,a in ((22,50),(9,130),(3,255)):d.line(pts,fill=(255,236,150,a),width=w,joint='curve')
    if typ=='snih':
        vlocky=Image.new('RGBA',(W,H),(0,0,0,0));dv=ImageDraw.Draw(vlocky)
        for _ in range(650):
            x,y=rnd.uniform(0,W),rnd.uniform(0,H);r=rnd.choice((2,2,3,3,4,6,8))
            dv.ellipse((x-r,y-r,x+r,y+r),fill=(255,255,255,rnd.randint(110,230)))
        vlocky=vlocky.filter(ImageFilter.GaussianBlur(1.2))
        im.paste(vlocky,(0,0),vlocky)
    Path(cesta).parent.mkdir(parents=True,exist_ok=True)
    im.save(cesta,quality=88)
    return typ

if __name__=='__main__':
    import sys
    out=Path(sys.argv[1] if len(sys.argv)>1 else 'ab_pocasi')
    for kod in (0,2,3,45,63,73,95):print(pozadi([kod],out/f'{kod}.jpg',1))
