# Chatbot AgriSmart (salinan uji)

| Folder | Isi |
|---|---|
| `ml/` | Prapemrosesan, TF-IDF + SVM, penolakan pertanyaan di luar domain, evaluasi. Data di `ml/data/` adalah DRAF buatan AI, belum divalidasi tim. Latih: `cd ml && python train.py` (menghasilkan `ml/models/`, tidak di-commit). |
| `service/` | Layanan Flask `/chat` + widget. Lihat `service/README.md`. |
| `laravel/` | Panduan pemasangan endpoint, snippet, dan `tests/api_test.php` (hanya untuk salinan SQLite, menghapus isi tabel). Kodenya sendiri ada di `app/Http/Controllers/Api/ChatbotDataController.php`. |

Urutan: pasang endpoint Laravel, latih model (`ml/`), jalankan `service/`.
