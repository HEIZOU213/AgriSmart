<?php

return [
    // Alamat layanan Flask chatbot (server ke server; tidak perlu terbuka ke internet/browser).
    'url' => env('CHATBOT_URL', 'http://127.0.0.1:5000'),

    // Batas waktu (detik) menunggu jawaban layanan chatbot.
    'timeout' => (int) env('CHATBOT_TIMEOUT', 15),

    // Folder CSV data latih untuk ChatbotSeeder dan tujuan ekspor pelatihan offline.
    'dataset_dir' => env('CHATBOT_DATASET_DIR', base_path('chatbot/ml/data')),

    // Percakapan dianggap berakhir bila tidak ada pesan baru selama sekian menit.
    'sesi_menit' => (int) env('CHATBOT_SESI_MENIT', 60),

    // Riwayat percakapan lebih lama dari sekian hari dihapus otomatis oleh `php artisan chatbot:bersihkan-riwayat`
    // (dijadwalkan harian; butuh cron `php artisan schedule:run` tiap menit di server). 0 = tidak pernah hapus otomatis.
    'riwayat_hari' => (int) env('CHATBOT_RIWAYAT_HARI', 90),

    // ── Latih model dari panel admin (menu "Latih Model") ──
    // Folder model aktif. Layanan Flask membacanya dari CHATBOT_MODEL_DIR yang sama (bawaan: chatbot/ml/models).
    'model_dir' => env('CHATBOT_MODEL_DIR', base_path('chatbot/ml/models')),

    // Folder kerja pelatihan (data sementara, hasil tiap pelatihan, cadangan model lama). Di luar repositori.
    'kerja_dir' => env('CHATBOT_KERJA_DIR', storage_path('app/chatbot-latih')),

    // Perintah Python (Windows biasanya "python"). Harus sudah memasang chatbot/ml/requirements.txt.
    'python' => env('CHATBOT_PYTHON', 'python3'),

    // Batas waktu satu pelatihan (detik). Data saat ini selesai sekitar 25 detik.
    'latih_timeout' => (int) env('CHATBOT_LATIH_TIMEOUT', 900),

    // Gerbang mutu: model baru hanya diaktifkan bila F1 uji utama (end-to-end) tidak turun lebih dari nilai ini.
    'latih_toleransi_f1' => (float) env('CHATBOT_LATIH_TOLERANSI_F1', 0.02),

    // Setiap intent yang punya data harus memuat minimal sekian pertanyaan (validasi silang 5-fold).
    'latih_min_per_intent' => (int) env('CHATBOT_LATIH_MIN_PER_INTENT', 5),

    // Ringkasan uji model bawaan; dipakai sebagai pembanding F1 untuk pelatihan pertama dari panel (belum ada riwayat).
    'latih_baseline_csv' => env('CHATBOT_BASELINE_CSV', base_path('chatbot/ml/results/uji_ringkasan.csv')),

    // Lama menunggu layanan Flask memuat model baru (detik) sebelum pelatihan dinyatakan selesai.
    'latih_tunggu_muat' => (int) env('CHATBOT_LATIH_TUNGGU_MUAT', 25),

    // true = hanya baris berstatus "tervalidasi" yang dipakai melatih.
    'latih_hanya_valid' => filter_var(env('CHATBOT_LATIH_HANYA_VALID', false), FILTER_VALIDATE_BOOL),
];
