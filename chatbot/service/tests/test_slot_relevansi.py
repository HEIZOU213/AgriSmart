#!/usr/bin/env python3
"""Relevansi slot/jawaban: pertanyaan status/fase spesifik harus
dijawab dengan jumlah status/fase itu, bukan sekadar total.

    python -m unittest tests.test_slot_relevansi  (dari chatbot/service)
"""
import os
import sys
import unittest

sys.path.insert(0, os.path.join(os.path.dirname(__file__), ".."))
sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "..", "ml"))

import answers  # noqa: E402
import slots  # noqa: E402


class SlotRelevansiTest(unittest.TestCase):
    def test_siap_dipindah_tanam_terdeteksi(self):
        for teks in ("bibit yang siap dipindah tanam jumlahnya berapa?",
                     "berapa bibit siap tanam?",
                     "bibit layak tanam ada berapa"):
            self.assertEqual("siap_tanam", slots.bibit_slots(teks).get("status"), teks)

    def test_sudah_ditanam_tidak_tertukar_siap_tanam(self):
        self.assertEqual("ditanam",
                         slots.bibit_slots("bibit yang sudah ditanam berapa?").get("status"))

    def test_fase_produktif_terdeteksi(self):
        self.assertEqual("produktif", slots.pertumbuhan_slots(
            "pohon contoh yang sudah produktif ada berapa dan kondisinya bagaimana?").get("fase"))
        self.assertNotIn("fase", slots.pertumbuhan_slots("berapa jumlah pohon saya?"))

    def test_jawaban_bibit_siap_tanam_memimpin_jumlah_status(self):
        d = {"total_semua": 25, "status_dipilih": "siap_tanam",
             "per_status": {"siap_tanam": 25},
             "per_varietas": [{"varietas": "Musang King", "status": "siap_tanam",
                               "kondisi": "sehat", "jumlah": 25}]}
        teks = answers.bibit(d)
        self.assertIn("25 bibit", teks)
        self.assertIn("siap tanam", teks)

    def test_jawaban_pohon_produktif_memimpin_jumlah_fase(self):
        d = {"total_pohon": 3, "fase_dipilih": "produktif",
             "jumlah_fase_dipilih": 1,
             "per_fase": {"produktif": 1, "generatif": 1, "vegetatif": 1},
             "per_kondisi": {"sehat": 3}, "pohon": None, "monitoring_terbaru": []}
        teks = answers.pertumbuhan(d)
        self.assertTrue(teks.startswith("Pohon fase produktif ada"), teks)
        self.assertIn("1 pohon", teks)


if __name__ == "__main__":
    unittest.main()
