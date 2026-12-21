# Layanan pelatihan kandidat chatbot (Tahap 2)

Service systemd `agrismart-chatbot-latih` di Tencent, venv_dev2, bind
127.0.0.1:5010 (tidak dibuka publik). Autentikasi token khusus + HMAC
dari `/etc/agrismart-latih.env` (640, di luar repo). Konfigurasi algoritma
terkunci di `chatbot/ml/konfig_dev2.json` persis Dev2; threshold tidak
dipilih ulang; dataset pengujian akhir v6/v7/v8 tidak dipakai.
Hasil latih berstatus kandidat di direktori kandidat terpisah; aktivasi
adalah tahap berikutnya dan butuh persetujuan eksplisit.
