# Model chatbot intent (TF-IDF + SVM)

Mengikuti Bab 3.2 proposal: prapemrosesan (case folding, tokenisasi, koreksi typo Levenshtein maks. 2 dengan
kosakata data latih, stopword, stemming Sastrawi) -> TF-IDF (n-gram 1-2) -> SVM linear (C=1.0, probability=True)
-> Stratified 5-Fold -> validasi threshold -> uji akhir.

Pertanyaan di luar domain ditolak bila confidence di bawah threshold yang dipilih dari data validasi. Ini adalah
`--profil proposal`, bawaan `train.py`. Hasilnya ada di `results/`.

Metode pembanding (sebelumnya dipakai) dijalankan dengan `python train.py --profil pengembangan --out-dir <folder lain>`:
koreksi typo lebih ketat, kelas `out_of_domain` + gerbang kemiripan, dan Stratified Group 5-Fold. Hasilnya ada di
`results_pembanding/`. Pada `uji_akhir_v4.csv` (scikit-learn 1.10.0):

| | Proposal (dipakai) | Pembanding |
|---|---|---|
| Pertanyaan di luar domain yang ditolak | 55,0% | 87,5% |
| Pertanyaan dalam domain yang diterima | 88,5% | 97,0% |
| Akurasi keseluruhan | 78,5% | 88,3% |

Data uji v1 sampai v4 sudah pernah dilihat. **Uji akhir memakai `uji_akhir_v5.csv`** (100 pertanyaan dalam domain, 100 di
luar domain), dijalankan satu kali dengan `uji_akhir_v5.py`: akurasi 70,0%, dalam domain diterima 86,0%, luar domain ditolak
55,0%. Rincian ada di `results_uji_v5/`. Jangan menyetel model berdasarkan data ini.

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

### Tata letak data saat ini (dataset referensi)

`dataset_latih.csv`, `validasi_threshold.csv`, dan `uji_akhir_v3.csv` disusun ulang oleh `tools/susun_data_eksperimen.py`:

- Intent pengetahuan (`cara_memilih_bibit`, `panduan_perawatan`, `panduan_umum_penyakit`, `identifikasi_gejala`) berasal dari
  `dataset_referensi_lengkap.csv` (736 pertanyaan dari tujuh referensi: A-D buku/pedoman Kementan 2021, E jurnal Agrovigor 2020, F SOP benih durian 2022, H SPO Ditjen Hortikultura 2002, termasuk 27 pertanyaan `peran=tambahan_latih` yang hanya masuk data latih; kolom `sumber_data` = `referensi_A`..`referensi_H`).
- Enam intent API berasal dari pertanyaan buatan yang dicocokkan tim dengan fitur modul (`sumber_data` = `fitur_modul`); OOD `ood_buatan`.
- Pertanyaan referensi dikelompokkan per topik (`kelompok`); topik yang pertanyaannya saling mirip digabung, lalu **satu kelompok
  hanya masuk satu bagian** (latih, validasi, atau uji, sekitar 60/20/20 per intent, seed 42), sehingga uji berisi topik yang belum dilihat model.
- `train.py --profil pengembangan` memakai Stratified **Group** 5-Fold bila kolom `kelompok` terisi; profil proposal memakai Stratified 5-Fold biasa (pertanyaan satu topik tidak terpisah antar lipatan).
- `split_referensi.csv` dan `split_laporan.json` mencatat pembagiannya. Data lama diarsipkan di `data/arsip_dataset_lama/`, hasil lama di `arsip_eksperimen_lama/`
  (angka lama milik model lama, jangan dipakai untuk model baru).
- `uji_akhir.csv` (v1) dan `uji_akhir_v2.csv` sudah pernah dilihat selama pengembangan; angka utama adalah `uji_akhir_v3.csv`.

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

- Koreksi typo profil proposal adalah konfigurasi F di `eval_typo.py`. Profil pengembangan (konfigurasi D): hanya menyentuh kata yang tidak ada di kamus Sastrawi, huruf
  pertama harus sama, tidak boleh "dikoreksi" menjadi stopword, dan transposisi huruf dihitung 1 langkah
  (Damerau). Kosakata rujukan dibangun dari data latih saja (tanpa kebocoran ke fold validasi). Keterbatasan:
  typo pada huruf pertama tidak dipulihkan; kata tak dikenal yang bukan typo (nama/istilah asing) masih bisa
  salah dikoreksi. Evaluasinya memakai typo BUATAN, bukan typo pengguna nyata.
- Ambang penolakan OOD dipilih dari **validasi**, bukan dari data uji. Pada profil pengembangan, varian terbaik dipilih otomatis dari F1
  in-vs-OOD pada validasi (`--ood-method` untuk memaksa varian tertentu).
- Varian yang memakai kelas `out_of_domain` hanya sebaik contoh OOD yang dilatihkan. Bila contoh OOD latih dan
  uji ditulis oleh orang/gaya yang sama, hasilnya cenderung terlalu optimistis; sumbernya harus dijelaskan.
- Dua skenario uji dilaporkan terpisah: (A) klasifikasi intent murni pada pertanyaan in-domain, dan
  (B) end-to-end 11 kelas dengan threshold (pertanyaan di luar domain harus ditolak).
- `SVC(probability=True)` ditandai deprecated mulai scikit-learn 1.9 (dihapus di 1.11); karena Bab 3
  memakai Platt scaling, versi dikunci `<1.11` di `requirements.txt`.

## Grafik hasil untuk Bab 4 (Google Colab)

`Colab_Grafik_Hasil_Chatbot.ipynb` menjalankan ulang `train.py`, `ood_experiments.py`, dan `eval_typo.py`, lalu menggambar Gambar 4.3 sampai 4.8 langsung dari berkas hasil (`results/*.csv`). Buka di Google Colab dan pilih *Runtime > Run all*; jika repositori privat, sel kedua meminta unggahan zip folder `chatbot/ml`. Sel terakhir membandingkan angka notebook dengan angka laporan. Uji lokal (scikit-learn 1.9.1) menghasilkan berkas hasil yang identik byte demi byte dengan folder `results/`.
