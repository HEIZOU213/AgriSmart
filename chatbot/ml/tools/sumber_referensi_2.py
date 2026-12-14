"""Dataset pertanyaan dari REFERENSI (bagian 2): intent panduan_perawatan.
Lihat sumber_referensi_1.py untuk keterangan format. Sumber: B = Santoso (2016), C = Nuraini dkk. (2023), D = Ditjen Hortikultura (2021).
"""
P = "panduan_perawatan"

PERAWATAN_B = [
    ("B", "Bab III Syarat lokasi kebun", "9", P, "syarat lokasi kebun (iklim, ketinggian, tanah)", "y", [
        "F|Bagaimana syarat lokasi yang sesuai untuk kebun durian?",
        "S|Kondisi iklim, ketinggian, dan tanah seperti apa yang cocok buat tanam durian?",
        "P|Lahan kayak apa sih yang cocok buat kebun duren?",
        "S|Berapa curah hujan dan suhu yang dibutuhkan tanaman durian?"]),
    ("B", "Bab III Penentuan lokasi secara cepat", "9-10", P, "menilai kecocokan lokasi dan varietas", "n", [
        "F|Bagaimana cara menilai apakah suatu lokasi cocok untuk menanam durian?",
        "S|Kalau di sekitar lahan sudah ada pohon durian, apakah itu tanda lahannya cocok?",
        "P|Cara gampang tau lahan cocok buat duren itu gimana?"]),
    ("B", "Bab III Analisa tanah dan lahan curam", "10", P, "analisa tanah dan lahan curam", "n", [
        "F|Mengapa analisa tanah perlu dilakukan sebelum menanam durian?",
        "S|Apakah durian bisa ditanam di lahan yang curam atau miring?",
        "P|Lahan saya miring banget, bisa nggak ditanami duren?"]),
    ("B", "Bab IV Memangkas benih", "13", P, "memangkas benih sebelum tanam", "s", [
        "F|Bagaimana cara memangkas benih durian sebelum ditanam?",
        "S|Perlu nggak memangkas cabang durian sebelum ditanam ke lubang tanam?",
        "P|Cabang duren muda yang mana yang harus dibuang sebelum ditanam?"]),
    ("B", "Bab V Pembukaan lahan", "15", P, "pembukaan lahan", "n", [
        "F|Bagaimana cara membuka lahan untuk kebun durian?",
        "S|Sisa tebangan pohon waktu buka lahan kebun durian sebaiknya diapakan?",
        "P|Mau buka kebun duren, lahannya diberesin gimana dulu?"]),
    ("B", "Bab V Pola tanam", "15", P, "pola tanam monokultur/tumpang sari", "n", [
        "F|Apa saja pilihan pola tanam untuk kebun durian?",
        "S|Kebun durian bisa ditanami tanaman sela seperti kopi atau kakao?",
        "P|Duren bisa ditumpangsari sama tanaman lain nggak?"]),
    ("B", "Bab V Jarak tanam", "15-16", P, "jarak tanam dan pola tanam", "y", [
        "F|Berapa jarak tanam durian yang dianjurkan?",
        "S|Jarak tanam durian itu sebaiknya berapa meter, ya?",
        "P|Duren ditanam jarak berapa biar nggak sempit?",
        "F|Bagaimana pola tanam segi empat dan segi tiga pada kebun durian?",
        "S|Apakah jarak tanam durian berbeda menurut bentuk tajuknya?"]),
    ("B", "Bab V Lahan berlereng dan teras", "16", P, "teras pada lahan berlereng", "n", [
        "F|Bagaimana cara membuat teras pada kebun durian di lahan berlereng?",
        "S|Nanam durian di lereng itu barisannya diatur bagaimana?",
        "P|Kebun duren di tanah miring perlu dibuat teras nggak?"]),
    ("B", "Bab VI Penyiapan lubang tanam", "17", P, "lubang tanam", "y", [
        "F|Berapa ukuran lubang tanam yang dianjurkan untuk durian?",
        "S|Gimana cara menggali lubang tanam durian dan tanahnya dipisah?",
        "P|Lubang buat nanem duren digali sedalam apa?",
        "S|Kenapa tanah atas dan tanah bawah dipisahkan saat menggali lubang tanam durian?"]),
    ("B", "Bab VI Pencampuran pupuk dasar", "18", P, "pupuk dasar pada lubang tanam", "y", [
        "F|Bahan apa saja yang dicampurkan ke tanah galian sebagai pupuk dasar durian?",
        "S|Pupuk dasar lubang tanam durian itu apa saja dan berapa lama ditunggu sebelum tanam?",
        "P|Sebelum tanam duren, lubangnya dikasih pupuk apa dulu?"]),
    ("B", "Bab VII Sarana pengairan", "19", P, "sarana dan model pengairan", "s", [
        "F|Apa saja model pengairan untuk kebun durian?",
        "S|Penyiraman kebun durian bisa pakai sprinkler atau tetes?",
        "P|Nyiram duren enaknya pakai cara apa, manual atau pakai sprinkler?"]),
    ("B", "Bab VII Kebutuhan dan debit air", "19", P, "kebutuhan air per pohon dan per hektar", "n", [
        "F|Berapa perkiraan kebutuhan air untuk satu pohon durian?",
        "S|Kalau kebun durian satu hektar, kebutuhan airnya kira-kira berapa?",
        "P|Pakai toren sama pompa buat nyiram kebun duren, caranya gimana?"]),
    ("B", "Bab VII Modifikasi irigasi tetes dan tangkapan hujan", "20", P, "irigasi tetes sederhana dan tangkapan air hujan", "n", [
        "F|Bagaimana contoh modifikasi irigasi tetes sederhana untuk kebun durian?",
        "P|Ada cara sederhana nampung air hujan buat nyiram duren nggak?"]),
    ("B", "Bab VIII Tanaman pendahulu", "21", P, "tanaman pendahulu bagi durian muda", "n", [
        "F|Apa fungsi tanaman pendahulu bagi durian muda?",
        "S|Pisang itu ditanam dulu sebelum durian, untuk apa?",
        "P|Duren muda perlu ditanami pisang dulu nggak?"]),
    ("B", "Bab VIII Tumpangsari dan penutup tanah", "21-22", P, "tumpangsari dan penutup tanah", "n", [
        "F|Tanaman apa saja yang dapat ditumpangsarikan di kebun durian muda?",
        "S|Penutup tanah yang cocok untuk kebun durian apa saja?",
        "P|Di sela-sela duren muda boleh ditanami jagung atau kacang nggak?"]),
    ("B", "Bab IX Waktu menanam", "23", P, "waktu menanam", "y", [
        "F|Kapan waktu yang tepat untuk menanam bibit durian?",
        "S|Nanam durian sebaiknya pagi atau sore, dan musim apa?",
        "P|Bagusnya nanem duren itu kapan sih?"]),
    ("B", "Bab IX Pelaksanaan penanaman", "23-26", P, "langkah penanaman dari polybag", "y", [
        "F|Bagaimana langkah-langkah menanam bibit durian dari polybag ke lubang tanam?",
        "S|Cara menanam durian dari polybag itu bagaimana, posisi bidang sambungnya di mana?",
        "P|Gimana sih cara nanem bibit duren yang bener?",
        "S|Setelah durian ditanam di lubang tanam, perawatan awalnya apa saja?"]),
    ("B", "Bab X Naungan", "27-28", P, "naungan bibit muda", "y", [
        "F|Kapan naungan diperlukan pada tanaman durian muda dan apa bahan yang dapat digunakan?",
        "S|Tanaman durian muda di kebun perlu dikasih naungan nggak, pakai apa?",
        "P|Buat neduhin duren yang baru ditanam bisa pakai paranet atau daun kelapa?"]),
    ("B", "Bab XI Pemangkasan tanaman muda", "29", P, "pemangkasan tanaman muda", "y", [
        "F|Bagaimana cara memangkas tanaman durian muda?",
        "S|Kapan durian muda mulai dipangkas dan cabang mana yang dibuang?",
        "P|Duren masih kecil perlu dipangkas nggak, tunas air itu diapakan?"]),
    ("B", "Bab XI Perlakuan bekas potongan", "29", P, "perlindungan bekas potongan", "y", [
        "F|Bahan apa yang dapat dioleskan pada bekas pemangkasan durian?",
        "S|Bekas pangkasan durian perlu diolesi supaya tidak kena jamur?",
        "P|Habis motong cabang duren, lukanya dikasih apa?"]),
    ("B", "Bab XI Pemangkasan tanaman dewasa", "30-31", P, "pemangkasan tanaman dewasa", "y", [
        "F|Bagaimana cara memangkas pohon durian dewasa?",
        "S|Pohon durian yang sudah besar dipangkas supaya sinar matahari masuk, caranya bagaimana?",
        "P|Duren udah gede daunnya rimbun banget, mangkasnya gimana?"]),
    ("B", "Bab XI Arsitektur pohon yang dianjurkan", "30", P, "arsitektur pohon", "n", [
        "F|Bagaimana bentuk arsitektur pohon durian yang dianjurkan?",
        "S|Pohon durian itu idealnya bentuk cabangnya seperti apa?"]),
    ("B", "Bab XII Topping tajuk", "33-34", P, "topping tajuk", "s", [
        "F|Apa yang dimaksud dengan topping tajuk pada durian?",
        "S|Bagaimana cara melakukan topping supaya pohon durian tidak terlalu tinggi?",
        "P|Duren udah ketinggian, bisa dipotong pucuknya nggak?",
        "S|Apakah topping membuat cabang durian jadi melebar?"]),
    ("B", "Bab XIII Pengelolaan area perakaran", "35", P, "pengelolaan gulma di area perakaran", "y", [
        "F|Bagaimana pengelolaan gulma di bawah tajuk durian?",
        "S|Rumput di sekitar pohon durian dicabut atau dipotong?",
        "P|Gulma di bawah duren dibabat apa dicabut manual?"]),
    ("B", "Bab XIII Membumbun", "36", P, "pembumbunan", "n", [
        "F|Kapan pembumbunan diperlukan pada tanaman durian?",
        "S|Apakah membumbun pohon durian dewasa ada risikonya?",
        "P|Duren perlu dibumbun nggak, kapan?"]),
    ("B", "Bab XIII Mulsa", "36-37", P, "mulsa", "y", [
        "F|Apa manfaat pemberian mulsa pada kebun durian saat kemarau?",
        "S|Mulsa untuk durian bisa pakai jerami atau sekam?",
        "P|Biar tanah duren nggak kering pas kemarau, dimulsa pakai apa?"]),
    ("B", "Bab XIV Pemupukan tahun pertama dan kedua", "39", P, "pemupukan tahun 1-2", "y", [
        "F|Bagaimana pemupukan durian pada tahun pertama dan kedua?",
        "S|Durian umur setahun dua tahun dikasih pupuk apa dan kapan?",
        "P|Duren yang masih muda, di tahun pertama dan kedua, dipupuk kompos kapan?"]),
    ("B", "Bab XIV Pemupukan NPK tahun ketiga", "39", P, "pemupukan NPK tahun ke-3", "y", [
        "F|Kapan pupuk NPK mulai diberikan pada tanaman durian?",
        "S|Durian tahun ketiga dipupuk NPK bersama kompos dan kapur dolomit, caranya bagaimana?"]),
    ("B", "Bab XIV Pemupukan tahun keempat sampai kesepuluh", "39-40", P, "dosis pupuk berdasarkan ukuran batang", "y", [
        "F|Bagaimana menentukan dosis pupuk durian umur empat sampai sepuluh tahun?",
        "S|Dosis pupuk durian dihitung dari ukuran batang, bagaimana caranya?",
        "P|Duren umur lima tahun dipupuk berapa banyak?"]),
    ("B", "Bab XIV Pemupukan tahun di atas sepuluh", "40", P, "pupuk berdasarkan hasil panen", "s", [
        "F|Bagaimana dasar penentuan pupuk untuk pohon durian di atas sepuluh tahun?",
        "S|Pupuk pohon durian yang sudah tua dihitung dari hasil panen, bagaimana?"]),
    ("B", "Bab XIV Cara aplikasi pupuk", "40-41", P, "cara aplikasi pupuk", "y", [
        "F|Bagaimana cara menaburkan pupuk dan kompos pada tanaman durian?",
        "S|Pupuk durian ditabur di mana, dan di lahan miring caranya bagaimana?",
        "P|Cara ngasih pupuk ke duren itu ditabur atau dikubur?"]),
    ("B", "Bab XIV Frekuensi dan fertigasi", "41", P, "frekuensi pemupukan dan fertigasi", "s", [
        "F|Berapa kali pemupukan durian sebaiknya dilakukan dalam setahun?",
        "S|Apa itu fertigasi pada kebun durian?",
        "P|Pupuk duren itu lebih bagus sekali banyak atau sering tapi sedikit?"]),
    ("B", "Bab XV Pengelolaan bunga", "43-44", P, "pengelolaan bunga", "y", [
        "F|Bagaimana langkah pengelolaan bunga durian?",
        "S|Bunga durian yang terlalu banyak perlu dijarangkan, bagaimana caranya?",
        "P|Duren lagi berbunga, apa aja yang perlu dilakuin?",
        "S|Perlu nggak menyemprot pupuk daun waktu duren berbunga?"]),
    ("B", "Bab XV Pengelolaan bakal buah", "45-46", P, "pengelolaan bakal buah dan pembungkusan", "y", [
        "F|Bagaimana pengelolaan bakal buah durian?",
        "S|Bakal buah durian yang tidak normal dibuang atau dibiarkan?",
        "P|Duren udah mulai jadi bakal buah, apa yang harus dilakukan?",
        "S|Bagaimana cara pembungkusan buah durian?"]),
    ("B", "Bab XVI Panen jatuhan", "47", P, "panen jatuhan", "y", [
        "F|Bagaimana cara melakukan panen jatuhan pada durian?",
        "S|Biar buah durian yang jatuh tidak memar atau pecah, apa yang disiapkan?",
        "P|Nampung duren yang jatuh pakai jaring bisa nggak?"]),
    ("B", "Bab XVI Panen petik pohon", "48", P, "panen petik pohon", "s", [
        "F|Kapan panen petik pohon pada durian dilakukan?",
        "S|Durian dipetik langsung dari pohon itu untuk keperluan apa?",
        "P|Kapan duren boleh dipetik dari pohon?"]),
    ("B", "Bab XVI Umur panen", "48", P, "umur panen", "y", [
        "F|Bagaimana cara menentukan umur panen durian?",
        "S|Durian dipanen berapa hari setelah bunga mekar?",
        "P|Berapa lama duren dari bunga sampai bisa dipanen?"]),
    ("B", "Bab XVI Kriteria kematangan", "49", P, "ciri buah matang", "y", [
        "F|Apa saja ciri buah durian yang sudah matang?",
        "S|Gimana cara tahu durian udah masak di pohon?",
        "P|Duren udah matang apa belum, dilihat dari mana?",
        "S|Bunyi \"kedung\" saat buah durian dipukul menandakan apa pada kematangan buahnya?"]),
    ("B", "Bab XVI Cara panen", "50-51", P, "teknik memotong tangkai dan menangkap buah", "y", [
        "F|Bagaimana teknik memotong tangkai buah durian saat panen?",
        "S|Panen durian dari pohon itu butuh berapa orang dan alatnya apa?",
        "P|Cara metik duren biar nggak jatuh gimana?"]),
    ("B", "Bab XVI Pascapanen: penanganan", "52", P, "penanganan buah setelah panen", "s", [
        "F|Bagaimana penanganan buah durian segera setelah panen?",
        "S|Durian yang baru dipanen sebaiknya disimpan di mana supaya tidak berjamur?",
        "P|Habis dipanen, duren ditaruh pakai apa?"]),
    ("B", "Bab XVI Sortasi dan grade", "52", P, "sortasi dan grade buah", "n", [
        "F|Bagaimana pembagian kelas mutu atau grade buah durian?",
        "S|Apa syarat durian masuk grade A, B, dan C?",
        "P|Duren afkir itu yang kayak apa?"]),
    ("B", "Bab XVI Pengemasan dan pemanfaatan afkir", "52-54", P, "pengemasan dan pemanfaatan buah afkir", "n", [
        "F|Bagaimana cara mengemas buah durian untuk dipasarkan?",
        "S|Buah durian afkir bisa dimanfaatkan jadi apa?",
        "P|Gimana cara ngemas duren buat dikirim?"]),
]

