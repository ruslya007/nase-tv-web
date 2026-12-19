import unittest
import comfy_local
import modely
from archive import Archive
import tempfile
from pathlib import Path
from PIL import Image

P={"positive":"truck","negative":"text"}
ALL={"sd_xl_base_1.0.safetensors","sdxl_lightning_4step.safetensors","flux1-schnell-Q5_K_S.gguf","flux1-dev-Q4_K_S.gguf",
     "clip_l.safetensors","t5xxl_fp8_e4m3fn.safetensors","ae.safetensors"}

class ModelTests(unittest.TestCase):
    def test_broadcast_never_noncommercial(self):
        for u in ("vysilani","kvalita","rychle"):
            self.assertTrue(modely.vyber(u,ALL)["vysilani"])
        self.assertEqual(modely.vyber("test",ALL)["klic"],"flux-dev")
        self.assertEqual(modely.vyber("rychle",ALL)["klic"],"sdxl-lightning")
    def test_fallback_to_installed(self):
        self.assertEqual(modely.vyber("vysilani",{"sd_xl_base_1.0.safetensors"})["klic"],"sdxl")
        with self.assertRaises(LookupError):modely.vyber("vysilani",set())
    def test_placeholder_inactive(self):
        self.assertNotEqual(modely.vyber("test",ALL|{"DOPLNIT.safetensors"})["klic"],"sdxl-vlastni-vzor")
    def test_workflows(self):
        f=comfy_local.workflow(P,"x",1,modely.model("flux-schnell"))
        self.assertEqual(f["1"]["class_type"],"UnetLoaderGGUF");self.assertEqual(f["8"]["inputs"]["steps"],4)
        m=dict(modely.model("sdxl"),lora=[{"soubor":"styl.safetensors","sila":.6,"vysilani":True}])
        g=comfy_local.workflow(P,"sd_xl_base_1.0.safetensors",1,m)
        self.assertEqual(g["L0"]["class_type"],"LoraLoader");self.assertEqual(g["5"]["inputs"]["model"],["L0",0])
        self.assertEqual(comfy_local.workflow(P,"c",1)["1"]["class_type"],"CheckpointLoaderSimple")
    def test_noncommercial_lora_blocks_broadcast(self):
        import json
        orig=modely.CFG["modely"]["sdxl"].get("lora")
        modely.CFG["modely"]["sdxl"]["lora"]=[{"soubor":"nc.safetensors","vysilani":False}]
        try:self.assertEqual(modely.vyber("vysilani",ALL|{"nc.safetensors"})["klic"],"flux-schnell")
        finally:modely.CFG["modely"]["sdxl"].pop("lora")
    def test_archive_refuses_noncommercial_approval(self):
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/"a.png";Image.new("RGB",(1344,768)).save(p)
            a=Archive(Path(d)/"ar")
            try:
                i=a.ingest(p,dict(category="sport",kind="ILUSTRACE AI",credit="c",checkpoint="flux1-dev",seed=1,
                                  model="flux-dev",model_license="FLUX.1 [dev] Non-Commercial License",broadcast_ok=False))
                with self.assertRaises(ValueError):a.approve(i,"R","lic",True)
            finally:a.close()
