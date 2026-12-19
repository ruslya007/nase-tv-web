import tempfile
import unittest
from pathlib import Path
from archive import Archive

class ArchiveTests(unittest.TestCase):
    def test_import_dedup_and_no_auto_approval(self):
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/"image.png";p.write_bytes(b"fixture")
            a=Archive(Path(d)/"archive")
            try:
                meta=dict(category="sport",topic="dakar",rights_verified=True)
                self.assertEqual(a.ingest(p,meta),a.ingest(p,meta))
                rows=a.search("sport","dakar")
                self.assertEqual(len(rows),1)
                self.assertFalse(rows[0]["rights_verified"])
                self.assertTrue(rows[0]["review_required"])
                self.assertEqual(a.search("kultura"),[])
            finally:a.close()
