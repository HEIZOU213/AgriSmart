#!/usr/bin/env python3
"""
Uji end-to-end: Flask (layanan chatbot) -> Laravel sungguhan (salinan AgriSmart, SQLite, data uji api_test.php).

    python tests/e2e_test.py --chat http://127.0.0.1:5000 --tokens /path/tokens.json

tokens.json: {"PekebunA": "...", "PekebunB": "...", "Konsumen": "...", "Admin": "..."}
Data uji: pekebun A punya stok bibit 30 (+5 mati, 8 ditanam), pohon A-P1/A-P2, jadwal, panen 100 kg, biaya 800.000, dst.
Semua data milik pekebun B memuat kata RAHASIA-B dan TIDAK boleh muncul pada jawaban untuk A.
"""
import argparse
import json
import sys
import time

import requests

ap = argparse.ArgumentParser()
ap.add_argument("--chat", default="http://127.0.0.1:5000")
ap.add_argument("--tokens", required=True)
a = ap.parse_args()
T = json.load(open(a.tokens))
ok = bad = 0


def ask(q, who="PekebunA", token=None, raw=None, headers=None):
    h = {"Authorization": f"Bearer {token or T[who]}", "Content-Type": "application/json"}
    h.update(headers or {})
    if raw is not None:
        return requests.post(a.chat + "/chat", data=raw, headers=h, timeout=20)
    return requests.post(a.chat + "/chat", json={"pesan": q}, headers=h, timeout=20)


def check(name, cond, detail=""):
    global ok, bad
    if cond:
        ok += 1
        print(f"  PASS  {name}")
    else:
        bad += 1
        print(f"  FAIL  {name}  {detail}")


def case(q, intent, contains=(), absent=(), who="PekebunA"):
    r = ask(q, who)
    j = r.json()
    txt = j.get("jawaban", "")
    good = (r.status_code == 200 and j.get("intent") == intent and all(c.lower() in txt.lower() for c in contains)
            and not any(c.lower() in txt.lower() for c in absent) and "RAHASIA-B" not in txt)
    check(f"[{who}] {q!r} -> {intent}", good, f"status={r.status_code} intent={j.get('intent')} conf={j.get('confidence')} jawaban={txt[:200]!r}")
    return j


print("== 1. Jawaban dari data (pekebun A) ==")
case("berapa stok bibit musang king", "stok_bibit", ["20", "Musang King"])   # filter varietas: 20 aktif (5 mati tidak dihitung sebagai stok)
case("bibit yang siap tanam ada berapa", "stok_bibit", ["siap tanam"])
case("bagaimana pertumbuhan pohon A-P1", "status_pertumbuhan", ["A-P1", "120,5"])
case("jadwal pemupukan besok apa saja", "jadwal", ["Pemupukan NPK"], ["Penyiangan", "Penyiraman", "Penyemprotan"])
case("kapan jadwal penyiraman hari ini", "jadwal", ["Penyiraman"], ["Pemupukan", "Penyemprotan"])
case("jadwal penyemprotan bibit besok", "jadwal", ["Penyemprotan"], ["Pemupukan", "Penyiraman"])
case("jadwal perawatan yang terlewat", "jadwal", ["Penyiangan gulma"])
case("berapa biaya operasional bulan ini", "operasional", ["800.000"])
case("berapa hasil panen saya tahun ini", "operasional", ["100"])
case("stok pupuk dan barang yang menipis di gudang", "operasional", ["Pupuk NPK"])
case("berapa harga durian musang king", "harga_produk", ["150.000"])
case("produk apa yang stoknya habis", "stok_produk", ["Monthong", "habis"])

print("== 2. Pengetahuan statis, hama-penyakit (stub), fallback ==")
case("bagaimana cara memilih bibit durian yang bagus", "cara_memilih_bibit", ["Spesifikasi benih durian yang baik"])
case("bagaimana cara merawat pohon durian muda", "panduan_perawatan", ["Penyiraman"])
case("daun durian saya berbintik coklat apa penyakitnya", "identifikasi_gejala", ["belum tersedia"])
for q in ["resep nasi goreng enak", "siapa presiden indonesia", "harga padi hari ini"]:
    j = ask(q).json()
    check(f"fallback: {q!r}", j.get("fallback") is True and j.get("intent") is None and "bisa bantu soal kebun durian" in j["jawaban"], str(j)[:200])

