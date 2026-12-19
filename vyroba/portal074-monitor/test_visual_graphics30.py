import tempfile
import unittest
from pathlib import Path
from PIL import Image
from visual_graphics30 import overlays,presenter_name,BAR

class GraphicsTests(unittest.TestCase):
    def test_export_and_clean_1080p(self):
        with tempfile.TemporaryDirectory() as d:
            preview={"title":"Zpráva o Dakaru","shots":[
                {"od":0,"do":2,"typ":"Obraz","podklad":{"kind":"ILUSTRACE AI","credit":"Redakce","license":"CC BY"}},
                {"od":2,"do":4,"typ":"Studio","podklad":None}
            ]}
            export=overlays(preview,d,"tereza")
            web=overlays(preview,d,"tereza",clean=True)
            self.assertEqual(len(export),2)
            self.assertEqual(len(web),2)
            with Image.open(export[0]["soubor"]) as im:
                self.assertEqual(im.size,(1920,1080))
                self.assertEqual(im.getpixel((1,1)),BAR)
            with Image.open(web[0]["soubor"]) as im:
                self.assertEqual(im.size,(1920,1080))
                self.assertEqual(im.getpixel((1,1)),(0,0,0,0))
                self.assertEqual(im.getpixel((1,1079)),(0,0,0,0))
                self.assertGreater(im.getpixel((1550,180))[3],0) # AI badge above safe area
            self.assertEqual(presenter_name("tereza"),"Tereza")
            self.assertEqual(presenter_name("viktorie"),"Viktorie")
            self.assertEqual(presenter_name("klara"),"Klára")
    def test_export_720p(self):
        with tempfile.TemporaryDirectory() as d:
            files=overlays({"title":"Test","shots":[{"od":0,"do":1,"typ":"Studio"}]},d,"tereza",width=1280,height=720)
            with Image.open(files[0]["soubor"]) as im:
                self.assertEqual(im.size,(1280,720))
