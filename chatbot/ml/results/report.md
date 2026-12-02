# Ringkasan hasil pelatihan

Dibuat: 2026-12-02T11:24:13 | scikit-learn 1.9.1 | sumber stopword: file
Data: latih 2117, validasi 219, uji_v1 100, ood_latih 1074, uji_v2 100, uji_v3 180; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent)
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1693 | 424 | 0.9458 | 0.9520 | 0.9479 | 0.9495 |
| 2 | 1693 | 424 | 0.9599 | 0.9605 | 0.9596 | 0.9598 |
| 3 | 1694 | 423 | 0.9504 | 0.9529 | 0.9527 | 0.9525 |
| 4 | 1694 | 423 | 0.9787 | 0.9798 | 0.9804 | 0.9798 |
| 5 | 1694 | 423 | 0.9480 | 0.9506 | 0.9486 | 0.9494 |
| Rata-rata |  |  | 0.9565 | 0.9592 | 0.9578 | 0.9582 |

Rata-rata ± std: accuracy 0.9565 ± 0.0135; F1 macro 0.9582 ± 0.0128

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.2472 | 0.5958 |  |
| 0.3500 | 1.0000 | 0.2921 | 0.6286 |  |
| 0.4000 | 1.0000 | 0.3034 | 0.6365 |  |
| 0.4500 | 1.0000 | 0.3371 | 0.6596 |  |
| 0.5000 | 1.0000 | 0.3596 | 0.6746 |  |
| 0.5500 | 0.9923 | 0.3708 | 0.6778 |  |
| 0.6000 | 0.9846 | 0.4157 | 0.7020 |  |
| 0.6500 | 0.9846 | 0.4270 | 0.7088 |  |
| 0.7000 | 0.9462 | 0.4382 | 0.6948 |  |
| 0.7500 | 0.9462 | 0.4607 | 0.7079 |  |
| 0.8000 | 0.9077 | 0.5056 | 0.7123 |  |
| 0.8500 | 0.9000 | 0.5393 | 0.7263 |  |
| 0.9000 | 0.8846 | 0.5618 | 0.7296 | ya |
| 0.9500 | 0.8000 | 0.6180 | 0.7116 |  |

Threshold terpilih untuk V0: **0.90** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8846 | 0.5618 | 0.7296 | 0.7534 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8400 | 0.4400 | 0.6250 | 0.6400 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8800 | 0.3200 | 0.5660 | 0.6000 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8571 | 0.5500 | 0.6999 | 0.7889 |
| validasi | V1 prob. + kemiripan | 0.5000 | 0.50 | 0.8769 | 0.7303 | 0.8077 | 0.8082 |
| uji_v1 | V1 prob. + kemiripan | 0.5000 | 0.50 | 0.8800 | 0.5800 | 0.7238 | 0.7300 |
| uji_v2 | V1 prob. + kemiripan | 0.5000 | 0.50 | 0.9200 | 0.5400 | 0.7199 | 0.7300 |
| uji_v3 | V1 prob. + kemiripan | 0.5000 | 0.50 | 0.8429 | 0.7000 | 0.7481 | 0.7944 |
| validasi | V2 kelas OOD + prob. | 0.3000 | - | 0.9846 | 0.9438 | 0.9667 | 0.9498 |
| uji_v1 | V2 kelas OOD + prob. | 0.3000 | - | 0.9800 | 0.9800 | 0.9800 | 0.9800 |
| uji_v2 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9200 | 0.9599 | 0.9600 |
| uji_v3 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 1.0000 | 1.0000 | 0.9833 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9846 | 0.9551 | 0.9715 | 0.9543 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9800 | 0.9800 | 0.9800 | 0.9800 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9200 | 0.9599 | 0.9600 |
| uji_v3 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 1.0000 | 1.0000 | 0.9833 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.30, tau_s = 0.15), dipilih otomatis dari F1 in-vs-OOD pada validasi.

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
