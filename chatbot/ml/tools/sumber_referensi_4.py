"""Dataset pertanyaan dari REFERENSI (bagian 4): sumber A = Buku Lapang Budidaya Durian (Ditjen Hortikultura, 2021).

Halaman = nomor halaman cetak buku (angka pada kaki halaman "Buku Lapang Budidaya Durian N"; lampiran melanjutkan nomor yang sama).
Pertanyaan disusun peneliti BERDASARKAN topik/istilah pada buku; angka, dosis, dan cara tidak ditulis di pertanyaan.
Penanda gaya: F = formal, S = sehari-hari, P = bahasa petani/lisan.  KB: y = sudah ada di KB, s = sebagian, n = belum.
Format baris: (kode sumber, bab/subbab, halaman cetak, intent, topik, kb, [pertanyaan...])

Bagian buku yang TIDAK dipakai karena bukan intent chatbot: manfaat dan kandungan gizi (hal. 60-62), sentra produksi dan negara ekspor
(hal. 66-67), nomor kontak penangkar (hal. 90-91), tim penyusun (hal. 92).
"""
from sumber_referensi_1 import A, G, K, P

BIBIT_A = [
    ("A", "Pendahuluan 2. Varietas durian yang sudah terdaftar", "3-4", A, "jumlah dan daftar varietas terdaftar di Kementan", "s", [
        "F|Berapa jumlah varietas durian yang sudah terdaftar di Kementerian Pertanian dan di mana daftar lengkapnya?",
        "S|Kalau mau cek durian apa saja yang sudah terdaftar resmi, lihatnya di mana?",
        "P|Duren Petruk sama Perwira itu termasuk yang sudah terdaftar nggak?",
        "F|Apakah varietas Aspar, Bentara, dan Hepe termasuk varietas durian unggul yang terdaftar?"]),
    ("A", "Pendahuluan 2. Varietas durian yang sudah terdaftar", "4", A, "durian yang belum terdaftar", "n", [
        "F|Apakah ada jenis durian lain yang belum terdaftar di Kementerian Pertanian?",
        "P|Duren kampung yang nggak ada di daftar resmi itu masih boleh ditanam nggak?"]),
    ("A", "Bab II Persiapan benih (spesifikasi benih)", "10-11", A, "syarat benih siap tanam (tinggi, umur, tunas, percabangan)", "y", [
        "F|Apa saja spesifikasi benih durian yang layak ditanam di lapangan?",
        "S|Bibit durian itu minimal setinggi dan seumur berapa baru boleh ditanam?",
        "P|Bibit duren udah dua kali keluar pucuk baru, itu udah bisa ditanam belum?",
        "S|Bibit durian siap tanam itu batangnya harus kayak gimana?"]),
    ("A", "Bab II Persiapan benih (spesifikasi benih)", "10", A, "bibit dari perbanyakan vegetatif dan varietas terdaftar", "y", [
        "F|Mengapa benih durian sebaiknya berasal dari sambung pucuk atau okulasi dan dari varietas terdaftar?",
        "P|Lebih bagus mana, bibit duren dari biji atau dari sambungan?",
        "S|Kenapa bibit durian harus yang berlabel atau bersertifikat?"]),
    ("A", "Bab II Persiapan benih (jumlah benih)", "11", A, "jumlah benih dan cadangan penyulaman", "s", [
        "F|Berapa kelebihan jumlah benih durian yang sebaiknya disiapkan sebagai cadangan penyulaman?",
        "S|Beli bibit durian sebanyak lubang tanam aja cukup, atau perlu lebihan?",
        "P|Kalau ada bibit duren yang mati, perlu nyiapin bibit cadangan berapa persen?"]),
    ("A", "Lampiran 9 Daftar penangkar dan pelaku usaha durian", "90-91", A, "daftar penangkar benih durian", "s", [
        "F|Di mana saya bisa mendapatkan daftar penangkar benih durian dari Kementerian Pertanian?",
        "S|Penangkar bibit durian yang terdaftar ada di daerah mana saja?",
        "P|Mau beli bibit duren yang bener, nyari penangkarnya di mana ya?"]),
    ("A", "Lampiran 5 A.1 Semaian batang bawah", "74-75", A, "batang bawah dari biji dan kelemahan tanam langsung dari biji", "s", [
        "F|Mengapa durian yang langsung ditanam dari biji kurang dianjurkan?",
        "S|Tanam durian dari biji aja kenapa hasilnya bisa beda dari pohon induknya?",
        "P|Duren dari biji itu lama berbuahnya nggak?"]),
]

