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

    // Pelatihan dan penggantian model dari panel admin. Bawaan false: pelatihan dilakukan offline (proposal 3.3.5);
    // menu Latih Model (termasuk Uji Chatbot dan cadangan dataset) tertutup, datanya tidak dihapus. Nyalakan lagi dengan CHATBOT_PANEL_LATIH=true.
    'panel_latih' => filter_var(env('CHATBOT_PANEL_LATIH', false), FILTER_VALIDATE_BOOL),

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

    // ── Tahap 4: layanan latih Tencent (5010 internal via HTTPS path khusus) ──
    'latih_url' => env('CHATBOT_LATIH_URL', ''),
    'latih_token' => env('CHATBOT_LATIH_TOKEN', ''),
    'latih_hmac_secret' => env('CHATBOT_LATIH_HMAC_SECRET', ''),
    'latih_http_timeout' => (int) env('CHATBOT_LATIH_HTTP_TIMEOUT', 30),
    // Ketersediaan aktivasi/pemulihan model dari panel. Default FALSE:
    // hanya nilai boolean true yang sah (true/1/yes/on) yang membuka
    // fitur; konfigurasi kosong atau tidak valid tetap false. Nilai true
    // hanya berarti aplikasi mengizinkan — endpoint Tencent tetap harus
    // tersedia dan seluruh gerbang kualitas/hash tetap berlaku.
    'latih_aktivasi_tersedia' => filter_var(
        env('CHATBOT_LATIH_AKTIVASI_TERSEDIA', false),
        FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === true,
    // Dataset evaluasi resmi (satu-satunya yang menyisihkan data latih).
    'berkas_evaluasi' => ['validasi_threshold.csv', 'uji_akhir.csv', 'uji_akhir_v2.csv',
        'uji_akhir_v3.csv', 'uji_akhir_v4.csv'],
    // Model penelitian Dev2 beku (info panel; arsip permanen di Tencent).
    'dev2_hash' => '7b48d622ad5869e8ed90e7cb9a353424ed6557194137346742daa01f9e9d468b',
    'dev2_sidik_dataset' => 'v1:6b6c523b4493ae7710592ce409435f6f53242c2a72bfaea6694addc225fe5488',
    'dev2_jumlah_dataset' => 3663,
    // Baseline awal gerbang F1: validasi pengembangan 309 baris, 11 kelas.
    // Presisi penuh terverifikasi dari confusion matrix laporan Tahap 2
    // (accuracy 282/309, F1 macro di bawah). Hanya untuk evaluasi sebanding;
    // pembanding tidak tersedia = aktivasi ditolak. Bukan hasil uji akhir v8.
    'dev2_f1_macro' => 0.9082704061420369,
    // Akun pekebun khusus pengujian Uji Chatbot admin (id users).
    // Hanya dari .env server, tidak pernah dipilih browser; wajib
    // role pekebun + berpenanda is_akun_uji_chatbot, selain itu uji
    // ditolak sebelum token dibuat. Kosong = fitur uji belum siap.
    'uji_user_id' => env('CHATBOT_UJI_USER_ID'),
    // Umur token sementara akun uji (menit); dihapus sesudah uji
    // termasuk saat exception, kedaluwarsa adalah pengaman kedua.
    'uji_token_menit' => max(1, (int) env('CHATBOT_UJI_TOKEN_MENIT', 5)),
    'dev2_kelas' => ['cara_memilih_bibit', 'harga_produk', 'identifikasi_gejala',
        'jadwal', 'operasional', 'panduan_perawatan', 'panduan_umum_penyakit',
        'status_pertumbuhan', 'stok_bibit', 'stok_produk', 'out_of_domain'],
];
