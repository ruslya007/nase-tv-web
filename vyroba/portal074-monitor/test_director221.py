import unittest
from director221 import direct,validate
class DirectorTests(unittest.TestCase):
    def test_default(self): self.assertEqual(direct({},20),[])
    def test_interview(self): self.assertEqual(direct({"porad":"rozhovor"},20)[1]["od"],8)
    def test_manual(self):
        a=[{"od":2,"detail":True,"rect":[0,0,618,720]}]
        self.assertEqual(direct({"zabery_studia":a},20),a)
    def test_invalid(self):
        for a in [[{"od":0,"detail":True,"rect":[0,0,2000,720]}],[{"od":0,"detail":True},{"od":.1,"detail":False}]]:
            with self.assertRaises(ValueError):validate(a)


class RubrikaTests(unittest.TestCase):
    def test_rubrika_c(self):
        from director221 import direct
        self.assertEqual(direct({"c": "sport"}, 20), [{"od": 0, "detail": False}])
