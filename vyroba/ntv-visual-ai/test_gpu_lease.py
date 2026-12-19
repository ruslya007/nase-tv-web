import tempfile
import unittest
from pathlib import Path
from gpu_lease import lease

class LeaseTests(unittest.TestCase):
    def test_exclusion_and_release(self):
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/"gpu.lock"
            with lease(p):
                with self.assertRaises(TimeoutError):
                    with lease(p,0):pass
            with lease(p,0):pass
    def test_release_after_exception(self):
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/"gpu.lock"
            with self.assertRaises(ValueError):
                with lease(p):raise ValueError("test")
            with lease(p,0):pass
