#!/usr/bin/env python3
"""Layanan pelatihan kandidat chatbot AgriSmart (Tahap 2).

Terpisah dari layanan chat 5000/5001. Bind 127.0.0.1 saja; akses luar
hanya lewat jalur aman terancang (Nginx HTTPS path khusus, tahap panel).
Autentikasi: header X-Latih-Token + X-Latih-Timestamp + X-Latih-Signature
(HMAC-SHA256 atas timestamp + "." + body, rahasia dari environment file
permission 600 di server, tidak pernah masuk repo).
Konfigurasi algoritma dikunci persis Dev2 (konfig_dev2.json); threshold
tidak dipilih ulang. Dataset pengujian akhir v6/v7/v8 tidak dipakai.
"""
import hashlib
import hmac
import io
import json
import os
import resource
import sys
import threading
import time
import uuid
from datetime import datetime, timezone
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from flask import Flask, jsonify, request
from sklearn.base import clone
from sklearn.metrics import (accuracy_score, classification_report,
                             confusion_matrix,
                             precision_recall_fscore_support)
from sklearn.model_selection import StratifiedGroupKFold

BASE = Path(__file__).resolve().parent
ML_DIR = Path(os.environ.get("CHATBOT_ML_DIR", BASE.parent / "ml"))
sys.path.insert(0, str(ML_DIR))
from ood import OOD, ChatbotModel, build_pipeline, reference_matrix  # noqa: E402

KONFIG_PATH = Path(os.environ.get("LATIH_KONFIG", ML_DIR / "konfig_dev2.json"))
KANDIDAT_DIR = Path(os.environ.get("LATIH_KANDIDAT_DIR", BASE / "kandidat"))
STATUS_DIR = Path(os.environ.get("LATIH_STATUS_DIR", BASE / "status"))
TOKEN = os.environ.get("LATIH_TOKEN", "")
HMAC_SECRET = os.environ.get("LATIH_HMAC_SECRET", "")
MAX_BODY = 8 * 1024 * 1024

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = MAX_BODY
_lock = threading.Lock()
_runs = {}


def _konfig():
    return json.loads(KONFIG_PATH.read_text())


def _auth_ok():
    if not TOKEN or not HMAC_SECRET:
        return False
    if not hmac.compare_digest(request.headers.get("X-Latih-Token", ""), TOKEN):
        return False
    ts = request.headers.get("X-Latih-Timestamp", "")
    sig = request.headers.get("X-Latih-Signature", "")
    try:
        if abs(time.time() - int(ts)) > 300:
            return False
    except ValueError:
        return False
    body = request.get_data(cache=True) or b""
    mac = hmac.new(HMAC_SECRET.encode(), ts.encode() + b"." + body,
                   hashlib.sha256).hexdigest()
    return hmac.compare_digest(sig, mac)


def _simpan_status(run):
    STATUS_DIR.mkdir(parents=True, exist_ok=True)
    (STATUS_DIR / f"{run['run_id']}.json").write_text(
        json.dumps(run, indent=2, default=str))


def _metrik(y_true, y_pred, labels):
    p, r, f, sup = precision_recall_fscore_support(
        y_true, y_pred, labels=labels, average=None, zero_division=0)
    pm, rm, fm, _ = precision_recall_fscore_support(
        y_true, y_pred, labels=labels, average="macro", zero_division=0)
    return {
        "accuracy": float(accuracy_score(y_true, y_pred)),
        "precision_macro": float(pm), "recall_macro": float(rm),
        "f1_macro": float(fm),
        "per_kelas": {lab: {"precision": float(p[i]), "recall": float(r[i]),
                            "f1": float(f[i]), "support": int(sup[i])}
                      for i, lab in enumerate(labels)},
        "confusion_matrix": {"labels": labels,
                             "matrix": confusion_matrix(
                                 y_true, y_pred, labels=labels).tolist()},
    }


