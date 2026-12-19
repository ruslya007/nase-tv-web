import unittest
import wave
from tempfile import TemporaryDirectory
from pathlib import Path
from visual_job30 import build_job

class JobTests(unittest.TestCase):
    def test_job(self):
        with TemporaryDirectory() as d:
            root=Path(d)
            presenter=root/"presenter"
            presenter.mkdir()
            (presenter/"portret.png").touch()
            (presenter/"tvar.json").write_text("{}")
            with wave.open(str(root/"voice.wav"),"wb") as w:
                w.setnchannels(1)
                w.setsampwidth(2)
                w.setframerate(8000)
                w.writeframes(bytes(32000))
            base=dict(moderatorka="presenter",zvuk="voice.wav")
            preview={"shots":[{"od":0,"do":2,"typ":"Studio"}]}
            job=build_job(base,preview,root,root,root/"out")
            self.assertEqual(job["fps"],50)
            self.assertTrue(job["oznaceni_ai"])
            self.assertEqual(job["strih"]["studio"]["intervaly"],[[0,2]])
            self.assertFalse((root/"out").exists())
            preview["shots"][0]["do"]=3
            with self.assertRaises(ValueError):
                build_job(base,preview,root,root,root/"out")
