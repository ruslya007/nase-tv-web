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
