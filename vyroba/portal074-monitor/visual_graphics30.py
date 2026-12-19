"""White-blue overlays for export + safe-zone clean web output (FreeCZTV 2.12)."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

BAR=(47,95,179,255)       # #2F5FB3, medium blue
PANEL=(238,244,251,244)   # #EEF4FB
WHITE=(255,255,255,255)
INK=(30,36,64,255)        # text only
KNOWN={"tereza":"Tereza","klara":"Klára","eva":"Eva","viktorie":"Viktorie",
       "simona":"Simona","adela":"Adéla","vera":"Věra"}

def presenter_name(identifier):
    return KNOWN.get(str(identifier).lower(),str(identifier).replace("_"," ").title())

def voice_credit(presenter):
    return f"AI moderátorka {presenter_name(presenter)} a hlas Kasandra v3 · Ondřej Šimek · CC BY 4.0"

def overlays(preview, output_dir, presenter="", *, clean=False, width=1920, height=1080):
    """Create one overlay per sentence. Both sets use SAME canvas and timestamps."""
    if (width,height) not in ((1280,720),(1920,1080)):
        raise ValueError("Only 720p or 1080p 16:9 output supported")
    output_dir=Path(output_dir)
    fonts=Path(__file__).resolve().parent
    scale=width/1280
    regular=ImageFont.truetype(str(fonts/"DejaVuSans.ttf"),max(1,round(18*scale)))
    small=ImageFont.truetype(str(fonts/"DejaVuSans.ttf"),max(1,round(15*scale)))
    bold=ImageFont.truetype(str(fonts/"DejaVuSans-Bold.ttf"),max(1,round(30*scale)))
    def rect(d,xy,fill):
        d.rectangle(tuple(round(x*scale) for x in xy),fill=fill)
    def label(d,xy,text,font,color,maxwidth):
        text=" ".join(str(text).split())
        if d.textlength(text,font=font)>maxwidth*scale:
            while text and d.textlength(text+"…",font=font)>maxwidth*scale:
                text=text[:-1]
            text+="…"
        d.text(tuple(round(x*scale) for x in xy),text,font=font,fill=color)
    name=presenter_name(presenter)
    layers=[]
    for i,shot in enumerate(preview["shots"]):
        im=Image.new("RGBA",(width,height),(0,0,0,0))
        d=ImageDraw.Draw(im)
        asset=shot.get("podklad")
        title=preview["title"]
        if clean:
            # Browser overlays logo, ticker, source and AI host; avoid top 0-100,
            # bottom 633-720 and breaking-news 569-633 in 1280x720 coordinates.
            rect(d,(22,435,1258,552),PANEL)
            label(d,(42,452),title,bold,INK,1170)
            if asset and "AI" in str(asset.get("kind","")).upper():
                rect(d,(1010,108,1260,141),PANEL)
                label(d,(1020,114),"ILUSTRACE AI",small,INK,232)
        else:
            rect(d,(0,0,1280,60),BAR)
            label(d,(32,14),"FreeCZTV  |  EXPERIMENTÁLNÍ NÁHLED",bold,WHITE,1200)
            rect(d,(0,505,1280,660),PANEL)
            label(d,(35,525),title,bold,INK,1200)
            rect(d,(0,661,1280,720),BAR)
            detail=("%s | %s | %s"%(asset["kind"],asset["credit"],asset["license"])) if asset else "Neveřejný test"
            label(d,(28,666),detail,regular,WHITE,1220)
            credit=voice_credit(name)
            if d.textlength(credit,font=small)>1220*scale:
                raise ValueError("Voice attribution does not fit footer")
            label(d,(28,693),credit,small,WHITE,1220)
        filename=("clean30_" if clean else "overlay30_")+("%04d.png"%i)
        path=output_dir/filename
        with path.open("xb") as f:
            im.save(f,format="PNG")
        layers.append({"soubor":str(path.resolve()),"od":shot["od"],"do":shot["do"]})
    return layers
