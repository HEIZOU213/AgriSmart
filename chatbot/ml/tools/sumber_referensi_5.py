"""Dataset pertanyaan dari REFERENSI (bagian 5): tiga sumber tambahan untuk tiga intent knowledge base yang masih lemah
(cara_memilih_bibit, panduan_umum_penyakit, identifikasi_gejala).

Sumber:
  E = Triwidodo, Wiyono, dan Ayuwati (2020), jurnal Agrovigor 13(1): 43-50. Halaman = halaman jurnal.
  F = Susiyanti dkk. (2022), SOP Produksi Benih Durian Varietas Siseupah. Halaman = nomor halaman cetak buku.
  H = Direktorat Tanaman Buah (2002), SPO Penerapan Sistem Jaminan Mutu (durian segar). Halaman = nomor halaman cetak pada salinan digital.

Pertanyaan disusun peneliti BERDASARKAN topik/istilah yang tertulis pada sumber; sumber tidak memuat pertanyaan pengguna.
Angka, dosis, dan cara tidak ditulis di pertanyaan; fakta ada pada jawaban (knowledge base). Gejala pada pertanyaan identifikasi_gejala
ditulis sebagai deskripsi pengguna (bukan sebagai fakta).
Penanda gaya: F = formal, S = sehari-hari, P = bahasa petani/lisan.  KB: y = sudah ada di KB, s = sebagian, n = belum.
Format baris: (kode sumber, bab/subbab, halaman, intent, topik, kb, [pertanyaan...])
"""
from sumber_referensi_1 import A, G, K, SUMBER

SUMBER.update({
    "E": ("Teknik Pembibitan dan Organisme Pengganggu Bibit Durian Menoreh Kuning di Kecamatan Kalibawang, Kulon Progo",
          "Triwidodo, H., Wiyono, S., dan Ayuwati, P. B.", 2020,
          "Agrovigor: Jurnal Agroekoteknologi 13(1): 43-50, doi:10.21107/agrovigor.v13i1.6061"),
    "F": ("SOP Produksi Benih Durian Varietas Siseupah", "Susiyanti, dkk.", 2022,
          "Media Edukasi Indonesia, Tangerang"),
    "H": ("Standar Prosedur Operasional (SPO) Penerapan Sistem Jaminan Mutu Durian", "Direktorat Tanaman Buah", 2002,
          "Direktorat Jenderal Bina Produksi Hortikultura, Departemen Pertanian"),
})

