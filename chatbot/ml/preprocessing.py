"""
Prapemrosesan teks untuk chatbot intent (Bab 3.2 langkah 3).

Urutan: case folding -> tokenisasi -> normalisasi slang -> koreksi typo
(Levenshtein Distance) -> stopword removal -> stemming (Sastrawi).

Kelas TextPreprocessor mengikuti API scikit-learn sehingga bisa dipakai di
dalam Pipeline. Kosakata untuk koreksi typo dibangun HANYA dari data latih
pada saat fit(), jadi tidak ada kebocoran data ke fold validasi.

Modul ini dipisah dari train.py agar model hasil joblib bisa dimuat dari
aplikasi lain (mis. Flask) dengan `import preprocessing`.
"""

from collections import Counter
from functools import lru_cache
from pathlib import Path

from nltk.tokenize import RegexpTokenizer
from sklearn.base import BaseEstimator, TransformerMixin

STOPWORDS_FILE = Path(__file__).with_name("stopwords_id.txt")

# Kata yang membawa makna intent dan tidak boleh dibuang walau ada di daftar
# stopword NLTK (kata tanya dan negasi).
KEEP_WORDS = {
    "tidak", "belum", "sudah", "kapan", "berapa", "bagaimana",
    "mengapa", "kenapa", "dimana", "bukan", "tanpa", "masih",
}

# Normalisasi singkatan/bahasa percakapan yang umum. Ubah sesuai kebutuhan.
SLANG = {
    "brp": "berapa", "gmn": "bagaimana", "gimana": "bagaimana", "yg": "yang",
    "sy": "saya", "msh": "masih", "ga": "tidak", "gak": "tidak",
    "nggak": "tidak", "ngga": "tidak", "tdk": "tidak", "trs": "terus",
    "knp": "kenapa", "skrg": "sekarang", "sekrg": "sekarang", "jdwl": "jadwal",
    "blm": "belum", "udah": "sudah", "udh": "sudah", "sdh": "sudah",
    "dgn": "dengan", "utk": "untuk", "krn": "karena", "tgl": "tanggal",
    "bgmn": "bagaimana", "pake": "pakai", "bener": "benar", "kg": "kilogram",
    "milih": "pilih", "nanem": "tanam", "nyiram": "siram",
}

_TOKENIZER = RegexpTokenizer(r"[a-z0-9]+")


def levenshtein(a: str, b: str) -> int:
    """Jarak Levenshtein (jumlah minimum sisip/hapus/ganti karakter)."""
    if a == b:
        return 0
    if len(a) < len(b):
        a, b = b, a
    prev = list(range(len(b) + 1))
    for i, ca in enumerate(a, 1):
        cur = [i]
        for j, cb in enumerate(b, 1):
            cur.append(min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (ca != cb)))
        prev = cur
    return prev[-1]


def osa_distance(a: str, b: str) -> int:
    """Jarak Damerau-Levenshtein (versi 'optimal string alignment'): sisip, hapus, ganti,
    dan TUKAR dua huruf bersebelahan dihitung 1 langkah (typo 'jdawal' -> 'jadwal' = 1)."""
    if a == b:
        return 0
    la, lb = len(a), len(b)
    d = [[0] * (lb + 1) for _ in range(la + 1)]
    for i in range(la + 1):
        d[i][0] = i
    for j in range(lb + 1):
        d[0][j] = j
    for i in range(1, la + 1):
        for j in range(1, lb + 1):
            cost = a[i - 1] != b[j - 1]
            d[i][j] = min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + cost)
            if i > 1 and j > 1 and a[i - 1] == b[j - 2] and a[i - 2] == b[j - 1]:
                d[i][j] = min(d[i][j], d[i - 2][j - 2] + 1)
    return d[la][lb]


@lru_cache(maxsize=1)
def _stemmer():
    from Sastrawi.Stemmer.StemmerFactory import StemmerFactory
    return StemmerFactory().create_stemmer()


@lru_cache(maxsize=None)
def stem(word: str) -> str:
    return _stemmer().stem(word)


@lru_cache(maxsize=None)
def is_known_word(word: str) -> bool:
    """True bila kata (atau bentuk dasarnya) ada di kamus kata dasar Sastrawi.

    Dipakai agar koreksi typo hanya menyentuh token yang tidak dikenal, sehingga
    kata benar seperti 'siapa' atau 'kapal' tidak ikut 'dikoreksi'.
    """
    dic = _stemmer().delegatedStemmer.dictionary
    return dic.contains(word) or dic.contains(stem(word))


