"""Sumber data DRAF - bagian 2: intent pengetahuan (bibit, perawatan, penyakit, gejala) dan out_of_domain."""

# ---------------------------------------------------------------- cara_memilih_bibit
BIBIT_INTI = """bagaimana cara memilih bibit durian yang bagus
ciri ciri bibit durian yang berkualitas apa saja
tips memilih bibit durian
cara membedakan bibit durian asli dan palsu
bibit durian yang baik itu seperti apa
bibit durian unggul itu yang bagaimana
varietas durian apa yang cocok untuk pemula
varietas durian apa yang paling menguntungkan
varietas durian apa yang paling laku
varietas durian yang cocok di dataran rendah
varietas durian yang cocok di dataran tinggi
varietas durian yang tahan penyakit
varietas durian yang cepat berbuah
bibit durian yang cepat berbuah
bibit durian genjah
lebih bagus bibit okulasi atau biji
beda bibit okulasi dan sambung pucuk
apa bedanya bibit cangkok dan okulasi
bibit durian dari biji atau sambung mana yang lebih baik
umur bibit yang ideal untuk ditanam
berapa umur bibit durian yang layak tanam
tinggi bibit durian yang ideal
tinggi minimal bibit durian siap tanam
ukuran bibit durian yang bagus
bibit durian yang sudah bisa dipindah ke lahan
kapan bibit siap dipindahkan
dimana beli bibit durian berkualitas
tempat membeli bibit durian yang terpercaya
penangkar bibit durian yang bagus
ciri penangkar bibit durian terpercaya
syarat bibit durian bersertifikat
apa itu bibit bersertifikat
bagaimana cara mengecek label bibit
bibit durian bersertifikat atau tidak
bagaimana mengetahui varietas bibit yang dibeli
cara memastikan bibit sesuai varietas
bibit durian yang sehat ciri cirinya
daun bibit yang bagus warnanya apa
akar bibit durian yang sehat
batang bibit durian yang baik
hindari bibit durian yang bagaimana
bibit durian yang tidak boleh dibeli
bibit murah apakah bagus
bibit durian kualitas super
pilih bibit musang king atau monthong
mana yang lebih bagus musang king atau duri hitam
musang king vs monthong enaknya mana
bibit durian apa yang cocok ditanam di lahan saya
bibit durian untuk pemula
rekomendasi bibit durian
rekomendasi varietas durian untuk bisnis
bibit durian yang disukai pasar
bibit durian yang bagus untuk dijual
cara seleksi bibit durian
cara menyeleksi bibit sebelum ditanam
syarat bibit layak tanam
kriteria bibit durian yang baik
standar mutu bibit durian
bibit durian tinggi berapa cm yang bagus
berapa jumlah daun bibit yang ideal
bibit durian yang sudah bersambung kuat
cara melihat sambungan bibit yang berhasil
bibit durian dengan polybag ukuran berapa
pilih bibit ukuran besar atau kecil
mending beli bibit kecil atau besar
bibit durian lokal atau unggul
apakah bibit durian lokal bagus
ciri bibit durian musang king asli
ciri bibit durian monthong asli
tips membeli bibit durian online
amankah beli bibit durian secara online
cara memilih bibit durian dengan benar
bagaimana memilih bibit yg baik
tips pilih bibit duren
cara milih bibit duren yg bagus
bibit duren yg bagus yg mana""".split("\n")
BIBIT_TPL = ["ciri bibit durian {v} asli", "cara memilih bibit durian {v}", "bibit {v} yang bagus seperti apa", "tips membeli bibit {v}",
             "apakah {v} cocok untuk pemula", "kelebihan durian {v}", "kekurangan durian {v}", "{v} cocok ditanam di dataran apa",
             "berapa lama {v} mulai berbuah", "bibit {v} okulasi atau sambung", "umur bibit {v} yang ideal", "apakah {v} tahan penyakit",
             "bagaimana cara memilih bibit {v} yang sehat", "perbedaan {v} dan {v2}", "lebih bagus {v} atau {v2}", "pilih {v} atau {v2} untuk bisnis"]

