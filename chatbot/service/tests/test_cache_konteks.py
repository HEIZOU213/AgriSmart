#!/usr/bin/env python3
"""Cache mapping/KB Flask terikat konteks token + hash model.

Konteks pekebun asli, akun uji admin, dan token tanpa hak tidak boleh
saling mewarisi cache; dua instance proses (produksi 5001 vs kandidat
5002) tidak berbagi cache. Model & klien Laravel adalah stub —
pengujian integrasi staging sungguhan dicatat terpisah di laporan.

    python -m unittest chatbot/service/tests/test_cache_konteks.py
    (dari folder chatbot/service: python -m unittest tests.test_cache_konteks)
"""
import os
import sys
import unittest

sys.path.insert(0, os.path.join(os.path.dirname(__file__), ".."))

import app as service  # noqa: E402
from laravel_client import DataError  # noqa: E402

TOKEN_PEKEBUN = "token-peke" + "bun-asli-0123456789"
TOKEN_UJI = "token-akun-" + "uji-chatbot-0123456789"
TOKEN_ADMIN = "token-admin" + "-tanpa-hak-0123456789"


class _Prep:
    stopwords_ = frozenset({"yang", "berapa"})


class _Pipe:
    named_steps = {"prep": _Prep()}


class ModelStub:
    """Klasifikasi deterministik per kata kunci; bukan model penelitian."""

    method = "V3"
    pipe = _Pipe()

    def predict_one(self, pesan):
        p = pesan.lower()
        if "memilih bibit" in p:
            intent = "cara_memilih_bibit"
        elif "harga" in p:
            intent = "harga_produk"
        else:
            intent = "stok_bibit"
        return {"fallback": False, "intent": intent, "confidence": 0.99,
                "similarity": 0.9, "teks_koreksi": None,
                "prapemrosesan": p, "top": [], "alasan": "stub"}


class KlienStub:
    """Mapping/KB bergantung token: admin ditolak, konteks lain berbeda isi."""

    def __init__(self):
        self.calls = []

    def get(self, path, token, params=None):
        self.calls.append((path, token))
        if token == TOKEN_ADMIN:
            raise DataError("forbidden", 403)
        if path == "mapping":
            return {"mapping": []}
        if path.startswith("knowledge/"):
            isi = "KB-KONTEKS-UJI" if token == TOKEN_UJI else "KB-KONTEKS-PEKEBUN"
            return {"intent": path, "jawaban": isi, "sumber_referensi": "stub"}
        if path == "produk":
            if token == TOKEN_UJI:
                raise DataError("unavailable", 503)
            return {"jumlah_total": 1, "produk": [
                {"nama_produk": "Durian Contoh", "harga": 95000, "satuan": "kg",
                 "stok": 50, "tipe_produk": "ready_stock", "kategori": "Buah Durian",
                 "penjual": "Akun Uji Chatbot"}]}
        if path == "bibit":
            return {"total_semua": 80, "per_status": {}, "per_varietas": [],
                    "total_mati": 0, "total_ditanam": 0, "status_dipilih": None}
        raise DataError("unavailable")


def buat_app(klien):
    return service.create_app(client=klien, model=ModelStub(),
                              config={"CACHE_TTL": 60}).test_client()


def tanya(app, pesan, token):
    r = app.post("/chat", json={"pesan": pesan},
                 headers={"Authorization": "Bearer " + token})
    return r.get_json()


class CacheKonteksTest(unittest.TestCase):
    def test_token_tanpa_hak_tidak_menumpang_cache_hangat(self):
        klien = KlienStub()
        app = buat_app(klien)
        ok = tanya(app, "berapa stok bibit", TOKEN_PEKEBUN)
        self.assertEqual(ok["sumber"], "data")
        # Cache mapping kini hangat untuk pekebun; admin tetap harus
        # diperiksa ke Laravel dan ditolak, bukan dilayani cache.
        ditolak = tanya(app, "berapa stok bibit", TOKEN_ADMIN)
        self.assertEqual(ditolak["sumber"], "error")
        self.assertEqual(ditolak["intent"], "stok_bibit")  # klasifikasi tetap terbaca
        self.assertIn(("mapping", TOKEN_ADMIN), klien.calls)

    def test_token_sama_memakai_cache_konteks_lain_tidak(self):
        klien = KlienStub()
        app = buat_app(klien)
        q = "bagaimana cara memilih bibit durian"
        self.assertEqual(tanya(app, q, TOKEN_PEKEBUN)["jawaban"], "KB-KONTEKS-PEKEBUN")
        self.assertEqual(tanya(app, q, TOKEN_PEKEBUN)["jawaban"], "KB-KONTEKS-PEKEBUN")
        self.assertEqual(tanya(app, q, TOKEN_UJI)["jawaban"], "KB-KONTEKS-UJI")
        kb_calls = [c for c in klien.calls if c[0].startswith("knowledge/")]
        self.assertEqual(len(kb_calls), 2)  # sekali per konteks token

    def test_dua_instance_proses_tidak_berbagi_cache(self):
        # Simulasi pemisahan Flask produksi (5001) vs kandidat (5002):
        # instance kedua wajib mengambil mapping/KB sendiri.
        klien1, klien2 = KlienStub(), KlienStub()
        q = "bagaimana cara memilih bibit durian"
        tanya(buat_app(klien1), q, TOKEN_PEKEBUN)
        tanya(buat_app(klien2), q, TOKEN_PEKEBUN)
        self.assertTrue(any(c[0] == "mapping" for c in klien2.calls))
        self.assertTrue(any(c[0].startswith("knowledge/") for c in klien2.calls))

    def test_api_data_gagal_klasifikasi_tetap_terpisah(self):
        app = buat_app(KlienStub())
        r = tanya(app, "berapa harga durian musang king", TOKEN_UJI)
        self.assertEqual(r["intent"], "harga_produk")
        self.assertEqual(r["sumber"], "error")
        self.assertIn("tidak tersedia", r["jawaban"])


if __name__ == "__main__":
    unittest.main(verbosity=2)
