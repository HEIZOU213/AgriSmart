#!/usr/bin/env python3
"""
Layanan chatbot (Flask): pertanyaan -> intent (TF-IDF + SVM + penolakan OOD) -> data AgriSmart -> jawaban.

    export LARAVEL_URL=http://127.0.0.1:8000
    python app.py                         # pengembangan
    gunicorn -w 2 'app:create_app()'      # produksi

POST /chat   header  Authorization: Bearer <token Sanctum milik pengguna yang bertanya>
             body    {"pesan": "jadwal pemupukan minggu ini"}
GET  /health
GET  /demo   halaman uji widget
"""
import hashlib
import logging
import os
import re
import sys
import threading
import time
from collections import defaultdict, deque
from pathlib import Path

HERE = Path(__file__).resolve().parent
ML_DIR = Path(os.environ.get("CHATBOT_ML_DIR", HERE.parent / "ml")).resolve()
MODEL_DIR = Path(os.environ.get("CHATBOT_MODEL_DIR", ML_DIR / "models")).resolve()   # sama dengan config('chatbot.model_dir') di Laravel
if str(ML_DIR) not in sys.path:
    sys.path.insert(0, str(ML_DIR))                  # agar joblib bisa memuat preprocessing & ood

import joblib                                         # noqa: E402
from flask import Flask, jsonify, request, send_from_directory   # noqa: E402

import answers                                        # noqa: E402
import kb_bagian                                      # noqa: E402
import preprocessing                                  # noqa: E402,F401
import ood                                            # noqa: E402,F401
import slots                                          # noqa: E402
from laravel_client import DataError, LaravelClient  # noqa: E402

import json                                           # noqa: E402

log = logging.getLogger("chatbot")
TOKEN_RE = re.compile(r"^[A-Za-z0-9|_\-]{10,200}$")
MAX_MSG = 300

PESAN_ERROR = {
    "auth": "Sesi Anda sudah berakhir. Silakan login ulang ya, lalu coba lagi.",
    "forbidden": "Maaf, data ini hanya bisa dilihat oleh akun yang berhak (misalnya akun pekebun).",
    "rate": "Pertanyaannya terlalu cepat nih. Tunggu sebentar, lalu coba lagi ya.",
    "invalid": "Maaf, saya belum paham maksudnya. Coba tulis dengan kalimat yang lebih sederhana ya.",
    "unavailable": "Data kebun sedang tidak tersedia. Coba lagi sebentar lagi ya.",
    "notfound": "Data yang Anda cari belum ketemu.",
}
ENDPOINT_RE = re.compile(r"^[a-z][a-z\-]{0,40}$")
# endpoint yang pemformat jawabannya tersedia di kode; pemetaan dari basis data hanya boleh memilih di antaranya
KNOWN_ENDPOINTS = {"bibit", "pertumbuhan", "jadwal", "operasional", "produk", "hama-penyakit"}


def _model_id(path):
    """16 karakter pertama SHA-256 berkas model; Laravel memakainya untuk memastikan model baru sudah termuat."""
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for blok in iter(lambda: f.read(1 << 20), b""):
            h.update(blok)
    return h.hexdigest()[:16]


