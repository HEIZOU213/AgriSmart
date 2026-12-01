"""Sumber data DRAF (ditulis AI, belum divalidasi tim) - bagian 1: intent berbasis data kebun/marketplace.
Setiap intent: INTI (ditulis tangan, beragam gaya) + TEMPLATE (kerangka kalimat x isian) agar variasi entitas banyak.
Isian {v}=varietas, {k}=kegiatan, {w}=waktu, dst. Hasil akhir diacak dan dideduplikasi di buat_dataset.py."""

VARIETAS = ["musang king", "monthong", "duri hitam", "black thorn", "bawor", "petruk", "matahari", "otong", "kani",
            "sitokong", "sukun", "perwira", "ochee", "d24", "chanee", "kanyao", "mon thong", "d 24", "raja kunyit", "kop"]
VAR_UMUM = ["musang king", "monthong", "duri hitam", "bawor", "petruk", "matahari", "otong", "kani", "sitokong", "perwira", "d24", "chanee"]

# ---------------------------------------------------------------- stok_bibit
STOK_BIBIT_INTI = """berapa stok bibit
stok bibit durian saya berapa
jumlah bibit yang tersedia
bibit siap tanam ada berapa
cek stok bibit
tolong cek stok bibit durian
total bibit di pembibitan
berapa bibit yang mati
jumlah bibit mati bulan ini
bibit yang masih hidup berapa
bibit yang sedang dirawat ada berapa
daftar bibit yang saya punya
lihat data bibit
varietas bibit apa saja yang ada
bibit apa yang paling banyak
bibit apa yang hampir habis
kapan terakhir saya beli bibit
bibit terakhir dibeli dari supplier mana
pengadaan bibit terakhir
riwayat pengadaan bibit
berapa bibit yang dibeli dari supplier
stok bibit di nursery
persediaan bibit durian
sisa bibit yang belum ditanam
bibit yang siap dipindah ke lahan
bibit yang layak tanam berapa
bibit kondisi sehat ada berapa
bibit kondisi kritis ada berapa
bibit yang sakit ada berapa
brp stok bibit
stok bibt durian
stok bibit skrg brp
bibit durian yg ready berapa
jumlah semua bibit
bibit aktif berapa
bibit yang lagi perawatan berapa
mau tanya stok bibit
boleh tau stok bibit saya
saya mau lihat persediaan bibit
info stok bibit dong
stok bibit gimana
total bibit tidak termasuk yang mati
bibit yang baru datang
bibit yang baru dibeli bulan ini
sebutkan stok bibit per varietas
rekap bibit
jumlah bibit per status
ada berapa bibit di pembibitan saya
bibit yg mati brp
bibit yang siap tanam sekarang berapa batang
berapa batang bibit yang saya punya
berapa polybag bibit yang tersedia
data pembibitan saya
status bibit saya bagaimana
bibit yang gagal tumbuh berapa
supplier bibit terakhir siapa
dari mana bibit terakhir dibeli
kapan bibit terakhir datang
berapa jumlah bibit yang dibeli terakhir
bibit yang ada di pembibitan sekarang
stok bibit hari ini
bibit durian apa saja yang tersedia di kebun saya
bibit sehat berapa dan yang mati berapa
berapa persen bibit yang mati
bibit yang tinggal sedikit
stok bibit menipis ga
perlu beli bibit lagi ga stok tinggal berapa
sisa bibit di pembibitan
tolong rekap stok bibit
total bibit semua varietas
bibit durian yang bisa ditanam bulan ini
ada bibit yang sudah siap ditanam ke lahan
jumlah bibit masih dalam perawatan""".split("\n")
STOK_BIBIT_TPL = ["berapa stok bibit {v}", "stok bibit {v}", "ada berapa bibit {v}", "bibit {v} yang siap tanam berapa",
                  "jumlah bibit {v} yang mati", "bibit {v} tersisa berapa", "cek bibit {v}", "bibit {v} masih ada",
                  "total bibit {v} di pembibitan", "brp bibit {v}", "bibit {v} kondisinya bagaimana", "persediaan bibit {v}",
                  "bibit {v} yang sehat ada berapa", "supplier bibit {v} dari mana"]

