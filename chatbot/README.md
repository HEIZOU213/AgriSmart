# Chatbot AgriSmart (salinan uji)

| Folder | Isi |
|---|---|
| `ml/` | Prapemrosesan, TF-IDF + SVM, penolakan pertanyaan di luar domain, evaluasi. Data di `ml/data/` adalah DRAF buatan AI, belum divalidasi tim. Latih: `cd ml && python train.py` (menghasilkan `ml/models/`, tidak di-commit). |
| `service/` | Layanan Flask `/chat` + widget. Lihat `service/README.md`. |
| `laravel/` | Panduan pemasangan dan uji (`tests/api_test.php`, `web_e2e.js`, `web_e2e_lengkap.js`; hanya untuk salinan SQLite, mengubah/menghapus isi tabel). Kode: `app/Http/Controllers/Api/ChatbotDataController.php`, `Portal/AsistenController.php`, `Admin/ChatbotController.php`, `app/Models/Chatbot*.php`, migrasi dan seeder `chatbot_*`. |

Urutan: `php artisan migrate` + `db:seed --class=ChatbotSeeder`, latih model (`ml/`), jalankan `service/`.

## Widget di AgriSmart

Tombol **Asisten Virtual** mengambang di semua halaman pekebun setelah login (`/portal`, modul-modulnya, dan halaman petani);
chatbot hanya berupa widget, tanpa kartu portal tersendiri. Browser berbicara ke Laravel (sesi + CSRF); Laravel membuat token sementara di server dan
meneruskan pertanyaan ke `service/`. Isi `CHATBOT_URL` di `.env`. Detail dan catatan server (jangan pakai `php artisan serve`
satu worker) ada di `laravel/INSTALL.md` dan `UJI-LOCALHOST.md`. Fitur: intent + keyakinan per jawaban, riwayat percakapan per pengguna
(tombol Riwayat/Baru), panel admin chatbot (`/admin/chatbot`: intent, dataset, knowledge base, ekspor CSV). Uji browser: `laravel/tests/web_e2e.js`
dan `web_e2e_lengkap.js`.

Pemindaian OWASP ZAP dilakukan terpisah oleh penguji (tidak termasuk di sini). Data di `ml/data/` dan teks knowledge base masih draf:
perlu divalidasi tim/ahli sebelum dipakai sebagai hasil skripsi.

## Latih ulang model (offline)

Sesuai proposal 3.3.5, pelatihan ulang bukan fungsi sistem produksi:

1. Di panel admin **Chatbot**, ekspor `dataset_latih.csv` dan `ood_latih.csv`, lalu taruh di `chatbot/ml/data/`.
2. Latih di komputer pengembangan: `cd chatbot/ml && python train.py`, lalu periksa `results/report.md`.
3. Unggah isi `chatbot/ml/models/` ke folder model di server, `chatbot_model.joblib` terakhir. Versi scikit-learn di server
   harus sama. Flask memuat model baru dalam beberapa detik.

Menu **Uji Chatbot** tetap menyediakan pengujian model kandidat dan cadangan dataset. Halaman itu tidak mencatat model yang
diunggah secara manual; cocokkan `GET /health` dengan SHA-256 berkas model.

## Latih ulang dari panel admin (nonaktif secara bawaan)

Nyalakan dengan `CHATBOT_PANEL_LATIH=true` di `.env`, lalu `php artisan config:clear`. Layanan latih terpisah (`latih/`, `kandidat/`)
masih memakai metode pembanding, bukan metode proposal.

Menu **Latih Model** (paling bawah di sidebar admin) menggantikan alur manual ekspor CSV + `train.py` + restart Flask.

1. Admin menambah/mengubah/menghapus dataset pertanyaan atau intent. Menu *Latih Model* mendapat **lencana merah** berisi
   jumlah perubahan yang belum dilatih (knowledge base tidak dihitung: langsung dipakai).
2. Admin membuka menu itu dan menekan **Latih Model Sekarang**. Pelatihan masuk antrean (koneksi `database`, antrean `chatbot`)
   dan berjalan di latar belakang: data latih diekspor dari database, `train.py` dijalankan (sekitar 25 detik untuk ±3.000 baris).
