"""Uji ketahanan terhadap salah ketik: menyisipkan typo acak ke pertanyaan uji (v3, v4) dan membandingkan dengan teks bersih.
    python3 tools/uji_typo.py"""
import random
import re
import sys
from pathlib import Path

import joblib
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
sys.path[:0] = [str(ROOT), str(ROOT.parent / "service")]
import ood            # noqa: E402,F401
import preprocessing  # noqa: E402,F401

m = joblib.load(ROOT / "models" / "chatbot_model.joblib")
norm = lambda s: " ".join(re.sub(r"[^a-z0-9 ]", " ", s.lower()).split())
train = {norm(t) for f in ("dataset_latih", "ood_latih", "validasi_threshold") for t in pd.read_csv(ROOT / "data" / f"{f}.csv").teks_pertanyaan}

rows = []
for f in ("uji_v4.txt", "uji_v3.txt"):
    for l in open(ROOT / "tools" / f, encoding="utf-8"):
        if "|" in l and not l.startswith("#"):
            y, t = l.rstrip("\n").split("|", 1)
            if norm(t) not in train and re.fullmatch(r"[a-z0-9 ,'?.]+", t.strip().lower()):
                rows.append((y.strip(), t.strip()))
rows = list(dict.fromkeys(rows))

def typo(t, rng, jenis):
    kata = t.split()
    cand = [i for i, w in enumerate(kata) if len(w) >= 4 and w.isalpha()]
    if not cand:
        return t
    i = rng.choice(cand); w = kata[i]; p = rng.randrange(1, len(w) - 1)
    if jenis == "tukar":   w = w[:p] + w[p + 1] + w[p] + w[p + 2:]
    elif jenis == "hapus": w = w[:p] + w[p + 1:]
    elif jenis == "ganda": w = w[:p] + w[p] + w[p:]
    else:                  w = w[:p] + rng.choice("aiueonrstklm") + w[p + 1:]
    kata[i] = w
    return " ".join(kata)

def pred(t):
    r = m.predict_one(t)
    return "out_of_domain" if r["fallback"] else r["intent"]

print(f"N pertanyaan = {len(rows)} (in-domain {sum(y != 'out_of_domain' for y, _ in rows)}, OOD {sum(y == 'out_of_domain' for y, _ in rows)})")
base = {t: pred(t) for _, t in rows}
print(f"bersih: akurasi {sum(base[t] == y for y, t in rows) / len(rows):.4f}")
for jenis in ("tukar", "hapus", "ganda", "ganti"):
    tot = ok = rusak = bocor = ood_n = 0
    for seed in range(5):
        rng = random.Random(seed)
        for y, t in rows:
            p = pred(typo(t, rng, jenis)); tot += 1; ok += p == y
            if y != "out_of_domain": rusak += (base[t] == y and p != y)
            else:
                ood_n += 1; bocor += (p != "out_of_domain")
    print(f"typo {jenis:6s}: akurasi {ok / tot:.4f} | in-domain yang benar saat bersih lalu salah karena typo: {rusak} | OOD lolos jadi in-domain: {bocor}/{ood_n}")

# --- rincian: kebocoran OOD baru akibat typo + contoh kegagalan
bocor_bersih = sum(1 for y, t in rows if y == "out_of_domain" and base[t] != "out_of_domain")
print(f"\nOOD bersih yang sudah lolos tanpa typo: {bocor_bersih}/{sum(y == 'out_of_domain' for y, _ in rows)}")
rng = random.Random(1)
baru, rusak = {}, {}
for jenis in ("tukar", "hapus", "ganda", "ganti"):
    for y, t in rows:
        tt = typo(t, rng, jenis); p = pred(tt)
        if y == "out_of_domain" and base[t] == "out_of_domain" and p != "out_of_domain": baru[tt] = (t, p)
        if y != "out_of_domain" and base[t] == y and p != y: rusak[tt] = (t, p, y)
print(f"\nOOD yang BARU lolos karena typo: {len(baru)} contoh")
for tt, (t, p) in list(baru.items())[:12]: print(f"  '{tt}'  (asal: '{t}') -> {p}")
print(f"\nIn-domain yang BARU salah karena typo: {len(rusak)} contoh")
for tt, (t, p, y) in list(rusak.items())[:14]: print(f"  '{tt}'  (asal: '{t}') -> {p} (seharusnya {y})")
