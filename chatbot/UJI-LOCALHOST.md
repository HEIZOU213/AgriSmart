# Menguji chatbot di localhost

Butuh: PHP 8.2+ & Composer, Node.js (untuk `npm run build`), Python 3.10-3.12, dan database AgriSmart Anda yang sudah jalan
(MySQL/Laragon/XAMPP). Versi ini **menambah 6 tabel baru** (berawalan `chatbot_`; tidak mengubah tabel yang ada) lewat `php artisan migrate`. Uji di database salinan/pengembangan Anda dulu.

## 1. Laravel (AgriSmart)
```bash
composer install
cp .env.example .env            # lewati bila .env Anda sudah ada
php artisan key:generate        # lewati bila sudah ada
npm install && npm run build
```
Tambahkan ke `.env`:
```
CHATBOT_URL=http://127.0.0.1:5000
```
Lalu:
```bash
php artisan config:clear && php artisan route:clear
php artisan migrate                              # membuat 6 tabel chatbot_*
php artisan db:seed --class=ChatbotSeeder        # isi intent, 3.191 pertanyaan draf, knowledge base, pemetaan (aman diulang)
```
Cek `php artisan route:list --path=chatbot` (8 rute), `php artisan route:list --path=asisten` (4 rute), dan `--path=admin/chatbot` (16 rute).

## 2. Model + layanan Flask
```bash
cd chatbot/ml
python -m venv .venv
# Windows: .venv\Scripts\activate      Linux/Mac: source .venv/bin/activate
pip install -r requirements.txt
python train.py                  # membuat models/chatbot_model.joblib (sekitar 1 menit)

cd ../service
pip install -r requirements.txt
```
Jalankan Flask (ganti nilai bila port Anda beda; lihat langkah 3 untuk alasan port 8001):
```bash
# Linux/Mac
LARAVEL_URL=http://127.0.0.1:8001 python app.py
# Windows (cmd)
set LARAVEL_URL=http://127.0.0.1:8001 && python app.py
# Windows (PowerShell)
$env:LARAVEL_URL="http://127.0.0.1:8001"; python app.py
```

## 3. Jalankan Laravel dengan DUA server (penting)
`php artisan serve` hanya melayani satu permintaan sekaligus. Saat Anda bertanya, Laravel menunggu Flask, dan Flask
menelepon balik ke Laravel; kalau keduanya di server yang sama, terjadi macet dan chatbot menjawab "tidak tersedia".
Solusi paling mudah di lokal: dua server dari folder proyek yang sama (kode dan database sama).
```bash
php artisan serve --port=8000    # untuk browser Anda
php artisan serve --port=8001    # khusus panggilan balik dari Flask (LARAVEL_URL di atas)
```
(Dengan Apache/Nginx + PHP-FPM, misalnya Laragon atau XAMPP, cukup satu server; isi `LARAVEL_URL` dengan alamat itu.)

## 4. Coba
1. Buka `http://127.0.0.1:8000/login`, masuk sebagai akun **pekebun**.
2. Di `/portal` (dan di semua halaman modul portal) muncul tombol hijau **Asisten Virtual** di pojok kanan bawah. Klik tombol itu,
   atau klik kartu **Asisten Virtual** di `/portal`, untuk membuka widget.
3. Tanya misalnya: "Berapa stok bibit siap tanam?", "Jadwal pemupukan minggu ini", "Berapa biaya operasional bulan ini?",
   "Berapa harga durian musang king?", "Bagaimana cara memilih bibit yang bagus?". Pertanyaan di luar topik (mis. resep) dijawab fallback.
   Isi jawaban mengikuti data di database Anda; bila modulnya kosong, jawabannya "belum ada data".
   Di bawah tiap jawaban ada baris kecil "Topik: ... · Keyakinan: NN%".
4. Klik **Riwayat** di kepala widget untuk melihat percakapan sebelumnya; **Baru** memulai percakapan baru. Widget juga muncul di
   halaman `/petani/...` (dashboard, produk, pesanan), bukan hanya `/portal`.
5. Panel admin: masuk sebagai **admin** (`/master-control/masuk`), menu **Chatbot**: kelola intent, dataset pertanyaan, knowledge base, dan
   ekspor CSV. Ubah teks knowledge base "cara_memilih_bibit", tunggu ±1 menit, lalu tanyakan lagi di widget (jawaban ikut berubah).
   Perubahan dataset/intent baru dipakai model setelah dilatih ulang (`cd chatbot/ml && python train.py --data-dir <folder-hasil-ekspor>`).

## Bila bermasalah
| Gejala | Penyebab umum |
|---|---|
| "Asisten Virtual sedang tidak tersedia" | Flask belum jalan, atau `CHATBOT_URL` salah |
| "Layanan data sedang tidak tersedia" | Flask tidak bisa menjangkau Laravel: `LARAVEL_URL` salah, atau macet satu worker (lihat langkah 3) |
| "Data ini hanya dapat diakses oleh akun yang berhak" | Login bukan sebagai pekebun |
| Halaman portal 419 saat bertanya | Sesi habis; muat ulang halaman |
| Login ditolak berkali-kali | Pembatas login bawaan (5/menit); tunggu semenit |
| `ModuleNotFoundError` saat `python app.py` | Jalankan dari folder `chatbot/service` dan pastikan `train.py` sudah dijalankan |
