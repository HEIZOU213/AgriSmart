"""Pemformat jawaban (bahasa Indonesia santai) dari JSON endpoint Laravel.

Format teks yang dipahami widget: "- " poin, "1. " langkah, "## " subjudul, **tebal**. Angka penting ditebalkan.
"""
from datetime import date

BULAN = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"]
SUMBER = {"kebun": "kebun", "pohon": "pohon", "bibit": "bibit"}
RENTANG_TXT = {"hari_ini": "hari ini", "besok": "besok", "minggu_ini": "minggu ini", "bulan_ini": "bulan ini",
               "terlewat": "yang terlewat", "mendatang": "mendatang", "semua": "semua"}


def rp(n):
    return "Rp " + f"{float(n):,.0f}".replace(",", ".")


def num(n):
    n = float(n)
    s = f"{n:,.2f}".rstrip("0").rstrip(".") if n != int(n) else f"{int(n):,}"
    return s.replace(",", "X").replace(".", ",").replace("X", ".")


def tgl(iso):
    if not iso:
        return "-"
    try:
        d = date.fromisoformat(str(iso)[:10])
        return f"{d.day} {BULAN[d.month - 1]} {d.year}"
    except ValueError:
        return str(iso)


def _clean(v):
    return " ".join(str(v).split())[:80] if v is not None else "-"


def _b(x):
    """Tebalkan nilai penting (angka/uang) untuk widget."""
    return f"**{x}**"


def _st(x):
    return str(x).replace("_", " ")


def bibit(d):
    sel = d.get("status_dipilih")
    if not d.get("total_semua"):
        extra = []
        if d.get("total_mati"): extra.append(f"{num(d['total_mati'])} mati")
        if d.get("total_ditanam"): extra.append(f"{num(d['total_ditanam'])} sudah ditanam")
        return "Belum ada stok bibit yang cocok di akun Anda." + (f"\nBibit lainnya: {', '.join(extra)}." if extra and not sel else "")
    ps = d.get("per_status") or {}
    if sel:
        lines = [f"Ada {_b(num(d['total_semua']) + ' bibit')} dengan status {_st(sel)}."]
    else:
        bukan = []
        if d.get("total_mati"): bukan.append(f"{num(d['total_mati'])} bibit yang mati")
        if d.get("total_ditanam"): bukan.append(f"{num(d['total_ditanam'])} bibit yang sudah ditanam")
        lines = [f"Stok bibit Anda saat ini {_b(num(d['total_semua']) + ' bibit')}" + (f" (tidak termasuk {' dan '.join(bukan)})." if bukan else ".")]
        if ps:
            lines.append("Rinciannya per status:")
            lines += [f"- {_st(k).capitalize()}: {_b(num(v))}" for k, v in ps.items()]
    rows = (d.get("per_varietas") or [])[:6]
    if rows:
        lines.append("Per varietas:")
        for r in rows:
            lines.append(f"- {_b(_clean(r['varietas']))}: {num(r['jumlah'])} bibit ({_st(r['status'])}, kondisi {_clean(r['kondisi'])})")
    p = d.get("pengadaan_terakhir")
    if p:
        lines.append(f"Pengadaan terakhir: {num(p['jumlah'])} bibit {_clean(p['varietas'])} dari {_clean(p['supplier'])} ({tgl(p['tanggal'])}).")
    return "\n".join(lines)


def pertumbuhan(d):
    if not d.get("total_pohon"):
        return "Belum ada data pohon di akun Anda."
    fase = d.get("fase_dipilih")
    if fase:
        jumlah_fase = (d.get("per_fase") or {}).get(fase, 0)
        lines = [f"Pohon fase {_clean(fase)} ada {_b(num(jumlah_fase) + ' pohon')} "
                 f"dari total {_b(num(d['total_pohon']) + ' pohon')} di kebun Anda."]
    else:
        lines = [f"Kebun Anda punya {_b(num(d['total_pohon']) + ' pohon')}."]
    if d.get("per_fase"):
        lines.append("Menurut fase pertumbuhan:")
        lines += [f"- {_clean(k)}: {_b(num(v))}" for k, v in d["per_fase"].items()]
    if d.get("per_kondisi"):
        lines.append("Menurut kondisi:")
        lines += [f"- {_clean(k)}: {_b(num(v))}" for k, v in d["per_kondisi"].items()]
    p = d.get("pohon")
    if p:
        umur = f", umur {num(p['umur_hari'])} hari" if p.get("umur_hari") is not None else ""
        lines.append(f"Pohon {_b(_clean(p['kode_pohon']))}: {_clean(p['varietas'])}, fase {_clean(p['fase'])}, kondisi {_clean(p['kondisi'])}{umur}.")
    mon = d.get("monitoring_terbaru") or []
    if mon:
        lines.append("Pemantauan terbaru:")
        for m in mon[:5]:
            bag = []
            if m.get("tinggi_cm") is not None:
                bag.append(f"tinggi {num(m['tinggi_cm'])} cm")
            if m.get("diameter_batang") is not None:
                bag.append(f"diameter {num(m['diameter_batang'])} cm")
            if m.get("jumlah_cabang") is not None:
                bag.append(f"{m['jumlah_cabang']} cabang")
            lines.append(f"- {tgl(m['tanggal'])}, {_b(_clean(m['kode_pohon']))}: " + (", ".join(bag) or "tanpa ukuran") + f" ({_clean(m['kondisi'])})")
    return "\n".join(lines)


