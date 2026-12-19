import unittest
import tempfile
from pathlib import Path
from visual_plan30 import plan
from visual_adapter30 import adapt

class AdapterTests(unittest.TestCase):
    def test_pipeline(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d)
            (root/"vlak.jpg").touch()
            asset=dict(file="vlak.jpg",description="vlak",rights_verified=True,credit="Test",license="Test",kind="ILUSTRACE")
            result=adapt({"title":"Test"},plan("Vlak. Prší.",8,[asset],root,[0,4,8]))
            self.assertEqual([s["typ"] for s in result["shots"]],["Obraz","Studio"])
            self.assertEqual(result["shots"][0]["podklad"]["kind"],"ILUSTRACE")
    def test_special(self):
        with self.assertRaises(ValueError):
            adapt({"title":"Test","c":"sachy"},{"version":1,"duration":2,"shots":[]})
    def test_gap(self):
        with self.assertRaises(ValueError):
            adapt({"title":"Test"},{"version":1,"duration":2,"shots":[{"od":1,"do":2,"typ":"Studio"}]})
    def test_unlicensed(self):
        with self.assertRaises(ValueError):
            adapt({"title":"Test"},{"version":1,"duration":2,"shots":[{"od":0,"do":2,"typ":"Obraz","podklad":{}}]})
