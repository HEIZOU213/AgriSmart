"""Membuat data/kosakata_domain.txt: istilah domain yang dipakai HANYA sebagai kandidat koreksi typo
(kata dari teks knowledge base + istilah budidaya/hama/penyakit tambahan). Bukan dari set uji.
    python3 tools/buat_kosakata.py"""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
kb = json.loads((ROOT.parent / "service" / "knowledge_id.json").read_text(encoding="utf-8"))
teks = " ".join("\n".join(v) for k, v in kb.items() if isinstance(v, list))
kata = {w for w in re.findall(r"[a-z]+", teks.lower()) if len(w) >= 5}
TAMBAHAN = """
antraknosa phytophthora trichoderma beauveria metarhizium bassiana fungisida insektisida pestisida dolomit mulsa okulasi
cangkok sambung pucuk entres penangkar polybag polibag naungan penjarangan pemangkasan pemupukan penyiraman penyiangan
drainase gulma kompos organik varietas monthong musang bawor petruk matahari otong kani ochee antraknosa hawar upas
penggerek kutu loncat tungau semut jamur busuk kanker batang pangkal meranggas getah bercak menguning layu keriting
panen berbunga berbuah pembungaan pembibitan persemaian tanam menanam bibit pohon kebun lahan gudang barang produk
stok harga biaya jadwal pendapatan pengeluaran operasional marketplace pemasukan persediaan ketersediaan
""".split()
kata |= {w for w in TAMBAHAN if len(w) >= 5}
(ROOT / "data" / "kosakata_domain.txt").write_text(
    "# Kosakata domain untuk kandidat koreksi typo. Dibuat oleh tools/buat_kosakata.py\n" + "\n".join(sorted(kata)) + "\n", encoding="utf-8")
print(len(kata), "kata")