# ---------------------------------------------------------------- status_pertumbuhan
PERTUMBUHAN_INTI = """bagaimana kondisi pohon durian saya
pohon saya sekarang fase apa
berapa jumlah pohon yang sehat
ada pohon yang kondisinya buruk tidak
hasil monitoring pohon terakhir
umur pohon durian saya berapa hari
pohon yang sudah berbunga ada berapa
laporan pertumbuhan kebun
pohon mana yang perlu perhatian
pertumbuhan tanaman bagus ga
total pohon di kebun saya
pohon yang sudah berbuah berapa
kapan terakhir pohon dimonitor
berapa jumlah pohon durian saya
total pohon yang saya tanam
pohon yang masih vegetatif berapa
pohon dalam fase generatif ada berapa
pohon yang sedang berbunga
pohon yang sedang berbuah
pohon yang mati berapa
pohon yang sakit ada berapa
pohon kondisi kritis
lihat status pertumbuhan pohon
status pohon durian saya
monitoring pertumbuhan terbaru
data monitoring pohon
catatan pertumbuhan pohon
perkembangan pohon durian saya
perkembangan kebun bagaimana
tinggi pohon rata rata berapa
berapa tinggi pohon durian saya
lingkar batang pohon berapa
diameter batang pohon terakhir diukur
jumlah daun pohon
pohon saya tumbuh normal tidak
pohon yang pertumbuhannya lambat
pohon yang tumbuh paling tinggi
umur pohon paling tua berapa
umur pohon termuda
kapan pohon saya ditanam
tanggal tanam pohon
berapa lama pohon sudah ditanam
pohon yang baru ditanam
berapa pohon yang berumur di atas 3 tahun
pohon yang siap berbuah
kapan pohon saya mulai berbuah
fase pertumbuhan pohon sekarang
brp jumlah pohon yg sehat
kondisi pohon skrg gimana
pohon yg sakit brp
cek pertumbuhan pohon
tolong tampilkan monitoring pohon
rekap kondisi pohon
ringkasan pohon di kebun
berapa pohon per lahan
pohon di lahan utara bagaimana kondisinya
pohon yang daunnya sehat
pohon yang tinggi nya sudah lebih dari 2 meter
update terakhir pertumbuhan pohon
siapa saja pohon yang kondisi baik
jumlah pohon per fase
pohon fase pembungaan
jumlah pohon per kondisi
kondisi tanaman durian di kebun
bagaimana perkembangan pohon musang king saya""".split("\n")
PERTUMBUHAN_TPL = ["bagaimana kondisi pohon {v}", "pohon {v} saya sekarang fase apa", "berapa jumlah pohon {v}", "pohon {v} yang sehat berapa",
                   "tinggi pohon {v} berapa", "umur pohon {v} berapa hari", "monitoring pohon {v}", "pohon {v} sudah berbuah belum",
                   "pertumbuhan pohon {v}", "kondisi pohon {v} yang sakit", "pohon {c} kondisinya bagaimana", "tinggi pohon {c} berapa",
                   "monitoring terakhir pohon {c}", "fase pohon {c} apa", "umur pohon {c}", "status pohon {c}", "diameter batang pohon {c}",
                   "pohon {c} sudah berbunga belum", "cek pohon {c}", "data pertumbuhan pohon {c}"]
KODE_POHON = ["A-P1", "A-P2", "P12", "PHN-001", "B-P3", "P-05", "D24-01", "PH001", "C-P7", "pohon 5", "P003", "MK-02"]

# ---------------------------------------------------------------- jadwal
KEGIATAN = ["pemupukan", "penyiraman", "pemangkasan", "penyemprotan", "panen", "penyiangan", "penanaman", "sanitasi kebun", "pemberian pestisida"]
WAKTU = ["hari ini", "besok", "minggu ini", "bulan ini", "pagi ini", "lusa", "minggu depan", "bulan depan"]
JADWAL_INTI = """jadwal hari ini apa saja
kapan jadwal pemupukan berikutnya
ada jadwal penyemprotan besok
jadwal perawatan minggu ini
kegiatan kebun yang terlewat
jadwal pemangkasan bulan ini
apa yang harus dikerjakan hari ini di kebun
jadwal penyiraman besok pagi
tugas kebun yang sudah selesai
jadwal panen kapan
agenda perawatan pohon
jadwal kegiatan saya
ada pekerjaan yang telat ga
jadwal pemupukan bibit
pengingat kegiatan hari ini
lihat jadwal kebun
tolong tampilkan jadwal
jadwal kegiatan kebun bulan ini
kegiatan apa saja yang harus dilakukan minggu ini
ada kegiatan apa besok
kegiatan hari ini di kebun
jadwal perawatan bibit
jadwal perawatan pohon durian
jadwal rutin kebun
jadwal yang belum dikerjakan
jadwal yang sudah lewat
jadwal yang terlewat ada ga
kegiatan yang tertunda
perawatan yang belum dilakukan
kegiatan yang batal
jadwal yang dibatalkan
jadwal sudah selesai apa saja
riwayat kegiatan yang selesai
brp jadwal hari ini
jadwal skrg apa
jadwal bsk apa aja
ada jadwal ga hari ini
hari ini ada kegiatan apa
minggu ini kegiatan apa
ada kegiatan perawatan besok
kapan pemupukan terakhir dilakukan
kapan penyiraman berikutnya
kapan harus memupuk lagi
kapan harus menyemprot
kapan waktunya memangkas
kapan jadwal panen durian
jadwal panen berikutnya
jadwal pemupukan lahan utara
jadwal perawatan lahan
jadwal pekerjaan tenaga kerja
tugas hari ini
tugas minggu ini
to do list kebun
daftar kegiatan kebun
kalender kegiatan kebun
agenda kebun minggu ini
jadwal pupuk
jadwal siram
jadwal semprot
ingatkan saya kegiatan hari ini
jadwal perawatan yang akan datang
jadwal mendatang
kegiatan 7 hari ke depan
apa agenda kebun besok
jadwal pemupukan durian musang king""".split("\n")
JADWAL_TPL = ["jadwal {k} {w}", "ada jadwal {k} {w}", "kapan jadwal {k}", "jadwal {k} yang terlewat", "jadwal {k} yang sudah selesai",
              "{k} {w} ada ga", "apakah ada {k} {w}", "kegiatan {k} {w} apa saja", "jadwal {k} terakhir kapan", "tolong lihat jadwal {k} {w}",
              "jadwal {k} bibit {w}", "jadwal {k} pohon {w}", "brp jadwal {k} {w}", "jadwal {k} yang belum dikerjakan",
              "tampilkan jadwal {k}", "jadwal {k} dibatalkan"]

