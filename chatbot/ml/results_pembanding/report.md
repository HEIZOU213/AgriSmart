# Ringkasan hasil pelatihan

Dibuat: 2026-12-23T12:14:26 | scikit-learn 1.10.0 | sumber stopword: file
Data: latih 2407, validasi 309, uji_v1 100, ood_latih 1256, uji_v2 100, uji_v3 266, uji_v4 205; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent; metode: Group (per kelompok topik))
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1925 | 482 | 0.9170 | 0.9233 | 0.9131 | 0.9172 |
| 2 | 1924 | 483 | 0.8841 | 0.8997 | 0.8758 | 0.8832 |
| 3 | 1929 | 478 | 0.8912 | 0.8972 | 0.8849 | 0.8898 |
| 4 | 1925 | 482 | 0.9232 | 0.9265 | 0.9170 | 0.9203 |
| 5 | 1925 | 482 | 0.8755 | 0.8847 | 0.8676 | 0.8738 |
| Rata-rata |  |  | 0.8982 | 0.9063 | 0.8917 | 0.8969 |

Rata-rata ± std: accuracy 0.8982 ± 0.0209; F1 macro 0.8969 ± 0.0208

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.0674 | 0.4838 |  |
| 0.3500 | 1.0000 | 0.2135 | 0.6073 |  |
| 0.4000 | 1.0000 | 0.2809 | 0.6558 |  |
| 0.4500 | 1.0000 | 0.2921 | 0.6635 |  |
| 0.5000 | 0.9909 | 0.3371 | 0.6866 |  |
| 0.5500 | 0.9727 | 0.3483 | 0.6810 |  |
| 0.6000 | 0.9545 | 0.3933 | 0.6951 |  |
| 0.6500 | 0.9455 | 0.4045 | 0.6952 |  |
| 0.7000 | 0.9182 | 0.4382 | 0.6951 |  |
| 0.7500 | 0.9045 | 0.4719 | 0.7034 |  |
| 0.8000 | 0.8955 | 0.4944 | 0.7085 |  |
| 0.8500 | 0.8682 | 0.5169 | 0.7012 |  |
| 0.9000 | 0.8500 | 0.5843 | 0.7200 | ya |
| 0.9500 | 0.7727 | 0.6404 | 0.6937 |  |

Threshold terpilih untuk V0: **0.90** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8500 | 0.5843 | 0.7200 | 0.7411 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.9600 | 0.5200 | 0.7268 | 0.7200 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8600 | 0.4400 | 0.6339 | 0.6500 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8628 | 0.6500 | 0.7163 | 0.8008 |
| uji_v4 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8364 | 0.5500 | 0.6771 | 0.7512 |
| validasi | V1 prob. + kemiripan | 0.9000 | 0.00 | 0.8500 | 0.5843 | 0.7200 | 0.7411 |
| uji_v1 | V1 prob. + kemiripan | 0.9000 | 0.00 | 0.9600 | 0.5200 | 0.7268 | 0.7200 |
| uji_v2 | V1 prob. + kemiripan | 0.9000 | 0.00 | 0.8600 | 0.4400 | 0.6339 | 0.6500 |
| uji_v3 | V1 prob. + kemiripan | 0.9000 | 0.00 | 0.8628 | 0.6500 | 0.7163 | 0.8008 |
| uji_v4 | V1 prob. + kemiripan | 0.9000 | 0.00 | 0.8364 | 0.5500 | 0.6771 | 0.7512 |
| validasi | V2 kelas OOD + prob. | 0.3000 | - | 0.9864 | 0.9663 | 0.9763 | 0.9094 |
| uji_v1 | V2 kelas OOD + prob. | 0.3000 | - | 0.9600 | 1.0000 | 0.9800 | 0.9600 |
| uji_v2 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 1.0000 | 1.0000 | 0.9800 |
| uji_v3 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 1.0000 | 1.0000 | 0.9586 |
| uji_v4 | V2 kelas OOD + prob. | 0.3000 | - | 0.9697 | 0.8750 | 0.9223 | 0.8829 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9864 | 0.9775 | 0.9803 | 0.9126 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9600 | 1.0000 | 0.9800 | 0.9600 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 1.0000 | 1.0000 | 0.9800 |
| uji_v3 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 1.0000 | 1.0000 | 0.9586 |
| uji_v4 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9697 | 0.8750 | 0.9223 | 0.8829 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.30, tau_s = 0.15), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v4 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 0.9600 | 0.9667 | 0.9600 | 0.9596 |
| uji_v1 | B. End-to-end 11 kelas (varian V3) | 0.9600 | 0.9662 | 0.9273 | 0.9362 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 0.9600 | 0.9714 | 0.9600 | 0.9611 |
| uji_v2 | B. End-to-end 11 kelas (varian V3) | 0.9800 | 0.9667 | 0.9636 | 0.9635 |
| uji_v3 | A. Intent in-domain (tanpa penolakan) | 0.9336 | 0.9616 | 0.9435 | 0.9516 |
| uji_v3 | B. End-to-end 11 kelas (varian V3) | 0.9586 | 0.9709 | 0.9644 | 0.9674 |
| uji_v4 | A. Intent in-domain (tanpa penolakan) | 0.9152 | 0.9176 | 0.9407 | 0.9253 |
| uji_v4 | B. End-to-end 11 kelas (varian V3) | 0.8829 | 0.8877 | 0.9062 | 0.8941 |

In-domain vs out-of-domain pada uji_v4: penerimaan in-domain 0.9697, penolakan OOD 0.8750, F1 0.9223; akurasi intent pada pertanyaan yang diterima 0.9125.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan tetapi satu kegagalannya mendorong penambahan data latih; `uji_v4` ditulis dan dibekukan sebelum pelatihan ulang dan tidak dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk `uji_v3`.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
