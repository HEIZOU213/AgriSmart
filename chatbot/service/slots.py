"""
Ekstraksi parameter (slot) dari kalimat pengguna, berbasis aturan.

Hasilnya HANYA nilai yang lolos daftar putih / pola ketat, lalu diteruskan sebagai parameter
query ke endpoint Laravel. Teks mentah pengguna tidak pernah diteruskan apa adanya.
"""
import re

from preprocessing import SLANG, stem

# ---- util ----
_TOK = re.compile(r"[a-z0-9]+")
_KODE = re.compile(r"\b([a-z]{1,6}[-_.]?\d{1,6}(?:[-_.][a-z0-9]{1,6})*)\b", re.I)   # mis. A-P1, PHN-001, P12


def tokens(text):
    toks = _TOK.findall(str(text).lower())
    return [SLANG.get(t, t) for t in toks]


def _has(text, *phrases):
    t = " " + " ".join(tokens(text)) + " "
    return any(f" {p} " in t for p in phrases)


# ---- jadwal ----
RENTANG_RULES = [   # urutan penting: yang spesifik dulu
    ("hari_ini", ["hari ini", "sekarang", "today"]),
    ("besok", ["besok", "esok"]),
    ("minggu_ini", ["minggu ini", "pekan ini", "seminggu ini"]),
    ("bulan_ini", ["bulan ini", "sebulan ini"]),
    ("terlewat", ["terlewat", "terlambat", "lewat", "tertinggal", "kelewat", "belum dikerjakan"]),
]
# Stemmer Sastrawi tidak konsisten ("pemupukan" -> "pupu", "pemangkasan" -> "mangkas"), jadi bentuk kata
# dipetakan eksplisit: pemicu -> kata kunci pencarian yang dikirim ke Laravel (pencarian substring).
AKTIVITAS = {
    "pupuk": ({"pupuk", "pemupukan", "pupu", "memupuk", "dipupuk", "kompos"}, ["pupuk", "pemupukan"]),
    "siram": ({"siram", "penyiraman", "menyiram", "disiram", "irigasi"}, ["siram", "penyiraman", "irigasi"]),
    "pangkas": ({"pangkas", "pemangkasan", "mangkas", "memangkas", "dipangkas"}, ["pangkas", "pemangkasan"]),
    "semprot": ({"semprot", "penyemprotan", "menyemprot", "disemprot"}, ["semprot", "penyemprotan"]),
    "panen": ({"panen", "pemanenan", "memanen"}, ["panen", "pemanenan"]),
    "tanam": ({"tanam", "penanaman", "menanam", "ditanam"}, ["tanam", "penanaman"]),
    "siang": ({"penyiangan", "menyiangi", "gulma", "rumput"}, ["penyiangan", "gulma"]),
    "sanitasi": ({"sanitasi", "pembersihan", "bersih"}, ["sanitasi", "pembersihan"]),
    "pindah": ({"pindah", "memindahkan", "polybag", "polibag", "repotting"}, ["pindah", "polybag"]),
    "pestisida": ({"pestisida", "fungisida", "insektisida", "obat"}, ["pestisida", "fungisida", "insektisida"]),
}


def jadwal_slots(text):
    out = {}
    for rentang, phrases in RENTANG_RULES:
        if _has(text, *phrases):
            out["rentang"] = rentang
            break
    if _has(text, "selesai", "sudah dikerjakan"):
        out["status"] = "selesai"
        out.setdefault("rentang", "semua")
    elif _has(text, "batal", "dibatalkan"):
        out["status"] = "batal"
        out.setdefault("rentang", "semua")
    kata = []
    for t in tokens(text):
        for pemicu, terms in AKTIVITAS.values():
            if t in pemicu:
                kata += [x for x in terms if x not in kata]
                break
    if kata:
        out["kata"] = ",".join(kata[:3])
    return out


# ---- bibit ----
VARIETAS = ["musang king", "monthong", "duri hitam", "black thorn", "bawor", "petruk", "matahari", "otong", "kani",
            "sitokong", "sukun", "perwira", "kop", "ochee", "d24", "chanee", "kanyao", "mon thong"]


def bibit_slots(text):
    out = {}
    low = " ".join(tokens(text))
    for v in VARIETAS:
        if f" {v} " in f" {low} ":
            out["varietas"] = v
            break
    if _has(text, "siap tanam", "siap dipindah tanam", "siap pindah tanam",
            "siap dipindahkan", "siap ditanam", "layak tanam", "siap tanamkan"):
        out["status"] = "siap_tanam"
    elif _has(text, "sudah ditanam", "telah ditanam", "yang ditanam", "sudah tanam", "sudah dipindah", "sudah dipindahkan"):
        out["status"] = "ditanam"
    elif _has(text, "mati", "mati", "rusak"):
        out["status"] = "mati"
    elif _has(text, "perawatan", "dirawat"):
        out["status"] = "perawatan"
    elif _has(text, "aktif"):
        out["status"] = "aktif"
    return out


# ---- pertumbuhan ----
def pertumbuhan_slots(text):
    out = {}
    # Fase yang ditanyakan eksplisit (mis. "pohon yang sudah produktif
    # ada berapa") diteruskan agar jawaban memimpin dengan jumlah fase
    # itu, bukan sekadar total seluruh pohon.
    for fase in ("produktif", "generatif", "vegetatif"):
        if _has(text, fase):
            out["fase"] = fase
            break
    for m in _KODE.finditer(str(text)):
        kode = m.group(1)
        if re.search(r"\d", kode) and len(kode) >= 3 and kode.lower() not in {"d24"}:
            out["kode_pohon"] = kode
            break
    return out


