"""Experimental transparent editorial overlays, using existing Pillow and fonts."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

def overlays(preview, output_dir, presenter=""):
    output_dir=Path(output_dir)
    fonts=Path(__file__).resolve().parent
    regular=ImageFont.truetype(str(fonts/"DejaVuSans.ttf"),22)
    bold=ImageFont.truetype(str(fonts/"DejaVuSans-Bold.ttf"),30)
    def fit(draw,text,font,width):
        text=" ".join(str(text).split())
        if draw.textlength(text,font=font)<=width:
            return text
        while text and draw.textlength(text+"…",font=font)>width:
            text=text[:-1]
        return text+"…"
    layers=[]
    for i,shot in enumerate(preview["shots"]):
        im=Image.new("RGBA",(1280,720),(0,0,0,0))
        d=ImageDraw.Draw(im)
        d.rectangle((0,0,1280,54),fill=(20,44,72,245))
        d.text((24,9),"FreeCZTV  |  EXPERIMENTÁLNÍ NÁHLED",font=bold,fill="white")
        d.rectangle((0,600,1280,720),fill=(20,44,72,245))
        d.text((24,612),fit(d,preview["title"],bold,1230),font=bold,fill="white")
        a=shot.get("podklad")
        credit=(str(a["kind"])+" | "+str(a["credit"])+" | "+str(a["license"])) if a else presenter
        d.text((24,654),fit(d,credit,regular,1230),font=regular,fill="white")
        d.text((24,687),"AI moderátorka a hlas • neveřejný test",font=regular,fill="white")
        path=output_dir/("overlay30_%04d.png"%i)
        with path.open("xb") as f:
            im.save(f,format="PNG")
        layers.append({"soubor":str(path.resolve()),"od":shot["od"],"do":shot["do"]})
    return layers
