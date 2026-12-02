"""Pertanyaan tambahan per TOPIK knowledge base (satu blok per bagian KB), ditulis tangan.
Tujuan: setiap bagian KB punya cukup contoh latih agar pertanyaan spesifik diarahkan ke intent yang benar.
Tidak menyalin kalimat dari set uji (uji_v3, probe_dev); tumpang tindih otomatis dibuang oleh saring()."""

TOPIK = {
"panduan_perawatan": """
jarak tanam durian yang baik berapa meter
berapa jarak antar pohon durian
jarak tanam durian per hektar muat berapa pohon
jarak tanam durian sistem rapat atau renggang
berapa populasi pohon durian dalam satu hektar
sebaiknya durian ditanam dengan jarak berapa
bagaimana mengatur jarak tanam durian
lubang tanam durian ukurannya berapa
ukuran lubang tanam yang benar
membuat lubang tanam yang benar
cara bikin lubang tanam untuk bibit
lubang tanam sebaiknya sedalam apa
menggali lubang tanam sebelum menanam
ukuran lubang tanam untuk bibit durian
persiapan lubang tanam durian bagaimana
buat lubang tanam durian berapa dalam
lubang tanam durian disiapkan berapa minggu sebelum tanam
apa yang dicampurkan ke lubang tanam durian
apakah lubang tanam perlu diberi kapur dolomit
bagaimana cara menanam bibit durian yang benar
cara tanam durian dari polybag
langkah langkah menanam durian di kebun
kapan waktu yang tepat menanam durian
musim apa yang bagus untuk tanam durian
apakah durian ditanam waktu musim hujan
bagaimana cara memindahkan bibit durian ke lahan
tanam bibit durian sore hari atau pagi
perlu naungan setelah menanam bibit durian
perlu ajir atau penyangga untuk bibit durian muda
pupuk yang cocok untuk tanaman durian
jenis pupuk untuk durian
dosis pupuk durian per pohon
berapa kg pupuk npk untuk satu pohon durian
cara memupuk pohon durian
pupuk kandang untuk durian bagaimana
apakah durian perlu pupuk organik
kapan waktu pemupukan durian yang tepat
pemupukan durian muda dan dewasa beda tidak
cara menebar pupuk di sekitar pohon durian
pupuk setelah panen untuk durian apa
pupuk untuk merangsang bunga durian
apakah boleh memakai urea untuk durian
berapa kali pupuk durian dalam setahun
berapa liter air untuk menyiram durian
seberapa sering durian harus disiram
durian perlu disiram setiap hari tidak
cara menyiram bibit durian yang benar
penyiraman durian saat musim kemarau
apakah durian boleh tergenang air
kebutuhan air tanaman durian
sistem irigasi untuk kebun durian
kapan durian dikurangi penyiramannya
cara memangkas durian yang masih kecil
kapan waktu pemangkasan durian
pemangkasan cabang durian yang benar
apakah pohon durian perlu dipangkas
cara membentuk tajuk pohon durian
cara memotong cabang durian yang terlalu tinggi
apa itu topping pada pohon durian
cabang apa yang harus dibuang dari pohon durian
tanah seperti apa yang cocok untuk durian
berapa ph tanah yang baik untuk durian
durian cocok ditanam di ketinggian berapa
curah hujan yang cocok untuk durian
suhu yang cocok untuk tanaman durian
syarat tumbuh tanaman durian
apakah durian butuh sinar matahari penuh
durian bisa tumbuh di dataran rendah tidak
iklim yang bagus untuk durian
berapa tahun durian mulai berbuah
kapan durian berbunga
bagaimana merangsang durian supaya berbunga
mengapa pohon durian lama tidak berbuah
cara agar durian cepat berbuah
apa yang dilakukan setelah durian berbunga
perlu penjarangan buah durian tidak
berapa lama dari bunga mekar sampai buah matang
kapan durian siap dipanen
bagaimana tahu durian sudah matang di pohon
tanda durian siap dipetik
cara memanen durian yang benar
umur panen durian dari bunga berapa hari
panen durian jatuh sendiri atau dipetik
cara menyimpan durian setelah panen
cara mengendalikan gulma di kebun durian
perlu mulsa untuk durian tidak
cara menyiangi rumput di bawah pohon durian
drainase kebun durian yang baik
cara mengatasi lahan durian yang tergenang
membuat parit di kebun durian
cara okulasi durian
apa itu sambung pucuk pada durian
bagaimana cara memperbanyak durian
cara cangkok durian
perawatan durian muda supaya tumbuh subur
tips merawat pohon durian agar sehat
panduan merawat durian untuk pemula
bagaimana cara merawat durian dengan benar
yang perlu dilakukan petani durian rutin apa saja
""",
"cara_memilih_bibit": """
bibit durian yang berkualitas ciri cirinya apa
bagaimana membedakan bibit durian yang bagus
cara menilai bibit durian sebelum dibeli
bibit durian sehat itu seperti apa
kriteria bibit durian yang layak tanam
standar bibit durian siap tanam
apa yang harus dilihat saat membeli bibit durian
bibit durian okulasi atau biji lebih bagus
bedanya bibit sambung dan bibit biji durian
apakah bibit cangkok durian bagus
bibit durian umur berapa bulan siap ditanam
tinggi bibit durian yang ideal untuk ditanam
bibit durian setinggi berapa cm sebaiknya dibeli
umur bibit durian yang baik dibeli
varietas durian apa yang cocok untuk pemula
varietas durian apa yang paling menguntungkan
pilih durian musang king atau monthong
apa bedanya durian monthong dan musang king
varietas durian unggul nasional apa saja
durian bawor itu bagaimana
durian apa yang tahan di dataran rendah
jenis durian yang mudah dirawat
durian apa yang paling laku di pasaran
varietas durian yang cepat berbuah
cara memilih varietas durian untuk lahan saya
cara tahu bibit durian palsu
bagaimana menghindari tertipu bibit durian
bibit durian harus ada label tidak
bibit durian bersertifikat apakah penting
beli bibit durian dimana yang terpercaya
tempat beli bibit durian yang resmi
bibit durian online aman tidak
bagaimana memilih penangkar bibit durian
bibit durian seperti apa yang harus dihindari
ciri bibit durian yang jelek
bibit durian layu bisa ditanam tidak
bibit yang akarnya keluar dari polybag apakah masih bagus
panduan memilih bibit durian
tips memilih bibit durian yang baik
""",
"panduan_umum_penyakit": """
penyakit apa saja yang menyerang durian
hama apa saja yang menyerang tanaman durian
apa itu penyakit busuk akar pada durian
apa itu kanker batang durian
apa penyebab kanker batang pada durian
penyakit phytophthora pada durian itu apa
cara mengobati kanker batang durian
cara mengendalikan busuk akar durian
cara mencegah penyakit busuk pangkal batang durian
apakah kanker batang bisa menular ke pohon lain
bagaimana mencegah pohon durian terkena penyakit
pencegahan hama dan penyakit durian
sanitasi kebun durian untuk mencegah penyakit
apa itu penyakit antraknosa pada durian
cara mengatasi antraknosa
apa itu jamur upas pada durian
bagaimana mengatasi jamur upas
cara mengobati jamur upas pada batang durian
apa itu hawar daun pada durian
penyakit hawar daun bagaimana penanganannya
penyebab buah durian busuk
bagaimana mencegah busuk buah durian
apa itu hama penggerek batang durian
cara mengatasi penggerek batang
hama penggerek buah durian bagaimana mengendalikannya
bagaimana mengatasi hama ulat pada durian
hama ulat pemakan daun durian cara mengendalikannya
apa itu kutu putih pada durian
cara membasmi kutu pada daun durian
hama kutu loncat durian
cara mengendalikan semut di pohon durian
apa itu trichoderma untuk durian
pestisida nabati untuk durian
apakah boleh pakai fungisida untuk durian
apa fungisida untuk penyakit durian
berapa dosis insektisida untuk durian
cara menyemprot pestisida di kebun durian
penyakit durian yang paling berbahaya
penyakit durian yang paling sering muncul
penyakit durian menular lewat apa
""",
"identifikasi_gejala": """
daun durian menguning apa penyebabnya
kenapa daun durian saya kuning
daun durian pucat dan menguning
daun durian muda menguning kenapa
kenapa daun durian ada bercak coklat
bercak hitam pada daun durian
bercak pada buah durian apa itu
bintik bintik di daun durian
daun durian layu padahal sudah disiram
pohon durian layu mendadak
pohon durian mati tiba tiba kenapa
durian mengering dari ujung ranting
batang durian mengeluarkan getah
keluar cairan merah dari batang durian
kulit batang durian mengelupas dan membusuk
batang durian retak dan berair
daun durian bolong bolong
daun durian dimakan ulat
ada serangga di daun durian
ada lubang kecil di batang durian dan keluar serbuk
buah durian busuk di pohon
buah durian jatuh sebelum matang
buah durian rontok kecil kecil
ada ulat di dalam buah durian
ada jamur putih di batang durian
batang durian berjamur merah muda
daun durian ada lapisan putih seperti tepung
bunga durian rontok semua
durian tidak mau berbunga kenapa
pohon durian sudah besar tapi tidak berbuah kenapa
daun durian keriting kenapa
daun durian menggulung dan kerdil
pertumbuhan durian terhambat kenapa
daun durian ada semut dan hitam hitam
bibit durian layu dan mati
bibit durian daunnya menguning
bibit durian busuk pangkalnya
kenapa pohon durian saya meranggas
""",
}

