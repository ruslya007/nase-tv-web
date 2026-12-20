import json
import tempfile
import unittest
from copy import deepcopy
from pathlib import Path

from editor237 import check, draft, save, split


class Editor(unittest.TestCase):
    def test_split(self):
        doc = draft()
        scene = doc["scene"]
        split(scene, 0, 3.5, 50)
        self.assertIn("500", check(doc))
        left, right = scene["shots"]
        self.assertEqual(left["end"], right["start"])
        self.assertIsNot(left["actors"], right["actors"])

    def test_invalid_cut_is_atomic(self):
        scene = draft()["scene"]
        before = deepcopy(scene)
        for t in (0, .001, 10, 11, float("nan")):
            with self.assertRaises(ValueError):
                split(scene, 0, t, 50)
            self.assertEqual(scene, before)

    def test_camera_transition(self):
        doc = draft()
        split(doc["scene"], 0, 1, 50)
        shot = doc["scene"]["shots"][1]
        shot.update(camera="left", transition="jizda")
        check(doc)
        split(doc["scene"], 1, 2, 50)
        self.assertEqual([s["transition"] for s in doc["scene"]["shots"]],
                         ["strih", "jizda", "strih"])
        doc["scene"]["shots"][2]["transition"] = "invalid"
        with self.assertRaises(ValueError):
            check(doc)

    def test_copy(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "čtvrtek.json"
            doc = draft()
            doc["segments"][0]["text"] = "Dobrý večer"
            save(path, doc)
            with self.assertRaises(FileExistsError):
                save(path, {})
            self.assertEqual(json.loads(path.read_text(encoding="utf-8")), doc)

    def test_missing_source(self):
        doc = draft()
        doc["segments"][0]["intent"] = "report"
        with self.assertRaises(ValueError):
            check(doc)
