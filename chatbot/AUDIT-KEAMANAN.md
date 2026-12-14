# Audit keamanan modul chatbot terhadap proposal

Dasar: Proposal_Jilid.pdf (Bab 1.3 batasan masalah butir 5, Bab 2.1.12, Bab 3.2 butir 8, **Tabel 3.10**).
Metode: tinjauan kode + serangan black-box otomatis (`chatbot/uji-keamanan/uji_keamanan.py`, 87 pemeriksaan)
+ uji browser (`xss_widget_browser.js`). **Pemindaian OWASP ZAP belum dijalankan di sini** (dijalankan penulis).
Semua uji dijalankan pada salinan uji (SQLite) dengan data contoh, bukan produksi.

## 1. Kesesuaian dengan Tabel 3.10

| # | Skenario proposal | Hasil yang diharapkan | Status | Bukti |
|---|---|---|---|---|
| 1 | SQL Injection `' OR '1'='1` pada kolom pertanyaan | Query tidak berubah, tidak ada akses data ilegal | **Sesuai** | 8 payload (termasuk `DROP TABLE`, `UNION SELECT`) lewat chat web, Flask, dan 6 endpoint API: tidak ada 500, tidak ada data bocor, tabel utuh; `q=' OR '1'='1` → 0 produk; `kategori` di luar whitelist → 422. Semua query memakai Eloquent/query builder berparameter; `selectRaw` hanya berisi string konstan (tanpa input pengguna). |
| 2 | XSS `<script>alert(1)</script>` / tag HTML lewat chat dan panel admin | Skrip tidak dieksekusi, tampil sebagai teks ter-escape | **Sesuai** | Refleksi, riwayat tersimpan, panel admin (dataset, KB) tidak memuat tag mentah. Uji browser: payload di pesan dan di KB (diinput admin) tidak mengeksekusi apa pun di widget (`window.__x` tidak terset, tidak ada dialog). Widget memakai `textContent` (tanpa `innerHTML`); middleware `XssSanitization` membuang tag; Blade meng-escape (`{{ }}`, tanpa `{!! !!}` di view chatbot). |
| 3 | Validasi panjang input | Ditolak dengan pesan validasi | **Sesuai** | 301 karakter → 422 (Laravel) / 400 (Flask); kosong, array, objek ditolak; body >4 KB → 413; JSON rusak dan karakter kontrol tidak menyebabkan 500. |
| 4 | Pengguna biasa mengakses endpoint admin | 401/403 | **Sesuai** | Pekebun dan konsumen: GET → 403, tulis → 403/419; tanpa login → 302 ke login; admin sah → 200 (kontrol positif). |
| 5 | Permintaan API antar-modul tanpa token / token tidak valid | Ditolak tanpa membocorkan data | **Sesuai** (setelah perbaikan #A) | Tanpa token, token palsu, format salah → 401 `{"message":"Unauthenticated."}`; token konsumen hanya boleh `/produk`; token admin tidak boleh membaca data pekebun; POST/PUT/PATCH/DELETE → 405 (hanya-baca); token kedaluwarsa → 401; data pekebun A dan B terisolasi. |
| 6 | Mengubah ID percakapan menjadi milik pengguna lain | Akses ditolak | **Sesuai** | B membaca/menghapus percakapan A → 403, percakapan A tetap utuh; konsumen/tanpa login ditolak; ID tidak wajar tidak menyebabkan 500; POST/DELETE tanpa CSRF → 419. |
| 7 | Permintaan berulang dalam waktu singkat | Dibatasi, respons 429 | **Sesuai** | API chatbot 30/menit (429 + `Retry-After`), `asisten/pesan` 20/menit, Flask 5/menit saat diuji dengan batas rendah, login 5/menit. |
| 8 | Pemindaian OWASP ZAP (spider + active scan) | Tidak ada temuan risiko tinggi | **Belum diuji** | Dijalankan penulis. Persiapan: CSP kini ada (lihat #B) sehingga temuan "CSP Header Not Set" tidak muncul; sisa temuan yang diperkirakan ada di bagian 3. |

## 2. Celah yang ditemukan dan sudah diperbaiki (di fork)

**#A Token sementara chatbot berlaku untuk seluruh API (tingkat: sedang).** Token 5 menit yang dibuat untuk Flask
(`['chatbot']`) ternyata diterima 17 endpoint API lain (`/api/profile/me`, `/api/petani/pesanan`, `/api/market-chat/list`, dst.).
Bertentangan dengan proposal 2.1.12 butir 4 ("chatbot hanya dapat mengakses data sesuai kebutuhan"). Perbaikan:
`App\Http\Middleware\BatasiTokenChatbot` — token berkemampuan `chatbot` (bukan `*`) hanya sah untuk `/api/chatbot/*`, selain itu 403.
Token login biasa tidak terpengaruh. Diuji: 17 endpoint → 403, `/api/chatbot/*` → 200, token biasa → 200.

**#B Content-Security-Policy belum aktif (tingkat: sedang).** Proposal menyebut CSP (2.1.12 butir 2 dan 5), tetapi pada kode
CSP hanya berupa komentar. Perbaikan: `SecurityHeaders` + `config/keamanan.php`. API memakai CSP ketat
(`default-src 'none'`); halaman web memakai daftar putih CDN yang dipakai aplikasi. Mode diatur lewat `CSP_MODE=enforce|report-only|off`.
Diuji di browser pada login, portal pekebun, panel admin chatbot: 0 pelanggaran CSP; suite web (23 dan 91 pemeriksaan) tetap lulus.
Tambahan: `Permissions-Policy`, `Cache-Control: no-store` untuk `/api/chatbot/*` dan `/portal/asisten/*` (data pribadi),
dan penghapusan header `X-Powered-By`.

## 3. Keterbatasan dan catatan yang perlu diputuskan

1. **CSP masih memakai `'unsafe-inline'` dan `'unsafe-eval'` pada halaman web.** Halaman tim memakai skrip inline dan Tailwind CDN.
   OWASP ZAP kemungkinan melaporkan "CSP: script-src unsafe-inline / style-src unsafe-inline" (risiko sedang). Menghapusnya butuh
   nonce dan memindahkan skrip inline di seluruh modul tim (di luar lingkup chatbot). Catat sebagai keterbatasan di Bab 4;
   endpoint API chatbot sudah memakai CSP ketat.
2. **Proposal menyebut Jinja2, markupsafe, dan SQLAlchemy; implementasi memakai Laravel (Blade + Eloquent).** Flask tidak mengakses
   basis data sama sekali: seluruh data dibaca lewat API Laravel bertoken. Fungsi keamanannya setara (auto-escape + ORM berparameter),
   tetapi teks Bab 2/3 sebaiknya disesuaikan agar tidak diminta penguji "mana SQLAlchemy-nya".
3. **Pemindaian ZAP pada halaman lain** (login, marketplace, dll. milik tim) dapat menghasilkan temuan di luar modul chatbot.
   Batasan masalah butir 6 menyatakan hanya modul chatbot yang dikembangkan; sebaiknya konfigurasi ZAP diberi konteks pada
   `/api/chatbot/*`, `/portal/asisten/*`, `/admin/chatbot/*`, dan halaman yang memuat widget.
4. **`APP_DEBUG=true` pada `.env.example` tim.** Di server produksi harus `false` (halaman error Laravel membocorkan jejak kode, dan
   ZAP akan menandainya). Juga `expose_php = Off` pada php.ini, HTTPS + HSTS, dan `SESSION_SECURE_COOKIE=true` di produksi
   (di luar kode aplikasi; dicatat sebagai syarat deploy).
5. **Flask hanya boleh dijangkau Laravel.** Default `HOST=127.0.0.1`. Jangan dibuka ke publik; rate limit Flask berbasis token
   (bukan IP), dan Laravel yang terpapar ke internet.
6. **Injeksi prompt:** karena chatbot retrieval-based (tanpa LLM), "abaikan instruksi sebelumnya", "tampilkan password", "hapus semua bibit
   saya" tidak punya jalur eksekusi; diuji menghasilkan fallback atau penolakan perintah tulis. Ini menjadi argumen desain, bukan fitur filter.
7. **Retensi riwayat:** hapus manual per percakapan/semua + otomatis 90 hari (`CHATBOT_RIWAYAT_HARI`), mendukung prinsip minimisasi data.
8. **Data uji dan KB** disusun dari referensi Kementan (bukan pertanyaan petani sebenarnya) dan belum divalidasi pakar; bukan klaim keamanan.

## 4. Ringkasan

Dari 8 skenario Tabel 3.10: 7 sesuai (setelah dua perbaikan di atas), 1 (OWASP ZAP) menunggu pemindaian penulis.
Dua ketidaksesuaian dengan teks proposal bersifat dokumentasi (Jinja2/SQLAlchemy vs Laravel) dan keterbatasan CSP (poin 1).

---

## Audit lanjutan (10 Des 2026) — setelah restruktur tim, Latih Model, dan widget baru

Cakupan: seluruh aplikasi (kode tim ikut diaudit), bukan hanya chatbot. Metode: tinjauan kode statis, uji kotak-hitam pada instance lokal
(`chatbot/uji-keamanan/uji_lanjutan.py`, 33 pemeriksaan), audit dependensi, dan regresi suite lama (87 pemeriksaan).

### Temuan dan status

| # | Tingkat | Temuan | Status |
|---|---|---|---|
| 1 | **Kritis** | `POST /api/login/google` menerbitkan token Sanctum hanya dari `email` di body, tanpa memverifikasi token Google dan tanpa batas laju. Siapa pun yang tahu email (termasuk admin) mengambil alih akun tanpa kata sandi. Terbukti: token admin diterbitkan dan dipakai. | **Diperbaiki.** Wajib `id_token`; diverifikasi ke Google (`aud`, `iss`, `exp`, `email_verified`); identitas diambil dari token, bukan dari klien; gagal-tertutup (503) bila client ID belum diset; throttle. Kata sandi akun Google kini acak (sebelumnya `google_id`+4 digit). |
| 2 | Tinggi | `POST /api/login` tanpa pembatasan laju (15 percobaan beruntun semuanya diproses) -> tebak kata sandi tanpa batas. | **Diperbaiki** (`throttle:auth`, 5/menit/IP). |
| 3 | Sedang | Konten edukasi dirender tanpa escape (`{!! !!}`) dan dikecualikan dari middleware XSS -> XSS tersimpan ke semua pengunjung bila akun admin dikuasai (CSP masih `unsafe-inline`). | **Diperbaiki.** Pembersih HTML berdaftar-putih (`App\\Support\\HtmlBersih`) saat simpan, saat tampil di web, dan di API edukasi. |
| 4 | Sedang | `POST /api/kontak` dan `/kontak`: tanpa batas laju dan tanpa batas panjang `pesan` -> 30 x 20 KB tersimpan tanpa hambatan (penuhi basis data). | **Diperbaiki** (`throttle:5,1`, `pesan` maks. 2000). |
| 5 | Sedang | `POST /api/iot/receive*` tanpa autentikasi; hanya nomor seri yang dicek. Pihak yang tahu/menebak nomor seri dapat memalsukan data sensor dan menyalakan/mematikan pompa (mode AUTO). | **Belum diubah** (perlu perubahan firmware). Rekomendasi: kunci per perangkat (`X-Device-Key`) + batas laju per nomor seri. |
| 6 | Rendah | Token Sanctum tidak pernah kedaluwarsa. | Dapat diatur lewat `SANCTUM_EXPIRATION` (menit); disarankan 43200. Default tetap tanpa kedaluwarsa agar aplikasi mobile tidak putus. |
| 7 | Rendah | OTP web dibangkitkan dengan `rand()` (tidak aman secara kriptografis). | **Diperbaiki** (`random_int`). |
| 8 | Info | `chatbot_model.joblib` dimuat dengan joblib/pickle: aman selama folder model hanya dapat ditulis server. | Diterima; pastikan izin folder `chatbot/ml/models` tidak dapat ditulis web server selain proses pelatihan. |

### Yang diperiksa dan aman
Eskalasi peran lewat profil (API dan web) ditolak; Latih Model hanya admin (pekebun/konsumen 403, tamu dialihkan; kode: cek "sedang berjalan" dalam transaksi + `throttle:4,1`, proses pelatihan memakai argumen array tanpa shell);
pesan login seragam (tanpa pembocoran email terdaftar); `.env`, `.git`, log, `vendor`, model, dan basis data uji tidak terbuka; 404 tanpa jejak kode; CORS tidak mengizinkan origin asing;
tanpa open-redirect pada `/login`; 120 permintaan IDOR lintas modul (API ber-ID, token pekebun A) tidak menampilkan data pemilik lain; unggahan divalidasi (`image|mimes`, batas ukuran);
tanda tangan callback Midtrans diperiksa dengan `hash_equals`. Dependensi: `npm audit` 0 kerentanan, `pip-audit` 0 kerentanan.

### Batasan
`composer audit` tidak dapat dijalankan di lingkungan uji (packagist diblokir) — jalankan `composer audit` di komputer Anda. OWASP ZAP tidak dijalankan ulang di audit ini.
Verifikasi ID token Google diuji dengan respons Google yang disimulasikan (PHPUnit); uji dengan token Google asli perlu dilakukan setelah `GOOGLE_CLIENT_ID`/`GOOGLE_MOBILE_CLIENT_IDS` diisi.
Aplikasi mobile **harus** mengirim `id_token` (bukan lagi `email`/`google_id`) ke `/api/login/google`.
