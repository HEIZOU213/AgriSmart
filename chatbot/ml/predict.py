#!/usr/bin/env python3
"""
Uji model tersimpan dari terminal.

    python predict.py "berapa harga durian musang king"
    python predict.py            # mode interaktif (ketik 'q' untuk keluar)

Model (models/chatbot_model.joblib) sudah memuat prapemrosesan, TF-IDF, SVM, dan aturan
penolakan pertanyaan di luar domain, jadi aplikasi lain (mis. Flask) cukup:

    import preprocessing, ood            # wajib agar joblib bisa memuat kelasnya
    model = joblib.load("models/chatbot_model.joblib")
    hasil = model.predict_one("pertanyaan pengguna")   # dict: intent / fallback / confidence / ...
"""
import json
import sys
from pathlib import Path

import joblib

import ood  # noqa: F401  (diperlukan agar joblib bisa memuat ChatbotModel)
import preprocessing  # noqa: F401  (diperlukan agar joblib bisa memuat TextPreprocessor)

MODEL_DIR = Path(__file__).with_name("models")


def load():
    return joblib.load(MODEL_DIR / "chatbot_model.joblib")


def show(r):
    print(f"  prapemrosesan : {r['prapemrosesan']!r}")
    print(f"  top kelas     : {r['top']}")
    print(f"  probabilitas  : {r['confidence']} | kemiripan data latih: {r['similarity']}")
    if r["fallback"]:
        print(f"  keputusan     : FALLBACK (di luar domain) - {r['alasan']}")
    else:
        print(f"  keputusan     : {r['intent']}")


if __name__ == "__main__":
    model = load()
    print(f"varian {model.method} | tau_p={model.tau_p} tau_s={model.tau_s}")
    if len(sys.argv) > 1:
        show(model.predict_one(" ".join(sys.argv[1:])))
    else:
        while True:
            q = input("pertanyaan> ").strip()
            if q.lower() in {"q", "quit", "exit"}:
                break
            if q:
                show(model.predict_one(q))
