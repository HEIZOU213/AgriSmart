"""Pemformat jawaban (teks polos, bahasa Indonesia) dari JSON endpoint Laravel."""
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


def bibit(d):
    sel = d.get("status_dipilih")
    if not d.get("total_semua"):
        extra = []
        if d.get("total_mati"): extra.append(f"{num(d['total_mati'])} mati")
        if d.get("total_ditanam"): extra.append(f"{num(d['total_ditanam'])} sudah ditanam")
        return "Belum ada stok bibit yang cocok di akun Anda." + (f" (Bibit lain: {', '.join(extra)}.)" if extra and not sel else "")
    ps = d.get("per_status") or {}
    if sel:
        lines = [f"Bibit berstatus {sel.replace('_', ' ')}: {num(d['total_semua'])}."]
    else:
        lines = [f"Stok bibit: {num(d['total_semua'])} (tidak termasuk yang mati" + (f" {num(d['total_mati'])}" if d.get("total_mati") else "")
                 + " dan yang sudah ditanam" + (f" {num(d['total_ditanam'])}" if d.get("total_ditanam") else "") + ")."]
        if ps:
            lines.append("Per status: " + ", ".join(f"{k.replace('_', ' ')} {num(v)}" for k, v in ps.items()) + ".")
    for r in (d.get("per_varietas") or [])[:6]:
        lines.append(f"- {_clean(r['varietas'])}: {num(r['jumlah'])} ({r['status'].replace('_', ' ')}, kondisi {_clean(r['kondisi'])})")
    p = d.get("pengadaan_terakhir")
    if p:
        lines.append(f"Pengadaan terakhir: {num(p['jumlah'])} {_clean(p['varietas'])} dari {_clean(p['supplier'])} ({tgl(p['tanggal'])}).")
    return "\n".join(lines)


def pertumbuhan(d):
    if not d.get("total_pohon"):
        return "Belum ada data pohon di akun Anda."
    lines = [f"Total pohon: {num(d['total_pohon'])}.",
             "Per fase: " + ", ".join(f"{k} {num(v)}" for k, v in (d.get("per_fase") or {}).items()) + ".",
             "Per kondisi: " + ", ".join(f"{k} {num(v)}" for k, v in (d.get("per_kondisi") or {}).items()) + "."]
    p = d.get("pohon")
    if p:
        umur = f", umur {num(p['umur_hari'])} hari" if p.get("umur_hari") is not None else ""
        lines.append(f"Pohon {_clean(p['kode_pohon'])}: {_clean(p['varietas'])}, fase {_clean(p['fase'])}, kondisi {_clean(p['kondisi'])}{umur}.")
    mon = d.get("monitoring_terbaru") or []
    if mon:
        lines.append("Monitoring terbaru:")
        for m in mon[:5]:
            bag = []
            if m.get("tinggi_cm") is not None:
                bag.append(f"tinggi {num(m['tinggi_cm'])} cm")
            if m.get("diameter_batang") is not None:
                bag.append(f"diameter {num(m['diameter_batang'])} cm")
            if m.get("jumlah_cabang") is not None:
                bag.append(f"{m['jumlah_cabang']} cabang")
            lines.append(f"- {tgl(m['tanggal'])} {_clean(m['kode_pohon'])}: " + (", ".join(bag) or "tanpa ukuran") + f" ({_clean(m['kondisi'])})")
    elif d.get("pohon") is None:
        pass
    return "\n".join(lines)


def jadwal(d):
    f = d.get("filter") or {}
    rentang = RENTANG_TXT.get(f.get("rentang"), "")
    status = f.get("status", "pending")
    judul = f"Jadwal {rentang}" + (f" ({', '.join(f['kata'])})" if f.get("kata") else "") + (f", status {status}" if status != "pending" else "")
    items = d.get("jadwal") or []
    if not items:
        return judul + ": tidak ada jadwal."
    lines = [f"{judul}: {num(d.get('jumlah_total', len(items)))} jadwal."]
    for r in items:
        lines.append(f"- {tgl(r['tanggal'])}: {_clean(r['aktivitas'])}" + (f" ({_clean(r['objek'])})" if r.get("objek") else "") + f" [{SUMBER.get(r['sumber'], r['sumber'])}]")
    if d.get("jumlah_total", 0) > len(items):
        lines.append(f"...dan {num(d['jumlah_total'] - len(items))} lainnya.")
    return "\n".join(lines)


