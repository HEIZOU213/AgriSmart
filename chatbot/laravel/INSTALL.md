# Endpoint API chatbot untuk AgriSmart (Laravel)

Tambahan **baca-saja** (read-only) agar layanan chatbot bisa mengambil data modul secara
terautentikasi, sesuai rancangan Bab 3 (jawaban dinamis lewat endpoint API, bukan akses
langsung ke database). Endpoint data modul **baca-saja**. Versi lengkap menambah modul chatbot sendiri (6 tabel berawalan `chatbot_`,
riwayat percakapan, panel admin); lihat bagian "Versi lengkap" di bawah. Tabel dan data modul tim tidak diubah.

## Status pemasangan

Seluruh kode chatbot **sudah terpasang di repo AgriSmart (main tim)**; tidak ada lagi yang perlu ditempel manual.
Letaknya (semua ikut `git`):

| Bagian | Lokasi |
|---|---|
| Endpoint data modul (baca-saja) | `app/Http/Controllers/Api/ChatbotDataController.php`, rute `/api/chatbot/*` di `routes/api.php` |
| Pembatas laju `chatbot` (30/menit/pengguna) | `app/Providers/AppServiceProvider.php` |
| Widget + riwayat percakapan | `public/chatbot/widget.js|css`, `resources/views/partials/asisten-widget.blade.php`, `app/Http/Controllers/Portal/AsistenController.php` |
| Panel admin chatbot + Latih Model | `app/Http/Controllers/ADM/ChatbotController.php`, `ChatbotModelController.php` |
| Layanan Flask + model ML | `chatbot/service/`, `chatbot/ml/` (model hasil latih tidak disimpan di git) |

Setelah `git pull`: `composer install`, `php artisan migrate`, lalu `php artisan route:list --path=chatbot`
(harus muncul rute chatbot). Langkah menjalankan secara lokal: `chatbot/UJI-LOCALHOST.md`.

## Endpoint

Semua `GET`, di bawah `auth:sanctum` + `throttle:chatbot` (30 permintaan/menit/pengguna, lebih dari itu HTTP 429).

| Endpoint | Role | Intent chatbot | Parameter (opsional) |
|---|---|---|---|
| `/api/chatbot/bibit` | pekebun | `stok_bibit` | `varietas`, `status` (aktif/perawatan/siap_tanam/mati) |
| `/api/chatbot/pertumbuhan` | pekebun | `status_pertumbuhan` | `kode_pohon`, `limit` |
| `/api/chatbot/jadwal` | pekebun | `jadwal` | `status`, `rentang`, `kata`, `limit` |
| `/api/chatbot/operasional` | pekebun | `operasional` | `bagian` (semua/lahan/panen/biaya/stok), `batas` |
| `/api/chatbot/produk` | pekebun, user | `harga_produk`, `stok_produk` | `q`, `tipe_produk`, `stok`, `urut`, `milik_saya`, `limit` |
| `/api/chatbot/hama-penyakit` | pekebun | `identifikasi_gejala`, `panduan_umum_penyakit` | (stub, lihat bawah) |

`rentang` pada `/jadwal`: `hari_ini`, `besok`, `minggu_ini`, `bulan_ini`, `terlewat`, `mendatang` (default), `semua`.

Format respons mengikuti API yang sudah ada: `{"success": true, "data": {...}}`;
galat validasi `422` dan `{"success": false, "message": "..."}`.

## Keamanan (bahan Bab 3.4 dan Bab 4.8)

- **Isolasi data.** Pemilik data selalu diambil dari token (`$request->user()`), tidak pernah dari parameter,
  sehingga `?user_id=` atau header `X-User-Id` diabaikan.
