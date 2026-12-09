#!/usr/bin/env python3
"""
Menyusun data latih/validasi/uji dari sumber DRAF (sumber_data_1.py, sumber_data_2.py, *.txt, basis_lama/).
SELURUH isi adalah buatan AI dan BELUM divalidasi tim: gunakan panel admin chatbot untuk menandai 'tervalidasi'.

  python tools/buat_dataset.py          (dari folder chatbot/ml)

Keluaran di data/: dataset_latih.csv, ood_latih.csv, validasi_threshold.csv, uji_akhir_v3.csv
(uji_akhir.csv dan uji_akhir_v2.csv tidak diubah). Aturan:
  - tidak ada teks (setelah dinormalisasi) yang sama di antara dua berkas/kelas;
  - uji_v3 dan probe_dev (set audit) tidak pernah dipakai melatih;
  - angka validasi silang pada data bertemplat CENDERUNG TERLALU OPTIMIS; angka jujur ada di uji_akhir_v3 (ditulis tangan).
"""
import random
import re
import string
import sys
from pathlib import Path

import pandas as pd

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import sumber_data_1 as S1  # noqa: E402
import sumber_data_2 as S2  # noqa: E402
import sumber_data_3 as S3  # noqa: E402
import sumber_data_4 as S4  # noqa: E402

DATA = HERE.parent / "data"
SEED = 42
TPL_PER_INTENT = 70          # jumlah kalimat bertemplat per intent
OOD_TPL = 110                # jumlah kalimat OOD bertemplat
HN_JUMLAH = 330              # jumlah negatif sulit (bentuk mirip kebun, topik lain)
TYPO_RATE_IN, TYPO_RATE_OOD = 0.08, 0.05

norm = lambda s: re.sub(r"[^a-z0-9 ]", "", str(s).lower()).strip()
rng = random.Random(SEED)


def baca_txt(path):
    rows = []
    for l in Path(path).read_text(encoding="utf-8").splitlines():
        if l.strip() and not l.startswith("#"):
            intent, teks = l.split("|", 1)
            rows.append((intent.strip(), teks.strip()))
    return rows


def isi_template(tpls, fillers, n):
    """Ambil n kalimat unik dari kerangka x isian (acak, tetap)."""
    out, seen, tries = [], set(), 0
    while len(out) < n and tries < n * 40:
        tries += 1
        t = rng.choice(tpls)
        keys = [f for _, f, _, _ in string.Formatter().parse(t) if f]
        v = {k: rng.choice(fillers[k]) for k in keys}
        if "v2" in v and "v" in v:
            while v["v2"] == v["v"]:
                v["v2"] = rng.choice(fillers["v2"])
        s = t.format(**v)
        if s not in seen:
            seen.add(s); out.append(s)
    return out


def typo(s):
    """Salah ketik alami: tukar dua huruf, hilangkan huruf, atau gandakan huruf pada satu kata >= 5 huruf."""
    kata = s.split()
    cand = [i for i, w in enumerate(kata) if len(w) >= 5 and w.isalpha()]
    if not cand:
        return None
    i = rng.choice(cand); w = kata[i]; p = rng.randrange(1, len(w) - 1)
    op = rng.choice(["swap", "del", "dup"])
    w = (w[:p] + w[p + 1] + w[p] + w[p + 2:]) if op == "swap" and p + 1 < len(w) else \
        (w[:p] + w[p + 1:]) if op == "del" else (w[:p] + w[p] + w[p:])
    kata[i] = w
    return " ".join(kata)


# ----------------------------------------------------------------- kumpulkan kandidat per intent
V, VU = S1.VARIETAS, S1.VAR_UMUM
F_COMMON = {"v": V, "v2": VU, "c": S1.KODE_POHON, "k": S1.KEGIATAN, "w": S1.WAKTU, "b": S1.BIAYA, "s": S1.STOK_BARANG,
            "l": S1.LAHAN, "w2": S1.WAKTU2, "a": S2.AKTIVITAS_RAWAT, "p": S2.PENYAKIT_NAMA}
