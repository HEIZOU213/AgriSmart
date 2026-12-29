#!/usr/bin/env python3
"""
Evaluasi koreksi typo dengan typo BUATAN (synthetic), bahan Bab 4.2.

Pertanyaan bersih diberi typo acak pada kata domain, lalu diukur:
  1. Pemulihan : % kata bertypo yang kembali ke kata aslinya
  2. Salah koreksi: % kata yang SUDAH BENAR (pertanyaan bersih) malah diubah
  3. Dampak ke intent: akurasi SVM pada pertanyaan bertypo (rata-rata beberapa seed)

    python eval_typo.py --data-dir data --out-dir results
"""
import argparse
import random
import warnings
from collections import Counter, defaultdict
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.pipeline import Pipeline
from sklearn.svm import SVC

from preprocessing import TextPreprocessor
from train import PRAPROSES_PROPOSAL

warnings.filterwarnings("ignore")
OOD = "out_of_domain"
SEED = 42

# tetangga tuts QWERTY, untuk typo "ganti huruf"
NEIGH = {"q": "wa", "w": "qes", "e": "wrd", "r": "etf", "t": "ryg", "y": "tuh", "u": "yij", "i": "uok", "o": "ipl", "p": "ol",
         "a": "qsz", "s": "awdx", "d": "serf", "f": "drtg", "g": "ftyh", "h": "gyuj", "j": "huik", "k": "jiol", "l": "kop",
         "z": "asx", "x": "zsdc", "c": "xdfv", "v": "cfgb", "b": "vghn", "n": "bhjm", "m": "njk"}
OPS = ["hapus", "tukar", "ganti", "sisip", "ganti_awal"]


def make_typo(word, op, rng):
    n = len(word)
    if op == "hapus":
        i = rng.randrange(1, n)
        return word[:i] + word[i + 1:]
    if op == "tukar":
        idx = [i for i in range(1, n - 1) if word[i] != word[i + 1]]
        if not idx:
            return None
        i = rng.choice(idx)
        return word[:i] + word[i + 1] + word[i] + word[i + 2:]
    if op == "ganti":
        i = rng.randrange(1, n)
        c = rng.choice(NEIGH.get(word[i], "aeiou"))
        return word[:i] + c + word[i + 1:] if c != word[i] else None
    if op == "sisip":
        i = rng.randrange(1, n)
        return word[:i] + word[i] + word[i:]
    if op == "ganti_awal":
        c = rng.choice(NEIGH.get(word[0], "aeiou"))
        return c + word[1:] if c != word[0] else None


def build(train_x, **kw):
    return Pipeline([("prep", TextPreprocessor(**kw)),
                     ("tfidf", TfidfVectorizer(ngram_range=(1, 2), sublinear_tf=True)),
                     ("svm", SVC(kernel="linear", C=1.0, probability=True, random_state=SEED))])


