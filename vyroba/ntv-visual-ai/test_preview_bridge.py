import tempfile
import unittest
from archive import Archive
from preview_bridge import build

class BridgeTests(unittest.TestCase):
    def test_missing_assets_stay_studio(self):
        with tempfile.TemporaryDirectory() as d:
            a=Archive(d)
            try:
                r=build({"title":"Dakar","text":"Kamion jede. Závod pokračuje.","demo":True},"sport",a,10,[0,4])
                self.assertEqual(len(r["pending_generation"]),2)
                self.assertEqual(r["pending_generation"][1]["od"],4)
                self.assertEqual(r["preview"]["shots"][0]["typ"],"Studio")
            finally:a.close()
