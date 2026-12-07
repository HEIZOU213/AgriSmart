"""Pemilihan bagian teks knowledge base berdasarkan kata kunci pertanyaan.

Format teks KB (boleh dipakai di basis data maupun knowledge_id.json):

    [umum]
    Jawaban bila tidak ada topik yang cocok.
    [kata: jarak tanam, jarak antar]
    Jawaban khusus bila pertanyaan memuat salah satu kata/frasa itu.

Teks tanpa penanda "[umum]" diperlakukan sebagai satu jawaban utuh (kompatibel dengan KB lama).
"""
import re

_PENANDA = re.compile(r"^\s*\[(umum|kata\s*:[^\]]*)\]\s*$", re.I | re.M)
_NON = re.compile(r"[^a-z0-9 ]+")


def _norm(s):
    return " ".join(_NON.sub(" ", s.lower()).split())


def urai(teks):
    """-> (umum, [(daftar_kata, isi), ...]); umum=None bila teks tidak berformat bagian."""
    if not isinstance(teks, str) or not _PENANDA.search(teks):
        return None, []
    bagian, umum, pos = [], "", 0
    cocok = list(_PENANDA.finditer(teks))
    for i, m in enumerate(cocok):
        akhir = cocok[i + 1].start() if i + 1 < len(cocok) else len(teks)
        isi = teks[m.end():akhir].strip()
        if m.group(1).lower() == "umum":
            umum = isi
        else:
            kata = [_norm(k) for k in m.group(1).split(":", 1)[1].split(",")]
            kata = [k for k in kata if k]
            if kata and isi:
                bagian.append((kata, isi))
    return umum, bagian


_AWALAN = ("di", "me", "mem", "men", "meng", "ber", "ter", "pe", "pem", "pen", "per", "se", "ke")


def _cocok(kata, q_tokens, q):
    """Frasa harus utuh; kata tunggal boleh berimbuhan awalan umum (dipupuk -> pupuk) atau akhiran -nya."""
    if " " + kata + " " in q:
        return True
    if " " in kata or len(kata) < 4:
        return False
    for t in q_tokens:
        if t == kata + "nya" or (t.endswith(kata) and t[:-len(kata)] in _AWALAN):
            return True
    return False


def pilih(teks, pertanyaan):
    """Pilih bagian teks KB yang paling sesuai dengan pertanyaan."""
    umum, bagian = urai(teks)
    if umum is None:
        return teks
    q = " " + _norm(pertanyaan) + " "
    q_tokens = q.split()
    terbaik, skor_terbaik = None, 0
    for kata, isi in bagian:
        skor = 0
        for k in kata:
            if _cocok(k, q_tokens, q):
                skor += 1 + len(k.split())          # frasa lebih panjang = lebih spesifik
        if skor > skor_terbaik:
            terbaik, skor_terbaik = isi, skor
    return terbaik or umum or (bagian[0][1] if bagian else "")


def bersihkan(teks):
    """Teks KB untuk tampilan lengkap/ekspor tanpa penanda (tidak dipakai widget)."""
    umum, bagian = urai(teks)
    return teks if umum is None else "\n\n".join([umum] + [b[1] for b in bagian])
