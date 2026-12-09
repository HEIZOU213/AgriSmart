"""Ukur waktu respons chatbot (p50/p95) untuk bahan Bab 4 / pemantauan.

Contoh (Flask & Laravel sudah berjalan, token Sanctum ber-ability `chatbot` milik pekebun):
    python ukur_kinerja.py --token 1|abc... --n 50
Tanpa --token hanya pertanyaan yang tidak butuh data (panduan, sapaan, di luar topik) yang bermakna.
"""
import argparse
import statistics as st
import time

import requests

PERTANYAAN = [
    ("data", "stok bibit durian musang king"), ("data", "status pertumbuhan pohon"),
    ("data", "jadwal pemupukan minggu ini"), ("data", "pendapatan panen bulan ini"),
    ("data", "harga durian montong"), ("tanpa-data", "cara merawat bibit durian"),
    ("tanpa-data", "bagaimana cara mengatasi hama penggerek batang"), ("tanpa-data", "halo"),
    ("tanpa-data", "cuaca hari ini bagus ga"),
]


def persen(a, p):
    a = sorted(a)
    return a[min(len(a) - 1, int(len(a) * p))]


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--flask", default="http://127.0.0.1:5000")
    ap.add_argument("--token", default="")
    ap.add_argument("--n", type=int, default=30, help="pengulangan per pertanyaan")
    a = ap.parse_args()
    h = {"Authorization": f"Bearer {a.token}"} if a.token else {}
    semua = []
    print(f"{'pertanyaan':50s} {'intent':24s} {'p50':>7s} {'p95':>7s} {'maks':>7s}  (ms)")
    for jenis, q in PERTANYAAN:
        w, intent = [], None
        for _ in range(a.n):
            t = time.perf_counter()
            r = requests.post(a.flask + "/chat", json={"pesan": q}, headers=h, timeout=15)
            w.append((time.perf_counter() - t) * 1000)
            intent = r.json().get("intent")
        semua += w
        print(f"{q[:50]:50s} {str(intent):24s} {st.median(w):7.1f} {persen(w, .95):7.1f} {max(w):7.1f}")
    print(f"{'SEMUA':50s} {'':24s} {st.median(semua):7.1f} {persen(semua, .95):7.1f} {max(semua):7.1f}")


if __name__ == "__main__":
    main()