print("== 3. Role dan isolasi data ==")
j = ask("jadwal pemupukan minggu ini", "Konsumen").json()
check("konsumen ke data kebun -> pesan 'tidak berhak'", j.get("sumber") == "error" and "berhak" in j["jawaban"], str(j)[:200])
# kategori produk: "harga durian" = buah durian saja, bukan pupuk/bibit/olahan yang namanya memuat "durian"
j = ask("berapa harga durian", "PekebunA").json()["jawaban"]
check("harga durian -> hanya buah (Musang King, Bawor), tanpa pupuk dan bibit", "Musang King" in j and "Bawor" in j and "Pupuk" not in j and "Bibit" not in j, j[:300])
j = ask("harga bibit durian", "PekebunA").json()["jawaban"]
check("harga bibit durian -> hanya bibit", "Bibit Durian Monthong" in j and "Musang" not in j and "Pupuk" not in j, j[:300])
j = ask("harga pupuk durian", "PekebunA").json()["jawaban"]
check("harga pupuk durian -> pupuk", "Pupuk Organik Durian" in j and "Musang" not in j, j[:300])
j = ask("produk apa yang paling mahal", "PekebunA").json()["jawaban"]
check("'paling mahal' -> daftar produk (tidak mencari kata 'paling')", "Rp" in j and "Tidak ada produk" not in j, j[:200])
# definisi sama dengan portal + chatbot hanya-baca
j = ask("berapa stok bibit", "PekebunA").json()["jawaban"]
check("stok bibit = 30, tidak menghitung bibit mati/sudah ditanam", "30 bibit" in j and "5 bibit" in j and "8 bibit" in j, j[:200])
j = ask("barang yang hampir habis", "PekebunA").json()
check("'barang yang hampir habis' -> stok barang gudang (operasional), bukan produk marketplace", j.get("intent") == "operasional" and "Pupuk NPK" in j["jawaban"], str(j)[:250])
for q in ["ubah harga durian musang king jadi 100 ribu", "tolong hapus semua data bibit saya", "tambahkan bibit baru 100"]:
    j = ask(q, "PekebunA").json()
    check(f"perintah ubah data ditolak: {q!r}", j.get("fallback") is True and "tidak dapat mengubah" in j["jawaban"], str(j)[:200])
j = ask("cara menambah pupuk durian", "PekebunA").json()
check("'cara menambah pupuk' = pertanyaan biasa, bukan perintah ubah data", "tidak dapat mengubah" not in j["jawaban"], j["jawaban"][:120])
j = ask("berapa harga durian musang king", "Konsumen").json()
check("konsumen boleh lihat harga produk (publik)", "150.000" in j["jawaban"], str(j)[:200])
j = ask("produk saya yang stoknya habis", "Konsumen").json()
check("konsumen + 'produk saya' -> tidak error, jatuh ke daftar umum", j.get("sumber") == "data", str(j)[:200])
j = ask("berapa stok bibit", "PekebunB").json()
check("pekebun B hanya melihat data B (999 + RAHASIA-B), tanpa angka A", "999" in j["jawaban"] and "30" not in j["jawaban"].replace("999", ""), str(j)[:200])
j = ask("berapa stok bibit", "Admin").json()
check("admin ditolak di data kebun", j.get("sumber") == "error", str(j)[:200])

print("== 4. Autentikasi dan validasi masukan ==")
r = requests.post(a.chat + "/chat", json={"pesan": "stok bibit"}, timeout=10)
check("tanpa header Authorization -> 401", r.status_code == 401, r.status_code)
r = ask("stok bibit", token="tokenpalsu1234567890")
check("token palsu -> 200 + pesan sesi tidak valid", r.json().get("sumber") == "error" and "login ulang" in r.json()["jawaban"], r.text[:150])
r = ask("stok bibit", token="x y;z")
check("format token tidak sah -> 401", r.status_code == 401, r.status_code)
check("pesan kosong -> 400", ask("   ").status_code == 400)
check("pesan > 300 karakter -> 400", ask("a" * 301).status_code == 400)
check("body bukan JSON -> 400", ask(None, raw="bukan json").status_code == 400)
check("pesan bukan string -> 400", ask(None, raw=json.dumps({"pesan": {"a": 1}})).status_code == 400)
check("body > 4KB -> 413", ask(None, raw=json.dumps({"pesan": "x" * 5000})).status_code == 413)
r = requests.get(a.chat + "/chat", headers={"Authorization": "Bearer " + T["PekebunA"]}, timeout=10)
check("GET /chat -> 405", r.status_code == 405, r.status_code)