def load_stopwords(source: str = "auto"):
    """Kembalikan (set_stopword, label_sumber).

    source: 'nltk'  -> korpus stopword NLTK (wajib sudah diunduh)
            'file'  -> stopwords_id.txt
            'auto'  -> NLTK bila tersedia, jika tidak pakai file
    """
    words, label = None, None
    if source in ("auto", "nltk"):
        try:
            from nltk.corpus import stopwords as sw
            words, label = set(sw.words("indonesian")), "nltk"
        except (LookupError, OSError, ImportError):
            if source == "nltk":
                raise RuntimeError(
                    "Korpus stopword NLTK belum ada. Jalankan: "
                    "python -m nltk.downloader stopwords"
                )
    if words is None:
        words = set()
        for line in STOPWORDS_FILE.read_text(encoding="utf-8").splitlines():
            if not line.strip().startswith("#"):
                words.update(line.split())
        label = "file"
    return words - KEEP_WORDS, label


class TextPreprocessor(BaseEstimator, TransformerMixin):
    def __init__(self, stopwords_source="auto", use_slang=True,
                 use_typo_correction=True, use_stemming=True,
                 min_freq=2, min_len=3, max_dist_short=1, max_dist_long=1,
                 long_len=8, typo_guard_dict=True, typo_strict=True):
        self.typo_guard_dict = typo_guard_dict  # jangan koreksi kata yang ada di kamus Sastrawi
        self.typo_strict = typo_strict          # aturan ketat: huruf pertama sama, bukan ke stopword, Damerau
        self.stopwords_source = stopwords_source
        self.use_slang = use_slang
        self.use_typo_correction = use_typo_correction
        self.use_stemming = use_stemming
        self.min_freq = min_freq              # kata dengan frekuensi >= ini jadi kosakata rujukan
        self.min_len = min_len                # token lebih pendek tidak dikoreksi
        self.max_dist_short = max_dist_short  # jarak maksimum untuk token < long_len huruf
        self.max_dist_long = max_dist_long    # jarak maksimum untuk token >= long_len huruf
        self.long_len = long_len

    # --- internal ---
    def _tokens(self, text):
        toks = _TOKENIZER.tokenize(str(text).lower())     # case folding + tokenisasi
        if self.use_slang:
            toks = [SLANG.get(t, t) for t in toks]
        return toks

    def _correct(self, tok):
        if tok in getattr(self, "typo_map_", {}):          # typo yang dikenali dari data latih
            return self.typo_map_[tok]
        if tok in self.vocab_ or len(tok) < self.min_len or tok.isdigit():
            return tok
        if self.typo_guard_dict and is_known_word(tok):   # kata baku bahasa Indonesia: bukan typo
            return tok
        max_d = self.max_dist_short if len(tok) < self.long_len else self.max_dist_long
        dist = osa_distance if self.typo_strict else levenshtein
        best = None
        for w in self.vocab_:
            if abs(len(w) - len(tok)) > max_d:
                continue
            if self.typo_strict and (w[0] != tok[0] or w in self.stopwords_):
                continue   # huruf pertama jarang salah ketik; jangan "mengoreksi" ke kata fungsi (dari, yang, ...)
            d = dist(tok, w)
            if d <= max_d:
                key = (d, -self.freq_[w], w)   # jarak terkecil, lalu paling sering, lalu abjad
                if best is None or key < best:
                    best = key
        return best[2] if best else tok

    # --- API scikit-learn ---
    def fit(self, X, y=None):
        counts = Counter()
        for text in X:
            counts.update(self._tokens(text))
        self.freq_ = {w: c for w, c in counts.items()
                      if c >= self.min_freq and len(w) >= 3 and not w.isdigit()}
        self.stopwords_, self.stopwords_label_ = load_stopwords(self.stopwords_source)
        # Varian salah ketik yang ikut terbawa di data latih (mis. hasil augmentasi typo) JANGAN jadi kosakata "benar":
        # kata langka yang hanya selisih satu huruf dari kata jauh lebih sering dicatat sebagai typo dan dikoreksi.
        self.typo_map_ = {}
        if self.use_typo_correction and self.typo_strict:
            by_freq = sorted(self.freq_.items(), key=lambda kv: -kv[1])
            dominan = next((w for w, _ in by_freq if w not in self.stopwords_), None)
            for w, f in self.freq_.items():
                if f > 5 or len(w) < 4:
                    continue
                for v, fv in by_freq:
                    if fv < 20 * f:
                        break
                    if v == w or v in self.stopwords_ or v[0] != w[0] or abs(len(v) - len(w)) > 1:
                        continue
                    if osa_distance(w, v) > 1:
                        continue
                    # kata baku bahasa Indonesia (mis. "hara", "duran") dilindungi, kecuali tujuannya kata paling dominan di data (durian)
                    if self.typo_guard_dict and is_known_word(w) and v != dominan:
                        continue
                    self.typo_map_[w] = v
                    break
        for w in self.typo_map_:
            self.freq_.pop(w, None)
        self.vocab_ = set(self.freq_)
        return self

    def transform(self, X):
        out = []
        for text in X:
            toks = self._tokens(text)
            if self.use_typo_correction:
                toks = [self._correct(t) for t in toks]
            toks = [t for t in toks
                    if t not in self.stopwords_ and (len(t) > 1 or t.isdigit())]
            if self.use_stemming:
                toks = [stem(t) for t in toks]
            out.append(" ".join(toks))
        return out
