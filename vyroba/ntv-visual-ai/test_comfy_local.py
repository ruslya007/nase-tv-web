import unittest
from unittest.mock import patch
from comfy_local import workflow,generate

class ComfyTests(unittest.TestCase):
    def test_graph(self):
        w=workflow({"positive":"truck","negative":"text"},"sdxl.safetensors",42)
        self.assertEqual(w["4"]["inputs"]["width"],1344)
        self.assertEqual(w["5"]["inputs"]["seed"],42)
        self.assertEqual(w["7"]["inputs"]["images"],["6",0])
    @patch("comfy_local.request")
    def test_generation(self,req):
        req.side_effect=[{"CheckpointLoaderSimple":{"input":{"required":{"ckpt_name":[["sdxl"]]}}}},{"prompt_id":"abc"},{"abc":{"status":{"status_str":"success"},"outputs":{"7":{"images":[{"filename":"test.png"}]}}}}]
        r=generate({"positive":"truck","negative":"text"},"sdxl")
        self.assertFalse(r["rights_verified"])
        self.assertTrue(r["review_required"])
