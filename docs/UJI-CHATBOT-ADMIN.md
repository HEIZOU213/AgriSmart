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
   (.env); browser tidak pernah memilihnya. Nilai wajib **bilangan
   bulat positif yang valid** (digit desimal murni; `1.5`, `1e3`, `+5`,
   spasi, kosong, nol/negatif ditolak). Identitas yang sama dipakai
   konsisten controller panel, `ChatbotUjiKonteks`, middleware token,
   dan endpoint data: ID persis konfigurasi + role tepat `pekebun` +
   penanda `is_akun_uji_chatbot`. Akun berpenanda uji dengan ID
   berbeda dari konfigurasi **ditolak di semua endpoint API**
   (termasuk `/api/chatbot/*`), bukan diperlakukan sebagai pekebun
   biasa. Tidak tersedia/tidak valid berarti uji berhenti **sebelum**
   token dibuat dan sebelum HTTP dikirim, dengan pesan jelas. Tidak
   ada fallback ke token admin, pekebun asli, atau akun berpenanda lain.
   Produk contoh dalam konteks uji dibatasi `is_data_uji=true` **dan**
   `user_id` persis akun uji terkonfigurasi.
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

## Deployment (staging/produksi, atas persetujuan)

Perubahan ini menyentuh **dua sisi dari commit yang sama**; keduanya
wajib dipasang dari commit hasil merge yang sama persis:

**A. Laravel di DomaiNesia** — urutan wajib: **migration aditif lebih
dulu** (kompatibel kode lama), baru kode baru aktif — global scope
mengasumsikan kolom penanda ada.

```bash
php artisan migrate            # kolom is_akun_uji_chatbot + is_data_uji
php artisan chatbot:siapkan-akun-uji --izinkan-produksi   # idempoten
# isi id hasil cetakan ke .env: CHATBOT_UJI_USER_ID=<id bilangan bulat positif>
php artisan config:clear       # atau config:cache ulang sesudah .env final
```

**B. Flask kandidat di Tencent** — kode `chatbot/service/`
(`app.py`, `answers.py`, `slots.py`) berubah pada commit yang sama
(cache konteks token+hash, slot relevansi). Restart service kandidat
**saja tidak cukup**: pasang berkas terbaru dari commit yang sama ke
direktori layanan kandidat yang **benar-benar dipakai unit aktif**.
Verifikasi dulu direktori aktualnya, jangan mengasumsikan:

```bash
systemctl cat agrismart-chatbot-kandidat   # WorkingDirectory + ExecStart aktual
# salin chatbot/service/{app.py,answers.py,slots.py} dari commit sama
# ke WorkingDirectory tersebut (backup berkas lama dulu, checksum cocok)
systemctl restart agrismart-chatbot-kandidat   # HANYA unit kandidat 5002
curl -s http://127.0.0.1:5002/health           # hash kandidat tetap sama
```

Port 5000 (model lama) dan 5001 (Dev2 produksi) **tidak diubah dan
tidak di-restart**; direktori model aktif/arsip Dev2 tidak disentuh.
Sesudah kedua sisi terpasang, verifikasi panel Uji Chatbot (pertanyaan
harga Musang King menjawab dari data contoh), marketplace publik tanpa
produk contoh, dan widget pekebun asli tetap berfungsi.

Seeder tidak didaftarkan di `DatabaseSeeder` dan kata sandi akun uji
acak panjang dirotasi setiap penyiapan (bukan untuk login manusia).
Jangan pernah menjalankan `db:seed` umum di produksi untuk keperluan ini.

## Rollback ke kode sebelum PR #12

**Arsipkan audit contoh sebelum mengaktifkan kode lama.** Kode lama
mengabaikan kolom `is_data_uji`. Di staging, delapan baris audit contoh
muncul kembali dalam CSV dan memicu peringatan penghapusan massal palsu.
Jumlah baris dapat berbeda di produksi.

1. **Amankan kondisi awal.** Jeda deployment otomatis, aktifkan mode
   pemeliharaan dan hentikan sementara proses yang menulis data terkait.
   Cadangkan database, aplikasi, konfigurasi dan berkas Flask kandidat.
   Verifikasi checksum dan pastikan salinan dapat dipulihkan. Catat ID
   akun uji dari `CHATBOT_UJI_USER_ID`, periksa peran dan penandanya,
   lalu rekam jumlah dan isi data operasional sebagai pembanding.
2. **Nonaktifkan pengujian.** Kosongkan `CHATBOT_UJI_USER_ID`, perbarui
   cache konfigurasi dan cabut token milik akun uji terverifikasi.
