# Sinkronisasi panel chatbot Dev2

Perintah ini hanya menyelaraskan daftar pertanyaan. Laravel membaca tabel chatbot_dataset_pertanyaan untuk menghitung jumlah di panel. Mengganti CSV saja tidak memperbarui tabel tersebut. Seeder biasa melewati hash yang sudah ada dan tidak membuang entri lama. Hindari menjalankan ulang seeder untuk sinkronisasi ini karena seeder juga mengelola basis pengetahuan dan status model.

## Penerapan pada instalasi AgriSmart yang sudah memiliki 11 intent

1. Siapkan cadangan database dan kedua CSV lama di luar direktori publik. Gunakan koneksi transaksional SQLite atau MySQL/MariaDB dengan InnoDB. Pastikan tidak ada pelatihan dan hentikan sementara penyuntingan data admin. Jangan menjalankan migrasi ulang atau mengosongkan database.
2. Pasang perubahan pada proyek Laravel yang terhubung ke database panel. Jika CHATBOT_DATASET_DIR diatur, pastikan direktori tersebut menggunakan dua CSV Dev2. Periksa konfigurasi aktif jika konfigurasi pernah di-cache.
3. Dari direktori yang berisi artisan, jalankan pratinjau dan pastikan nama database benar.

```sh
php artisan chatbot:sinkron-dev2
```

| Sumber persis | Sebelum | Tambah | Arsipkan lalu keluarkan | Setelah |
|---|---:|---:|---:|---:|
| b98f1db | 2.764 | 931 | 32 | 3.663 |
| 3feaee2 | 3.240 | 446 | 23 | 3.663 |
| Dev2 | 3.663 | 0 | 0 | 3.663 |

4. Bila selisih sesuai, terapkan sekali, kemudian periksa kembali.

```sh
php artisan chatbot:sinkron-dev2 --terapkan
php artisan chatbot:sinkron-dev2
```

5. Pastikan hasil kedua menunjukkan 0 tambahan dan 0 di luar Dev2. Muat ulang menu Chatbot di panel admin. Targetnya 11 kelas, dengan 2.407 pertanyaan dalam domain dan 1.256 di luar domain. Semua baris baru berstatus belum. Status validasi dan ID baris yang cocok dipertahankan. Bila masih ada perbedaan, periksa koneksi database web dan CLI serta lokasi CSV. Jangan menekan Latih Model.

## Perlindungan data

Perintah memvalidasi hash, label, modul dan teks. Hanya dua himpunan utuh baris lama yang dikenali dari versi di atas yang boleh dikeluarkan. Perubahan admin yang bertentangan, baris ekstra tidak dikenal atau validasi atas baris yang akan dikeluarkan menghentikan operasi. Tinjau konflik secara manual. Simpan cadangan JSON yang dibuat sebelum penulisan di storage/app/private/sinkron-dev2. Jangan publikasikan berkas ini. Bila transaksi gagal, perubahan dibatalkan. Untuk membatalkan setelah berhasil, gunakan cadangan database sebelum penerapan untuk memulihkan tabel chatbot_dataset_pertanyaan dan chatbot_model_status beserta CSV lama dalam jendela pemeliharaan yang sama, tanpa menimpa suntingan berikutnya.

Bila berkas model lokal tidak cocok atau tidak terbaca, penanda perubahan data akan bertambah saat data diperbarui. Perintah tidak mengubah model maupun riwayat pelatihan. Peringatan di menu Latih Model bukan instruksi untuk melatih ulang. Pada Flask terpisah, periksa SHA-256 berkas aktif secara terpisah. Hash Dev2 yang diharapkan adalah `7b48d622ad5869e8ed90e7cb9a353424ed6557194137346742daa01f9e9d468b`. Kesamaan CSV tidak membuktikan bahwa Flask memuat model tersebut.

Uji perintah secara terpisah di lingkungan pengembangan dengan PDO SQLite dan `php artisan test --filter=SinkronDatasetDev2Test`. Uji ini menggunakan tabel sementara dalam memori dan tidak menjalankan pengujian akhir chatbot.
