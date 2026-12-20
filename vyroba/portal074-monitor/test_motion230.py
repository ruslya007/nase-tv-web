import unittest
from motion230 import interpolate
class MotionTests(unittest.TestCase):
    def test_midpoint(self):
        a=interpolate([{"time":0,"position":[0,0,0],"yaw":350},{"time":2,"position":[2,0,0],"yaw":10}],1)
        self.assertEqual(a["position"],[1,0,0])
        self.assertEqual(a["yaw"],360)
    def test_order(self):
        with self.assertRaises(ValueError):interpolate([{"time":0,"position":[0,0,0]}]*2,0)
