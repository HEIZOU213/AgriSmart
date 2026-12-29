#!/usr/bin/env python3
"""Inisialisasi & pergantian paket model Flask kandidat.

Dijalankan sebagai ExecStartPre unit agrismart-chatbot-kandidat dan
dipakai layanan latih saat admin memilih kandidat lain. Satu paket model
selalu berpindah utuh (model, threshold, metadata, SHA256SUMS.txt, dan
konfig_dev2.json bila ada) lewat direktori staging lalu rename direktori,
sehingga checksum tidak pernah tertinggal milik kandidat sebelumnya.

Integritas wajib lengkap: seluruh artefak wajib ada, metadata mencantumkan
hash_model yang cocok, SHA256SUMS.txt ada dan mencakup tepat artefak
paket dengan checksum cocok, threshold V3 tau_p=0.30 tau_s=0.15 dan
konsisten dengan konfigurasi pada metadata bila dicantumkan. Kandidat
yang gagal verifikasi tidak pernah dimuat/dipasang.
"""
import hashlib
import json
import os
import re
import shutil
import sys
import time
import uuid
from pathlib import Path

BERKAS = ("threshold.json", "metadata.json", "chatbot_model.joblib")
BERKAS_OPSIONAL = ("konfig_dev2.json",)
CHECKSUM = "SHA256SUMS.txt"
NAMA_PRODUKSI = {"models_aktif_5001", "models", "arsip_permanen"}
_HASH_RE = re.compile(r"^[0-9a-f]{64}$")


def _hash(path):
    return hashlib.sha256(path.read_bytes()).hexdigest() if path.exists() else None


def _artefak(direktori):
    """Artefak paket yang ada: wajib + opsional yang tersedia."""
    return [n for n in BERKAS + BERKAS_OPSIONAL if (direktori / n).is_file()]


def _valid(direktori):
    """(ok, hash, alasan): integritas paket lengkap dan konsisten."""
    direktori = Path(direktori)
    for nama in BERKAS + (CHECKSUM,):
        if not (direktori / nama).is_file():
            return False, None, f"{nama} tidak ada (artefak wajib tidak lengkap)"
    h = _hash(direktori / "chatbot_model.joblib")
    try:
        meta = json.loads((direktori / "metadata.json").read_text())
        th = json.loads((direktori / "threshold.json").read_text())
    except Exception as e:
        return False, h, f"metadata/threshold tidak terbaca: {type(e).__name__}"
    if not isinstance(meta, dict) or not isinstance(th, dict):
        return False, h, "metadata/threshold bukan objek JSON"
    hash_meta = meta.get("hash_model")
    if not hash_meta:
        return False, h, "metadata.json tidak mencantumkan hash_model"
    if not _HASH_RE.match(str(hash_meta)):
        return False, h, "hash_model metadata bukan SHA-256 valid"
    if hash_meta != h:
        return False, h, "hash model tidak sama dengan metadata.json"
    if th.get("varian") != "V3" or th.get("tau_p") != 0.30 or th.get("tau_s") != 0.15:
        return False, h, "threshold bukan V3 tau_p=0.30 tau_s=0.15"
    konfig = meta.get("konfig") or {}
    if isinstance(konfig, dict) and konfig:
        if (konfig.get("varian_ood", "V3") != th["varian"]
                or konfig.get("tau_p", th["tau_p"]) != th["tau_p"]
                or konfig.get("tau_s", th["tau_s"]) != th["tau_s"]):
            return False, h, "threshold tidak konsisten dengan konfigurasi metadata"
    # SHA256SUMS wajib mencakup tepat artefak paket yang ada.
    wajib = set(_artefak(direktori))
    tercatat = {}
    for baris in (direktori / CHECKSUM).read_text().splitlines():
        if not baris.strip():
            continue
        bagian = baris.split()
        if len(bagian) != 2 or not _HASH_RE.match(bagian[0]):
            return False, h, "baris SHA256SUMS.txt tidak valid"
        nama = bagian[1].lstrip("*")
        if nama in tercatat:
            return False, h, f"SHA256SUMS.txt memuat {nama} lebih dari sekali"
        tercatat[nama] = bagian[0]
    if set(tercatat) != wajib:
        kurang = sorted(wajib - set(tercatat))
        lebih = sorted(set(tercatat) - wajib)
        return False, h, (f"SHA256SUMS.txt tidak mencakup tepat artefak paket "
                          f"(kurang={kurang}, lebih={lebih})")
    for nama, checksum in tercatat.items():
        if _hash(direktori / nama) != checksum:
            return False, h, f"checksum {nama} tidak cocok SHA256SUMS.txt"
    return True, h, "valid"


