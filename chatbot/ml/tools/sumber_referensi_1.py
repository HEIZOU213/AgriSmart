"""Dataset pertanyaan dari REFERENSI (bagian 1): intent cara_memilih_bibit dan panduan_umum_penyakit.

Pertanyaan disusun peneliti BERDASARKAN topik/istilah yang tertulis pada referensi; buku tidak memuat pertanyaan pengguna.
Fakta (angka, dosis, cara) sengaja TIDAK ditulis di pertanyaan; fakta ada pada jawaban (knowledge base).
Penanda gaya: F = formal, S = sehari-hari, P = bahasa petani/lisan.  KB: y = sudah ada di KB, s = sebagian, n = belum.
Format baris: (kode sumber, bab/subbab, halaman cetak, intent, topik, kb, [pertanyaan...])
"""

SUMBER = {
    "A": ("Buku Lapang Budidaya Durian", "Direktorat Buah dan Florikultura", 2021,
          "Direktorat Jenderal Hortikultura, Kementerian Pertanian"),
    "B": ("Panduan Praktis Budidaya Durian", "Santoso, P. J.", 2016,
          "Pusat Penelitian dan Pengembangan Hortikultura, Badan Penelitian dan Pengembangan Pertanian, Kementerian Pertanian"),
    "C": ("Teknologi Produksi melalui Pengaturan Fase Pembungaan dan Pembuahan Durian", "Nuraini, F., Fajarsari, I. M., Rosita, D., dan Cahyani, E. N.", 2023,
          "Pertanian Press, Sekretariat Jenderal Kementerian Pertanian (ISBN 978-979-582-248-6)"),
    "D": ("Pedoman Pengembangan Durian di Lahan Rawa", "Direktorat Buah dan Florikultura", 2021,
          "Direktorat Jenderal Hortikultura, Kementerian Pertanian"),
}

A, P, K, G = "cara_memilih_bibit", "panduan_perawatan", "panduan_umum_penyakit", "identifikasi_gejala"