- **Role.** Memakai middleware `role:` yang sudah ada. Konsumen dan admin ditolak (403) di endpoint data kebun.
- **Validasi input** dengan daftar putih (`in:`), batas panjang, dan regex untuk `kode_pohon`. Karakter `% _ \` pada
  pencarian di-escape.
- **Minimisasi data.** Kolom `catatan` (teks bebas) dan data pribadi penjual (email) tidak dikirim.
- Respons memakai `Cache-Control: no-store`.

## Cara layanan Flask memanggil

```python
import requests
r = requests.get(
    f"{LARAVEL_URL}/api/chatbot/jadwal",
    params={"rentang": "mendatang", "kata": "pupuk,pemupukan"},
    headers={"Authorization": f"Bearer {user_token}",
             "Accept": "application/json"},          # WAJIB, lihat catatan 1
    timeout=5,
)
```

Catatan penting:

1. **Wajib kirim `Accept: application/json`.** Tanpa header itu, permintaan tanpa login dibalas `302` ke `/login`
   (bukan `401` JSON). Anggap `302`, `401`, dan `403` sebagai "tidak berhak", jangan diikuti redirect.
2. **Kata kunci pada `/jadwal`.** Pencarian berupa substring. "Pemupukan" tidak mengandung "pupuk", sedangkan
   stemmer Sastrawi mengubah "pemupukan" menjadi "pupuk". Kirim **bentuk stem dan bentuk asli**, dipisah koma
   (maks. 3): `kata=pupuk,pemupukan`.
3. **Token pengguna.** Flask harus meneruskan token milik pengguna yang sedang bertanya (jangan memakai satu token
   admin/layanan), karena isolasi data bergantung pada token itu. Bagaimana widget web mendapat token (sesi web
   vs token Sanctum) perlu disepakati dengan tim.
4. **429.** Tangani dengan pesan sopan ("terlalu banyak permintaan, coba sebentar lagi"). Satu pertanyaan chatbot = 1 panggilan
   endpoint, jadi 30/menit cukup longgar; ubah di `app/Providers/AppServiceProvider.php` (limiter `chatbot`) bila perlu.

## Modul hama dan penyakit

`/api/chatbot/hama-penyakit` sengaja berupa **stub**: selalu membalas `{"tersedia": false, "pesan": "..."}`.
Setelah modulnya jadi, ganti isi method `hamaPenyakit()` di controller. Chatbot tetap bisa mengklasifikasikan
intent-nya sekarang karena model dilatih dari teks pertanyaan.

## Pengujian yang sudah dilakukan

Pada **salinan** AgriSmart (SQLite sementara, semua migrasi aplikasi dijalankan, data uji dua pekebun + satu
konsumen + satu admin), `tests/api_test.php` menjalankan **61 pemeriksaan, semuanya lulus**: autentikasi (401),
role (403), isolasi data antar pekebun, kebenaran angka (stok, jadwal, panen, biaya), validasi (422), input
berbahaya (SQLi/XSS/wildcard), metode POST (405), dan rate limiting (429). Alur login lalu pemanggilan
dengan `curl` ke server sungguhan juga berhasil.

Belum teruji: **MySQL** (produksi Anda), integrasi dengan layanan Flask (belum dibuat), dan tabel dengan data nyata.
Jalankan ulang skrip uji di lingkungan Anda:

Lakukan di **salinan** folder AgriSmart (bukan folder kerja utama), dengan `.env` yang menunjuk ke SQLite kosong:

```bash
# di .env salinan:  DB_CONNECTION=sqlite   DB_DATABASE=/path/absolut/ke/test.sqlite   (buat file kosongnya: touch test.sqlite)
# tempel 3 perubahan di atas ke salinan itu, lalu:
php artisan migrate --force
mkdir -p tests && cp /path/ke/api_test.php tests/api_test.php
php tests/api_test.php          # harus berakhir: "HASIL: 61 lulus, 0 gagal"
```

> Skrip uji **menghapus isi tabel** sebelum mengisi data uji. Karena itu skrip menolak berjalan
> (exit 2) kalau koneksi database bukan `sqlite`. Jangan diubah untuk dijalankan di database yang berisi data nyata.

## Widget web "Asisten Virtual" (opsional, setelah endpoint API terpasang)

Tombol **Asisten Virtual** mengambang di pojok kanan bawah semua halaman portal pekebun (`/portal` dan semua modulnya).
Chatbot hanya berupa widget; tidak ada kartu portal tersendiri untuk chatbot.

| File | Perubahan |
|---|---|
| `app/Http/Controllers/Portal/AsistenController.php` | **baru**: `pesan()` (proxy ke layanan Flask) |
| `config/chatbot.php` | **baru**: `CHATBOT_URL`, `CHATBOT_TIMEOUT` (tambahkan juga ke `.env`) |
| `public/chatbot/widget.js`, `public/chatbot/widget.css` | **baru**: widget |
| `resources/views/partials/asisten-widget.blade.php` | **baru**: pemasangan widget (hanya untuk pengguna login) |
| `resources/views/components/portal-layout.blade.php`, `portal-selection-layout.blade.php` | +1 baris `@include('partials.asisten-widget')` di tiap file |
| `routes/web.php` | +1 rute di grup portal (`role:pekebun`): `POST /portal/asisten/pesan` (throttle 20/menit) |

Alur: widget di browser -> Laravel (sesi login + CSRF) -> Flask -> `/api/chatbot/*` (Laravel). Token Sanctum dibuat **di server**
untuk satu pertanyaan (berlaku 5 menit, dihapus setelah dipakai) dan **tidak pernah dikirim ke browser**; browser hanya menerima
teks jawaban.

Catatan penting:
- Layanan Flask harus bisa dijangkau dari server Laravel (`CHATBOT_URL`); tidak perlu terbuka ke internet.
- Server Laravel harus melayani lebih dari satu permintaan sekaligus (php-fpm/Apache normal). `php artisan serve` bawaan
  satu worker akan macet; untuk pengembangan pakai dua server (lihat `../UJI-LOCALHOST.md`).
- Widget hanya muncul untuk pengguna yang login di portal pekebun. Konsumen belum punya widget.

## Versi lengkap: basis data, riwayat percakapan, panel admin (Bab 3.3.3 - 3.3.7)

Tabel (migrasi `2026_11_30_000001_create_chatbot_tables.php`), semuanya berawalan `chatbot_` agar tidak bentrok dengan modul lain:

| Tabel laporan | Tabel di sistem | Catatan |
|---|---|---|
| pengguna | `users` (milik sistem utama) | Tidak diduplikasi: identitas dan role diambil dari autentikasi AgriSmart. Catat di Bab 4 sebagai penyesuaian atas Tabel 3.3 |
| percakapan | `chatbot_percakapan` | `id_pengguna` -> `users.id`; `status` aktif/selesai; percakapan baru dibuat bila pesan terakhir lebih lama dari `CHATBOT_SESI_MENIT` (60) atau tombol "Baru" ditekan |
| pesan | `chatbot_pesan` | pertanyaan, jawaban, `id_intent` (NULL = fallback), `confidence`, waktu |
| intent | `chatbot_intent` | 11 intent (10 + `out_of_domain`) |
| dataset_pertanyaan | `chatbot_dataset_pertanyaan` | `teks_hash` unik mencegah duplikat; `status_validasi` belum/tervalidasi |
| knowledge_base | `chatbot_knowledge_base` | satu jawaban statis per intent |
| intent_api_mapping | `chatbot_intent_api_mapping` | intent -> sumber data + endpoint (dibaca Flask lewat `GET /api/chatbot/mapping`) |

Pemasangan:
```bash
php artisan migrate
php artisan db:seed --class=ChatbotSeeder     # aman diulang; membaca chatbot/ml/data/dataset_latih.csv + ood_latih.csv
```
Tambahan di `.env` (opsional): `CHATBOT_SESI_MENIT=60`, `CHATBOT_RIWAYAT_HARI=90`, `CHATBOT_DATASET_DIR=` (bawaan `chatbot/ml/data`).

### Riwayat percakapan: penghapusan manual dan otomatis

- **Manual (pengguna):** di widget, menu Riwayat -> tombol **Hapus** pada tiap percakapan, **Hapus semua riwayat** di bawah daftar, atau **Hapus percakapan ini**
  di dalam detail. Ada konfirmasi; yang dihapus hanya milik pengguna itu (percakapan orang lain -> 403, tidak ada -> 404, tanpa CSRF -> 419).
  Endpoint: `DELETE /portal/asisten/riwayat/{id}` dan `DELETE /portal/asisten/riwayat`.
- **Otomatis:** perintah `php artisan chatbot:bersihkan-riwayat` menghapus percakapan yang aktivitas terakhirnya lebih lama dari `CHATBOT_RIWAYAT_HARI` (bawaan **90 hari**;
  `0` = tidak pernah hapus otomatis). Opsi: `--hari=30`, `--dry-run` (hanya hitung). Sudah dijadwalkan **setiap hari 02:30** di `routes/console.php`,
  sehingga server perlu cron: `* * * * * cd /path/ke/agri-web && php artisan schedule:run >> /dev/null 2>&1`.
  Tanpa cron itu pembersihan tidak berjalan; perintahnya tetap bisa dijalankan manual.
- Percakapan dengan pesan terakhir yang masih baru tidak dihapus walau dimulai lama. Pesan ikut terhapus bersama percakapannya. Menghapus akun pengguna juga menghapus riwayatnya.
- Catatan: riwayat berisi pertanyaan dan jawaban pengguna, jadi sebutkan masa simpannya pada kebijakan privasi/laporan.
Tambahan di layanan Flask (opsional): `CHATBOT_CACHE_TTL=60` (detik cache knowledge base/pemetaan).

File tambahan: `app/Models/Chatbot*.php` (6 model), `database/migrations/..._create_chatbot_tables.php`,
`database/seeders/ChatbotSeeder.php`, `app/Http/Controllers/ADM/ChatbotController.php`, `resources/views/admin/chatbot/*` (5 tampilan),
`resources/views/partials/asisten-widget.blade.php` + `@include` di `petani-layout.blade.php`, menu "Chatbot" di `admin-layout.blade.php`,
rute: 2 di `routes/api.php` (`knowledge/{intent}`, `mapping`), 3 riwayat + 16 admin di `routes/web.php`.

Perilaku:
- **Riwayat**: setiap pertukaran pesan yang berhasil disimpan per pengguna. Widget punya tombol *Riwayat* (daftar + isi percakapan) dan *Baru*.
  `GET /portal/asisten/riwayat/{id}` untuk percakapan milik orang lain -> **403** (tidak membocorkan isi); ID tidak ada/bukan angka -> 404.
  Kegagalan menyimpan riwayat tidak menggagalkan jawaban (dicatat di log).
- **Intent dan keyakinan** ditampilkan di bawah setiap jawaban ("Topik: ... · Keyakinan: NN%"); keyakinan = probabilitas SVM.
- **Widget** muncul untuk role pekebun di `portal-layout`, `portal-selection-layout`, dan `petani-layout` (halaman `/petani/*` kini dialihkan tim ke halaman unduh aplikasi, jadi praktis hanya halaman portal); tidak untuk konsumen, admin, atau tamu.
- **Admin** (`/admin/chatbot`, role `admin`): CRUD intent (nama tak dapat diubah; intent bawaan tak dapat dihapus), CRUD dataset (validasi
  panjang/duplikat, tidak boleh diawali `= + - @`), ubah/hapus knowledge base, ekspor CSV (`dataset_latih.csv`, `ood_latih.csv`, opsi hanya yang tervalidasi)
  untuk pelatihan ulang. Perubahan **dataset/intent baru berlaku setelah model dilatih ulang** (`python train.py`); perubahan **knowledge base langsung berlaku**
  (cache Flask ≤ 60 dtk). Pemetaan endpoint hanya ditampilkan (mengubahnya butuh perubahan kode pemformat).
- Middleware global `XssSanitization` milik AgriSmart membuang tag HTML dari semua masukan; di atasnya keluaran tetap di-escape (Blade `{{ }}`) dan widget memakai `textContent`.

Pengujian (salinan SQLite saja): `tests/api_test.php` (73), `tests/web_e2e.js` (23), `tests/web_e2e_lengkap.js` (76),
`service/tests/e2e_test.py` (61). `web_e2e_lengkap.js` mengubah data chatbot di salinan uji; jangan dijalankan pada database nyata.

## Pesan untuk tim (minta persetujuan)

> Halo tim, untuk chatbot saya perlu menambahkan 6 endpoint **GET read-only** di `routes/api.php`
> (`/api/chatbot/...`) beserta 1 controller baru dan 1 rate limiter di `AppServiceProvider`. Tidak ada migrasi dan
> tidak ada perubahan tabel/modul lain; data selalu dibatasi per pengguna lewat token Sanctum. Endpoint ini dipakai
> chatbot untuk membaca data modul pembibitan, pertumbuhan, manajemen kebun, dan marketplace. Boleh saya buat
> branch/PR untuk ini? Untuk modul hama dan penyakit saya buat stub dulu sampai modulnya siap.
>
> Tambahan (terpisah, PR kedua bila disetujui): widget chatbot "Asisten Virtual" di halaman pekebun, berupa widget saja tanpa kartu
> portal tersendiri (1 controller, 1 partial Blade yang di-include di layout pekebun, 1 rute di `routes/web.php`,
> 1 config, dan 2 file statis). Sudah saya uji dari login sampai jawaban di salinan SQLite.


## Header keamanan dan token chatbot

- `SecurityHeaders` menambahkan CSP (`CSP_MODE=enforce|report-only|off`, daftar CDN di `config/keamanan.php`), `Permissions-Policy`, dan `Cache-Control: no-store` untuk data chatbot.
- Token sementara chatbot (kemampuan `chatbot`) hanya berlaku untuk `/api/chatbot/*` (`BatasiTokenChatbot`, terdaftar di `bootstrap/app.php`).
- Pengujian: `chatbot/uji-keamanan/README.md`; hasil dan pemetaan ke proposal: `chatbot/AUDIT-KEAMANAN.md`.
