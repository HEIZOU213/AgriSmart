"""Variasi pertanyaan LATIH (bagian 7) untuk intent knowledge base yang masih lemah pada evaluasi sebelumnya:
cara_memilih_bibit (recall uji v3 63,6%), identifikasi_gejala, dan panduan_umum_penyakit.

Tujuan: menambah variasi kalimat (formal, sehari-hari, lisan petani) dan kosakata (pohon induk, umur, tinggi, polibag, kebun, beli, label)
pada TOPIK YANG SUDAH ADA di data latih, supaya model tidak mengandalkan satu kata kunci (misalnya "bibit" atau "pohon").
Tidak ada fakta baru: setiap baris memakai topik, sumber, bab, dan halaman dari baris referensi yang sudah ada dengan topik yang sama
(dicari otomatis oleh buat_dataset_referensi.py pada intent + topik yang sama). Fakta tetap berada di knowledge base.

Aturan:
  * Hanya topik yang kelompoknya berada pada bagian LATIH yang dipakai; baris masuk ke kelompok topik tersebut (bukan kelompok baru),
    sehingga StratifiedGroupKFold menempatkannya satu fold dengan pertanyaan sejenis.
  * Baris yang >= 0,80 mirip dengan data validasi atau uji (v1 sampai v4) dibuang oleh susun_data_eksperimen.py dan dicatat.
  * Ditulis 14 Desember 2026 tanpa melihat hasil model pada uji v4.
Format: (intent, topik persis seperti pada dataset_referensi_lengkap.csv, [pertanyaan dengan penanda gaya F/S/P])
"""
from sumber_referensi_1 import A, G, K