def _tolak_produksi(path, peran):
    if any(bagian in NAMA_PRODUKSI for bagian in Path(path).resolve().parts):
        raise SystemExit(
            f"{peran} menunjuk direktori produksi/arsip ({path}); ditolak")


def pasang_paket(sumber, tujuan):
    """Ganti tujuan dengan paket sumber secara atomik satu direktori.

    Seluruh artefak + checksum disalin ke staging, diverifikasi, lalu
    direktori ditukar dengan rename; gagal di tengah = paket lama utuh
    dikembalikan. Mengembalikan hash model terpasang.
    """
    sumber, tujuan = Path(sumber), Path(tujuan)
    _tolak_produksi(tujuan, "direktori kandidat-aktif")
    ok, h, alasan = _valid(sumber)
    if not ok:
        raise ValueError(f"paket kandidat ditolak: {alasan} ({sumber})")
    if tujuan.exists() and not tujuan.is_dir():
        raise ValueError(f"tujuan kandidat bukan direktori: {tujuan}")
    tujuan.parent.mkdir(parents=True, exist_ok=True)
    unik = uuid.uuid4().hex[:12]
    staging = tujuan.parent / f".{tujuan.name}.baru-{unik}"
    lama = tujuan.parent / f".{tujuan.name}.lama-{unik}"
    try:
        staging.mkdir(parents=True)
        for nama in _artefak(sumber) + [CHECKSUM]:
            shutil.copy2(sumber / nama, staging / nama)
        ok, h_staging, alasan = _valid(staging)
        if not ok or h_staging != h:
            raise ValueError(f"verifikasi paket staging gagal: {alasan}")
        if tujuan.exists():
            tujuan.rename(lama)
        try:
            staging.rename(tujuan)
        except Exception:
            if lama.exists() and not tujuan.exists():
                lama.rename(tujuan)
            raise
        ok, h2, alasan = _valid(tujuan)
        if not ok or h2 != h:
            # Kembalikan paket lama utuh; jangan tinggalkan paket rusak.
            shutil.rmtree(tujuan, ignore_errors=True)
            if lama.exists():
                lama.rename(tujuan)
            raise ValueError(f"verifikasi sesudah pergantian gagal: {alasan}")
        shutil.rmtree(lama, ignore_errors=True)
    finally:
        shutil.rmtree(staging, ignore_errors=True)
    # Picu pemuatan ulang Flask (deteksi mtime) walau mtime sumber sama.
    now = time.time()
    os.utime(tujuan / "chatbot_model.joblib", (now, now))
    return h


def inisialisasi(tujuan, sumber):
    tujuan, sumber = Path(tujuan), Path(sumber) if sumber else None
    _tolak_produksi(tujuan, "direktori kandidat-aktif")
    ok, h, _ = _valid(tujuan)
    if ok:
        print(f"kandidat-aktif sudah valid ({h[:16]}…), tidak ditimpa")
        return h
    if sumber is None:
        raise SystemExit(
            "kandidat-aktif kosong/tidak valid dan CHATBOT_KANDIDAT_AWAL_DIR "
            "belum diatur; atur ke direktori run kandidat terverifikasi "
            "sebelum menjalankan unit Flask kandidat")
    _tolak_produksi(sumber, "direktori kandidat awal")
    try:
        h = pasang_paket(sumber, tujuan)
    except ValueError as e:
        raise SystemExit(f"model kandidat awal ditolak: {e}") from e
    print(f"kandidat-aktif diinisialisasi dari {sumber} ({h[:16]}…)")
    return h


if __name__ == "__main__":
    inisialisasi(
        os.environ.get("CHATBOT_MODEL_DIR",
                       "/var/www/agrismart/chatbot/latih/kandidat-aktif"),
        os.environ.get("CHATBOT_KANDIDAT_AWAL_DIR", ""))
    sys.exit(0)