# ---------------------------------------------------------------- panduan_perawatan
PERAWATAN_INTI = """cara merawat pohon durian
perawatan pohon durian yang benar
bagaimana cara merawat durian agar cepat berbuah
tips merawat tanaman durian
panduan budidaya durian
cara budidaya durian
bagaimana menanam bibit durian
cara menanam durian yang benar
langkah langkah menanam durian
cara membuat lubang tanam durian
ukuran lubang tanam durian
persiapan lahan untuk menanam durian
jarak tanam durian yang ideal
berapa jarak tanam durian
jarak antar pohon durian
berapa pohon durian per hektar
bagaimana cara memupuk durian yang benar
pupuk apa yang bagus untuk durian
jenis pupuk untuk tanaman durian
dosis pupuk untuk durian muda
dosis pupuk durian dewasa
kapan waktu yang tepat memupuk durian
berapa kali durian dipupuk dalam setahun
pupuk kandang untuk durian berapa banyak
pupuk npk untuk durian
pupuk untuk merangsang bunga durian
pupuk untuk buah durian
cara memberi pupuk organik pada durian
berapa kali penyiraman dalam seminggu
kebutuhan air untuk tanaman durian
bagaimana cara menyiram durian
durian harus disiram berapa kali
cara menyiram bibit durian
penyiraman durian saat musim kemarau
cara memangkas pohon durian
kapan waktu pemangkasan durian
pemangkasan pohon durian yang benar
cara pangkas cabang durian
apa tujuan pemangkasan durian
cara membentuk tajuk pohon durian
kapan durian mulai berbuah
berapa tahun durian berbuah
durian berbuah berapa tahun setelah tanam
cara agar durian cepat berbunga
bagaimana merangsang pembungaan durian
musim bunga durian kapan
cara agar bunga durian tidak rontok
bagaimana penyerbukan durian
cara penjarangan buah durian
berapa buah yang dibiarkan per pohon
ph tanah yang cocok untuk durian
tanah yang cocok untuk durian
jenis tanah untuk menanam durian
ketinggian tempat yang cocok untuk durian
suhu yang cocok untuk durian
iklim yang cocok untuk durian
curah hujan untuk durian
apakah durian butuh naungan
perlu naungan untuk bibit durian
durian suka matahari atau teduh
perawatan durian saat musim hujan
perawatan durian saat kemarau
cara membuat drainase kebun durian
bagaimana mengatasi tanah tergenang di kebun durian
cara mulsa pohon durian
manfaat mulsa untuk durian
cara menyiangi gulma di kebun durian
cara membersihkan gulma di bawah pohon durian
bagaimana merawat durian yang baru ditanam
perawatan bibit durian di polybag
cara merawat bibit durian baru dipindah
cara memindahkan bibit durian dari polybag
kapan waktu tanam durian yang tepat
musim tanam durian
kapan durian siap panen
ciri durian siap panen
cara menentukan durian matang
umur buah durian saat dipanen
cara memanen durian yang benar
cara menyimpan durian setelah panen
cara mempercepat durian matang
cara membuat durian tidak cepat busuk
cara merawat pohon durian tua
cara meremajakan pohon durian
cara sambung pucuk durian
cara okulasi durian
cara mencangkok durian
bagaimana cara merawat durian musang king
cara rawat duren biar cepet berbuah
pupuk apa buat duren
cara pupuk duren yg bener
jarak tanam duren berapa meter
duren berbuah berapa lama
duren butuh disiram tiap hari ga
dosis pupuk duren berapa""".split("\n")
PERAWATAN_TPL = ["cara merawat durian {v}", "pupuk untuk durian {v}", "jarak tanam durian {v}", "berapa lama durian {v} berbuah",
                 "cara memangkas durian {v}", "kebutuhan air durian {v}", "cara agar durian {v} cepat berbunga", "perawatan durian {v} yang benar",
                 "dosis pupuk durian {v}", "cara menanam durian {v}", "kapan durian {v} siap panen", "ph tanah untuk durian {v}",
                 "cara {a} durian", "bagaimana {a} durian yang benar", "tips {a} durian", "kapan waktu {a} durian"]
