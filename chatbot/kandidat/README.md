# Flask kandidat terisolasi (Tahap 3, diperbaiki 4B)

Unit `agrismart-chatbot-kandidat.service`: venv_dev2, bind 127.0.0.1:5002 saja,
konfigurasi V3 tau_p=0.30 tau_s=0.15. Bukan produksi.

Kandidat tidak lagi hardcoded ke direktori run pertama. Admin memilih
kandidat berdasarkan `run_id` dari riwayat pelatihan; layanan latih
(5010) memverifikasi checksum berkas kandidat, menyalinnya atomik ke
`chatbot/latih/kandidat-aktif` (direktori yang dibaca unit ini lewat
`CHATBOT_MODEL_DIR`), menunggu `/health` melaporkan hash yang sama,
baru meneruskan pertanyaan dengan kontrak Flask `{"pesan": ...}` +
`Authorization: Bearer <token pengguna sementara>`. Hash tidak cocok =
pengujian dibatalkan. Model produksi 5001 tidak disentuh.
