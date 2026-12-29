"""Profil `--profil proposal` pada train.py mengikuti Bab 3 proposal. Jalankan: python -m unittest test_profil_proposal"""
import unittest

from ood import build_pipeline
from preprocessing import levenshtein
from train import PRAPROSES_PROPOSAL


class ProfilProposal(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        X = ["cara mengatasi penyakit durian", "penyakit pada batang durian",
             "berapa harga durian", "harga bibit durian"] * 3
        cls.prep = build_pipeline("file", False, **PRAPROSES_PROPOSAL).named_steps["prep"].fit(X)

    def test_contoh_di_proposal(self):
        self.assertEqual(self.prep._correct("penyekit"), "penyakit")

    def test_jarak_dua_dikoreksi_dan_tiga_dibiarkan(self):
        self.assertEqual(levenshtein("penyekyt", "penyakit"), 2)
        self.assertEqual(self.prep._correct("penyekyt"), "penyakit")
        self.assertEqual(levenshtein("benyekyt", "penyakit"), 3)
        self.assertEqual(self.prep._correct("benyekyt"), "benyekyt")

    def test_kosakata_hanya_dari_data_latih(self):
        self.assertEqual(self.prep.lex_, frozenset())
        self.assertEqual(self.prep.cand_, frozenset(self.prep.vocab_))


if __name__ == "__main__":
    unittest.main()