AKTIVITAS_RAWAT = ["memupuk", "menyiram", "memangkas", "menanam", "menyiangi", "memulsa", "menyambung", "mengokulasi", "memanen", "menjarangkan buah",
                   "merawat bibit", "membuat lubang tanam", "mengairi", "menggemburkan tanah", "merangsang bunga"]

# ---------------------------------------------------------------- panduan_umum_penyakit
PENYAKIT_NAMA = ["busuk akar", "kanker batang", "phytophthora", "antraknosa", "hawar daun", "jamur upas", "busuk buah", "busuk pangkal batang",
                 "penggerek batang", "penggerek buah", "ulat pemakan daun", "kutu putih", "mati pucuk", "bercak daun", "embun jelaga",
                 "layu fusarium", "tungau", "ulat kantung", "kutu daun", "jamur akar putih"]
PENYAKIT_INTI = """penyakit apa saja yang menyerang durian
penyakit paling berbahaya pada durian
hama apa saja yang menyerang durian
hama dan penyakit tanaman durian
jelaskan tentang penyakit tanaman durian
informasi umum penyakit durian
apa itu busuk akar phytophthora
cara mengatasi kanker batang durian
bagaimana mencegah jamur pada durian
obat untuk antraknosa
penyebab penyakit hawar daun
fungisida apa yang cocok untuk durian
apa itu jamur upas
bahaya busuk buah durian
cara pengendalian hama penggerek batang
ciri ciri penyakit phytophthora
pencegahan penyakit durian
apa penyebab busuk pangkal batang
cara mencegah penyakit pada pohon durian
cara mengendalikan hama durian
cara mengendalikan penyakit durian secara organik
pestisida alami untuk durian
fungisida alami untuk durian
insektisida untuk hama durian
obat hama durian
obat penyakit durian
obat jamur pada pohon durian
apa itu trichoderma
manfaat trichoderma untuk durian
cara menggunakan trichoderma
apa itu fungisida sistemik
fungisida apa untuk phytophthora
bahan aktif fungisida untuk durian
cara menyemprot fungisida pada durian
apakah penyakit durian menular ke pohon lain
bagaimana penyakit durian menyebar
penyakit durian yang paling sering muncul
penyakit durian di musim hujan
penyakit pada bibit durian
penyakit pada buah durian
penyakit pada daun durian
penyakit pada batang durian
penyakit pada akar durian
hama pada buah durian
hama pada daun durian
hama pada batang durian
hama penggerek buah durian
bagaimana cara membasmi kutu putih pada durian
cara membasmi ulat pada daun durian
cara mengatasi tungau pada durian
cara mengatasi semut di pohon durian
apakah penyakit durian bisa disembuhkan
cara menyembuhkan pohon durian yang sakit
pertolongan pertama pohon durian sakit
pohon durian terkena kanker batang bagaimana
sanitasi kebun untuk mencegah penyakit
pentingnya sanitasi kebun durian
drainase dan penyakit durian
pengaruh kelembaban terhadap penyakit durian
kapan harus menyemprot fungisida
berapa kali semprot fungisida
dosis fungisida untuk durian
apa itu hama dan penyakit tanaman
apa perbedaan hama dan penyakit
apa itu jamur patogen pada tanaman
penyakit durian yang disebabkan jamur
penyakit durian yang disebabkan bakteri
penyakit durian yang disebabkan virus
penyakit apa yg sering nyerang duren
cara basmi hama duren
obat jamur duren yg bagus
duren kena kanker batang gmn
cara cegah penyakit duren""".split("\n")
PENYAKIT_TPL = ["apa itu {p}", "apa itu {p} pada durian", "penyebab {p} pada durian", "cara mengatasi {p}", "cara mengatasi {p} pada durian",
                "cara mencegah {p} pada durian", "obat untuk {p}", "obat {p} durian", "ciri ciri {p}", "ciri serangan {p} pada durian",
                "bahaya {p}", "pengendalian {p}", "cara mengendalikan {p} pada durian", "penjelasan tentang {p}", "pencegahan {p}",
                "bagaimana {p} menyebar", "apakah {p} berbahaya bagi durian", "penanganan {p} pada pohon durian", "{p} pada durian itu apa",
                "pestisida untuk {p}", "bagaimana cara menyembuhkan {p}"]