3. **Gerbang mutu:** model baru hanya dipakai bila F1 uji utama (end-to-end) tidak turun lebih dari `CHATBOT_LATIH_TOLERANSI_F1`
   (bawaan 0,02) dibanding model aktif. Bila tidak lolos, status `ditolak`, model lama tetap jalan, penanda merah tetap menyala.
4. Model lama dicadangkan di `storage/app/chatbot-latih/riwayat-model/`; model baru ditulis atomik ke folder model aktif.
5. Layanan Flask memeriksa berkas model tiap ≤5 detik dan memuat model baru **tanpa restart** (semua worker gunicorn);
   bila berkas rusak, model lama tetap dipakai. `GET /health` mengembalikan `model` (16 karakter SHA-256) untuk verifikasi.

Yang tidak diubah otomatis: data **validasi dan uji** (`chatbot/ml/data/validasi_threshold.csv`, `uji_akhir*.csv`), sehingga F1 antar
pelatihan sebanding. Pertanyaan admin yang sama dengan data validasi/uji dilewati (dicatat di riwayat), bukan membuat pelatihan gagal.
Intent yang punya data wajib memuat minimal `CHATBOT_LATIH_MIN_PER_INTENT` (5) pertanyaan, dan contoh `out_of_domain` harus ada.

Menjalankan worker (wajib; tanpa worker status tetap "antre"):

```bash
php artisan migrate
php artisan queue:work database --queue=chatbot --timeout=1000     # produksi: jalankan lewat supervisor/Task Scheduler
```

Catatan untuk skripsi: model yang dilaporkan di Bab 4 sebaiknya **dibekukan** (simpan `models/` dan `results/` saat angka diambil).
Pelatihan dari panel mengubah model aktif, tetapi tidak menimpa `chatbot/ml/results/`.

## Catatan hasil evaluasi (jujur)
- Data latih (`ml/data/`) dibangkitkan dari daftar tulisan tangan + templat oleh `ml/tools/buat_dataset.py` (ulang dengan `python3 tools/buat_dataset.py`).
  Karena sebagian dari templat, **akurasi cross-validation terlalu optimis**; angka yang lebih jujur datang dari set uji tulisan tangan di luar data latih.
- Set uji `tools/uji_v4.txt` (ditulis setelah pelatihan, 125 pertanyaan yang tidak ada di data latih): **88,0%** pada percobaan pertama;
  setelah celahnya ditutup, set ini menjadi set pengembangan (94,4%), sehingga bukan lagi estimasi independen. Estimasi independen berikutnya perlu set uji baru.
  Jalankan: `cd ml && python3 tools/evaluasi_txt.py tools/uji_v4.txt`.
- Dataset pertanyaan pengetahuan dan knowledge base disusun dari referensi Kementan (Buku Lapang Budidaya Durian 2021 dan tiga referensi lain, lihat `ml/data/dataset_referensi_lengkap.csv`), dengan kutipan halaman di setiap jawaban KB. Isinya **belum divalidasi pakar budidaya**. Pertanyaan enam intent API (stok bibit, pertumbuhan, jadwal, operasional, harga, stok produk) dicocokkan tim dengan fitur modul. Chatbot hanya membaca data (tidak mengubahnya).
- Ketahanan typo: `python3 tools/uji_typo.py` (dari `chatbot/ml`) menyisipkan 1 salah ketik acak (tukar/hapus/ganda/ganti huruf) ke 304 pertanyaan uji.
  Akurasi bersih 97,0%; dengan typo 96,0-96,8% (sebelum perbaikan 94,1-95,7%); pertanyaan benar yang rusak karena typo turun dari 14-45 menjadi 1-16 per jenis typo.
  Dengan 2 typo dalam satu kalimat akurasi sekitar 93-94%. Typo tidak menambah pertanyaan di luar domain yang lolos secara berarti (3 dari 355).
  Cara kerja koreksi (`ml/preprocessing.py`): kandidat = kosakata data latih + `data/kosakata_domain.txt` (dibuat `tools/buat_kosakata.py`); jarak Damerau-Levenshtein 1,
  huruf pertama sama; seri jarak dipecahkan oleh konteks kalimat (ko-okurensi di data latih), mis. "baang ... gudang" -> "barang" (bukan "batang");
  typo dari augmentasi data latih tercatat di `typo_map_`; singkatan chat (jwdl, hrg, bsk, stk) lewat kamus slang.
  Kata baku bahasa Indonesia sengaja TIDAK pernah dikoreksi (mencegah salah koreksi seperti berubah->berbuah); typo yang kebetulan menjadi kata baku
  (mis. "datar" untuk "daftar", karena "datar" juga kata sah: lahan datar) hanya tertangkap bila ada di kamus slang.
