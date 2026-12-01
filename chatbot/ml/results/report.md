# Ringkasan hasil pelatihan

Dibuat: 2026-12-01T09:13:56 | scikit-learn 1.9.1 | sumber stopword: file
Data: latih 320, validasi 100, uji_v1 100, ood_latih 102, uji_v2 100; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent)
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 256 | 64 | 0.8281 | 0.8387 | 0.8333 | 0.8285 |
| 2 | 256 | 64 | 0.9375 | 0.9500 | 0.9333 | 0.9300 |
| 3 | 256 | 64 | 0.8906 | 0.9074 | 0.8833 | 0.8845 |
| 4 | 256 | 64 | 0.9219 | 0.9294 | 0.9208 | 0.9200 |
| 5 | 256 | 64 | 0.8438 | 0.8472 | 0.8333 | 0.8283 |
| Rata-rata |  |  | 0.8844 | 0.8945 | 0.8808 | 0.8783 |

Rata-rata ± std: accuracy 0.8844 ± 0.0476; F1 macro 0.8783 ± 0.0486

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.1800 | 0.5072 |  |
| 0.3500 | 1.0000 | 0.2200 | 0.5400 |  |
| 0.4000 | 1.0000 | 0.2400 | 0.5559 |  |
| 0.4500 | 1.0000 | 0.2400 | 0.5559 |  |
| 0.5000 | 0.9800 | 0.3600 | 0.6349 |  |
| 0.5500 | 0.9800 | 0.3800 | 0.6484 |  |
| 0.6000 | 0.9800 | 0.4200 | 0.6745 |  |
| 0.6500 | 0.9600 | 0.4400 | 0.6782 |  |
| 0.7000 | 0.9600 | 0.4400 | 0.6782 |  |
| 0.7500 | 0.9600 | 0.4600 | 0.6907 |  |
| 0.8000 | 0.9000 | 0.5000 | 0.6875 |  |
| 0.8500 | 0.8800 | 0.5600 | 0.7126 |  |
| 0.9000 | 0.8000 | 0.6600 | 0.7287 | ya |
| 0.9500 | 0.6200 | 0.7000 | 0.6595 |  |

Threshold terpilih untuk V0: **0.90** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.8000 | 0.6600 | 0.7287 | 0.7300 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.7400 | 0.6800 | 0.7097 | 0.7100 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.9000 | - | 0.7800 | 0.6000 | 0.6875 | 0.6900 |
| validasi | V1 prob. + kemiripan | 0.9000 | 0.45 | 0.7200 | 0.7800 | 0.7498 | 0.7500 |
| uji_v1 | V1 prob. + kemiripan | 0.9000 | 0.45 | 0.6600 | 0.8200 | 0.7383 | 0.7400 |
| uji_v2 | V1 prob. + kemiripan | 0.9000 | 0.45 | 0.6000 | 0.7400 | 0.6684 | 0.6700 |
| validasi | V2 kelas OOD + prob. | 0.6500 | - | 0.9800 | 0.7400 | 0.8580 | 0.8400 |
| uji_v1 | V2 kelas OOD + prob. | 0.6500 | - | 0.9200 | 0.8000 | 0.8595 | 0.8600 |
| uji_v2 | V2 kelas OOD + prob. | 0.6500 | - | 0.9400 | 0.6800 | 0.8067 | 0.8100 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.6500 | 0.35 | 0.9400 | 0.8200 | 0.8796 | 0.8700 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.6500 | 0.35 | 0.9000 | 0.8600 | 0.8800 | 0.8800 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.6500 | 0.35 | 0.8600 | 0.7800 | 0.8197 | 0.8200 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.65, tau_s = 0.35), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v2 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 1.0000 | 1.0000 | 1.0000 | 1.0000 |
| uji_v1 | B. End-to-end 11 kelas (varian V3) | 0.8800 | 0.8941 | 0.8964 | 0.8835 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 0.9800 | 0.9833 | 0.9800 | 0.9798 |
| uji_v2 | B. End-to-end 11 kelas (varian V3) | 0.8200 | 0.8253 | 0.8527 | 0.8313 |

In-domain vs out-of-domain pada uji_v2: penerimaan in-domain 0.8600, penolakan OOD 0.7800, F1 0.8197; akurasi intent pada pertanyaan yang diterima 1.0000.

Catatan: `uji_v1` sudah pernah dilihat saat pengembangan; `uji_v2` belum.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
