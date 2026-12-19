"""
Penolakan pertanyaan di luar domain (out-of-domain, OOD) dan model siap pakai.

Empat varian keputusan "terima atau tolak" (bahan Bab 3.3 dan Bab 4.5):
  V0  probabilitas tertinggi SVM >= tau_p                      (rancangan awal Bab 3)
  V1  V0 DAN kemiripan kosinus maks. ke data latih >= tau_s
  V2  SVM dilatih dengan kelas ke-11 'out_of_domain'; tolak bila diprediksi OOD atau prob < tau_p
  V3  V2 DAN kemiripan kosinus maks. ke data latih in-domain >= tau_s

Semua ambang dipilih dari data VALIDASI saja (lihat select()).
ChatbotModel membungkus pipeline + ambang + matriks rujukan agar bisa dimuat dari Flask
dengan satu joblib.load().
"""
import itertools
import re

import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import accuracy_score, f1_score, precision_recall_fscore_support
from sklearn.pipeline import Pipeline
from sklearn.svm import SVC

from preprocessing import TextPreprocessor

OOD = "out_of_domain"
KATA_TANYA_SAJA = {"berapa", "apa", "kenapa", "mengapa", "bagaimana", "gimana", "kapan", "siapa", "dimana", "mana", "tolong", "bantu", "bisa", "ada", "apakah"}
SEED = 42
METHODS = ("V0", "V1", "V2", "V3")
USES_SIM = {"V0": False, "V1": True, "V2": False, "V3": True}
USES_OOD_CLASS = {"V0": False, "V1": False, "V2": True, "V3": True}
P_GRID = [round(x, 2) for x in np.arange(0.30, 0.96, 0.05)]
S_GRID = [round(x, 2) for x in np.arange(0.00, 0.91, 0.05)]


def build_pipeline(stopwords_source="auto", use_slang=True, **prep_kw):
    """Konfigurasi Bab 3.2 langkah 5."""
    return Pipeline([
        ("prep", TextPreprocessor(stopwords_source=stopwords_source, use_slang=use_slang, **prep_kw)),
        ("tfidf", TfidfVectorizer(ngram_range=(1, 2), sublinear_tf=True)),
        ("svm", SVC(kernel="linear", C=1.0, probability=True, random_state=SEED)),
    ])


def reference_matrix(pipe, in_domain_texts):
    """Vektor TF-IDF seluruh data latih in-domain (rujukan untuk kemiripan kNN)."""
    prep, tfidf = pipe.named_steps["prep"], pipe.named_steps["tfidf"]
    return tfidf.transform(prep.transform(list(in_domain_texts)))


def features(pipe, texts, ref):
    """-> (kelas prediksi, prob maks. semua kelas, prob maks. kelas in-domain, kemiripan kosinus maks. ke ref)."""
    return features_bersih(pipe, pipe.named_steps["prep"].transform(list(texts)), ref)


def features_bersih(pipe, cleaned, ref):
    """Seperti features(), tetapi teks SUDAH melewati prapemrosesan (tidak diulang)."""
    pred, pmax, p_in, sim, _ = _skor(pipe, cleaned, ref)
    return pred, pmax, p_in, sim


def _skor(pipe, cleaned, ref):
    tfidf, svm = pipe.named_steps["tfidf"], pipe.named_steps["svm"]
    classes = list(svm.classes_)
    q = tfidf.transform(list(cleaned))
    proba = svm.predict_proba(q)
    arg = proba.argmax(axis=1)
    pred = np.array([classes[i] for i in arg])
    in_idx = [i for i, c in enumerate(classes) if c != OOD]
    p_in = proba[:, in_idx].max(axis=1)
    sim = np.asarray((q @ ref.T).max(axis=1).todense()).ravel()
    return pred, proba.max(axis=1), p_in, sim, proba


def decide(method, pred, pmax, sim, tp, ts):
    """True = terima (jawab sesuai intent), False = tolak (fallback)."""
    if method == "V0":
        return pmax >= tp
    if method == "V1":
        return (pmax >= tp) & (sim >= ts)
    if method == "V2":
        return (pred != OOD) & (pmax >= tp)
    if method == "V3":
        return (pred != OOD) & (pmax >= tp) & (sim >= ts)
    raise ValueError(method)


