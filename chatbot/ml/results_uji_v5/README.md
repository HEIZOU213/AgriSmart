# Uji akhir chatbot (v5), 23 Desember 2026

## Asal soal
- 200 pertanyaan: 100 dalam domain (10 per intent) dan 100 di luar domain.
- Soal **disusun dari literatur dan fitur sistem dengan bantuan Claude**. Soal tidak dikumpulkan dari petani dan labelnya tidak ditetapkan atau divalidasi pakar. Label belum diperiksa silang oleh tim (`status_validasi` = `belum`).
- 40 soal untuk empat intent pengetahuan disusun dari tujuh referensi [19] sampai [25]. Kolom `referensi` dan `halaman` mencatat sumbernya: [19] 13 soal, [20] 8, [21] 5, [22] 4, [23] 5, [24] 3, [25] 2. Nomor halaman diambil dari rujukan pada knowledge base chatbot, bukan dicek ulang ke buku aslinya.
- 60 soal untuk enam intent layanan (stok bibit, status pertumbuhan, jadwal, operasional, harga produk, stok produk) disusun dari fitur modul, karena stok, harga, dan jadwal tidak ada di buku.
- Soal luar domain: 40 umum, 25 tanaman atau ternak lain, 20 perintah ubah data atau permintaan akses data, 15 tentang durian di luar cakupan chatbot.

## Pemeriksaan kemiripan
- Dibandingkan dengan 6.496 baris teks dari data latih, data validasi threshold, uji v1 sampai v4, dan dataset referensi.
- Cara: kosinus TF-IDF n-gram karakter 3 sampai 5. Soal dengan kemiripan 0,70 atau lebih diganti **sebelum** model dijalankan.
- Hasil akhir: tidak ada duplikat; kemiripan maksimum 0,6968 terhadap data lama (median 0,5195) dan 0,4651 antarsoal.

## Pelaksanaan
- Satu kali jalan, pukul 19.56 WIB. Hash soal dan model dicatat beberapa detik sebelum pengujian dan sama sesudahnya. Jarak waktunya pendek, jadi hash membuktikan berkas tidak berubah, bukan bahwa soal dibuat jauh sebelumnya.
- Model tidak disetel setelah hasil terlihat.
- Metode proposal: TF-IDF (1,2), SVM linear, Levenshtein maksimum 2, threshold confidence 0,80 yang dipilih dari data validasi.
- scikit-learn 1.10.0, Python 3.13.18. Data latih 2.407 baris, data validasi threshold 309 baris.
- SHA-256 soal: `5284cada8e92f416f44ca7175ac93b7ebcfe9a74c6a13fd54d019ac8b01b0b75`
- SHA-256 model: `31d02fbd52cf6b716a59d53c4f65aaa5760b439aa4f066b87aea71fc47acbcf0`

## Hasil

| Ukuran | Jumlah | Persen | Selang kepercayaan 95% |
|---|---|---|---|
| Intent benar sebelum threshold (dalam domain) | 95 dari 100 | 95,0% | 88,8 sampai 97,9% |
| Dalam domain diterima | 86 dari 100 | 86,0% | 77,9 sampai 91,5% |
| Dalam domain diterima dan intent benar | 85 dari 100 | 85,0% | 76,7 sampai 90,7% |
| Luar domain ditolak | 55 dari 100 | 55,0% | 45,2 sampai 64,4% |
| Akurasi keseluruhan (11 kelas) | 140 dari 200 | 70,0% | 63,3 sampai 75,9% |

| Rata-rata makro | Presisi | Recall | F1 |
|---|---|---|---|
| Sebelum threshold, 10 intent | 0,9587 | 0,9500 | 0,9505 |
| Setelah threshold, 11 kelas | 0,6867 | 0,8227 | 0,7349 |

| Intent (10 soal per intent) | Benar sebelum threshold | Benar setelah threshold |
|---|---|---|
| cara_memilih_bibit | 9 | 9 |
| panduan_perawatan | 10 | 10 |
| panduan_umum_penyakit | 9 | 9 |
| identifikasi_gejala | 10 | 8 |
| stok_bibit | 9 | 7 |
| status_pertumbuhan | 10 | 10 |
| jadwal | 10 | 9 |
| operasional | 10 | 8 |
| harga_produk | 10 | 9 |
| stok_produk | 8 | 6 |

| Soal luar domain | Ditolak |
|---|---|
| Umum | 26 dari 40 |
| Tanaman atau ternak lain | 13 dari 25 |
| Perintah ubah data atau akses data orang lain | 4 dari 20 |
| Durian di luar cakupan | 12 dari 15 |

## Batasan
- Yang diuji hanya klasifikasi dan penolakan. Isi jawaban lewat Laravel dan Flask tidak dinilai.
- Akurasi keseluruhan bergantung pada perbandingan soal. Di sini separuhnya luar domain, sedangkan uji v4 hanya 40 dari 205, sehingga 70,0% tidak bisa dibandingkan langsung dengan 78,5% pada v4.
- Layanan chatbot hanya membaca data, jadi perintah ubah data yang lolos dijawab dengan informasi dan tidak dijalankan.

## Berkas
`uji_akhir_v5.csv` (soal), `semua_prediksi.csv`, `salah_prediksi.csv`, `per_intent.csv`, `confusion_matrix.csv`, `ringkasan.json`, `pembekuan.json`. Skrip: `chatbot/ml/uji_akhir_v5.py`.