IN = {  # intent: (inti, kerangka, isian tambahan)
    "stok_bibit": (S1.STOK_BIBIT_INTI, S1.STOK_BIBIT_TPL, {}),
    "status_pertumbuhan": (S1.PERTUMBUHAN_INTI, S1.PERTUMBUHAN_TPL, {}),
    "jadwal": (S1.JADWAL_INTI, S1.JADWAL_TPL, {}),
    "operasional": (S1.OPERASIONAL_INTI, S1.OPERASIONAL_TPL, {}),
    "harga_produk": (S1.HARGA_INTI, S1.HARGA_TPL, {}),
    "stok_produk": (S1.STOK_PRODUK_INTI, S1.STOK_PRODUK_TPL, {}),
    "cara_memilih_bibit": (S2.BIBIT_INTI, S2.BIBIT_TPL, {}),
    "panduan_perawatan": (S2.PERAWATAN_INTI, S2.PERAWATAN_TPL, {}),
    "panduan_umum_penyakit": (S2.PENYAKIT_INTI, S2.PENYAKIT_TPL, {}),
    "identifikasi_gejala": (S2.GEJALA_INTI, [], {}),
}
cand = {}
for intent, (inti, tpl, extra) in IN.items():
    rows = list(inti)
    if tpl:
        rows += isi_template(tpl, {**F_COMMON, **extra}, TPL_PER_INTENT)
    cand[intent] = rows
# identifikasi_gejala: kombinasi bagian x gejala
gej = []
for b, gs in S2.BAGIAN_GEJALA.items():
    for g in gs:
        gej.append((b, g))
rng.shuffle(gej)
tpl_g = S2.GEJALA_TPL
cand["identifikasi_gejala"] += [rng.choice(tpl_g).format(b=b, g=g) for b, g in gej[:TPL_PER_INTENT + 20]]

for intent, blok in S3.TAMBAHAN.items():
    cand[intent] += blok.split("\n")
for intent, blok in list(S4.TOPIK.items()) + list(S4.CELAH.items()):
    cand[intent] += [x.strip() for x in blok.split("\n") if x.strip()]
old = pd.read_csv(HERE / "basis_lama" / "dataset_latih_v1.csv")
for _, r in old.iterrows():
    cand[r.intent].append(r.teks_pertanyaan)
modul = old.groupby("intent").sumber_modul.agg(lambda s: s.value_counts().index[0]).to_dict()
modul["identifikasi_gejala"] = modul.get("identifikasi_gejala", "hama_penyakit")

ood = (S2.OOD_SAPAAN + S2.OOD_UMUM + S2.OOD_TEKNO + S2.OOD_HIBURAN + S2.OOD_KESEHATAN_MAKAN + S2.OOD_EKONOMI + S2.OOD_PERTANIAN_LAIN)
ood += isi_template(S2.OOD_TEMPLATE, S2.OOD_ISI, OOD_TPL)
ood += isi_template(S3.HN_TPL, S3.HN_FILL, HN_JUMLAH)
ood += isi_template(S3.WRITE_TPL, {"e": S3.E_TULIS, "n": ["5", "10", "20", "100", "1", "50", "2 kg", "500 ribu"]}, 160)
ood += S3.OOD_KHUSUS
ood += [x.strip() for x in (S4.OOD_TUGAS + "\n" + S4.OOD_CELAH).split("\n") if x.strip()]
ood += list(pd.read_csv(HERE / "basis_lama" / "ood_latih_v1.csv").teks_pertanyaan)

