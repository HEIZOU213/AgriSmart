#!/usr/bin/env python3
"""
Pipeline pelatihan chatbot intent: TF-IDF + SVM (Bab 3.2 langkah 3-6).

Jalankan ulang kapan saja data berubah:
    python train.py --data-dir data --out-dir .

Masukan (folder data/), kolom: teks_pertanyaan, intent, sumber_modul, status_validasi
    dataset_latih.csv       data latih in-domain (intent bernama)
    validasi_threshold.csv  in-domain + baris intent 'out_of_domain'
    uji_akhir.csv           in-domain + baris intent 'out_of_domain'  (uji v1)
  Opsional:
    ood_latih.csv           contoh out-of-domain untuk melatih kelas ke-11 (varian V2/V3)
    uji_akhir_v2.csv        uji yang belum dipakai memilih apa pun (sudah pernah dilihat saat pengembangan tahap 2)
    uji_akhir_v3.csv        uji ditulis tangan; satu kegagalannya mendorong penambahan data latih (tidak sepenuhnya independen)
    uji_akhir_v4.csv        uji ditulis SEBELUM pelatihan ulang dan dibekukan (sha256), dievaluasi satu kali (angka utama bila ada)

Keluaran:
    results/   tabel metrik, confusion matrix, threshold, report.md (bahan Bab 4)
    models/    chatbot_model.joblib (pipeline + aturan penolakan OOD), threshold.json, metadata.json
"""

import argparse
import hashlib
import json
import platform
import sys
import time
import warnings
from datetime import datetime
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
import sklearn
from sklearn.base import clone
from sklearn.metrics import (accuracy_score, classification_report,
                             confusion_matrix, f1_score,
                             precision_recall_fscore_support)
from sklearn.model_selection import StratifiedGroupKFold, StratifiedKFold

from ood import (METHODS, OOD, SEED, USES_OOD_CLASS, USES_SIM, ChatbotModel, build_pipeline, decide,
                 features, metrics, reference_matrix, select)

# scikit-learn >= 1.9 menandai SVC(probability=True) sebagai deprecated (dihapus di 1.11).
# Rancangan Bab 3 memakai SVC(probability=True) dengan Platt scaling [18], jadi dipertahankan
# dan versinya dikunci di requirements.txt (scikit-learn < 1.11).
warnings.filterwarnings("ignore", message=".*`probability` parameter.*", category=FutureWarning)

# Proposal 2.1.5 butir 3: setiap token dibandingkan dengan kosakata data latih, jarak edit Levenshtein maksimal dua.
PRAPROSES_PROPOSAL = {"typo_strict": False, "typo_guard_dict": False, "typo_context": False, "extra_vocab_file": None,
                      "max_dist_short": 2, "max_dist_long": 2}
THRESHOLD_GRID = [round(x, 2) for x in np.arange(0.30, 0.96, 0.05)]
INITIAL_THRESHOLD = 0.60  # nilai awal rancangan (Bab 3.3.2)
NAMA_VARIAN = {"V0": "V0 prob. saja (rancangan Bab 3)", "V1": "V1 prob. + kemiripan",
               "V2": "V2 kelas OOD + prob.", "V3": "V3 kelas OOD + prob. + kemiripan"}


def macro_metrics(y_true, y_pred):
    p, r, f, _ = precision_recall_fscore_support(y_true, y_pred, average="macro", zero_division=0)
    return {"accuracy": accuracy_score(y_true, y_pred),
            "precision_macro": p, "recall_macro": r, "f1_macro": f}


def sha256(path):
    return hashlib.sha256(Path(path).read_bytes()).hexdigest()[:16]


def md_table(df, floatfmt="{:.4f}"):
    cols = list(df.columns)
    lines = ["| " + " | ".join(map(str, cols)) + " |", "|" + "|".join(["---"] * len(cols)) + "|"]
    for _, row in df.iterrows():
        cells = [floatfmt.format(v) if isinstance(v, (float, np.floating)) else str(v) for v in row]
        lines.append("| " + " | ".join(cells) + " |")
    return "\n".join(lines)