BIBIT_E = [
    ("F", "Target: kriteria benih siap salur", "4-6", A, "tinggi minimal benih bersertifikat yang boleh disalurkan", "y", [
        "F|Berapa tinggi minimal bibit durian bersertifikat yang boleh disalurkan?",
        "S|Bibit durian baru boleh dijual kalau sudah setinggi apa dari tempat sambungannya?",
        "P|Bibit duren yang sudah layak dijual itu tingginya minimal berapa?"]),
    ("F", "Persiapan batang bawah: umur batang bawah", "20", A, "umur batang bawah untuk sambung pucuk dan okulasi", "y", [
        "F|Pada umur berapa batang bawah durian siap disambung pucuk atau diokulasi?",
        "S|Biji durian disemai berapa bulan dulu sebelum disambung?",
        "P|Batang bawah duren umur segimana baru bisa diokulasi?"]),
    ("F", "Persiapan batang bawah: pemilihan biji", "14-20", A, "pemilihan biji dan pohon induk untuk batang bawah", "y", [
        "F|Bagaimana memilih biji durian yang akan dijadikan batang bawah?",
        "S|Biji durian yang bagus buat batang bawah itu ciri-cirinya apa?",
        "P|Ambil biji duren buat batang bawah, dari pohon yang umurnya berapa?"]),
    ("F", "Persiapan batang atas", "21-23", A, "pemilihan batang atas atau entres dari pohon induk terdaftar", "y", [
        "F|Dari pohon seperti apa batang atas atau entres durian sebaiknya diambil?",
        "S|Entres durian untuk disambung itu harus dari pohon induk yang bagaimana?",
        "P|Mata tunas duren buat okulasi sebaiknya diambil dari pohon yang gimana?"]),
    ("F", "Sambung pucuk dan okulasi", "28-36", A, "tahapan sambung pucuk dan okulasi serta pembukaan ikatan", "y", [
        "F|Apa perbedaan tahapan sambung pucuk dan okulasi pada bibit durian?",
        "S|Sambung pucuk durian dimulai dengan memotong batang bawah di bagian mana?",
        "P|Tali ikatan sambungan duren itu boleh dibuka kapan?"]),
    ("F", "Pendahuluan: mutu benih", "1-3", A, "aspek mutu bibit durian bermutu", "y", [
        "F|Aspek apa saja yang menentukan mutu bibit durian yang baik?",
        "S|Bibit durian bermutu itu dinilai dari sisi apa saja?",
        "P|Bibit duren yang bagus itu dilihat dari segi apa aja?"]),
    ("F", "Persiapan lahan pembibitan: pemindahan kecambah", "8-13", A, "umur pemindahan kecambah biji ke polibag", "y", [
        "F|Pada umur berapa kecambah biji durian dipindahkan ke polibag?",
        "S|Kecambah durian dipindah ke polibag setelah berapa minggu?"]),
    ("F", "Pemeliharaan benih: label dan benih siap salur", "39-40", A, "label dan sertifikasi benih durian", "y", [
        "F|Bagaimana ketentuan label dan sertifikasi pada benih durian yang akan disalurkan?",
        "S|Benih durian yang berlabel itu labelnya dipasang setelah diperiksa siapa?",
        "P|Bibit duren yang bersertifikat itu aturannya apa?"]),
    ("H", "Pemilihan dan pembibitan: batang bawah", "4-5", A, "persyaratan batang bawah durian", "y", [
        "F|Persyaratan apa yang harus dimiliki batang bawah durian menurut standar prosedur operasional?",
        "S|Batang bawah durian yang bagus itu harus tahan terhadap apa saja?",
        "P|Pilih batang bawah duren yang gimana biar tahan kering dan genangan?"]),
    ("H", "Pemilihan dan pembibitan: batang atas", "5", A, "persyaratan pohon induk sumber batang atas", "y", [
        "F|Bagaimana ciri pohon induk yang baik sebagai sumber entres durian?",
        "S|Pohon induk durian untuk ambil entres itu harus yang seperti apa?"]),
    ("H", "Pemilihan dan pembibitan: bibit siap tanam", "7", A, "ukuran, umur, dan kondisi fisik bibit okulasi siap tanam", "y", [
        "F|Bagaimana kriteria fisik bibit durian okulasi yang siap ditanam di kebun?",
        "S|Diameter batang bibit durian yang siap ke kebun itu sebaiknya berapa?",
        "P|Bibit duren okulasi umur berapa bulan baru bagus dibawa ke kebun?",
        "S|Perakaran bibit durian yang bagus itu seperti apa?"]),
    ("H", "Pemilihan dan pembibitan: langkah okulasi", "9-10", A, "langkah okulasi durian", "y", [
        "F|Bagaimana langkah-langkah okulasi pada batang bawah durian?",
        "S|Waktu okulasi durian, mata tunasnya dibalut atau dibiarkan terbuka?"]),
    ("E", "Teknik pembibitan: okulasi satu dan dua batang bawah", "44-45", A, "okulasi dengan satu dan dua batang bawah (double rootstock)", "y", [
        "F|Apa itu bibit durian okulasi dua batang bawah dan apa tujuannya?",
        "S|Bibit durian dengan dua batang bawah itu kelebihannya apa?",
        "P|Duren okulasi double rootstock bedanya apa sama yang biasa?",
        "F|Berapa umur dan tinggi batang bawah minimal untuk okulasi satu batang bawah pada durian Menoreh Kuning?"]),
]

