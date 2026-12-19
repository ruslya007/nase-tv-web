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
                r=build({"title":"Test","text":"Vlak. Prší.","spoken_text":"Vlak. Prší."},[a,dict(a,rights_verified=False)],root,8,[0,4,8])
            self.assertEqual(r["media_accepted"],1)
            self.assertEqual(r["media_rejected"],1)
            self.assertEqual([s["typ"] for s in r["preview"]["shots"]],["Obraz","Obraz"])
    def test_missing(self):
        with TemporaryDirectory() as d:
            self.assertIsNone(probe({"file":"missing.jpg"},d))
    def test_no_ffprobe(self):
        with TemporaryDirectory() as d:
            (Path(d)/"a.jpg").touch()
            with patch("visual_probe30.subprocess.run",side_effect=FileNotFoundError):
                self.assertIsNone(probe({"file":"a.jpg"},d))

    def test_speech_voiceover_and_tts_starts(self):
        with TemporaryDirectory() as d:
            root=Path(d)
            article=dict(title="Rallye Dakar",text="Kamion dorazil. Posádka pokračuje.",
                         voiceover="Zde začíná Dakar. Kamion dorazil. Posádka pokračuje.")
            with patch("visual_probe30.probe",return_value={"width":1280,"height":720}):
                r=build(article,[],root,10.1,[0.35,3.8,7.2])
            self.assertEqual(len(r["preview"]["shots"]),3)
            self.assertEqual([x["od"] for x in r["preview"]["shots"]],[0.0,3.8,7.2])
            self.assertEqual(r["preview"]["shots"][-1]["do"],10.1)
    def test_wrong_speech_count_rejected(self):
        with TemporaryDirectory() as d:
            with self.assertRaisesRegex(ValueError,"Sentence count"):
                build({"title":"Test","spoken_text":"Jedna. Dvě. Tři."},[],d,10,[0.35,5])
