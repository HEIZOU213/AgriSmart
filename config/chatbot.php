<?php

return [
    // Alamat layanan Flask chatbot (server ke server; tidak perlu terbuka ke internet/browser).
    'url' => env('CHATBOT_URL', 'http://127.0.0.1:5000'),

    // Batas waktu (detik) menunggu jawaban layanan chatbot.
    'timeout' => (int) env('CHATBOT_TIMEOUT', 15),
];