PERAWATAN_C = [
    ("C", "Bab I Metode produksi in-off season", "3-4", P, "metode produksi durian in-off season", "n", [
        "F|Apa yang dimaksud dengan produksi durian in-off season?",
        "S|Bagaimana cara membuat durian berbuah di luar musim?",
        "P|Duren bisa dibuat berbuah di luar musim nggak, caranya gimana?"]),
    ("C", "Bab I Sarana dan prasarana", "5-7", P, "sarana prasarana in-off season", "n", [
        "F|Sarana apa saja yang dibutuhkan untuk produksi durian in-off season?",
        "P|Buat bikin duren berbuah di luar musim, butuh alat dan bangunan apa aja?"]),
    ("C", "Bab II Percepatan fase generatif", "8-11", P, "rekayasa lingkungan tumbuh (naungan dan penyinaran)", "n", [
        "F|Bagaimana mempercepat tanaman durian memasuki fase generatif?",
        "S|Naungan dan penyinaran pada durian muda diatur bagaimana?"]),
    ("C", "Bab II Pemberian nutrisi dan pengairan", "11-17", P, "nutrisi, pH tanah, dan pengairan untuk percepatan pertumbuhan", "n", [
        "F|Bagaimana pemberian nutrisi dan penyiraman untuk mempercepat pertumbuhan batang dan cabang durian?",
        "S|Apakah pH tanah perlu diperbaiki dengan dolomit untuk durian muda?"]),
    ("C", "Bab II Pemangkasan pemeliharaan", "17-18", P, "pemangkasan pemeliharaan", "s", [
        "F|Bagaimana pemangkasan pemeliharaan pada tanaman durian?",
        "P|Ranting duren yang nggak produktif dipangkas gimana?"]),
    ("C", "Bab II Pemangkasan topping", "19-22", P, "topping dan pewiwilan", "s", [
        "F|Bagaimana tahapan pemangkasan topping pada durian?",
        "S|Setelah topping pada durian, luka pangkasnya dilindungi pakai apa dan tunas baru diapakan?"]),
    ("C", "Bab II Cabang produksi bersudut lebar", "22-24", P, "membentuk cabang produksi bersudut lebar", "n", [
        "F|Bagaimana cara membentuk cabang produksi durian yang bersudut lebar dan kokoh?",
        "S|Cabang durian bisa diarahkan pakai tali atau pemberat, bagaimana caranya?",
        "P|Biar cabang duren melebar, ditarik pakai patok boleh nggak?"]),
    ("C", "Bab III Pengertian pembuahan in-off season", "26-28", P, "pengertian in-off season, early-season, late-season", "n", [
        "F|Apa perbedaan durian early-season dan late-season?",
        "S|Apa yang dimaksud pergeseran waktu panen durian?"]),
    ("C", "Bab III Karakteristik tanaman pada perlakuan pembungaan", "28-30", P, "kesiapan tanaman untuk perlakuan pembungaan", "n", [
        "F|Bagaimana menilai kesiapan tanaman durian sebelum perlakuan pembungaan?",
        "S|Perlu nggak mencatat data musim sebelumnya sebelum merangsang durian berbunga?",
        "P|Duren siap dirangsang berbunga itu dilihat dari mana?"]),
    ("C", "Bab III Rekomendasi teknologi pembungaan", "31", P, "teknologi pembungaan yang direkomendasikan", "n", [
        "F|Teknologi apa saja yang direkomendasikan untuk merangsang pembungaan durian?"]),
    ("C", "Bab III Stressing air", "31-37", P, "stressing air untuk merangsang bunga", "s", [
        "F|Apa yang dimaksud stressing air pada durian?",
        "S|Penyiraman durian dihentikan dulu supaya berbunga, bagaimana caranya dan kapan dipulihkan?",
        "P|Gimana cara stres air biar duren berbunga?"]),
    ("C", "Bab III Pengaturan pemupukan", "37-45", P, "pemupukan untuk inisiasi pembungaan (P-1, P-2)", "n", [
        "F|Bagaimana pengaturan pemupukan untuk inisiasi pembungaan durian?",
        "S|Pupuk apa yang diberikan sebelum durian berbunga?",
        "P|Pemupukan P-1 dan P-2 pada duren itu maksudnya apa?"]),
    ("C", "Bab III Varietas berbeda waktu pemasakan", "45-46", P, "menata varietas berbeda waktu pemasakan", "n", [
        "F|Bagaimana mengatur blok tanam durian agar waktu masak buahnya berbeda-beda dalam satu kebun?",
        "P|Biar panen duren di kebun nggak barengan, blok tanamnya diatur gimana?"]),
    ("C", "Bab III Zona agroekosistem berbeda", "47-50", P, "pengaruh wilayah dan ketinggian terhadap waktu panen", "n", [
        "F|Bagaimana pengaruh ketinggian tempat terhadap waktu panen durian?",
        "S|Waktu panen durian di tiap wilayah dan ketinggian itu sama atau beda?"]),
    ("C", "Bab III Zat Pengatur Tumbuh (ZPT)", "50-53", P, "zat pengatur tumbuh untuk pembungaan", "n", [
        "F|Apa fungsi zat pengatur tumbuh (ZPT) pada pembungaan durian?",
        "S|Apa risiko memakai ZPT berlebihan pada durian?",
        "P|Pakai ZPT buat duren itu syaratnya apa?"]),
    ("C", "Bab IV Pemeliharaan bunga: tanda keberhasilan", "54", P, "tanda keberhasilan dan kegagalan pembungaan", "s", [
        "F|Bagaimana tanda keberhasilan pembungaan durian?",
        "P|Kapan pembungaan duren dianggap gagal?"]),
    ("C", "Bab IV Pemeliharaan bunga", "54-63", P, "memelihara bunga agar tidak gugur", "s", [
        "F|Bagaimana cara memelihara bunga durian agar tidak gugur?",
        "S|Apa yang perlu dilakukan untuk menjaga bunga durian dari serangan hama?"]),
    ("C", "Bab IV Fase mata tunas hingga bunga pentol", "55-57", P, "fase perkembangan kuncup bunga", "n", [
        "F|Bagaimana tahapan perkembangan kuncup bunga durian sampai bunga pentol?",
        "S|Apa saja yang dilakukan saat bunga durian masih fase pentol?"]),
    ("C", "Bab IV Fase merekah hingga calon bakal buah", "57-60", P, "polinasi dan penyerbukan buatan", "n", [
        "F|Bagaimana cara melakukan penyerbukan buatan pada bunga durian?",
        "S|Kapan waktu penyerbukan bunga durian dan apa yang diamati?",
        "P|Penyerbukan duren dibantu manual bisa nggak, kapan waktunya?"]),
    ("C", "Bab IV Fase bakal buah hingga membentuk duri", "62-63", P, "seleksi bakal buah", "y", [
        "F|Bagaimana tahapan seleksi bakal buah durian sampai terbentuk duri?",
        "S|Bagaimana cara menyeleksi bakal buah durian yang akan dipelihara?"]),
    ("C", "Bab IV Pemeliharaan buah", "64-70", P, "pemeliharaan buah dari pembesaran hingga pemasakan", "n", [
        "F|Bagaimana pemeliharaan buah durian dari pembesaran hingga pemasakan?",
        "S|Pas buah durian lagi diisi daging, pemupukannya bagaimana?",
        "P|Duren lagi gede-gedenya buahnya, dirawat gimana?",
        "F|Apa yang perlu diamati saat buah durian memasuki fase pemasakan?"]),
    ("C", "Bab IV Penetapan dosis P-3", "67-70", P, "dosis pemupukan P-3 berdasarkan lingkar batang", "n", [
        "F|Bagaimana penetapan dosis pemupukan P-3 pada durian berdasarkan lingkar batang?",
        "P|Pupuk P-3 buat duren dosisnya ditentuin dari apa?"]),
    ("C", "Bab V Persiapan menjelang panen", "71-72", P, "persiapan menjelang panen", "n", [
        "F|Apa saja yang perlu dipersiapkan menjelang panen durian?",
        "S|Buah durian diikat dan dipasang jaring sebelum panen, untuk apa?",
        "P|Mau panen duren, siapin apa aja?"]),
    ("C", "Bab V Waktu dan kriteria panen", "72-74", P, "waktu dan kriteria panen sesuai tujuan pasar", "s", [
        "F|Bagaimana menentukan waktu panen durian sesuai tujuan pasar?",
        "S|Buah durian yang layak dipanen cirinya apa?"]),
    ("C", "Bab V Cara panen matang pohon/jatuhan", "74-78", P, "panen jatuhan dengan jaring dan pengemasan", "s", [
        "F|Bagaimana cara panen durian matang pohon atau jatuhan menggunakan jaring?",
        "S|Durian jatuhan dikumpulkan dan dikemas bagaimana?"]),
    ("C", "Bab V Cara panen petik", "78-81", P, "panen petik dan pemindahan ke penampungan", "s", [
        "F|Bagaimana langkah panen petik durian dan pemilihan buahnya?",
        "P|Gimana cara nurunin duren hasil petik biar nggak jatuh?",
        "F|Bagaimana buah durian dikumpulkan dan dipindahkan ke tempat penampungan setelah dipetik?"]),
    ("C", "Bab VI Pemulihan tanaman setelah panen", "82", P, "pemulihan tanaman setelah panen", "n", [
        "F|Mengapa tanaman durian perlu dipulihkan setelah panen?",
        "S|Habis panen, pohon durian diapain biar pulih?",
        "P|Duren habis panen, ngerawatnya gimana?"]),
    ("C", "Bab VI Hara yang hilang saat panen", "82", P, "pengembalian hara yang hilang saat panen", "n", [
        "F|Bagaimana menghitung hara yang hilang saat panen durian?",
        "S|Jumlah buah durian yang dipanen dicatat untuk apa?"]),
    ("C", "Bab VI Pemangkasan pemeliharaan setelah panen", "83-84", P, "pemangkasan setelah panen", "n", [
        "F|Bagaimana pemangkasan pemeliharaan pada durian setelah panen?",
        "S|Sisa pangkasan durian dibuang atau dikomposkan?",
        "P|Cabang duren mana yang dipangkas habis panen?"]),
    ("C", "Bab VI Pemupukan pemulihan", "84-87", P, "pemupukan pemulihan setelah panen", "n", [
        "F|Kapan dan bagaimana pemupukan pemulihan durian dilakukan setelah panen?",
        "S|Dosis pupuk durian setelah panen dilihat dari lingkar batang, bagaimana?",
        "P|Duren habis panen dipupuk pakai apa aja?",
        "S|Apakah durian introduksi dan durian nusantara dipupuk pemulihan pada waktu yang sama?"]),
    ("C", "Bab VI Tahapan pemupukan pemulihan", "87", P, "urutan kegiatan pemupukan pemulihan", "n", [
        "F|Apa urutan kegiatan pemupukan pemulihan pada durian?",
        "P|Ngasih pupuk pemulihan duren itu langkahnya apa aja?"]),
]

