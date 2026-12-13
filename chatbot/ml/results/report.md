# Ringkasan hasil pelatihan

Dibuat: 2026-12-13T12:04:04 | scikit-learn 1.9.1 | sumber stopword: file
Data: latih 1575, validasi 309, uji_v1 100, ood_latih 1074, uji_v2 100, uji_v3 266; 10 intent.
PERINGATAN: bila data masih draf buatan AI, angka di sini bukan hasil untuk skripsi. Jalankan ulang dengan data tim.

## 1. Stratified 5-Fold Cross-Validation (data latih, 10 intent; metode: Group (per kelompok topik))
| fold | n_latih | n_validasi | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|---|
| 1 | 1260 | 315 | 0.9460 | 0.9559 | 0.9174 | 0.9290 |
| 2 | 1260 | 315 | 0.9238 | 0.9414 | 0.8606 | 0.8696 |
| 3 | 1260 | 315 | 0.9460 | 0.9533 | 0.9218 | 0.9339 |
| 4 | 1260 | 315 | 0.9111 | 0.8799 | 0.8491 | 0.8594 |
| 5 | 1260 | 315 | 0.9302 | 0.9411 | 0.8742 | 0.8951 |
| Rata-rata |  |  | 0.9314 | 0.9343 | 0.8846 | 0.8974 |

Rata-rata ± std: accuracy 0.9314 ± 0.0150; F1 macro 0.8974 ± 0.0337

## 2. Validasi threshold (rancangan awal Bab 3: probabilitas saja)
| threshold | penerimaan_in_domain | penolakan_ood | f1_macro | dipilih |
|---|---|---|---|---|
| 0.3000 | 1.0000 | 0.0562 | 0.4730 |  |
| 0.3500 | 0.9955 | 0.2584 | 0.6372 |  |
| 0.4000 | 0.9864 | 0.2697 | 0.6392 |  |
| 0.4500 | 0.9773 | 0.2921 | 0.6484 |  |
| 0.5000 | 0.9636 | 0.3034 | 0.6469 |  |
| 0.5500 | 0.9455 | 0.3371 | 0.6561 |  |
| 0.6000 | 0.9273 | 0.3596 | 0.6577 |  |
| 0.6500 | 0.8909 | 0.4045 | 0.6595 |  |
| 0.7000 | 0.8773 | 0.4607 | 0.6798 |  |
| 0.7500 | 0.8545 | 0.4831 | 0.6763 |  |
| 0.8000 | 0.8455 | 0.5056 | 0.6812 | ya |
| 0.8500 | 0.8045 | 0.5281 | 0.6658 |  |
| 0.9000 | 0.7545 | 0.6067 | 0.6684 |  |
| 0.9500 | 0.6818 | 0.6742 | 0.6499 |  |

Threshold terpilih untuk V0: **0.80** (nilai awal rancangan 0.60).

## 3. Perbandingan cara menolak pertanyaan di luar domain
Ambang tiap varian dipilih HANYA dari baris `validasi`; baris uji hanya untuk pelaporan.
| data | varian | tau_p | tau_s | terima_in | tolak_ood | f1_in_vs_ood | akurasi_11kelas |
|---|---|---|---|---|---|---|---|
| validasi | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8455 | 0.5056 | 0.6812 | 0.7152 |
| uji_v1 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.9000 | 0.4000 | 0.6267 | 0.6300 |
| uji_v2 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8800 | 0.3800 | 0.6053 | 0.6300 |
| uji_v3 | V0 prob. saja (rancangan Bab 3) | 0.8000 | - | 0.8363 | 0.5750 | 0.6675 | 0.7707 |
| validasi | V1 prob. + kemiripan | 0.8000 | 0.25 | 0.8273 | 0.5393 | 0.6851 | 0.7120 |
| uji_v1 | V1 prob. + kemiripan | 0.8000 | 0.25 | 0.8800 | 0.4600 | 0.6548 | 0.6500 |
| uji_v2 | V1 prob. + kemiripan | 0.8000 | 0.25 | 0.8600 | 0.4000 | 0.6093 | 0.6300 |
| uji_v3 | V1 prob. + kemiripan | 0.8000 | 0.25 | 0.8230 | 0.6000 | 0.6653 | 0.7707 |
| validasi | V2 kelas OOD + prob. | 0.3000 | - | 0.9909 | 0.9326 | 0.9680 | 0.8738 |
| uji_v1 | V2 kelas OOD + prob. | 0.3000 | - | 0.9600 | 0.9800 | 0.9700 | 0.9400 |
| uji_v2 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9600 | 0.9800 | 0.9500 |
| uji_v3 | V2 kelas OOD + prob. | 0.3000 | - | 1.0000 | 0.9750 | 0.9926 | 0.9060 |
| validasi | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9909 | 0.9438 | 0.9721 | 0.8770 |
| uji_v1 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 0.9600 | 0.9800 | 0.9700 | 0.9400 |
| uji_v2 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9600 | 0.9800 | 0.9500 |
| uji_v3 | V3 kelas OOD + prob. + kemiripan | 0.3000 | 0.15 | 1.0000 | 0.9750 | 0.9926 | 0.9060 |

Varian dipakai: **V3 kelas OOD + prob. + kemiripan** (tau_p = 0.30, tau_s = 0.15), dipilih otomatis dari F1 in-vs-OOD pada validasi.

## 4. Uji akhir (uji_v3 = angka utama)
| data | skenario | accuracy | precision_macro | recall_macro | f1_macro |
|---|---|---|---|---|---|
| uji_v1 | A. Intent in-domain (tanpa penolakan) | 0.9200 | 0.9458 | 0.9200 | 0.9139 |
| uji_v1 | B. End-to-end 11 kelas (varian V3) | 0.9400 | 0.9445 | 0.9073 | 0.9114 |
| uji_v2 | A. Intent in-domain (tanpa penolakan) | 0.9200 | 0.9405 | 0.9200 | 0.9242 |
| uji_v2 | B. End-to-end 11 kelas (varian V3) | 0.9500 | 0.9242 | 0.9418 | 0.9284 |
| uji_v3 | A. Intent in-domain (tanpa penolakan) | 0.8982 | 0.9230 | 0.9069 | 0.9059 |
| uji_v3 | B. End-to-end 11 kelas (varian V3) | 0.9060 | 0.9069 | 0.9230 | 0.9104 |

In-domain vs out-of-domain pada uji_v3: penerimaan in-domain 1.0000, penolakan OOD 0.9750, F1 0.9926; akurasi intent pada pertanyaan yang diterima 0.8938.

Catatan: `uji_v1` dan `uji_v2` sudah pernah dilihat saat pengembangan; `uji_v3` ditulis tangan dan tidak pernah dipakai melatih/memilih/menyetel. Data latih bertemplat membuat validasi silang cenderung optimis; rujuk `uji_v3`.

Berkas pendukung di folder results/: confusion matrix (.csv/.png), daftar salah prediksi, laporan per intent.
