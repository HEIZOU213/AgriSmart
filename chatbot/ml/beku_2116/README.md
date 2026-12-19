# Model AgriSmart yang digunakan pada evaluasi v6

Model dibekukan sebelum evaluasi. TF-IDF dan SVM linear memakai aturan V3 dengan ambang probabilitas 0,30 dan kemiripan 0,15. Data pelatihan di `../data/` mencakup 2.116 contoh dalam domain dan 1.124 contoh luar domain. Sebanyak 309 contoh validasi dipakai secara terpisah. Berkas acuan_latih.csv mencatat sumber untuk 822 pertanyaan pengetahuan dari tujuh referensi. Label belum divalidasi pakar.

Hasil evaluasi terpisah pada 300 pertanyaan adalah 247 benar (82,33%), dengan F1 makro 83,34%. Nilai uji_akhir pada metadata.json mencatat tahap pembekuan. Soal dan kunci evaluasi v6 tidak disertakan.

## Penggunaan

1. Dari akar repositori, periksa integritas dengan `sha256sum -c chatbot/ml/beku_2116/SHA256.txt` di Git Bash atau Linux. Gunakan hanya berkas joblib dari sumber tepercaya.
2. Gunakan versi pustaka eksperimen di requirements.txt pada folder ini bersama dependensi layanan. Salin chatbot_model.joblib, metadata.json dan threshold.json ke direktori model aktif yang sama untuk Laravel dan Flask (bawaan chatbot/ml/models). Cadangkan model aktif sebelum menggantinya. Jangan arahkan pelatihan admin ke folder beku.
3. Muat ulang layanan dan cocokkan identitas model dengan awalan SHA-256 `2a846ef2827d99be`. Perubahan CSV dan knowledge_id.json tidak menyinkronkan basis data yang sudah terisi secara otomatis.

Folder ini menyimpan artefak pelatihan. Logika layanan dan algoritma tetap mengikuti kode proyek pada commit induk.
