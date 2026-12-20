import unittest
import rezie222, scena230, production230, director230, motion230

CL = {"c": "pocasi", "host": "adela", "title": "Počasí", "text": "Bude sněžit. Mráz zesílí na minus deset. Kolik napadne? Až dvacet centimetrů."}


class Scena230(unittest.TestCase):
    def test_most_plan_na_scenu(self):
        plan = rezie222.planuj(CL, 40, [0.3, 4, 9, 14, 20], [[0, 40]], True, "adela")
        p = scena230.scena_z_planu(plan, 40, "adela")
        self.assertEqual(p["shots"][0]["start"], 0.0); self.assertEqual(p["shots"][-1]["end"], 40.0)
        self.assertTrue(all(a["end"] == b["start"] for a, b in zip(p["shots"], p["shots"][1:])))
        self.assertIn("wall", [s["camera"] for s in p["shots"]])
        self.assertEqual(set(p["cameras"]), {"polocelek", "front", "left", "right", "wide", "wall", "crane"})
        self.assertEqual(production230.sample(p, 39.9)["camera"], p["cameras"][p["shots"][-1]["camera"]])

    def test_prazdny_plan(self):
        p = scena230.scena_z_planu({"kamery": []}, 10)
        self.assertEqual([s["camera"] for s in p["shots"]], ["front"])

    def test_neznama_kamera(self):
        with self.assertRaises(ValueError): scena230.scena_z_planu({"kamery": [{"od": 0, "kamera": "dron"}]}, 10)


class Odolnost230(unittest.TestCase):
    def test_validate_chybne_vstupy(self):
        for p in (None, {}, {"version": 1, "format": "news", "duration": 5, "cameras": {"f": {"position": [0, 1, 2], "target": [0, 0, 0], "fov": 40}}, "shots": [{"start": 0}]},
                  {"version": 1, "format": "news", "duration": 5, "cameras": {}, "shots": [{"start": 0, "end": 5, "camera": "f"}]}):
            with self.assertRaises(ValueError): production230.validate(p)

    def test_director_seradi_a_hlida(self):
        cams = {"front": {"position": [0, 1, 5], "target": [0, 1, 0], "fov": 40}, "side": {"position": [3, 1, 5], "target": [0, 1, 0], "fov": 40}}
        p = director230.compile_scene([{"start": 4, "end": 8, "intent": "explanation"}, {"start": 0, "end": 4}], {}, cams)
        self.assertEqual([s["camera"] for s in p["shots"]], ["front", "side"])
        with self.assertRaises(ValueError): director230.compile_scene([{"start": 0}], {}, cams)
        with self.assertRaises(ValueError): director230.compile_scene([{"start": 0, "end": 1}], {}, {})

    def test_motion_chybne(self):
        with self.assertRaises(ValueError): motion230.interpolate([{"time": 0}], 0)
        with self.assertRaises(ValueError): motion230.interpolate([{"time": 0, "position": [0, 0, 0]}], float("nan"))


if __name__ == "__main__":
    unittest.main()
