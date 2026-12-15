#!/usr/bin/env python3
"""Menyusun uji v4 (data/uji_akhir_v4.csv).

Aturan independensi:
  - Ditulis 14 Desember 2026, SEBELUM model dilatih ulang pada dataset perbaikan dan SEBELUM hasil model apa pun
    pada set ini dilihat. Berkas CSV dibekukan (commit git + sha256 pada data/uji_akhir_v4.sha256).
  - Tidak dipakai untuk melatih, memilih ambang, memilih konfigurasi, maupun memperbaiki knowledge base. Dievaluasi
    satu kali, hasilnya dilaporkan apa adanya.
  - Pertanyaan empat intent knowledge base ditulis dari isi knowledge base yang bersumber dari tujuh referensi
    (kolom `acuan` pada data/uji_akhir_v4_acuan.csv); enam intent API ditulis dari fitur modul AgriSmart;
    out_of_domain ditulis sebagai pertanyaan umum dan pertanyaan pertanian di luar cakupan chatbot.
  - Bukan pertanyaan nyata pekebun dan belum divalidasi pakar.

Jalankan: python tools/susun_uji_v4.py
"""
import hashlib
from pathlib import Path

import pandas as pd

DATA = Path(__file__).resolve().parent.parent / "data"
BL = "Buku Lapang Budidaya Durian (Kementan, 2021)"
SOP = "SOP Produksi Benih Durian Siseupah (Susiyanti dkk., 2022)"
SPO = "SPO Jaminan Mutu Durian (2002)"
JA = "Triwidodo dkk. (2020)"
PP = "Panduan Praktis Budidaya Durian (Santoso, 2016)"