3. **Bersihkan data contoh.** Dalam transaksi, hapus hanya data
   berpenanda uji milik akun tersebut pada 12 tabel terkait, kemudian
   akun uji. Periksa relasi yang terhapus otomatis. Batalkan transaksi
   jika kepemilikan meragukan atau data asli terdampak. Biarkan trigger
   audit aktif. Setelah transaksi selesai, hitung ulang audit contoh
   karena pembersihan dapat menghasilkan catatan DELETE baru.
4. **Siapkan arsip privat di luar transaksi pemindahan.** Buat
   `audit_trail_arsip_uji` dengan `CREATE TABLE ... LIKE audit_trail`
   jika belum ada. Jika sudah ada, pertahankan isinya dan periksa
   kompatibilitas kolom serta kunci. Pastikan kedua tabel mendukung
   transaksi. MariaDB melakukan commit implisit pada `CREATE TABLE`.
   Selesaikan seluruh perubahan skema sebelum memulai transaksi berikut.
5. **Pindahkan riwayat tanpa kehilangan catatan.** Dalam satu transaksi
   baru pada koneksi yang sama, kunci dan catat ID baris
   `audit_trail.is_data_uji = 1`, termasuk yang `user_id`-nya sudah
   NULL. Pastikan semuanya mutasi contoh yang terverifikasi. Jangan
   pindahkan aktivitas autentikasi, keamanan atau isi `audit_logs` MNJ.
   Salin seluruh kolom beserta ID asli ke arsip. Cocokkan jumlah, ID dan
   isi setiap baris. Hanya setelah cocok, keluarkan dari tabel aktif
   baris dengan ID yang sama dan penanda uji yang masih aktif. Periksa
   jumlah yang dipindahkan, sisa audit contoh nol dan data operasional
   tetap utuh sebelum commit. Jika ada benturan ID, selisih atau galat,
   lakukan rollback transaksi dan tetap dalam mode pemeliharaan.
6. **Pulihkan aplikasi.** Pastikan data contoh tidak tersisa di tabel
   operasional. Kembalikan Laravel beserta patch hosting dan berkas Flask
   kandidat dari backup yang sesuai. Perbarui cache dan restart hanya
   unit kandidat 5002. Pertahankan kedua migrasi aditif secara default.
   Jangan membatalkan migrasi audit selama trigger masih bergantung
   pada kolom terkait. Jika pemulihan skema diperlukan, uji terpisah
   dengan urutan 000002 lalu 000001 dan pertahankan arsip.
7. **Verifikasi sebelum membuka akses.** Dengan kode lama, periksa
   daftar, detail, pencarian, statistik, CSV, dashboard, peringatan,
   marketplace dan widget. Pastikan audit keamanan tetap tersedia dan
   baris contoh tidak terlihat. Jika verifikasi gagal, pertahankan
   mode pemeliharaan dan gunakan backup terverifikasi. Setelah lulus,
   buka akses dan periksa kembali situs. Biarkan GitHub-watch dijeda.

Untuk mengembalikan riwayat contoh, tunggu hingga skema dan kode yang
menyaring audit uji aktif kembali. Gunakan transaksi, periksa konflik ID,
pertahankan penanda dan cocokkan isi dengan arsip sebelum commit.
Jangan menimpa riwayat yang sudah ada.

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


## Isolasi Audit Trail (v4)

Trigger audit pembibitan menulis baris `audit_trail` untuk data contoh
tanpa identitas uji; filter `user_id` saja tidak cukup karena aktor sesi
bisa admin penyiap seeder dan FK `user_id` ON DELETE SET NULL
menghilangkan pemilik saat akun uji dihapus. Migration aditif
`2026_12_23_000002` menambah `audit_trail.is_data_uji` (default false,
berindeks), backfill baris mutasi terbukti contoh, dan trigger
`BEFORE INSERT` yang menandai mutasi INSERT/UPDATE/DELETE dari bibit
berpenanda uji atau aktor akun uji. Trigger audit lama tidak
dinonaktifkan, riwayat tidak dihapus, dan `audit_trail` tidak memiliki
rantai hash (rantai hash ada di `audit_logs` modul MNJ, tidak disentuh).
Model `AuditTrail` memakai global scope operasional sehingga daftar,
statistik, pencarian, ekspor standar, dashboard, dan deteksi
mencurigakan tidak memuat aktivitas contoh; penelusuran pengujian
terpisah lewat `?sumber=pengujian`/`?sumber=semua` (admin-only) atau
scope `hanyaDataUji()`. Aktivitas LOGIN/LOGIN_GAGAL/RESET_PASSWORD/
AKSES/LOGOUT tidak ditandai, termasuk percobaan akses tidak sah pada
akun uji, agar tetap tercatat dan tertinjau.
