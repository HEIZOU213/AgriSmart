#!/usr/bin/env python3
"""Menyusun data eksperimen berbasis REFERENSI (736 pertanyaan) untuk pelatihan ulang.

Komposisi (dicatat terpisah per sumber pada kolom `sumber_data`):
  - 4 intent pengetahuan (cara_memilih_bibit, panduan_perawatan, panduan_umum_penyakit, identifikasi_gejala):
      dari data/dataset_referensi_lengkap.csv (disusun dari 7 referensi; ada sumber + halaman)
  - 6 intent fitur sistem (stok_bibit, status_pertumbuhan, jadwal, operasional, harga_produk, stok_produk):
      dari berkas lama di data/arsip_dataset_lama/ (disusun dari fungsi/data modul AgriSmart, bukan dari buku)
  - out_of_domain: dari berkas lama (tidak diubah)

Pemisahan data pengetahuan dilakukan PER KELOMPOK topik, bukan per baris, supaya variasi pertanyaan dari satu
topik tidak tersebar ke latih dan uji (pencegahan kebocoran data):
  1. Topik yang pertanyaannya sangat mirip lintas sumber digabung jadi satu kelompok (kemiripan kosinus >= AMBANG_GABUNG).
  2. Kelompok dibagi ke latih/validasi/uji per intent (kira-kira 60/20/20 dari jumlah pertanyaan) dengan seed tetap.
  3. Baris validasi/uji yang masih terlalu mirip dengan baris latih (kosinus >= AMBANG_BOCOR) dibuang dan dicatat.

Keluaran di data/: dataset_latih.csv, validasi_threshold.csv, uji_akhir_v3.csv (uji utama; uji_akhir.csv dan
uji_akhir_v2.csv tidak diubah), ditambah data/split_referensi.csv (peta id -> bagian) dan data/split_laporan.json.

Jalankan: python tools/susun_data_eksperimen.py
"""
import json
import random
import re
import sys
from pathlib import Path

import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

HERE = Path(__file__).resolve().parent.parent
DATA = HERE / "data"
ARSIP = DATA / "arsip_dataset_lama"
SEED = 42
AMBANG_GABUNG = 0.55   # topik berbeda digabung bila ada pasangan pertanyaan semirip ini
AMBANG_BOCOR = 0.80    # baris validasi/uji dibuang bila semirip ini dengan baris latih
TARGET = {"latih": 0.60, "validasi": 0.20, "uji": 0.20}
PENGETAHUAN = ["cara_memilih_bibit", "panduan_perawatan", "panduan_umum_penyakit", "identifikasi_gejala"]
API = ["stok_bibit", "status_pertumbuhan", "jadwal", "operasional", "harga_produk", "stok_produk"]
OOD = "out_of_domain"
KOLOM = ["teks_pertanyaan", "intent", "sumber_modul", "status_validasi", "kelompok", "sumber_data"]


def norm(s):
    return re.sub(r"[^a-z0-9 ]", "", str(s).lower()).strip()


def kode_sumber(teks):
    for kd, judul in (("A", "Buku Lapang"), ("B", "Panduan Praktis"), ("C", "Teknologi Produksi"), ("D", "Pedoman Pengembangan"), ("E", "Teknik Pembibitan"), ("F", "SOP Produksi Benih"), ("H", "Standar Prosedur Operasional")):
        if judul in teks:
            return "referensi_" + kd
    raise ValueError(teks)


def komponen(n, pasangan):
    induk = list(range(n))

    def cari(a):
        while induk[a] != a:
            induk[a] = induk[induk[a]]
            a = induk[a]
        return a

    for a, b in pasangan:
        induk[cari(a)] = cari(b)
    return [cari(i) for i in range(n)]