PENYAKIT_E = [
    ("E", "Penyakit bibit: antraknosa", "46-49", K, "antraknosa (Colletotrichum) pada bibit durian", "y", [
        "F|Apa penyebab antraknosa pada bibit durian?",
        "S|Antraknosa di durian itu penyakit apa sebenarnya?",
        "P|Penyakit antraknosa di duren muda itu gara-gara jamur apa?"]),
    ("E", "Penyakit bibit: hawar daun", "46-49", K, "hawar daun (Rhizoctonia) pada bibit durian", "y", [
        "F|Apa itu hawar daun pada bibit durian dan apa penyebabnya?",
        "S|Hawar daun durian itu disebabkan jamur apa?",
        "P|Penyakit hawar daun di duren sering muncul nggak di bibit?"]),
    ("E", "Penyakit bibit: bercak daun", "46-49", K, "bercak daun Corynespora pada bibit durian", "y", [
        "F|Bagaimana penyakit bercak daun Corynespora pada bibit durian?",
        "S|Corynespora di durian itu menyerang bagian apa dan kapan paling sering muncul?"]),
    ("E", "Penyakit bibit: alga dan embun hitam", "46-49", K, "bercak alga Cephaleuros dan embun hitam Meliola", "y", [
        "F|Apa itu alga Cephaleuros dan embun hitam Meliola pada daun durian?",
        "S|Alga sama embun hitam di daun durian itu penyebabnya apa?"]),
    ("E", "Penyakit bibit: mati pucuk dan layu", "46-49", K, "mati pucuk dan layu pada bibit durian oleh Phytophthora", "y", [
        "F|Penyakit mati pucuk dan layu pada bibit durian disebabkan oleh apa?",
        "S|Phytophthora di bibit durian muncul pada umur berapa?",
        "P|Mati pucuk di bibit duren itu penyakit apa?"]),
    ("E", "Hama bibit: kutu loncat", "45-46", K, "kutu loncat Allocaridara pada bibit durian", "y", [
        "F|Apa itu kutu loncat Allocaridara pada bibit durian?",
        "S|Hama apa yang paling banyak menyerang bibit durian?",
        "P|Kutu loncat di bibit duren itu kapan paling banyak?"]),
    ("E", "Hama bibit: penggerek kayu dan rayap", "45-46", K, "kumbang penggerek kayu Xyleborus dan rayap Coptotermes pada bibit durian", "y", [
        "F|Bagaimana hama kumbang penggerek kayu Xyleborus menyerang bibit durian?",
        "S|Rayap Coptotermes merusak bagian mana dari bibit durian?",
        "P|Hama penggerek kayu di bibit duren itu apa namanya?"]),
    ("E", "Hama bibit: tungau dan belalang", "45-46", K, "tungau Tetranychus dan belalang pada bibit durian", "y", [
        "F|Apa itu tungau Tetranychus dan belalang sebagai hama bibit durian?",
        "S|Hama belalang di bibit durian itu jenisnya apa saja?"]),
    ("H", "Hama dan penyakit: prinsip pengendalian", "25-27", K, "urutan pengendalian dan penghentian pengendalian sebelum panen", "y", [
        "F|Bagaimana urutan prioritas pengendalian hama dan penyakit durian menurut standar prosedur operasional?",
        "S|Penyemprotan pestisida di kebun durian dihentikan kapan sebelum panen?",
        "P|Pakai pestisida di duren itu jadi pilihan yang keberapa?"]),
    ("H", "Hama: penggerek buah", "25", K, "musuh alami dan sanitasi penggerek buah", "y", [
        "F|Musuh alami apa saja yang dapat mengendalikan penggerek buah durian?",
        "S|Buah durian busuk karena penggerek itu sebaiknya diapakan?"]),
    ("H", "Hama: kutu loncat", "25", K, "pengendalian kutu loncat pada durian", "y", [
        "F|Bagaimana pengendalian kutu loncat pada tanaman durian?",
        "S|Kutu loncat di durian itu menghisap bagian apa?"]),
    ("H", "Penyakit: kanker batang dan mati pucuk", "25-26", K, "waktu muncul dan pengendalian kanker batang", "y", [
        "F|Kapan penyakit kanker batang pada durian paling sering muncul?",
        "S|Cara mengendalikan kanker batang durian dengan mengerok bagian yang sakit gimana?",
        "P|Kanker batang di duren itu muncul pas musim apa?"]),
    ("H", "Penyakit: busuk akar", "26", K, "pengendalian busuk akar melalui drainase dan batang bawah", "y", [
        "F|Bagaimana pengendalian busuk akar durian melalui drainase dan pemilihan batang bawah?",
        "P|Duren yang akarnya busuk itu sebaiknya dicabut atau dirawat?"]),
    ("H", "Penyakit: jamur upas", "27", K, "pencegahan jamur upas melalui jarak tanam dan pemangkasan", "y", [
        "F|Bagaimana mencegah jamur upas pada durian melalui jarak tanam dan pemangkasan?",
        "S|Jamur upas di durian bisa dikurangi dengan penyiangan nggak?"]),
]

