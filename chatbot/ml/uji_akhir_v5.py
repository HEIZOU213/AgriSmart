#!/usr/bin/env python3
"""
Uji akhir v5: satu kali jalan memakai model yang sudah jadi (models/chatbot_model.joblib).

Soal dan model dibekukan (SHA-256) lebih dulu dengan --bekukan. Pengujian berhenti bila salah satu berkas berubah
atau bila hasil sudah ada, supaya soal ini tidak dipakai untuk menyetel model.

    python uji_akhir_v5.py --bekukan
    python uji_akhir_v5.py
"""
import argparse
import hashlib
import json
import sys
from datetime import datetime, timedelta, timezone
from math import sqrt
from pathlib import Path

import numpy as np
import pandas as pd
import sklearn
from sklearn.metrics import confusion_matrix, precision_recall_fscore_support

import joblib
from ood import OOD

DI_SINI = Path(__file__).resolve().parent
SOAL = DI_SINI / "data" / "uji_akhir_v5.csv"
MODEL = DI_SINI / "models" / "chatbot_model.joblib"
HASIL = DI_SINI / "results_uji_v5"
BEKU = HASIL / "pembekuan.json"


def sha256(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def sekarang():
    return datetime.now(timezone(timedelta(hours=7))).isoformat(timespec="seconds")


def wilson(benar, total, z=1.96):
    p = benar / total
    tengah, lebar = p + z * z / (2 * total), z * sqrt(p * (1 - p) / total + z * z / (4 * total * total))
    return [round((tengah - lebar) / (1 + z * z / total), 4), round((tengah + lebar) / (1 + z * z / total), 4)]


def ringkas(benar, total):
    return {"benar": int(benar), "total": int(total), "persen": round(100 * benar / total, 1), "ik95": wilson(benar, total)}


def makro(y, pred, labels):
    p, r, f, _ = precision_recall_fscore_support(y, pred, labels=labels, average="macro", zero_division=0)
    return {"presisi_makro": round(float(p), 4), "recall_makro": round(float(r), 4), "f1_makro": round(float(f), 4)}


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawTextHelpFormatter)
    ap.add_argument("--bekukan", action="store_true")
    a = ap.parse_args()
    HASIL.mkdir(exist_ok=True)

    if a.bekukan:
        if BEKU.exists():
            sys.exit("Soal sudah dibekukan.")
        BEKU.write_text(json.dumps({"waktu": sekarang(), "soal_sha256": sha256(SOAL), "model_sha256": sha256(MODEL)}, indent=2) + "\n")
        print(BEKU.read_text())
        return

    beku = json.loads(BEKU.read_text())
    if (HASIL / "ringkasan.json").exists():
        sys.exit("Uji akhir v5 sudah pernah dijalankan.")
    if (sha256(SOAL), sha256(MODEL)) != (beku["soal_sha256"], beku["model_sha256"]):
        sys.exit("Soal atau model berubah sejak dibekukan.")

    mulai, d, model = sekarang(), pd.read_csv(SOAL), joblib.load(MODEL)
    teks = d.teks_pertanyaan.tolist()
    awal = model.score(teks)[0]                       # intent teratas sebelum threshold
    satu = [model.predict_one(t) for t in teks]       # jalur yang sama dengan layanan Flask
    d["intent_sebelum_threshold"] = awal
    d["confidence"] = [s["confidence"] for s in satu]
    d["keputusan"] = ["ditolak" if s["fallback"] else "diterima" for s in satu]
    d["hasil_akhir"] = [s["intent"] or OOD for s in satu]
    d["benar"] = d.hasil_akhir == d.intent
    d.to_csv(HASIL / "semua_prediksi.csv", index=False)
    d[~d.benar].to_csv(HASIL / "salah_prediksi.csv", index=False)

    dalam, luar = d[d.intent != OOD], d[d.intent == OOD]
    intents = sorted(dalam.intent.unique())
    label = intents + [OOD]
    p, r, f, n = precision_recall_fscore_support(d.intent, d.hasil_akhir, labels=label, zero_division=0)
    pd.DataFrame({
        "intent": label, "jumlah_soal": n,
        "benar_sebelum_threshold": [int((g.intent_sebelum_threshold == i).sum()) if i != OOD else ""
                                    for i in label for g in [d[d.intent == i]]],
        "benar_setelah_threshold": [int(d[d.intent == i].benar.sum()) for i in label],
        "presisi": p.round(4), "recall": r.round(4), "f1": f.round(4)}).to_csv(HASIL / "per_intent.csv", index=False)
    pd.DataFrame(confusion_matrix(d.intent, d.hasil_akhir, labels=label), index=label, columns=label).to_csv(
        HASIL / "confusion_matrix.csv")

    ringkasan = {
        "mulai": mulai, "selesai": sekarang(), "scikit_learn": sklearn.__version__, "python": sys.version.split()[0],
        "varian": model.method, "threshold": model.tau_p,
        "pembekuan": beku, "soal_sha256_sesudah": sha256(SOAL), "model_sha256_sesudah": sha256(MODEL),
        "sebelum_threshold_10_intent": {
            "akurasi": ringkas((dalam.intent_sebelum_threshold == dalam.intent).sum(), len(dalam)),
            **makro(dalam.intent, dalam.intent_sebelum_threshold, intents)},
        "setelah_threshold_11_kelas": {
            "akurasi": ringkas(d.benar.sum(), len(d)), **makro(d.intent, d.hasil_akhir, label)},
        "dalam_domain_diterima": ringkas((dalam.keputusan == "diterima").sum(), len(dalam)),
        "dalam_domain_diterima_dan_benar": ringkas(dalam.benar.sum(), len(dalam)),
        "luar_domain_ditolak": ringkas(luar.benar.sum(), len(luar)),
        "luar_domain_ditolak_per_kelompok": {k: ringkas(g.benar.sum(), len(g)) for k, g in luar.groupby("kelompok")},
        "intent_dari_referensi_benar": ringkas(*[f(dalam[dalam.referensi != "fitur modul"].benar) for f in (np.sum, len)]),
        "intent_layanan_benar": ringkas(*[f(dalam[dalam.referensi == "fitur modul"].benar) for f in (np.sum, len)]),
    }
    (HASIL / "ringkasan.json").write_text(json.dumps(ringkasan, indent=2, ensure_ascii=False) + "\n")
    print(json.dumps(ringkasan, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