# ---------------------------------------------------------------- operasional
OPERASIONAL_INTI = """berapa luas lahan saya
biaya operasional bulan ini
total pengeluaran kebun
hasil panen bulan lalu
stok pupuk menipis tidak
ada berapa lahan yang saya kelola
biaya tenaga kerja bulan ini berapa
berapa kg panen tahun ini
pendapatan dari panen
barang gudang yang hampir habis
pengeluaran untuk pupuk
ringkasan kebun saya
lahan paling luas yang mana
total biaya selama tahun ini
sisa stok pestisida
berapa jumlah lahan saya
luas kebun saya berapa hektar
lahan saya ada di mana saja
lokasi lahan saya
daftar lahan
data lahan kebun
total luas semua lahan
berapa hektar kebun durian saya
berapa biaya yang sudah dikeluarkan
pengeluaran bulan ini berapa
biaya bulan lalu
biaya operasional tahun ini
biaya pupuk bulan ini
biaya pestisida
biaya perawatan kebun
biaya gaji pekerja
biaya pembelian alat
rincian biaya operasional
laporan biaya kebun
laporan keuangan kebun
anggaran kebun
total belanja kebun
panen terakhir kapan
hasil panen terakhir berapa kg
berapa total panen musang king
riwayat panen
lihat data panen
total panen bulan ini
hasil panen tahun ini
produksi durian tahun ini
produksi kebun saya
pendapatan bulan ini
pendapatan tahun ini
total pendapatan saya
berapa pemasukan dari panen
pendapatan kebun
keuntungan kebun
untung rugi kebun
barang apa yang stoknya menipis
stok barang kebun
persediaan pupuk
stok pupuk di gudang
stok alat kebun
sisa pupuk berapa
sarana produksi yang habis
barang yang perlu dibeli
stok barang kebun yang kritis
gudang kebun
brp luas lahan sy
biaya operasional skrg brp
pengeluaran kebun bln ini
panen terakhir brp kg
stok pupuk brp
tolong rekap operasional kebun
ringkasan operasional kebun
data manajemen kebun
status kebun saya
gambaran umum kebun""".split("\n")
OPERASIONAL_TPL = ["biaya {b} {w2}", "berapa biaya {b}", "pengeluaran untuk {b} {w2}", "total biaya {b}", "stok {s} berapa", "sisa stok {s}",
                   "{s} menipis tidak", "stok {s} di gudang", "apakah stok {s} masih cukup", "hasil panen {v} {w2}", "panen {v} berapa kg",
                   "total panen {v}", "pendapatan panen {v}", "luas lahan {l}", "lahan {l} berapa hektar", "data lahan {l}"]
BIAYA = ["pupuk", "pestisida", "tenaga kerja", "gaji pekerja", "alat", "bibit", "perawatan", "listrik dan air", "transportasi", "perbaikan"]
STOK_BARANG = ["pupuk", "pestisida", "fungisida", "pupuk kandang", "pupuk npk", "alat semprot", "polybag", "cangkul", "herbisida", "kompos"]
WAKTU2 = ["bulan ini", "bulan lalu", "tahun ini", "minggu ini", "hari ini", "tahun lalu"]
LAHAN = ["utara", "selatan", "timur", "barat", "blok a", "blok b", "belakang rumah", "dekat sungai"]