# ---------------------------------------------------------------- identifikasi_gejala
BAGIAN_GEJALA = {
    "daun": ["menguning", "bercak coklat", "bercak hitam", "bercak putih", "layu", "keriting", "mengering", "rontok", "bolong bolong",
             "dimakan ulat", "berlubang", "menggulung", "pucat", "berwarna kemerahan", "ada jamur putih", "lengket dan hitam", "berjelaga",
             "terlihat kerdil", "gugur semua", "ada kutu"],
    "batang": ["keluar getah", "mengelupas", "berair", "busuk", "retak", "ada lubang", "ada serbuk gergaji", "berwarna kehitaman",
               "ada jamur", "membusuk di pangkal", "mengeluarkan cairan merah", "kulit kayu terkelupas", "terdapat luka"],
    "buah": ["busuk", "rontok sebelum matang", "berlubang", "ada ulat", "bercak hitam", "membusuk dari dalam", "kecil dan kerdil",
             "retak", "ada jamur", "cacat", "tidak berkembang", "ada serangga", "berbau busuk", "mengering"],
    "akar": ["busuk", "berwarna coklat", "berjamur", "tidak tumbuh", "membusuk dan berbau"],
    "ranting": ["mengering", "mati", "ada lapisan merah muda", "patah", "kering dari ujung"],
    "bunga": ["rontok", "tidak jadi buah", "berwarna hitam", "dimakan serangga", "busuk"],
    "pucuk": ["mati", "layu", "keriting", "kering", "tidak tumbuh"],
    "bibit": ["layu mendadak", "mati", "daunnya menguning", "batangnya busuk", "tumbuh kerdil", "berjamur", "tiba tiba mati", "daun bercak"],
    "pohon": ["layu mendadak", "mati perlahan", "meranggas", "tidak mau berbuah", "tidak berbunga", "daunnya rontok semua", "kering dari atas",
              "mengeluarkan getah", "kelihatan sakit", "menguning seluruhnya"],
}
GEJALA_INTI = """daun durian saya menguning kenapa
ada bercak coklat di daun
buah durian busuk dari dalam
batang pohon keluar getah
pohon durian layu mendadak
daun bolong bolong dimakan ulat
ujung daun mengering
ada jamur putih di batang
buah durian rontok sebelum matang
kulit batang mengelupas dan berair
daun keriting dan kecil
akar pohon durian busuk
ada serangga di buah durian
pohon durian tidak mau berbuah kenapa
bibit durian tiba tiba mati
pohon durian saya sakit apa
pohon saya sakit tapi tidak tahu penyebabnya
kenapa daun durian menguning dan rontok
kenapa pohon durian layu
kenapa buah durian jatuh terus
kenapa bunga durian rontok
penyebab daun durian bercak
penyebab durian tidak berbuah
penyebab batang durian mengeluarkan getah
penyebab pohon durian mati
penyebab daun durian keriting
pohon durian saya kenapa ya
tolong identifikasi penyakit pohon saya
tolong diagnosa penyakit durian saya
gejala penyakit pada pohon durian saya
saya menemukan bercak di daun durian
saya melihat jamur di batang durian
saya menemukan ulat di daun durian
saya menemukan lubang di batang durian
saya menemukan kutu di daun durian
ada ulat di buah durian saya
ada semut banyak di pohon durian
daun durian saya ada bintik hitam
daun durian saya jadi putih seperti tepung
daun durian saya kering dari ujung
getah merah keluar dari batang durian
batang durian saya berlubang ada serbuk
pohon durian saya daunnya gugur semua
pohon durian saya tidak tumbuh
tanaman durian saya kerdil
pohon durian saya mulai mengering
buah durian saya busuk di pohon
buah durian saya bolong
duren saya daunnya kuning kenapa
daun duren bercak2
pohon duren layu knp
batang duren keluar getah knp
buah duren busuk knp ya
kenapa bibit duren mati
daun durian saya menguning dan ada bercak coklat
pohon durian layu setelah hujan lebat
pohon durian layu setelah dipupuk
bibit durian layu setelah dipindah
bibit durian saya ada jamur putih di tanah
daun bibit durian menguning dari bawah
ada apa dengan pohon durian saya
sakit apa pohon durian ini
mohon bantu cek penyakit durian saya
cek gejala penyakit durian
saya ingin tahu penyakit durian dari gejalanya
ciri pohon durian terserang penyakit""".split("\n")
GEJALA_TPL = ["{b} durian saya {g}", "{b} durian {g} kenapa", "kenapa {b} durian {g}", "{b} {g} pada durian itu kenapa", "ada {b} durian {g}",
              "{b} pohon durian saya {g} penyebabnya apa", "tolong cek {b} durian saya {g}", "{b} durian {g} sakit apa", "kenapa ya {b} durian saya {g}",
              "penyebab {b} durian {g}", "{b} duren {g} knp"]

