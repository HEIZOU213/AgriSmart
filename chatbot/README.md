# Chatbot AgriSmart (salinan uji)

| Folder | Isi |
|---|---|
| `ml/` | Prapemrosesan, TF-IDF + SVM, penolakan pertanyaan di luar domain, evaluasi. Data di `ml/data/` adalah DRAF buatan AI, belum divalidasi tim. Latih: `cd ml && python train.py` (menghasilkan `ml/models/`, tidak di-commit). |
| `service/` | Layanan Flask `/chat` + widget. Lihat `service/README.md`. |
| `laravel/` | Panduan pemasangan, snippet, dan uji (`tests/api_test.php`, `web_e2e.js`, `web_e2e_lengkap.js`; hanya untuk salinan SQLite, mengubah/menghapus isi tabel). Kode: `app/Http/Controllers/Api/ChatbotDataController.php`, `Portal/AsistenController.php`, `Admin/ChatbotController.php`, `app/Models/Chatbot*.php`, migrasi dan seeder `chatbot_*`. |

Urutan: `php artisan migrate` + `db:seed --class=ChatbotSeeder`, latih model (`ml/`), jalankan `service/`.

## Widget di AgriSmart

Tombol **Asisten Virtual** mengambang di semua halaman portal pekebun (`/portal` dan modulnya); kartu "Asisten Virtual" di
`/portal` membuka widget yang sama. Browser berbicara ke Laravel (sesi + CSRF); Laravel membuat token sementara di server dan
meneruskan pertanyaan ke `service/`. Isi `CHATBOT_URL` di `.env`. Detail dan catatan server (jangan pakai `php artisan serve`
satu worker) ada di `laravel/INSTALL.md` dan `UJI-LOCALHOST.md`. Fitur: intent + keyakinan per jawaban, riwayat percakapan per pengguna
(tombol Riwayat/Baru), panel admin chatbot (`/admin/chatbot`: intent, dataset, knowledge base, ekspor CSV). Uji browser: `laravel/tests/web_e2e.js`
dan `web_e2e_lengkap.js`.

Pemindaian OWASP ZAP dilakukan terpisah oleh penguji (tidak termasuk di sini). Data di `ml/data/` dan teks knowledge base masih draf:
perlu divalidasi tim/ahli sebelum dipakai sebagai hasil skripsi.
