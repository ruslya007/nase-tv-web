import tempfile
import unittest
from pathlib import Path
from PIL import Image
from rozsir_portrety import instaluj

class PortraitTests(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root=Path(self.tmp.name)
        self.d=self.root/"tereza"
        self.d.mkdir()
        (self.root/"varianty").mkdir()
        self.original=Image.new("RGB",(128,128),"blue")
        self.original.save(self.d/"portret.png")
        self.variant=self.root/"varianty"/"tereza-1.png"

    def test_valid(self):
        v=Image.new("RGB",(128,192),"white")
        v.paste(self.original,(0,0))
        v.save(self.variant)
        instaluj(self.root,"tereza",1)
        with Image.open(self.d/"portret.png") as im:
            self.assertEqual(im.size,(128,192))
        with Image.open(self.d/"portret_detail.png") as im:
            self.assertEqual(im.tobytes(),self.original.tobytes())

    def test_invalid_preserves_original(self):
        Image.new("RGB",(128,192),"red").save(self.variant)
        before=(self.d/"portret.png").read_bytes()
        with self.assertRaises(ValueError):instaluj(self.root,"tereza",1)
        self.assertEqual(before,(self.d/"portret.png").read_bytes())
        self.assertFalse((self.d/"portret_detail.png").exists())

    def test_invalid_name(self):
        with self.assertRaises(ValueError):instaluj(self.root,"../other",1)

if __name__=="__main__":unittest.main()


class KalibraceTests(unittest.TestCase):
    def test_obdelnik_na_ctverec(self):
        import json, tempfile
        from pathlib import Path
        from PIL import Image
        import rozsir_portrety as rp
        with tempfile.TemporaryDirectory() as t:
            d = Path(t) / "vera"; d.mkdir()
            Image.new("RGB", (1672, 941), (200, 210, 230)).save(d / "portret.png")
            (d / "tvar.json").write_text(json.dumps({"hlava": {"stred": [855, 272], "polomer": [236, 300]},
                "oci": [{"vnejsi": [762, 298], "vnitrni": [823, 303], "duhovka": [791, 295, 12]}], "usta": [865, 430]}))
            dx = rp.kalibruj(Path(t), "vera")
            self.assertEqual(dx, 855 - 470)
            self.assertEqual(Image.open(d / "portret.png").size, (941, 941))
            tv = json.loads((d / "tvar.json").read_text())
            self.assertEqual(tv["usta"], [865 - dx, 430]); self.assertEqual(tv["oci"][0]["duhovka"], [791 - dx, 295, 12])
            self.assertTrue((d / "portret_puvodni.png").exists())
            self.assertEqual(rp.kalibruj(Path(t), "vera"), 0)
