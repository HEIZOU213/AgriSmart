# Ringkasan hasil pelatihan

Dibuat: 2026-12-14T11:33:20 | scikit-learn 1.9.1 | sumber stopword: file
Data: latih 1690, validasi 309, uji_v1 100, ood_latih 1074, uji_v2 100, uji_v3 266, uji_v4 205; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent; metode: Group (per kelompok topik))
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1352 | 338 | 0.8994 | 0.9056 | 0.8823 | 0.8903 |
| 2 | 1352 | 338 | 0.9024 | 0.9088 | 0.8871 | 0.8899 |
| 3 | 1353 | 337 | 0.9466 | 0.9522 | 0.9347 | 0.9410 |
| 4 | 1351 | 339 | 0.9027 | 0.9209 | 0.8876 | 0.9003 |
| 5 | 1352 | 338 | 0.8964 | 0.8866 | 0.8718 | 0.8745 |
| Rata-rata |  |  | 0.9095 | 0.9148 | 0.8927 | 0.8992 |

Rata-rata ± std: accuracy 0.9095 ± 0.0209; F1 macro 0.8992 ± 0.0251

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.0674 | 0.4838 |  |
| 0.3500 | 1.0000 | 0.0787 | 0.4944 |  |
| 0.4000 | 0.9955 | 0.2809 | 0.6528 |  |
| 0.4500 | 0.9773 | 0.3034 | 0.6557 |  |
| 0.5000 | 0.9545 | 0.3146 | 0.6482 |  |
| 0.5500 | 0.9455 | 0.3483 | 0.6628 |  |
| 0.6000 | 0.9409 | 0.3708 | 0.6730 |  |
| 0.6500 | 0.9227 | 0.4157 | 0.6861 |  |
| 0.7000 | 0.8864 | 0.4607 | 0.6857 |  |
| 0.7500 | 0.8682 | 0.4831 | 0.6850 |  |
| 0.8000 | 0.8636 | 0.5056 | 0.6929 | ya |
| 0.8500 | 0.8409 | 0.5281 | 0.6887 |  |
| 0.9000 | 0.7727 | 0.5955 | 0.6751 |  |
| 0.9500 | 0.6955 | 0.6742 | 0.6584 |  |

Threshold terpilih untuk V0: **0.80** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8636 | 0.5056 | 0.6929 | 0.7120 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.9000 | 0.4800 | 0.6757 | 0.6800 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.9200 | 0.3800 | 0.6225 | 0.6500 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8673 | 0.6250 | 0.7117 | 0.8083 |
| uji_v4 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8424 | 0.5000 | 0.6616 | 0.7268 |
| validasi | V1 prob. + kemiripan | 0.8000 | 0.00 | 0.8636 | 0.5056 | 0.6929 | 0.7120 |
| uji_v1 | V1 prob. + kemiripan | 0.8000 | 0.00 | 0.9000 | 0.4800 | 0.6757 | 0.6800 |
| uji_v2 | V1 prob. + kemiripan | 0.8000 | 0.00 | 0.9200 | 0.3800 | 0.6225 | 0.6500 |
| uji_v3 | V1 prob. + kemiripan | 0.8000 | 0.00 | 0.8673 | 0.6250 | 0.7117 | 0.8083 |
| uji_v4 | V1 prob. + kemiripan | 0.8000 | 0.00 | 0.8424 | 0.5000 | 0.6616 | 0.7268 |
| validasi | V2 kelas OOD + prob. | 0.3000 | - | 0.9909 | 0.9438 | 0.9721 | 0.8803 |
| uji_v1 | V2 kelas OOD + prob. | 0.3000 | - | 0.9600 | 0.9800 | 0.9700 | 0.9400 |
| uji_v2 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9600 | 0.9800 | 0.9600 |
| uji_v3 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9750 | 0.9926 | 0.9361 |
| uji_v4 | V2 kelas OOD + prob. | 0.3000 | - | 0.9758 | 0.9250 | 0.9462 | 0.8780 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9909 | 0.9551 | 0.9762 | 0.8835 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9600 | 0.9800 | 0.9700 | 0.9400 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9600 | 0.9800 | 0.9600 |
| uji_v3 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9750 | 0.9926 | 0.9361 |
| uji_v4 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9758 | 0.9250 | 0.9462 | 0.8780 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.30, tau_s = 0.15), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v4 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 0.9400 | 0.9548 | 0.9400 | 0.9381 |
| uji_v1 | B. End-to-end 11 kelas (varian V3) | 0.9400 | 0.9445 | 0.9073 | 0.9114 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 0.9400 | 0.9500 | 0.9400 | 0.9414 |
| uji_v2 | B. End-to-end 11 kelas (varian V3) | 0.9600 | 0.9364 | 0.9600 | 0.9451 |
| uji_v3 | A. Intent in-domain (tanpa penolakan) | 0.9292 | 0.9526 | 0.9384 | 0.9433 |
| uji_v3 | B. End-to-end 11 kelas (varian V3) | 0.9361 | 0.9446 | 0.9470 | 0.9434 |
| uji_v4 | A. Intent in-domain (tanpa penolakan) | 0.8788 | 0.8791 | 0.9113 | 0.8862 |
| uji_v4 | B. End-to-end 11 kelas (varian V3) | 0.8780 | 0.8794 | 0.9114 | 0.8885 |

In-domain vs out-of-domain pada uji_v4: penerimaan in-domain 0.9758, penolakan OOD 0.9250, F1 0.9462; akurasi intent pada pertanyaan yang diterima 0.8882.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan tetapi satu kegagalannya mendorong penambahan data latih; `uji_v4` ditulis dan dibekukan sebelum pelatihan ulang dan tidak dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk `uji_v3`.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
