# Uji Chatbot Admin — Konteks Akun Uji & Data Contoh Terisolasi

Perbaikan atas diagnosis Tahap 5D: token sementara Uji Chatbot sebelumnya
dibuat atas nama admin sehingga ditolak 403 oleh endpoint
`/api/chatbot/*` yang khusus pekebun (dimulai dari `/api/chatbot/mapping`).
Klasifikasi kandidat sudah benar; yang diperbaiki adalah konteks
pengujian, **tanpa melonggarkan hak akses endpoint** dan tanpa membuka
data pekebun asli kepada admin.

## Cara kerja

1. Satu akun pekebun khusus pengujian (`akun_uji_chatbot`, role
   `pekebun`, penanda `users.is_akun_uji_chatbot=true`) berisi data
   contoh: lahan, bibit, pohon per fase, monitoring, jadwal, biaya,
   panen, stok barang, dan produk Musang King/Bawor berharga+berstok.
2. Akun hanya berasal dari konfigurasi server `CHATBOT_UJI_USER_ID`
   (.env); browser tidak pernah memilihnya. Verifikasi fail-closed
   (terisi angka, akun ada, role tepat `pekebun`, berpenanda uji) —
   tidak tersedia/tidak valid berarti uji berhenti **sebelum** token
   dibuat dan sebelum HTTP dikirim, dengan pesan jelas. Tidak ada
   fallback ke token admin atau pekebun asli.
3. Token sementara dibuat atas nama akun uji, ability `chatbot`
   (baca-saja), kedaluwarsa `CHATBOT_UJI_TOKEN_MENIT` (bawaan 5 menit),
   dan selalu dihapus sesudah uji termasuk saat exception. Audit
   `chatbot_audit_model` tetap mencatat admin sebagai pelaku.
4. Modal menampilkan pertanyaan bersama jawaban + `run_id`, keterangan
   data contoh, detail buka-tutup, dan membedakan "klasifikasi berhasil
   tetapi data gagal diambil" dari kegagalan model. Mengganti kandidat
   membersihkan hasil lama.

## Isolasi data contoh

Seluruh baris contoh berpenanda `is_data_uji=true` (migration aditif
`2026_12_23_000001_akun_dan_data_uji_chatbot`). Global scope
`SembunyikanDataUji` menyembunyikannya dari **semua** query Eloquent
biasa: marketplace publik, homepage, dashboard, laporan, statistik,
keranjang/checkout (`Produk::find` tidak menemukannya sehingga tidak
dapat ditransaksikan), dan portal pekebun mana pun. Akun uji sendiri
dikecualikan dari daftar/statistik pengguna lewat scope
`User::bukanAkunUjiChatbot()` (sengaja bukan global scope agar
autentikasi token Sanctum akun uji tetap bekerja).

Satu-satunya jalur pembaca data contoh adalah endpoint baca-saja
`/api/chatbot/*` ketika pemilik token adalah akun uji terverifikasi;
dalam konteks itu **hanya** baris data uji yang terbaca (termasuk
produk — tidak dicampur marketplace nyata). Pekebun asli tidak pernah
melihat data contoh; token admin tetap 403 di semua endpoint data.

Awalan nama `[UJI]` hanya penanda visual tambahan, bukan mekanisme
pemisahan.

## Cache Flask

Cache mapping/knowledge-base di `chatbot/service/app.py` diikat pada
sidik token pemanggil + hash model termuat dan dibersihkan saat model
berganti. Konteks pekebun asli, akun uji, dan token tanpa hak tidak
saling mewarisi cache (token admin tidak dapat menumpang cache hangat
pekebun). Cache murni per proses: Flask produksi (5001) dan kandidat
(5002) terpisah total.

## Penyiapan (staging/produksi, atas persetujuan)

Urutan wajib: **migration aditif lebih dulu** (kompatibel kode lama),
baru kode baru aktif — global scope mengasumsikan kolom penanda ada.

