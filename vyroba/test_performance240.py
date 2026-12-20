import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest

from PIL import Image
from editor237 import draft, save, split
from performance240 import mux, prepare, render, stream, verify


class Performance(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        tmp = tempfile.TemporaryDirectory()
        cls.addClassCleanup(tmp.cleanup)
        cls.root = Path(tmp.name)
        cls.source = cls.root / "speaker.mp4"
        cls.scene = draft()["scene"]
        cls.scene["duration"] = cls.scene["shots"][0]["end"] = 0.3
        split(cls.scene, 0, 0.1, 50)
        split(cls.scene, 1, 0.2, 50)
        cls.scene["shots"][1]["actors"] = []
        folder = cls.root / "moderatorky" / "tereza"
        folder.mkdir(parents=True)
        Image.new("RGB", (60, 90), "white").save(folder / "portret.png")
        Image.new("L", (60, 90), 255).save(folder / "maska.png")
        save(cls.root / "scene.json", cls.scene)
        colors = [bytes(rgb) * (60*90*5) for rgb in [(255,0,0), (0,255,0), (0,0,255)]]
        subprocess.run(["ffmpeg", "-v", "error", "-f", "rawvideo", "-pix_fmt", "rgb24",
                        "-s", "60x90", "-r", "50", "-i", "pipe:0", "-f", "lavfi", "-i",
                        "sine=frequency=440:duration=0.3", "-c:v", "libx264", "-pix_fmt",
                        "yuv420p", "-c:a", "aac", cls.source], input=b"".join(colors), check=True)

    def test_clock(self):
        self.assertEqual(prepare(self.scene, self.root, "tereza", 50), (15, (60,90)))
        self.assertEqual(verify(self.source, 50, 15), (60,90))
        for args in [(25,15), (50,14)]:
            with self.assertRaises(ValueError):
                verify(self.source, *args)

    def test_pipe(self):
        path = self.root / "frames.rgb"
        stream(self.source, (60,90), [sys.executable, "-c",
               "import sys,pathlib;pathlib.Path(sys.argv[1]).write_bytes(sys.stdin.buffer.read())", path])
        data = path.read_bytes()
        stride = 60*90*3
        self.assertEqual(len(data), stride*15)
        for i in range(15):
            self.assertGreater(data[i*stride+i//5], 230)

    def test_mux(self):
        video = self.root / "silent.mp4"
        subprocess.run(["ffmpeg", "-v", "error", "-i", self.source, "-an", "-vf",
                        "scale=1920:1080", "-c:v", "libx264", video], check=True)
        mux(video, self.source, self.root / "mux.mp4", 50, 15)

    @unittest.skipUnless(os.environ.get("SCENA238"), "Rust executable required")
    def test_rust_return_from_cutaway(self):
        video = self.root / "render.mp4"
        render(self.root / "scene.json", self.root, "tereza", self.source, video, 50,
               os.environ["SCENA238"])
        raw = subprocess.check_output(["ffmpeg", "-v", "error", "-i", video,
                                       "-vf", "crop=2:2:960:540", "-pix_fmt", "rgb24",
                                       "-f", "rawvideo", "-"])
        self.assertGreater(raw[0], 220)
        self.assertLess(raw[2], 40)
        self.assertGreater(min(raw[60:63]), 120)
        self.assertGreater(raw[122], 220)
        self.assertLess(raw[121], 40)
