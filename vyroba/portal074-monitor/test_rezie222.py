import unittest
import rezie222 as r

ST = [[0, 30], [55, 61]]
CUTS = [0.35, 4, 9, 14, 19, 24, 29, 34, 40, 46, 52]
CL = {"c": "domaci", "host": "tereza", "title": "Vláda schválila rozpočet", "text": "Ministr ho představil ráno. Kolik to bude stát? Schodek je 230 miliard. Opozice nesouhlasí. Další jednání je v pondělí. Diskuse pokračuje. Poslanci hlasovali. Výsledek je známý. Debata skončila. Uvidíme."}


class Rezie222(unittest.TestCase):
    def test_profil(self):
        self.assertEqual(r.profil({"c": "Sport"}), "sport")
        self.assertEqual(r.profil({"porad": "rozhovor", "c": "sport"}), "rozhovor")
        self.assertEqual(r.profil({"c": "sport", "brk": True}), "mimoradne")
        self.assertEqual(r.profil({"c": "neznamo"}), "zpravy")

    def test_plan_do_pasu(self):
        p = r.planuj(CL, 61, CUTS, ST, True)
        z = p["zabery_studia"]
        self.assertEqual(z[0], {"od": 0.0, "detail": False})
        self.assertTrue(any(x["detail"] for x in z))                     # otázka/číslo → detail
        self.assertTrue(all(b["od"] - a["od"] >= r.MIN_ZABER for a, b in zip(z, z[1:])))
        self.assertTrue(all(r._ve_studiu(x["od"], ST) or x["od"] in (0.0, 55) for x in z))
        self.assertFalse(z[-1]["detail"])                                 # závěr celek
        self.assertEqual(p["kamery"][0]["kamera"], "crane")               # dlouhý pořad
        self.assertEqual(p["horni_okraj"], 65.0); self.assertGreater(p["pohyb_tela"], 0)
        self.assertTrue(p["duvody"])

    def test_bez_portretu_do_pasu_zadny_detail(self):
        p = r.planuj(dict(CL, brk=True), 61, CUTS, ST, False)
        self.assertFalse(any(x["detail"] for x in p["zabery_studia"]))
        self.assertTrue(p["varovani"]); self.assertEqual(p["pohyb_tela"], 0.0); self.assertEqual(p["horni_okraj"], 0.0)

    def test_mimoradne_zacina_detailem(self):
        self.assertTrue(r.planuj(dict(CL, brk=True), 61, CUTS, ST, True)["zabery_studia"][0]["detail"])

    def test_rucni_pokyny_prednost(self):
        p = r.planuj(dict(CL, zabery_studia=[{"od": 5, "detail": True}, {"od": 0, "detail": False}], kamery=[{"od": 0, "kamera": "wide"}]), 61, CUTS, ST, True)
        self.assertEqual(p["zabery_studia"], [{"od": 0.0, "detail": False}, {"od": 5.0, "detail": True}])
        self.assertEqual(p["kamery"], [{"od": 0.0, "kamera": "wide", "prechod": "strih"}])

    def test_bezpecna_zona(self):
        with self.assertRaises(ValueError): r.over_rect([0, 0, 618, 720])
        with self.assertRaises(ValueError): r.over_rect([40, 40, 600, 600])
        self.assertEqual(r.over_rect([40, 40, 560, 600]), [40.0, 40.0, 560.0, 600.0])
        with self.assertRaises(ValueError): r.normalizuj_zabery([{"od": float("nan"), "detail": True}])

    def test_normalizace_kratke_mezery(self):
        z = r.normalizuj_zabery([{"od": 0, "detail": False}, {"od": 0.3, "detail": True}, {"od": 2, "detail": False}])
        self.assertEqual(z, [{"od": 0.3, "detail": True}, {"od": 2.0, "detail": False}])

    def test_pocasi_stena(self):
        p = r.planuj({"c": "pocasi", "title": "Počasí", "text": "Bude sněžit. Mráz zesílí."}, 20, [0.3, 4, 9], [[0, 20]], True)
        self.assertIn("wall", [k["kamera"] for k in p["kamery"]])
        self.assertFalse(any(z["detail"] for z in p["zabery_studia"]))   # počasí bez důrazových detailů

    def test_kamery_neznama(self):
        with self.assertRaises(ValueError): r.normalizuj_kamery([{"od": 0, "kamera": "dron"}])

    def test_deterministicke(self):
        self.assertEqual(r.planuj(CL, 61, CUTS, ST, True), r.planuj(CL, 61, CUTS, ST, True))

    def test_dlouhy_zaber_obmena(self):
        cl = {"c": "domaci", "title": "A", "text": "B. C. D. E. F. G."}
        p = r.planuj(cl, 40, [0.3, 3, 6, 9, 12, 15, 18], [[0, 40]], True)
        self.assertGreater(len(p["zabery_studia"]), 1)


if __name__ == "__main__":
    unittest.main()


class Vety250(unittest.TestCase):
    def test_shoda_s_hlasem(self):
        self.assertEqual(r.vety({"title": "", "text": "Nejen stovky metrů. To dělá unikát."}), ["Nejen stovky metrů.", "To dělá unikát."])
        self.assertEqual(r.vety({"title": "Titulek:", "text": "Věta jedna. Věta dvě?"}), ["Titulek.", "Věta jedna.", "Věta dvě?"])
        self.assertEqual(r.vety({"title": "Věta jedna", "text": "Věta jedna. Dvě."}), ["Věta jedna.", "Dvě."])
        self.assertEqual(r.vety({"title": "X", "text": "Y.", "voiceover": "Jiný text. Druhá."}), ["Jiný text.", "Druhá."])