# ---------------------------------------------------------------- harga_produk
HARGA_INTI = """harga durian musang king per kg
berapa harga durian monthong
durian paling murah apa
harga termahal di marketplace
harga bawor berapa
harga durian sekarang
berapa sih harga duren
harga durian utuh dan pack
bandingkan harga durian
durian duri hitam harganya berapa
harga produk saya
brp hrg durian petruk
harga produk di toko
mahal ga harga durian di sini
harga per kilo durian
berapa harga durian
harga durian per kg
harga durian terbaru
daftar harga durian
list harga durian
harga durian di marketplace
harga durian yang dijual
durian paling mahal
durian termurah di toko
produk termurah
produk termahal
produk dengan harga terendah
produk dengan harga tertinggi
urutkan produk dari yang termurah
urutkan harga dari yang paling mahal
berapa harga durian booking panen
harga booking panen
harga durian pre order
harga durian segar
harga durian beku
harga daging durian
harga durian kupas
harga pancake durian
harga lempok durian
harga durian monthong 1 kg
harga durian musang king 1 buah
harga satu buah durian
berapa harga satu kilo duren
hrg duren
harga duren bawor
duren musang king berapaan
berapaan harga durian
berapa duit durian musang king
harga jual durian saya
harga produk durian saya berapa
harga jual produk saya di marketplace
berapa harga yang saya pasang
cek harga durian
tolong cek harga durian
info harga durian
mau tau harga durian
durian murah ada
durian yang harganya di bawah 100 ribu
harga durian di bawah 150 ribu
harga durian per kilo hari ini
apakah harga durian naik
harga durian lagi mahal ga
rentang harga durian
rata rata harga durian
harga tertinggi durian musang king
tolong kasih tau harga durian
harga durian petruk berapa sekarang""".split("\n")
HARGA_TPL = ["berapa harga durian {v}", "harga {v} per kg", "harga durian {v} berapa", "{v} harganya berapa", "harga {v} sekarang",
             "brp harga {v}", "cek harga {v}", "harga {v} termurah", "harga {v} termahal", "harga durian {v} di marketplace",
             "harga {v} per kilo", "berapaan {v}", "hrg {v}", "info harga {v}", "{v} berapa sekilo", "harga jual {v}", "harga {v} hari ini"]

# ---------------------------------------------------------------- stok_produk
STOK_PRODUK_INTI = """stok durian musang king masih ada
produk apa yang habis
durian yang siap dikirim
cek stok produk saya
berapa produk yang saya jual
produk booking panen
stok durian monthong
barang yang ready stock
produk yang stoknya menipis
apakah durian bawor tersedia
daftar produk yang dijual
produk saya yang kosong
sisa stok durian di toko
ada stok durian kani
jumlah produk aktif
produk apa saja yang tersedia
produk apa saja yang dijual di marketplace
daftar produk durian
lihat semua produk
tampilkan produk
produk yang ready
produk yang stoknya habis
produk yang kehabisan stok
produk yang stoknya kosong
produk yang masih tersedia
produk yang tersedia sekarang
produk yang bisa dibeli
produk yang bisa dipesan
produk pre order
produk booking panen apa saja
produk yang akan panen
durian yang akan panen bulan depan
estimasi panen produk booking
produk saya apa saja
produk milik saya
produk yang saya jual apa saja
berapa jumlah produk saya
total produk saya
lihat produk toko saya
stok produk saya berapa
sisa stok produk saya
stok toko saya
ada stok durian ga
masih ada durian ga
durian masih ada
durian ready ga
ready stock durian
apakah durian tersedia
durian apa yang tersedia
durian apa yang lagi ada
durian yg ready apa aja
stok durian skrg brp
stok produk brp
cek stok durian
cek ketersediaan produk
ketersediaan durian
persediaan durian di toko
stok durian hari ini
stok durian monthong tinggal berapa kg
stok musang king berapa kg
berapa kg stok durian
produk yang hampir habis
produk yang perlu restock
produk dengan stok sedikit
produk yang paling banyak stoknya
produk yang paling laku
produk terlaris
pesanan masuk untuk produk saya
produk yang sedang dipesan
produk yang stoknya 0""".split("\n")
STOK_PRODUK_TPL = ["stok {v} masih ada", "apakah {v} tersedia", "cek stok {v}", "stok durian {v} berapa kg", "{v} ready ga", "ada stok {v}",
                   "durian {v} masih ada", "sisa stok {v}", "stok {v} habis ga", "{v} booking panen", "produk {v} saya", "stok {v} di toko saya",
                   "{v} tersedia ga", "ketersediaan {v}", "{v} kosong ga", "stok {v} skrg brp", "jumlah stok {v}"]
