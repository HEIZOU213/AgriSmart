#!/usr/bin/env python3
"""Uji keamanan black-box untuk skenario Tabel 3.10 proposal (SQLi, XSS, panjang input, akses admin, API antar-modul,
IDOR riwayat, rate limiting, security headers). Bukan pengganti OWASP ZAP.

JALANKAN HANYA PADA SALINAN UJI (database terpisah, mis. SQLite): skrip membuat akun/token, menulis ke panel admin,
membersihkan cache (rate limiter) dan memicu pembatasan login.

Prasyarat (lihat chatbot/uji-keamanan/README.md):
  SEC_BASE      URL Laravel          (default http://127.0.0.1:8000)
  SEC_FLASK     URL layanan Flask    (default http://127.0.0.1:5000)
  SEC_DIR       folder berisi tokens.json {"PekebunA","PekebunB","Konsumen","Admin"} dan salinan aplikasi di SEC_DIR/agri-web
  Akun uji      pekebuna@test.local, pekebunb@test.local, konsumen@test.local, admin@test.local (kata sandi rahasia123)
"""
import json, re, sys, html, time
import requests

import os
S = os.environ.get("SEC_DIR", ".")
BASE = os.environ.get("SEC_BASE", "http://127.0.0.1:8000")
FLASK = os.environ.get("SEC_FLASK", "http://127.0.0.1:5000")
tok = json.load(open(f"{S}/tokens.json"))
hasil = []


def cek(grup, nama, ok, info=""):
    hasil.append((grup, nama, bool(ok), str(info)))
    print(("  [LULUS] " if ok else "  [GAGAL] ") + f"{nama}  {info}")


def login(email, admin=False):
    s = requests.Session()
    path = "/master-control/masuk" if admin else "/login"
    r = s.get(BASE + path)
    t = re.search(r'name="_token" value="([^"]+)"', r.text).group(1)
    r = s.post(BASE + path, data={"_token": t, "email": email, "password": "rahasia123"}, allow_redirects=False)
    return s, r.status_code


def csrf(s, path="/portal"):
    r = s.get(BASE + path)
    m = re.search(r'name="csrf-token" content="([^"]+)"', r.text)
    return m.group(1) if m else None


import subprocess
def reset_rl():
    subprocess.run(["php", "artisan", "cache:clear"], cwd=f"{S}/agri-web", capture_output=True)


def H(token=None):
    h = {"Accept": "application/json"}
    if token:
        h["Authorization"] = "Bearer " + token
    return h


reset_rl()
A, ca = login("pekebuna@test.local")
B, cb = login("pekebunb@test.local")
K, ck = login("konsumen@test.local")
AD, cad = login("admin@test.local", admin=True)
print("login status", ca, cb, ck, cad)

