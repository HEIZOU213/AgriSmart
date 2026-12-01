# Ringkasan hasil pelatihan

Dibuat: 2026-12-02T06:02:01 | scikit-learn 1.9.1 | sumber stopword: file
Data: latih 2099, validasi 219, uji_v1 100, ood_latih 1075, uji_v2 100, uji_v3 180; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent)
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1679 | 420 | 0.9476 | 0.9499 | 0.9499 | 0.9494 |
| 2 | 1679 | 420 | 0.9476 | 0.9558 | 0.9467 | 0.9500 |
| 3 | 1679 | 420 | 0.9714 | 0.9713 | 0.9732 | 0.9718 |
| 4 | 1679 | 420 | 0.9571 | 0.9611 | 0.9581 | 0.9592 |
| 5 | 1680 | 419 | 0.9475 | 0.9518 | 0.9518 | 0.9513 |
| Rata-rata |  |  | 0.9543 | 0.9580 | 0.9560 | 0.9564 |

Rata-rata ± std: accuracy 0.9543 ± 0.0105; F1 macro 0.9564 ± 0.0095

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.2472 | 0.5958 |  |
| 0.3500 | 1.0000 | 0.2809 | 0.6205 |  |
| 0.4000 | 1.0000 | 0.3146 | 0.6443 |  |
| 0.4500 | 1.0000 | 0.3596 | 0.6746 |  |
| 0.5000 | 1.0000 | 0.3596 | 0.6746 |  |
| 0.5500 | 1.0000 | 0.3820 | 0.6891 |  |
| 0.6000 | 0.9769 | 0.4157 | 0.6978 |  |
| 0.6500 | 0.9538 | 0.4382 | 0.6989 |  |
| 0.7000 | 0.9462 | 0.4607 | 0.7079 |  |
| 0.7500 | 0.9308 | 0.4719 | 0.7060 |  |
| 0.8000 | 0.9000 | 0.5056 | 0.7082 |  |
| 0.8500 | 0.9000 | 0.5281 | 0.7203 |  |
| 0.9000 | 0.8692 | 0.5730 | 0.7270 | ya |
| 0.9500 | 0.7769 | 0.6180 | 0.6991 |  |

Threshold terpilih untuk V0: **0.90** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8692 | 0.5730 | 0.7270 | 0.7489 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8600 | 0.4400 | 0.6339 | 0.6500 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8800 | 0.3200 | 0.5660 | 0.6000 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8571 | 0.5500 | 0.6999 | 0.7889 |
| validasi | V1 prob. + kemiripan | 0.4500 | 0.50 | 0.8769 | 0.7303 | 0.8077 | 0.8082 |
| uji_v1 | V1 prob. + kemiripan | 0.4500 | 0.50 | 0.8800 | 0.5800 | 0.7238 | 0.7300 |
| uji_v2 | V1 prob. + kemiripan | 0.4500 | 0.50 | 0.9200 | 0.5400 | 0.7199 | 0.7300 |
| uji_v3 | V1 prob. + kemiripan | 0.4500 | 0.50 | 0.8500 | 0.7000 | 0.7537 | 0.8000 |
| validasi | V2 kelas OOD + prob. | 0.4500 | - | 0.9846 | 0.9663 | 0.9763 | 0.9589 |
| uji_v1 | V2 kelas OOD + prob. | 0.4500 | - | 0.9800 | 0.9800 | 0.9800 | 0.9800 |
| uji_v2 | V2 kelas OOD + prob. | 0.4500 | - | 1.0000 | 0.9200 | 0.9599 | 0.9600 |
| uji_v3 | V2 kelas OOD + prob. | 0.4500 | - | 1.0000 | 1.0000 | 1.0000 | 0.9833 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.4500 | 0.15 | 0.9846 | 0.9775 | 0.9811 | 0.9635 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.4500 | 0.15 | 0.9800 | 0.9800 | 0.9800 | 0.9800 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.4500 | 0.15 | 1.0000 | 0.9200 | 0.9599 | 0.9600 |
| uji_v3 | V3 kelas OOD + prob. + kemiripan | 0.4500 | 0.15 | 1.0000 | 1.0000 | 1.0000 | 0.9833 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.45, tau_s = 0.15), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v3 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 1.0000 | 1.0000 | 1.0000 | 1.0000 |
| uji_v1 | B. End-to-end 11 kelas (varian V3) | 0.9800 | 0.9830 | 0.9800 | 0.9798 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 1.0000 | 1.0000 | 1.0000 | 1.0000 |
| uji_v2 | B. End-to-end 11 kelas (varian V3) | 0.9600 | 0.9394 | 0.9927 | 0.9632 |
| uji_v3 | A. Intent in-domain (tanpa penolakan) | 0.9786 | 0.9795 | 0.9786 | 0.9786 |
| uji_v3 | B. End-to-end 11 kelas (varian V3) | 0.9833 | 0.9814 | 0.9805 | 0.9805 |

In-domain vs out-of-domain pada uji_v3: penerimaan in-domain 1.0000, penolakan OOD 1.0000, F1 1.0000; akurasi intent pada pertanyaan yang diterima 0.9786.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan dan tidak pernah dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk `uji_v3`.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
