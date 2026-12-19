# Layanan chatbot (Flask)

Alur satu pertanyaan:

```
widget  --POST /chat (Bearer token pengguna)-->  Flask
Flask:  prapemrosesan -> TF-IDF -> SVM -> aturan tolak OOD (../ml/models/chatbot_model.joblib)
        |- di luar domain      -> jawaban "hanya bisa membantu seputar kebun durian" (tanpa panggilan ke Laravel)
        |- intent berbasis pengetahuan (cara_memilih_bibit, panduan_perawatan, panduan_umum_penyakit) -> GET /api/chatbot/knowledge/<intent>
        |      (knowledge base di basis data, cache CHATBOT_CACHE_TTL=60 dtk; bila kosong/tidak terjangkau: teks cadangan knowledge_id.json)
        |- intent lain         -> GET /api/chatbot/<modul> ke Laravel dengan token pengguna yang sama -> jawaban teks
```

| Intent | Endpoint Laravel | Parameter yang diekstrak dari kalimat |
|---|---|---|
| `stok_bibit` | `/bibit` | `varietas`, `status` |
| `status_pertumbuhan` | `/pertumbuhan` | `kode_pohon` |
| `jadwal` | `/jadwal` | `rentang`, `status`, `kata` (bentuk dasar + bentuk asli, mis. `pupuk,pemupukan`) |
| `operasional` | `/operasional` | `bagian` |
| `harga_produk`, `stok_produk` | `/produk` | `q`, `urut`, `stok`, `tipe_produk`, `milik_saya` |
| `identifikasi_gejala`, `panduan_umum_penyakit` | `/hama-penyakit` (stub) | - |

## Menjalankan

```bash
pip install -r requirements.txt -r ../ml/requirements.txt
# model harus sudah dilatih: (cd ../ml && python train.py)
export LARAVEL_URL=http://127.0.0.1:8000
python app.py                              # http://127.0.0.1:5000/demo untuk mencoba widget
# produksi: gunicorn -w 2 -b 127.0.0.1:5000 'app:create_app()'   (di belakang HTTPS / reverse proxy)
```

Variabel lingkungan: `LARAVEL_URL`, `CHATBOT_ML_DIR` (default `../ml`), `CHATBOT_ALLOWED_ORIGIN` (asal widget
bila beda domain; kosong = CORS mati), `CHATBOT_RATE_PER_MIN` (default 20 per token), `LARAVEL_TIMEOUT` (detik, default 5),
`CHATBOT_LOG_TEXT=1` (catat teks pertanyaan; default TIDAK dicatat), `CHATBOT_DEBUG=1` (sertakan detail klasifikasi di respons).

## Memasang widget di AgriSmart

```html
<link rel="stylesheet" href="https://HOST-CHATBOT/static/widget.css">
<script src="https://HOST-CHATBOT/static/widget.js"></script>
<script>Chatbot.init({endpoint: "https://HOST-CHATBOT/chat", getToken: () => TOKEN_SANCTUM_PENGGUNA});</script>
```

**Perlu disepakati dengan tim:** dari mana widget web mendapat token Sanctum pengguna yang sedang login. Aplikasi
mobile sudah punya `POST /api/login` yang mengembalikan token. Untuk web berbasis sesi, salah satu caranya:
saat halaman dirender, server membuat token khusus chatbot (`$user->createToken('chatbot')`) dan menaruhnya di JS.
Jangan memakai satu token admin/layanan bersama: isolasi data antar pekebun bergantung pada token milik penanya.
Bila widget dan Flask beda domain, isi `CHATBOT_ALLOWED_ORIGIN`.

## Keamanan yang sudah ada

- Token hanya diteruskan ke Laravel, tidak disimpan dan tidak dicatat di log. Bentuknya divalidasi (`^[A-Za-z0-9|_-]{10,200}$`).
- Parameter ke Laravel hanya dari ekstraksi berbasis aturan/daftar putih; teks pengguna tidak pernah diteruskan mentah.
- Batas pesan 300 karakter dan badan permintaan 4 KB; batas laju per token (hash) di Flask, selain 30/menit di Laravel.
- Respons galat tidak membocorkan detail internal; galat tak terduga dijawab 500 generik dan dicatat di log server.
- Widget memakai `textContent` (bukan `innerHTML`) dan halaman statis diberi CSP ketat. CORS mati kecuali diisi.
- `Cache-Control: no-store` pada `/chat`; `allow_redirects=False` pada pemanggilan Laravel (302 ke /login dianggap "tidak berhak").