- Audit nilai database vs filter chatbot: lihat `AUDIT-NILAI-DATABASE.md`. Perintah mengubah data (ubah/hapus/tambah ...) ditolak oleh layanan Flask (`slots.perintah_tulis`).
- Riwayat percakapan: pengguna bisa menghapus satu atau semua riwayatnya dari widget; riwayat > `CHATBOT_RIWAYAT_HARI` (90) hari dihapus otomatis oleh `chatbot:bersihkan-riwayat` (terjadwal harian, perlu cron `schedule:run`). Lihat `laravel/INSTALL.md`.


## Kinerja (waktu respons)

Diukur pada data contoh ±200 ribu baris (20 pekebun), SQLite, PHP tanpa OPcache (kondisi paling lambat), Flask + Laravel di satu mesin:

| Tahap | Sebelum (p50 / p95) | Sesudah (p50 / p95) |
|---|---|---|
| Klasifikasi model (`predict_one`) | 3,5 / 6,5 ms | 1,7 / 2,7 ms |
| API `/api/chatbot/operasional` | 65 / 84 ms | 25 / 32 ms |
| API `/api/chatbot/pertumbuhan` | 34 / 62 ms | 19 / 26 ms |
| API `/api/chatbot/jadwal` | 32 / 58 ms | 21 / 25 ms |
| Jawaban chatbot berdata lewat Flask (operasional) | 46 / 58 ms | 26 / 31 ms |
| Jawaban tanpa data (panduan, sapaan) | 5 / 7 ms | 5 / 7 ms |
| Alur penuh browser → Laravel → Flask → API | 51 / 88 ms | 49 / 64 ms |

Perubahan: (1) prapemrosesan teks dijalankan sekali per pertanyaan (sebelumnya 3 kali); (2) indeks gabungan `user_id + status/tanggal`
(migrasi `..._tambah_indeks_kinerja_data_chatbot`); (3) endpoint operasional memakai SUM bersyarat (20 → 10 query); (4) filter tanggal jadwal
tanpa `DATE()` agar indeks terpakai. Isi jawaban tidak berubah (diuji identik). Ukur ulang di komputer sendiri:
`python chatbot/service/tests/ukur_kinerja.py --token <token> --n 50`.

### Penting untuk penerapan: permintaan bersarang
Satu pertanyaan memakai DUA permintaan ke Laravel pada saat yang sama: `POST /asisten/pesan` (menunggu Flask) dan `GET /api/chatbot/*`
(dipanggil Flask). Bila semua pekerja PHP sedang menunggu Flask, panggilan data tidak kebagian pekerja → macet sampai timeout (5 detik) dan
jawaban "layanan data tidak tersedia". Terukur: `php artisan serve` biasa (1 pekerja) → ±5 detik per pertanyaan berdata; 4 pekerja dengan 8 pengguna
serentak → 10–20 detik. Pencegahan:
- Lokal: `PHP_CLI_SERVER_WORKERS=8 php artisan serve --no-reload` (pekerja ≥ 2× jumlah pengguna serentak).
- Produksi: PHP-FPM/Apache dengan `pm.max_children` yang memadai, atau arahkan `LARAVEL_URL` Flask ke virtual host/pool terpisah khusus `/api/chatbot`.