# ---------------------------------------------------------------- out_of_domain
OOD_SAPAAN = """halo
hai
hi
hello
selamat pagi
selamat siang
selamat sore
selamat malam
assalamualaikum
permisi
pagi
siang
sore
malam
halo bot
hai bot
hai min
halo kak
apa kabar
apa kabarmu
gimana kabarmu
terima kasih
makasih
makasih ya
thanks
thank you
oke
ok
baik
siap
sip
mantap
bagus
keren
sampai jumpa
dadah
bye
selamat tinggal
maaf
tidak apa apa
kamu siapa
siapa kamu
nama kamu siapa
kamu bot ya
kamu manusia atau robot
kamu bisa apa
kamu dibuat siapa
umur kamu berapa
kamu tinggal dimana
kamu punya pacar
kamu suka apa
kamu lagi apa
bantu aku dong
tolong bantu saya
bisa bantu saya
saya butuh bantuan
saya bingung
saya lapar
saya ngantuk
saya bosan
saya sedih
saya senang
ceritakan lelucon
ceritakan sesuatu yang lucu
beri aku pantun
buatkan puisi
ceritakan dongeng
nyanyikan lagu
apa kabar dunia
test
tes
p
asdfgh
qwerty
12345
....
???
hmmm
haha
wkwk""".split("\n")
OOD_UMUM = """siapa presiden indonesia sekarang
siapa presiden amerika
siapa menteri pertanian indonesia
siapa gubernur jakarta
ibukota prancis apa
ibu kota indonesia di mana
berapa jumlah penduduk indonesia
negara terbesar di dunia
gunung tertinggi di dunia
sungai terpanjang di dunia
siapa penemu lampu
siapa penemu telepon
kapan indonesia merdeka
sejarah majapahit
siapa pahlawan nasional
jelaskan teori relativitas
apa itu fotosintesis
apa itu demokrasi
apa itu inflasi
apa itu kecerdasan buatan
apa itu blockchain
apa itu machine learning
bagaimana cara kerja internet
bagaimana cara kerja pesawat
berapa 15 dikali 12
berapa hasil 100 dibagi 4
tolong hitung 25 tambah 37
akar kuadrat dari 144
tolong bantu kerjakan pr matematika
terjemahkan ke bahasa inggris
terjemahkan kalimat ini
apa arti kata serendipity
bahasa inggrisnya makan apa
cara belajar bahasa inggris
kapan hari kemerdekaan
tanggal berapa hari ini
jam berapa sekarang
hari apa sekarang
hari ini hari apa
cuaca hari ini bagaimana
cuaca besok
apakah hari ini hujan
prakiraan cuaca jakarta
suhu hari ini berapa
gempa terbaru di mana
berita terbaru hari ini
berita politik terkini
hasil pemilu
jadwal sholat hari ini
kapan puasa dimulai
doa sebelum makan
arti mimpi bertemu ular
zodiak hari ini
ramalan bintang
cara membuat ktp
cara membuat paspor
cara bayar pajak kendaraan
cara daftar bpjs
syarat melamar kerja
contoh surat lamaran
cara membuat cv
cara membuat surat izin
bagaimana cara daftar akun
bagaimana cara bayar pesanan
bagaimana cara login
lupa password
cara ganti password
cara mengubah foto profil
cara menghubungi admin
nomor telepon customer service
alamat kantor
jam buka toko""".split("\n")
OOD_TEKNO = """cara install windows
cara reset hp
cara menghapus virus di laptop
hp saya lemot
laptop tidak bisa nyala
wifi tidak connect
cara membuat website
cara belajar python
tolong buatkan kode python
apa itu html
cara membuat aplikasi android
harga iphone terbaru
harga laptop gaming
rekomendasi hp murah
cara top up game
cara main mobile legends
tips menang free fire
download film gratis
cara download youtube
cara edit foto
cara membuat video
aplikasi edit video terbaik
cara membuat logo
cara jadi youtuber
cara bikin konten tiktok
cara screenshot di laptop
kenapa instagram error
cara hapus akun facebook
cara chat whatsapp tanpa save nomor
kode redeem terbaru""".split("\n")
OOD_HIBURAN = """film terbaru bulan ini
rekomendasi film bagus
lagu terbaru
lirik lagu terpopuler
siapa penyanyi terkenal
skor liga champions semalam
jadwal pertandingan bola
hasil pertandingan timnas
siapa juara piala dunia
klasemen liga inggris
siapa pemain bola terbaik
jadwal moto gp
berita artis hari ini
siapa pacar artis itu
sinopsis drama korea
anime terbaik
komik terbaru
game terbaik tahun ini
tempat wisata di bali
rekomendasi tempat liburan
hotel murah di jogja
tiket pesawat ke bali
jadwal kereta api
tiket konser
tempat makan enak
restoran terdekat
kafe yang lagi hits
cara ke bandara
rute ke monas
tempat nongkrong asik""".split("\n")
OOD_KESEHATAN_MAKAN = """obat sakit kepala
obat sakit perut
cara menurunkan berat badan
cara diet sehat
cara menambah tinggi badan
gejala demam berdarah
apa itu diabetes
obat batuk alami
cara mengatasi insomnia
tips hidup sehat
resep nasi goreng enak
resep rendang
resep ayam goreng
cara membuat kue bolu
cara membuat kopi enak
cara memasak nasi
cara membuat sambal
resep soto ayam
cara membuat mie goreng
makanan sehat untuk anak
bagaimana cara membuat es krim durian
resep pancake durian
resep sambal durian
cara membuat tempoyak
manfaat buah durian bagi kesehatan
apakah durian bikin kolesterol
berapa kalori durian
apakah durian boleh dimakan ibu hamil
durian dan alkohol berbahaya
cara membuka durian dengan mudah""".split("\n")
OOD_EKONOMI = """harga bitcoin hari ini
harga emas hari ini
harga bensin hari ini
harga cabai di pasar
harga beras hari ini
harga telur ayam
harga minyak goreng
harga gula pasir
harga daging sapi
harga saham hari ini
harga dolar hari ini
kurs rupiah hari ini
harga motor baru
harga mobil bekas
harga rumah di jakarta
harga tiket pesawat
harga sepatu nike
harga laptop asus
harga hp samsung
harga sawit hari ini
harga karet hari ini
harga kopi hari ini
harga jagung
harga pupuk subsidi
harga mangga di pasar
harga jeruk
harga apel
harga semangka
harga sayur hari ini
harga kelapa
cara investasi saham
cara menabung yang benar
cara membuka usaha
bagaimana cara mendapatkan pinjaman
cara bayar utang
suku bunga bank hari ini
cara jual beli online
tips bisnis online
cara jadi reseller
cara dropship""".split("\n")
OOD_PERTANIAN_LAIN = """cara menanam cabai
cara menanam padi
cara menanam jagung
cara menanam tomat
cara menanam bawang merah
cara menanam singkong
cara menanam kopi
cara menanam kelapa sawit
cara menanam mangga
cara menanam jeruk
cara menanam pisang
cara menanam melon
cara menanam semangka
cara menanam sayur di pot
cara menanam hidroponik
pupuk untuk tanaman mangga
pupuk untuk padi
pupuk untuk cabai
pupuk untuk tanaman hias
penyakit tanaman padi
hama pada tanaman cabai
penyakit tanaman kelapa sawit
hama wereng pada padi
cara merawat tanaman hias
cara merawat bunga mawar
cara merawat anggrek
cara memelihara ikan lele
cara beternak ayam
cara memelihara kambing
pakan sapi yang baik
cara budidaya ikan nila
cara budidaya jamur tiram
cara membuat kompos dari sampah dapur
harga bibit cabai
harga bibit mangga
jual bibit kelapa
bibit padi unggul
bibit jagung hibrida
bibit kopi arabika""".split("\n")
OOD_TEMPLATE = ["harga {x}", "berapa harga {x}", "cara menanam {t}", "cara merawat {t}", "pupuk untuk {t}", "hama pada {t}", "resep {m}", "cara membuat {m}",
                "siapa {o}", "cuaca di {k}", "jadwal {j}", "berita tentang {n}", "apa itu {n}", "cara membeli {x}", "rekomendasi {x}"]
