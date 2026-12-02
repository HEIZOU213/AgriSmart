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
];