def operasional(d):
    lines = []
    if "lahan" in d:
        l = d["lahan"]
        lines.append(f"Lahan: {num(l['jumlah_lahan'])} lahan, total {num(l['total_luas_ha'])} ha, {num(l['total_pohon'])} pohon.")
        for r in l.get("daftar", [])[:5]:
            lines.append(f"- {_clean(r['nama'])}: {num(r['luas_ha'])} ha, {num(r['jumlah_pohon'])} pohon, kondisi {_clean(r['kondisi'])}")
    if "panen" in d:
        p = d["panen"]
        lines.append(f"Panen: {num(p['kg_bulan_ini'])} kg bulan ini, {num(p['kg_tahun_ini'])} kg tahun ini, total {num(p.get('kg_total', 0))} kg.")
        lines.append(f"Pendapatan panen (kg x harga/kg): {rp(p.get('pendapatan_bulan_ini', 0))} bulan ini, {rp(p['pendapatan_tahun_ini'])} tahun ini, {rp(p.get('pendapatan_total', 0))} total.")
        if p.get("panen_terakhir"):
            t = p["panen_terakhir"]
            lines.append(f"Panen terakhir: {num(t['jumlah_kg'])} kg {_clean(t['varietas'])} ({tgl(t['tanggal'])}).")
    if "biaya" in d:
        b = d["biaya"]
        lines.append(f"Biaya operasional: {rp(b['total_bulan_ini'])} bulan ini (bulan lalu {rp(b['total_bulan_lalu'])}), total keseluruhan {rp(b.get('total_semua', 0))}.")
        for r in b.get("terbesar_bulan_ini", [])[:3]:
            lines.append(f"- {_clean(r['jenis'])}: {rp(r['total'])}")
    if "stok_barang" in d:
        s = d["stok_barang"]
        lines.append(f"Stok barang: {num(s['jumlah_jenis'])} jenis, nilai {rp(s['total_nilai'])}.")
        if s.get("menipis"):
            lines.append(f"Hampir habis (jumlah <= {num(s['batas_menipis'])}):")
            for r in s["menipis"][:5]:
                lines.append(f"- {_clean(r['nama'])}: {num(r['jumlah'])} {_clean(r['satuan'])}")
        else:
            lines.append("Tidak ada barang yang hampir habis.")
    return "\n".join(lines) or "Belum ada data operasional."


def produk(d, mode="harga"):
    items = d.get("produk") or []
    if not items:
        return "Tidak ada produk yang cocok."
    lines = [f"Ditemukan {num(d.get('jumlah_total', len(items)))} produk" + (f", menampilkan {len(items)}:" if d.get("jumlah_total", 0) > len(items) else ":")]
    for p in items:
        if mode == "stok":
            ket = "stok habis" if p["stok"] <= 0 else f"stok {num(p['stok'])} {_clean(p['satuan'])}"
        else:
            ket = f"{rp(p['harga'])}/{_clean(p['satuan'])}"
        extra = " (booking panen" + (f", est. {_clean(p['estimasi_panen'])}" if p.get("estimasi_panen") else "") + ")" if p.get("tipe_produk") == "booking_panen" else ""
        kat = f" [{_clean(p['kategori'])}]" if p.get("kategori") else ""
        lines.append(f"- {_clean(p['nama_produk'])}{kat}: {ket}{extra}" + (f" - penjual {_clean(p['penjual'])}" if p.get("penjual") else ""))
    return "\n".join(lines)