def _latih(run, latih_csv, ood_csv, validasi_csv):
    t0 = time.time()
    try:
        konfig = _konfig()
        run.update(status="berjalan", tahap="memuat dataset", progres=5)
        _simpan_status(run)
        train = pd.read_csv(io.StringIO(latih_csv))
        ood = pd.read_csv(io.StringIO(ood_csv))
        for d in (train, ood):
            d["teks_pertanyaan"] = d["teks_pertanyaan"].astype(str).str.strip()
        assert len(train) > 0 and len(ood) > 0
        assert not (train["intent"] == OOD).any()
        assert (ood["intent"] == OOD).all()
        intents = sorted(train["intent"].unique())
        labels = intents + [OOD]
        run["distribusi"] = {k: int(v) for k, v in
                             pd.concat([train, ood])["intent"]
                             .value_counts().sort_index().items()}
        run["jumlah"] = {"in_domain": int(len(train)), "ood": int(len(ood)),
                         "total": int(len(train) + len(ood)),
                         "kelas": len(labels)}
        sidik_src = "\n".join(sorted(
            f"{r.intent}\t{r.teks_pertanyaan}"
            for r in pd.concat([train, ood]).itertuples()))
        run["sidik_dataset"] = hashlib.sha256(sidik_src.encode()).hexdigest()

        # CV berkelompok pada data in-domain (sama seperti train.py Dev2);
        # TF-IDF/preprocessing di-fit hanya pada fold latih (clone pipeline).
        run.update(tahap="validasi silang berkelompok 5-fold", progres=15)
        _simpan_status(run)
        X, y = train["teks_pertanyaan"].to_numpy(), train["intent"].to_numpy()
        if "kelompok" in train.columns and train["kelompok"].fillna("").ne("").any():
            groups = train["kelompok"].fillna("").to_numpy()
            groups = np.where(groups == "", np.arange(len(groups)).astype(str), groups)
        else:
            groups = np.arange(len(train)).astype(str)
        base = build_pipeline()
        skf = StratifiedGroupKFold(n_splits=5, shuffle=True, random_state=42)
        folds, cv_true, cv_pred = [], [], []
        for k, (tr, va) in enumerate(skf.split(X, y, groups), 1):
            ft0 = time.time()
            pipe = clone(base).fit(X[tr], y[tr])
            pred = pipe.predict(X[va])
            m = _metrik(y[va], pred, intents)
            folds.append({"fold": k, "n_latih": int(len(tr)),
                          "n_validasi": int(len(va)),
                          "accuracy": m["accuracy"],
                          "precision_macro": m["precision_macro"],
                          "recall_macro": m["recall_macro"],
                          "f1_macro": m["f1_macro"],
                          "detik": round(time.time() - ft0, 2)})
            cv_true += list(y[va]); cv_pred += list(pred)
            run.update(progres=15 + k * 10, tahap=f"CV fold {k}/5")
            _simpan_status(run)
        run["cv"] = {"per_fold": folds,
                     "rata_rata": {m: float(np.mean([f[m] for f in folds]))
                                   for m in ("accuracy", "precision_macro",
                                             "recall_macro", "f1_macro")},
                     "gabungan": _metrik(cv_true, cv_pred, intents)}

        run.update(tahap="latih final 11 kelas", progres=70)
        _simpan_status(run)
        Xa = np.concatenate([X, ood["teks_pertanyaan"].to_numpy()])
        ya = np.concatenate([y, ood["intent"].to_numpy()])
        pipe = clone(base).fit(Xa, ya)
        ref = reference_matrix(pipe, X)
        model = ChatbotModel(pipe, konfig["varian_ood"], konfig["tau_p"],
                             konfig["tau_s"], ref, intents)

        if validasi_csv:
            run.update(tahap="evaluasi validasi pengembangan", progres=85)
            _simpan_status(run)
            val = pd.read_csv(io.StringIO(validasi_csv))
            pred = model.predict_label(val["teks_pertanyaan"].astype(str))
            run["validasi_pengembangan"] = _metrik(
                val["intent"].astype(str), pred, labels)
            run["validasi_pengembangan"]["n"] = int(len(val))

        run.update(tahap="simpan kandidat", progres=95)
        _simpan_status(run)
        out = KANDIDAT_DIR / run["run_id"]
        out.mkdir(parents=True, exist_ok=True)
        joblib.dump(model, out / "chatbot_model.joblib")
        (out / "threshold.json").write_text(json.dumps(
            {"varian": konfig["varian_ood"], "tau_p": konfig["tau_p"],
             "tau_s": konfig["tau_s"]}, indent=2))
        (out / "konfig_dev2.json").write_text(json.dumps(konfig, indent=2))
        h = hashlib.sha256((out / "chatbot_model.joblib").read_bytes()).hexdigest()
        meta = {"run_id": run["run_id"], "sumber": "kandidat layanan latih tahap 2",
                "hash_model": h, "sidik_dataset": run["sidik_dataset"],
                "jumlah": run["jumlah"], "distribusi": run["distribusi"],
                "konfig": konfig, "cv_rata_rata": run["cv"]["rata_rata"],
                "dibuat_at": datetime.now(timezone.utc).isoformat()}
        (out / "metadata.json").write_text(json.dumps(meta, indent=2))
        sums = []
        for nama in ("chatbot_model.joblib", "threshold.json",
                     "konfig_dev2.json", "metadata.json"):
            sums.append(f"{hashlib.sha256((out / nama).read_bytes()).hexdigest()}  {nama}")
        (out / "SHA256SUMS.txt").write_text("\n".join(sums) + "\n")
        ru = resource.getrusage(resource.RUSAGE_SELF)
        run.update(status="berhasil", tahap="selesai", progres=100,
                   hash_model=h, direktori_kandidat=str(out),
                   waktu_detik=round(time.time() - t0, 2),
                   ram_puncak_mb=round(ru.ru_maxrss / 1024, 1),
                   cpu_detik=round(ru.ru_utime + ru.ru_stime, 2),
                   selesai_at=datetime.now(timezone.utc).isoformat())
    except Exception as e:  # status gagal tercatat, produksi tidak disentuh
        run.update(status="gagal", tahap="gagal", pesan=f"{type(e).__name__}: {e}",
                   waktu_detik=round(time.time() - t0, 2))
    finally:
        _simpan_status(run)
        _lock.release()