# Pertanyaan di luar domain yang berbentuk perintah/tugas (mirip kata "kerjakan", "jadwal", "tugas") -> out_of_domain
OOD_TUGAS = """
tolong kerjakan tugas kuliah saya
bantu aku mengerjakan soal fisika
kerjakan soal ujian matematika ini
bantu saya selesaikan pr bahasa inggris
tolong jawab soal latihan kimia
kerjakan tugas makalah sejarah
bantu buat tugas presentasi untuk kelas
tolong selesaikan skripsi saya
bantu kerjakan soal cerita matematika
kerjakan pekerjaan rumah anak saya
jadwal pertandingan sepak bola hari ini
jadwal kereta api ke jakarta
jadwal sholat hari ini
jadwal kuliah semester ini
jadwal tayang film bioskop
jadwal operasi di rumah sakit
tugas yang harus dikerjakan guru apa saja
pekerjaan rumah tangga yang harus dilakukan
"""

# Celah yang ditemukan pada uji v4 (v4 kemudian berstatus set pengembangan; kalimat v4 TIDAK disalin).
CELAH = {
"operasional": """
barang yang hampir habis
barang apa yang hampir habis
barang yang stoknya sedikit lagi habis
ada barang yang mau habis
barang apa yang perlu dibeli lagi
sarana yang hampir habis
pupuk dan alat yang hampir habis
cek barang yang menipis
barang yang sudah habis
barang di gudang yang tinggal sedikit
berapa nilai semua barang di gudang
total pendapatan saya
total pendapatan panen
pendapatan dari panen sampai sekarang
total biaya keseluruhan
total semua biaya yang pernah saya keluarkan
total hasil panen saya
""",
"harga_produk": """
berapa harga pupuk kompos di marketplace
harga pupuk npk yang dijual di toko
harga alat semprot di toko online
cek harga produk yang saya jual
harga produk saya yang sedang dijual berapa saja
daftar harga produk yang saya tayangkan
durian monthong harganya berapa rupiah
berapa rupiah harga bibit durian bawor
durian musang king dijual dengan harga berapa
harga produk paling murah di marketplace
harga rata rata durian di marketplace
produk termahal di marketplace apa
berapa harga satu kilo durian di toko
harga bibit durian unggul di marketplace
""",
"stok_produk": """
sisa stok produk saya di marketplace berapa
stok bibit durian yang dijual berapa
bibit yang dijual di marketplace masih ada berapa
stok pupuk organik di marketplace
pupuk kompos masih tersedia di toko
produk kosong di toko saya apa saja
barang yang habis di marketplace
sisa durian bawor yang dijual berapa
durian duri hitam masih ada stoknya
produk saya yang sudah sold out
produk yang stoknya sudah nol
cek sisa barang yang saya jual
tersisa berapa produk di etalase toko saya
berapa barang yang masih bisa dibeli di toko saya
""",
"status_pertumbuhan": """
berapa pohon durian saya yang mati
ada berapa pohon yang mati di kebun
daftar pohon yang sakit di kebun saya
pohon saya yang kondisinya buruk yang mana
ada pohon yang bermasalah di kebun saya
pohon mana yang perlu perhatian
pohon durian yang kondisinya baik ada berapa
pohon yang layu menurut catatan monitoring
berapa pohon yang sehat
""",
"cara_memilih_bibit": """
""",
}

OOD_CELAH = """
cara membuat kue dari durian
resep pancake durian
resep sambal tempoyak
cara membuat lempok durian
bikin es durian yang enak
resep kolak durian
olahan makanan dari durian apa saja
cara membuat jus durian
ubah harga produk saya menjadi lebih murah
naikkan harga semua produk saya
turunkan harga bibit durian jadi setengah
ubah stok produk saya jadi 50
gaji pegawai kebun tetangga berapa
berapa pendapatan petani lain
hama pada tanaman jeruk bagaimana mengatasinya
hama pada pohon rambutan
penyakit pada tanaman cabai
hama kutu pada tanaman kopi
stok barang di warung dekat rumah
stok di supermarket sudah habis belum
cek harga barang di toko tetangga
harga emas hari ini
harga mobil baru berapa
"""