def save_confusion(cm, labels, csv_path, png_path, title, plots):
    pd.DataFrame(cm, index=labels, columns=labels).to_csv(csv_path)
    if not plots:
        return
    try:
        import matplotlib
        matplotlib.use("Agg")
        import matplotlib.pyplot as plt
    except ImportError:
        return
    fig, ax = plt.subplots(figsize=(8.5, 7))
    im = ax.imshow(cm, cmap="Blues")
    ax.set_xticks(range(len(labels)))
    ax.set_yticks(range(len(labels)))
    ax.set_xticklabels(labels, rotation=60, ha="right", fontsize=8)
    ax.set_yticklabels(labels, fontsize=8)
    ax.set_xlabel("Prediksi")
    ax.set_ylabel("Aktual")
    ax.set_title(title)
    for i in range(len(labels)):
        for j in range(len(labels)):
            if cm[i, j]:
                ax.text(j, i, int(cm[i, j]), ha="center", va="center", fontsize=8,
                        color="white" if cm[i, j] > cm.max() / 2 else "black")
    fig.colorbar(im, ax=ax, fraction=0.046)
    fig.tight_layout()
    fig.savefig(png_path, dpi=200)
    plt.close(fig)


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawTextHelpFormatter)
    ap.add_argument("--data-dir", default="data")
    ap.add_argument("--out-dir", default=".")
    ap.add_argument("--stopwords", default="auto", choices=["auto", "nltk", "file"],
                    help="sumber stopword (auto = NLTK bila ada, jika tidak stopwords_id.txt)")
    ap.add_argument("--no-slang", action="store_true", help="matikan normalisasi singkatan")
    ap.add_argument("--ood-method", default="auto", choices=["auto", *METHODS],
                    help="cara menolak pertanyaan di luar domain (auto = terbaik pada data VALIDASI)")
    ap.add_argument("--profil", default="proposal", choices=["proposal", "pengembangan"],
                    help="proposal = persis Bab 3 proposal: koreksi typo Levenshtein maks. 2 dengan kosakata data latih saja,\n"
                         "StratifiedKFold, dan penolakan di luar domain hanya dengan threshold confidence (V0). "
                         "pengembangan = metode pembanding (kelas out_of_domain + kemiripan)")
    ap.add_argument("--no-plots", action="store_true")
    args = ap.parse_args()
    proposal = args.profil == "proposal"
    if proposal and args.ood_method not in ("auto", "V0"):
        sys.exit("--profil proposal hanya memakai V0 (threshold confidence).")

    data_dir, out_dir = Path(args.data_dir), Path(args.out_dir)
    res_dir, mod_dir = out_dir / "results", out_dir / "models"
    res_dir.mkdir(parents=True, exist_ok=True)
    mod_dir.mkdir(parents=True, exist_ok=True)
    plots = not args.no_plots

    required = {"latih": "dataset_latih.csv", "validasi": "validasi_threshold.csv", "uji_v1": "uji_akhir.csv"}
    optional = {"ood_latih": "ood_latih.csv", "uji_v2": "uji_akhir_v2.csv", "uji_v3": "uji_akhir_v3.csv", "uji_v4": "uji_akhir_v4.csv"}
    files = {k: data_dir / v for k, v in required.items()}
    for p in files.values():
        if not p.exists():
            sys.exit(f"File tidak ditemukan: {p}")
    files.update({k: data_dir / v for k, v in optional.items() if (data_dir / v).exists()})
    D = {k: pd.read_csv(p) for k, p in files.items()}
    train, val = D["latih"], D["validasi"]
    tests = {k: D[k] for k in ("uji_v1", "uji_v2", "uji_v3", "uji_v4") if k in D}   # urutan: v1 sampai v4 (terakhir = angka utama)
    primary = [k for k in ("uji_v4", "uji_v3", "uji_v2", "uji_v1") if k in tests][0]
    has_ood_train = "ood_latih" in D and not proposal      # proposal: 10 intent, tanpa kelas out_of_domain
    methods = ["V0"] if proposal else list(METHODS) if has_ood_train else [m for m in METHODS if not USES_OOD_CLASS[m]]

    # ---- pemeriksaan data ----
    for name, d in D.items():
        d["teks_pertanyaan"] = d["teks_pertanyaan"].astype(str).str.strip()
        if d["teks_pertanyaan"].eq("").any() or d["intent"].isna().any():
            sys.exit(f"Data {name} memiliki baris kosong.")
    if (train["intent"] == OOD).any():
        sys.exit("Data latih tidak boleh berisi baris out_of_domain.")
    if has_ood_train and not (D["ood_latih"]["intent"] == OOD).all():
        sys.exit("ood_latih.csv hanya boleh berisi intent out_of_domain.")
    norm = lambda s: s.str.lower().str.replace(r"[^a-z0-9 ]", "", regex=True).str.strip()
    sets = {k: set(norm(d.teks_pertanyaan)) for k, d in D.items()}
    names = list(sets)
    for i, a in enumerate(names):
        for b in names[i + 1:]:
            dup = sets[a] & sets[b]
            if dup:
                sys.exit(f"Pertanyaan yang sama muncul di {a} dan {b}: {sorted(dup)[:3]} ...")
    intents = sorted(train["intent"].unique())
    unknown = set().union(*[set(d.intent) for k, d in D.items() if k in ("validasi", *tests)]) - set(intents) - {OOD}
    if unknown:
        sys.exit(f"Intent di validasi/uji yang tidak ada di data latih: {sorted(unknown)}")
    print("Data: " + " | ".join(f"{k} {len(d)}" for k, d in D.items()) + f" | {len(intents)} intent")

    X, y = train["teks_pertanyaan"].to_numpy(), train["intent"].to_numpy()
    slang = not args.no_slang and not proposal
    base = build_pipeline(args.stopwords, slang, **(PRAPROSES_PROPOSAL if proposal else {}))

    # ================== 1. Stratified 5-Fold CV (intent in-domain) ==================
    # Bila data latih punya kolom `kelompok` (variasi pertanyaan dari topik yang sama), lipatan dibuat per kelompok
    # supaya parafrasa satu topik tidak tersebar ke lipatan latih dan lipatan uji (Stratified Group K-Fold).
    grouped = not proposal and "kelompok" in train.columns and train["kelompok"].fillna("").ne("").any()
    if grouped:
        groups = train["kelompok"].fillna("").to_numpy()
        groups = np.where(groups == "", np.arange(len(groups)).astype(str), groups)   # tanpa kelompok -> satu baris satu kelompok
        skf = StratifiedGroupKFold(n_splits=5, shuffle=True, random_state=SEED)
        splits = skf.split(X, y, groups)
        print("  validasi silang: Stratified Group 5-Fold (per kelompok topik)")
    else:
        skf = StratifiedKFold(n_splits=5, shuffle=True, random_state=SEED)
        splits = skf.split(X, y)
    rows, cv_true, cv_pred, cv_text = [], [], [], []
    for k, (tr, va) in enumerate(splits, 1):
        t0 = time.time()
        pipe = clone(base).fit(X[tr], y[tr])          # TF-IDF hanya di-fit pada data latih fold
        pred = pipe.predict(X[va])
        m = macro_metrics(y[va], pred)
        m.update(fold=k, n_latih=len(tr), n_validasi=len(va), detik=round(time.time() - t0, 2))
        rows.append(m)
        cv_true += list(y[va]); cv_pred += list(pred); cv_text += list(X[va])
        print(f"  fold {k}: acc={m['accuracy']:.4f} f1_macro={m['f1_macro']:.4f}")
    cv = pd.DataFrame(rows)[["fold", "n_latih", "n_validasi", "accuracy", "precision_macro",
                             "recall_macro", "f1_macro", "detik"]]
    cv.to_csv(res_dir / "cv_per_fold.csv", index=False)
    summ = pd.DataFrame({"metrik": ["accuracy", "precision_macro", "recall_macro", "f1_macro"],
                         "rata_rata": [cv[c].mean() for c in ["accuracy", "precision_macro", "recall_macro", "f1_macro"]],
                         "std": [cv[c].std(ddof=1) for c in ["accuracy", "precision_macro", "recall_macro", "f1_macro"]]})
    summ.to_csv(res_dir / "cv_summary.csv", index=False)
    save_confusion(confusion_matrix(cv_true, cv_pred, labels=intents), intents,
                   res_dir / "cv_confusion_matrix.csv", res_dir / "cv_confusion_matrix.png",
                   "Confusion matrix gabungan 5 fold (data latih)", plots)
    pd.DataFrame({"teks_pertanyaan": cv_text, "aktual": cv_true, "prediksi": cv_pred}) \
        .query("aktual != prediksi").to_csv(res_dir / "cv_salah_prediksi.csv", index=False)

    # ================== 2. Latih ulang pada seluruh data latih ==================
    pipe_a = clone(base).fit(X, y)                                   # 10 intent (V0, V1; juga skenario A)
    stop_label = pipe_a.named_steps["prep"].stopwords_label_
    ref_a = reference_matrix(pipe_a, X)
    pipe_b = ref_b = None
    if has_ood_train:                                                # 10 intent + kelas out_of_domain (V2, V3)
        ood_tr = D["ood_latih"]
        pipe_b = clone(base).fit(np.concatenate([X, ood_tr.teks_pertanyaan.to_numpy()]),
                                 np.concatenate([y, ood_tr.intent.to_numpy()]))
        ref_b = reference_matrix(pipe_b, X)
    P = {"A": (pipe_a, ref_a), "B": (pipe_b, ref_b)}
    which = lambda m: "B" if USES_OOD_CLASS[m] else "A"

    def feats(d):
        return {w: features(*(lambda pr: (pr[0], d.teks_pertanyaan, pr[1]))(P[w])) for w in "AB" if P[w][0] is not None}

    # ================== 3. Validasi: baseline Bab 3 (threshold saja) ==================
    FV = feats(val)
    v_is_in, v_true = (val["intent"] != OOD).to_numpy(), val["intent"].to_numpy()
    v_pred, v_conf = FV["A"][0], FV["A"][1]
    th_rows = []
    for t in sorted(set(THRESHOLD_GRID + [INITIAL_THRESHOLD])):
        accept = v_conf >= t
        _, _, f, _ = precision_recall_fscore_support(v_is_in, accept, average="macro", zero_division=0)
        ok = accept & v_is_in
        th_rows.append({"threshold": t, "penerimaan_in_domain": accept[v_is_in].mean(),
                        "penolakan_ood": (~accept[~v_is_in]).mean(), "f1_macro": f,
                        "akurasi_intent_diterima": (v_pred[ok] == v_true[ok]).mean() if ok.any() else np.nan})
    th = pd.DataFrame(th_rows)
    th["_seimbang"] = th[["penerimaan_in_domain", "penolakan_ood"]].min(axis=1)
    chosen_v0 = float(th.sort_values(["f1_macro", "_seimbang", "threshold"], ascending=[False, False, False]).iloc[0]["threshold"])
    th = th.drop(columns="_seimbang")
    th["dipilih"] = th["threshold"].eq(chosen_v0).map({True: "ya", False: ""})
    th.to_csv(res_dir / "threshold_validasi.csv", index=False)

    # ================== 4. Validasi: membandingkan cara menolak OOD (ambang dipilih di sini saja) ==================
    sel = {m: select(m, FV[which(m)], v_is_in, v_true) for m in methods}
    cmp_rows, FT = [], {k: feats(d) for k, d in tests.items()}
    for m in methods:
        tp, ts = sel[m]
        for dname, d, F in [("validasi", val, FV)] + [(k, tests[k], FT[k]) for k in tests]:
            pred, pmax, _, sim = F[which(m)]
            is_in, true = (d["intent"] != OOD).to_numpy(), d["intent"].to_numpy()
            cmp_rows.append({"varian": m, "tau_p": tp, "tau_s": ts if USES_SIM[m] else np.nan, "data": dname,
                             **metrics(is_in, decide(m, pred, pmax, sim, tp, ts), true, pred)})
    cmp_df = pd.DataFrame(cmp_rows)
    cmp_df.to_csv(res_dir / "ood_perbandingan.csv", index=False)
    vtab = cmp_df[cmp_df.data == "validasi"].set_index("varian")
    if args.ood_method == "auto":     # F1 in-vs-OOD tertinggi pada VALIDASI; seri -> yang lebih seimbang -> yang lebih sederhana
        method = max(methods, key=lambda m: (round(vtab.loc[m, "f1_in_vs_ood"], 6),
                                             round(min(vtab.loc[m, "terima_in"], vtab.loc[m, "tolak_ood"]), 6), -methods.index(m)))
    else:
        method = args.ood_method
        if method not in methods:
            sys.exit(f"{method} butuh data/ood_latih.csv")
    tau_p, tau_s = sel[method]
    tau_s = tau_s if USES_SIM[method] else 0.0
    print(f"Varian terpilih (validasi): {method}  tau_p={tau_p:.2f}  tau_s={tau_s:.2f}  "
          f"[F1 in-vs-OOD validasi {vtab.loc[method, 'f1_in_vs_ood']:.4f}]")

    # ================== 5. Uji akhir ==================
    pipe_dep, ref_dep = P[which(method)]
    model = ChatbotModel(pipe_dep, method, tau_p, tau_s, ref_dep, intents)
    summary_rows, inout_rows = [], []
    for k, d in tests.items():
        t_in, t_true = (d["intent"] != OOD).to_numpy(), d["intent"].to_numpy()
        # (A) klasifikasi intent murni pada subset in-domain (model 10 intent, tanpa penolakan)
        a_true = t_true[t_in]
        a_pred = pipe_a.predict(list(d.teks_pertanyaan[t_in]))
        A = macro_metrics(a_true, a_pred)
        pd.DataFrame(classification_report(a_true, a_pred, output_dict=True, zero_division=0)).T \
            .to_csv(res_dir / f"{k}_laporan_per_intent.csv")
        # (B) end-to-end: label akhir = intent atau out_of_domain (model terpilih)
        pred, pmax, sim, ok = model.accept(list(d.teks_pertanyaan))
        e_pred = np.where(ok, pred, OOD)
        B = macro_metrics(t_true, e_pred)
        labels_e = intents + [OOD]
        save_confusion(confusion_matrix(t_true, e_pred, labels=labels_e), labels_e,
                       res_dir / f"{k}_confusion_matrix.csv", res_dir / f"{k}_confusion_matrix.png",
                       f"Confusion matrix {k} (varian {method})", plots)
        # (C) keputusan in-domain vs out-of-domain
        C = metrics(t_in, ok, t_true, pred)
        summary_rows += [{"data": k, "skenario": "A. Intent in-domain (tanpa penolakan)", **A},
                         {"data": k, "skenario": f"B. End-to-end 11 kelas (varian {method})", **B}]
        inout_rows.append({"data": k, "varian": method, "tau_p": tau_p, "tau_s": tau_s,
                           **{c: C[c] for c in ("terima_in", "tolak_ood", "f1_in_vs_ood", "akurasi_intent_diterima")}})
        out = pd.DataFrame({"teks_pertanyaan": d.teks_pertanyaan, "aktual": t_true, "prediksi_akhir": e_pred,
                            "prediksi_model": pred, "probabilitas": pmax.round(4), "kemiripan": sim.round(4)})
        out[out.aktual != out.prediksi_akhir].to_csv(res_dir / f"{k}_salah_prediksi.csv", index=False)
        out.to_csv(res_dir / f"{k}_semua_prediksi.csv", index=False)
        print(f"[{k}] A: acc={A['accuracy']:.4f} f1={A['f1_macro']:.4f} | B: acc={B['accuracy']:.4f} f1={B['f1_macro']:.4f} | "
              f"terima in={C['terima_in']:.2f} tolak ood={C['tolak_ood']:.2f}")
    summary = pd.DataFrame(summary_rows)
    summary.to_csv(res_dir / "uji_ringkasan.csv", index=False)
    inout = pd.DataFrame(inout_rows)
    inout.to_csv(res_dir / "uji_in_vs_ood.csv", index=False)

    # ================== 6. Simpan model + ambang ==================
    joblib.dump(model, mod_dir / "chatbot_model.joblib")
    (mod_dir / "threshold.json").write_text(json.dumps(
        {"varian": method, "tau_p": tau_p, "tau_s": tau_s, "baseline_v0_threshold": chosen_v0}, indent=2))
    meta = {
        "dibuat": datetime.now().isoformat(timespec="seconds"),
        "python": platform.python_version(), "scikit_learn": sklearn.__version__,
        "numpy": np.__version__, "pandas": pd.__version__,
        "konfigurasi": {"tfidf": {"ngram_range": [1, 2], "sublinear_tf": True},
                        "svm": {"kernel": "linear", "C": 1.0, "probability": True, "random_state": SEED},
                        "cv": {"n_splits": 5, "shuffle": True, "random_state": SEED,
                               "metode": "StratifiedGroupKFold" if grouped else "StratifiedKFold"},
                        "stopwords": stop_label, "slang": slang, "profil": args.profil,
                        "koreksi_typo": {"metode": "Levenshtein, jarak maks. 2", "kamus_sastrawi": False, "aturan_ketat": False} if proposal
                        else {"kamus_sastrawi": True, "aturan_ketat": True}},
        "ood": {"varian": method, "tau_p": tau_p, "tau_s": tau_s}, "kelas_in_domain": intents,
        "data": {k: {"file": str(v), "baris": int(len(D[k])), "sha256_16": sha256(v)} for k, v in files.items()},
    }
    (mod_dir / "metadata.json").write_text(json.dumps(meta, indent=2, ensure_ascii=False))

    # ================== 7. report.md (bahan Bab 4) ==================
    per_fold = cv.copy()
    per_fold["fold"] = per_fold["fold"].astype(str)
    mean_row = {"fold": "Rata-rata", "n_latih": "", "n_validasi": "",
                **{c: cv[c].mean() for c in ["accuracy", "precision_macro", "recall_macro", "f1_macro"]}, "detik": ""}
    per_fold = pd.concat([per_fold, pd.DataFrame([mean_row])], ignore_index=True)
    thr_show = th[["threshold", "penerimaan_in_domain", "penolakan_ood", "f1_macro", "dipilih"]]
    cshow = cmp_df.copy()
    cshow["varian"] = cshow["varian"].map(NAMA_VARIAN)
    cshow["tau_s"] = cshow["tau_s"].map(lambda v: "-" if pd.isna(v) else f"{v:.2f}")
    cshow = cshow[["data", "varian", "tau_p", "tau_s", "terima_in", "tolak_ood", "f1_in_vs_ood", "akurasi_11kelas"]]
    ip = inout[inout.data == primary].iloc[0]
    report = f"""# Ringkasan hasil pelatihan

Dibuat: {meta['dibuat']} | scikit-learn {sklearn.__version__} | sumber stopword: {stop_label}
Data: {', '.join(f'{k} {len(d)}' for k, d in D.items())}; {len(intents)} intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent; metode: {'Group (per kelompok topik)' if grouped else 'biasa'})
{md_table(per_fold.drop(columns='detik'))}

Rata-rata ± std: accuracy {summ.iloc[0].rata_rata:.4f} ± {summ.iloc[0]['std']:.4f}; F1 macro {summ.iloc[3].rata_rata:.4f} ± {summ.iloc[3]['std']:.4f}

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
{md_table(thr_show)}

Threshold terpilih untuk V0: **{chosen_v0:.2f}** (nilai awal rancangan {INITIAL_THRESHOLD:.2f}).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
{md_table(cshow)}

Varian dipakai: **{NAMA_VARIAN[method]}** (tau_p = {tau_p:.2f}, tau_s = {tau_s:.2f}), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir ({primary} = angka utama)
{md_table(summary)}

In-domain vs out-of-domain pada {primary}: penerimaan in-domain {ip['terima_in']:.4f}, penolakan OOD {ip['tolak_ood']:.4f}, F1 {ip['f1_in_vs_ood']:.4f}; akurasi intent pada pertanyaan yang diterima {ip['akurasi_intent_diterima']:.4f}.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan tetapi satu kegagalannya mendorong penambahan data latih; `uji_v4` ditulis dan dibekukan sebelum pelatihan ulang dan tidak dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk data uji.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
"""
    (res_dir / "report.md").write_text(report, encoding="utf-8")
    print(f"Selesai. Hasil di {res_dir}/ dan model di {mod_dir}/ (stopword: {stop_label})")


if __name__ == "__main__":
    main()