def metrics(is_in, accept, true, pred):
    _, _, f, _ = precision_recall_fscore_support(is_in, accept, average="macro", zero_division=0)
    final = np.where(accept, pred, OOD)
    ok = accept & is_in
    return {"terima_in": float(accept[is_in].mean()), "tolak_ood": float((~accept[~is_in]).mean()),
            "f1_in_vs_ood": float(f),
            "akurasi_11kelas": float(accuracy_score(true, final)),
            "f1_macro_11kelas": float(f1_score(true, final, average="macro", zero_division=0)),
            "akurasi_intent_diterima": float((pred[ok] == true[ok]).mean()) if ok.any() else float("nan")}


def select(method, F, is_in, true):
    """Ambang terbaik pada VALIDASI. Urutan: F1 in-vs-OOD, lalu min(terima_in, tolak_ood), lalu ambang kecil."""
    pred, pmax, _, sim = F
    grid = itertools.product(P_GRID, S_GRID if USES_SIM[method] else [0.0])
    best, best_key = None, None
    for tp, ts in grid:
        m = metrics(is_in, decide(method, pred, pmax, sim, tp, ts), true, pred)
        key = (round(m["f1_in_vs_ood"], 6), round(min(m["terima_in"], m["tolak_ood"]), 6), -tp, -ts)
        if best_key is None or key > best_key:
            best, best_key = (tp, ts), key
    return best


class ChatbotModel:
    """Pipeline TF-IDF + SVM + aturan penolakan OOD dalam satu objek."""

    def __init__(self, pipe, method, tau_p, tau_s, ref, in_domain_classes):
        self.pipe, self.method, self.tau_p, self.tau_s = pipe, method, float(tau_p), float(tau_s)
        self.ref, self.in_domain_classes = ref, list(in_domain_classes)

    def score(self, texts):
        return features(self.pipe, texts, self.ref)

    def accept(self, texts):
        pred, pmax, _, sim = self.score(texts)
        return pred, pmax, sim, decide(self.method, pred, pmax, sim, self.tau_p, self.tau_s)

    def predict_label(self, texts):
        """Label akhir per teks: intent atau 'out_of_domain'."""
        pred, _, _, ok = self.accept(texts)
        return np.where(ok, pred, OOD)

    def predict_one(self, text, top=3):
        cleaned = self.pipe.named_steps["prep"].transform([text])[0]
        if not cleaned.strip():                          # tidak ada kata bermakna setelah prapemrosesan
            return {"input": text, "prapemrosesan": cleaned, "intent": None, "confidence": 0.0,
                    "similarity": 0.0, "fallback": True, "alasan": "kosong setelah prapemrosesan", "top": []}
        toks = re.findall(r"[a-z0-9]+", str(text).lower())
        if len(toks) == 1 and toks[0] in KATA_TANYA_SAJA:      # hanya kata tanya/ajakan tanpa isi: tidak ada yang bisa dijawab
            return {"input": text, "prapemrosesan": cleaned, "intent": None, "confidence": 0.0, "similarity": 0.0,
                    "fallback": True, "alasan": "hanya kata tanya tanpa topik", "top": []}
        # Prapemrosesan (koreksi typo + stemming) hanya dijalankan SEKALI per pertanyaan; hasilnya dipakai ulang di bawah.
        pred, pmax, _, sim, proba_all = _skor(self.pipe, [cleaned], self.ref)
        ok = decide(self.method, pred, pmax, sim, self.tau_p, self.tau_s)
        proba = proba_all[0]
        classes = self.pipe.named_steps["svm"].classes_
        order = np.argsort(proba)[::-1]
        reasons = []
        if USES_OOD_CLASS[self.method] and pred[0] == OOD:
            reasons.append("diprediksi kelas out_of_domain")
        if pmax[0] < self.tau_p:
            reasons.append(f"probabilitas {pmax[0]:.3f} < {self.tau_p:.2f}")
        if USES_SIM[self.method] and sim[0] < self.tau_s:
            reasons.append(f"kemiripan {sim[0]:.3f} < {self.tau_s:.2f}")
        return {"input": text, "prapemrosesan": cleaned,
                "teks_koreksi": self.pipe.named_steps["prep"].koreksi_teks(text),
                "intent": str(pred[0]) if ok[0] else None,
                "confidence": round(float(pmax[0]), 4), "similarity": round(float(sim[0]), 4),
                "fallback": not bool(ok[0]), "alasan": "; ".join(reasons),
                "top": [(str(classes[i]), round(float(proba[i]), 4)) for i in order[:top]]}
