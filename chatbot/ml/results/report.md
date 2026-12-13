# Ringkasan hasil pelatihan

Dibuat: 2026-12-13T22:08:08 | scikit-learn 1.9.1 | sumber stopword: file
Data: latih 1602, validasi 309, uji_v1 100, ood_latih 1074, uji_v2 100, uji_v3 266; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent; metode: Group (per kelompok topik))
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1281 | 321 | 0.9408 | 0.9454 | 0.9167 | 0.9247 |
| 2 | 1281 | 321 | 0.9377 | 0.9494 | 0.8880 | 0.9072 |
| 3 | 1282 | 320 | 0.8875 | 0.8623 | 0.8335 | 0.8403 |
| 4 | 1282 | 320 | 0.9187 | 0.9165 | 0.8688 | 0.8761 |
| 5 | 1282 | 320 | 0.9344 | 0.9422 | 0.8915 | 0.9089 |
| Rata-rata |  |  | 0.9238 | 0.9231 | 0.8797 | 0.8914 |

Rata-rata ± std: accuracy 0.9238 ± 0.0220; F1 macro 0.8914 ± 0.0336

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.0449 | 0.4621 |  |
| 0.3500 | 0.9955 | 0.2472 | 0.6292 |  |
| 0.4000 | 0.9909 | 0.2697 | 0.6421 |  |
| 0.4500 | 0.9773 | 0.2921 | 0.6484 |  |
| 0.5000 | 0.9636 | 0.3146 | 0.6540 |  |
| 0.5500 | 0.9500 | 0.3596 | 0.6725 |  |
| 0.6000 | 0.9364 | 0.3820 | 0.6764 |  |
| 0.6500 | 0.8955 | 0.4270 | 0.6743 |  |
| 0.7000 | 0.8773 | 0.4607 | 0.6798 | ya |
| 0.7500 | 0.8591 | 0.4831 | 0.6792 |  |
| 0.8000 | 0.8364 | 0.5056 | 0.6754 |  |
| 0.8500 | 0.8045 | 0.5393 | 0.6708 |  |
| 0.9000 | 0.7591 | 0.5955 | 0.6666 |  |
| 0.9500 | 0.6773 | 0.6742 | 0.6471 |  |

Threshold terpilih untuk V0: **0.70** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.7000 | - | 0.8773 | 0.4607 | 0.6798 | 0.7055 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.7000 | - | 0.9400 | 0.3400 | 0.6044 | 0.6200 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.7000 | - | 0.9200 | 0.3400 | 0.5960 | 0.6300 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.7000 | - | 0.9204 | 0.5250 | 0.7250 | 0.8271 |
| validasi | V1 prob. + kemiripan | 0.5500 | 0.30 | 0.8545 | 0.5056 | 0.6870 | 0.6828 |
| uji_v1 | V1 prob. + kemiripan | 0.5500 | 0.30 | 0.9800 | 0.4400 | 0.6872 | 0.6800 |
| uji_v2 | V1 prob. + kemiripan | 0.5500 | 0.30 | 0.8800 | 0.4000 | 0.6180 | 0.6400 |
| uji_v3 | V1 prob. + kemiripan | 0.5500 | 0.30 | 0.8186 | 0.5500 | 0.6448 | 0.7519 |
| validasi | V2 kelas OOD + prob. | 0.3000 | - | 0.9909 | 0.9438 | 0.9721 | 0.8738 |
| uji_v1 | V2 kelas OOD + prob. | 0.3000 | - | 0.9600 | 0.9800 | 0.9700 | 0.9400 |
| uji_v2 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9400 | 0.9700 | 0.9400 |
| uji_v3 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9750 | 0.9926 | 0.9173 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9909 | 0.9551 | 0.9762 | 0.8770 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9600 | 0.9800 | 0.9700 | 0.9400 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9400 | 0.9700 | 0.9400 |
| uji_v3 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9750 | 0.9926 | 0.9173 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.30, tau_s = 0.15), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v3 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 0.9200 | 0.9458 | 0.9200 | 0.9139 |
| uji_v1 | B. End-to-end 11 kelas (varian V3) | 0.9400 | 0.9445 | 0.9073 | 0.9114 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 0.9200 | 0.9405 | 0.9200 | 0.9242 |
| uji_v2 | B. End-to-end 11 kelas (varian V3) | 0.9400 | 0.9061 | 0.9400 | 0.9193 |
| uji_v3 | A. Intent in-domain (tanpa penolakan) | 0.9027 | 0.9304 | 0.9109 | 0.9118 |
| uji_v3 | B. End-to-end 11 kelas (varian V3) | 0.9173 | 0.9233 | 0.9322 | 0.9233 |

In-domain vs out-of-domain pada uji_v3: penerimaan in-domain 1.0000, penolakan OOD 0.9750, F1 0.9926; akurasi intent pada pertanyaan yang diterima 0.9071.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan dan tidak pernah dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk `uji_v3`.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