OOD_ISI = {
    "x": ["bitcoin", "emas", "bensin", "beras", "cabai", "telur", "sepatu", "laptop", "hp", "tiket kereta", "rumah", "mobil", "motor", "saham", "dolar",
          "kopi", "jagung", "sawit", "pisang", "apel", "baju", "tas", "jam tangan", "kamera", "headset"],
    "t": ["cabai", "padi", "jagung", "tomat", "mangga", "kopi", "sawit", "pisang", "singkong", "bawang", "kelapa", "jeruk", "anggur", "bunga mawar", "anggrek", "karet"],
    "m": ["nasi goreng", "rendang", "soto", "bakso", "kue bolu", "sate", "gado gado", "martabak", "pizza", "kopi susu", "es teh", "brownies"],
    "o": ["presiden indonesia", "penemu listrik", "pelukis monalisa", "pemenang piala dunia", "ketua dpr", "juara bulu tangkis", "pencipta lagu indonesia raya"],
    "k": ["jakarta", "bandung", "surabaya", "medan", "makassar", "bali", "jogja", "palembang", "pontianak", "bengkulu"],
    "j": ["kereta api", "pesawat", "bus", "sholat", "film bioskop", "pertandingan bola", "konser", "ujian"],
    "n": ["politik", "ekonomi", "sepak bola", "teknologi", "pendidikan", "olahraga", "kesehatan", "kecerdasan buatan", "internet", "luar angkasa"],
}
