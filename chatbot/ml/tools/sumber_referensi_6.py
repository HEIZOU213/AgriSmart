"""Dataset pertanyaan TAMBAHAN LATIH (bagian 6): hama dan penyakit pada BIBIT durian, ditulis umum (tanpa menyebut satu penyakit tertentu).

Latar belakang: pada uji v3, pertanyaan "Apa penyebab antraknosa pada bibit durian?" dibaca sebagai stok_bibit karena kata "bibit" pada data latih
hampir selalu berarti stok_bibit (184 dari 262 pertanyaan berkata "bibit") dan kata "antraknosa" tidak pernah muncul pada data latih (topiknya
sengaja ditahan sebagai data uji). Tambahan ini mengajarkan bahwa "bibit" yang disertai kata penyakit/hama/mati/layu berarti panduan_umum_penyakit
atau identifikasi_gejala.

Aturan:
  * Pertanyaan TIDAK menyebut antraknosa dan tidak menyalin pertanyaan uji/validasi; topik antraknosa tetap menjadi data uji.
  * Semua baris ini hanya masuk data LATIH (peran = tambahan_latih); pembagian latih/validasi/uji pada baris lain tidak berubah.
  * Dibuat SETELAH kesalahan tersebut terlihat pada uji v3, sehingga hasil uji v3 pada kasus ini tidak lagi sepenuhnya "belum dilihat";
    hal ini dicatat pada laporan.
Sumber: E = Triwidodo, Wiyono, Ayuwati (2020), hlm. 45-49; H = Direktorat Tanaman Buah (2002), hlm. 25-27.
Format baris: (kode sumber, bab/subbab, halaman, intent, topik, kb, [pertanyaan...])
"""
from sumber_referensi_1 import G, K
from sumber_referensi_5 import SUMBER  # noqa: F401  (kode E, F, H sudah terdaftar)

TAMBAHAN_LATIH = [
    ("E", "Penyakit bibit: ikhtisar", "46-49", K, "penyakit apa saja pada bibit durian", "y", [
        "F|Penyakit apa saja yang sering menyerang bibit durian di pembibitan?",
        "S|Bibit durian gampang kena penyakit apa saja?",
        "P|Penyakit bibit duren yang paling sering itu apa ya?"]),
    ("E", "Penyakit bibit: penyebab", "46-49", K, "penyebab penyakit pada bibit durian", "y", [
        "F|Apa penyebab bibit durian terserang penyakit pada masa pembibitan?",
        "S|Kenapa bibit durian di polibag bisa kena penyakit?",
        "F|Jamur apa yang menyebabkan penyakit pada daun bibit durian?",
        "P|Daun bibit duren kena penyakit gara-gara jamur apa?"]),
    ("E", "Penyakit bibit: organisme pengganggu", "45-49", K, "organisme pengganggu bibit durian", "y", [
        "F|Apa saja organisme pengganggu pada bibit durian?",
        "S|Organisme pengganggu bibit durian itu maksudnya apa saja?"]),
    ("E", "Hama bibit: ikhtisar", "45-46", K, "hama apa saja pada bibit durian", "y", [
        "F|Hama apa yang biasanya menyerang bibit durian selama masa pembibitan?",
        "S|Bibit durian dimakan hama apa saja?",
        "P|Hama bibit duren yang paling merugikan itu apa?",
        "F|Bagian bibit durian yang mana saja yang diserang hama?"]),
    ("E", "Penyakit bibit: kematian bibit", "46-49", K, "penyebab bibit durian mati", "y", [
        "F|Mengapa bibit durian bisa mati di pembibitan?",
        "S|Penyebab bibit durian mati mendadak itu apa saja?",
        "P|Bibit duren banyak yang mati, penyebabnya apa?"]),
    ("E", "Penyakit bibit: batang dan akar", "46-49", K, "penyakit batang dan akar pada bibit durian", "y", [
        "F|Penyakit apa yang menyerang batang dan akar bibit durian?",
        "S|Bibit durian busuk pangkal batangnya itu penyakit apa?"]),
    ("H", "Hama dan penyakit: pencegahan pada bibit", "25-27", K, "pencegahan dan pengendalian penyakit bibit durian", "s", [
        "F|Bagaimana cara mencegah penyakit pada bibit durian?",
        "S|Bibit durian kena penyakit sebaiknya diapakan?",
        "F|Bagaimana mengendalikan hama pada bibit durian di pembibitan?",
        "P|Cara mengatasi penyakit di bibit duren gimana?"]),
    ("E", "Gejala pada bibit", "45-49", G, "gejala penyakit atau hama pada bibit durian", "y", [
        "S|Daun bibit durian saya muncul bercak, penyakit apa itu?",
        "S|Pucuk bibit durian saya layu lalu mengering, kenapa ya?",
        "P|Daun bibit duren saya berlubang-lubang, ada hama apa ya?",
        "F|Bibit durian saya daunnya menguning dan rontok, apa penyebabnya?",
        "S|Batang bibit durian saya menghitam dan membusuk dari pangkal, itu kenapa?"]),
]
