import tempfile
import unittest
from pathlib import Path
from PIL import Image
from quality import candidate,inspect_image

class QualityTests(unittest.TestCase):
    def test_decode_and_topic(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d)
            Image.new("RGB",(1344,768)).save(root/"dakar.png")
            a=dict(file="dakar.png",category="sport",topic="dakar",kind="ILUSTRACE AI",credit="NTV",license="test",rights_verified=True,review_required=False)
            self.assertTrue(candidate(a,root,"sport","dakar")["ok"])
            self.assertFalse(candidate(a,root,"sport","hokej")["ok"])
            a["review_required"]=True
            self.assertFalse(candidate(a,root,"sport","dakar")["ok"])
    def test_invalid_and_small(self):
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/"bad.png"
            p.write_bytes(b"not an image")
            self.assertFalse(inspect_image(p)["ok"])
            Image.new("RGB",(100,100)).save(p)
            self.assertFalse(inspect_image(p)["ok"])
