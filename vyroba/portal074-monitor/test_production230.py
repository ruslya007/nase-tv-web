import unittest
from production230 import validate,sample
class ProductionTests(unittest.TestCase):
    def project(self):
        return {"version":1,"format":"news","duration":10,"actors":{"tereza":{}},"cameras":{"front":{"position":[0,2,5],"target":[0,1,0],"fov":45}},"shots":[{"start":0,"end":10,"camera":"front","actors":[{"id":"tereza","position":[0,0,0]}]}]}
    def test_sample(self):
        self.assertEqual(sample(self.project(),5)["local_time"],5)
    def test_gap(self):
        p=self.project();p["shots"][0]["start"]=1
        with self.assertRaises(ValueError):validate(p)
    def test_camera(self):
        p=self.project();p["shots"][0]["camera"]="missing"
        with self.assertRaises(ValueError):validate(p)
