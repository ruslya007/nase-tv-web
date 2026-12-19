import unittest
from unittest.mock import patch
from tempfile import TemporaryDirectory
from pathlib import Path
from visual_pipeline30 import build
from visual_probe30 import probe

class PipelineTests(unittest.TestCase):
    def test_pipeline(self):
        with TemporaryDirectory() as d:
            root=Path(d)
            (root/"vlak.jpg").touch()
            a=dict(file="vlak.jpg",description="vlak",kind="ILUSTRACE",credit="Test",license="Test",rights_verified=True)
            with patch("visual_probe30.probe",return_value={"width":1280,"height":720}):
                r=build({"title":"Test","text":"Vlak. Prší."},[a,dict(a,rights_verified=False)],root,8,[0,4,8])
            self.assertEqual(r["media_accepted"],1)
            self.assertEqual(r["media_rejected"],1)
            self.assertEqual([s["typ"] for s in r["preview"]["shots"]],["Obraz","Studio"])
    def test_missing(self):
        with TemporaryDirectory() as d:
            self.assertIsNone(probe({"file":"missing.jpg"},d))
    def test_no_ffprobe(self):
        with TemporaryDirectory() as d:
            (Path(d)/"a.jpg").touch()
            with patch("visual_probe30.subprocess.run",side_effect=FileNotFoundError):
                self.assertIsNone(probe({"file":"a.jpg"},d))
