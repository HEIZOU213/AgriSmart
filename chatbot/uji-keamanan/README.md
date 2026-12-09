# Uji keamanan chatbot (Tabel 3.10)

Skrip ini menjalankan serangan black-box otomatis untuk delapan skenario Tabel 3.10 proposal, **kecuali OWASP ZAP**
(pemindaian ZAP dijalankan sendiri oleh penulis; hasilnya masuk Bab 4).

> Jalankan hanya pada **salinan uji** (database terpisah). Skrip membuat sesi login, menulis konten uji ke panel admin,
> membersihkan cache rate limiter, dan sengaja memicu pembatasan login.

## Persiapan

1. Salinan aplikasi di `<SEC_DIR>/agri-web` dengan database uji (mis. SQLite), `php artisan db:seed --class=ChatbotSeeder`.
2. Akun uji (kata sandi `rahasia123`): `pekebuna@test.local`, `pekebunb@test.local` (role pekebun, punya data berbeda),
   `konsumen@test.local` (role user), `admin@test.local` (role admin).
3. `<SEC_DIR>/tokens.json` berisi token Sanctum biasa: `{"PekebunA": "...", "PekebunB": "...", "Konsumen": "...", "Admin": "..."}`.
4. Laravel di `SEC_BASE` dan Flask di `SEC_FLASK` menyala. Flask dijalankan dengan `CHATBOT_RATE_PER_MIN=1000`
   agar uji rate limit Laravel tidak terhalang.

## Menjalankan

```bash
SEC_DIR=/jalur/uji python3 chatbot/uji-keamanan/uji_keamanan.py     # ringkasan LULUS/GAGAL per skenario
SEC_BASE=http://127.0.0.1:8000 node chatbot/uji-keamanan/xss_widget_browser.js   # XSS tersimpan di widget (Playwright)
```

Hasil mentah ditulis ke `<SEC_DIR>/sec_hasil.json` (dapat dikutip ke tabel Bab 4).
Hasil uji pada commit ini dan pemetaannya ke proposal ada di `chatbot/AUDIT-KEAMANAN.md`.
