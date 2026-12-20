"""Claude 0.4.10: schvalování, audit, archiv, GPU koordinace, blokace počasí, tok archiv → schválení → plán."""
import json
import sqlite3
import subprocess
import sys
import tempfile
import time
import unittest
from pathlib import Path
from unittest.mock import patch
from PIL import Image
from archive import Archive
from generate_batch import run_pending
from prompt_engine import prompt
from preview_bridge import build
import schvaleni


def img(path, size=(1344, 768), color=(90, 140, 200)):
    Image.new("RGB", size, color).save(path)
    return path


class ApprovalTests(unittest.TestCase):
    def setUp(self):
        self.d = tempfile.TemporaryDirectory()
        self.root = Path(self.d.name)
        self.a = Archive(self.root / "arch")
        self.id = self.a.ingest(img(self.root / "x.png"), dict(category="sport", topic="dakar", kind="ILUSTRACE AI",
                                credit="FreeCZTV / AI", checkpoint="sdxl", seed=7, description="kamion"))

    def tearDown(self):
        self.a.close(); self.d.cleanup()

    def test_requires_explicit_rights_reviewer_license(self):
        with self.assertRaises(ValueError): self.a.approve(self.id, "Ruslan", "vlastní", False)
        with self.assertRaises(ValueError): self.a.approve(self.id, "", "vlastní", True)
        with self.assertRaises(ValueError): self.a.approve(self.id, "Ruslan", " ", True)
        self.assertTrue(self.a.get(self.id)["review_required"])

    def test_approve_and_audit_append_only(self):
        m = self.a.approve(self.id, "Ruslan", "vlastní AI ilustrace FreeCZTV", True, note="test")
        self.assertTrue(m["rights_verified"]); self.assertFalse(m["review_required"])
        actions = [r["action"] for r in self.a.audit(self.id)]
        self.assertEqual(actions, ["import", "approve"])
        with self.assertRaises(sqlite3.DatabaseError):
            self.a.db.execute("DELETE FROM audit")
        with self.assertRaises(sqlite3.DatabaseError):
            self.a.db.execute("UPDATE audit SET reviewer='x'")

    def test_generated_must_keep_ai_label(self):
        i = self.a.ingest(img(self.root / "y.png", color=(1, 2, 3)), dict(category="sport", kind="ILUSTRACE", credit="c", checkpoint="sdxl", seed=1))
        with self.assertRaises(ValueError): self.a.approve(i, "Ruslan", "lic", True)

    def test_rejected_cannot_be_approved(self):
        self.a.reject(self.id, "Ruslan", "vypadá jako skutečná osoba")
        with self.assertRaises(ValueError): self.a.approve(self.id, "Ruslan", "lic", True)
        self.assertEqual(self.a.search(pending=True), [])

    def test_cli_needs_flag(self):
        self.a.close()
        with self.assertRaises(SystemExit):
            schvaleni.main([str(self.root / "arch"), "schval", self.id[:12], "--kdo", "R", "--licence", "L"])
        schvaleni.main([str(self.root / "arch"), "schval", self.id[:12], "--kdo", "R", "--licence", "L", "--potvrzuji-prava"])
        out = self.root / "p.html"
        schvaleni.main([str(self.root / "arch"), "prehled", str(out)])
        self.assertIn("(0)", out.read_text(encoding="utf-8"))
        self.a = Archive(self.root / "arch")


class ArchiveTests(unittest.TestCase):
    def test_conflict_reported_and_no_part_files(self):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d); a = Archive(root / "arch")
            try:
                p = img(root / "z.png")
                i = a.ingest(p, dict(category="sport"))
                self.assertIsNone(a.last_conflict)
                a.ingest(p, dict(category="kultura"))
                self.assertEqual(a.last_conflict, {"category": ["sport", "kultura"]})
                self.assertEqual(a.get(i)["category"], "sport")
                self.assertEqual(list((root / "arch" / "objects").glob("*.part*")), [])
            finally:
                a.close()


class GpuTests(unittest.TestCase):
    @patch("generate_batch.free")
    @patch("generate_batch.stop")
    @patch("generate_batch.generate")
    def test_free_after_batch_and_stop_on_error(self, gen, stop, free):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d); a = Archive(root / "arch")
            try:
                gen.side_effect = TimeoutError("x")
                p = dict(positive="a", negative="b", category="sport", source_sentence="s")
                with self.assertRaises(TimeoutError):
                    run_pending([p], a, root, "sdxl", root / "gpu.lock")
                stop.assert_called_once(); free.assert_called_once()
                blocked = dict(p, blocked=True)
                gen.reset_mock(); gen.side_effect = None
                self.assertEqual(run_pending([blocked], a, root, "sdxl", root / "gpu.lock"), [])
                gen.assert_not_called()
            finally:
                a.close()

    def test_lease_excludes_portal_style_lock(self):
        # portal074-monitor Zamek: open('a+') + flock/msvcrt na bajtu 0 – musí kolidovat s gpu_lease
        with tempfile.TemporaryDirectory() as d:
            lock = Path(d) / "vyroba.lock"
            code = ("import sys,time;sys.path.insert(0,%r);from gpu_lease import lease\n"
                    "with lease(%r):\n print('ok',flush=True);time.sleep(3)") % (str(Path(__file__).parent), str(lock))
            pr = subprocess.Popen([sys.executable, "-c", code], stdout=subprocess.PIPE, text=True)
            self.assertEqual(pr.stdout.readline().strip(), "ok")
            f = open(lock, "a+")
            try:
                if sys.platform == "win32":
                    import msvcrt; f.seek(0)
                    with self.assertRaises(OSError): msvcrt.locking(f.fileno(), msvcrt.LK_NBLCK, 1)
                else:
                    import fcntl
                    with self.assertRaises(OSError): fcntl.flock(f, fcntl.LOCK_EX | fcntl.LOCK_NB)
            finally:
                f.close(); pr.wait(); pr.stdout.close()


