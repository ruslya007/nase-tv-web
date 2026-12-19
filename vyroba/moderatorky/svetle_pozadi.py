"""Vyřízne moderátorku z portrétu (BiRefNet-portrait přes rembg) a položí ji na světlé bílomodré studio."""
import sys,random
from pathlib import Path
import numpy as np
from PIL import Image,ImageDraw,ImageFilter
from rembg import remove,new_session
S=new_session('isnet-general-use')
def studio(w,h,seed):
    rnd=random.Random(seed)
    y=np.linspace(0,1,h)[:,None]
    top=np.array([246,250,255]);bot=np.array([206,224,246])
    g=(top+(bot-top)*y[...,None]).repeat(w,1).astype(np.uint8)
    im=Image.fromarray(g,'RGB')
    o=Image.new('L',(w//4,h//4),0);d=ImageDraw.Draw(o)
    for _ in range(14):  # měkká světla studia
        x,yy,r=rnd.uniform(0,w/4),rnd.uniform(0,h/4*.7),rnd.uniform(8,40)
        d.ellipse((x-r,yy-r,x+r,yy+r),fill=rnd.randint(60,140))
    o=o.filter(ImageFilter.GaussianBlur(10)).resize((w,h),Image.BILINEAR)
    im.paste(Image.new('RGB',(w,h),(255,255,255)),(0,0),o)
    d=ImageDraw.Draw(im,'RGBA')   # jemné modré panely v pozadí
    for k in range(5):
        x=w*(.08+k*.21);d.rectangle((x,h*.18,x+w*.13,h*.82),fill=(120,165,225,22))
    return im.filter(ImageFilter.GaussianBlur(3))
for src in sys.argv[1:]:
    p=Path(src);im=Image.open(p).convert('RGB')
    # maska + doladění na okrajích (alpha matting) a odhad čisté barvy popředí (bez barvy noční scény)
    rgba=remove(im,session=S,alpha_matting=True,alpha_matting_foreground_threshold=235,alpha_matting_background_threshold=20,alpha_matting_erode_size=12)
    a=np.array(rgba.split()[-1]).astype(np.float32)/255
    from pymatting import estimate_foreground_ml
    fg=estimate_foreground_ml(np.array(im).astype(np.float64)/255,a.astype(np.float64))*255
    bg=np.array(studio(*im.size,p.parent.name)).astype(np.float32)
    out=fg*a[...,None]+bg*(1-a[...,None])
    Image.fromarray(out.clip(0,255).astype(np.uint8)).save(p.with_name('portret_den.png'))
    Image.fromarray((a*255).astype(np.uint8)).save(p.with_name('maska.png'))
    print('hotovo',p.parent.name,flush=True)