def main():
    if not ARSIP.exists():
        ARSIP.mkdir()
        for f in ("dataset_latih.csv", "validasi_threshold.csv", "uji_akhir_v3.csv"):
            (ARSIP / f).write_bytes((DATA / f).read_bytes())
        print(f"Berkas lama diarsipkan ke {ARSIP}")
    lama = {k: pd.read_csv(ARSIP / f"{k}.csv") for k in ("dataset_latih", "validasi_threshold", "uji_akhir_v3")}

    ref = pd.read_csv(DATA / "dataset_referensi_lengkap.csv")
    assert set(ref.intent) == set(PENGETAHUAN), set(ref.intent)
    # baris 'tambahan_latih' (sumber_referensi_6.py) hanya masuk data latih dan tidak ikut pembagian kelompok, sehingga
    # pembagian latih/validasi/uji pada baris lainnya sama persis dengan sebelum tambahan ada.
    ref["peran"] = ref["peran"].fillna("") if "peran" in ref.columns else ""
    tambahan = ref[ref.peran == "tambahan_latih"].copy()
    ref = ref[ref.peran != "tambahan_latih"].reset_index(drop=True)

    # ---- 1. kelompok: topik per intent, lalu gabung topik yang pertanyaannya sangat mirip ----
    ref["topik_kunci"] = ref["intent"] + "|" + ref["sumber"].str[:40] + "|" + ref["topik"]
    tf = TfidfVectorizer(ngram_range=(1, 2), sublinear_tf=True).fit(ref.teks_pertanyaan.map(norm))
    M = tf.transform(ref.teks_pertanyaan.map(norm))
    S = cosine_similarity(M)
    topik_ids = {t: i for i, t in enumerate(sorted(ref.topik_kunci.unique()))}
    tid = ref.topik_kunci.map(topik_ids).to_numpy()
    pas = set()
    for i in range(len(ref)):
        for j in range(i + 1, len(ref)):
            if tid[i] != tid[j] and S[i, j] >= AMBANG_GABUNG and ref.intent[i] == ref.intent[j]:
                pas.add((tid[i], tid[j]))
    komp = komponen(len(topik_ids), pas)
    ref["kelompok"] = ["K%03d" % komp[t] for t in tid]
    ukuran = ref.groupby("kelompok").size().sort_values(ascending=False)
    print(f"Topik {len(topik_ids)} -> kelompok {ref.kelompok.nunique()}; kelompok terbesar: {ukuran.head(5).to_dict()}")

    # ---- 2. bagi kelompok per intent ----
    rng = random.Random(SEED)
    bagian = {}
    for intent in PENGETAHUAN:
        sub = ref[ref.intent == intent]
        kel = sub.groupby("kelompok").size().to_dict()
        daftar = sorted(kel)
        rng.shuffle(daftar)
        total, cap = sum(kel.values()), {k: v * sum(kel.values()) for k, v in TARGET.items()}
        isi = {"latih": 0, "validasi": 0, "uji": 0}
        # tempatkan kelompok besar dulu agar pas dengan target
        for g in sorted(daftar, key=lambda g: -kel[g]):
            defisit = {k: TARGET[k] * total - isi[k] for k in isi}
            tujuan = max(defisit, key=defisit.get)
            bagian[g] = tujuan
            isi[tujuan] += kel[g]
        print(f"  {intent}: {isi}")
    ref["bagian"] = ref.kelompok.map(bagian)

    # ---- 3. cek kebocoran: buang baris validasi/uji yang terlalu mirip dengan latih ----
    latih_idx = ref.index[ref.bagian == "latih"]
    dibuang = []
    for b in ("validasi", "uji"):
        for i in ref.index[ref.bagian == b]:
            if S[i, latih_idx].max() >= AMBANG_BOCOR:
                dibuang.append(ref.loc[i, "id"])
    ref.loc[ref.id.isin(dibuang), "bagian"] = "dibuang_bocor"
    print(f"Dibuang karena terlalu mirip dengan data latih: {len(dibuang)}")

    # cek kebocoran untuk baris tambahan: buang yang terlalu mirip dengan baris validasi/uji
    tambahan_ok = tambahan.copy()
    if len(tambahan):
        Mt = tf.transform(tambahan.teks_pertanyaan.map(norm))
        St = cosine_similarity(Mt, M)
        uji_idx = ref.index[ref.bagian.isin(["validasi", "uji"])]
        mirip = St[:, uji_idx].max(axis=1) >= AMBANG_BOCOR
        print(f"Tambahan latih: {len(tambahan)} baris, {int(mirip.sum())} dibuang karena mirip data validasi/uji; kemiripan maks ke validasi/uji = {St[:, uji_idx].max():.2f}")
        tambahan_ok = tambahan[~mirip].copy()
        ktopik = {t: "TL%02d" % i for i, t in enumerate(sorted(tambahan_ok.topik.unique()))}
        tambahan_ok["kelompok"] = tambahan_ok.topik.map(ktopik)
        tambahan_ok["bagian"] = "latih"

    def pengetahuan(b):
        d = ref[ref.bagian == b]
        if b == "latih" and len(tambahan_ok):
            d = pd.concat([d, tambahan_ok], ignore_index=True)
        return pd.DataFrame({"teks_pertanyaan": d.teks_pertanyaan, "intent": d.intent, "sumber_modul": d.sumber_modul,
                             "status_validasi": d.status_validasi, "kelompok": d.kelompok,
                             "sumber_data": d.sumber.map(kode_sumber)})

    def api(df):
        d = df[df.intent.isin(API)].copy()
        d["kelompok"] = ["API-%d" % i for i in range(len(d))]
        d["sumber_data"] = "fitur_modul"
        return d[KOLOM]

    def ood(df):
        d = df[df.intent == OOD].copy()
        d["kelompok"] = ""
        d["sumber_data"] = "ood_buatan"
        return d[KOLOM]

    latih = pd.concat([pengetahuan("latih"), api(lama["dataset_latih"])], ignore_index=True)
    valid = pd.concat([pengetahuan("validasi"), api(lama["validasi_threshold"]), ood(lama["validasi_threshold"])], ignore_index=True)
    uji = pd.concat([pengetahuan("uji"), api(lama["uji_akhir_v3"]), ood(lama["uji_akhir_v3"])], ignore_index=True)
    for d in (latih, valid, uji):
        d["status_validasi"] = d["status_validasi"].fillna("belum")
        d["kelompok"] = d["kelompok"].fillna("")
    # pemeriksaan duplikat antar bagian (train.py juga memeriksa)
    for a, b, na, nb in [(latih, valid, "latih", "validasi"), (latih, uji, "latih", "uji"), (valid, uji, "validasi", "uji")]:
        dup = set(a.teks_pertanyaan.map(norm)) & set(b.teks_pertanyaan.map(norm))
        assert not dup, (na, nb, sorted(dup)[:3])

    latih.to_csv(DATA / "dataset_latih.csv", index=False)
    valid.to_csv(DATA / "validasi_threshold.csv", index=False)
    uji.to_csv(DATA / "uji_akhir_v3.csv", index=False)
    ref[["id", "intent", "sumber", "bab", "halaman", "topik", "kelompok", "bagian"]].to_csv(DATA / "split_referensi.csv", index=False)
    lap = {"seed": SEED, "ambang_gabung": AMBANG_GABUNG, "ambang_bocor": AMBANG_BOCOR, "topik": len(topik_ids),
           "kelompok": int(ref.kelompok.nunique()), "dibuang_bocor": dibuang,
           "pengetahuan_per_bagian_dan_intent": ref.groupby(["bagian", "intent"]).size().unstack(fill_value=0).to_dict(),
           "jumlah": {"latih": len(latih), "validasi": len(valid), "uji_v3": len(uji)}}
    (DATA / "split_laporan.json").write_text(json.dumps(lap, indent=1, ensure_ascii=False, default=int))
    for nama, d in (("latih", latih), ("validasi", valid), ("uji_v3", uji)):
        print(nama, len(d), d.intent.value_counts().to_dict())


if __name__ == "__main__":
    sys.exit(main())
