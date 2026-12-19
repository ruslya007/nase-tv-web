"""CLI smoke test: speech-backed preview -> job -> both editable overlay sets."""
import json
import subprocess
import sys
import tempfile
import unittest
import wave
from pathlib import Path
from PIL import Image
from visual_plan30 import plan
from visual_adapter30 import adapt
from visual_speech30 import spoken_text, boundaries

class PreviewIntegrationTests(unittest.TestCase):
    def test_two_outputs_1080p_with_exact_speech(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d)
            media=root/"media"
            media.mkdir()
            Image.new("RGB",(640,360),"#80b6dd").save(media/"sport.png")
            presenter=root/"tereza"
            presenter.mkdir()
            (presenter/"portret.png").touch()
            (presenter/"tvar.json").write_text("{}")
            with wave.open(str(root/"hlas.wav"),"wb") as w:
                w.setnchannels(1);w.setsampwidth(2);w.setframerate(8000)
                w.writeframes(bytes(8000*2*4))
            article={"title":"Dakar","text":"Kamion zvítězil.","voiceover":"Rallye Dakar pokračuje. Kamion dorazil."}
            asset={"file":"sport.png","kind":"ILUSTRACE","description":"sport rallye","tags":["sport"],
                   "credit":"FreeCZTV","license":"interní test","rights_verified":True}
            speech=spoken_text(article)
            cuts=boundaries([.35,2.1],speech,4)
            story=plan(speech,4,[asset],media,cuts)
            preview=adapt(article,story)
            self.assertEqual(len(preview["shots"]),2)
            (root/"preview.preview30.json").write_text(json.dumps({"preview":preview}),encoding="utf-8")
            (root/"uloha25.json").write_text(json.dumps({"moderatorka":"tereza","zvuk":"hlas.wav","host":"tereza"}),encoding="utf-8")
            out=root/"private-preview"
            subprocess.run([sys.executable,str(Path(__file__).with_name("visual_job30.py")),
                str(root/"uloha25.json"),str(root/"preview.preview30.json"),str(media),str(out),
                "--auto-layout"],check=True)
            data=json.loads((out/"experimental30.json").read_text(encoding="utf-8"))
            self.assertFalse(data["oznaceni_ai"])
            self.assertEqual((data["strih"]["sirka"],data["strih"]["vyska"]),(1920,1080))
            self.assertEqual(Path(data["vystup"]).name,"experimental30.mp4")
            self.assertEqual(Path(data["strih"]["cisty"]["vystup"]).name,"experimental30-web.mp4")
            self.assertEqual(len(data["strih"]["vrstvy"]),2)
            self.assertEqual(len(data["strih"]["cisty"]["vrstvy"]),2)
            for layer in data["strih"]["vrstvy"]+data["strih"]["cisty"]["vrstvy"]:
                p=Path(layer["soubor"])
                self.assertTrue(p.is_file())
                with Image.open(p) as im:self.assertEqual(im.size,(1920,1080))
            with Image.open(data["strih"]["cisty"]["vrstvy"][0]["soubor"]) as im:
                self.assertEqual(im.getpixel((1,1))[3],0)