```bash
php artisan migrate            # kolom is_akun_uji_chatbot + is_data_uji
php artisan chatbot:siapkan-akun-uji --izinkan-produksi   # idempoten
# isi id hasil cetakan ke .env: CHATBOT_UJI_USER_ID=<id>
php artisan config:clear
```

Seeder tidak didaftarkan di `DatabaseSeeder` dan kata sandi akun uji
acak panjang dirotasi setiap penyiapan (bukan untuk login manusia).
Jangan pernah menjalankan `db:seed` umum di produksi untuk keperluan ini.

## Rollback

1. Kosongkan `CHATBOT_UJI_USER_ID` (Uji Chatbot kembali menolak berjalan
   dengan pesan jelas; widget pekebun tidak terdampak).
2. Kembalikan kode ke commit sebelumnya.
3. Bila perlu, hapus baris data contoh + akun uji, baru jalankan
   `migrate:rollback` untuk migration penanda (menghapus kolom penanda
   sebelum data contoh dihapus akan membuat data contoh menjadi data
   biasa yang tampil di marketplace — jangan urutan itu).

## Batasan

- Jawaban uji memakai data contoh, bukan data nyata; modal menyatakannya
  eksplisit agar tidak disalahartikan sebagai data produksi/skripsi.
- Perbaikan ini tidak mengubah model kandidat/Dev2, SVM, preprocessing,
  threshold, dataset, atau knowledge base, dan tidak mengaktifkan
  kandidat apa pun.

## Perlindungan data asli (v2)

- Seeder **fail-closed dalam satu transaksi**: username/email akun uji
  yang sudah dipakai akun tanpa penanda uji membatalkan seluruh proses
  (akun asli tidak pernah diubah identitas/password/role-nya); akun uji
  lama hanya dipakai kembali bila username, email, role `pekebun`, dan
  penandanya persis terverifikasi. Setiap baris contoh yang sudah ada
  wajib milik akun uji dan berpenanda `is_data_uji` — benturan kode
  bibit/pohon atau identitas unik lain dengan data asli membatalkan
  proses tanpa menimpa baris mana pun, dan kegagalan di tengah jalan
  me-rollback utuh (tidak ada data sebagian). Kategori marketplace yang
  sudah ada dipakai apa adanya. Idempoten termasuk pada tanggal berbeda
  (identitas baris contoh tidak memuat tanggal).
- Penanda `is_data_uji`/`is_akun_uji_chatbot` **bukan fillable** dan
  ter-`guarded` pada model `$guarded=[]`; input pengguna biasa/mass
  assignment formulir umum tidak dapat memasangnya. Hanya seeder yang
  memasang lewat `forceFill` eksplisit.
- Akun uji **tidak dapat login manusia** melalui jalur mana pun: login
  web biasa, login OTP, API mobile, Google (web/mobile/tukar kode), dan
  pemulihan password (OTP tidak dibuat, kata sandi tidak diubah).
- Token uji dibatasi **efektif di backend** (`BatasiTokenChatbot`):
  token ber-ability `chatbot` dan token milik akun uji (abilities apa
  pun) hanya boleh `GET /api/chatbot/*`; operasi tulis dan endpoint
  lain ditolak 403. Token login pengguna asli dan widget pekebun tidak
  terpengaruh.
- Modal: pertanyaan tampil sekali bersama jawaban (textarea dikosongkan
  sesudah berhasil), Markdown jawaban (`**`, `##`) dirapikan menjadi
  teks biasa yang tetap di-escape — HTML mentah tidak dirender.
- Relevansi jawaban: slot mengenali "siap dipindah tanam" sebagai
  status `siap_tanam` dan fase pohon eksplisit (produktif/generatif/
  vegetatif) diteruskan ke endpoint `pertumbuhan?fase=` sehingga
  jawaban memimpin dengan jumlah fase/status yang ditanyakan, bukan
  sekadar total.
