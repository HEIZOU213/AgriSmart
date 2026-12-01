"""Evaluasi model pada file uji berformat 'intent|pertanyaan' (mis. tools/uji_v4.txt). Jalankan dari chatbot/ml:
    python3 tools/evaluasi_txt.py tools/uji_v4.txt
Pertanyaan yang sama dengan data latih/validasi dikeluarkan dan dilaporkan."""
import re
import sys
from pathlib import Path

import joblib
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
sys.path[:0] = [str(ROOT), str(ROOT.parent / "service")]
import ood            # noqa: E402,F401
import preprocessing  # noqa: E402,F401

norm = lambda s: " ".join(re.sub(r"[^a-z0-9 ]", " ", s.lower()).split())
m = joblib.load(ROOT / "models" / "chatbot_model.joblib")
train = {norm(t) for f in ("dataset_latih", "ood_latih", "validasi_threshold") for t in pd.read_csv(ROOT / "data" / f"{f}.csv").teks_pertanyaan}
rows = []
for l in open(sys.argv[1], encoding="utf-8"):
    if "|" in l and not l.startswith("#"):
        y, t = l.rstrip("\n").split("|", 1)
        rows.append((y.strip(), t.strip()))
dup = [r for r in rows if norm(r[1]) in train]
rows = [r for r in rows if norm(r[1]) not in train]
res = []
for y, t in rows:
    r = m.predict_one(t)
    res.append((y, "out_of_domain" if r["fallback"] else r["intent"], t, r["confidence"]))
ind = [x for x in res if x[0] != "out_of_domain"]
oo = [x for x in res if x[0] == "out_of_domain"]
print(f"dikeluarkan karena sama dengan data latih: {len(dup)} | N={len(res)}")
print(f"akurasi total {sum(a == b for a, b, _, _ in res) / len(res):.4f} | in-domain {sum(a == b for a, b, _, _ in ind)}/{len(ind)} | OOD tertolak {sum(b == 'out_of_domain' for _, b, _, _ in oo)}/{len(oo)}")
for y, p, t, c in res:
    if y != p:
        print(f"  SALAH aktual={y} prediksi={p} ({c:.2f}) | {t}")