@app.get("/health")
def health():
    return jsonify(status="ok", layanan="agrismart-chatbot-latih",
                   sibuk=_lock.locked())


@app.post("/latih")
def latih():
    if not _auth_ok():
        return jsonify(error="tidak berwenang"), 401
    data = request.get_json(force=True, silent=True) or {}
    for kunci in ("dataset_latih_csv", "ood_latih_csv"):
        if not data.get(kunci):
            return jsonify(error=f"{kunci} wajib"), 422
    if not _lock.acquire(blocking=False):
        return jsonify(error="pelatihan lain sedang berjalan"), 409
    run = {"run_id": datetime.now().strftime("%Y%m%d-%H%M%S") + "-" +
           uuid.uuid4().hex[:8],
           "status": "antre", "tahap": "antre", "progres": 0,
           "mulai_at": datetime.now(timezone.utc).isoformat(),
           "aktivasi_status": "belum"}
    _runs[run["run_id"]] = run
    _simpan_status(run)
    threading.Thread(target=_latih, daemon=True,
                     args=(run, data["dataset_latih_csv"],
                           data["ood_latih_csv"],
                           data.get("validasi_csv"))).start()
    return jsonify(run_id=run["run_id"], status="antre"), 202


@app.get("/status/<run_id>")
def status(run_id):
    if not _auth_ok():
        return jsonify(error="tidak berwenang"), 401
    run = _runs.get(run_id)
    if run is None:
        p = STATUS_DIR / f"{run_id}.json"
        if not p.exists():
            return jsonify(error="run tidak ditemukan"), 404
        run = json.loads(p.read_text())
    return jsonify(run)


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=int(os.environ.get("LATIH_PORT", "5010")))
