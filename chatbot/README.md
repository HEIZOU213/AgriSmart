# Chatbot AgriSmart (salinan uji)

| Folder | Isi |
|---|---|
| `ml/` | Prapemrosesan, TF-IDF + SVM, penolakan pertanyaan di luar domain, evaluasi. Data di `ml/data/` adalah DRAF buatan AI, belum divalidasi tim. Latih: `cd ml && python train.py` (menghasilkan `ml/models/`, tidak di-commit). |
| `service/` | Layanan Flask `/chat` + widget. Lihat `service/README.md`. |
| `laravel/` | Panduan pemasangan endpoint, snippet, dan `tests/api_test.php` (hanya untuk salinan SQLite, menghapus isi tabel). Kodenya sendiri ada di `app/Http/Controllers/Api/ChatbotDataController.php`. |

Urutan: pasang endpoint Laravel, latih model (`ml/`), jalankan `service/`.

## Halaman web di AgriSmart

Kartu **Asisten Virtual** di `/portal` (pekebun) kini aktif dan membuka `/portal/asisten`. Browser berbicara ke Laravel
(sesi + CSRF); Laravel membuat token sementara di server dan meneruskan pertanyaan ke `service/`. Isi `CHATBOT_URL` di `.env`.
Detail dan catatan server (jangan pakai `php artisan serve` satu worker) ada di `laravel/INSTALL.md`.
Uji browser: `laravel/tests/web_e2e.js`.
