# Ringkasan hasil pelatihan

Dibuat: 2026-12-23T12:21:07 | scikit-learn 1.10.0 | sumber stopword: file
Data: latih 2407, validasi 309, uji_v1 100, ood_latih 1256, uji_v2 100, uji_v3 266, uji_v4 205; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent; metode: biasa)
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1925 | 482 | 0.9564 | 0.9569 | 0.9537 | 0.9548 |
| 2 | 1925 | 482 | 0.9336 | 0.9439 | 0.9327 | 0.9372 |
| 3 | 1926 | 481 | 0.9356 | 0.9408 | 0.9334 | 0.9360 |
| 4 | 1926 | 481 | 0.9563 | 0.9572 | 0.9569 | 0.9567 |
| 5 | 1926 | 481 | 0.9522 | 0.9582 | 0.9479 | 0.9523 |
| Rata-rata |  |  | 0.9468 | 0.9514 | 0.9449 | 0.9474 |

Rata-rata ± std: accuracy 0.9468 ± 0.0113; F1 macro 0.9474 ± 0.0100

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.0337 | 0.4509 |  |
| 0.3500 | 1.0000 | 0.1461 | 0.5538 |  |
| 0.4000 | 1.0000 | 0.1798 | 0.5812 |  |
| 0.4500 | 0.9955 | 0.2472 | 0.6292 |  |
| 0.5000 | 0.9773 | 0.2921 | 0.6484 |  |
| 0.5500 | 0.9545 | 0.3146 | 0.6482 |  |
| 0.6000 | 0.9455 | 0.4045 | 0.6952 |  |
| 0.6500 | 0.9182 | 0.4382 | 0.6951 |  |
| 0.7000 | 0.9045 | 0.4494 | 0.6919 |  |
| 0.7500 | 0.8955 | 0.4831 | 0.7029 |  |
| 0.8000 | 0.8727 | 0.5281 | 0.7095 | ya |
| 0.8500 | 0.8545 | 0.5393 | 0.7027 |  |
| 0.9000 | 0.8182 | 0.5955 | 0.7041 |  |
| 0.9500 | 0.7500 | 0.6404 | 0.6793 |  |

Threshold terpilih untuk V0: **0.80** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8727 | 0.5281 | 0.7095 | 0.7346 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.9400 | 0.4400 | 0.6693 | 0.6700 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.9000 | 0.4000 | 0.6267 | 0.6500 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8761 | 0.5000 | 0.6732 | 0.7895 |
| uji_v4 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8848 | 0.5500 | 0.7154 | 0.7854 |

Varian dipakai: **V0 prob. saja (rancangan Bab 3)** (tau_p = 0.80, tau_s = 0.00), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v4 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 0.9600 | 0.9667 | 0.9600 | 0.9596 |
| uji_v1 | B. End-to-end 11 kelas (varian V0) | 0.6700 | 0.7342 | 0.8582 | 0.7413 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 0.9600 | 0.9633 | 0.9600 | 0.9598 |
| uji_v2 | B. End-to-end 11 kelas (varian V0) | 0.6500 | 0.6609 | 0.8545 | 0.7219 |
| uji_v3 | A. Intent in-domain (tanpa penolakan) | 0.9336 | 0.9535 | 0.9435 | 0.9479 |
| uji_v3 | B. End-to-end 11 kelas (varian V0) | 0.7895 | 0.8498 | 0.8311 | 0.8344 |
| uji_v4 | A. Intent in-domain (tanpa penolakan) | 0.9212 | 0.9181 | 0.9447 | 0.9281 |
| uji_v4 | B. End-to-end 11 kelas (varian V0) | 0.7854 | 0.8470 | 0.8488 | 0.8461 |

In-domain vs out-of-domain pada uji_v4: penerimaan in-domain 0.8848, penolakan OOD 0.5500, F1 0.7154; akurasi intent pada pertanyaan yang diterima 0.9521.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan tetapi satu kegagalannya mendorong penambahan data latih; `uji_v4` ditulis dan dibekukan sebelum pelatihan ulang dan tidak dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk data uji.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