BIBIT = [
    ("B", "Bab II Karakter varietas unggul", "3", A, "karakter varietas unggul", "s", [
        "F|Karakter apa saja yang perlu diperhatikan saat memilih varietas durian unggul?",
        "S|Varietas durian yang bagus itu ciri-cirinya apa saja?",
        "P|Mau nanam duren, gimana cara milih varietas yang unggul?"]),
    ("B", "Bab III Penentuan lokasi dan kesesuaian varietas", "9-10", A, "kesesuaian varietas dengan lokasi dan agroklimat", "n", [
        "F|Apakah varietas durian perlu disesuaikan dengan agroklimat lokasi tanam?",
        "S|Varietas durian apa yang cocok dengan kondisi lahan di daerah saya?",
        "P|Duren varietas apa yang pas ditanam di dataran rendah?"]),
    ("B", "Bab II Varietas terdaftar nusantara", "3-5", A, "varietas nusantara terdaftar (umum)", "s", [
        "F|Varietas durian nusantara apa saja yang sudah terdaftar?",
        "S|Durian lokal yang sudah terdaftar resmi itu ada apa saja?",
        "P|Duren daerah yang udah punya nama resmi apa aja ya?"]),
    ("B", "Bab II Varietas terdaftar nusantara", "3-5", A, "varietas terdaftar (Pelangi Atururi, Salisun, Nanga, Matahari, Sitokong)", "n", [
        "F|Bagaimana karakter buah durian varietas Pelangi Atururi?",
        "S|Durian Salisun itu asalnya dari mana dan buahnya seperti apa?",
        "P|Duren Nanga itu gimana sih buahnya?",
        "S|Durian Matahari itu cirinya apa saja?",
        "F|Jelaskan karakteristik durian varietas Sitokong."]),
    ("B", "Bab II Varietas nusantara lainnya", "6", A, "varietas nusantara lain (Ripto, Bedugol, Balqis, Gelapir, Namlung Petaling, Torong, Menoreh Kuning)", "n", [
        "F|Selain varietas yang sudah terdaftar, varietas durian nusantara apa lagi yang mulai berkembang di daerah?",
        "S|Apa itu durian Ripto dan Bedugol?",
        "P|Ada nggak duren lokal lain kayak Gelapir atau Torong yang bisa ditanam?"]),
    ("B", "Bab II Calon varietas unggul", "6", A, "calon varietas unggul (Tembaga, Balening, Tiger 88, G-king, Kakung)", "n", [
        "F|Apa yang dimaksud dengan calon varietas unggul durian seperti Tembaga atau Balening?",
        "S|Durian Tiger 88 dan G-king itu varietas yang sudah resmi atau belum?",
        "P|Duren Kakung itu varietas apa, udah terdaftar belum?"]),
    ("B", "Bab II Varietas genjah dan semi perdu", "6-7", A, "varietas genjah/semi perdu (Lai Mahakam)", "n", [
        "F|Apa yang dimaksud dengan durian genjah dan bagaimana ciri varietas Lai Mahakam?",
        "S|Ada varietas durian yang pohonnya semi perdu dan cepat berbuah?",
        "P|Apa keistimewaan duren Lai Mahakam?"]),
    ("B", "Bab II Varietas introduksi", "7-8", A, "varietas introduksi (Monthong, Kop, Chanee, Kanyao, Musang King, Duri Hitam, D24, D168)", "s", [
        "F|Varietas durian introduksi dari Thailand dan Malaysia apa saja?",
        "S|Apa saja ciri durian Monthong, Chanee, dan Kanyao?",
        "P|Duren Musang King, Duri Hitam, sama D24 itu asalnya dari mana?",
        "F|Bagaimana ciri durian varietas D168 dan Kop?"]),
    ("B", "Bab IV Ciri benih bermutu", "11", A, "ciri benih bermutu", "y", [
        "F|Bagaimana ciri-ciri benih durian yang bermutu?",
        "S|Bibit durian yang bagus itu seperti apa? Dilihat dari batang dan akarnya.",
        "P|Gimana cara bedain bibit duren yang bagus sama yang jelek?",
        "S|Apa yang harus dicek dari bidang sambung dan akar tunggang waktu pilih bibit durian?",
        "F|Bagaimana tanda benih durian yang sudah terlalu lama berada di pembibitan?"]),
    ("B", "Bab IV Ukuran benih dan wadah", "12", A, "ukuran benih dan wadah", "s", [
        "F|Berapa ukuran tinggi benih durian yang ideal untuk ditanam?",
        "S|Bibit durian setinggi apa yang sebaiknya dibeli?",
        "P|Bibit duren yang dibeli itu wadahnya sebaiknya sebesar apa?"]),
    ("B", "Bab IV Membeli benih", "12-13", A, "cara membeli benih / pemalsuan benih", "y", [
        "F|Bagaimana cara membeli benih durian agar varietasnya sesuai?",
        "S|Beli bibit durian di mana yang aman supaya tidak dipalsukan?",
        "P|Gimana caranya biar nggak ketipu pas beli bibit duren?",
        "S|Perlu nggak beli bibit durian dari penjual khusus varietas?"]),
    ("B", "Bab IV Aklimatisasi dan penggantian wadah", "13", A, "aklimatisasi benih", "n", [
        "F|Apa yang dimaksud aklimatisasi pada benih durian yang dibeli dari tempat jauh?",
        "S|Bibit durian baru datang dari jauh, apa yang harus saya lakukan dulu sebelum ditanam?",
        "P|Bibit duren yang dikirim jauh itu perlu diadaptasikan dulu nggak?"]),
    ("B", "Bab IV Benih berlabel", "14", A, "benih berlabel BPSB / kelas benih", "y", [
        "F|Apa yang dimaksud dengan benih durian berlabel dan bersertifikat dari BPSB?",
        "S|Label benih durian ada yang putih, ungu, dan biru, artinya apa?",
        "P|Bibit duren berlabel itu bedanya apa sama yang nggak berlabel?",
        "F|Apa perbedaan benih bersertifikat dan benih bina pada durian?"]),
    ("D", "3.2 Persiapan Benih", "29-31", A, "benih hasil perbanyakan vegetatif (okulasi, grafting, cangkok)", "s", [
        "F|Apa kriteria benih durian hasil okulasi atau grafting yang layak ditanam?",
        "S|Bibit durian hasil cangkok itu seperti apa yang layak dipakai?",
        "P|Bibit duren sambung (okulasi) sama grafting, bedanya apa?"]),
]