# (pertanyaan, acuan)
BIBIT = [
    ("Bibit durian yang baik itu batangnya seperti apa?", f"{BL}, hlm. 10-11"),
    ("Berapa minimal diameter batang bibit okulasi yang layak dibeli?", f"{BL}, hlm. 10-11; {SPO}, hal. 7"),
    ("Apa bedanya bibit hasil okulasi dengan bibit dari biji kalau mau ditanam?", f"{BL}, hlm. 10 dan 74"),
    ("Tinggi bibit minimal berapa supaya boleh ditanam di kebun?", f"{BL}, hlm. 10-11"),
    ("Sebaiknya beli bibit yang umurnya berapa bulan setelah okulasi?", f"{BL}, hlm. 10-11; {SPO}, hal. 7"),
    ("Bagaimana cara tahu bibit yang saya beli itu asli dan bersertifikat?", f"{BL}, hlm. 10-11; {SOP}, hlm. 39-40"),
    ("Berapa persen cadangan bibit yang perlu disiapkan untuk menyulam?", f"{BL}, hlm. 10-11"),
    ("Berapa lama bibit harus disimpan di tempat teduh sebelum ditanam?", f"{BL}, hlm. 10-11"),
    ("Entres untuk sambung pucuk itu diambil dari bagian mana pohon induk?", f"{SOP}, hlm. 21-23"),
    ("Pohon induk sumber entres harus punya sifat apa saja?", f"{SPO}, hal. 5"),
    ("Berapa bulan batang bawah dibiarkan tumbuh sebelum boleh diokulasi?", f"{SOP}, hlm. 20"),
    ("Biji untuk batang bawah sebaiknya diambil dari buah yang seperti apa?", f"{SOP}, hlm. 14-20"),
    ("Kapan sungkup plastik pada sambung pucuk dibuka?", f"{SOP}, hlm. 28-31"),
    ("Ikatan okulasi dibuka setelah berapa minggu?", f"{SOP}, hlm. 32-36"),
    ("Apa itu okulasi dengan dua batang bawah dan apa untungnya?", f"{JA}, hlm. 44-45"),
    ("Media apa yang dipakai untuk pembibitan okulasi Menoreh Kuning?", f"{JA}, hlm. 44-45"),
    ("Kecambah dari biji kapan dipindahkan ke polibag?", f"{SOP}, hlm. 8-13"),
    ("Durian Monthong termasuk varietas introduksi atau varietas lokal?", f"{PP}, hlm. 7-8"),
    ("Varietas durian apa saja yang sudah terdaftar resmi di Kementan?", f"{PP}, hlm. 3-5"),
    ("Di mana saya bisa mencari penangkar benih durian yang terpercaya?", "bagian KB: label dan penangkar benih"),
    ("Apa saja aspek mutu yang dinilai pada benih durian bermutu?", f"{SOP}, hlm. 1-3"),
    ("Tinggi bibit siap salur menurut SOP Siseupah berapa sentimeter?", f"{SOP}, hlm. 5"),
    ("Bagaimana menyesuaikan bibit yang baru datang dari penangkar sebelum ditanam?", f"{BL}, hlm. 10-11"),
    ("Bagaimana memilih varietas durian yang cocok untuk lahan di dataran rendah?", f"{PP}, hlm. 9-10"),
    ("bibit durian yg bagus cirinya apa sih", f"{BL}, hlm. 10-11"),
]
PERAWATAN = [
    ("Berapa jarak tanam yang dianjurkan untuk durian di lahan kering?", f"{BL}, hlm. 6-7"),
    ("Ukuran lubang tanam durian sebaiknya berapa?", f"{BL}, hlm. 5-8"),
    ("Bagaimana langkah menanam bibit durian dari polibag ke lubang tanam?", f"{BL}, hlm. 13-15"),
    ("Kapan waktu yang tepat memupuk durian yang masih muda?", f"{BL}, hlm. 3 dan 17-21"),
    ("Berapa dosis pupuk per pohon untuk tanaman yang baru ditanam?", f"{BL}, hlm. 3 dan 17-21"),
    ("Bolehkah pupuk kandang atau kompos dipakai untuk durian?", f"{BL}, hlm. 3 dan 17-21"),
    ("Apa fungsi dolomit pada tanah masam untuk durian?", f"{BL}, hlm. 3 dan 17-21"),
    ("Berapa kebutuhan nitrogen durian per tahun?", f"{BL}, lampiran 6 hlm. 84-85"),
    ("Seberapa sering durian muda harus disiram saat kemarau?", f"{BL}, hlm. 11 dan 47"),
    ("Bagaimana cara pengairan yang benar supaya akar tidak busuk?", f"{BL}, hlm. 11 dan 47"),
    ("Kapan sebaiknya pohon durian dipangkas?", f"{BL}, hlm. 38-44"),
    ("Cabang apa saja yang perlu dibuang saat pemangkasan bentuk?", f"{BL}, hlm. 38-44"),
    ("Apa itu wiwil dan kapan dilakukan?", f"{BL}, hlm. 38-44"),
    ("Apa tujuan topping pada durian yang terlalu tinggi?", f"{BL}, hlm. 45-46"),
    ("Durian bisa tumbuh baik di ketinggian berapa mdpl?", f"{BL}, hlm. 2-3"),
    ("pH tanah berapa yang cocok untuk durian?", f"{BL}, hlm. 2-3"),
    ("Jenis tanah apa yang cocok untuk kebun durian?", f"{BL}, hlm. 3 dan lampiran 2 hlm. 63-65"),
    ("Berapa tahun setelah tanam durian mulai berbuah?", f"{BL}, hlm. 47-52"),
    ("Bagaimana cara merangsang bunga durian di luar musim?", f"{BL}, lampiran 7 hlm. 86-88"),
    ("Apa ciri buah durian yang sudah siap dipanen?", f"{BL}, hlm. 53-55"),
    ("Bagaimana cara memanen durian supaya buahnya tidak rusak?", f"{BL}, hlm. 53-55"),
    ("Bagaimana sortasi dan pengemasan durian setelah panen?", f"{BL}, hlm. 56-57"),
    ("Perlukah mulsa di sekitar pangkal batang durian?", f"{BL}, hlm. 5-6, 14, 32, dan 36-37"),
    ("Bagaimana mengatasi lahan durian yang sering tergenang?", f"{BL}, hlm. 5-6, 14, 32, dan 36-37"),
    ("Kapan gulma di bawah tajuk perlu disiangi?", f"{BL}, hlm. 5-6, 14, 32, dan 36-37"),
    ("Apakah durian muda butuh naungan?", f"{BL}, hlm. 2-3"),
    ("Curah hujan ideal untuk durian berapa mm per tahun?", f"{BL}, hlm. 2-3"),
    ("cara mupuk durian yg bener gimana", f"{BL}, hlm. 3 dan 17-21"),
    ("brp lama durian sampai bisa dipanen sejak berbunga", f"{BL}, hlm. 47-52"),
    ("Bagaimana cara menyimpan durian setelah dipanen supaya awet?", f"{BL}, hlm. 56-57"),
]
PENYAKIT = [
    ("Larva penggerek batang durian sebaiknya diberantas dengan cara apa?", "bagian KB: penggerek batang Xyleutes"),
    ("Apa penyebab busuk akar pada durian dan cara mencegahnya?", "bagian KB: busuk akar Pythium"),
    ("Apa itu kanker batang dan bagaimana penanganannya?", "bagian KB: kanker batang"),
    ("Hama apa yang sering menyerang bunga durian?", "bagian KB: penggerek bunga Prays"),
    ("Bagaimana cara membasmi kutu putih pada durian tanpa bahan kimia?", "bagian KB: kutu putih"),
    ("Penyakit jamur upas itu apa dan bagaimana mengatasinya?", "bagian KB: jamur upas Upasia salmonicolor"),
    ("Apa itu kutu loncat dan bagaimana mengendalikannya?", "bagian KB: kutu loncat"),
    ("Bagaimana mencegah penggerek buah durian?", "bagian KB: penggerek buah"),
    ("Bagaimana cara pengendalian hama terpadu pada kebun durian?", "bagian KB: pengendalian hama terpadu"),
    ("Kapan pengendalian dengan pestisida harus dihentikan sebelum panen?", "bagian KB: urutan dan penghentian pengendalian"),
    ("Apa penyebab busuk buah durian oleh Phytophthora?", "bagian KB: busuk buah Phytophthora"),
    ("Mengapa buah durian bisa mengkal, apakah itu penyakit?", "bagian KB: penyimpangan fisiologis"),
    ("Apa itu daging buah terbakar pada durian?", "bagian KB: penyimpangan fisiologis"),
    ("Bagaimana mengatasi ulat daun pada durian?", "bagian KB: ulat daun Marumba dyras"),
    ("Apa yang dimaksud mati pucuk pada bibit durian?", f"{JA}, hlm. 46-49"),
    ("Apa penyebab hawar daun pada bibit durian?", f"{JA}, hlm. 46-49"),
    ("Apa itu embun jelaga dan bagaimana mengendalikannya?", "bagian KB: kutu putih/embun jelaga"),
    ("Bagaimana cara mencegah rayap menyerang bibit durian?", f"{JA}, hlm. 45-46"),
    ("Penyakit apa yang menyebabkan bibit durian mati mendadak?", f"{JA}, hlm. 46-49"),
    ("Apa musuh alami hama penggerek buah durian?", "bagian KB: musuh alami dan sanitasi penggerek buah"),
    ("Bagaimana cara memakai bubur bordo untuk kanker batang?", "bagian KB: pengelolaan kanker batang"),
    ("Apa itu die-back pada durian?", "bagian KB: penyakit mati pohon"),
    ("Fungisida apa yang dipakai untuk mengatasi antraknosa?", f"{JA}, hlm. 46-49"),
    ("Bagaimana mengendalikan tungau pada bibit durian?", f"{JA}, hlm. 45-46"),
    ("gimana cara ngatasi busuk akar pythium", "bagian KB: busuk akar Pythium"),
]
GEJALA = [
    ("Daun durian saya muncul bercak cokelat yang melingkar lalu memutih, itu penyakit apa?", f"{JA}, hlm. 46-49"),
    ("Batang durian mengeluarkan getah cokelat kemerahan dan kulitnya membusuk, itu kenapa?", f"{BL}, hlm. 29-32"),
    ("Daun bibit berlubang kecil-kecil, apa penyebabnya?", f"{JA}, hlm. 45-46"),
    ("Pohon durian saya daunnya menguning lalu rontok, kenapa ya?", f"{BL}, hlm. 31"),
    ("Ada serbuk putih pada ranting dan buah, itu tanda apa?", f"{BL}, hlm. 26-27 dan 33-35"),
    ("Buah durian muda rontok semua padahal baru sebesar kepalan, kenapa?", f"{BL}, hlm. 24-32 (buah/bakal buah busuk dan rontok)"),
    ("Daun durian tertutup lapisan hitam seperti jelaga, apa itu?", f"{JA}, hlm. 46-49"),
    ("Pucuk bibit saya cokelat dan lunak lalu layu mendadak, apa penyebabnya?", f"{JA}, hlm. 46-49"),
    ("Pada batang bibit ada lubang kecil dan serbuk halus keluar, itu apa?", f"{JA}, hlm. 45-46"),
    ("Bunga durian saya membusuk setelah hujan, kenapa begitu?", "bagian KB: bunga membusuk setelah hujan"),
    ("Daging buah durian keras dan tidak berasa, kenapa ya?", f"{PP}, hlm. 65"),
    ("Ada jaring seperti sarang laba-laba di cabang durian, itu apa?", f"{BL}, hlm. 33-34"),
    ("Daun muda habis dimakan sampai tinggal tangkainya, hama apa ini?", f"{BL}, hlm. 23-24"),
    ("Batang bibit durian saya lapuk dan mati, kambiumnya habis dimakan, penyebabnya apa?", f"{JA}, hlm. 45-46"),
    ("Kulit buah berlubang dan ada ulat di dalam daging buah, itu serangan apa?", "bagian KB: larva melubangi kulit dan memakan daging buah"),
    ("Daun bibit ada bintik kuning kecil lalu mengering dan rontok, kenapa?", f"{JA}, hlm. 45-46"),
    ("Daun durian keriting dan tanaman kerdil, ada kutu putih juga, itu gejala apa?", f"{BL}, hlm. 26"),
    ("Cabang durian mengering dan ada lapisan merah jambu seperti kerak, penyakit apa?", f"{BL}, hlm. 33-35"),
    ("Bercak basah melebar dan daun berubah hijau kecokelatan lalu cokelat, itu apa?", f"{JA}, hlm. 46-49"),
    ("Daging buah durian lembek dan berair, apa penyebabnya?", f"{PP}, hlm. 66"),
    ("Tanaman durian layu tiba-tiba dan akarnya kehitaman, kenapa?", f"{BL}, hlm. 29-35"),
    ("pohon durian saya daunnya bolong2 kenapa ya", f"{BL}, hlm. 23-24"),
    ("Pangkal batang bibit ada bercak basah cokelat muda, itu gejala apa?", f"{BL}, hlm. 31-33"),
    ("Pohon durian sudah delapan tahun tetapi tidak berbunga, kenapa?", f"{BL}, hlm. 2, 29, 38, 45, 47-48, dan 51"),
    ("Ujung buah durian menghitam dan ada jamur putih, itu kenapa?", f"{PP}, hlm. 62"),
]
API = {
    "stok_bibit": ["berapa bibit yang masih tersisa di persemaian", "tolong cek jumlah bibit musang king", "bibit apa saja yang sudah bisa dipindah ke lahan",
                   "ada bibit yang mati minggu ini", "daftar bibit yang baru masuk bulan ini", "total persediaan bibit durian saat ini",
                   "bibit d24 tinggal brp", "stok bibit bawor berapa batang", "bibit yang tumbuhnya lambat ada berapa", "jumlah bibit sehat dan sakit"],
    "status_pertumbuhan": ["bagaimana kondisi pohon durian yang ditanam tahun lalu", "pohon mana yang tingginya paling rendah", "lihat catatan pertumbuhan pohon B-12",
                           "berapa pohon yang sudah berbuah", "apakah pohon petruk saya sudah masuk fase generatif", "pohon yang perlu perhatian khusus apa saja",
                           "tinggi rata-rata pohon di blok A", "cek diameter batang pohon P-03", "pohon yg daunnya layu ada brp", "riwayat pertumbuhan pohon durian saya"],
    "jadwal": ["penyiraman selanjutnya dijadwalkan jam berapa", "apa kegiatan kebun besok pagi", "tampilkan semua kegiatan yang tertunda", "jadwal panen bulan depan",
               "kegiatan pemangkasan yang sudah selesai", "ada agenda apa hari jumat", "kapan terakhir saya memupuk blok B", "tugas mingguan buat pekerja apa",
               "jadwal semprot hama minggu ini", "jdwl kegiatan hari ini apa"],
    "operasional": ["berapa biaya pupuk yang saya keluarkan bulan ini", "saya mau lihat catatan pemasukan dan pengeluaran kebun", "berapa banyak durian yang sudah dipanen minggu ini",
                    "alat dan bahan apa yang sudah menipis", "blok C luasnya berapa hektar", "pendapatan bulan lalu berapa", "pengeluaran gaji pekerja bulan ini",
                    "pupuk npk yang tersisa di gudang tinggal berapa karung", "total hasil panen musim ini", "bagaimana kabar operasional kebun saya hari ini"],
    "harga_produk": ["durian montong sekarang dijual berapa per kilo", "musang king per kg sekarang harganya berapa", "tolong cek harga bibit durian di pasar", "durian termurah yang dijual petani",
                     "pancake durian dibanderol berapa rupiah", "mana yang lebih mahal, durian bawor atau petruk", "harga rata-rata durian bulan ini", "berapa harga durian kop grade b",
                     "hrg duren montong skrg", "produk apa yang harganya di atas 200 ribu"],
    "stok_produk": ["durian musang king saya masih tersedia gak", "tolong lihat produk yang stoknya tinggal sedikit", "berapa jumlah durian bawor yang siap dijual",
                    "produk apa saja yang bisa dipesan di muka", "daftar semua produk di toko saya", "durian apa yang stoknya kosong", "cek ketersediaan pancake durian",
                    "ada berapa jenis produk yang aktif", "stok durian chanee tinggal brp kg", "produk preorder yang masih dibuka"],
}
OOD = ["apa nama ibu kota jepang", "tolong tuliskan pantun jenaka", "bagaimana cara membuat kue bolu", "emas antam sekarang berapa harganya",
       "bagaimana menanam jagung di ladang", "apa penyebab terjadinya hujan", "berapa harga pupuk urea di toko tani", "cara memelihara ikan lele di kolam terpal",
       "bagaimana cara menanam cabai di polibag", "pemain mana yang paling banyak mencetak gol sepanjang masa", "bantu saya menerjemahkan surat lamaran ke bahasa jerman", "cara install windows 11",
       "resep es krim durian", "apa manfaat buah durian untuk kesehatan", "berapa kalori dalam satu biji durian", "bagaimana cara menanam kopi arabika",
       "pupuk apa yang bagus untuk tanaman mangga", "bagaimana cara merawat tanaman hias monstera", "hama apa saja yang menyerang padi", "kapan musim hujan dimulai tahun ini",
       "ceritakan sebuah lelucon", "kamu bisa bahasa apa saja", "lagi apa kamu sekarang", "siapa yang menulis lagu indonesia raya", "bagaimana cara mendaftar bpjs",
       "bagaimana membuat toko online sendiri", "seberapa jauh matahari dari bumi", "tolong hitung 125 dikali 8", "laptop murah yang cocok untuk kuliah apa", "jelaskan tentang kecerdasan buatan",
       "cara menurunkan berat badan dengan cepat", "berapa lama penerbangan jakarta ke bali", "resep membuat soto ayam", "kapan tiket pertandingan sepak bola mulai dijual",
       "apa sinonim dari kata bijaksana", "cara mengusir tikus di rumah", "bagaimana cara menanam jeruk nipis", "cara mengatasi hama ulat pada tanaman sawi",
       "apa saja varietas apel yang bagus", "tolong ceritakan sejarah candi borobudur"]


