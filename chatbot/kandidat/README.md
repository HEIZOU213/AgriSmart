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

## Inisialisasi & urutan deployment

1. Pasang layanan latih (5010) dan pastikan direktori run kandidat awal
   tersedia lengkap (chatbot_model.joblib, threshold.json, metadata.json,
   SHA256SUMS.txt).
2. Pada unit kandidat, atur `CHATBOT_KANDIDAT_AWAL_DIR` ke direktori run
   kandidat tersebut (ganti `GANTI-RUN-ID-KANDIDAT`). Induknya harus sama
   dengan `LATIH_KANDIDAT_DIR` unit layanan latih, yaitu
   `/var/www/agrismart/chatbot/latih/kandidat` (bukan `chatbot/kandidat`,
   yang berisi kode unit ini).
3. `ExecStartPre` menjalankan `inisialisasi.py`: kandidat-aktif yang sudah
   valid tidak ditimpa; direktori kosong diisi satu paket utuh secara
   atomik (model, threshold, metadata, `SHA256SUMS.txt`) dari kandidat
   awal. Integritas wajib lengkap — checksum wajib ada dan mencakup tepat
   artefak paket, metadata wajib mencantumkan `hash_model` yang cocok,
   threshold wajib V3 tau 0.30/0.15; paket gagal verifikasi dan direktori
   produksi ditolak sehingga unit gagal start dengan pesan jelas, bukan
   gagal misterius di `joblib.load`. Pergantian kandidat oleh layanan
   latih memakai mekanisme paket atomik yang sama, sehingga restart
   tidak pernah mengembalikan kandidat sebelumnya gara-gara checksum
   tertinggal.
4. Start unit kandidat (5002 internal), verifikasi `/health` hash sama
   dengan kandidat awal, baru uji dari panel.

Rollback: hentikan unit kandidat, kembalikan unit/README versi sebelumnya,
dan bila perlu hapus isi `kandidat-aktif` (bukan direktori produksi/arsip)
lalu ulangi inisialisasi dari run kandidat yang benar. Model produksi
5001 dan arsip Dev2 tidak disentuh proses ini.