PENYAKIT = [
    ("B", "Bab XVII Hama pada durian", "55", K, "gambaran hama durian (tupai, tikus, kera, dll.)", "s", [
        "F|Sebutkan hama-hama utama pada tanaman durian.",
        "S|Apakah tupai, tikus, atau kera termasuk hama durian?",
        "P|Hama duren yang paling sering itu apa aja sih?"]),
    ("B", "Bab XVII Penggerek biji/buah", "55-57", K, "penggerek biji/buah Mudaria magniplaga", "y", [
        "F|Apa itu penggerek buah dan biji durian Mudaria magniplaga?",
        "S|Bagaimana siklus hidup ulat penggerek buah durian?",
        "P|Cara ngatasin ulat penggerek buah duren gimana?",
        "F|Bisakah pembungkusan buah dan perangkap cahaya dipakai untuk mengendalikan penggerek buah durian?"]),
    ("B", "Bab XVII Kutu loncat", "57", K, "kutu loncat Allocaridara malayensis", "s", [
        "F|Apa itu kutu loncat pada tanaman durian?",
        "S|Bagaimana cara mengendalikan kutu loncat Allocaridara malayensis?",
        "P|Ada musuh alami kutu loncat di duren nggak?"]),
    ("B", "Bab XVII Kutu putih", "58", K, "kutu putih (mealybug)", "y", [
        "F|Apa langkah pengendalian kutu putih yang disarankan pada tanaman durian?",
        "S|Apa hubungan semut dengan kutu putih di tanaman durian?",
        "P|Kutu putih di duren bisa diberantas pakai minyak goreng nggak?"]),
    ("B", "Bab XVII Mati pohon (die-back)", "59-60", K, "penyakit mati pohon (die-back), Pythium", "n", [
        "F|Apa itu penyakit mati pohon (die-back) pada durian?",
        "S|Bagaimana pencegahan dan pengendalian die-back pada durian?",
        "P|Penyakit die-back duren itu penyebabnya apa?"]),
    ("B", "Bab XVII Busuk akar-batang (canker)", "61-62", K, "busuk akar-batang (canker), Phytophthora palmivora", "y", [
        "F|Apa itu penyakit busuk akar-batang (canker) pada durian?",
        "S|Bagaimana mengendalikan Phytophthora palmivora pada durian?",
        "P|Duren kena kanker batang, penanganannya gimana?",
        "F|Bagian tanaman durian apa saja yang diserang Phytophthora palmivora?"]),
    ("B", "Bab XVII Busuk buah Phytophthora", "62-63", K, "busuk buah Phytophthora", "y", [
        "F|Apa itu busuk buah Phytophthora pada durian?",
        "S|Bagaimana pencegahan busuk buah durian sebelum dan sesudah panen?"]),
    ("B", "Bab XVII Penyakit pascapanen (cendawan)", "64-65", K, "cendawan penyebab busuk pascapanen", "n", [
        "F|Cendawan apa saja yang menyebabkan busuk pada durian setelah panen?",
        "S|Bagaimana mencegah durian membusuk setelah dipanen?",
        "P|Jenis cendawan apa yang bikin duren busuk setelah dipanen, dan gimana cara ngatasinya?"]),
    ("B", "Bab XVII Buah mengkal", "65-66", K, "penyimpangan fisiologis: buah mengkal", "n", [
        "F|Buah durian mengkal itu maksudnya bagaimana?",
        "S|Apa penyebab dan cara mencegah buah durian mengkal?"]),
    ("B", "Bab XVII Buah basah", "66-67", K, "penyimpangan fisiologis: buah basah", "n", [
        "F|Apa yang dimaksud dengan buah durian basah?",
        "S|Bagaimana mencegah buah durian menjadi basah dan lembek?"]),
    ("B", "Bab XVII Daging buah terbakar", "67", K, "penyimpangan fisiologis: daging buah terbakar", "n", [
        "F|Apa yang dimaksud dengan daging buah durian terbakar?",
        "S|Apa kaitan hara dan air dengan daging buah durian terbakar?"]),
    ("D", "2.5 Tata Kelola OPT", "23-25", K, "pengelolaan hama terpadu", "s", [
        "F|Apa yang dimaksud pengelolaan hama terpadu pada durian?",
        "S|Kenapa pestisida kimia dijadikan pilihan terakhir dalam pengendalian hama durian?",
        "P|Cara ngendaliin hama duren tanpa langsung semprot pestisida gimana?"]),
    ("D", "3.5 OPT: Ulat daun (Marumba dyras)", "37-38", K, "ulat daun Marumba dyras", "s", [
        "F|Apa itu ulat daun Marumba dyras pada durian?",
        "S|Bagaimana pengendalian ulat daun pada durian secara biologi?"]),
    ("D", "3.5 OPT: Penggerek buah (Hypoperigea leprosticta)", "38", K, "penggerek buah Hypoperigea leprosticta", "s", [
        "F|Bagaimana pengendalian penggerek buah Hypoperigea leprosticta?",
        "S|Apa itu penggerek buah Hypoperigea leprosticta pada durian?"]),
    ("D", "3.5 OPT: Penggerek buah (Tirathaba ruptilinea)", "39", K, "penggerek buah Tirathaba ruptilinea", "s", [
        "F|Apa itu penggerek buah Tirathaba ruptilinea pada durian?",
        "S|Bisakah semut rang-rang membantu mengendalikan penggerek buah durian?",
        "P|Cara ngendaliin ulat Tirathaba di duren gimana?"]),
    ("D", "3.5 OPT: Kutu putih (Pseudococcus sp.)", "39-40", K, "kutu putih Pseudococcus sp. (pengendalian fisik, biologi, kimia)", "y", [
        "F|Bagaimana pengendalian kutu putih (Pseudococcus sp.) secara fisik, biologi, dan kimia?",
        "S|Apakah kehadiran semut dan jelaga hitam ada hubungannya dengan kutu putih pada durian?"]),
    ("D", "3.5 OPT: Penggerek biji (Mudaria luteileprosa)", "41", K, "penggerek biji Mudaria luteileprosa", "y", [
        "F|Bagaimana mengendalikan penggerek biji durian Mudaria luteileprosa?",
        "S|Bisakah pembungkusan buah mencegah penggerek biji pada durian?"]),
    ("D", "3.5 OPT: Penggerek bunga (Prays sp.)", "42", K, "penggerek bunga Prays sp.", "n", [
        "F|Apa itu penggerek bunga Prays pada durian?",
        "S|Apa langkah pengendalian penggerek bunga Prays pada durian?",
        "P|Ulat penggerek bunga duren itu diatasinya gimana?"]),
    ("D", "3.5 OPT: Penggerek batang (Xyleutes leuconotus)", "43-44", K, "penggerek batang Xyleutes leuconotus", "y", [
        "F|Apa itu penggerek batang Xyleutes leuconotus pada durian?",
        "S|Bagaimana cara mengendalikan penggerek batang durian?",
        "P|Penggerek batang duren bisa dikendalikan pakai Beauveria bassiana nggak?"]),
    ("D", "3.5 OPT: Kanker batang dan busuk akar (Phytophthora palmivora)", "44-46", K, "kanker batang dan busuk akar: pengendalian kultur teknis, biologi, kimia", "y", [
        "F|Bagaimana pengendalian kanker batang dan busuk akar durian secara kultur teknis dan biologi?",
        "S|Trichoderma harzianum itu gunanya apa pada durian?",
        "P|Duren kena busuk akar, apa bisa pakai bubur bordo?"]),
    ("D", "3.5 OPT: Mati cabang atau ranting (Upasia salmonicolor)", "46-48", K, "mati cabang/ranting Upasia salmonicolor", "s", [
        "F|Apa itu penyakit mati cabang atau ranting Upasia salmonicolor pada durian?",
        "S|Bagaimana pengendalian mati cabang pada durian?",
        "P|Pengendalian Upasia salmonicolor pada duren itu cabangnya dipotong atau gimana?"]),
    ("D", "3.5 OPT: Busuk akar Pythium", "48-49", K, "busuk akar Pythium", "n", [
        "F|Apa itu busuk akar Pythium pada durian?",
        "S|Bagaimana mengendalikan busuk akar Pythium?",
        "P|Akar duren busuk karena Pythium, drainasenya diapain?"]),
    ("C", "Bab IV Pemeliharaan bunga (OPT pada bunga dan tunas)", "56, 64, 66", K, "OPT pada bunga, tunas, dan buah (kutu putih, tungau, kutu sisik, cendawan)", "s", [
        "F|Hama atau penyakit apa saja yang biasa menyerang bunga dan tunas durian?",
        "S|Hama apa yang sering menyerang bunga dan buah durian saat pembentukan buah?",
        "P|Bunga sama tunas duren sering diserang apa aja sih?"]),
]
