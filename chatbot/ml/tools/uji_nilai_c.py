"""Percobaan nilai C SVM pada validasi silang berkelompok (hanya data latih; tidak menyentuh data validasi/uji).

Dipakai untuk memeriksa apakah nilai C = 1,0 (proposal) perlu diganti. Hasil: results/cv_nilai_c.csv
Jalankan dari folder chatbot/ml:  python tools/uji_nilai_c.py
"""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
import numpy as np, pandas as pd
from sklearn.base import clone
from sklearn.metrics import accuracy_score, f1_score
from sklearn.model_selection import StratifiedGroupKFold
from ood import build_pipeline, SEED

train = pd.read_csv("data/dataset_latih.csv")
X, y = train["teks_pertanyaan"].to_numpy(), train["intent"].to_numpy()
g = train["kelompok"].fillna("").to_numpy(); g = np.where(g == "", np.arange(len(g)).astype(str), g)
splits = list(StratifiedGroupKFold(n_splits=5, shuffle=True, random_state=SEED).split(X, y, g))
rows = []
for C in (0.1, 0.5, 1.0, 2.0, 5.0, 10.0):
    acc, f1 = [], []
    for tr, va in splits:
        p = clone(build_pipeline()); p.set_params(svm__C=C, svm__probability=False).fit(X[tr], y[tr])
        pr = p.predict(X[va]); acc.append(accuracy_score(y[va], pr)); f1.append(f1_score(y[va], pr, average="macro"))
    rows.append({"C": C, "akurasi": np.mean(acc), "f1_macro": np.mean(f1)})
    print(rows[-1])
pd.DataFrame(rows).to_csv("results/cv_nilai_c.csv", index=False)