# ----------------------------------------------------------------- set evaluasi (tidak pernah dipakai melatih)
val_old = pd.read_csv(HERE / "basis_lama" / "validasi_v1.csv")
val_extra = baca_txt(HERE / "validasi_tambahan.txt")
v3 = baca_txt(HERE / "uji_v3.txt")
probe = baca_txt(HERE / "probe_dev.txt")
held = {}                                   # teks ternormalisasi -> asal; urutan prioritas: set lama menang
for nm, df in (("uji_akhir", pd.read_csv(DATA / "uji_akhir.csv")), ("uji_akhir_v2", pd.read_csv(DATA / "uji_akhir_v2.csv"))):
    held.update({norm(t): nm for t in df.teks_pertanyaan})
held.update({norm(t): "validasi_lama" for t in val_old.teks_pertanyaan if norm(t) not in held})


def saring(rows, nama):
    """Buang baris yang kembar dengan set evaluasi yang lebih dulu; set evaluasi tidak boleh saling tumpang tindih."""
    out = []
    for i, t in rows:
        if norm(t) in held:
            print(f"  - {nama}: '{t}' sama dengan {held[norm(t)]}, dibuang")
        else:
            held[norm(t)] = nama
            out.append((i, t))
    return out


val_extra = saring(val_extra, "validasi_tambahan")
v3 = saring(v3, "uji_v3")
probe = saring(probe, "probe_dev")

# ----------------------------------------------------------------- rakit + deduplikasi lintas kelas
seen, out_in, out_ood, dropped = {}, [], [], {"held": 0, "dup": 0, "kosong": 0}


def tambah(intent, teks, tujuan):
    teks = re.sub(r"\s+", " ", str(teks)).strip()
    n = norm(teks)
    if not n:
        dropped["kosong"] += 1; return
    if n in held:
        dropped["held"] += 1; return
    if n in seen:
        dropped["dup"] += 1
        if seen[n] != intent:
            print(f"  ! konflik kelas dibuang: '{teks}' ({seen[n]} vs {intent})")
        return
    seen[n] = intent
    tujuan.append(teks)


tmp_in = {i: [] for i in IN}
for intent, rows in cand.items():
    for t in rows:
        tambah(intent, t, tmp_in[intent])
tmp_ood = []
for t in ood:
    tambah("out_of_domain", t, tmp_ood)

# salah ketik tambahan (salinan acak dari kalimat yang sudah ada)
for intent, rows in tmp_in.items():
    for t in rng.sample(rows, int(len(rows) * TYPO_RATE_IN)):
        x = typo(t)
        if x:
            tambah(intent, x, rows)
for t in rng.sample(tmp_ood, int(len(tmp_ood) * TYPO_RATE_OOD)):
    x = typo(t)
    if x:
        tambah("out_of_domain", x, tmp_ood)

mk = lambda intent, teks, m, s="belum": {"teks_pertanyaan": teks, "intent": intent, "sumber_modul": m, "status_validasi": s}
train = [mk(i, t, modul[i]) for i, rows in tmp_in.items() for t in rows]
rng.shuffle(train)
oodrows = [mk("out_of_domain", t, "luar_domain") for t in tmp_ood]
rng.shuffle(oodrows)
pd.DataFrame(train).to_csv(DATA / "dataset_latih.csv", index=False)
pd.DataFrame(oodrows).to_csv(DATA / "ood_latih.csv", index=False)
mod_of = lambda i: modul.get(i, "luar_domain") if i != "out_of_domain" else "luar_domain"
val = pd.concat([val_old, pd.DataFrame([mk(i, t, mod_of(i)) for i, t in val_extra])], ignore_index=True)
val.to_csv(DATA / "validasi_threshold.csv", index=False)
pd.DataFrame([mk(i, t, mod_of(i)) for i, t in v3]).to_csv(DATA / "uji_akhir_v3.csv", index=False)

print("latih per intent:", {i: len(r) for i, r in tmp_in.items()}, "| total", len(train))
print("ood_latih:", len(oodrows), "| validasi:", len(val), "| uji_v3:", len(v3), "| dibuang:", dropped)