GEJALA_E = [
    ("E", "Penyakit bibit: antraknosa", "46-49", G, "bercak cokelat berlingkar yang memutih dan mengering", "y", [
        "F|Daun bibit durian saya ada bercak cokelat kecil yang melebar berlingkar-lingkar lalu memutih dan mengering, itu penyakit apa?",
        "S|Bercak cokelat berlingkar di daun durian muda kok lama-lama jadi putih dan kering, kenapa ya?",
        "P|Daun bibit duren ada bercak coklat melingkar terus memutih kering, itu apa?"]),
    ("E", "Penyakit bibit: bercak daun", "46-49", G, "bercak cokelat dengan bagian tengah oranye dan tepi kuning", "y", [
        "F|Daun durian ada bercak cokelat yang bagian tengahnya oranye dan tepinya kuning, itu penyakit apa?",
        "P|Bercak di daun bibit duren tengahnya oranye ada pinggiran kuning, itu kenapa?"]),
    ("E", "Penyakit bibit: alga", "46-49", G, "bercak seperti karat oranye yang berubah hijau lalu putih", "y", [
        "F|Daun durian ada bercak seperti karat berwarna oranye yang lalu berubah hijau dan putih, itu apa?",
        "S|Bercak oranye kayak karat di daun durian terus jadi putih kering, kenapa ya?"]),
    ("E", "Penyakit bibit: embun hitam", "46-49", G, "lapisan hitam berbulu pada permukaan daun yang terasa kasar", "y", [
        "F|Permukaan daun durian ditutupi lapisan hitam berbulu sehingga terasa kasar, itu penyakit apa?",
        "P|Daun duren ada bintik hitam berkelompok yang kasar kalau dipegang, itu apa ya?"]),
    ("E", "Penyakit bibit: hawar daun", "46-49", G, "bercak kebasahan yang melebar dan daun berubah cokelat", "y", [
        "F|Daun bibit durian muncul bercak basah yang melebar lalu daunnya hijau kecokelatan dan akhirnya cokelat, penyebabnya apa?",
        "S|Daun durian basah melebar terus cokelat semua, itu penyakit apa?"]),
    ("E", "Penyakit bibit: mati pucuk dan layu", "46-49", G, "pucuk cokelat lunak, bibit sehat tiba-tiba layu, akar hitam", "y", [
        "F|Pucuk bibit durian saya cokelat dan lunak, daunnya rontok, dan akarnya menghitam membusuk, itu kenapa?",
        "S|Bibit durian yang tadinya sehat tiba-tiba layu dan pangkal batangnya cokelat, penyebabnya apa?",
        "P|Bibit duren tiba-tiba layu, akarnya hitam busuk, itu penyakit apa?"]),
    ("E", "Hama bibit: kutu loncat dan tungau", "45-46", G, "bintik kuning kecil pada daun bibit yang lalu kering dan rontok", "y", [
        "F|Daun bibit durian ada bintik-bintik kuning kecil lalu mengering dan rontok, hama apa itu?",
        "S|Bintik kuning kecil di daun durian muda yang akhirnya kering, itu serangan apa ya?",
        "P|Daun bibit duren banyak bintik kuning kecil terus rontok, kenapa ya?"]),
    ("E", "Hama bibit: penggerek kayu", "45-46", G, "lubang kecil pada batang bibit yang mengering", "y", [
        "F|Batang bibit durian berlubang kecil dan bibitnya mengering, di bawah kulitnya ada bekas gerekan, hama apa itu?",
        "P|Bibit duren batangnya ada lubang kecil terus kering, itu kenapa?"]),
    ("E", "Hama bibit: rayap", "45-46", G, "kambium batang habis dan bibit lapuk lalu mati", "y", [
        "F|Batang bibit durian lapuk bagian dalamnya dan akhirnya mati, apakah itu serangan rayap?",
        "S|Bibit durian lapuk dari pangkal sampai mati, penyebabnya apa?"]),
    ("E", "Hama bibit: belalang", "45-46", G, "daun berlubang bekas gigitan di tengah dan pinggir", "y", [
        "F|Daun bibit durian berlubang bekas gigitan di bagian tengah dan pinggir, hama apa yang menyebabkannya?",
        "P|Daun duren muda bolong-bolong digigit sesuatu, itu hama apa?"]),
    ("H", "Hama: kutu loncat", "25", G, "bintik cokelat, daun keriting, daun berlubang, dan tanaman kerdil", "y", [
        "F|Daun durian ada bintik cokelat, mengeriting, berlubang, dan tanamannya kerdil, hama apa itu?",
        "S|Daun durian keriting dan berlubang, tanamannya jadi kerdil, penyebabnya apa?"]),
    ("H", "Penyakit: kanker batang dan mati pucuk", "25-26", G, "bercak kecil basah pada cabang yang mengeluarkan lendir gelap", "y", [
        "F|Cabang durian ada bercak kecil basah yang melebar dan mengeluarkan lendir gelap, itu penyakit apa?",
        "S|Kulit batang durian cokelat tua, daun rontok, ranting mati dari ujung, itu penyakit apa ya?",
        "P|Batang duren keluar lendir gelap dari bercak basah, itu kenapa?"]),
]