def main():
    rows, acuan = [], []
    def tambah(intent, teks, modul, ac):
        rows.append({"teks_pertanyaan": teks, "intent": intent, "sumber_modul": modul, "status_validasi": "belum",
                     "kelompok": "", "sumber_data": "uji_v4"})
        acuan.append({"id": "V4-%03d" % (len(rows)), "intent": intent, "teks_pertanyaan": teks, "acuan": ac})
    for intent, lst, modul in (("cara_memilih_bibit", BIBIT, "pembibitan"), ("panduan_perawatan", PERAWATAN, "perawatan"),
                               ("panduan_umum_penyakit", PENYAKIT, "penyakit"), ("identifikasi_gejala", GEJALA, "penyakit")):
        for t, ac in lst:
            tambah(intent, t, modul, ac)
    modul_api = {"stok_bibit": "pembibitan", "status_pertumbuhan": "pertumbuhan", "jadwal": "kegiatan", "operasional": "operasional",
                 "harga_produk": "marketplace", "stok_produk": "marketplace"}
    for intent, lst in API.items():
        for t in lst:
            tambah(intent, t, modul_api[intent], "fitur modul AgriSmart")
    for t in OOD:
        tambah("out_of_domain", t, "", "pertanyaan umum / pertanian di luar cakupan")
    df = pd.DataFrame(rows)
    assert not df.teks_pertanyaan.str.lower().duplicated().any()
    df.to_csv(DATA / "uji_akhir_v4.csv", index=False)
    pd.DataFrame(acuan).to_csv(DATA / "uji_akhir_v4_acuan.csv", index=False)
    h = hashlib.sha256((DATA / "uji_akhir_v4.csv").read_bytes()).hexdigest()
    (DATA / "uji_akhir_v4.sha256").write_text(h + "  uji_akhir_v4.csv\n")
    print(len(df), df.intent.value_counts().to_dict(), h)


if __name__ == "__main__":
    main()