CONFIGS = {
    "A. Tanpa koreksi typo":                       dict(use_typo_correction=False),
    "B. Levenshtein biasa, jarak 1":       dict(typo_guard_dict=False, typo_strict=False),
    "C. + kamus Sastrawi (kata baku tidak diubah)": dict(typo_guard_dict=True, typo_strict=False),
    "D. + aturan ketat (huruf awal, bukan ke stopword, Damerau)": dict(typo_guard_dict=True, typo_strict=True),
    "E. Aturan ketat tanpa kamus (pembanding)":    dict(typo_guard_dict=False, typo_strict=True),
    "F. Levenshtein maks. 2, kosakata data latih (proposal, dipakai)": dict(use_slang=False, **PRAPROSES_PROPOSAL),
}


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--data-dir", default="data")
    ap.add_argument("--out-dir", default="results")
    ap.add_argument("--seeds", type=int, default=5)
    a = ap.parse_args()
    D, O = Path(a.data_dir), Path(a.out_dir)
    O.mkdir(parents=True, exist_ok=True)

    train = pd.read_csv(D / "dataset_latih.csv")
    held = pd.concat([pd.read_csv(D / "uji_akhir.csv"), pd.read_csv(D / "uji_akhir_v2.csv")])
    held_in = held[held.intent != OOD].reset_index(drop=True)
    clean_all = pd.concat([pd.read_csv(D / f) for f in ("validasi_threshold.csv", "uji_akhir.csv", "uji_akhir_v2.csv")])
    X, y = train.teks_pertanyaan.to_numpy(), train.intent.to_numpy()

    # kosakata domain (untuk memilih kata yang pantas diberi typo)
    probe = TextPreprocessor().fit(X)
    vocab, stop = probe.vocab_, probe.stopwords_
    eligible = lambda t: t in vocab and len(t) >= 5 and t not in stop and not t.isdigit()

    # ---------- kasus typo tingkat kata ----------
    rng = random.Random(SEED)
    cases = []   # (asli, typo, op)
    words = sorted({t for q in held_in.teks_pertanyaan for t in probe._tokens(q) if eligible(t)})
    for w in words:
        for op in OPS:
            for _ in range(3):
                t = make_typo(w, op, rng)
                if t and t != w and t not in vocab:      # typo yang kebetulan jadi kata domain lain tidak adil
                    cases.append((w, t, op))
    print(f"kata domain unik: {len(words)} | kasus typo: {len(cases)}")

    rows, fp_rows, down_rows = [], [], []
    for name, kw in CONFIGS.items():
        prep = TextPreprocessor(**kw).fit(X)
        # 1. pemulihan
        ok = defaultdict(lambda: [0, 0])
        for w, t, op in cases:
            c = prep._correct(t) if prep.use_typo_correction else t
            ok[op][0] += (c == w); ok[op][1] += 1
        rec = {op: ok[op][0] / ok[op][1] for op in OPS}
        main_ops = ["hapus", "tukar", "ganti", "sisip"]
        rec_main = sum(ok[o][0] for o in main_ops) / sum(ok[o][1] for o in main_ops)
        # 2. salah koreksi pada pertanyaan bersih (semua kata, termasuk di luar domain)
        changed, total, ex = 0, 0, Counter()
        for q in clean_all.teks_pertanyaan:
            for t in prep._tokens(q):
                total += 1
                if prep.use_typo_correction:
                    c = prep._correct(t)
                    if c != t:
                        changed += 1; ex[(t, c)] += 1
        rows.append({"konfigurasi": name, **{f"pulih_{o}": rec[o] for o in OPS}, "pulih_rata2_4jenis": rec_main,
                     "kata_benar_diubah": changed, "total_kata": total, "salah_koreksi_%": 100 * changed / total})
        fp_rows.append((name, ex))

        # 3. dampak ke intent (rata-rata beberapa seed)
        pipe = build(X, **kw).fit(X, y)
        clean_acc = (pipe.predict(held_in.teks_pertanyaan) == held_in.intent.to_numpy()).mean()
        accs = []
        for s in range(a.seeds):
            r = random.Random(1000 + s)
            noisy = []
            for q in held_in.teks_pertanyaan:
                toks = q.split()
                idx = [i for i, t in enumerate(toks) if eligible(t.lower())]
                r.shuffle(idx)
                for i in idx[:2]:
                    op = r.choices(OPS, weights=[3, 3, 3, 3, 1])[0]
                    t = make_typo(toks[i].lower(), op, r)
                    if t and t != toks[i].lower():
                        toks[i] = t
                noisy.append(" ".join(toks))
            accs.append((pipe.predict(noisy) == held_in.intent.to_numpy()).mean())
        down_rows.append({"konfigurasi": name, "akurasi_bersih": clean_acc,
                          "akurasi_bertypo_rata2": float(np.mean(accs)), "std": float(np.std(accs, ddof=1))})

    res = pd.DataFrame(rows)
    down = pd.DataFrame(down_rows)
    res.to_csv(O / "typo_pemulihan_dan_salah_koreksi.csv", index=False)
    down.to_csv(O / "typo_dampak_intent.csv", index=False)
    with open(O / "typo_contoh_salah_koreksi.txt", "w", encoding="utf-8") as f:
        for name, ex in fp_rows:
            f.write(f"## {name}\n")
            for (t, c), n in sorted(ex.items()):
                f.write(f"  {t} -> {c}  (x{n})\n")
            f.write("\n")

    pd.set_option("display.width", 250); pd.set_option("display.max_colwidth", 60)
    print("\n== Pemulihan kata bertypo & salah koreksi ==")
    print(res.round(3).to_string(index=False))
    print("\n== Dampak ke akurasi intent (pertanyaan in-domain; typo buatan) ==")
    print(down.round(4).to_string(index=False))
    print("\ncontoh salah koreksi: lihat", O / "typo_contoh_salah_koreksi.txt")


if __name__ == "__main__":
    main()