class FlowTests(unittest.TestCase):
    def test_weather_blocked_and_new_profiles(self):
        self.assertTrue(prompt("pocasi", "Počasí", "Bude sněžit.")["blocked"])
        for c in ("show", "film", "bezpecnost", "ostatni"):
            self.assertEqual(prompt(c, "Zpráva", "Věta.")["category"], c)

    def test_approved_asset_reaches_plan(self):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d); a = Archive(root / "arch")
            try:
                meta = dict(category="sport", topic="dakar", kind="ILUSTRACE AI", credit="FreeCZTV / AI",
                            checkpoint="sdxl", seed=1, description="kamion")
                i = a.ingest(img(root / "k.png"), meta)
                art = {"title": "Rallye Dakar", "text": "Kamion jede. Závod pokračuje.", "demo": True}
                r = build(art, "sport", a, 10, [0, 4])
                self.assertEqual(len(r["pending_generation"]), 2)  # neschválené se nepoužije
                a.approve(i, "Ruslan", "vlastní AI ilustrace", True)
                r = build(art, "sport", a, 10, [0, 4])
                shots = r["preview"]["shots"]
                self.assertEqual(shots[0]["typ"], "Obraz")
                self.assertEqual(shots[0]["podklad"]["kind"], "ILUSTRACE AI")
                w = build({"title": "Počasí", "text": "Bude sněžit.", "demo": True}, "pocasi", a, 5, None)
                self.assertEqual(w["pending_generation"], [])
            finally:
                a.close()


if __name__ == "__main__":
    unittest.main()


class StudioRuleTests(unittest.TestCase):
    def test_rule(self):
        from studio_sync import splnuje_pravidlo
        with tempfile.TemporaryDirectory() as d:
            root = Path(d); img(root / "a.png")
            base = dict(file="a.png", review_required=True, kind="ILUSTRACE AI", category="sport", broadcast_ok=True)
            self.assertTrue(splnuje_pravidlo(base, root)[0])
            self.assertFalse(splnuje_pravidlo(dict(base, broadcast_ok=False), root)[0])
            self.assertFalse(splnuje_pravidlo(dict(base, kind="ILUSTRACE"), root)[0])
            self.assertFalse(splnuje_pravidlo(dict(base, category="pocasi"), root)[0])
            self.assertFalse(splnuje_pravidlo(dict(base, rejected=True), root)[0])
            img(root / "b.png", size=(800, 800)); self.assertFalse(splnuje_pravidlo(dict(base, file="b.png"), root)[0])


class RepetitionTests(unittest.TestCase):
    def test_least_used_and_variant(self):
        from preview_bridge import zapis_pouziti
        with tempfile.TemporaryDirectory() as d:
            root = Path(d); a = Archive(root / "arch")
            try:
                ids = []
                for k, c in enumerate([(10, 20, 30), (40, 50, 60)]):
                    i = a.ingest(img(root / f"r{k}.png", color=c), dict(category="kultura", kind="ILUSTRACE AI", credit="c", checkpoint="sdxl", seed=k))
                    a.approve(i, "R", "lic", True); ids.append(i)
                art = {"title": "Koncert", "text": "Orchestr hrál.", "demo": True}
                prvni = build(art, "kultura", a, 5, None, "zprava1")
                zapis_pouziti(a, prvni, "zprava1")
                druha = build(art, "kultura", a, 5, None, "zprava2")
                self.assertNotEqual(prvni["preview"]["shots"][0]["podklad"]["id"], druha["preview"]["shots"][0]["podklad"]["id"])
                zapis_pouziti(a, druha, "zprava2")
                for n in ("zprava3", "zprava4"):
                    zapis_pouziti(a, build(art, "kultura", a, 5, None, n), n)
                pata = build(art, "kultura", a, 5, None, "zprava5")
                self.assertEqual(pata["preview"]["shots"][0]["typ"], "Obraz")
                self.assertTrue(any(p.get("varianta") for p in pata["pending_generation"]))
                znovu = build(art, "kultura", a, 5, None, "zprava1")   # stejná zpráva znovu: počítá se jednou
                self.assertEqual(a.uses(ids[0], 30) + a.uses(ids[1], 30), 4)
            finally:
                a.close()