def jadwal(d):
    f = d.get("filter") or {}
    rentang = RENTANG_TXT.get(f.get("rentang"), "")
    status = f.get("status", "pending")
    judul = f"jadwal {rentang}".strip() + (f" ({', '.join(f['kata'])})" if f.get("kata") else "") + (f" berstatus {status}" if status != "pending" else "")
    items = d.get("jadwal") or []
    if not items:
        return f"Tidak ada {judul} di kebun Anda."
    lines = [f"Ada {_b(num(d.get('jumlah_total', len(items))) + ' kegiatan')} untuk {judul}:"]
    for r in items:
        lines.append(f"- {_b(tgl(r['tanggal']))}: {_clean(r['aktivitas'])}" + (f" ({_clean(r['objek'])})" if r.get("objek") else "") + f", {SUMBER.get(r['sumber'], r['sumber'])}")
    if d.get("jumlah_total", 0) > len(items):
        lines.append(f"Dan {num(d['jumlah_total'] - len(items))} kegiatan lainnya.")
    return "\n".join(lines)


def operasional(d):
    lines = []
    if "lahan" in d:
        l = d["lahan"]
        lines.append(f"## Lahan\nAnda punya {_b(num(l['jumlah_lahan']) + ' lahan')} dengan luas total {_b(num(l['total_luas_ha']) + ' ha')} dan {_b(num(l['total_pohon']) + ' pohon')}.")
        for r in l.get("daftar", [])[:5]:
            lines.append(f"- {_b(_clean(r['nama']))}: {num(r['luas_ha'])} ha, {num(r['jumlah_pohon'])} pohon, kondisi {_clean(r['kondisi'])}")
    if "panen" in d:
        p = d["panen"]
        lines.append("## Panen")
        lines.append(f"- Bulan ini: {_b(num(p['kg_bulan_ini']) + ' kg')}")
        lines.append(f"- Tahun ini: {_b(num(p['kg_tahun_ini']) + ' kg')}")
        lines.append(f"- Total sejauh ini: {_b(num(p.get('kg_total', 0)) + ' kg')}")
        lines.append("Perkiraan pendapatan panen (kg x harga per kg):")
        lines.append(f"- Bulan ini: {_b(rp(p.get('pendapatan_bulan_ini', 0)))}")
        lines.append(f"- Tahun ini: {_b(rp(p['pendapatan_tahun_ini']))}")
        lines.append(f"- Total: {_b(rp(p.get('pendapatan_total', 0)))}")
        if p.get("panen_terakhir"):
            t = p["panen_terakhir"]
            lines.append(f"Panen terakhir: {num(t['jumlah_kg'])} kg {_clean(t['varietas'])} ({tgl(t['tanggal'])}).")
    if "biaya" in d:
        b = d["biaya"]
        lines.append("## Biaya operasional")
        lines.append(f"- Bulan ini: {_b(rp(b['total_bulan_ini']))}")
        lines.append(f"- Bulan lalu: {rp(b['total_bulan_lalu'])}")
        lines.append(f"- Total keseluruhan: {rp(b.get('total_semua', 0))}")
        top = b.get("terbesar_bulan_ini", [])[:3]
        if top:
            lines.append("Pengeluaran terbesar bulan ini:")
            lines += [f"- {_clean(r['jenis'])}: {rp(r['total'])}" for r in top]
    if "stok_barang" in d:
        s = d["stok_barang"]
        lines.append("## Stok barang")
        lines.append(f"Ada {_b(num(s['jumlah_jenis']) + ' jenis barang')} dengan nilai total {_b(rp(s['total_nilai']))}.")
        if s.get("menipis"):
            lines.append(f"Yang hampir habis (jumlah {num(s['batas_menipis'])} atau kurang):")
            for r in s["menipis"][:5]:
                lines.append(f"- {_b(_clean(r['nama']))}: sisa {num(r['jumlah'])} {_clean(r['satuan'])}")
        else:
            lines.append("Tidak ada barang yang hampir habis.")
    return "\n".join(lines) or "Belum ada data operasional."


def produk(d, mode="harga"):
    items = d.get("produk") or []
    if not items:
        return "Belum ada produk yang cocok dengan pencarian Anda."
    total = d.get("jumlah_total", len(items))
    lines = [f"Ada {_b(num(total) + ' produk')} yang cocok" + (f", ini {len(items)} teratas:" if total > len(items) else ":")]
    for p in items:
        if mode == "stok":
            ket = "stok habis" if p["stok"] <= 0 else f"stok {num(p['stok'])} {_clean(p['satuan'])}"
        else:
            ket = f"{_b(rp(p['harga']))} per {_clean(p['satuan'])}"
        extra = " (booking panen" + (f", perkiraan panen {_clean(p['estimasi_panen'])}" if p.get("estimasi_panen") else "") + ")" if p.get("tipe_produk") == "booking_panen" else ""
        kat = f" [{_clean(p['kategori'])}]" if p.get("kategori") else ""
        lines.append(f"- {_clean(p['nama_produk'])}{kat}: {ket}{extra}" + (f", penjual {_clean(p['penjual'])}" if p.get("penjual") else ""))
    return "\n".join(lines)
