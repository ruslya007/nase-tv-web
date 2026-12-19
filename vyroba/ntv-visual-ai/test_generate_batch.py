import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
from PIL import Image
from archive import Archive
from generate_batch import run_pending

class BatchTests(unittest.TestCase):
    @patch("generate_batch.generate")
    def test_import(self,gen):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d);Image.new("RGB",(1344,768)).save(root/"test.png")
            gen.return_value={"images":[{"type":"output","filename":"test.png"}],"seed":42}
            a=Archive(root/"archive")
            p=dict(positive="truck",negative="text",category="sport",topic="dakar",source_sentence="Kamion jede.")
            try:
                ids=run_pending([p,p],a,root,"sdxl",root/"gpu.lock")
                self.assertEqual(len(ids),1)
                self.assertEqual(gen.call_count,1)
                self.assertFalse(a.search()[0]["rights_verified"])
            finally:a.close()
