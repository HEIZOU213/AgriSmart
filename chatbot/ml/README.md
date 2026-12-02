# Model chatbot intent (TF-IDF + SVM)

Mengikuti Bab 3.2: prapemrosesan (case folding, normalisasi singkatan, koreksi typo Levenshtein,
stopword, stemming Sastrawi) -> TF-IDF (n-gram 1-2) -> SVM linear (C=1.0, probability=True)
-> Stratified 5-Fold -> validasi threshold -> uji akhir.

Penguatan di atas rancangan awal (perlu dicatat sebagai pengembangan di Bab 4, bukan Bab 3):
koreksi typo yang lebih ketat (`preprocessing.py`) dan penolakan pertanyaan di luar domain dengan
kelas `out_of_domain` + gerbang kemiripan (`ood.py`). Pembandingnya ikut dilaporkan.

## PENTING: status data

`data/*.csv` adalah **DRAF** yang ditulis sebagai titik awal (bukan data hasil kerja tim). Kolom
`status_validasi` berisi `belum` pada semua baris. Sebelum angka dipakai di skripsi: tim memeriksa, mengganti,
dan memvalidasi silang dataset (sesuai Bab 3), dan sumber data dijelaskan jujur di Bab 4.1.
Semua angka di `results/` saat ini **hanya hasil dari draf itu**.

## Menjalankan

```bash
python -m venv .venv && source .venv/bin/activate    # Windows: .venv\Scripts\activate
pip install -r requirements.txt
python -m nltk.downloader stopwords                  # opsional; tanpa ini dipakai stopwords_id.txt
python train.py --data-dir data --out-dir .
python predict.py "berapa harga durian musang king"

python eval_typo.py          # Bab 4.2: pemulihan typo buatan, salah koreksi, dampak ke intent
python ood_experiments.py    # Bab 4.5: perbandingan varian penolakan OOD (+ AUROC bebas ambang)
```

`train.py` otomatis memeriksa data: tidak boleh ada pertanyaan yang sama di data latih/validasi/uji,
dan intent di validasi/uji harus ada di data latih. Hasilnya deterministik (seed 42).

## Mengganti data dengan data final tim

Cukup timpa file di `data/` dengan kolom yang sama, lalu jalankan `train.py` lagi.

| File | Isi |
|---|---|
| `dataset_latih.csv` | data latih, hanya intent in-domain |
| `validasi_threshold.csv` | in-domain + baris `out_of_domain` (untuk memilih threshold) |
| `uji_akhir.csv` | in-domain + `out_of_domain`, **tidak boleh dipakai untuk menyetel apa pun** |
| `ood_latih.csv` | *(opsional)* contoh `out_of_domain` untuk melatih kelas ke-11; tanpanya hanya varian V0/V1 yang tersedia |
| `uji_akhir_v2.csv` | *(opsional)* uji kedua yang belum pernah dilihat; bila ada, jadi angka utama |

Isi `ood_latih.csv` dengan pertanyaan di luar domain yang **mirip** domain juga (tanaman lain, kebun lain, harga
komoditas lain), bukan hanya topik jauh seperti politik atau masakan. Itulah yang sulit ditolak.
Untuk data final, buat `uji_akhir` baru yang tidak pernah dipakai selama pengembangan.

Bila ingin memakai stopword NLTK: `python train.py --stopwords nltk`. Hasil bisa sedikit berbeda dari
`stopwords_id.txt`, jadi catat di Bab 4 mana yang dipakai (tercatat otomatis di `models/metadata.json`).

## Keluaran

`results/report.md` (ringkasan siap salin), `cv_per_fold.csv`, `cv_summary.csv`, `threshold_validasi.csv`,
`ood_perbandingan.csv`, `uji_ringkasan.csv`, `uji_in_vs_ood.csv`, `uji_v*_laporan_per_intent.csv`,
confusion matrix (`.csv` dan `.png`), `cv_salah_prediksi.csv`, `uji_v*_salah_prediksi.csv`.
Model: `models/chatbot_model.joblib` (pipeline + aturan penolakan OOD dalam satu objek),
`threshold.json`, `metadata.json` (versi library dan hash data).

Memakai model dari Flask:

```python
import joblib, ood, preprocessing          # kedua import wajib agar joblib bisa memuat kelasnya
model = joblib.load("models/chatbot_model.joblib")
r = model.predict_one("jadwal pemupukan minggu ini")
# r["fallback"] True -> jawab "di luar topik"; selain itu r["intent"] dipakai untuk memilih endpoint
```

## Catatan metodologi untuk Bab 4

- Koreksi typo (konfigurasi D di `eval_typo.py`): hanya menyentuh kata yang tidak ada di kamus Sastrawi, huruf
  pertama harus sama, tidak boleh "dikoreksi" menjadi stopword, dan transposisi huruf dihitung 1 langkah
  (Damerau). Kosakata rujukan dibangun dari data latih saja (tanpa kebocoran ke fold validasi). Keterbatasan:
  typo pada huruf pertama tidak dipulihkan; kata tak dikenal yang bukan typo (nama/istilah asing) masih bisa
  salah dikoreksi. Evaluasinya memakai typo BUATAN, bukan typo pengguna nyata.
- Ambang penolakan OOD dipilih dari **validasi**, bukan dari data uji. Varian terbaik dipilih otomatis dari F1
  in-vs-OOD pada validasi (`--ood-method` untuk memaksa varian tertentu).
- Varian yang memakai kelas `out_of_domain` hanya sebaik contoh OOD yang dilatihkan. Bila contoh OOD latih dan
  uji ditulis oleh orang/gaya yang sama, hasilnya cenderung terlalu optimistis; sumbernya harus dijelaskan.
- Dua skenario uji dilaporkan terpisah: (A) klasifikasi intent murni pada pertanyaan in-domain, dan
  (B) end-to-end 11 kelas dengan threshold (pertanyaan di luar domain harus ditolak).
- `SVC(probability=True)` ditandai deprecated mulai scikit-learn 1.9 (dihapus di 1.11); karena Bab 3
  memakai Platt scaling, versi dikunci `<1.11` di `requirements.txt`.
