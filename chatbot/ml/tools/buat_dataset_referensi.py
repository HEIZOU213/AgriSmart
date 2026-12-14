#!/usr/bin/env python3
"""Membangun dataset pertanyaan berbasis REFERENSI (Kementan) dari sumber_referensi_1..3.py dan memeriksanya.

Keluaran (folder ../data):
  dataset_referensi.csv          4 kolom, kompatibel dengan train.py / impor panel admin
  dataset_referensi_lengkap.csv  + asal data: gaya, topik, judul sumber, bab, halaman, cakupan KB

Pemeriksaan otomatis: duplikat persis, hampir-duplikat (hanya beda sedikit kata), konteks durian, angka di pertanyaan
(pertanyaan tidak boleh memuat fakta), tabrakan dengan dataset lama, format halaman.
Pakai:  python3 buat_dataset_referensi.py            -> bangun + laporan, exit 1 bila ada temuan
        python3 buat_dataset_referensi.py --laporan  -> hanya laporan jumlah
"""
import csv
import difflib
import os
import re
import sys
from collections import Counter, defaultdict

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
DATA = os.path.join(HERE, "..", "data")

from sumber_referensi_1 import A, BIBIT, G, K, P, PENYAKIT, SUMBER  # noqa: E402
from sumber_referensi_2 import PERAWATAN  # noqa: E402
from sumber_referensi_3 import GEJALA  # noqa: E402
from sumber_referensi_4 import BIBIT_A, GEJALA_A, PENYAKIT_A, PERAWATAN_A  # noqa: E402
from sumber_referensi_5 import BIBIT_E, GEJALA_E, PENYAKIT_E  # noqa: E402
from sumber_referensi_6 import TAMBAHAN_LATIH  # noqa: E402
from sumber_referensi_7 import VARIASI_LATIH  # noqa: E402

MODUL = {A: "pembibitan", P: "pertumbuhan", K: "hama_penyakit", G: "hama_penyakit"}
GAYA = {"F": "formal", "S": "sehari-hari", "P": "petani"}
KB = {"y": "sudah", "s": "sebagian", "n": "belum"}
# kata yang menandai konteks durian (kata 'durian/duren' atau istilah khas durian dari referensi)
KONTEKS = re.compile(
    r"duri[ae]n|duren|durian|musang king|monthong|phytophthora|pythium|upasia|mudaria|marumba|tirathaba|hypoperigea|prays|xyleutes|"
    r"allocaridara|pseudococcus|die-back|canker|surjan|in-off season|early-season|late-season", re.I)
FILES_LAMA = ["ood_latih.csv", "dataset_validasi.csv", "uji_akhir.csv", "uji_akhir_v2.csv", "arsip_dataset_lama/dataset_latih.csv",
              "arsip_dataset_lama/validasi_threshold.csv", "arsip_dataset_lama/uji_akhir_v3.csv"]


def norm(t):
    return re.sub(r"\s+", " ", re.sub(r"[^\w\s]", " ", t.lower())).strip()


def kumpulkan():
    rows, n = [], 0
    for t in BIBIT + BIBIT_A + BIBIT_E + PENYAKIT + PENYAKIT_A + PENYAKIT_E + PERAWATAN + PERAWATAN_A + GEJALA + GEJALA_A + GEJALA_E + TAMBAHAN_LATIH:
        src, bab, hal, intent, topik, kb, qs = t
        peran = "tambahan_latih" if t in TAMBAHAN_LATIH else ""  # baris tambahan hanya masuk data latih
        judul, penulis, tahun, penerbit = SUMBER[src]
        for q in qs:
            kode, teks = q.split("|", 1)
            n += 1
            rows.append(dict(
                id=f"REF-{n:04d}", teks_pertanyaan=teks.strip(), intent=intent, sumber_modul=MODUL[intent], status_validasi="belum",
                gaya=GAYA[kode], topik=topik, sumber=f"{penulis} ({tahun}). {judul}", kode_sumber=src, bab=bab, halaman=hal, cakupan_kb=KB[kb], peran=peran))
    # variasi latih (sumber_referensi_7): memakai sumber/bab/halaman baris yang sudah ada dengan intent + topik yang sama
    for intent, topik, qs in VARIASI_LATIH:
        induk = next(r for r in rows if r["intent"] == intent and r["topik"] == topik and r["peran"] == "")
        for q in qs:
            kode, teks = q.split("|", 1)
            n += 1
            rows.append(dict(
                id=f"REF-{n:04d}", teks_pertanyaan=teks.strip(), intent=intent, sumber_modul=MODUL[intent], status_validasi="belum",
                gaya=GAYA[kode], topik=topik, sumber=induk["sumber"], kode_sumber=induk["kode_sumber"], bab=induk["bab"],
                halaman=induk["halaman"], cakupan_kb=induk["cakupan_kb"], peran="variasi_latih"))
    return rows


