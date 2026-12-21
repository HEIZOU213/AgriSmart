#!/usr/bin/env python3
"""Inisialisasi direktori aktif Flask kandidat sebelum joblib.load.

Dijalankan sebagai ExecStartPre unit agrismart-chatbot-kandidat.
Direktori kandidat-aktif dapat masih kosong pada deployment pertama;
Flask tidak boleh start lalu gagal di joblib.load tanpa penjelasan.

Aturan:
- Kandidat aktif yang sudah lengkap dan checksum-nya valid TIDAK ditimpa.
- Bila kosong/tidak lengkap/rusak, salin model awal dari
  CHATBOT_KANDIDAT_AWAL_DIR (direktori run kandidat hasil pelatihan)
  setelah checksum sumber terverifikasi (SHA256SUMS.txt dan/atau
  metadata.json hash_model). Sumber rusak/tidak lengkap ditolak.
- Direktori produksi (models_aktif_5001 / models) tidak pernah dipakai
  sebagai tempat penyimpanan kandidat; sumber dan tujuan yang menunjuk
  direktori produksi ditolak.
- Penyalinan atomik per berkas, chatbot_model.joblib terakhir, lalu
  checksum tujuan diverifikasi ulang sebelum sukses.
"""
import hashlib
import json
import os
import shutil
import sys
from pathlib import Path

BERKAS = ("threshold.json", "metadata.json", "chatbot_model.joblib")
NAMA_PRODUKSI = {"models_aktif_5001", "models", "arsip_permanen"}


def _hash(path):
    return hashlib.sha256(path.read_bytes()).hexdigest() if path.exists() else None


def _valid(direktori):
    """(ok, hash, alasan): lengkap + checksum metadata/SHA256SUMS cocok."""
    for nama in BERKAS:
        if not (direktori / nama).is_file():
            return False, None, f"{nama} tidak ada"
    h = _hash(direktori / "chatbot_model.joblib")
    try:
        meta = json.loads((direktori / "metadata.json").read_text())
        th = json.loads((direktori / "threshold.json").read_text())
    except Exception as e:
        return False, h, f"metadata/threshold tidak terbaca: {type(e).__name__}"
    if meta.get("hash_model") and meta["hash_model"] != h:
        return False, h, "hash model tidak sama dengan metadata.json"
    if th.get("varian") != "V3" or th.get("tau_p") != 0.30 or th.get("tau_s") != 0.15:
        return False, h, "threshold bukan V3 tau_p=0.30 tau_s=0.15"
    sums = direktori / "SHA256SUMS.txt"
    if sums.is_file():
        for baris in sums.read_text().splitlines():
            bagian = baris.split()
            if len(bagian) >= 2:
                nama = bagian[-1].lstrip("*")
                if nama in BERKAS and _hash(direktori / nama) != bagian[0]:
                    return False, h, f"checksum {nama} tidak cocok SHA256SUMS.txt"
    return True, h, "valid"


def _tolak_produksi(path, peran):
    if any(bagian in NAMA_PRODUKSI for bagian in path.resolve().parts):
        raise SystemExit(
            f"{peran} menunjuk direktori produksi/arsip ({path}); ditolak")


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
    ok, h, alasan = _valid(sumber)
    if not ok:
        raise SystemExit(f"model kandidat awal ditolak: {alasan} ({sumber})")
    tujuan.mkdir(parents=True, exist_ok=True)
    for nama in BERKAS:  # joblib terakhir: Flask tidak melihat model setengah
        tmp = tujuan / ("." + nama + ".baru")
        shutil.copy2(sumber / nama, tmp)
        tmp.replace(tujuan / nama)
    if (sumber / "SHA256SUMS.txt").is_file():
        shutil.copy2(sumber / "SHA256SUMS.txt", tujuan / "SHA256SUMS.txt")
    ok, h2, alasan = _valid(tujuan)
    if not ok or h2 != h:
        raise SystemExit(f"verifikasi sesudah inisialisasi gagal: {alasan}")
    print(f"kandidat-aktif diinisialisasi dari {sumber} ({h[:16]}…)")
    return h


if __name__ == "__main__":
    inisialisasi(
        os.environ.get("CHATBOT_MODEL_DIR",
                       "/var/www/agrismart/chatbot/latih/kandidat-aktif"),
        os.environ.get("CHATBOT_KANDIDAT_AWAL_DIR", ""))
    sys.exit(0)
