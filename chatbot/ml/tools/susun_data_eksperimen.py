#!/usr/bin/env python3
"""Menyusun data eksperimen berbasis REFERENSI (824 pertanyaan) untuk pelatihan ulang.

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

import numpy as np
import pandas as pd
from sklearn.cluster import AgglomerativeClustering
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
AMBANG_API = 0.60      # pertanyaan API sepola (jarak kosinus rata-rata < AMBANG_API setelah nama varietas/angka disamarkan) satu kelompok
VARIETAS = ("monthong|montong|musang king|musangking|musang|bawor|kani|chanee|d24|d 24|d-24|d168|black thorn|blackthorn|kop|sukun|matahari|petruk|"
            "sitokong|otong|pancake|sunan|mentega|sultan|gundul|tembaga|duri hitam|raja kunyit|namlung|ochee|red prawn|udang merah|kanyao")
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


def samarkan(t):
    """Samarkan nama varietas, kode pohon/blok, dan angka agar pertanyaan sepola (templat) terlihat sama."""
    t = re.sub(r"[^a-z0-9 ]", " ", str(t).lower())
    t = re.sub(r"\b(%s)\b" % VARIETAS, "VAR", t)
    t = re.sub(r"\b[a-z]{1,2} ?\d+\b|\bblok [a-z]\b", "KODE", t)
    t = re.sub(r"\d+", "NUM", t)
    return re.sub(r"\s+", " ", t).strip()


def kelompok_api(df):
    """Kelompokkan pertanyaan intent API per intent: pertanyaan sepola (setelah disamarkan) masuk kelompok yang sama."""
    kel = pd.Series("", index=df.index, dtype=object)
    for intent in API:
        idx = df.index[df.intent == intent]
        if len(idx) < 2:
            continue
        X = TfidfVectorizer(ngram_range=(1, 2), sublinear_tf=True).fit_transform(df.loc[idx, "teks_pertanyaan"].map(samarkan)).toarray()
        lab = AgglomerativeClustering(n_clusters=None, metric="cosine", linkage="average", distance_threshold=AMBANG_API).fit(X).labels_
        for i, l in zip(idx, lab):
            kel[i] = "API-%s-%03d" % (intent, l)
    return kel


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
    variasi = ref[ref.peran == "variasi_latih"].copy()
    ref = ref[~ref.peran.isin(["tambahan_latih", "variasi_latih"])].reset_index(drop=True)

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

    # variasi latih (sumber_referensi_7): masuk ke KELOMPOK topik yang sama dengan baris referensi bertopik sama (bagian latih),
    # dibuang bila >= AMBANG_BOCOR mirip dengan baris validasi/uji (termasuk uji v1, v2, v4) atau bila kelompoknya bukan latih
    variasi_ok = variasi.iloc[0:0].copy()
    laporan_variasi = {}
    if len(variasi):
        peta = ref.drop_duplicates(["intent", "topik"]).set_index(["intent", "topik"])[["kelompok", "bagian"]]
        variasi["kelompok"] = [peta.loc[(i, t), "kelompok"] for i, t in zip(variasi.intent, variasi.topik)]
        variasi["bagian"] = [peta.loc[(i, t), "bagian"] for i, t in zip(variasi.intent, variasi.topik)]
        salah_bagian = variasi.bagian != "latih"
        pembanding = list(ref.loc[ref.bagian.isin(["validasi", "uji"]), "teks_pertanyaan"])
        for f in ("uji_akhir.csv", "uji_akhir_v2.csv", "uji_akhir_v4.csv"):
            if (DATA / f).exists():
                pembanding += list(pd.read_csv(DATA / f).teks_pertanyaan)
        Sv = cosine_similarity(tf.transform(variasi.teks_pertanyaan.map(norm)), tf.transform([norm(x) for x in pembanding]))
        mirip_v = Sv.max(axis=1) >= AMBANG_BOCOR
        print(f"Variasi latih: {len(variasi)} baris; {int(salah_bagian.sum())} bukan topik latih; {int(mirip_v.sum())} dibuang karena mirip data validasi/uji; kemiripan maks = {Sv.max():.2f}")
        variasi_ok = variasi[~salah_bagian & ~mirip_v].copy()
        laporan_variasi = {"diajukan": len(variasi), "dipakai": len(variasi_ok), "dibuang_bukan_topik_latih": int(salah_bagian.sum()),
                           "dibuang_mirip_validasi_uji": int(mirip_v.sum()), "kemiripan_maks_ke_validasi_uji": round(float(Sv.max()), 3)}

    def pengetahuan(b):
        d = ref[ref.bagian == b]
        if b == "latih":
            d = pd.concat([d, tambahan_ok, variasi_ok], ignore_index=True)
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
    # pengelompokan pertanyaan API sepola (data latih saja; dipakai untuk StratifiedGroupKFold)
    kel_api = kelompok_api(latih)
    latih.loc[kel_api != "", "kelompok"] = kel_api[kel_api != ""]
    ukuran_api = latih[latih.intent.isin(API)].groupby("kelompok").size()
    print(f"Kelompok API (latih): {len(ukuran_api)} kelompok dari {int(ukuran_api.sum())} pertanyaan; terbesar {ukuran_api.sort_values(ascending=False).head(5).to_dict()}")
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
           "variasi_latih": laporan_variasi,
           "kelompok_api": {"ambang_jarak": AMBANG_API, "kelompok": int(len(ukuran_api)), "pertanyaan": int(ukuran_api.sum()),
                            "terbesar": int(ukuran_api.max())},
           "jumlah": {"latih": len(latih), "validasi": len(valid), "uji_v3": len(uji)}}
    (DATA / "split_laporan.json").write_text(json.dumps(lap, indent=1, ensure_ascii=False, default=int))
    for nama, d in (("latih", latih), ("validasi", valid), ("uji_v3", uji)):
        print(nama, len(d), d.intent.value_counts().to_dict())


if __name__ == "__main__":
    sys.exit(main())
