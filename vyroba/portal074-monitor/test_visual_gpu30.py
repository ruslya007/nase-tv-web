import unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from visual_gpu30 import compile_strih

class GpuTests(unittest.TestCase):
    def test_composition(self):
        with TemporaryDirectory() as d:
            (Path(d)/"a.png").touch()
            a=dict(file="a.png",rights_verified=True,credit="Test",kind="TEST",license="CC0")
            p={"shots":[{"od":0,"do":4,"typ":"Obraz","podklad":a},{"od":4,"do":8,"typ":"Studio"}]}
            r=compile_strih(p,d)
            self.assertEqual(r["studio"]["intervaly"],[[4,8]])
            self.assertEqual(r["podklady"][0]["konec"],4)
            self.assertEqual(r["sirka"],1280)
    def test_video_rejected(self):
        with TemporaryDirectory() as d:
            (Path(d)/"a.mp4").touch()
            a=dict(file="a.mp4",rights_verified=True,credit="Test",kind="TEST",license="CC0")
            with self.assertRaises(ValueError):
                compile_strih({"shots":[{"od":0,"do":4,"typ":"Obraz","podklad":a}]},d)
    def test_gap(self):
        with self.assertRaises(ValueError):
            compile_strih({"shots":[{"od":1,"do":4,"typ":"Studio"}]},".")

    def test_wall_layouts(self):
        with TemporaryDirectory() as d:
            (Path(d)/"a.png").touch()
            a=dict(file="a.png",rights_verified=True,credit="Test",kind="TEST",license="CC0")
            p={"shots":[{"od":0,"do":4,"typ":"Obraz","podklad":a,"layout":"wall_left"},{"od":4,"do":8,"typ":"Obraz","podklad":a,"layout":"wall_right"},{"od":8,"do":12,"typ":"Studio"}]}
            r=compile_strih(p,d)
            self.assertEqual(r["studio"]["kompozice"][0]["rect"],[0,0,560,720])
            self.assertEqual(r["studio"]["kompozice"][1]["rect"],[720,0,560,720])
            self.assertEqual(r["podklady"][1]["rect"],[0,80,720,510])
            self.assertEqual(r["studio"]["intervaly"],[[0,4],[4,8],[8,12]])