def create_app(client=None, model=None, config=None):
    cfg = {"LARAVEL_URL": os.environ.get("LARAVEL_URL", "http://127.0.0.1:8000"),
           "ALLOWED_ORIGIN": os.environ.get("CHATBOT_ALLOWED_ORIGIN", ""),
           "RATE_PER_MIN": int(os.environ.get("CHATBOT_RATE_PER_MIN", "20")),
           "LOG_TEXT": os.environ.get("CHATBOT_LOG_TEXT", "0") == "1",
           "DEBUG_INFO": os.environ.get("CHATBOT_DEBUG", "0") == "1",
           "TIMEOUT": float(os.environ.get("LARAVEL_TIMEOUT", "5")),
           "CACHE_TTL": float(os.environ.get("CHATBOT_CACHE_TTL", "60"))}
    cfg.update(config or {})
    app = Flask(__name__, static_folder=None)
    app.config["MAX_CONTENT_LENGTH"] = 4096
    model_path = MODEL_DIR / "chatbot_model.joblib"
    inject = model is not None                        # model disuntik (pengujian): tanpa muat ulang otomatis
    model = model or joblib.load(model_path)
    loaded = {"mtime": model_path.stat().st_mtime_ns if not inject else 0, "id": _model_id(model_path) if not inject else "uji",
              "hash": (hashlib.sha256(model_path.read_bytes()).hexdigest() if not inject else "uji"),
              "checked": 0.0}
    # Kunci model: pemuatan ulang dan prediksi tidak boleh bersilangan,
    # agar identitas hash yang dilaporkan selalu model yang memprediksi.
    model_lock = threading.Lock()
    client = client or LaravelClient(cfg["LARAVEL_URL"], timeout=cfg["TIMEOUT"])
    knowledge = json.loads((HERE / "knowledge_id.json").read_text(encoding="utf-8"))
    stopwords = frozenset(model.pipe.named_steps["prep"].stopwords_)
    hits = defaultdict(deque)                         # kunci = hash token -> waktu permintaan

    def rate_limited(key):
        now, q = time.monotonic(), hits[key]
        while q and now - q[0] > 60:
            q.popleft()
        if len(q) >= cfg["RATE_PER_MIN"]:
            return True
        q.append(now)
        if len(hits) > 5000:                          # cegah memori membengkak
            for k in [k for k, v in hits.items() if not v or now - v[-1] > 60]:
                hits.pop(k, None)
        return False

    def text_of(key):
        """Teks cadangan (knowledge_id.json): dipakai bila knowledge base di basis data belum diisi atau tidak terjangkau."""
        return "\n".join(knowledge[key])

    # --- knowledge base & pemetaan dari basis data AgriSmart (cache singkat) ---
    # Cache diikat pada sidik token pemanggil + hash model yang termuat:
    # konteks pekebun asli, akun uji admin, dan kandidat yang berganti
    # tidak pernah saling mewarisi cache. Token tanpa hak (mis. admin)
    # tidak dapat menumpang cache hangat milik pekebun untuk melewati
    # pemeriksaan role endpoint mapping/knowledge. Cache murni per
    # proses: Flask produksi (5001) dan kandidat (5002) terpisah total.
    kb_cache, map_cache = {}, {}
    cache_lock = threading.Lock()

    def _kunci_cache(token):
        sidik_token = hashlib.sha256(str(token).encode()).hexdigest()[:16]
        return (sidik_token, str(loaded.get("hash")))

    def _bersihkan_cache():
        with cache_lock:
            kb_cache.clear()
            map_cache.clear()

    def kb_text(intent, token):
        kunci = (_kunci_cache(token), intent)
        now = time.monotonic()
        with cache_lock:
            c = kb_cache.get(kunci)
        if c and c[0] > now:
            return c[1]
        try:
            text = client.get(f"knowledge/{intent}", token).get("jawaban")
        except DataError as e:
            if e.kind == "notfound":
                text = None
            elif e.kind == "unavailable":
                return text_of(intent) if intent in knowledge else None      # jangan di-cache
            else:
                raise
        text = text if isinstance(text, str) and text.strip() else None
        with cache_lock:
            if len(kb_cache) > 500:      # cegah memori membengkak token sementara
                for k in [k for k, v in kb_cache.items() if v[0] <= now]:
                    kb_cache.pop(k, None)
            kb_cache[kunci] = (now + cfg["CACHE_TTL"], text)
        return text

    def mapping(token):
        kunci = _kunci_cache(token)
        now = time.monotonic()
        with cache_lock:
            c = map_cache.get(kunci)
        if c and c[0] > now:
            return c[1]
        try:
            rows = client.get("mapping", token).get("mapping", [])
        except DataError as e:
            if e.kind in ("unavailable", "notfound"):
                return c[1] if c else {}   # cache lama hanya milik konteks token yang sama
            raise
        data = {}
        for r in rows if isinstance(rows, list) else []:
            ep = str(r.get("endpoint", "")).rsplit("/api/chatbot/", 1)[-1]
            if isinstance(r.get("intent"), str) and ENDPOINT_RE.match(ep) and ep in KNOWN_ENDPOINTS:
                data[r["intent"]] = ep
        with cache_lock:
            if len(map_cache) > 500:
                for k in [k for k, v in map_cache.items() if v[0] <= now]:
                    map_cache.pop(k, None)
            map_cache[kunci] = (now + cfg["CACHE_TTL"], data)
        return data

    # intent -> (endpoint bawaan, fungsi slot, pemformat); endpoint dapat dipetakan ulang lewat tabel intent_api_mapping
    ROUTES = {
        "stok_bibit": ("bibit", slots.bibit_slots, answers.bibit),
        "status_pertumbuhan": ("pertumbuhan", slots.pertumbuhan_slots, answers.pertumbuhan),
        "jadwal": ("jadwal", slots.jadwal_slots, answers.jadwal),
        "operasional": ("operasional", slots.operasional_slots, answers.operasional),
        "harga_produk": ("produk", lambda t: slots.produk_slots(t, stopwords), lambda d: answers.produk(d, "harga")),
        "stok_produk": ("produk", lambda t: slots.produk_slots(t, stopwords), lambda d: answers.produk(d, "stok")),
    }
    NO_DATA = "Maaf, informasi untuk topik ini belum tersedia di sistem."
    PESAN_TULIS = "Maaf, saya hanya bisa menampilkan informasi, jadi tidak dapat mengubah, menambah, atau menghapus data. Untuk mengubah data, silakan lewat menu di portal ya."

    def answer(intent, text, token, teks_koreksi=None):
        ep = mapping(token).get(intent)
        if intent in ROUTES:
            default_ep, slot_fn, fmt = ROUTES[intent]
            endpoint = ep if ep in {r[0] for r in ROUTES.values()} else default_ep
            params = slot_fn(text)
            if teks_koreksi and teks_koreksi != text.lower():          # kata kunci salah ketik ("siap tnam") tetap terbaca
                for k, v in slot_fn(teks_koreksi).items():
                    params.setdefault(k, v)
            try:
                d = client.get(endpoint, token, params)
            except DataError as e:
                if e.kind == "forbidden" and params.pop("milik_saya", None):      # bukan pekebun: tampilkan semua produk
                    d = client.get(endpoint, token, params)
                else:
                    raise
            if endpoint == "produk" and not d.get("produk") and " " in params.get("q", ""):
                params["q"] = max(params["q"].split(), key=len)                    # coba satu kata terpanjang
                d = client.get(endpoint, token, params)
            return fmt(d), "data"
        if ep == "hama-penyakit":                      # modul hama & penyakit: tanya API dulu, belum siap -> pesan modul
            d = client.get("hama-penyakit", token)
            if not d.get("tersedia"):                  # informasi umum dari knowledge base (bila ada) + catatan modul belum siap
                kb = kb_text(intent, token) or (text_of(intent) if intent in knowledge else None)
                info = kb_bagian.pilih(kb, text) if kb else None
                pesan_modul = d.get("pesan")
                return "\n\n".join(x for x in (info, pesan_modul) if x) or NO_DATA, "data"
        kb = kb_text(intent, token) or (text_of(intent) if intent in knowledge else None)   # basis data, lalu teks cadangan
        return (kb_bagian.pilih(kb, text), "pengetahuan") if kb else (NO_DATA, "pengetahuan")

    def reply(body, status=200):
        r = jsonify(body)
        r.status_code = status
        return r

    @app.before_request
    def muat_ulang_bila_model_berubah():
        """Pelatihan dari panel admin menimpa berkas model secara atomik; setiap worker memeriksa mtime-nya (maks. tiap 5 detik)
        dan memuat model baru tanpa restart. Bila gagal dimuat, model lama tetap dipakai."""
        nonlocal model, stopwords
        if inject:
            return
        now = time.monotonic()
        if now - loaded["checked"] < 5:
            return
        loaded["checked"] = now
        if not model_lock.acquire(blocking=False):
            return  # prediksi sedang berjalan; periksa lagi permintaan berikutnya
        try:
            mt = model_path.stat().st_mtime_ns
            if mt == loaded["mtime"]:
                return
            baru = joblib.load(model_path)
            sw = frozenset(baru.pipe.named_steps["prep"].stopwords_)
            model, stopwords = baru, sw
            loaded.update(mtime=mt, id=_model_id(model_path),
                          hash=hashlib.sha256(model_path.read_bytes()).hexdigest())
            _bersihkan_cache()   # kandidat/model berganti: cache konteks lama dibuang
            log.info("model dimuat ulang (%s)", loaded["id"])
        except Exception:                                      # berkas setengah jalan/rusak: coba lagi nanti, jangan ganggu pengguna
            loaded["mtime"] = locals().get("mt", loaded["mtime"])     # jangan ulangi (dan ramaikan log) sampai berkas berubah lagi
            log.exception("gagal memuat ulang model; model lama tetap dipakai")
        finally:
            model_lock.release()

    @app.after_request
    def headers(resp):
        resp.headers["X-Content-Type-Options"] = "nosniff"
        resp.headers["Referrer-Policy"] = "no-referrer"
        if request.path == "/chat":
            resp.headers["Cache-Control"] = "no-store"
        origin = request.headers.get("Origin", "")
        if cfg["ALLOWED_ORIGIN"] and origin == cfg["ALLOWED_ORIGIN"]:
            resp.headers["Access-Control-Allow-Origin"] = origin
            resp.headers["Vary"] = "Origin"
            resp.headers["Access-Control-Allow-Headers"] = "Authorization, Content-Type"
            resp.headers["Access-Control-Allow-Methods"] = "POST, OPTIONS"
        # Respons JSON tidak pernah dirender sebagai dokumen: CSP paling ketat (proposal 1.3 butir 5, 2.1.12 butir 5).
        resp.headers["Content-Security-Policy"] = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'"
        if request.path.startswith("/static/") or request.path == "/demo":
            resp.headers["Content-Security-Policy"] = "default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self' " + (cfg["ALLOWED_ORIGIN"] or "")
        return resp

    @app.get("/health")
    def health():
        return reply({"status": "ok", "varian_ood": model.method, "model": loaded["id"],
                      "hash_model": loaded.get("hash")})

    @app.get("/demo")
    def demo():
        return send_from_directory(HERE / "static", "demo.html")

    @app.get("/static/<path:name>")
    def static_files(name):
        return send_from_directory(HERE / "static", name)

    @app.route("/chat", methods=["POST", "OPTIONS"])
    def chat():
        if request.method == "OPTIONS":
            return reply({}, 204)
        t0 = time.perf_counter()
        auth = request.headers.get("Authorization", "")
        token = auth[7:].strip() if auth.lower().startswith("bearer ") else ""
        if not TOKEN_RE.match(token):
            return reply({"jawaban": PESAN_ERROR["auth"], "sumber": "error", "fallback": False}, 401)
        body = request.get_json(silent=True)
        pesan = body.get("pesan") if isinstance(body, dict) else None
        if not isinstance(pesan, str) or not pesan.strip():
            return reply({"jawaban": "Pesannya masih kosong. Silakan ketik pertanyaan Anda.", "sumber": "error", "fallback": False}, 400)
        pesan = " ".join(pesan.split())
        if len(pesan) > MAX_MSG:
            return reply({"jawaban": f"Pesannya terlalu panjang (maksimal {MAX_MSG} karakter). Coba dipersingkat ya.", "sumber": "error", "fallback": False}, 400)
        if rate_limited(hashlib.sha256(token.encode()).hexdigest()):
            return reply({"jawaban": PESAN_ERROR["rate"], "sumber": "error", "fallback": False}, 429)

        with model_lock:
            model_aktual, hash_aktual = model, loaded.get("hash")
            r = model_aktual.predict_one(pesan)
        kind = "ok"
        if slots.perintah_tulis(pesan):                      # chatbot hanya-baca: tolak perintah ubah/hapus, apa pun intent hasil klasifikasi
            r = dict(r, fallback=True)
            jawab, sumber, intent = PESAN_TULIS, "fallback", None
        elif r["fallback"]:
            jawab, sumber, intent = text_of("fallback"), "fallback", None
        else:
            intent = r["intent"]
            try:
                jawab, sumber = answer(intent, pesan, token, r.get("teks_koreksi"))
            except DataError as e:
                jawab, sumber, kind = PESAN_ERROR[e.kind], "error", e.kind
        log.info("intent=%s fallback=%s conf=%.3f sim=%.3f hasil=%s ms=%d%s", intent, r["fallback"], r["confidence"],
                 r["similarity"], kind, (time.perf_counter() - t0) * 1000, f" teks={pesan!r}" if cfg["LOG_TEXT"] else "")
        # Identitas model yang benar-benar dipakai prediksi (bukan harapan
        # pemanggil): layanan latih memverifikasinya terhadap kandidat diminta.
        out = {"jawaban": jawab, "intent": intent, "fallback": r["fallback"], "sumber": sumber,
               "confidence": r["confidence"], "hash_model": hash_aktual,
               "model": loaded["id"]}
        if cfg["DEBUG_INFO"]:
            out["debug"] = {"prapemrosesan": r["prapemrosesan"], "top": r["top"], "alasan": r["alasan"]}
        return reply(out)

    @app.errorhandler(413)
    def too_big(_):
        return reply({"jawaban": "Permintaan terlalu besar.", "sumber": "error", "fallback": False}, 413)

    @app.errorhandler(404)
    def nf(_):
        return reply({"jawaban": "Tidak ditemukan.", "sumber": "error", "fallback": False}, 404)

    @app.errorhandler(405)
    def na(_):
        return reply({"jawaban": "Metode tidak diizinkan.", "sumber": "error", "fallback": False}, 405)

    @app.errorhandler(Exception)
    def boom(e):
        log.exception("galat tak terduga")
        return reply({"jawaban": "Maaf, ada gangguan di layanan chatbot. Coba lagi sebentar lagi ya.", "sumber": "error", "fallback": False}, 500)

    return app


if __name__ == "__main__":
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(message)s")
    create_app().run(host=os.environ.get("HOST", "127.0.0.1"), port=int(os.environ.get("PORT", "5000")))