def periksa(rows):
    temuan = []
    # 1. duplikat persis
    seen = defaultdict(list)
    for r in rows:
        seen[norm(r["teks_pertanyaan"])].append(r["id"])
    for k, ids in seen.items():
        if len(ids) > 1:
            temuan.append(("DUPLIKAT", ids, k))
    # 2. hampir duplikat: mirip >= 0.86 (urutan karakter) atau token sama kecuali <=1 kata
    nr = [(r["id"], r["intent"], norm(r["teks_pertanyaan"])) for r in rows]
    for i in range(len(nr)):
        ti = set(nr[i][2].split())
        for j in range(i + 1, len(nr)):
            tj = set(nr[j][2].split())
            rasio = difflib.SequenceMatcher(None, nr[i][2], nr[j][2]).ratio()
            beda = len(ti ^ tj)
            if nr[i][2] != nr[j][2] and (rasio >= 0.86 or (beda <= 2 and min(len(ti), len(tj)) >= 4)):
                temuan.append(("MIRIP", [nr[i][0], nr[j][0]], f"{nr[i][2]}  <>  {nr[j][2]}  (rasio {rasio:.2f}, beda {beda} kata)"))
    # 3. konteks durian
    for r in rows:
        if not KONTEKS.search(r["teks_pertanyaan"]):
            temuan.append(("TANPA-KONTEKS", [r["id"]], r["teks_pertanyaan"]))
    # 4. angka pada pertanyaan (fakta tidak boleh ada di pertanyaan); pengecualian: penanda tahap/grade/kode dari buku
    for r in rows:
        sisa = re.sub(r"\b(P-[123]|D24|D168|Tiger 88|G-king|grade [ABC])\b", "", r["teks_pertanyaan"], flags=re.I)
        sisa = re.sub(r"\b(satu|dua|tiga|empat|sepuluh|lima)\b", "", sisa, flags=re.I)
        if re.search(r"\d", sisa):
            temuan.append(("ANGKA", [r["id"]], r["teks_pertanyaan"]))
    # 5. format halaman, kolom wajib
    for r in rows:
        if not re.fullmatch(r"\d{1,3}(-\d{1,3})?(, \d{1,3}(-\d{1,3})?)*", r["halaman"]):
            temuan.append(("HALAMAN", [r["id"]], r["halaman"]))
        if not r["teks_pertanyaan"].endswith(("?", ".")):
            temuan.append(("AKHIRAN", [r["id"]], r["teks_pertanyaan"]))
    # 6. tabrakan dengan dataset lama (persis)
    lama = {}
    for f in FILES_LAMA:
        p = os.path.join(DATA, f)
        if os.path.exists(p):
            for d in csv.DictReader(open(p, encoding="utf-8-sig")):
                lama.setdefault(norm(d["teks_pertanyaan"]), (f, d["intent"]))
    for r in rows:
        h = lama.get(norm(r["teks_pertanyaan"]))
        if h:
            temuan.append(("SAMA-DATA-LAMA", [r["id"]], f"{r['teks_pertanyaan']}  -> {h[0]} ({h[1]})"))
    return temuan


def tulis(rows):
    kol4 = ["teks_pertanyaan", "intent", "sumber_modul", "status_validasi"]
    with open(os.path.join(DATA, "dataset_referensi.csv"), "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=kol4, extrasaction="ignore")
        w.writeheader()
        w.writerows(rows)
    kol = ["id", "teks_pertanyaan", "intent", "gaya", "topik", "sumber", "bab", "halaman", "cakupan_kb", "sumber_modul", "status_validasi", "peran"]
    with open(os.path.join(DATA, "dataset_referensi_lengkap.csv"), "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=kol, extrasaction="ignore")
        w.writeheader()
        w.writerows(rows)


def main():
    rows = kumpulkan()
    print(f"Total pertanyaan: {len(rows)}")
    for intent in (A, P, K, G):
        sub = [r for r in rows if r["intent"] == intent]
        print(f"  {intent:24s} {len(sub):4d}  topik={len({r['topik'] for r in sub}):3d}  gaya={dict(Counter(r['gaya'] for r in sub))}  KB={dict(Counter(r['cakupan_kb'] for r in sub))}")
    print("  per sumber:", dict(Counter(r["kode_sumber"] for r in rows)))
    if "--laporan" in sys.argv:
        return 0
    temuan = periksa(rows)
    for jenis, ids, ket in temuan:
        print(f"TEMUAN {jenis}: {', '.join(ids)} :: {ket}")
    print(f"Temuan: {len(temuan)}")
    if not temuan:
        tulis(rows)
        print("Ditulis: data/dataset_referensi.csv dan data/dataset_referensi_lengkap.csv")
    return 1 if temuan else 0


if __name__ == "__main__":
    sys.exit(main())
