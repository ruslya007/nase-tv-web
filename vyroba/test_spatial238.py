"""Integration test for the optional Rust binary. No external media needed."""
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

from editor237 import draft, split, save

BINARY = os.environ.get("SCENA238")


@unittest.skipUnless(BINARY, "Set SCENA238 to the compiled executable")
class Spatial(unittest.TestCase):
    def test_video(self):
        from PIL import Image
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            scene = draft()["scene"]
            scene["duration"] = scene["shots"][0]["end"] = 0.2
            split(scene, 0, 0.1, 50)
            scene["shots"][1].update(camera="wall", wall={"asset": "wall.png"})
            directory = root / "moderatorky" / "tereza"
            directory.mkdir(parents=True)
            Image.new("RGB", (90, 135), "red").save(directory / "portret.png")
            Image.new("RGB", (160, 90), "green").save(root / "wall.png")
            mask = directory / "maska.png"
            save(root / "scene.json", scene)
            video = root / "test.mp4"
            cmd = [BINARY, root / "scene.json", root, video, "50"]
            Image.new("L", (1, 1), 255).save(mask)
            self.assertNotEqual(subprocess.run(cmd).returncode, 0)
            self.assertFalse(video.exists())
            self.assertFalse(video.with_suffix(".partial.mp4").exists())
            alpha = Image.new("L", (90, 135), 0)
            alpha.paste(255, (20, 0, 70, 135))
            alpha.save(mask)
            subprocess.run(cmd, check=True)
            info = subprocess.check_output(["ffprobe", "-v", "error", "-show_streams", "-of", "json", video])
            stream, = json.loads(info)["streams"]
            self.assertEqual((stream["width"], stream["height"], stream["nb_frames"],
                              stream["r_frame_rate"]), (1920, 1080, "10", "50/1"))
            raw = subprocess.check_output(["ffmpeg", "-v", "error", "-i", video,
                                           "-f", "rawvideo", "-pix_fmt", "rgb24", "-"])
            def pixel(frame, x, y):
                index = ((frame * 1080 + y) * 1920 + x) * 3
                return tuple(raw[index:index+3])
            self.assertLess(pixel(4, 960, 540)[1], 40)  # red actor
            self.assertGreater(pixel(4, 1050, 540)[1], 120)  # transparent edge
            self.assertGreater(pixel(4, 960, 680)[1], 120)  # desk
            self.assertLess(pixel(5, 960, 540)[0], 40)  # green wall
            self.assertGreater(pixel(5, 960, 540)[1], 90)

    def test_moving_camera(self):
        # A red wall moves from the right edge to the centre of frame.
        from PIL import Image
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            scene = draft()["scene"]
            scene["duration"] = scene["shots"][0]["end"] = 0.3
            scene["shots"][0].update(actors=[], wall={"asset": "red.png"})
            scene["cameras"]["front"]["target"] = [-2.5, 1.45, -1.3]
            split(scene, 0, 0.1, 50)
            scene["shots"][1].update(camera="wall", transition="jizda")
            Image.new("RGB", (160, 90), "red").save(root / "red.png")
            save(root / "scene.json", scene)
            video = root / "move.mp4"
            subprocess.run([BINARY, root / "scene.json", root, video, "50"], check=True)
            data = subprocess.check_output(["ffmpeg", "-v", "error", "-i", video,
                                            "-vf", "scale=160:90", "-f", "rawvideo",
                                            "-pix_fmt", "rgb24", "-"])
            size = 160 * 90 * 3
            self.assertEqual(len(data), size * 15)
            def horizontal_center(frame):
                rgb = data[frame*size:(frame+1)*size]
                columns = [i % 160 for i, (r, g) in enumerate(zip(rgb[0::3], rgb[1::3]))
                           if r > 180 and g < 80]
                self.assertGreater(len(columns), 100)
                return sum(columns) / len(columns)
            self.assertAlmostEqual(horizontal_center(4), horizontal_center(5), delta=2)
            self.assertGreater(horizontal_center(5), horizontal_center(10)+5)
            self.assertGreater(horizontal_center(10), horizontal_center(14)+5)
