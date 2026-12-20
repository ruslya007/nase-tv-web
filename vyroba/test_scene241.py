import json
from pathlib import Path
import tempfile
import unittest
from PIL import Image

from scena241 import stage
from rezie222 import planuj
from scena230 import scena_z_planu


class Scene241(unittest.TestCase):
    def test_medium(self):
        article = {"zabery_studia": [{"od": 0, "detail": True}]}
        plan = planuj(article, 10, [], [], True)
        scene = scena_z_planu(plan, 10)
        self.assertEqual(scene["shots"][0]["camera"], "polocelek")
        self.assertEqual(scene["cameras"]["polocelek"]["fov"], 26)
        article["kamery"] = [{"od": 0, "kamera": "left"}]
        self.assertEqual(planuj(article, 10, [], [], True)["kamery"][0]["kamera"], "left")

    def test_calibration(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp).resolve()
            work = root / "work"
            actors = {}
            for key in ("vera", "simona"):
                path = Path("moderatorky") / key
                folder = root / path
                folder.mkdir(parents=True)
                actors[key] = {"portrait": (path / "portret.png").as_posix()}
                Image.new("RGB", (200, 100)).save(folder / "portret.png")
                alpha = Image.new("L", (200, 100))
                alpha.paste(255, (70, 0, 130, 100))
                alpha.save(folder / "maska.png")
                (folder / "tvar.json").write_text('{"hlava":{"stred":[100,40]}}')
            stage(dict(actors=actors, shots=[]), root, work)
            for key in actors:
                folder = work / "moderatorky" / key
                with Image.open(folder / "maska.png") as mask:
                    self.assertEqual(mask.size, (100,100))
                    self.assertGreater(mask.getpixel((19,10)), 0)
                    self.assertEqual(mask.getpixel((19,90)), 0)
                self.assertEqual(json.loads((folder / "tvar.json").read_text())["hlava"]["stred"], [50,40])
                with Image.open(root / "moderatorky" / key / "portret.png") as original:
                    self.assertEqual(original.size, (200,100))
