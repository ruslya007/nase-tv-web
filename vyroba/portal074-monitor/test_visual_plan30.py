import tempfile
import unittest
from pathlib import Path
from visual_plan30 import plan

class VisualPlanTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = Path(self.tmp.name)
        (self.root / "train.jpg").touch()
        self.asset = dict(file="train.jpg", description="vlak", tags=["doprava"], rights_verified=True, credit="Test", license="Test only")

    def test_context_and_fallback(self):
        result = plan("Vlak přijel. Prší.", 10, [self.asset], self.root, [0,6,10])
        self.assertEqual([s["typ"] for s in result["shots"]], ["Obraz","Studio"])
        self.assertEqual(result["shots"][0]["do"],6)
        self.assertEqual(result["timing"],"provided")

    def test_unverified_and_missing(self):
        for asset in [dict(self.asset, rights_verified=False),dict(self.asset,file="missing.jpg")]:
            self.assertEqual(plan("Vlak.",3,[asset],self.root)["shots"][0]["typ"],"Studio")

    def test_path_escape(self):
        with tempfile.TemporaryDirectory() as outside:
            p=Path(outside)/"outside.jpg"
            p.touch()
            self.assertEqual(plan("Vlak.",3,[dict(self.asset,file=str(p))],self.root)["shots"][0]["typ"],"Studio")

    def test_estimated(self):
        r=plan("Vlak přijel. Prší.",9,[],self.root)
        self.assertEqual(r["timing"],"estimated")
        self.assertEqual(r["shots"][0]["do"],6)
        self.assertEqual(r["shots"][-1]["do"],9)

    def test_invalid(self):
        for duration,cuts in [(0,None),(float("nan"),None),(5,[0,4]),(5,[0,0,5])]:
            with self.assertRaises(ValueError):
                plan("Vlak. Prší.",duration,[],self.root,cuts)

if __name__=="__main__":
    unittest.main()