## Catatan jujur

- Intent `cara_memilih_bibit`, `panduan_perawatan`, dan `panduan_umum_penyakit` dijawab dari tabel `chatbot_knowledge_base` (diubah admin lewat
  `/admin/chatbot`); `knowledge_id.json` hanya teks **cadangan** bila baris KB belum ada atau Laravel tidak terjangkau. Isinya **draf umum, harus
  dilengkapi dan divalidasi tim/ahli budidaya**. Endpoint knowledge dan `/mapping` juga memeriksa token (role pekebun).
- **Format teks knowledge base per topik** (`kb_bagian.py`): satu teks KB boleh berisi bagian `[umum]` (jawaban bila tidak ada topik cocok)
  dan bagian `[kata: jarak tanam, jarak antar]` (dipilih bila pertanyaan memuat salah satu kata/frasa; kata tunggal boleh berawalan
  di-/me-/ber-/ter-, dst.). Teks tanpa penanda tampil utuh seperti biasa. Admin dapat mengedit format ini di `/admin/chatbot` (maks. 12.000 karakter).
  `ChatbotSeeder` mengisi KB dari `knowledge_id.json` dan memperbarui baris yang masih berisi draf awal lama; baris yang sudah diedit admin tidak ditimpa.
- **Gaya jawaban dan format tampilan:** jawaban ditulis dengan kalimat pendek dan santai (tetap sopan, memakai "Anda"). Widget memahami format ringan:
  `- poin`, `1. langkah`, `## Subjudul`, dan `**tebal**` (semua dirender sebagai node teks, bukan HTML, jadi aman dari XSS). Jawaban dari data
  (`answers.py`) memakai format yang sama: angka penting ditebalkan, rincian dibuat poin. Pesan galat dan penolakan juga dibuat ramah.
- `identifikasi_gejala` tetap bukan diagnosis: jawabannya informasi umum penyebab gejala dari KB, ditambah catatan bahwa modul hama dan penyakit belum tersedia.
- Pemetaan intent -> endpoint dibaca dari `chatbot_intent_api_mapping` (`GET /api/chatbot/mapping`), tetapi hanya endpoint yang pemformatnya ada
  di kode (`bibit, pertumbuhan, jadwal, operasional, produk, hama-penyakit`) yang diterima; nilai lain (mis. `../`) diabaikan. Intent baru
  yang ditambah admin baru dikenali setelah model dilatih ulang.
- Pertanyaan in-domain tertentu masih bisa ditolak model (mis. "barang di gudang yang hampir habis" jatuh ke fallback);
  itu harga dari penolakan OOD dan akan berubah dengan data nyata.
- Ekstraksi parameter berbasis aturan: varietas dikenali dari daftar di `slots.py`, kode pohon dari pola huruf+angka.
  Kalimat yang tidak mengikuti pola tetap dijawab, tetapi tanpa filter (mis. semua jadwal, bukan jadwal tertentu).
- Belum diuji: MySQL produksi, banyak pengguna bersamaan, dan batas laju di banyak proses gunicorn (penghitung ada di memori per proses).

## Pengujian

```bash
# Laravel salinan (SQLite, tiga perubahan sudah ditempel, data uji dari laravel-chatbot-api/tests/api_test.php), lalu:
python tests/e2e_test.py --chat http://127.0.0.1:5000 --tokens tokens.json   # harus: HASIL: 51 lulus, 0 gagal
```
Jalankan Flask dengan `CHATBOT_RATE_PER_MIN=1000` dan limiter Laravel dilonggarkan pada salinan uji agar banyaknya
pertanyaan uji tidak memicu 429 yang tidak diinginkan.
- **Pencarian produk per kategori marketplace:** "harga durian" hanya menampilkan kategori Buah Durian (slug `buah-durian`), "harga bibit durian" kategori `bibit-durian`,
  "harga dodol/olahan durian" kategori `produk-turunan-durian`; "harga pupuk durian" dicari berdasar nama saja. Endpoint `/api/chatbot/produk?kategori=` hanya menerima tiga slug itu
  (nilai lain ditolak 422). Kata pada `q` dicari satu per satu (semua kata harus ada di nama produk). Jika slug kategori di database Anda berbeda, ubah daftar di `slots.py` (`_kategori_produk`) dan validasi `kategori` di `ChatbotDataController`.

