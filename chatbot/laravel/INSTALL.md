# Endpoint API chatbot untuk AgriSmart (Laravel)

Tambahan **baca-saja** (read-only) agar layanan chatbot bisa mengambil data modul secara
terautentikasi, sesuai rancangan Bab 3 (jawaban dinamis lewat endpoint API, bukan akses
langsung ke database). **Tidak ada migrasi, tidak ada tabel baru, tidak ada penulisan data.**

## Yang berubah di AgriSmart (3 hal saja)

| # | File | Perubahan |
|---|---|---|
| 1 | `app/Http/Controllers/Api/ChatbotDataController.php` | File **baru**: salin apa adanya |
| 2 | `routes/api.php` | Tambah 1 import + 1 blok rute (isi di `routes_snippet.php.txt`) |
| 3 | `app/Providers/AppServiceProvider.php` | Tambah 1 rate limiter bernama `chatbot` (isi di `appserviceprovider_snippet.php.txt`) |

Setelah menempel: `php artisan route:clear` lalu `php artisan route:list --path=chatbot`
(harus muncul 6 rute).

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
   endpoint, jadi 30/menit cukup longgar; ubah di `appserviceprovider_snippet.php.txt` bila perlu.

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
Kartu "Asisten Virtual" di `/portal` (yang sebelumnya "Segera Hadir") kini aktif dan membuka widget yang sama.

| File | Perubahan |
|---|---|
| `app/Http/Controllers/Portal/AsistenController.php` | **baru**: `pesan()` (proxy ke layanan Flask) |
| `config/chatbot.php` | **baru**: `CHATBOT_URL`, `CHATBOT_TIMEOUT` (tambahkan juga ke `.env`) |
| `public/chatbot/widget.js`, `public/chatbot/widget.css` | **baru**: widget |
| `resources/views/partials/asisten-widget.blade.php` | **baru**: pemasangan widget (hanya untuk pengguna login) |
| `resources/views/components/portal-layout.blade.php`, `portal-selection-layout.blade.php` | +1 baris `@include('partials.asisten-widget')` di tiap file |
| `routes/web.php` | +1 rute di grup portal (`role:pekebun`): `POST /portal/asisten/pesan` (throttle 20/menit) |
| `app/Http/Controllers/Portal/PortalController.php` | kartu `chatbot`: `route` ke `#asisten`, `active => true` |

Alur: widget di browser -> Laravel (sesi login + CSRF) -> Flask -> `/api/chatbot/*` (Laravel). Token Sanctum dibuat **di server**
untuk satu pertanyaan (berlaku 5 menit, dihapus setelah dipakai) dan **tidak pernah dikirim ke browser**; browser hanya menerima
teks jawaban.

Catatan penting:
- Layanan Flask harus bisa dijangkau dari server Laravel (`CHATBOT_URL`); tidak perlu terbuka ke internet.
- Server Laravel harus melayani lebih dari satu permintaan sekaligus (php-fpm/Apache normal). `php artisan serve` bawaan
  satu worker akan macet; untuk pengembangan pakai dua server (lihat `../UJI-LOCALHOST.md`).
- Widget hanya muncul untuk pengguna yang login di portal pekebun. Konsumen belum punya widget.

## Pesan untuk tim (minta persetujuan)

> Halo tim, untuk chatbot saya perlu menambahkan 6 endpoint **GET read-only** di `routes/api.php`
> (`/api/chatbot/...`) beserta 1 controller baru dan 1 rate limiter di `AppServiceProvider`. Tidak ada migrasi dan
> tidak ada perubahan tabel/modul lain; data selalu dibatasi per pengguna lewat token Sanctum. Endpoint ini dipakai
> chatbot untuk membaca data modul pembibitan, pertumbuhan, manajemen kebun, dan marketplace. Boleh saya buat
> branch/PR untuk ini? Untuk modul hama dan penyakit saya buat stub dulu sampai modulnya siap.
>
> Tambahan (terpisah, PR kedua bila disetujui): widget chatbot "Asisten Virtual" di portal pekebun, sekaligus mengaktifkan kartu
> yang sekarang "Segera Hadir" (1 controller, 1 partial Blade yang di-include di 2 layout portal, 1 rute di `routes/web.php`,
> 1 config, 2 file statis, dan perubahan kecil di `PortalController`). Sudah saya uji dari login sampai jawaban di salinan SQLite.