PERAWATAN_A = [
    ("A", "Pendahuluan 1. Persyaratan tumbuh (iklim)", "2", P, "syarat iklim: curah hujan, bulan basah dan kering, suhu, cahaya", "s", [
        "F|Bagaimana kondisi curah hujan, suhu, dan cahaya matahari yang optimal bagi tanaman durian?",
        "S|Durian butuh berapa bulan basah dan bulan kering dalam setahun?",
        "P|Daerah yang hujannya segini cocok nggak ya buat nanam duren?"]),
    ("A", "Pendahuluan 1. Persyaratan tumbuh (media dan air tanah)", "3", P, "syarat tanah: struktur, kedalaman solum, pH, air tanah", "s", [
        "F|Seperti apa struktur dan tingkat keasaman tanah yang baik untuk budidaya durian?",
        "S|Tanah yang bagus buat durian itu yang gimana, gembur atau berlempung?",
        "P|Air buat nyiram duren sebaiknya dari mana, sumur atau sungai?",
        "F|Mengapa analisis tanah dan air dianjurkan sebelum menanam durian?"]),
    ("A", "Pendahuluan 1. Persyaratan tumbuh (ketinggian tempat)", "3", P, "ketinggian tempat dan kemiringan lahan", "s", [
        "F|Pada ketinggian tempat berapa tanaman durian dapat tumbuh optimal?",
        "P|Lahan miring segini masih bisa ditanami duren atau harus dibuat teras?"]),
    ("A", "Lampiran 2 Jenis tanah yang cocok untuk durian", "63-65", P, "jenis tanah yang cocok (Aluvial, Andosol, Inceptisol, Podsolik, Latosol, Litosol, Oksisol, Podsol)", "n", [
        "F|Jenis tanah apa saja yang cocok untuk tanaman durian?",
        "S|Tanah Andosol sama Podsolik Merah Kuning bisa dipakai buat durian nggak?",
        "P|Tanah di kebun saya merah kekuningan, kalau ditanami duren perlu diapain?",
        "F|Jenis tanah mana yang memerlukan dolomit lebih banyak untuk budidaya durian?"]),
    ("A", "Bab I Persiapan lahan (tahapan)", "5", P, "tahapan awal persiapan lahan dan land clearing", "s", [
        "F|Apa saja tahapan persiapan lahan sebelum menanam durian?",
        "S|Pas buka lahan buat kebun durian, kayunya diapain?",
        "P|Sebelum nanam duren, denah kebun dibikin kayak gimana?"]),
    ("A", "Bab I Persiapan lahan (lahan pasang surut)", "5-6", P, "parit dan guludan untuk lahan pasang surut/rawa mineral", "n", [
        "F|Bagaimana menyiapkan parit dan guludan untuk durian di lahan pasang surut?",
        "P|Nanam duren di rawa pasang surut, kenapa harus bikin guludan?"]),
    ("A", "Bab I Persiapan lahan (jarak tanam)", "6-7", P, "jarak tanam lahan kering, lahan miring, dan lahan basah", "s", [
        "F|Berapa pilihan jarak tanam durian untuk lahan kering, lahan miring, dan lahan basah?",
        "S|Jarak tanam durian yang biasa dipakai di kebun itu berapa meter?",
        "P|Duren ditanam rapat atau jarang, mana yang dianjurkan buku lapang?"]),
    ("A", "Bab I Persiapan lahan (UHDP dan TTP)", "7", P, "sistem tanam rapat UHDP dan Triple Trees Planting", "n", [
        "F|Apa yang dimaksud dengan sistem Ultra High Density Plantation pada budidaya durian?",
        "S|Triple Trees Planting itu cara tanam durian yang seperti apa?",
        "P|Tanam duren tiga pohon dalam satu rumpun itu gimana polanya?"]),
    ("A", "Bab I Persiapan lahan (lubang tanam)", "7-8", P, "ukuran lubang tanam dan pemisahan lapisan tanah", "s", [
        "F|Bagaimana ukuran lubang tanam durian untuk tanah gembur dan tanah berlempung?",
        "S|Waktu gali lubang tanam durian, tanah atas dan bawahnya dipisah nggak?",
        "P|Lubang tanam duren dibiarkan terbuka dulu berapa hari sebelum ditanami?"]),
    ("A", "Bab I Persiapan lahan (pupuk dalam lubang tanam)", "8", P, "campuran pupuk organik dan dolomit di lubang tanam", "s", [
        "F|Pupuk apa saja yang dicampurkan ke tanah galian sebelum lubang tanam durian ditutup?",
        "P|Kenapa lubang tanam duren dikasih agen hayati sebelum ditanam?"]),
    ("A", "Bab II Persiapan benih (penyimpanan sementara)", "10-12", P, "penyimpanan dan perawatan benih sebelum tanam", "s", [
        "F|Bagaimana cara menyimpan dan merawat benih durian sementara sebelum ditanam?",
        "S|Bibit durian yang belum sempat ditanam sebaiknya ditaruh di mana?",
        "P|Bibit duren perlu dibiasakan dulu dengan tempat baru sebelum ditanam?",
        "F|Kapan benih durian di polibag perlu dipupuk selama menunggu waktu tanam?"]),
    ("A", "Bab II Persiapan benih (pemangkasan benih)", "11", P, "memangkas cabang pesaing dan tunas air di bawah sambungan", "s", [
        "F|Cabang apa saja yang dipangkas dari benih durian saat masih di polibag?",
        "P|Tunas yang tumbuh di bawah sambungan bibit duren perlu dibuang nggak?"]),
    ("A", "Bab III Penanaman (waktu dan arah benih)", "13", P, "waktu tanam dan arah pucuk benih", "s", [
        "F|Pada musim apa benih durian paling baik ditanam di kebun?",
        "S|Kenapa nanam durian sebaiknya sore hari dan awal musim hujan?",
        "P|Pucuk bibit duren waktu ditanam diarahkan ke mana?"]),
    ("A", "Bab III Penanaman (lubang biopori)", "13", P, "lubang biopori di dasar lubang tanam", "n", [
        "F|Apa fungsi lubang biopori di dasar lubang tanam durian?",
        "S|Lubang biopori itu perlu dibuat nggak waktu nanam durian di lahan rawa?"]),
    ("A", "Bab III Penanaman (membuka polibag dan menimbun)", "13-14", P, "membuka polibag dan menimbun pangkal batang", "s", [
        "F|Bagaimana cara membuka polibag dan menimbun benih durian yang benar?",
        "S|Waktu nanam bibit durian, polibagnya dibuka gimana biar akarnya nggak rusak?",
        "P|Pangkal batang duren yang baru ditanam ditimbun setinggi apa?"]),
    ("A", "Bab III Penanaman (ajir, naungan, mulsa)", "14", P, "ajir, naungan sementara, dan mulsa pada benih baru", "s", [
        "F|Kapan benih durian yang baru ditanam perlu diberi ajir dan naungan sementara?",
        "P|Bibit duren yang masih lemah perlu dipasangi ajir nggak?",
        "S|Mulsa jerami di sekitar batang durian muda itu gunanya apa?"]),
    ("A", "Bab III Penanaman (tanam di luar musim hujan)", "14-15", P, "perlakuan khusus tanam di luar musim hujan", "n", [
        "F|Apa perlakuan khusus bila benih durian terpaksa ditanam di luar musim hujan?",
        "P|Nanam duren pas musim kemarau, nyiramnya gimana biar nggak mati?"]),
    ("A", "Bab III Penanaman (UHDP kawat)", "15", P, "membentuk cabang dengan pelilitan kawat pada sistem TTP", "n", [
        "F|Bagaimana cara membentuk cabang durian ke arah luar dengan kawat pada sistem Triple Trees Planting?",
        "P|Cabang duren dililit kawat itu buat apa?"]),
    ("A", "Bab IV Pemupukan (tahapan umur)", "17", P, "pembagian tahap pemupukan menurut umur tanaman", "s", [
        "F|Bagaimana pembagian tahap pemupukan durian berdasarkan umur tanaman?",
        "S|Pemupukan durian yang belum berbuah dan yang sudah berbuah beda nggak?"]),
    ("A", "Bab IV Pemupukan (cara pemberian)", "17-18", P, "cara pemberian pupuk: alur, tabur, empat arah mata angin, biopori", "s", [
        "F|Ada berapa cara memberikan pupuk pada tanaman durian dan bagaimana masing-masing dilakukan?",
        "S|Pupuk durian ditabur di mana, di dekat batang atau di bawah tajuk terluar?",
        "P|Kenapa pupuk duren sebaiknya yang jenis nitrat kalau ditabur?"]),
    ("A", "Bab IV Pemupukan (tabel 1)", "19", P, "pupuk organik dan dolomit untuk durian belum berproduksi", "s", [
        "F|Pupuk apa yang diberikan pada durian yang belum berproduksi menurut Buku Lapang?",
        "S|Pupuk kandang buat durian muda dikasih kapan setelah tanam?"]),
    ("A", "Bab IV Pemupukan (tabel 2)", "19-21", P, "pemupukan masa awal produksi sampai produksi optimal", "s", [
        "F|Jenis pupuk apa saja untuk durian pada masa awal produksi hingga produksi optimal?",
        "S|Setelah panen selesai, durian dipupuk pakai apa dan kapan?",
        "P|Pupuk duren buat menjelang berbunga sama pas pembesaran buah itu beda ya?"]),
    ("A", "Lampiran 6 Kebutuhan hara N, P, K", "84", P, "kebutuhan hara nitrogen, fosfor, kalium berdasarkan umur", "n", [
        "F|Berapa kebutuhan hara nitrogen, fosfor, dan kalium tanaman durian menurut umurnya?",
        "S|Tabel kebutuhan hara durian per tahun itu dibagi berdasarkan apa?"]),
    ("A", "Lampiran 6 Rekomendasi fertigasi", "84", P, "rekomendasi pemupukan durian produktif melalui fertigasi per stadia", "n", [
        "F|Bagaimana rekomendasi pemupukan durian produktif melalui fertigasi pada setiap stadia pertumbuhan?",
        "P|Pupuk lewat air siraman buat duren yang lagi berbuah itu aturannya gimana?"]),
    ("A", "Lampiran 6 Perhitungan pupuk tunggal", "84-85", P, "menghitung pupuk tunggal dari kebutuhan hara", "n", [
        "F|Bagaimana cara menghitung kebutuhan urea, SP dan KCl dari kebutuhan hara tanaman durian?",
        "S|Cara ngitung pupuk tunggal buat kebun durian itu gimana?"]),
    ("A", "Bab VI Penyiangan", "36-37", P, "penyiangan gulma tanaman muda dan dewasa, larangan herbisida", "s", [
        "F|Bagaimana cara menyiangi gulma pada tanaman durian muda dan tanaman dewasa?",
        "S|Boleh nggak pakai herbisida buat bersihin rumput di kebun durian?",
        "P|Rumput di bawah pohon duren dewasa enaknya dibabat pakai apa?"]),
    ("A", "Bab VII Pemangkasan (tujuan dan jenis)", "38-39", P, "tujuan dan jenis pemangkasan durian", "s", [
        "F|Apa saja tujuan pemangkasan pada tanaman durian?",
        "S|Pemangkasan bentuk sama pemangkasan pemeliharaan durian bedanya apa?",
        "P|Kenapa pohon duren perlu dipangkas, biar cepat berbunga ya?"]),
    ("A", "Bab VII Pemangkasan (pemangkasan bentuk)", "39-40", P, "langkah pemangkasan bentuk: cabang primer, jarak, pengikatan", "s", [
        "F|Bagaimana langkah pemangkasan bentuk agar tajuk durian ideal?",
        "S|Cabang utama durian yang dipelihara itu berapa dan jaraknya gimana?",
        "P|Cabang duren dibuat mendatar itu caranya diikat pakai apa?"]),
    ("A", "Bab VII Pemangkasan (pemeliharaan fase berproduksi)", "43-44", P, "pemangkasan pemeliharaan durian berproduksi dan pewiwilan", "s", [
        "F|Kapan pemangkasan pemeliharaan dilakukan pada durian yang sudah berproduksi?",
        "S|Pewiwilan pucuk daun muda waktu buah durian membesar itu perlu nggak?",
        "P|Setelah duren habis panen, apa yang harus dipangkas?"]),
    ("A", "Lampiran 8 Alternatif cara pemangkasan", "89", P, "pola pemangkasan tunas dan pemangkasan pucuk benih", "n", [
        "F|Apa yang dimaksud pola pemangkasan satu-nol-satu pada tanaman durian?",
        "S|Pucuk batang bibit durian dipangkas setinggi apa dari tunas?",
        "P|Bekas pangkasan duren sebaiknya ditutup pakai apa?"]),
    ("A", "Bab VIII Topping", "45-46", P, "topping fase juvenil dan fase produksi", "s", [
        "F|Apa tujuan topping dan kapan topping dilakukan pada tanaman durian?",
        "S|Topping durian muda dan topping durian yang sudah lama berproduksi itu bedanya apa?",
        "P|Pucuk duren yang dipotong itu ditutup pakai apa biar nggak busuk?"]),
    ("A", "Bab IX Pengairan", "47", P, "volume, waktu, dan larangan pengairan menjelang berbunga/pemasakan", "n", [
        "F|Bagaimana ketentuan penyiraman tanaman durian saat tidak ada hujan?",
        "S|Kapan durian sebaiknya tidak disiram supaya bisa berbunga?",
        "P|Nyiram duren enaknya pagi atau sore?"]),
    ("A", "Bab X A.1 Penyerbukan buatan", "48-49", P, "penyerbukan buatan: waktu, alat, penyimpanan serbuk sari", "n", [
        "F|Kapan dan bagaimana penyerbukan buatan pada bunga durian dilakukan?",
        "S|Serbuk sari durian kalau belum dipakai disimpan di mana?",
        "P|Kawin buatan bunga duren itu malam jam berapa?"]),
    ("A", "Bab X A.2 Penjarangan", "49-51", P, "penjarangan bunga dan bakal buah", "s", [
        "F|Menurut Buku Lapang, berapa bunga dan bakal buah yang dipertahankan saat penjarangan durian?",
        "S|Satu dompol durian sebaiknya disisakan berapa bunga atau buah?",
        "P|Buah duren di ujung cabang itu dibuang atau dibiarkan?"]),
    ("A", "Bab X A.3 Perawatan bunga dan bakal buah", "51-52", P, "perawatan bunga: fungisida, insektisida, pupuk daun boron", "n", [
        "F|Apa saja perawatan yang dilakukan pada bunga dan bakal buah durian?",
        "S|Kalau pas bunga durian mekar turun hujan, apa yang harus disemprot?",
        "P|Pupuk daun boron buat duren disemprotkan sampai kapan?"]),
    ("A", "Bab XI Panen (persiapan)", "53-54", P, "persiapan menjelang panen: mengikat buah dan jaring", "s", [
        "F|Persiapan apa yang dilakukan menjelang panen durian?",
        "S|Buah durian diikat ke cabang itu gunanya apa?"]),
    ("A", "Bab XI Panen (kriteria panen)", "54", P, "kriteria buah siap panen", "y", [
        "F|Apa saja kriteria buah durian yang siap dipanen?",
        "S|Cara tahu durian udah bisa dipanen, dari duri dan bunyinya gimana?",
        "P|Duren yang udah tua tangkainya kelihatan kayak apa?"]),
    ("A", "Bab XI Panen (cara panen)", "54-55", P, "panen jatuhan dan panen petik", "s", [
        "F|Apa perbedaan panen jatuhan dan panen petik pada durian?",
        "S|Kalau panen petik, tangkai durian dipotong di bagian mana?",
        "P|Panen duren jam berapa yang dianjurkan?"]),
    ("A", "Bab XII Pasca panen", "56-57", P, "penanganan pasca panen: sortasi, kemas, label, distribusi", "s", [
        "F|Bagaimana tahapan penanganan pasca panen buah durian?",
        "S|Label di kemasan durian itu isinya apa saja?",
        "P|Duren habis dipanen dibersihkan pakai apa biar nggak lecet?"]),
    ("A", "Lampiran 5 B-C Penyambungan dan pemeliharaan benih", "77-80", P, "penyambungan pucuk dan pemeliharaan benih sambung", "n", [
        "F|Bagaimana langkah penyambungan pucuk pada benih durian?",
        "S|Setelah disambung, bibit durian perlu dijaga dengan cara apa?",
        "P|Bibit duren sambung kena jamur itu disemprot pakai apa?"]),
    ("A", "Lampiran 5 A.2 Tunas sambung", "76-77", P, "memilih tunas sambung dan pohon induk tunggal", "n", [
        "F|Bagaimana memilih tunas sambung durian dan apa yang dimaksud pohon induk tunggal?",
        "P|Tunas sambung duren yang sudah diambil harus dipakai dalam berapa jam?"]),
    ("A", "Lampiran 5 D Top working", "80-83", P, "top working untuk meremajakan atau mengganti varietas durian", "n", [
        "F|Apa yang dimaksud dengan top working pada tanaman durian dan apa kelebihannya?",
        "S|Durian tua yang produksinya turun bisa diremajakan tanpa ditebang?",
        "P|Nyambung duren tua dengan sambung sisip itu langkahnya gimana?"]),
    ("A", "Lampiran 7 Perlakuan pembungaan untuk mengatur panen", "86-88", P, "pemupukan fase generatif (inisiasi bunga dan pembesaran buah)", "n", [
        "F|Bagaimana pemupukan durian pada fase inisiasi bunga dan fase pembesaran buah menurut Buku Lapang?",
        "S|Pupuk MKP buat durian itu dikocor atau ditabur?",
        "P|Pupuk cair organik buat duren disemprot berapa kali kalau cuacanya kering?"]),
    ("A", "Lampiran 4 Sketsa pola tanam dan perkiraan produksi", "68-73", P, "pola jarak tanam dan perkiraan produksi per hektar", "n", [
        "F|Bagaimana perkiraan produksi durian per hektar pada berbagai pola jarak tanam?",
        "P|Tanam duren rapat atau biasa, mana yang hasilnya lebih banyak per hektar?"]),
]

