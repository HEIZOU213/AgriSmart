#!/usr/bin/env python3
"""
Perbandingan cara menolak pertanyaan di luar domain (OOD), bahan Bab 4.5.

Varian:
  V0  Bab 3 apa adanya      : terima bila probabilitas tertinggi SVM >= tau
  V1  + kemiripan kNN       : terima bila prob >= tau_p DAN kemiripan kosinus maks. ke data latih >= tau_s
  V2  + kelas out_of_domain : SVM dilatih dengan kelas ke-11 (data data/ood_latih.csv); tolak bila diprediksi
                              OOD atau prob < tau
  V3  V2 + kemiripan kNN

ATURAN KETAT: semua parameter (tau) dipilih dari data VALIDASI saja. Data uji hanya dipakai untuk melapor.
Uji v1 (uji_akhir.csv) dan uji v2 (uji_akhir_v2.csv) sudah pernah dilihat saat pengembangan; uji v3 (uji_akhir_v3.csv)
tidak sepenuhnya independen; uji v4 (uji_akhir_v4.csv) dibekukan sebelum pelatihan ulang dan menjadi angka utama.

    python ood_experiments.py --data-dir data --out-dir results
"""
import argparse
import warnings
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.metrics import roc_auc_score

from ood import OOD, build_pipeline, decide, features, metrics, reference_matrix, select
from train import PRAPROSES_PROPOSAL

warnings.filterwarnings("ignore")
TYPO = {"F (proposal, dipakai)": dict(use_slang=False, **PRAPROSES_PROPOSAL),
        "D (ketat + kamus)": dict(typo_guard_dict=True, typo_strict=True),
        "E (ketat, tanpa kamus)": dict(typo_guard_dict=False, typo_strict=True)}


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--data-dir", default="data")
    ap.add_argument("--out-dir", default="results")
    a = ap.parse_args()
    D, O = Path(a.data_dir), Path(a.out_dir)
    O.mkdir(parents=True, exist_ok=True)

    train = pd.read_csv(D / "dataset_latih.csv")
    ood_tr = pd.read_csv(D / "ood_latih.csv")
    val = pd.read_csv(D / "validasi_threshold.csv")
    splits = {"validasi (dipakai memilih)": val,
              "uji v1 (pernah dilihat)": pd.read_csv(D / "uji_akhir.csv"),
              "uji v2 (belum pernah dilihat)": pd.read_csv(D / "uji_akhir_v2.csv"),
              "uji v3 (tidak sepenuhnya independen)": pd.read_csv(D / "uji_akhir_v3.csv"),
              "uji v4 (utama)": pd.read_csv(D / "uji_akhir_v4.csv")}
    X_in, y_in = train.teks_pertanyaan.to_numpy(), train.intent.to_numpy()
    X_all = np.concatenate([X_in, ood_tr.teks_pertanyaan.to_numpy()])
    y_all = np.concatenate([y_in, ood_tr.intent.to_numpy()])

    rows, auc_rows = [], []
    for tname, tkw in TYPO.items():
        pipe_a = build_pipeline(**tkw).fit(X_in, y_in)        # untuk V0, V1
        pipe_b = build_pipeline(**tkw).fit(X_all, y_all)      # untuk V2, V3 (ada kelas OOD)
        ref_a, ref_b = reference_matrix(pipe_a, X_in), reference_matrix(pipe_b, X_in)
        feats = {}
        for sname, d in splits.items():
            is_in = (d.intent != OOD).to_numpy()
            true = d.intent.to_numpy()
            feats[sname] = {"A": features(pipe_a, d.teks_pertanyaan, ref_a),
                            "B": features(pipe_b, d.teks_pertanyaan, ref_b), "is_in": is_in, "true": true}
        for method in ("V0", "V1", "V2", "V3"):
            key = "A" if method in ("V0", "V1") else "B"
            v = feats["validasi (dipakai memilih)"]
            tp, ts = select(method, v[key], v["is_in"], v["true"])
            for sname in splits:
                f = feats[sname]
                pred, pmax, _, sim = f[key]
                acc = decide(method, pred, pmax, sim, tp, ts)
                rows.append({"typo": tname, "varian": method, "tau_p": tp, "tau_s": ts if method in ("V1", "V3") else np.nan,
                             "data": sname, **metrics(f["is_in"], acc, f["true"], pred)})
        # AUROC bebas ambang (seberapa baik skor memisahkan in vs OOD)
        for sname in splits:
            f = feats[sname]
            for lab, sc in (("prob maks. (V0)", f["A"][1]), ("kemiripan kNN saja", f["A"][3]),
                            ("prob maks. in-domain (V2)", np.where(f["B"][0] == OOD, 0.0, f["B"][1])),
                            ("V3: prob x kemiripan", np.where(f["B"][0] == OOD, 0.0, f["B"][1]) * f["B"][3])):
                auc_rows.append({"typo": tname, "skor": lab, "data": sname, "AUROC": roc_auc_score(f["is_in"], sc)})

    res = pd.DataFrame(rows)
    auc = pd.DataFrame(auc_rows)
    res.to_csv(O / "ood_perbandingan.csv", index=False)
    auc.to_csv(O / "ood_auroc.csv", index=False)

    pd.set_option("display.width", 260)
    cols = ["varian", "tau_p", "tau_s", "terima_in", "tolak_ood", "f1_in_vs_ood", "akurasi_11kelas", "f1_macro_11kelas", "akurasi_intent_diterima"]
    for tname in TYPO:
        for sname in splits:
            print(f"\n=== typo {tname} | {sname} ===")
            print(res[(res.typo == tname) & (res.data == sname)][cols].round(3).to_string(index=False))
    print("\n=== AUROC (bebas ambang) ===")
    print(auc.pivot_table(index=["typo", "skor"], columns="data", values="AUROC").round(3).to_string())


if __name__ == "__main__":
    main()
