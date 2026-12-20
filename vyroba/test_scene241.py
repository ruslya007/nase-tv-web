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


class Gpu242(unittest.TestCase):
    """2.42: dvě postavy + mediální stěna (3 plochy) – CPU reference a GPU se musí shodovat (NTV_SCENE=compare)."""
    def test_dve_postavy_a_stena(self):
        import os, subprocess, shutil
        if not os.environ.get("SCENA238") or os.environ.get("NTV_SCENE") != "compare":
            self.skipTest("spouští Test241.cmd (NTV_SCENE=compare, SCENA238)")
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp).resolve()
            for key, col in (("tereza", (200, 80, 80)), ("adela", (80, 80, 200))):
                d = root / "moderatorky" / key; d.mkdir(parents=True)
                Image.new("RGB", (64, 64), col).save(d / "portret.png")
                m = Image.new("L", (64, 64), 0); m.paste(255, (8, 0, 56, 64)); m.paste(128, (4, 0, 8, 64)); m.save(d / "maska.png")
            Image.new("RGB", (160, 90), (40, 120, 200)).save(root / "stena.png")
            studio = json.loads((Path(__file__).resolve().parent / "ntv-render/studios/news30.json").read_text(encoding="utf-8"))
            cams = {c["id"]: {k: c[k] for k in ("position", "target", "fov")} for c in studio["cameras"]}
            scene = {"version": 1, "format": "news", "duration": 0.4, "cameras": cams, "studio": {"objects": studio["objects"]},
                     "actors": {"tereza": {"portrait": "moderatorky/tereza/portret.png"}, "adela": {"portrait": "moderatorky/adela/portret.png"}},
                     "shots": [{"start": 0, "end": 0.4, "camera": "wide", "wall": {"asset": "stena.png"},
                                "actors": [{"id": "tereza", "position": [-0.6, 0, -1.25], "yaw": 0}, {"id": "adela", "position": [0.6, 0, -1.25], "yaw": 0}]}]}
            (root / "scene.json").write_text(json.dumps(scene), encoding="utf-8")
            r = subprocess.run([os.environ["SCENA238"], root / "scene.json", root, root / "out.mp4", "10"], capture_output=True, text=True)
            self.assertEqual(r.returncode, 0, r.stderr[-800:])
            self.assertIn("mae=", r.stderr)


class Pohyb243(unittest.TestCase):
    """2.43: herec se posouvá po dráze; CPU reference = GPU (compare); poloha v prvním a posledním snímku."""
    def test_draha_compare(self):
        import os, subprocess
        if not os.environ.get("SCENA238") or os.environ.get("NTV_SCENE") != "compare":
            self.skipTest("spouští Test241.cmd (NTV_SCENE=compare, SCENA238)")
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp).resolve()
            d = root / "moderatorky" / "tereza"; d.mkdir(parents=True)
            Image.new("RGB", (64, 64), (230, 20, 20)).save(d / "portret.png")
            Image.new("L", (64, 64), 255).save(d / "maska.png")
            studio = json.loads((Path(__file__).resolve().parent / "ntv-render/studios/news30.json").read_text(encoding="utf-8"))
            cams = {c["id"]: {k: c[k] for k in ("position", "target", "fov")} for c in studio["cameras"]}
            scene = {"version": 1, "format": "news", "duration": 1.0, "cameras": cams, "studio": {"objects": studio["objects"]},
                     "actors": {"tereza": {"portrait": "moderatorky/tereza/portret.png"}},
                     "shots": [{"start": 0, "end": 1.0, "camera": "wide",
                                "actors": [{"id": "tereza", "position": [-2.4, 0, -1.25], "yaw": 0,
                                            "track": [{"time": 0, "position": [-2.4, 0, -1.25]}, {"time": 1.0, "position": [0, 0, -1.25]}]}]}]}
            (root / "scene.json").write_text(json.dumps(scene), encoding="utf-8")
            out = root / "out.mp4"
            r = subprocess.run([os.environ["SCENA238"], root / "scene.json", root, out, "10"], capture_output=True, text=True)
            self.assertEqual(r.returncode, 0, r.stderr[-800:])
            xs = []
            for n in (0, 9):
                raw = subprocess.check_output(["ffmpeg", "-v", "error", "-i", str(out), "-vf", f"select=eq(n\\,{n})", "-frames:v", "1",
                                               "-f", "rawvideo", "-pix_fmt", "rgb24", "-"])
                img = Image.frombytes("RGB", (1920, 1080), raw)
                red = [x for x in range(0, 1920, 4) for y in range(300, 800, 8) if (lambda p: p[0] > 170 and p[1] < 90)(img.getpixel((x, y)))]
                self.assertTrue(red, f"herec není vidět ve snímku {n}")
                xs.append(sum(red) / len(red))
            self.assertLess(xs[0], 900); self.assertGreater(xs[1], xs[0] + 250)   # zleva ke středu