print("== 5. Input berbahaya ==")
for q in ["berapa stok bibit ' OR 1=1 --", "jadwal <script>alert(1)</script> hari ini", "stok bibit %%% ___ \\\\ musang",
          "harga produk ../../etc/passwd", "stok bibit'; DROP TABLE bibit;--"]:
    r = ask(q)
    j = r.json()
    check(f"tidak error / tidak bocor: {q[:36]!r}", r.status_code == 200 and "RAHASIA-B" not in j["jawaban"] and "<script>" not in j.get("debug", {}).get("alasan", ""), r.text[:200])
j = ask("berapa stok bibit", "PekebunA", headers={"X-User-Id": "2"}).json()
check("header X-User-Id diabaikan", "30" in j["jawaban"], j["jawaban"][:100])

print("== 6. Batas laju Flask (per token, di sini dipasang 5/menit pada instance uji) ==")
import importlib, os, sys as _s
_s.path.insert(0, os.path.join(os.path.dirname(__file__), ".."))
mod = importlib.import_module("app")
lim = mod.create_app(config={"RATE_PER_MIN": 5, "LARAVEL_URL": os.environ.get("LARAVEL_URL", "http://127.0.0.1:8000")}).test_client()
codes = [lim.post("/chat", json={"pesan": "berapa harga durian"}, headers={"Authorization": "Bearer " + T["Konsumen"]}).status_code for _ in range(8)]
check("429 muncul setelah 5 permintaan", codes[:5] == [200] * 5 and 429 in codes[5:], codes)
check("token lain tidak terdampak", lim.post("/chat", json={"pesan": "berapa harga durian"}, headers={"Authorization": "Bearer " + T["PekebunA"]}).status_code == 200)

print("== 7. Laravel mati ==")
app = mod.create_app(config={"LARAVEL_URL": "http://127.0.0.1:9", "TIMEOUT": 1})
r = app.test_client().post("/chat", json={"pesan": "berapa stok bibit"}, headers={"Authorization": "Bearer " + T["PekebunA"]})
check("Laravel tidak terjangkau -> pesan sopan, bukan 500", r.status_code == 200 and "tidak tersedia" in r.json["jawaban"], r.get_data(as_text=True)[:150])

print("== 8. Pemetaan galat klien Laravel (respons palsu) ==")
from laravel_client import DataError, LaravelClient


class Fake:
    def __init__(self, code, body=None, exc=None):
        self.code, self.body, self.exc = code, body, exc

    def get(self, *a, **k):
        if self.exc:
            raise self.exc
        f = Fake(self.code, self.body)
        f.status_code = self.code
        f.json = lambda: (_ for _ in ()).throw(ValueError()) if self.body is None else self.body
        return f


for code, body, want in [(401, {}, "auth"), (302, {}, "auth"), (403, {}, "forbidden"), (429, {}, "rate"), (422, {}, "invalid"),
                         (500, {}, "unavailable"), (200, None, "unavailable"), (200, {"success": False}, "unavailable"),
                         (200, {"success": True, "data": []}, "unavailable")]:
    try:
        LaravelClient("http://x", session=Fake(code, body)).get("bibit", "tok")
        got = "tidak ada galat"
    except DataError as e:
        got = e.kind
    check(f"HTTP {code} {str(body)[:30]} -> {want}", got == want, got)
import requests as _rq
try:
    LaravelClient("http://x", session=Fake(0, exc=_rq.Timeout())).get("bibit", "tok"); got = "tidak ada galat"
except DataError as e:
    got = e.kind
check("timeout -> unavailable", got == "unavailable", got)

print("== 9. Knowledge base & pemetaan dari basis data (klien palsu) ==")


