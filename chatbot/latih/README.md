# Layanan pelatihan kandidat chatbot (Tahap 2)

Service systemd `agrismart-chatbot-latih` di Tencent, venv_dev2, bind
127.0.0.1:5010 (tidak dibuka publik). Autentikasi token khusus + HMAC
dari `/etc/agrismart-latih.env` (640, di luar repo). Konfigurasi algoritma
terkunci di `chatbot/ml/konfig_dev2.json` persis Dev2; threshold tidak
dipilih ulang; dataset pengujian akhir v6/v7/v8 tidak dipakai.
Hasil latih berstatus kandidat di direktori kandidat terpisah; aktivasi
adalah tahap berikutnya dan butuh persetujuan eksplisit.

## Uji kandidat bersamaan (perbaikan v3)

`POST /kandidat/uji` mengunci keseluruhan pemilihan, pemuatan,
verifikasi, dan pengujian sampai respons Flask kandidat diterima.
Flask mengembalikan `hash_model` model yang benar-benar dipakai prediksi;
layanan latih memverifikasinya terhadap kandidat yang diminta dan
membatalkan hasil bila tidak cocok. Identitas aktual tidak pernah ditimpa
hash harapan (`hash_diminta` dilaporkan terpisah).

Rollback perbaikan ini: kembalikan commit sebelumnya pada layanan latih
dan Flask kandidat secara bersamaan (kontrak `hash_model` pada respons
`/chat` dipakai verifikasi), restart hanya unit latih 5010 dan kandidat
5002, verifikasi health keduanya. Produksi 5000/5001 tidak di-restart.
