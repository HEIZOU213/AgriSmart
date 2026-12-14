# AgriSmart — Sistem Informasi Perkebunan Durian Terintegrasi

Aplikasi web (Laravel) untuk pengelolaan kebun durian: pembibitan dan pertumbuhan, jadwal perawatan, operasional (lahan, panen, biaya, stok),
marketplace, IoT (sensor dan pompa), edukasi, serta **Asisten Virtual (chatbot NLP, SVM)** yang menjawab pertanyaan pekebun dari data kebunnya sendiri.

## Struktur singkat

| Folder | Isi |
|---|---|
| `app/Http/Controllers/` | Dikelompokkan per modul: `ADM` (admin), `PUB` (halaman publik), `PMB` (pembibitan), `PTB` (pertumbuhan), `MNJ` (manajemen/operasional), `MKP` (marketplace), `IOT`, `AUTH`, `Api` (REST + aplikasi mobile), `Portal` (widget asisten) |
| `chatbot/` | Chatbot: `ml/` (pelatihan model TF-IDF + SVM), `service/` (layanan Flask), `uji-keamanan/`, dokumentasi |
| `public/chatbot/` | Widget chat (JS/CSS) yang tampil di halaman pekebun setelah login |
| `deploy/` | Contoh konfigurasi Nginx dengan header keamanan |
| `tests/` | Tes PHPUnit (Feature/Unit) |

## Menjalankan secara lokal

```
composer install
cp .env.example .env && php artisan key:generate     # isi DB_* di .env
php artisan migrate
npm install && npm run build
php artisan serve --port=8000
```

Chatbot berjalan sebagai layanan terpisah dan butuh model yang sudah dilatih; panduan lengkap (Windows/XAMPP, dua server Laravel,
antrean Latih Model) ada di [`chatbot/UJI-LOCALHOST.md`](chatbot/UJI-LOCALHOST.md).

## Dokumentasi chatbot

- [`chatbot/README.md`](chatbot/README.md) — gambaran komponen, kinerja, dan cara menjalankan
- [`chatbot/ml/README.md`](chatbot/ml/README.md) — data, pelatihan, evaluasi, penolakan di luar topik (OOD)
- [`chatbot/service/README.md`](chatbot/service/README.md) — layanan Flask dan variabel lingkungan
- [`chatbot/laravel/INSTALL.md`](chatbot/laravel/INSTALL.md) — letak kode di Laravel dan endpoint `/api/chatbot/*`
- [`chatbot/AUDIT-KEAMANAN.md`](chatbot/AUDIT-KEAMANAN.md) — hasil audit dan uji keamanan

## Tes

```
php artisan test                                   # PHPUnit
python3 chatbot/uji-keamanan/uji_keamanan.py       # uji keamanan kotak-hitam (instance lokal/uji saja)
```

## Lisensi

Dibangun di atas [Laravel](https://laravel.com) (lisensi MIT).
