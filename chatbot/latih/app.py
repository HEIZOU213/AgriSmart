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
import importlib.util
import io
import json
import os
import resource
import sys
import shutil
import threading
import time
import urllib.request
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
from sidik import sidik_dataset_v1  # noqa: E402

# Validasi + pergantian paket kandidat memakai modul yang sama dengan
# ExecStartPre Flask kandidat, agar checksum tidak pernah tertinggal
# milik kandidat sebelumnya.
_spec_paket = importlib.util.spec_from_file_location(
    "kandidat_inisialisasi", BASE.parent / "kandidat" / "inisialisasi.py")
paket_kandidat = importlib.util.module_from_spec(_spec_paket)
_spec_paket.loader.exec_module(paket_kandidat)

KONFIG_PATH = Path(os.environ.get("LATIH_KONFIG", ML_DIR / "konfig_dev2.json"))
KANDIDAT_DIR = Path(os.environ.get("LATIH_KANDIDAT_DIR", BASE / "kandidat"))
STATUS_DIR = Path(os.environ.get("LATIH_STATUS_DIR", BASE / "status"))
TOKEN = os.environ.get("LATIH_TOKEN", "")
HMAC_SECRET = os.environ.get("LATIH_HMAC_SECRET", "")
MAX_BODY = 8 * 1024 * 1024
AKTIF_DIR = Path(os.environ.get("LATIH_AKTIF_DIR", BASE.parent / "ml" / "models_aktif_5001"))
ARSIP_DIR = Path(os.environ.get("LATIH_ARSIP_DIR", BASE.parent / "arsip_permanen" / "dev2"))
KANDIDAT_URL = os.environ.get("LATIH_KANDIDAT_URL", "http://127.0.0.1:5002")
# Direktori yang benar-benar dibaca Flask kandidat 5002 (CHATBOT_MODEL_DIR
# unit agrismart-chatbot-kandidat). Kandidat terpilih disalin atomik ke sini;
# unit tidak lagi menunjuk direktori run pertama secara hardcoded.
KANDIDAT_AKTIF_DIR = Path(os.environ.get(
    "LATIH_KANDIDAT_AKTIF_DIR", BASE / "kandidat-aktif"))
KANDIDAT_TUNGGU = float(os.environ.get("LATIH_KANDIDAT_TUNGGU", "30"))
PRODUKSI_HEALTH = os.environ.get("LATIH_PRODUKSI_HEALTH", "http://127.0.0.1:5001/health")
BERKAS_MODEL = ("threshold.json", "metadata.json", "chatbot_model.joblib")

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = MAX_BODY
_lock = threading.Lock()
# Kunci khusus uji kandidat: keseluruhan pemilihan -> pemuatan ->
# verifikasi -> pengujian sampai respons Flask diterima harus atomik.
# Tanpa ini, permintaan bersamaan dapat mengganti kandidat-aktif di
# tengah jalan sehingga kandidat B menjawab tetapi hasil berlabel hash A.
_kandidat_lock = threading.Lock()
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
    """Metrik macro atas labels + label lain yang benar-benar muncul.

    Label validasi/prediksi di luar labels (mis. intent baru yang belum
    ada di model aktif) TIDAK hilang diam-diam: label itu masuk confusion
    matrix, per_kelas, dan rata-rata macro, serta dilaporkan eksplisit di
    label_di_luar_labels agar F1 tidak terlihat lebih tinggi dari aslinya.
    """
    y_true, y_pred = list(y_true), list(y_pred)
    labels = list(labels)
    luar = sorted((set(y_true) | set(y_pred)) - set(labels))
    semua = labels + luar
    p, r, f, sup = precision_recall_fscore_support(
        y_true, y_pred, labels=semua, average=None, zero_division=0)
    pm, rm, fm, _ = precision_recall_fscore_support(
        y_true, y_pred, labels=semua, average="macro", zero_division=0)
    return {
        "accuracy": float(accuracy_score(y_true, y_pred)),
        "precision_macro": float(pm), "recall_macro": float(rm),
        "f1_macro": float(fm),
        "labels": labels,
        "label_di_luar_labels": luar,
        "n_label_di_luar_labels": int(sum(1 for y in y_true if y in luar)),
        "per_kelas": {lab: {"precision": float(p[i]), "recall": float(r[i]),
                            "f1": float(f[i]), "support": int(sup[i])}
                      for i, lab in enumerate(semua)},
        "confusion_matrix": {"labels": semua,
                             "matrix": confusion_matrix(
                                 y_true, y_pred, labels=semua).tolist()},
    }