PERAWATAN_D = [
    ("D", "2.1 Karakteristik Lahan Rawa", "4-6", P, "karakteristik lahan rawa (zona, tipe luapan, lebak)", "n", [
        "F|Bagaimana karakteristik lahan rawa untuk pengembangan durian?",
        "S|Lahan rawa untuk durian itu dibagi jadi tipe apa saja menurut luapan airnya?",
        "P|Tanah rawa lebak dangkal bisa ditanami duren nggak?"]),
    ("D", "2.1 Tipologi lahan sulfat masam", "6", P, "lahan sulfat masam", "n", [
        "F|Apa yang dimaksud lahan sulfat masam untuk kebun durian di lahan rawa?",
        "S|Tanah sulfat masam untuk durian itu dibedakan berdasarkan apa?"]),
    ("D", "2.1 Pembuatan surjan", "7-11", P, "sistem surjan, guludan, tukungan", "n", [
        "F|Apa yang dimaksud dengan sistem surjan pada lahan rawa?",
        "S|Bagaimana cara membuat guludan atau tukungan untuk durian di lahan rawa?",
        "P|Nanem duren di rawa pakai surjan itu gimana caranya?",
        "S|Bagaimana memelihara surjan agar tetap baik untuk kebun durian?"]),
    ("D", "2.2 Tata air makro", "12-14", P, "tata air makro lahan rawa", "n", [
        "F|Bagaimana pengaturan tata air makro pada lahan rawa untuk durian?",
        "S|Apa beda sistem aliran satu arah dan dua arah di lahan rawa untuk kebun durian?"]),
    ("D", "2.2 Tata air mikro", "15-16", P, "tata air mikro dan sistem tabat", "n", [
        "F|Bagaimana pengelolaan air tingkat tersier di kebun durian lahan rawa?",
        "S|Apa itu sistem tabat di kebun durian lahan rawa?"]),
    ("D", "2.2 Jaringan saluran dan muka air tanah", "17-18", P, "muka air tanah untuk tanaman keras", "n", [
        "F|Bagaimana pengaturan muka air tanah untuk tanaman keras seperti durian di lahan rawa?"]),
    ("D", "2.3 Tata kelola ameliorasi", "18-21", P, "ameliorasi dan kebutuhan kapur", "n", [
        "F|Bahan pembenah tanah apa yang digunakan untuk durian di lahan rawa?",
        "S|Bagaimana menentukan kebutuhan kapur untuk durian di lahan rawa?",
        "P|Tanah rawa asam buat duren, dikasih kapur atau dolomit gimana?"]),
    ("D", "3.1 Persiapan tanam", "26-28", P, "lubang tanam pada sistem surjan", "n", [
        "F|Bagaimana persiapan lubang tanam durian pada sistem surjan?",
        "P|Duren di rawa ditanam rapat nggak, lubang tanamnya gimana?"]),
    ("D", "3.3 Penanaman", "32-33", P, "penanaman di lahan rawa", "s", [
        "F|Bagaimana tahapan menanam benih durian di lahan rawa?",
        "S|Bibit durian di rawa perlu ditopang ajir dan diberi naungan?"]),
    ("D", "3.4 Pemupukan", "34-36", P, "jenis pupuk dan analisa tanah", "s", [
        "F|Jenis pupuk apa yang dibutuhkan tanaman durian di lahan rawa?",
        "S|Pupuk makro dan mikro untuk durian itu apa saja?",
        "P|Duren perlu analisa tanah dulu sebelum dipupuk nggak?"]),
    ("D", "3.6 Penyiangan", "49-51", P, "penyiangan gulma", "y", [
        "F|Bagaimana cara penyiangan gulma pada durian muda dan dewasa?",
        "S|Penyiangan gulma di kebun durian pakai herbisida atau mesin potong rumput?"]),
    ("D", "3.7 Pemangkasan", "51-56", P, "pemangkasan bentuk dan pemeliharaan", "y", [
        "F|Bagaimana tahapan pemangkasan bentuk dan pemeliharaan pada durian?",
        "P|Beda pangkas bentuk sama pangkas pemeliharaan duren itu apa?"]),
    ("D", "3.8 Pembumbunan", "56-57", P, "manfaat pembumbunan", "n", [
        "F|Apa manfaat pembumbunan bagi akar dan tanah pada durian?"]),
    ("D", "3.9 Pengairan", "56-58", P, "pengairan menurut fase pertumbuhan", "y", [
        "F|Bagaimana pengairan durian menurut fase pertumbuhan?",
        "S|Menyiram durian lewat drip irigasi atau sprinkler, bagaimana tahapannya?"]),
    ("D", "3.10 Topping", "58-60", P, "topping pada fase juvenil dan berproduksi", "s", [
        "F|Bagaimana tahapan topping pada durian fase juvenil dan yang sudah berproduksi?",
        "S|Topping durian yang belum berproduksi dan yang sudah berproduksi sama atau beda?"]),
    ("D", "3.11 Penyerbukan buatan", "60-61", P, "penyerbukan buatan", "n", [
        "F|Pada jenis durian apa penyerbukan buatan diperlukan?",
        "S|Bagaimana tahapan penyerbukan buatan pada durian memakai serbuk sari?"]),
    ("D", "3.11 Penjarangan bunga dan bakal buah", "62-63", P, "penjarangan bunga dan bakal buah", "y", [
        "F|Bagaimana tahapan penjarangan bunga dan bakal buah durian?",
        "S|Untuk apa bunga dan bakal buah durian dijarangkan?"]),
    ("D", "3.11 Perawatan bunga dan bakal buah", "63-64", P, "perawatan bunga dan bakal buah dari OPT", "s", [
        "F|Bagaimana perawatan bunga dan bakal buah durian dari gangguan hama dan penyakit?"]),
    ("D", "3.12 Panen", "64-67", P, "persiapan, kriteria, dan cara panen", "y", [
        "F|Bagaimana persiapan dan kriteria panen durian?",
        "S|Panen jatuhan dan panen petik durian caranya bagaimana?"]),
    ("D", "3.13 Pasca panen", "67", P, "sortasi, pengemasan, pelabelan, distribusi", "n", [
        "F|Bagaimana penanganan pascapanen durian meliputi sortasi dan pengemasan?",
        "S|Durian setelah panen perlu diberi label dan dikemas bagaimana?"]),
]

PERAWATAN = PERAWATAN_B + PERAWATAN_C + PERAWATAN_D
