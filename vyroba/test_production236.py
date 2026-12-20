import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent / "portal074-monitor"))
from compile236 import compile_preview
from production.manifest import inventory, timeline
from production.profiles import plan, PROFILES
from production.workflow import Job
from scena230 import scena_z_planu


class Production(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name)
        paths = ["moderatorky/tereza/portret.png", "wall.png", "speech.wav"]
        for name in paths:
            file = self.root / name
            file.parent.mkdir(parents=True, exist_ok=True)
            file.write_bytes(name.encode())
        self.scene = scena_z_planu({}, 1, stena="wall.png")
        self.args = dict(scene=self.scene, profile="news", fps=50, root=self.root,
                         assets={p: dict(source="fixture", license="test") for p in paths},
                         cast={"tereza": dict(voice="Kasandra v3")},
                         segments=[dict(id=k, intent="report", sources=["archive"]) for k in "ab"],
                         audio=[dict(id=k, start=a, end=b, speaker="tereza", asset="speech.wav")
                                for k, a, b in [("a", 0, .51), ("b", .51, 1)]])

    def test_bridge(self):
        result = compile_preview(**self.args)
        self.assertEqual(result["audio"][0]["end"], 26)
        self.assertEqual(result["audio"][1]["start"], 26)
        self.assertEqual(result["shots"][0]["end"], 50)
        self.assertEqual(self.scene["duration"], 1)
        self.assertEqual(result, compile_preview(previous=result["cast"], **self.args))

    def test_continuity(self):
        cast = compile_preview(**self.args)["cast"]
        self.args["cast"]["tereza"]["voice"] = "other"
        with self.assertRaises(ValueError):
            compile_preview(previous=cast, **self.args)

    def test_missing_wall(self):
        del self.args["assets"]["wall.png"]
        with self.assertRaises(ValueError):
            compile_preview(**self.args)

    def test_paths(self):
        for path in ("../x", "C:/x", "/tmp/file", "a/../x"):
            with self.assertRaises(ValueError):
                inventory(self.root, {path: {}})

    def test_audio(self):
        for change in (dict(start=.6), dict(start=.4), dict(end=.9), dict(id="c"), dict(speaker="x")):
            with self.assertRaises(ValueError):
                compile_preview(**dict(self.args, audio=[self.args["audio"][0],
                                                        dict(self.args["audio"][1], **change)]))

    def test_short(self):
        with self.assertRaises(ValueError):
            timeline([dict(start=0, end=.001)], 50)

    def test_profiles(self):
        for name, profile in PROFILES.items():
            for intent in profile["intents"]:
                self.assertTrue(plan(name, [dict(id="a", intent=intent, sources=["x"])]))
        for sources in ([], [""], "abc", True):
            with self.assertRaises(ValueError):
                plan("news", [dict(id="a", intent="report", sources=sources)])

    def test_retry(self):
        job = Job(checkpoint="compiled")
        self.assertEqual(job.advance("fail").advance("retry"), job)
        with self.assertRaises(ValueError):
            Job(checkpoint="release_approved").advance("fail").advance("retry")
        self.assertEqual(job.advance("revise"), Job(2))

    def test_qc(self):
        job = Job(checkpoint="rendered")
        data = dict(size=[1920, 1080], frames=50, sync=True, labels=True)
        for qc in (dict(web=data), dict(web=data, export=data),
                   dict(web=dict(data, frames=49), export=dict(data, credits=True))):
            with self.assertRaises(ValueError):
                job.advance("qc_passed", qc=qc, frames=50)
        checked = job.advance("qc_passed", qc=dict(web=data, export=dict(data, credits=True)), frames=50)
        with self.assertRaises(ValueError):
            checked.advance("release_approved")
        with self.assertRaises(ValueError):
            checked.advance("published")
        self.assertEqual(checked.advance("release_approved", approved=True).advance("published").checkpoint,
                         "published")
