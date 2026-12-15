"""Dataset pertanyaan dari REFERENSI (bagian 3): intent identifikasi_gejala.
Gejala yang dipakai hanya yang TERTULIS pada referensi (halaman dicantumkan). Pertanyaan menanyakan penyebab dari gejala yang diamati
petani, tanpa menyebut diagnosis; jawaban/penyebabnya ada pada referensi. Lihat sumber_referensi_1.py untuk keterangan format.
"""
G = "identifikasi_gejala"

GEJALA = [
    ("B", "Bab IV Aklimatisasi: daun gugur setelah pengiriman", "13", G, "daun benih gugur setelah dikirim dari jauh", "n", [
        "F|Daun bibit durian yang baru dikirim dari jauh gugur pada minggu pertama, apakah itu normal?",
        "S|Bibit durian saya daunnya rontok setelah dikirim, kenapa?",
        "P|Bibit duren baru nyampe daunnya pada rontok, kenapa ya?"]),
    ("B", "Bab XVII Penggerek biji/buah", "55", G, "lubang gerekan dan kotoran ulat pada buah", "s", [
        "F|Kulit buah durian berlubang dan ada kotoran ulat yang keluar, apa penyebabnya?",
        "S|Kalau durian dibelah ada ulat berwarna merah keunguan, itu kenapa?",
        "P|Duren saya ada lubang kecil di kulitnya, keluar kotoran, kenapa ya?"]),
    ("B", "Bab XVII Kutu loncat", "57", G, "daun muda tertutup jelaga, daun mati dan gugur", "s", [
        "F|Daun muda durian rusak dan tertutup lapisan hitam seperti jelaga, apa penyebabnya?",
        "S|Daun durian yang terserang berat jadi mati dan gugur, itu karena apa?",
        "P|Daun duren mudanya hitam-hitam kayak jelaga, kenapa sih?"]),
    ("B", "Bab XVII Kutu putih", "58", G, "kutu bulat putih berkelompok dan jelaga pada bagian tanaman", "s", [
        "F|Ada kutu bulat putih berkelompok di daun, bunga, dan buah durian, itu hama apa?",
        "S|Buah dan bunga durian tertutup jelaga hitam, penyebabnya apa?",
        "P|Duren saya banyak kutu putih bergerombol, itu apa dan bahayanya apa?"]),
    ("D", "3.5 OPT: Kutu putih", "40", G, "pertumbuhan terhambat, bunga/putik/buah muda rontok", "s", [
        "S|Pucuk durian pertumbuhannya terhambat dan bunga atau buah mudanya rontok, kenapa ya?",
        "P|Duren pucuknya nggak tumbuh bagus, bunga sama buah mudanya rontok, kenapa?"]),
    ("B", "Bab XVII Mati pohon (die-back)", "59", G, "bercak putih pada batang yang membengkak dan melebar", "n", [
        "F|Muncul bercak putih pada kulit batang durian yang kemudian membengkak dan melebar, penyakit apa itu?",
        "P|Batang duren ada bercak putih terus bengkak, kenapa ya?"]),
    ("B", "Bab XVII Mati pohon (die-back)", "59", G, "kulit batang mengering, daun layu rontok, pohon mati", "s", [
        "F|Daun durian layu lalu rontok dan kulit batang mengering, kemungkinan penyakit apa?",
        "S|Pohon durian saya tiba-tiba mengering dan mati, apa penyebabnya?"]),
    ("B", "Bab XVII Busuk akar-batang (canker)", "61", G, "luka basah berlendir merah dan kulit batang membusuk", "y", [
        "F|Pada batang durian terdapat luka basah berlendir berwarna merah, penyakit apa itu?",
        "S|Kulit batang durian membusuk sampai kayunya kelihatan cokelat kemerahan, kenapa?",
        "P|Batang duren keluar lendir merah, itu kenapa ya?"]),
    ("B", "Bab XVII Busuk akar-batang (canker)", "61", G, "bercak kering pada daun berpola seperti bunga", "n", [
        "S|Daun durian ada bercak kering yang polanya seperti bunga, itu penyakit apa?"]),
    ("D", "3.5 OPT: Kanker batang dan busuk akar", "45", G, "cairan kental cokelat kemerahan, akar kehitaman, daun menguning lalu gugur", "y", [
        "F|Daun durian menguning lalu gugur dan akarnya membusuk kehitaman, apa penyebabnya?",
        "S|Kulit batang durian mengeluarkan cairan kental cokelat kemerahan, kenapa?"]),
    ("B", "Bab XVII Busuk buah Phytophthora", "62", G, "ujung buah membusuk dan keluar miselium putih", "y", [
        "F|Ujung buah durian membusuk dan keluar miselium putih, itu penyakit apa?",
        "P|Pucuk buah duren busuk terus ada jamur putihnya, kenapa ya?"]),
    ("B", "Bab XVII Penyakit pascapanen", "64", G, "bubuk putih pada buah dan busuk menyebar ke juring", "n", [
        "S|Buah durian setelah panen ditutupi bubuk putih dan busuknya menyebar cepat, kenapa?",
        "P|Duren habis dipanen berjamur putih terus busuk, kenapa ya?"]),
    ("B", "Bab XVII Buah mengkal", "65", G, "daging buah mengeras, tanpa rasa dan bau", "n", [
        "F|Daging buah durian mengeras dan tidak berasa maupun berbau, apa penyebabnya?",
        "P|Duren dibelah dagingnya keras, nggak ada rasa nggak ada bau, kenapa?"]),
    ("B", "Bab XVII Buah basah", "66", G, "daging buah berair dan lembek", "n", [
        "S|Setelah hujan deras sebelum panen, daging durian jadi lembek dan berair, kenapa?",
        "P|Duren dagingnya lembek dan berair, itu kenapa ya?"]),
    ("B", "Bab XVII Daging buah terbakar", "67", G, "ujung daging buah cokelat gelap kehitaman", "n", [
        "F|Ujung daging buah durian berubah cokelat gelap kehitaman, apa penyebabnya?",
        "P|Daging duren ujungnya item kayak gosong, kenapa?"]),
    ("B", "Bab XVI Pengemasan dan pemanfaatan afkir", "52", G, "buah cacat akibat serangan tupai/penggerek", "s", [
        "S|Buah durian saya rusak digigit binatang, itu hama apa?"]),
    ("D", "3.5 OPT: Ulat daun (Marumba dyras)", "37", G, "daun habis dimakan hingga tersisa tangkai", "s", [
        "F|Daun durian habis dimakan sampai tinggal tangkainya, apa penyebabnya?",
        "P|Pohon duren gundul tinggal tangkai daun, kenapa ya?"]),
    ("D", "3.5 OPT: Penggerek buah (Hypoperigea leprosticta)", "38", G, "larva menggerek kulit sampai biji, buah busuk dan rontok", "s", [
        "P|Buah duren rontok dan busuk, di dalamnya ada larva yang sampai ke biji, itu kenapa?"]),
    ("D", "3.5 OPT: Penggerek buah (Tirathaba ruptilinea)", "39", G, "larva melubangi kulit dan memakan daging buah", "s", [
        "F|Daging buah durian dimakan larva yang masuk lewat lubang di kulit, hama apa itu?"]),
    ("D", "3.5 OPT: Penggerek biji (Mudaria luteileprosa)", "41", G, "larva baru terlihat keluar dari buah saat panen", "y", [
        "S|Ada larva yang baru ketahuan keluar dari buah durian saat panen, itu hama apa?"]),
    ("D", "3.5 OPT: Penggerek bunga (Prays sp.)", "42", G, "kuncup bunga rusak dan bunga gugur", "n", [
        "F|Kuncup bunga durian rusak dan bunganya gugur, kemungkinan apa penyebabnya?"]),
    ("D", "3.5 OPT: Penggerek batang (Xyleutes leuconotus)", "43", G, "lubang gerekan pada batang, kotoran, cairan kemerahan, tanaman layu", "y", [
        "F|Pada batang durian ada lubang gerekan dengan kotoran dan cairan kemerahan, apa penyebabnya?",
        "P|Duren layu terus daunnya rontok, batangnya ada lubang, kenapa ya?"]),
    ("D", "3.5 OPT: Mati cabang (Upasia salmonicolor)", "47", G, "lapisan merah jambu seperti kerak, cabang mati", "s", [
        "F|Ada lapisan merah jambu seperti kerak pada batang durian dan cabangnya mati, penyakit apa itu?",
        "S|Cabang durian mengering saat musim hujan dan batangnya berkerak merah muda, kenapa?"]),
    ("D", "3.5 OPT: Busuk akar Pythium", "48", G, "pangkal akar cokelat membusuk, ujung cabang sakit lalu tunas muncul di bawahnya", "n", [
        "F|Kulit pangkal akar durian di atas tanah berwarna cokelat dan membusuk, penyakit apa itu?",
        "S|Ujung cabang durian sakit lalu tumbuh tunas dari cabang di bawahnya, itu kenapa?"]),
    ("C", "Bab III Karakteristik tanaman: gejala pada daun", "30", G, "gejala kekurangan hara pada daun", "n", [
        "F|Daun durian berwarna hijau pucat, kekurangan unsur hara apa?",
        "S|Daun durian kuning merata, apa penyebabnya?",
        "P|Tepi daun duren kering, itu kurang apa ya?",
        "S|Daun tua durian kuning tidak rata, apa kekurangan haranya?",
        "F|Daun durian renyah dan berbunyi 'krek' saat ditekuk, apa artinya?",
        "P|Daun duren rontok sebelum tua, kenapa?"]),
    ("C", "Bab III Karakteristik tanaman: gejala pada buah", "30", G, "gejala kekurangan hara pada buah", "n", [
        "F|Buah durian pada musim sebelumnya rasanya hambar, kemungkinan kekurangan unsur apa?",
        "S|Daging buah durian tidak pulen dan datar, kurang hara apa?",
        "P|Duren baunya kurang wangi, itu kurang apa ya?",
        "S|Daging buah durian menghitam seperti terbakar, kekurangan unsur apa?",
        "F|Buah durian lembek dan berwarna pucat, apa penyebabnya?"]),
    ("C", "Bab IV Pemeliharaan bunga: kegagalan pembungaan", "54", G, "calon bunga tidak muncul setelah perlakuan", "n", [
        "F|Calon bunga durian tidak muncul setelah perlakuan pembungaan, apa artinya?",
        "P|Udah dirangsang tapi duren nggak keluar calon bunga, kenapa ya?"]),
    ("C", "Bab IV Pemeliharaan bunga: gugur tangkai bunga", "54", G, "tangkai bunga gugur", "y", [
        "F|Tangkai bunga durian gugur, apa penyebabnya?",
        "S|Bunga durian saya rontok terus, kenapa ya?",
        "P|Kenapa bunga duren pada gugur?"]),
    ("C", "Bab IV Pemeliharaan bunga: benang sari layu", "54", G, "benang sari layu dan tertelungkup", "n", [
        "S|Benang sari bunga durian layu dan tertelungkup ke bawah, kenapa?"]),
    ("C", "Bab IV Pemeliharaan bunga: polinasi gagal", "54", G, "polinasi gagal saat hujan tinggi", "n", [
        "F|Penyerbukan bunga durian gagal setelah hujan deras saat bunga mekar, apa penyebabnya?"]),
    ("C", "Bab IV Fase merekah kelopak: kepala putik", "59", G, "kepala putik berubah kuning oranye", "n", [
        "S|Kepala putik durian berubah kuning oranye, itu pertanda apa?"]),
    ("C", "Bab IV Fase bakal buah hingga duri", "63", G, "bakal buah tidak sempurna atau berhimpitan", "s", [
        "F|Bakal buah durian bentuknya tidak sempurna, kenapa?",
        "P|Bakal buah duren saling berhimpitan, itu kenapa ya?"]),
    ("C", "Bab IV Pemeliharaan buah", "65", G, "buah rontok dan hambar saat curah hujan tinggi", "n", [
        "F|Buah durian rontok dan rasanya hambar, apa penyebabnya?",
        "P|Duren rontok dan hambar pas musim hujan, kenapa?"]),
]
