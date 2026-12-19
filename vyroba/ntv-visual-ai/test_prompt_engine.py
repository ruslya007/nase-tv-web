import unittest
from prompt_engine import prompt

class PromptTests(unittest.TestCase):
    def test_dakar(self):
        p=prompt("sport","Rallye Dakar","Kamion jede.")
        self.assertEqual(p["topic"],"dakar")
        self.assertIn("truck",p["positive"])
        self.assertTrue(p["review_required"])
    def test_other_rubrics(self):
        for category in ("ekonomika","zdravi","kultura","anime"):
            p=prompt(category,"Zpráva","Nové informace.")
            self.assertEqual(p["category"],category)
            self.assertEqual(p["kind"],"ILUSTRACE AI")
    def test_unknown(self):
        self.assertEqual(prompt("unknown","Test","Test")["category"],"domaci")