# ---- operasional ----
def operasional_slots(text):
    if _has(text, "lahan", "luas", "hektar", "ha", "kebun saya"):
        bagian = "lahan"
    elif _has(text, "panen", "hasil panen", "produksi", "pendapatan", "pemasukan"):
        bagian = "panen"
    elif _has(text, "biaya", "pengeluaran", "ongkos", "anggaran", "belanja", "operasional", "biaya operasional"):
        bagian = "biaya"
    elif _has(text, "stok", "persediaan", "gudang", "menipis", "habis", "sarana", "alat"):
        bagian = "stok"
    else:
        bagian = "semua"
    return {"bagian": bagian}


# ---- produk (harga_produk, stok_produk) ----
_Q_STOP = set("""harga berapa stok produk produknya apa saja yang masih ada tersedia habis menipis murah mahal termurah termahal
sekarang hari ini per kg kilo kilogram di ke dan atau untuk saya aku milik jual dijual menjual penjual pasar marketplace
cek lihat tolong mohon dong ya kah nya bisa tampilkan daftar semua sisa jumlah berapakah buah item barang kebun toko
total tersisa kosong ready booking dibooking dipesan panen paling lebih sangat sedang lagi kok sih dengan dari pada itu tolonglah sebutkan info informasi""".split())


def produk_slots(text, stopwords=frozenset()):
    out = {}
    if _has(text, "termurah", "paling murah", "murah", "terendah"):
        out["urut"] = "termurah"
    elif _has(text, "termahal", "paling mahal", "mahal", "tertinggi"):
        out["urut"] = "termahal"
    if _has(text, "habis", "kosong"):
        out["stok"] = "habis"
    elif _has(text, "menipis", "hampir habis", "sedikit"):
        out["stok"] = "menipis"
    if _has(text, "booking", "dibooking", "pre order", "preorder", "pesan dulu", "dipesan dulu"):
        out["tipe_produk"] = "booking_panen"
    if _has(text, "produk saya", "jualan saya", "dagangan saya", "toko saya", "stok saya", "punya saya", "milik saya"):
        out["milik_saya"] = "1"
    kat, buang = _kategori_produk(text)
    if kat:
        out["kategori"] = kat
    words = [t for t in tokens(text)
             if t not in _Q_STOP and stem(t) not in _Q_STOP and t not in stopwords and t not in buang
             and len(t) >= 3 and not t.isdigit()]
    if words:
        out["q"] = " ".join(words[:3])[:100]
    return out


# Kategori marketplace: "harga durian" harus buah durian, bukan pupuk/bibit/olahan yang namanya juga memuat "durian".
_KAT_BIBIT = ("bibit", "benih", "kecambah")
_KAT_TURUNAN = ("olahan", "turunan", "dodol", "lempok", "keripik", "pancake", "permen", "tempoyak", "kue", "es krim", "selai")
_KAT_LAIN = ("pupuk", "kompos", "pestisida", "fungisida", "insektisida", "alat", "cangkul", "gunting", "sprayer", "polybag", "polibag", "mulsa", "dolomit")
_KAT_BUAH = ("durian", "duren", "buah", "musang", "king", "monthong", "mon thong", "bawor", "petruk", "matahari", "kani", "otong", "ochee", "duri hitam", "black thorn")


def _kategori_produk(text):
    """-> (slug kategori atau None, kata yang tidak perlu dicari lagi di nama produk)."""
    if _has(text, *_KAT_LAIN):
        return None, set()                                  # sarana tani: cari berdasar nama, jangan dipaksa ke kategori durian
    if _has(text, *_KAT_BIBIT):
        return "bibit-durian", {"durian", "duren", *_KAT_BIBIT}
    if _has(text, *_KAT_TURUNAN):
        return "produk-turunan-durian", {"durian", "duren", "produk", *(k for k in _KAT_TURUNAN if " " not in k and k in ("olahan", "turunan"))}
    if _has(text, *_KAT_BUAH):
        return "buah-durian", {"durian", "duren", "buah"}
    return None, set()


SLOT_FUNCS = {
    "jadwal": jadwal_slots,
    "stok_bibit": bibit_slots,
    "status_pertumbuhan": pertumbuhan_slots,
    "operasional": operasional_slots,
}


# ---- perintah mengubah data (chatbot hanya-baca) ----
_SOPAN = {"tolong", "bisa", "coba", "mohon", "please", "dong", "ya", "kamu", "anda", "bantu", "saya", "aku", "mau", "ingin", "silakan"}
_TULIS = {"ubah", "ganti", "hapus", "tambah", "tambahkan", "edit", "update", "naikkan", "turunkan", "masukkan", "simpan", "catat",
          "buatkan", "hapuskan", "ubahlah", "hapusin", "delete", "remove", "insert", "drop", "set", "kosongkan", "batalkan", "selesaikan"}


def perintah_tulis(text):
    """True bila kalimat adalah PERINTAH mengubah data ("ubah harga ... jadi 100 ribu", "tolong hapus semua bibit").
    Hanya kalimat yang diawali kata kerja perintah (setelah kata sopan) yang dihitung; "cara menambah pupuk" bukan perintah."""
    toks = [t for t in tokens(text)]
    while toks and toks[0] in _SOPAN:
        toks.pop(0)
    return bool(toks) and toks[0] in _TULIS