def _latih(run, latih_csv, ood_csv, validasi_csv):
    t0 = time.time()
    try:
        konfig = _konfig()
        run.update(status="berjalan", tahap="memuat dataset", progres=5)
        _simpan_status(run)
        train = pd.read_csv(io.StringIO(latih_csv), dtype=str, keep_default_na=False, encoding="utf-8-sig")
        ood = pd.read_csv(io.StringIO(ood_csv), dtype=str, keep_default_na=False, encoding="utf-8-sig")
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
        run["kelas"] = labels
        run["jumlah"] = {"in_domain": int(len(train)), "ood": int(len(ood)),
                         "total": int(len(train) + len(ood)),
                         "kelas": len(labels)}
        run["sidik_dataset"] = sidik_dataset_v1(
            [(r.intent, r.teks_pertanyaan) for r in pd.concat([train, ood]).itertuples()])
        if run.get("sidik_diharapkan") and run["sidik_dataset"] != run["sidik_diharapkan"]:
            raise ValueError("sidik dataset tidak sama dengan panel")

        # CV berkelompok pada data in-domain (sama seperti train.py Dev2);
        # TF-IDF/preprocessing di-fit hanya pada fold latih (clone pipeline).
        run.update(tahap="validasi silang berkelompok 5-fold", progres=15)
        _simpan_status(run)
        X, y = train["teks_pertanyaan"].to_numpy(), train["intent"].to_numpy()
        # Kelompok CV wajib ada untuk seluruh baris in-domain. Dev2 asli:
        # 2.407 baris, 722 kelompok unik. Tidak ada fallback diam-diam ke
        # kelompok per baris: metadata hilang = pelatihan ditolak eksplisit.
        if "kelompok" not in train.columns:
            raise ValueError("kolom kelompok tidak ada pada dataset latih; "
                             "ekspor panel harus menyertakan kelompok CV")
        groups = train["kelompok"].fillna("").astype(str).str.strip().to_numpy()
        kosong = int((groups == "").sum())
        if kosong:
            raise ValueError(f"{kosong} baris in-domain tanpa kelompok CV; "
                             "lengkapi kelompok sebelum pelatihan")
        run["jumlah_kelompok"] = int(len(set(groups.tolist())))
        base = build_pipeline(stopwords_source="file")
        skf = StratifiedGroupKFold(n_splits=5, shuffle=True, random_state=42)
        folds, cv_true, cv_pred = [], [], []
        for k, (tr, va) in enumerate(skf.split(X, y, groups), 1):
            assert not (set(groups[tr]) & set(groups[va])), \
                f"kelompok tumpang tindih antar fold {k}"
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

        run.update(tahap=f"latih final {len(labels)} kelas", progres=70)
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
            val = pd.read_csv(io.StringIO(validasi_csv), dtype=str, keep_default_na=False, encoding="utf-8-sig")
            pred = model.predict_label(val["teks_pertanyaan"].astype(str))
            run["validasi_pengembangan"] = _metrik(
                val["intent"].astype(str), pred, labels)
            run["validasi_pengembangan"]["n"] = int(len(val))

        run.update(tahap="simpan kandidat", progres=95)
        _simpan_status(run)
        out = KANDIDAT_DIR / run["run_id"]
        out.mkdir(parents=True, exist_ok=True)
        joblib.dump(model, out / "chatbot_model.joblib", compress=3)
        (out / "threshold.json").write_text(json.dumps(
            {"varian": konfig["varian_ood"], "tau_p": konfig["tau_p"],
             "tau_s": konfig["tau_s"]}, indent=2))
        (out / "konfig_dev2.json").write_text(json.dumps(konfig, indent=2))
        h = hashlib.sha256((out / "chatbot_model.joblib").read_bytes()).hexdigest()
        meta = {"run_id": run["run_id"], "sumber": "kandidat layanan latih tahap 2",
                "hash_model": h, "sidik_dataset": run["sidik_dataset"],
                "kelas": labels,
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
    run["sidik_diharapkan"] = data.get("sidik_dataset")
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



def _health_hash(url):
    with urllib.request.urlopen(url, timeout=5) as r:
        return json.loads(r.read()).get("model")


class AktivasiGagal(RuntimeError):
    """Kegagalan pasang model dengan status kepastian rollback."""

    def __init__(self, pesan, aktivasi_status):
        super().__init__(pesan)
        self.aktivasi_status = aktivasi_status


def _hash_berkas(path):
    return hashlib.sha256(path.read_bytes()).hexdigest() if path.exists() else None


def _tunggu_health(hash_penuh):
    for _ in range(15):
        try:
            if _health_hash(PRODUKSI_HEALTH) == hash_penuh[:16]:
                return True
        except Exception:
            pass
        time.sleep(2)
    return False


def _info_model_aktif():
    """Status aktual model aktif untuk rekonsiliasi panel."""
    h = _hash_berkas(AKTIF_DIR / "chatbot_model.joblib")
    health = None
    try:
        health = _health_hash(PRODUKSI_HEALTH)
    except Exception:
        health = None
    return {"hash_model_aktif": h, "health_hash": health,
            "health_cocok": bool(h and health and h[:16] == health)}


def _ledger_path():
    return STATUS_DIR / "aktivasi-idempotensi.json"


def _ledger_baca():
    try:
        return json.loads(_ledger_path().read_text())
    except Exception:
        return {}


def _ledger_simpan(kunci, catatan):
    if not kunci:
        return
    STATUS_DIR.mkdir(parents=True, exist_ok=True)
    ledger = _ledger_baca()
    ledger[kunci] = catatan
    tmp = _ledger_path().with_suffix(".tmp")
    tmp.write_text(json.dumps(ledger, indent=2))
    tmp.replace(_ledger_path())


def _kunci_valid(kunci):
    return isinstance(kunci, str) and 0 < len(kunci) <= 64 and all(
        c.isalnum() or c in "-_" for c in kunci)

def _pasang_model(sumber_dir):
    """Backup aktif -> salin atomik -> health hash; gagal = rollback. Arsip tak pernah ditulis."""
    if ARSIP_DIR.resolve() == AKTIF_DIR.resolve():
        raise RuntimeError("direktori aktif tidak boleh arsip permanen")
    cadangan = AKTIF_DIR.parent / ("cadangan-aktif-"
                                   + datetime.now().strftime("%Y%m%d-%H%M%S")
                                   + "-" + uuid.uuid4().hex[:8])
    cadangan.mkdir(parents=True, exist_ok=True)
    for nama in BERKAS_MODEL:
        if (AKTIF_DIR / nama).exists():
            shutil.copy2(AKTIF_DIR / nama, cadangan / nama)
    AKTIF_DIR.mkdir(parents=True, exist_ok=True)
    try:
        for nama in BERKAS_MODEL:
            tmp = AKTIF_DIR / ("." + nama + ".baru")
            shutil.copy2(sumber_dir / nama, tmp); tmp.replace(AKTIF_DIR / nama)
        h = hashlib.sha256((AKTIF_DIR / "chatbot_model.joblib").read_bytes()).hexdigest()
        if _tunggu_health(h):
            return h, str(cadangan)
        raise RuntimeError("health produksi tidak memuat hash model baru")
    except Exception as e:
        for nama in BERKAS_MODEL:  # rollback otomatis
            if (cadangan / nama).exists():
                tmp = AKTIF_DIR / ("." + nama + ".baru")
                shutil.copy2(cadangan / nama, tmp); tmp.replace(AKTIF_DIR / nama)
        # Rollback hanya dinyatakan berhasil setelah hash berkas aktif
        # sama dengan cadangan DAN health produksi memuat hash itu.
        hash_cadangan = _hash_berkas(cadangan / "chatbot_model.joblib")
        terverifikasi = bool(hash_cadangan
                             and _hash_berkas(AKTIF_DIR / "chatbot_model.joblib") == hash_cadangan
                             and _tunggu_health(hash_cadangan))
        raise AktivasiGagal(
            str(e),
            "gagal-rollback" if terverifikasi else "rollback-tidak-terverifikasi") from e

def _siapkan_kandidat(run_id, hash_harapan):
    """Pastikan Flask 5002 memuat kandidat run_id terpilih.

    Verifikasi checksum berkas kandidat, salin atomik ke direktori aktif
    kandidat (joblib terakhir; Flask memuat ulang saat mtime berubah),
    lalu tunggu /health melaporkan hash yang sama. Hash tidak cocok atau
    health tidak cocok = pengujian dibatalkan, pertanyaan tidak diproses.
    Produksi 5001 tidak disentuh.
    """
    sumber = (KANDIDAT_DIR / run_id).resolve()
    if KANDIDAT_DIR.resolve() not in sumber.parents or not sumber.is_dir():
        raise LookupError("kandidat tidak ditemukan")
    # Integritas paket wajib lengkap (artefak, metadata hash_model,
    # SHA256SUMS.txt, threshold) sebelum apa pun disalin/dimuat.
    ok, h, alasan = paket_kandidat._valid(sumber)
    if not ok:
        raise ValueError(f"paket kandidat ditolak: {alasan}")
    if hash_harapan and not hmac.compare_digest(h, str(hash_harapan)):
        raise ValueError("hash berkas kandidat tidak sama dengan hash yang diminta panel")
    ok_aktif, h_aktif, _ = paket_kandidat._valid(KANDIDAT_AKTIF_DIR)
    if not (ok_aktif and h_aktif == h):
        # Satu paket utuh ditukar atomik termasuk SHA256SUMS.txt;
        # restart/inisialisasi sesudahnya tetap melihat kandidat ini.
        paket_kandidat.pasang_paket(sumber, KANDIDAT_AKTIF_DIR)
    batas = time.time() + KANDIDAT_TUNGGU
    while True:
        try:
            with urllib.request.urlopen(KANDIDAT_URL + "/health", timeout=5) as r:
                health = json.loads(r.read())
            termuat = health.get("hash_model") or health.get("model") or ""
            if h.startswith(str(termuat)) and len(str(termuat)) >= 16:
                return h
        except Exception:
            pass
        if time.time() >= batas:
            raise RuntimeError("Flask kandidat belum memuat hash kandidat terpilih; "
                               "pengujian dibatalkan")
        time.sleep(1)


def _identitas_cocok(aktual, hash_diminta):
    """Identitas model aktual dari Flask harus sama dengan kandidat diminta.

    Flask mengembalikan hash penuh model yang benar-benar dipakai prediksi
    (hash_model). Nilai kosong/terlalu pendek tidak diterima sebagai bukti.
    """
    aktual = str(aktual or "")
    return len(aktual) >= 16 and hash_diminta.startswith(aktual)


@app.post("/kandidat/uji")
def kandidat_uji():
    if not _auth_ok():
        return jsonify(error="tidak berwenang"), 401
    data = request.get_json(force=True, silent=True) or {}
    run_id = str(data.get("run_id", "")).strip()
    pertanyaan = str(data.get("pertanyaan", ""))[:300]
    token = str(data.get("token_pengguna", "")).strip()
    if not run_id:
        return jsonify(error="run_id kandidat wajib dipilih dari riwayat pelatihan"), 422
    if not pertanyaan:
        return jsonify(error="pertanyaan wajib"), 422
    if not token:
        return jsonify(error="token pengguna wajib diteruskan panel"), 422
    # Seluruh rangkaian dikunci: permintaan bersamaan menunggu giliran,
    # bukan mengganti kandidat-aktif di tengah pengujian permintaan lain.
    with _kandidat_lock:
        try:
            h = _siapkan_kandidat(run_id, data.get("hash_harapan"))
        except LookupError as e:
            return jsonify(error=str(e)), 404
        except ValueError as e:
            return jsonify(error=str(e)), 409
        except Exception as e:
            return jsonify(error=f"kandidat belum siap diuji: {e}"), 502
        # Kontrak Flask service/app.py: body {"pesan": ...} + Authorization Bearer.
        body = json.dumps({"pesan": pertanyaan}).encode()
        req = urllib.request.Request(
            KANDIDAT_URL + "/chat", data=body,
            headers={"Content-Type": "application/json",
                     "Authorization": f"Bearer {token}"})
        try:
            with urllib.request.urlopen(req, timeout=15) as r:
                hasil = json.loads(r.read())
        except urllib.error.HTTPError as e:
            try:
                hasil = json.loads(e.read())
            except Exception:
                hasil = {"jawaban": "Flask kandidat menolak permintaan.",
                         "sumber": "error"}
            # Identitas aktual tidak ditimpa hash harapan. Bila Flask
            # melaporkan model lain, hasil dibatalkan apa pun statusnya.
            aktual = hasil.get("hash_model")
            if aktual and not _identitas_cocok(aktual, h):
                return jsonify(
                    error="model yang menjawab bukan kandidat yang diminta; "
                          "hasil uji dibatalkan",
                    run_id=run_id, hash_diminta=h,
                    hash_aktual=str(aktual)), 502
            hasil.update(run_id=run_id, hash_diminta=h)
            hasil.setdefault("hash_model", None)
            return jsonify(hasil), e.code
        except Exception as e:
            return jsonify(error=f"Flask kandidat tidak terjangkau: {type(e).__name__}"), 502
        aktual = hasil.get("hash_model")
        if not _identitas_cocok(aktual, h):
            return jsonify(
                error="model yang menjawab bukan kandidat yang diminta; "
                      "hasil uji dibatalkan",
                run_id=run_id, hash_diminta=h,
                hash_aktual=str(aktual or "")), 502
        hasil.update(run_id=run_id, hash_diminta=h)
        return jsonify(hasil)


def _pasang_idempoten(sumber_dir, kunci, identitas, status_sukses):
    """Pasang model sekali per kunci idempotensi.

    Kunci yang sama yang sudah selesai mengembalikan hasil tercatat tanpa
    memasang ulang; kunci yang sedang berjalan dijawab 409
    menunggu-verifikasi agar panel merekonsiliasi, bukan mengulang.
    """
    if kunci:
        catatan = _ledger_baca().get(kunci)
        if catatan:
            if catatan.get("status") == "selesai":
                return jsonify(hash_model=catatan["hash_model"],
                               cadangan=catatan.get("cadangan"),
                               aktivasi_status=status_sukses,
                               idempoten=True), 200
            if catatan.get("status") == "proses":
                return jsonify(error="aktivasi dengan kunci ini sedang berjalan",
                               aktivasi_status="menunggu-verifikasi"), 409
            if catatan.get("status") in ("gagal-rollback",
                                         "rollback-tidak-terverifikasi"):
                return jsonify(error=catatan.get("error", "aktivasi gagal"),
                               aktivasi_status=catatan["status"],
                               idempoten=True), 500
    if not _lock.acquire(blocking=False):
        return jsonify(error="proses lain sedang berjalan"), 409
    try:
        _ledger_simpan(kunci, {"status": "proses", "identitas": identitas,
                               "mulai_at": datetime.now(timezone.utc).isoformat()})
        h, cadangan = _pasang_model(sumber_dir)
        _ledger_simpan(kunci, {"status": "selesai", "identitas": identitas,
                               "hash_model": h, "cadangan": cadangan,
                               "selesai_at": datetime.now(timezone.utc).isoformat()})
        return jsonify(hash_model=h, cadangan=cadangan,
                       aktivasi_status=status_sukses), 200
    except AktivasiGagal as e:
        _ledger_simpan(kunci, {"status": e.aktivasi_status,
                               "identitas": identitas, "error": str(e),
                               "selesai_at": datetime.now(timezone.utc).isoformat()})
        return jsonify(error=str(e), aktivasi_status=e.aktivasi_status), 500
    except Exception as e:
        _ledger_simpan(kunci, {"status": "rollback-tidak-terverifikasi",
                               "identitas": identitas, "error": str(e)})
        return jsonify(error=str(e),
                       aktivasi_status="rollback-tidak-terverifikasi"), 500
    finally:
        _lock.release()


@app.get("/model-aktif")
def model_aktif():
    if not _auth_ok():
        return jsonify(error="tidak berwenang"), 401
    return jsonify(**_info_model_aktif(), sibuk=_lock.locked())


@app.post("/aktifkan")
def aktifkan():
    if not _auth_ok():
        return jsonify(error="tidak berwenang"), 401
    data = request.get_json(force=True, silent=True) or {}
    run_id = str(data.get("run_id", ""))
    kunci = data.get("idempotency_key")
    if kunci is not None and not _kunci_valid(kunci):
        return jsonify(error="idempotency_key tidak valid"), 422
    sumber = (KANDIDAT_DIR / run_id).resolve()
    if KANDIDAT_DIR.resolve() not in sumber.parents or not sumber.is_dir():
        return jsonify(error="kandidat tidak ditemukan"), 404
    return _pasang_idempoten(sumber, kunci, f"aktifkan:{run_id}", "diaktifkan")


@app.post("/pulihkan")
def pulihkan():
    if not _auth_ok():
        return jsonify(error="tidak berwenang"), 401
    data = request.get_json(force=True, silent=True) or {}
    sumber_nama = str(data.get("sumber", ""))
    kunci = data.get("idempotency_key")
    if kunci is not None and not _kunci_valid(kunci):
        return jsonify(error="idempotency_key tidak valid"), 422
    sumber = ARSIP_DIR if sumber_nama == "dev2-arsip" else (KANDIDAT_DIR / sumber_nama).resolve()
    if sumber_nama != "dev2-arsip" and KANDIDAT_DIR.resolve() not in sumber.parents:
        return jsonify(error="sumber tidak valid"), 422
    if not sumber.is_dir():
        return jsonify(error="sumber pemulihan tidak ditemukan"), 404
    return _pasang_idempoten(sumber, kunci, f"pulihkan:{sumber_nama}", "dipulihkan")


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=int(os.environ.get("LATIH_PORT", "5010")))