VARIASI_LATIH = [
    # ---------------- cara_memilih_bibit ----------------
    (A, "aklimatisasi benih", [
        "S|Bibit durian yang baru sampai dari penangkar sebaiknya diapakan dulu sebelum ditanam?",
        "P|Bibit duren baru datang, langsung ditanam atau diistirahatkan dulu?"]),
    (A, "aspek mutu bibit durian bermutu", [
        "F|Hal apa saja yang dinilai untuk menyatakan bibit durian itu bermutu?",
        "S|Bibit durian dibilang bermutu itu dilihat dari apa saja?"]),
    (A, "benih berlabel BPSB / kelas benih", [
        "F|Apa arti label BPSB pada benih durian yang dijual?",
        "P|Bibit duren yang ada labelnya itu bedanya apa sama yang tanpa label?"]),
    (A, "cara membeli benih / pemalsuan benih", [
        "S|Bagaimana supaya tidak tertipu waktu membeli bibit durian?",
        "P|Beli bibit duren di pinggir jalan aman atau tidak?"]),
    (A, "ciri benih bermutu", [
        "F|Seperti apa ciri fisik benih durian yang bermutu baik?",
        "S|Cara melihat bibit durian yang bagus dari batang dan daunnya bagaimana?",
        "P|Milih bibit duren yang bener tuh yang kayak gimana?"]),
    (A, "jumlah benih dan cadangan penyulaman", [
        "S|Beli bibit durian untuk satu hektar sebaiknya dilebihkan berapa persen?",
        "F|Berapa jumlah benih durian yang perlu disiapkan agar cukup untuk penyulaman?"]),
    (A, "jumlah dan daftar varietas terdaftar di Kementan", [
        "F|Berapa banyak varietas durian yang sudah dilepas Kementerian Pertanian?",
        "S|Varietas durian apa saja yang diakui resmi oleh pemerintah?"]),
    (A, "langkah okulasi durian", [
        "F|Bagaimana urutan langkah okulasi pada durian?",
        "S|Okulasi durian itu caranya gimana dari awal sampai selesai?"]),
    (A, "okulasi dengan satu dan dua batang bawah (double rootstock)", [
        "F|Apa perbedaan okulasi durian satu batang bawah dengan dua batang bawah?",
        "S|Kenapa ada bibit okulasi durian yang memakai dua batang bawah?"]),
    (A, "pemilihan biji dan pohon induk untuk batang bawah", [
        "F|Bagaimana memilih biji dan pohon induk untuk membuat batang bawah durian?",
        "S|Pohon induk durian tempat mengambil biji batang bawah harus sudah berumur berapa tahun?",
        "F|Apa syarat pohon induk yang baik sebagai sumber benih durian?"]),
    (A, "syarat benih siap tanam (tinggi, umur, tunas, percabangan)", [
        "F|Syarat apa yang harus dipenuhi benih durian agar siap ditanam di kebun?",
        "S|Bibit durian dibilang siap tanam kalau tingginya sudah berapa?"]),
    (A, "tahapan sambung pucuk dan okulasi serta pembukaan ikatan", [
        "F|Bagaimana tahapan sambung pucuk durian dan kapan ikatannya dibuka?",
        "S|Kapan tali ikatan sambungan bibit durian boleh dibuka?"]),
    (A, "ukuran benih dan wadah", [
        "S|Bibit durian di polibag ukuran berapa yang cocok untuk dijual?",
        "F|Berapa ukuran polibag yang dianjurkan untuk benih durian?"]),
    (A, "ukuran, umur, dan kondisi fisik bibit okulasi siap tanam", [
        "F|Berapa umur dan tinggi bibit okulasi durian yang layak dipindah ke kebun?",
        "P|Bibit duren hasil okulasi umur berapa bulan baru boleh ditanam?"]),
    (A, "umur pemindahan kecambah biji ke polibag", [
        "S|Biji durian yang sudah berkecambah dipindah ke polibag setelah berapa hari?",
        "F|Kecambah durian boleh dipindah ke polibag kalau sudah berumur berapa?"]),
    (A, "varietas introduksi (Monthong, Kop, Chanee, Kanyao, Musang King, Duri Hitam, D24, D168)", [
        "F|Varietas durian introduksi apa saja yang banyak ditanam di Indonesia?",
        "S|Durian Monthong dan Musang King itu varietas dari mana asalnya?"]),
    (A, "varietas nusantara lain (Ripto, Bedugol, Balqis, Gelapir, Namlung Petaling, Torong, Menoreh Kuning)", [
        "S|Selain varietas yang umum, durian lokal nusantara apa lagi yang bagus?",
        "F|Apa saja varietas durian nusantara selain yang terdaftar secara umum?"]),
    (A, "varietas nusantara terdaftar (umum)", [
        "S|Durian lokal Indonesia yang sudah terdaftar itu apa saja?",
        "P|Duren lokal yang resmi terdaftar ada yang mana saja?"]),
    (A, "varietas terdaftar (Pelangi Atururi, Salisun, Nanga, Matahari, Sitokong)", [
        "F|Apakah durian Matahari dan Sitokong termasuk varietas terdaftar?",
        "S|Durian Sitokong itu varietas apa dan asalnya dari mana?"]),
    # ---------------- identifikasi_gejala ----------------
    (G, "bercak cokelat berlingkar yang memutih dan mengering", [
        "S|Bercak cokelat bulat berlapis di daun bibit durian lalu daunnya memutih, itu kenapa?"]),
    (G, "bercak kebasahan yang melebar dan daun berubah cokelat", [
        "S|Daun bibit durian saya basah melebar lalu berubah cokelat, ada apa ya?"]),
    (G, "bercak kecil basah pada cabang yang mengeluarkan lendir gelap", [
        "F|Cabang durian muncul bercak basah kecil dan keluar lendir gelap, gejala apa itu?"]),
    (G, "bercak seperti karat oranye yang berubah hijau lalu putih", [
        "S|Daun durian ada bercak oranye seperti karat yang lalu memutih, itu apa?"]),
    (G, "bintik kuning kecil pada daun bibit yang lalu kering dan rontok", [
        "P|Daun bibit duren penuh titik kuning kecil, lama-lama kering dan jatuh, apa itu?"]),
    (G, "bunga membusuk setelah hujan saat mekar", [
        "F|Bunga durian membusuk setelah hujan deras saat mekar, apa penyebabnya?"]),
    (G, "cairan kental cokelat kemerahan, akar kehitaman, daun menguning lalu gugur", [
        "S|Batang durian keluar cairan kental cokelat kemerahan dan daunnya menguning, itu apa?"]),
    (G, "calon bunga tidak muncul setelah perlakuan", [
        "S|Durian sudah diberi perlakuan tetapi calon bunganya tidak keluar, kenapa?"]),
    (G, "daging buah berair dan lembek", [
        "S|Isi buah durian jadi berair dan lembek waktu dibuka, kenapa begitu?"]),
    (G, "daging buah mengeras, tanpa rasa dan bau", [
        "F|Daging buah durian mengeras dan tidak berbau, apa yang terjadi?"]),
    (G, "daun benih gugur setelah dikirim dari jauh", [
        "S|Daun bibit durian rontok setelah dikirim dari jauh, apakah itu wajar?"]),
    (G, "daun muda tertutup jelaga, daun mati dan gugur", [
        "P|Daun muda duren hitam kayak kena jelaga terus gugur, kenapa?"]),
    (G, "kutu bulat putih berkelompok dan jelaga pada bagian tanaman", [
        "S|Ada kutu bulat putih bergerombol di tanaman durian dan daunnya menghitam, itu kenapa?"]),
    (G, "lapisan hitam berbulu pada permukaan daun yang terasa kasar", [
        "F|Mengapa daun bibit durian saya menghitam, berbulu, dan kasar saat diraba?"]),
    (G, "lapisan merah jambu seperti kerak, cabang mati", [
        "S|Cabang durian mati dan ada kerak merah jambu di kulitnya, itu penyakit apa?"]),
    (G, "lubang gerekan pada batang, kotoran, cairan kemerahan, tanaman layu", [
        "S|Batang durian ada lubang gerekan dengan kotoran dan tanamannya layu, kenapa?"]),
    (G, "luka basah berlendir merah dan kulit batang membusuk", [
        "F|Kulit batang durian membusuk dengan luka basah berlendir merah, itu gejala apa?"]),
    (G, "pucuk cokelat lunak, bibit sehat tiba-tiba layu, akar hitam", [
        "S|Pucuk bibit durian cokelat dan lunak lalu tiba-tiba layu, ada apa?"]),
    (G, "tangkai bunga gugur", [
        "S|Tangkai bunga durian gugur sebelum mekar, kenapa ya?"]),
    (G, "ujung daging buah cokelat gelap kehitaman", [
        "F|Mengapa bagian ujung daging buah durian menjadi cokelat tua kehitaman?"]),
    (G, "gejala kekurangan hara pada daun", [
        "S|Daun durian pucat dan tepinya mengering, apakah itu kurang hara?"]),
    (G, "gejala kekurangan hara pada buah", [
        "S|Buah durian kecil dan bentuknya cacat, apakah itu kurang hara?"]),
    (G, "lubang gerekan dan kotoran ulat pada buah", [
        "S|Kulit buah durian ada lubang dan kotoran ulat, itu ulat apa?"]),
    (G, "polinasi gagal saat hujan tinggi", [
        "S|Bunga durian tidak jadi buah setelah hujan terus-menerus, kenapa begitu?"]),
    # ---------------- panduan_umum_penyakit ----------------
    (K, "OPT pada bunga, tunas, dan buah (kutu putih, tungau, kutu sisik, cendawan)", [
        "F|Hama dan penyakit apa yang menyerang bunga, tunas, dan buah durian?"]),
    (K, "bercak alga Cephaleuros dan embun hitam Meliola", [
        "S|Bercak alga dan embun hitam pada daun bibit durian itu apa penyebabnya dan bagaimana mengatasinya?"]),
    (K, "busuk akar Pythium", [
        "S|Cara menangani busuk akar yang disebabkan Pythium pada durian bagaimana?"]),
    (K, "busuk akar-batang (canker), Phytophthora palmivora", [
        "F|Bagaimana penularan dan penanganan busuk akar-batang Phytophthora pada durian?"]),
    (K, "cendawan penyebab busuk pascapanen", [
        "S|Cendawan apa yang membuat durian busuk setelah dipanen dan bagaimana mencegahnya?"]),
    (K, "gambaran hama durian (tupai, tikus, kera, dll.)", [
        "S|Hewan apa saja yang sering merusak kebun durian seperti tupai dan tikus?"]),
    (K, "hawar daun (Rhizoctonia) pada bibit durian", [
        "S|Bagaimana cara mengatasi hawar daun pada bibit durian?"]),
    (K, "kumbang penggerek kayu Xyleborus dan rayap Coptotermes pada bibit durian", [
        "F|Bagaimana mengendalikan kumbang penggerek kayu dan rayap pada bibit durian?"]),
    (K, "kutu loncat Allocaridara malayensis", [
        "S|Kutu loncat pada durian itu berbahaya atau tidak, dan bagaimana mengatasinya?"]),
    (K, "kutu putih (mealybug)", [
        "S|Kutu putih di durian menyerang bagian mana dan bagaimana cara membasminya?"]),
    (K, "mati cabang/ranting Upasia salmonicolor", [
        "F|Apa penyebab cabang durian mati karena jamur upas dan bagaimana pencegahannya?"]),
    (K, "mati pucuk dan layu pada bibit durian oleh Phytophthora", [
        "S|Bibit durian mati pucuk dan layu itu karena apa dan bagaimana penanganannya?"]),
    (K, "pencegahan jamur upas melalui jarak tanam dan pemangkasan", [
        "S|Apakah jarak tanam dan pemangkasan bisa mencegah jamur upas pada durian?"]),
    (K, "pengelolaan penggerek buah Hypoperigea leprosticta", [
        "S|Bagaimana cara mengatasi ulat penggerek buah durian?"]),
    (K, "pengelolaan penggerek bunga Prays", [
        "S|Bagaimana mengelola serangan ulat penggerek bunga di kebun durian?"]),
    (K, "pengendalian hama terpadu dan empat cara pengelolaan OPT", [
        "F|Apa saja empat cara pengelolaan organisme pengganggu tumbuhan pada durian?"]),
    (K, "penggerek batang Xyleutes leuconotus", [
        "S|Penggerek batang durian itu hama apa dan bagaimana mengendalikannya?"]),
    (K, "penggerek biji Mudaria luteileprosa", [
        "S|Ulat penggerek biji durian bagaimana cara mencegahnya?"]),
    (K, "penyimpangan fisiologis: buah basah", [
        "S|Kenapa durian bisa menjadi buah basah dan apakah itu penyakit?"]),
    (K, "tungau Tetranychus dan belalang pada bibit durian", [
        "S|Tungau dan belalang pada bibit durian bagaimana cara mengendalikannya?"]),
    (K, "waktu muncul dan pengendalian kanker batang", [
        "S|Kapan kanker batang biasanya muncul pada durian dan bagaimana mengendalikannya?"]),
    (K, "pengendalian kutu loncat pada durian", [
        "F|Langkah apa yang ditempuh untuk menekan serangan kutu loncat di kebun durian?"]),
    (K, "pengelolaan mati cabang Upasia salmonicolor", [
        "S|Bagaimana mengelola cabang durian yang mati terserang jamur upas?"]),
    (K, "penggerek bunga Prays sp.", [
        "S|Hama Prays penggerek bunga itu seperti apa dan bagaimana cara menghadapinya?"]),
]
