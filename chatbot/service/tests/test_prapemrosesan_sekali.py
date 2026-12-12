"""Prapemrosesan (koreksi typo + stemming) harus dijalankan SEKALI per pertanyaan, dan hasil prediksi tidak berubah."""
import sys
from pathlib import Path

ML = Path(__file__).resolve().parents[2] / "ml"
sys.path.insert(0, str(ML))

import joblib  # noqa: E402
import ood  # noqa: E402,F401

MODEL = joblib.load(ML / "models" / "chatbot_model.joblib")


def test_transform_dipanggil_sekali_per_pertanyaan():
    prep = MODEL.pipe.named_steps["prep"]
    asli, n = prep.transform, {"n": 0}

    def hitung(X):
        n["n"] += 1
        return asli(X)

    prep.transform = hitung
    try:
        MODEL.predict_one("stok bibt durain mussang king")
    finally:
        del prep.transform
    assert n["n"] == 1


def test_hasil_konsisten_dengan_jalur_batch():
    for q in ["stok bibit durian saya berapa", "jadwal pemupukan minggu ini", "cuaca hari ini bagus ga", "halo"]:
        r = MODEL.predict_one(q)
        batch = MODEL.predict_label([q])[0]
        assert (r["intent"] or ood.OOD) == batch, q