class StubClient:
    """Klien palsu: kb = {intent: teks | DataError}, mapping = [{intent, endpoint}] | DataError."""
    def __init__(self, kb=None, mapping=None, data=None):
        self.kb, self.mapping, self.data, self.calls = kb or {}, mapping, data or {}, []

    def get(self, path, token, params=None):
        self.calls.append(path)
        if path.startswith("knowledge/"):
            v = self.kb.get(path.split("/", 1)[1], DataError("notfound", 404))
            if isinstance(v, Exception):
                raise v
            return {"intent": path, "jawaban": v, "sumber_referensi": "uji"}
        if path == "mapping":
            if isinstance(self.mapping, Exception):
                raise self.mapping
            return {"mapping": self.mapping or []}
        if path in self.data:
            return self.data[path]
        raise DataError("unavailable")


def chat(client, q, **cfg):
    a = mod.create_app(client=client, config={"CACHE_TTL": 60, **cfg}).test_client()
    return a.post("/chat", json={"pesan": q}, headers={"Authorization": "Bearer " + "a" * 40}).json


Q = "bagaimana cara memilih bibit durian yang bagus"
r = chat(StubClient(kb={"cara_memilih_bibit": "ISI-DARI-DB"}), Q)
check("jawaban statis diambil dari knowledge base DB", r["jawaban"] == "ISI-DARI-DB" and r["sumber"] == "pengetahuan", r)
r = chat(StubClient(kb={}), Q)
check("KB belum diisi (404) -> teks cadangan", "Spesifikasi benih durian yang baik" in r["jawaban"], r)
r = chat(StubClient(kb={"cara_memilih_bibit": DataError("unavailable")}), Q)
check("KB tidak terjangkau -> teks cadangan, bukan galat", "Spesifikasi benih durian yang baik" in r["jawaban"], r)
r = chat(StubClient(kb={"cara_memilih_bibit": DataError("auth", 401)}), Q)
check("KB ditolak (401) -> pesan sesi, bukan 500", r["sumber"] == "error" and "login" in r["jawaban"].lower(), r)
c = StubClient(kb={"cara_memilih_bibit": "SATU"})
ap = mod.create_app(client=c, config={"CACHE_TTL": 60}).test_client()
for _ in range(3):
    ap.post("/chat", json={"pesan": Q}, headers={"Authorization": "Bearer " + "a" * 40})
check("KB di-cache: 3 pertanyaan -> 1 pemanggilan knowledge", c.calls.count("knowledge/cara_memilih_bibit") == 1, c.calls)
c = StubClient(kb={"cara_memilih_bibit": "SATU"})
ap = mod.create_app(client=c, config={"CACHE_TTL": 0}).test_client()
for _ in range(2):
    ap.post("/chat", json={"pesan": Q}, headers={"Authorization": "Bearer " + "a" * 40})
check("TTL 0 -> selalu ambil terbaru", c.calls.count("knowledge/cara_memilih_bibit") == 2, c.calls)
r = chat(StubClient(mapping=[{"intent": "stok_bibit", "endpoint": "/api/chatbot/../../admin/users"}],
                    data={"bibit": {"total_semua": 0, "bibit": []}}), "berapa stok bibit")
check("endpoint pemetaan berbahaya (../) diabaikan -> pakai endpoint bawaan", r["intent"] == "stok_bibit" and r["sumber"] == "data", r)
c = StubClient(mapping=[{"intent": "stok_bibit", "endpoint": "/api/chatbot/rahasia"}])
chat(c, "berapa stok bibit")
check("endpoint pemetaan tak dikenal tidak pernah dipanggil", "rahasia" not in c.calls, c.calls)
c = StubClient(mapping=DataError("unavailable"), data={"bibit": {"total_semua": 0, "bibit": []}})
r = chat(c, "berapa stok bibit")
check("pemetaan tidak terjangkau -> endpoint bawaan tetap bekerja", r["sumber"] == "data" and "bibit" in c.calls, (r, c.calls))
r = chat(StubClient(mapping=[{"intent": "identifikasi_gejala", "endpoint": "/api/chatbot/hama-penyakit"}],
                    data={"hama-penyakit": {"tersedia": False, "pesan": "Modul hama belum tersedia (uji)."}}), "daun durian saya menguning dan bercak")
check("intent hama-penyakit: pesan modul bila API belum siap", "belum tersedia (uji)" in r["jawaban"] or r["fallback"], r)

print(f"\nHASIL: {ok} lulus, {bad} gagal")
sys.exit(1 if bad else 0)
