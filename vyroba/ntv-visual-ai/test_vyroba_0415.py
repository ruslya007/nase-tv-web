import os, sys, tempfile, unittest, json
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "portal074-monitor"))
import ilustrace_vyroba as iv
from archive import Archive
from test_claude_0410 import img


class VyrobaTests(unittest.TestCase):
    def setUp(self):
        self.d = tempfile.TemporaryDirectory(); self.root = Path(self.d.name)
        os.environ["NTV_ILUSTRACE"] = "1"; os.environ["NTV_ILUSTRACE_ARCHIV"] = str(self.root / "arch")
        iv.CHYBI = self.root / "chybi.jsonl"

    def tearDown(self):
        os.environ.pop("NTV_ILUSTRACE"); os.environ.pop("NTV_ILUSTRACE_ARCHIV"); self.d.cleanup()

    def test_vyber_a_rotace(self):
        a = Archive(self.root / "arch"); ids = []
        for k, c in enumerate([(10, 20, 30), (40, 50, 60)]):
            i = a.ingest(img(self.root / f"r{k}.png", color=c), dict(category="kultura", kind="ILUSTRACE AI", credit="c", checkpoint="sdxl", seed=k))
            a.approve(i, "R", "lic", True); ids.append(i)
        a.close()
        media = self.root / "media"
        r1 = iv.vyber({"id": "z1", "title": "Koncert", "text": "Orchestr hrál."}, "kultura", media)
        r2 = iv.vyber({"id": "z2", "title": "Koncert", "text": "Orchestr hrál."}, "kultura", media)
        self.assertEqual(r1["kind"], "ILUSTRACE AI"); self.assertTrue((media / r1["file"]).exists())
        self.assertNotEqual(r1["file"], r2["file"])
        self.assertIsNone(iv.vyber({"id": "p", "title": "Mráz", "text": "Bude mrznout."}, "pocasi", media))

    def test_chybi_a_vypnuto(self):
        self.assertIsNone(iv.vyber({"id": "z", "title": "Zápas", "text": "Hokejisté vyhráli."}, "sport", self.root / "m"))
        self.assertIn('"category": "sport"', iv.CHYBI.read_text(encoding="utf-8"))
        os.environ["NTV_ILUSTRACE"] = "0"
        self.assertIsNone(iv.vyber({"id": "z"}, "sport", self.root / "m"))

    def test_nacti_dedup(self):
        import vecerni_davka
        f = self.root / "c.jsonl"
        f.write_text("\n".join(json.dumps(p) for p in [{"category": "sport", "topic": None}, {"category": "sport", "topic": None}, {"category": "pocasi", "blocked": True}]), encoding="utf-8")
        self.assertEqual(len(vecerni_davka.nacti(f)), 1)