PENYAKIT_A = [
    ("A", "Bab V Pengelolaan OPT (prinsip)", "22-23", K, "pengendalian hama terpadu dan empat cara pengelolaan OPT", "s", [
        "F|Apa itu sistem pengendalian hama terpadu pada budidaya durian dan kapan pestisida digunakan?",
        "S|Pengelolaan hama durian secara kultur teknis, mekanis, biologi, dan kimia bedanya apa?",
        "P|Enam tepat dalam pakai pestisida di kebun duren itu apa saja?",
        "S|Seberapa sering kebun durian perlu dipantau untuk melihat serangan hama?"]),
    ("A", "Bab V A.1 Ulat daun", "23-24", K, "pengelolaan ulat daun Marumba dyras", "s", [
        "F|Bagaimana pengelolaan ulat daun Marumba dyras secara mekanis dan biologi?",
        "P|Ulat yang makan daun duren sampai gundul, pakai cendawan apa buat ngendaliin?"]),
    ("A", "Bab V A.2 Penggerek buah Hypoperigea", "24-25", K, "pengelolaan penggerek buah Hypoperigea leprosticta", "s", [
        "F|Bagaimana mengelola penggerek buah Hypoperigea leprosticta pada durian?",
        "S|Semut rang-rang bisa dipakai buat usir ngengat penggerek buah durian?"]),
    ("A", "Bab V A.4 Kutu putih", "26-27", K, "pengendalian kutu putih dengan deterjen, musuh alami, insektisida nabati", "s", [
        "F|Bagaimana pengendalian fisik dan biologi terhadap kutu putih pada durian?",
        "S|Kutu putih di durian bisa disemprot pakai deterjen nggak?",
        "P|Musuh alami kutu putih di kebun duren itu apa ya?"]),
    ("A", "Bab V A.5 Penggerek biji", "27-29", K, "pengendalian penggerek biji secara mekanis (pembungkus buah, perangkap cahaya)", "s", [
        "F|Bagaimana cara mekanis mengendalikan penggerek biji durian?",
        "S|Buah durian dibungkus plastik buat cegah penggerek, dibungkusnya kapan?",
        "P|Lampu neon putih buat nangkap ngengat penggerek biji duren caranya gimana?"]),
    ("A", "Bab V A.6 Penggerek bunga", "29", K, "pengelolaan penggerek bunga Prays", "s", [
        "F|Bagaimana pengelolaan serangan penggerek bunga Prays pada durian?"]),
    ("A", "Bab V A.7 Penggerek batang", "29-30", K, "pengendalian penggerek batang secara mekanis, biologi, kimiawi", "s", [
        "F|Apa saja cara mengendalikan penggerek batang Xyleutes pada tanaman durian?",
        "P|Lubang gerekan di batang duren itu ditutup pakai apa?"]),
    ("A", "Bab V B.1 Kanker batang dan busuk akar", "31-33", K, "pengelolaan kanker batang: kultur teknis, hayati, kerokan, bubur bordo", "s", [
        "F|Bagaimana cara mengelola kanker batang pada durian yang disebabkan Phytophthora palmivora?",
        "S|Kulit batang durian yang sakit dikerok bentuknya gimana lalu diolesi apa?",
        "P|Trichoderma buat duren itu ditaburkan kapan?"]),
    ("A", "Bab V B.2 Mati cabang atau ranting", "33-35", K, "pengelolaan mati cabang Upasia salmonicolor", "s", [
        "F|Bagaimana pengelolaan penyakit mati cabang atau ranting pada durian?",
        "S|Cabang durian yang sakit dipotong berapa jauh dari bagian yang rusak?",
        "P|Fungisida apa yang dioles ke cabang duren yang kena jamur upas?"]),
    ("A", "Bab V B.3 Busuk akar Pythium", "35", K, "pengelolaan busuk akar Pythium", "n", [
        "F|Bagaimana mengelola busuk akar Pythium pada tanaman durian?",
        "P|Pohon duren yang akarnya busuk karena Pythium itu dibongkar atau diobati?"]),
]