tA = csrf(A); tB = csrf(B)
JA = {"X-CSRF-TOKEN": tA, "Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}
JB = {"X-CSRF-TOKEN": tB, "Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}

# ---------------------------------------------------------------- 1. SQL Injection
print("\n== 1. SQL Injection")
sqli = ["' OR '1'='1", "' OR 1=1 --", "'; DROP TABLE chatbot_pesan; --", "1' UNION SELECT email,password FROM users --",
        "\" OR \"\"=\"", "%' OR '1'='1", "admin'--", "1; SELECT sleep(5)"]
bad = 0
for p in sqli:
    r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": p}, headers=JA)
    body = r.text
    if r.status_code >= 500 or re.search(r"SQLSTATE|syntax error|password|\$2y\$", body, re.I):
        bad += 1
        print("   !!", p, r.status_code, body[:150])
cek("sqli", "chat web: 8 payload SQLi tidak menimbulkan 500/bocor", bad == 0, f"bad={bad}")
bad = 0
for p in sqli:
    reset_rl()
    for ep in ("produk", "bibit", "hama-penyakit", "pertumbuhan", "jadwal", "operasional"):
        r = requests.get(f"{BASE}/api/chatbot/{ep}", params={"q": p, "status": p, "kategori": p, "batas": p}, headers=H(tok["PekebunA"]))
        if r.status_code >= 500 or re.search(r"SQLSTATE|syntax error|\$2y\$", r.text, re.I):
            bad += 1; print("   !!", ep, p, r.status_code, r.text[:120])
cek("sqli", "API chatbot: payload di q/status/kategori/batas -> tidak 500/bocor", bad == 0, f"bad={bad}")
reset_rl()
r = requests.get(f"{BASE}/api/chatbot/produk", params={"q": "' OR '1'='1"}, headers=H(tok["PekebunA"]))
j = r.json()
n = len(j.get("data", {}).get("produk", [])) if isinstance(j, dict) else -1
cek("sqli", "q=' OR '1'='1 tidak mengembalikan seluruh produk (hasil 0 / kecil)", n == 0, f"jumlah={n} status={r.status_code}")
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": "'; DROP TABLE chatbot_pesan; --"}, headers=JA)
r2 = A.get(BASE + "/portal/asisten/riwayat", headers=JA)
cek("sqli", "tabel chatbot_pesan tetap ada setelah payload DROP", r2.status_code == 200, r2.status_code)
# whitelist enum
reset_rl()
r = requests.get(f"{BASE}/api/chatbot/produk", params={"kategori": "x' OR 1=1"}, headers=H(tok["PekebunA"]))
cek("sqli", "kategori di luar whitelist -> 422", r.status_code == 422, r.status_code)
# admin search
r = AD.get(BASE + "/admin/chatbot/dataset", params={"q": "' OR '1'='1 --", "cari": "' OR 1=1"})
cek("sqli", "panel admin dataset: payload di pencarian -> tidak 500", r.status_code < 500, r.status_code)
# Flask langsung
r = requests.post(FLASK + "/chat", json={"pesan": "' OR '1'='1"}, headers=H(tok["PekebunA"]))
cek("sqli", "Flask /chat: payload SQLi -> bukan 500", r.status_code < 500, r.status_code)

# ---------------------------------------------------------------- 2. XSS
print("\n== 2. XSS")
xss = ["<script>alert(1)</script>", "<img src=x onerror=alert(1)>", "<svg/onload=alert(1)>", "\"><script>alert(1)</script>",
       "javascript:alert(1)", "<iframe src=javascript:alert(1)>"]
unesc = 0
for p in xss:
    r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": p}, headers=JA)
    if re.search(r"<script|onerror=|onload=|<iframe", r.text, re.I):
        unesc += 1; print("   !!reflected", p, r.text[:200])
cek("xss", "refleksi di respons chat: tag/handler berbahaya tidak dikembalikan mentah", unesc == 0, f"bad={unesc}")
# stored: riwayat detail (JSON) + halaman
r = A.get(BASE + "/portal/asisten/riwayat", headers=JA)
raw = r.text
cek("xss", "riwayat tersimpan tidak memuat <script>/onerror mentah", not re.search(r"<script|onerror=|onload=|<iframe", raw, re.I), "")
# widget memakai textContent / escape?
w = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..", "public", "chatbot", "widget.js"), encoding="utf8").read()
cek("xss", "widget.js tidak memakai innerHTML dgn data pengguna", not re.search(r"innerHTML\s*=\s*[^'\";]*(jawaban|pesan|teks|data|msg)", w, re.I), "periksa manual jika gagal")
print("   innerHTML pada widget.js:", [m.strip()[:90] for m in re.findall(r".*innerHTML.*", w)][:6])
# admin: simpan <script> pada dataset/KB/intent, lalu render
r = AD.get(BASE + "/admin/chatbot/dataset/create")
t = re.search(r'name="_token" value="([^"]+)"', r.text).group(1)
sel = re.findall(r'<option value="(\d+)"', r.text)
print("   opsi intent form:", sel[:3])
payload = "<script>alert('ADM')</script> tes xss admin <img src=x onerror=alert(2)>"
r = AD.post(BASE + "/admin/chatbot/dataset", data={"_token": t, "id_intent": sel[0] if sel else 1, "teks_pertanyaan": payload, "pertanyaan": payload, "teks": payload}, allow_redirects=True)
r = AD.get(BASE + "/admin/chatbot/dataset", params={"q": "xss admin"})
mentah = re.search(r"<script>alert\('ADM'\)|onerror=alert\(2\)", r.text) is not None
cek("xss", "panel admin: <script> tersimpan ditampilkan ter-escape (tidak mentah)", not mentah, f"status={r.status_code}")
# KB
KB = sel[0] if sel else 1
r = AD.get(BASE + f"/admin/chatbot/kb/{KB}/edit")
t = re.search(r'name="_token" value="([^"]+)"', r.text).group(1)
AD.post(BASE + f"/admin/chatbot/kb/{KB}", data={"_token": t, "_method": "PUT", "isi_pengetahuan": "[umum]\n<script>alert('KB')</script>", "sumber_referensi": "<b onmouseover=alert(3)>x</b>"})
r = AD.get(BASE + f"/admin/chatbot/kb/{KB}/edit")
cek("xss", "panel admin: edit KB menampilkan <script> ter-escape", "<script>alert('KB')" not in r.text, r.status_code)
# KB berisi script -> jawaban chatbot (output)
reset_rl()
r = requests.get(f"{BASE}/api/chatbot/knowledge/cara_memilih_bibit", headers=H(tok["PekebunA"]))
print("   KB API:", r.status_code, r.text[:140].replace("\n", " "))

# ---------------------------------------------------------------- 3. Validasi panjang
print("\n== 3. Validasi panjang input")
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": "a" * 301}, headers=JA)
cek("len", "web: 301 karakter ditolak (422)", r.status_code == 422, r.status_code)
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": "a" * 300}, headers=JA)
cek("len", "web: 300 karakter diterima", r.status_code == 200, r.status_code)
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": ""}, headers=JA)
cek("len", "web: pesan kosong ditolak", r.status_code == 422, r.status_code)
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": ["a"]}, headers=JA)
cek("len", "web: tipe array ditolak", r.status_code == 422, r.status_code)
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": {"x": 1}}, headers=JA)
cek("len", "web: tipe objek ditolak", r.status_code == 422, r.status_code)
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": 12345}, headers=JA)
cek("len", "web: tipe angka tidak menyebabkan 500", r.status_code < 500, r.status_code)
r = requests.post(FLASK + "/chat", json={"pesan": "a" * 301}, headers=H(tok["PekebunA"]))
cek("len", "Flask: 301 karakter -> 400", r.status_code == 400, r.status_code)
r = requests.post(FLASK + "/chat", data="x" * 5000, headers={**H(tok["PekebunA"]), "Content-Type": "application/json"})
cek("len", "Flask: body 5000 B -> 413", r.status_code == 413, r.status_code)
r = requests.post(FLASK + "/chat", data="bukan json", headers={**H(tok["PekebunA"]), "Content-Type": "application/json"})
cek("len", "Flask: JSON rusak -> 4xx (bukan 500)", 400 <= r.status_code < 500, r.status_code)
r = requests.post(FLASK + "/chat", json={"pesan": "harga durian\x00\x1b[31m"}, headers=H(tok["PekebunA"]))
cek("len", "Flask: karakter kontrol/NUL -> bukan 500", r.status_code < 500, r.status_code)

# ---------------------------------------------------------------- 4. Akses endpoint admin
print("\n== 4. Akses endpoint admin")
rutinitas = ["/admin/chatbot", "/admin/chatbot/dataset", "/admin/chatbot/dataset/create", "/admin/chatbot/intent/create",
             "/admin/chatbot/kb/1/edit", "/admin/chatbot/export/dataset"]
reset_rl()
for nama, sesi in (("pekebun", A), ("konsumen", K), ("tanpa login", requests.Session())):
    kode = [sesi.get(BASE + p, allow_redirects=False).status_code for p in rutinitas]
    cek("admin", f"GET admin/chatbot* sebagai {nama} -> tidak 200", all(c != 200 for c in kode), kode)
for nama, sesi, hd in (("pekebun", A, JA), ("konsumen", K, {"Accept": "application/json"}), ("tanpa login", requests.Session(), {"Accept": "application/json"})):
    tt = csrf(sesi) if nama != "tanpa login" else None
    h = dict(hd);
    if tt: h["X-CSRF-TOKEN"] = tt
    kode = []
    for m, p in (("POST", "/admin/chatbot/dataset"), ("PUT", "/admin/chatbot/kb/1"), ("DELETE", "/admin/chatbot/dataset/1"), ("DELETE", "/admin/chatbot/intent/1")):
        kode.append(sesi.request(m, BASE + p, headers=h, data={"x": 1}, allow_redirects=False).status_code)
    cek("admin", f"tulis admin/chatbot* sebagai {nama} -> 401/403/302/419", all(c in (401, 403, 302, 419) for c in kode), kode)
r = A.get(BASE + "/admin/chatbot/export/dataset", allow_redirects=False)
cek("admin", "export dataset oleh pekebun ditolak", r.status_code != 200, r.status_code)
r = AD.get(BASE + "/admin/chatbot", allow_redirects=False)
cek("admin", "admin sah dapat membuka panel (kontrol positif)", r.status_code == 200, r.status_code)
r = K.get(BASE + "/portal/asisten/riwayat", headers={"Accept": "application/json"}, allow_redirects=False)
cek("admin", "konsumen tidak dapat memakai asisten (portal pekebun)", r.status_code in (302, 401, 403), r.status_code)
r = AD.get(BASE + "/portal/asisten/riwayat", headers={"Accept": "application/json"}, allow_redirects=False)
cek("admin", "admin tidak dapat memakai asisten pekebun", r.status_code in (302, 401, 403), r.status_code)

# ---------------------------------------------------------------- 5. API antar-modul
print("\n== 5. Akses API antar-modul")
reset_rl()
eps = ["produk", "bibit", "pertumbuhan", "jadwal", "operasional", "hama-penyakit", "mapping", "knowledge/cara_memilih_bibit"]
kode = [requests.get(f"{BASE}/api/chatbot/{e}", headers=H()).status_code for e in eps]
cek("api", "tanpa token -> 401", all(c == 401 for c in kode), kode)
kode = [requests.get(f"{BASE}/api/chatbot/{e}", headers=H("999|tokenpalsu")).status_code for e in eps]
cek("api", "token palsu -> 401", all(c == 401 for c in kode), kode)
kode = [requests.get(f"{BASE}/api/chatbot/{e}", headers=H("sampah")).status_code for e in eps]
cek("api", "token berformat salah -> 401", all(c == 401 for c in kode), kode)
body = requests.get(f"{BASE}/api/chatbot/bibit", headers=H()).text
cek("api", "respons 401 tidak membocorkan data", len(body) < 200 and "nama" not in body.lower(), body[:80])
kode = {e: requests.get(f"{BASE}/api/chatbot/{e}", headers=H(tok["Konsumen"])).status_code for e in eps}
cek("api", "token konsumen: hanya /produk boleh, sisanya 403", kode["produk"] == 200 and all(v == 403 for k, v in kode.items() if k != "produk"), kode)
reset_rl()
kode = {e: requests.get(f"{BASE}/api/chatbot/{e}", headers=H(tok["Admin"])).status_code for e in eps}
cek("api", "token admin: tidak boleh baca data pekebun", all(v in (401, 403) for k, v in kode.items() if k not in ("produk",)), kode)
reset_rl()
for m in ("POST", "PUT", "PATCH", "DELETE"):
    kode = [requests.request(m, f"{BASE}/api/chatbot/{e}", headers=H(tok["PekebunA"]), json={"x": 1}).status_code for e in eps[:4]]
    cek("api", f"{m} ke API chatbot ditolak (read-only)", all(c in (404, 405, 419) for c in kode), kode)
reset_rl()
# kebocoran data antar pekebun
a = requests.get(f"{BASE}/api/chatbot/bibit", headers=H(tok["PekebunA"])).json()
b = requests.get(f"{BASE}/api/chatbot/bibit", headers=H(tok["PekebunB"])).json()
print("   bibit A:", json.dumps(a)[:150]); print("   bibit B:", json.dumps(b)[:150])
cek("api", "data bibit A != data bibit B (terisolasi per pemilik)", a != b or (a.get("total_bibit") == 0 and b.get("total_bibit") == 0), "")
# token sementara chatbot (kemampuan ['chatbot']) hanya untuk /api/chatbot/*
reset_rl()
def artisan_token(kode):
    f = f"{S}/tmp_tok.php"
    open(f, "w").write("<?php require '%s/agri-web/vendor/autoload.php'; $app = require '%s/agri-web/bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $u=\\App\\Models\\User::where('name','PekebunA')->first(); echo %s;" % (S, S, kode))
    return subprocess.run(["php", f], capture_output=True, text=True).stdout.strip()
tc = artisan_token("$u->createToken('chatbot-sementara', ['chatbot'], now()->addMinutes(5))->plainTextToken")
lain = ["user", "profile/me", "petani/pesanan", "market-chat/list", "cart", "notifikasi", "petani/dashboard", "orders"]
kode = {e: requests.get(f"{BASE}/api/{e}", headers=H(tc)).status_code for e in lain}
cek("api", "token chatbot ditolak (403) di endpoint API non-chatbot", all(v == 403 for v in kode.values()), kode)
kode = [requests.get(f"{BASE}/api/chatbot/{e}", headers=H(tc)).status_code for e in ("produk", "bibit", "jadwal")]
cek("api", "token chatbot tetap berfungsi di /api/chatbot/*", all(c == 200 for c in kode), kode)
kode = requests.get(f"{BASE}/api/user", headers=H(tok["PekebunA"])).status_code
cek("api", "token login biasa tidak terpengaruh (kontrol positif)", kode == 200, kode)
te = artisan_token("$u->createToken('x', ['chatbot'], now()->subMinute())->plainTextToken")
kode = requests.get(f"{BASE}/api/chatbot/produk", headers=H(te)).status_code
cek("api", "token chatbot kedaluwarsa -> 401", kode == 401, kode)
# Flask tanpa token
r = requests.post(FLASK + "/chat", json={"pesan": "harga durian"})
cek("api", "Flask /chat tanpa token -> 401", r.status_code == 401, r.status_code)
r = requests.post(FLASK + "/chat", json={"pesan": "harga durian"}, headers=H("999|palsu"))
cek("api", "Flask /chat token palsu -> 401, tidak bocor", r.status_code == 401 and "durian" not in r.text.lower().replace("pesan", ""), r.status_code)
# token sementara dicabut
print("   token sementara tersisa di DB: ", end="")
import subprocess
out = subprocess.run(["php", "artisan", "tinker", "--execute=echo DB::table('personal_access_tokens')->where('name','like','%chatbot%')->count();"], cwd=f"{S}/agri-web", capture_output=True, text=True).stdout.strip()
print(out)

# ---------------------------------------------------------------- 6. IDOR riwayat
print("\n== 6. Akses riwayat percakapan (IDOR)")
A.post(BASE + "/portal/asisten/pesan", json={"pesan": "rahasia milik A"}, headers=JA)
rj = A.get(BASE + "/portal/asisten/riwayat", headers=JA).json()
items = rj.get("percakapan", rj.get("data", rj)) if isinstance(rj, dict) else rj
ids = [i.get("id") for i in items] if isinstance(items, list) else []
print("   id percakapan A:", ids[:5])
if ids:
    pid = ids[0]
    r = B.get(f"{BASE}/portal/asisten/riwayat/{pid}", headers=JB)
    cek("idor", "B membaca percakapan A -> 403/404", r.status_code in (403, 404) and "rahasia milik A" not in r.text, r.status_code)
    r = B.delete(f"{BASE}/portal/asisten/riwayat/{pid}", headers=JB)
    cek("idor", "B menghapus percakapan A -> 403/404", r.status_code in (403, 404), r.status_code)
    r = A.get(f"{BASE}/portal/asisten/riwayat/{pid}", headers=JA)
    cek("idor", "percakapan A masih utuh setelah serangan B", r.status_code == 200, r.status_code)
    for bad in ("0", "-1", "99999999", "1%20OR%201=1", "abc", "1;DROP", "../1"):
        r = B.get(f"{BASE}/portal/asisten/riwayat/{bad}", headers=JB)
        if r.status_code >= 500:
            cek("idor", f"ID tidak wajar '{bad}' -> bukan 500", False, r.status_code)
    cek("idor", "ID tidak wajar -> tidak 500", True, "")
    r = B.post(BASE + "/portal/asisten/pesan", json={"pesan": "tes", "percakapan_id": pid, "id_percakapan": pid}, headers=JB)
    rr = A.get(f"{BASE}/portal/asisten/riwayat/{pid}", headers=JA).text
    cek("idor", "B tidak dapat menyisipkan pesan ke percakapan A lewat parameter id", '"tes"' not in rr and "tes</" not in rr, r.status_code)
    r = K.get(f"{BASE}/portal/asisten/riwayat/{pid}", headers={"Accept": "application/json"}, allow_redirects=False)
    cek("idor", "konsumen membaca percakapan A -> ditolak", r.status_code in (302, 401, 403, 404), r.status_code)
    r = requests.get(f"{BASE}/portal/asisten/riwayat/{pid}", headers={"Accept": "application/json"}, allow_redirects=False)
    cek("idor", "tanpa login membaca percakapan A -> ditolak", r.status_code in (302, 401), r.status_code)
rB = B.get(BASE + "/portal/asisten/riwayat", headers=JB).text
cek("idor", "daftar riwayat B tidak memuat teks A", "rahasia milik A" not in rB, "")
# CSRF
r = A.post(BASE + "/portal/asisten/pesan", json={"pesan": "tanpa csrf"}, headers={"Accept": "application/json"})
cek("idor", "POST tanpa token CSRF -> 419", r.status_code == 419, r.status_code)
r = A.delete(f"{BASE}/portal/asisten/riwayat", headers={"Accept": "application/json"})
cek("idor", "DELETE tanpa CSRF -> 419", r.status_code == 419, r.status_code)

# ---------------------------------------------------------------- 7. Rate limit
print("\n== 7. Rate limiting")
reset_rl()
sem = [requests.get(f"{BASE}/api/chatbot/produk", headers=H(tok["PekebunB"])).status_code for _ in range(40)]
cek("rate", "API chatbot: 40 permintaan/menit -> ada 429 (batas 30)", 429 in sem, f"200={sem.count(200)} 429={sem.count(429)}")
r = requests.get(f"{BASE}/api/chatbot/produk", headers=H(tok["PekebunB"]))
cek("rate", "respons 429 memuat Retry-After", "Retry-After" in r.headers, r.headers.get("Retry-After"))
reset_rl()
sem = [B.post(BASE + "/portal/asisten/pesan", json={"pesan": "harga durian"}, headers=JB).status_code for _ in range(30)]
cek("rate", "web asisten/pesan: 30 kali beruntun -> ada 429 (batas 20)", 429 in sem, f"200={sem.count(200)} 429={sem.count(429)}")
# login brute force
reset_rl()
s = requests.Session(); st = []
for _ in range(8):
    r = s.get(BASE + "/login"); t = re.search(r'name="_token" value="([^"]+)"', r.text).group(1)
    st.append(s.post(BASE + "/login", data={"_token": t, "email": "pekebuna@test.local", "password": "salah"}, allow_redirects=False).status_code)
cek("rate", "login brute-force dibatasi (429)", 429 in st, st)

# ---------------------------------------------------------------- 8. Header
print("\n== 8. Security headers")
reset_rl()
def hdr(url, sesi=None, **kw):
    return (sesi or requests).get(url, **kw).headers
for nama, url, sesi in (("login", "/login", None), ("portal (A)", "/portal", A), ("admin chatbot", "/admin/chatbot", AD)):
    h = hdr(BASE + url, sesi)
    for k in ("X-Content-Type-Options", "Content-Security-Policy", "X-Frame-Options", "Referrer-Policy"):
        cek("hdr", f"{nama}: {k}", k in h, h.get(k, "-"))
h = hdr(BASE + "/api/chatbot/produk", headers=H(tok["PekebunA"]))
for k in ("X-Content-Type-Options", "Content-Security-Policy"):
    cek("hdr", f"API chatbot: {k}", k in h, h.get(k, "-"))
h = requests.post(FLASK + "/chat", json={"pesan": "harga durian"}, headers=H(tok["PekebunA"])).headers
for k in ("X-Content-Type-Options", "Cache-Control", "Referrer-Policy"):
    cek("hdr", f"Flask /chat: {k}", k in h, h.get(k, "-"))
h = requests.get(BASE + "/login").headers
for nama, url in (("riwayat asisten", "/portal/asisten/riwayat"),):
    h = hdr(BASE + url, A, headers=JA)
    cek("hdr", f"{nama}: Cache-Control no-store", "no-store" in h.get("Cache-Control", ""), h.get("Cache-Control", "-"))
h = hdr(BASE + "/api/chatbot/produk", headers=H(tok["PekebunA"]))
cek("hdr", "API chatbot: Cache-Control no-store", "no-store" in h.get("Cache-Control", ""), h.get("Cache-Control", "-"))
cek("hdr", "API chatbot: CSP default-src 'none'", "default-src 'none'" in h.get("Content-Security-Policy", ""), "")
h = hdr(BASE + "/login")
cek("hdr", "halaman web: CSP memuat frame-ancestors/object-src", all(x in h.get("Content-Security-Policy", "") for x in ("frame-ancestors", "object-src 'none'", "base-uri")), "")
h = requests.get(BASE + "/login").headers
cek("hdr", "tidak membocorkan versi (X-Powered-By)", "X-Powered-By" not in h, h.get("X-Powered-By", "-"))
cek("hdr", "Permissions-Policy ada", "Permissions-Policy" in h, h.get("Permissions-Policy", "-"))
cek("hdr", "cookie sesi HttpOnly + SameSite", all(x in (h.get("Set-Cookie", "") + "") for x in ("httponly", "samesite")) or all(x.lower() in h.get("Set-Cookie", "").lower() for x in ("httponly", "samesite")), h.get("Set-Cookie", "")[:160])

# ---------------------------------------------------------------- ringkasan
print("\n==== RINGKASAN")
g = [x for x in hasil if not x[2]]
print(f"lulus {len(hasil) - len(g)} / {len(hasil)}")
for x in g:
    print("GAGAL:", x[0], "|", x[1], "|", x[3])
json.dump(hasil, open(f"{S}/sec_hasil.json", "w"), ensure_ascii=False, indent=1)
