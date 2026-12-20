import unittest, comfy_local, modely
class SrovnaniTests(unittest.TestCase):
    def test_pevny_seed_ve_workflow(self):
        g = comfy_local.workflow({"positive": "a", "negative": "b"}, "x", 123, modely.model("flux-schnell"))
        self.assertEqual(g["8"]["inputs"]["seed"], 123); self.assertEqual(g["1"]["inputs"]["unet_name"], "flux1-schnell-Q4_K_S.gguf")
        g = comfy_local.workflow({"positive": "a", "negative": "b"}, "sdxl_lightning_4step.safetensors", 5, modely.model("sdxl-lightning"))
        self.assertEqual((g["5"]["inputs"]["steps"], g["5"]["inputs"]["scheduler"]), (4, "sgm_uniform"))
    def test_licence(self):
        self.assertFalse(modely.model("flux-dev")["vysilani"]); self.assertTrue(modely.model("flux-schnell")["vysilani"])