GEJALA_A = [
    ("A", "Bab V B.1 Kanker batang dan busuk akar", "31", G, "pohon rebah setelah akar dan batang diserang", "n", [
        "F|Pohon durian saya rebah setelah akar dan batangnya sakit, apa penyebabnya?",
        "P|Duren daunnya kuning terus gugur, lalu pohonnya rebah, itu kenapa?"]),
    ("A", "Bab V B.2 Mati cabang atau ranting", "33-34", G, "jaring seperti sarang laba-laba pada cabang", "s", [
        "F|Ada lapisan seperti sarang laba-laba di cabang durian yang mengeras, penyakit apa itu?",
        "S|Cabang durian mati dan kulitnya kering waktu musim hujan, penyebabnya apa?"]),
    ("A", "Bab V B.3 Busuk akar Pythium", "35", G, "akar tampak normal dari luar tetapi jaringan kulit cokelat tua", "n", [
        "F|Akar durian terlihat normal dari luar tetapi jaringan kulitnya cokelat tua, apa penyebabnya?",
        "P|Duren sakit padahal akarnya kelihatan sehat, pas dikupas kulitnya cokelat tua, itu apa?"]),
    ("A", "Bab X A.3 Perawatan bunga dan bakal buah", "51", G, "bunga membusuk setelah hujan saat mekar", "n", [
        "F|Bunga durian membusuk setelah terkena hujan saat mekar, apa yang harus dilakukan?",
        "P|Bunga duren pada busuk habis hujan, itu kenapa ya?"]),
    ("A", "Bab V A.4 Kutu putih", "26", G, "embun madu, semut merah, dan jelaga pada durian", "s", [
        "F|Banyak semut merah dan permukaan daun durian menghitam, apa penyebabnya?",
        "P|Duren banyak semut rang-rang sama hitam-hitam di daun, itu tanda hama apa?"]),
]
