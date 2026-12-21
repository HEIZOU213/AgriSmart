"""Tahap 4B: test layanan latih (app.py) dengan filesystem sementara.

Tidak menyentuh model produksi/arsip nyata: semua direktori diarahkan ke
tmp, health produksi di-fake. Jalankan dari folder ini:
    LATIH_TOKEN=token-uji LATIH_HMAC_SECRET=rahasia-uji python test_app_latih.py
atau dengan pytest. Butuh dependensi layanan latih (flask, pandas,
scikit-learn, joblib, nltk, Sastrawi) seperti di venv server.
Perilaku berisiko temuan 4B kini diperbaiki dan dipaku sebagai regression
test: label di luar labels, verifikasi rollback, idempotensi aktivasi,
dan endpoint status model aktif untuk rekonsiliasi.
"""
import hashlib
import hmac
import json
import os
import tempfile
import time
from pathlib import Path

os.environ.setdefault("LATIH_TOKEN", "token-uji")
os.environ.setdefault("LATIH_HMAC_SECRET", "rahasia-uji")

import app as latih  # noqa: E402

TOKEN = os.environ["LATIH_TOKEN"]
SECRET = os.environ["LATIH_HMAC_SECRET"]
BERKAS = latih.BERKAS_MODEL


def _headers(body=b"", ts=None, token=TOKEN, secret=SECRET):
    ts = str(int(time.time())) if ts is None else str(ts)
    sig = hmac.new(secret.encode(), ts.encode() + b"." + body,
                   hashlib.sha256).hexdigest()
    return {"X-Latih-Token": token, "X-Latih-Timestamp": ts,
            "X-Latih-Signature": sig, "Content-Type": "application/json"}


def _post(client, path, payload):
    body = json.dumps(payload).encode()
    return client.post(path, data=body, headers=_headers(body))


def _tulis_sums(direktori):
    nama_ada = [n for n in BERKAS + ("konfig_dev2.json",)
                if (direktori / n).is_file()]
    (direktori / "SHA256SUMS.txt").write_text("".join(
        f"{hashlib.sha256((direktori / n).read_bytes()).hexdigest()}  {n}\n"
        for n in nama_ada))


def _isi_model(direktori, penanda):
    """Paket model valid lengkap: artefak + metadata hash + SHA256SUMS."""
    direktori.mkdir(parents=True, exist_ok=True)
    for nama in BERKAS:
        (direktori / nama).write_bytes(f"{penanda}-{nama}".encode())
    (direktori / "threshold.json").write_text(json.dumps(
        {"varian": "V3", "tau_p": 0.30, "tau_s": 0.15}))
    h = hashlib.sha256((direktori / "chatbot_model.joblib").read_bytes()).hexdigest()
    (direktori / "metadata.json").write_text(json.dumps({"hash_model": h}))
    _tulis_sums(direktori)
    return h


def _baca(direktori):
    return {nama: (direktori / nama).read_bytes() for nama in BERKAS}


class Lingkungan:
    """Arahkan semua direktori layanan ke tmp; pulihkan setelah selesai."""

    def __enter__(self):
        self.tmp = Path(tempfile.mkdtemp(prefix="latih4b-"))
        self.asli = {k: getattr(latih, k) for k in
                     ("AKTIF_DIR", "KANDIDAT_DIR", "KANDIDAT_AKTIF_DIR", "ARSIP_DIR", "STATUS_DIR",
                      "_health_hash", "KANDIDAT_URL")}
        latih.AKTIF_DIR = self.tmp / "aktif"
        latih.KANDIDAT_DIR = self.tmp / "kandidat"
        latih.KANDIDAT_AKTIF_DIR = self.tmp / "kandidat-aktif"
        latih.ARSIP_DIR = self.tmp / "arsip"
        latih.STATUS_DIR = self.tmp / "status"
        self.hash_lama = _isi_model(latih.AKTIF_DIR, "lama")
        self.hash_baru = _isi_model(latih.KANDIDAT_DIR / "run-uji", "baru")
        self.hash_arsip = _isi_model(latih.ARSIP_DIR, "arsip")
        latih.time.sleep = lambda *_: None  # health retry tanpa menunggu
        return self

    def __exit__(self, *exc):
        for k, v in self.asli.items():
            setattr(latih, k, v)
        latih.time.sleep = time.sleep
        import shutil
        shutil.rmtree(self.tmp, ignore_errors=True)


def test_auth_token_hmac_dan_anti_replay():
    client = latih.app.test_client()
    body = json.dumps({"sumber": "dev2-arsip"}).encode()
    assert client.post("/pulihkan", data=body).status_code == 401
    assert client.post("/pulihkan", data=body,
                       headers=_headers(body, token="salah")).status_code == 401
    assert client.post("/pulihkan", data=body,
                       headers=_headers(body, secret="salah")).status_code == 401
    kedaluwarsa = int(time.time()) - 301
    assert client.post("/pulihkan", data=body,
                       headers=_headers(body, ts=kedaluwarsa)).status_code == 401
    # Body diubah setelah ditandatangani -> tanda tangan tidak cocok.
    h = _headers(body)
    assert client.post("/pulihkan", data=b'{"sumber":"lain"}',
                       headers=h).status_code == 401
    assert client.get("/status/run-uji").status_code == 401


def test_latih_wajib_csv_dan_dua_latih_bersamaan_ditolak_409():
    with Lingkungan():
        client = latih.app.test_client()
        assert _post(client, "/latih", {}).status_code == 422
        assert latih._lock.acquire(blocking=False)
        try:
            r = _post(client, "/latih", {"dataset_latih_csv": "a", "ood_latih_csv": "b"})
            assert r.status_code == 409, r.get_json()
            assert _post(client, "/aktifkan", {"run_id": "run-uji"}).status_code == 409
            assert _post(client, "/pulihkan", {"sumber": "dev2-arsip"}).status_code == 409
        finally:
            latih._lock.release()


def test_aktifkan_kandidat_tidak_ada_dan_path_traversal_404():
    with Lingkungan() as env:
        client = latih.app.test_client()
        assert _post(client, "/aktifkan", {"run_id": "tidak-ada"}).status_code == 404
        assert _post(client, "/aktifkan", {"run_id": "../arsip"}).status_code == 404
        assert _post(client, "/pulihkan", {"sumber": "../arsip"}).status_code == 422
        assert _baca(latih.AKTIF_DIR)["chatbot_model.joblib"].startswith(b"lama-")
        assert env.hash_lama != env.hash_baru


def test_aktifkan_sukses_health_hash_cocok_dan_cadangan_lama():
    with Lingkungan() as env:
        latih._health_hash = lambda url: env.hash_baru[:16]
        client = latih.app.test_client()
        r = _post(client, "/aktifkan", {"run_id": "run-uji"})
        assert r.status_code == 200, r.get_json()
        assert r.get_json()["hash_model"] == env.hash_baru
        assert r.get_json()["aktivasi_status"] == "diaktifkan"
        assert _baca(latih.AKTIF_DIR)["chatbot_model.joblib"].startswith(b"baru-")
        cadangan = Path(r.get_json()["cadangan"])
        assert _baca(cadangan)["chatbot_model.joblib"].startswith(b"lama-")
        # Arsip permanen tidak ditulis.
        assert _baca(latih.ARSIP_DIR)["chatbot_model.joblib"].startswith(b"arsip-")


def test_aktifkan_health_gagal_rollback_ke_model_lama():
    with Lingkungan() as env:
        def health_mati(url):
            raise ConnectionError("produksi tidak terjangkau")
        latih._health_hash = health_mati
        client = latih.app.test_client()
        r = _post(client, "/aktifkan", {"run_id": "run-uji"})
        assert r.status_code == 500
        # Berkas lama kembali, tetapi health mati -> rollback BELUM
        # terverifikasi; tidak diklaim gagal-rollback.
        assert r.get_json()["aktivasi_status"] == "rollback-tidak-terverifikasi"
        assert _baca(latih.AKTIF_DIR)["chatbot_model.joblib"].startswith(b"lama-")
        assert _baca(latih.ARSIP_DIR)["chatbot_model.joblib"].startswith(b"arsip-")
        assert env.hash_lama


def test_aktifkan_hash_mismatch_rollback_ke_model_lama():
    with Lingkungan() as env:
        # Health hidup tetapi masih memuat hash model lama (mismatch).
        latih._health_hash = lambda url: env.hash_lama[:16]
        client = latih.app.test_client()
        r = _post(client, "/aktifkan", {"run_id": "run-uji"})
        assert r.status_code == 500
        assert r.get_json()["aktivasi_status"] == "gagal-rollback"
        assert "hash" in r.get_json()["error"]
        for nama, isi in _baca(latih.AKTIF_DIR).items():
            if nama == "metadata.json":
                assert json.loads(isi)["hash_model"] == env.hash_lama
            elif nama == "threshold.json":
                assert json.loads(isi)["varian"] == "V3"
            else:
                assert isi.startswith(b"lama-"), nama


def test_pulihkan_dev2_arsip_sukses_arsip_tidak_berubah():
    with Lingkungan() as env:
        latih._health_hash = lambda url: env.hash_arsip[:16]
        client = latih.app.test_client()
        r = _post(client, "/pulihkan", {"sumber": "dev2-arsip"})
        assert r.status_code == 200, r.get_json()
        assert r.get_json()["hash_model"] == env.hash_arsip
        assert _baca(latih.AKTIF_DIR)["chatbot_model.joblib"].startswith(b"arsip-")
        assert _baca(latih.ARSIP_DIR)["chatbot_model.joblib"].startswith(b"arsip-")
        cadangan = Path(r.get_json()["cadangan"])
        assert _baca(cadangan)["chatbot_model.joblib"].startswith(b"lama-")


def test_penjaga_direktori_aktif_tidak_boleh_arsip():
    with Lingkungan():
        latih.AKTIF_DIR = latih.ARSIP_DIR
        try:
            latih._pasang_model(latih.KANDIDAT_DIR / "run-uji")
            raise AssertionError("harusnya menolak direktori arsip")
        except RuntimeError as e:
            assert "arsip" in str(e)
        assert _baca(latih.ARSIP_DIR)["chatbot_model.joblib"].startswith(b"arsip-")


def test_uji_kandidat_tidak_terjangkau_502():
    with Lingkungan():
        latih.KANDIDAT_URL = "http://127.0.0.1:9"  # port tertutup
        client = latih.app.test_client()
        r = _post(client, "/kandidat/uji",
                  {"run_id": "run-uji", "pertanyaan": "halo",
                   "token_pengguna": "x" * 20})
        assert r.status_code == 502
        assert _post(client, "/kandidat/uji", {}).status_code == 422


def test_metrik_kelas_berbeda():
    # Kelas yang sama: metrik lengkap.
    m = latih._metrik(["a", "b"], ["a", "b"], ["a", "b"])
    assert m["f1_macro"] == 1.0 and m["accuracy"] == 1.0
    assert m["label_di_luar_labels"] == []
    # Regression 4B: label validasi di luar labels tidak hilang diam-diam;
    # masuk confusion matrix/support/macro dan dilaporkan eksplisit.
    m = latih._metrik(["a", "b", "c", "c"], ["a", "b", "a", "a"], ["a", "b"])
    assert m["accuracy"] == 0.5
    assert m["label_di_luar_labels"] == ["c"]
    assert m["n_label_di_luar_labels"] == 2
    assert m["confusion_matrix"]["labels"] == ["a", "b", "c"]
    assert sum(sum(b) for b in m["confusion_matrix"]["matrix"]) == 4
    assert sum(v["support"] for v in m["per_kelas"].values()) == 4
    assert abs(m["f1_macro"] - 0.5) < 1e-9  # (0.5 + 1.0 + 0.0) / 3


def test_aktifkan_idempoten_dan_model_aktif():
    with Lingkungan() as env:
        latih._health_hash = lambda url: env.hash_baru[:16]
        client = latih.app.test_client()
        payload = {"run_id": "run-uji", "idempotency_key": "kunci-uji-1"}
        r1 = _post(client, "/aktifkan", payload)
        assert r1.status_code == 200, r1.get_json()
        cadangan1 = r1.get_json()["cadangan"]
        # Kunci sama: hasil tercatat, tidak memasang ulang (cadangan sama).
        r2 = _post(client, "/aktifkan", payload)
        assert r2.status_code == 200, r2.get_json()
        assert r2.get_json().get("idempoten") is True
        assert r2.get_json()["cadangan"] == cadangan1
        assert r2.get_json()["hash_model"] == env.hash_baru
        # Kunci tidak valid ditolak.
        r3 = _post(client, "/aktifkan",
                   {"run_id": "run-uji", "idempotency_key": "kunci jahat!"})
        assert r3.status_code == 422
        # Status aktual untuk rekonsiliasi panel.
        r4 = client.get("/model-aktif", headers=_headers())
        assert r4.status_code == 200, r4.get_json()
        assert r4.get_json()["hash_model_aktif"] == env.hash_baru
        assert r4.get_json()["health_cocok"] is True
        assert client.get("/model-aktif").status_code == 401


if __name__ == "__main__":
    gagal = 0
    for nama, fn in sorted(globals().items()):
        if nama.startswith("test_") and callable(fn):
            try:
                fn()
                print(f"PASS {nama}")
            except Exception as e:  # noqa: BLE001
                gagal += 1
                print(f"FAIL {nama}: {type(e).__name__}: {e}")
    print("semua lulus" if not gagal else f"{gagal} gagal")
    raise SystemExit(1 if gagal else 0)


def test_uji_kandidat_wajib_run_id_dan_token():
    with Lingkungan():
        client = latih.app.test_client()
        assert _post(client, "/kandidat/uji",
                     {"pertanyaan": "halo", "token_pengguna": "x" * 20}).status_code == 422
        assert _post(client, "/kandidat/uji",
                     {"run_id": "run-uji", "pertanyaan": "halo"}).status_code == 422
        assert _post(client, "/kandidat/uji",
                     {"run_id": "tidak-ada", "pertanyaan": "halo",
                      "token_pengguna": "x" * 20}).status_code == 404


def test_uji_kandidat_hash_tidak_cocok_dibatalkan():
    with Lingkungan() as env:
        latih.KANDIDAT_AKTIF_DIR = env.tmp / "kandidat-aktif"
        client = latih.app.test_client()
        r = _post(client, "/kandidat/uji",
                  {"run_id": "run-uji", "hash_harapan": "0" * 64,
                   "pertanyaan": "halo", "token_pengguna": "x" * 20})
        assert r.status_code == 409
        # Pertanyaan tidak diproses: direktori aktif kandidat tidak terisi.
        assert not (latih.KANDIDAT_AKTIF_DIR / "chatbot_model.joblib").exists()


def test_kelompok_wajib_tanpa_fallback_per_baris():
    # _latih menolak dataset in-domain tanpa kolom kelompok / kelompok kosong.
    import threading as _t
    for csv_latih in (
            "teks_pertanyaan,intent\na satu,a\na dua,a\nb satu,b\nb dua,b\n",
            "teks_pertanyaan,intent,kelompok\na satu,a,\na dua,a,K1\nb satu,b,K2\nb dua,b,K2\n"):
        run = {"run_id": "run-kelompok", "status": "antre", "progres": 0}
        latih._lock.acquire()
        latih._latih(run, csv_latih,
                     "teks_pertanyaan,intent,kelompok\nacak,out_of_domain,O1\n",
                     None)
        assert run["status"] == "gagal", run
        assert "kelompok" in run["pesan"]


def test_integrasi_flask_kandidat_nyata():
    """Integration test implementasi Flask service sebenarnya (bukan fake HTTP).

    Server Flask kandidat sungguhan dijalankan di port lokal acak dengan
    model ChatbotModel kecil hasil fit pipeline Dev2; layanan latih memilih
    kandidat by run_id, memverifikasi hash health, lalu meneruskan kontrak
    {"pesan": ...} + Authorization Bearer. Token uji lokal, bukan produksi.
    """
    import sys
    import threading
    from werkzeug.serving import make_server
    import joblib as _joblib
    from ood import ChatbotModel, build_pipeline, reference_matrix

    service_dir = Path(__file__).resolve().parent.parent / "service"
    sys.path.insert(0, str(service_dir))
    with Lingkungan() as env:
        aktif_kandidat = env.tmp / "kandidat-aktif"
        aktif_kandidat.mkdir(parents=True)
        latih.KANDIDAT_AKTIF_DIR = aktif_kandidat
        latih.KANDIDAT_TUNGGU = 20
        # Model kandidat nyata (kecil) di direktori run terpilih.
        X = ["jadwal pemupukan durian", "kapan jadwal panen",
             "harga durian musang king", "berapa harga bibit",
             "pertanyaan acak luar topik", "siapa presiden"]
        y = ["jadwal", "jadwal", "harga_produk", "harga_produk",
             "out_of_domain", "out_of_domain"]
        pipe = build_pipeline(stopwords_source="file").fit(X, y)
        model = ChatbotModel(pipe, "V3", 0.30, 0.15,
                             reference_matrix(pipe, X[:4]),
                             ["harga_produk", "jadwal"])
        run_dir = latih.KANDIDAT_DIR / "run-pilih"
        run_dir.mkdir(parents=True)
        _joblib.dump(model, run_dir / "chatbot_model.joblib", compress=3)
        (run_dir / "threshold.json").write_text(json.dumps(
            {"varian": "V3", "tau_p": 0.30, "tau_s": 0.15}))
        h = hashlib.sha256((run_dir / "chatbot_model.joblib").read_bytes()).hexdigest()
        (run_dir / "metadata.json").write_text(json.dumps(
            {"run_id": "run-pilih", "hash_model": h}))
        _tulis_sums(run_dir)
        # Direktori aktif awal berisi model nyata lain agar terbukti
        # pemilihan benar-benar mengganti yang dimuat Flask.
        pipe_lama = build_pipeline(stopwords_source="file").fit(
            ["harga bibit durian", "jadwal siram kebun",
             "topik acak lain", "berita hari ini"],
            ["harga_produk", "jadwal", "out_of_domain", "out_of_domain"])
        model_lama = ChatbotModel(pipe_lama, "V3", 0.30, 0.15,
                                  reference_matrix(pipe_lama, X[:2]),
                                  ["harga_produk", "jadwal"])
        _joblib.dump(model_lama, aktif_kandidat / "chatbot_model.joblib",
                     compress=3)
        (aktif_kandidat / "threshold.json").write_text(json.dumps(
            {"varian": "V3", "tau_p": 0.30, "tau_s": 0.15}))
        (aktif_kandidat / "metadata.json").write_text(json.dumps(
            {"hash_model": hashlib.sha256(
                (aktif_kandidat / "chatbot_model.joblib").read_bytes()).hexdigest()}))
        _tulis_sums(aktif_kandidat)
        os.environ["CHATBOT_MODEL_DIR"] = str(aktif_kandidat)
        import importlib
        import app as _latih_app  # noqa: F401  (pastikan modul latih tetap)
        service = importlib.import_module("service_app_uji") \
            if False else None
        # Muat service/app.py sebagai modul terpisah dari latih/app.py.
        import importlib.util
        spec = importlib.util.spec_from_file_location(
            "chatbot_service_app", service_dir / "app.py")
        service = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(service)

        class KlienStub:
            def get(self, ep, token, params=None):
                assert token == "token-pengguna-uji"
                return {"mapping": [], "jawaban": None}
        flask_app = service.create_app(client=KlienStub())
        server = make_server("127.0.0.1", 0, flask_app, threaded=True)
        port = server.server_address[1]
        t = threading.Thread(target=server.serve_forever, daemon=True)
        t.start()
        try:
            latih.KANDIDAT_URL = f"http://127.0.0.1:{port}"
            client = latih.app.test_client()
            r = _post(client, "/kandidat/uji",
                      {"run_id": "run-pilih", "hash_harapan": h,
                       "pertanyaan": "jadwal pemupukan durian",
                       "token_pengguna": "token-pengguna-uji"})
            assert r.status_code == 200, r.get_json()
            hasil = r.get_json()
            assert hasil["run_id"] == "run-pilih"
            assert hasil["hash_model"] == h
            assert "jawaban" in hasil and "confidence" in hasil
            # Tanpa token pengguna yang sah Flask menolak (401 diteruskan).
            r2 = _post(client, "/kandidat/uji",
                       {"run_id": "run-pilih", "hash_harapan": h,
                        "pertanyaan": "jadwal pemupukan durian",
                        "token_pengguna": "x"})
            assert r2.status_code == 401
        finally:
            server.shutdown()


def _server_kandidat_palsu(aktif_dir, jeda=0.3, hash_paksa=None):
    """Flask kandidat palsu: health/chat melaporkan hash berkas aktif saat itu."""
    import threading as _t
    from flask import Flask as _F, jsonify as _j
    from werkzeug.serving import make_server
    palsu = _F("kandidat-palsu")

    def _h():
        return hash_paksa or hashlib.sha256(
            (aktif_dir / "chatbot_model.joblib").read_bytes()).hexdigest()

    @palsu.get("/health")
    def _health():
        return _j(status="ok", hash_model=_h(), model=_h()[:16])

    @palsu.post("/chat")
    def _chat():
        time.sleep(jeda)  # beri kesempatan permintaan lain menyela
        h = _h()
        return _j(jawaban=f"dijawab-{h[:8]}", intent="jadwal",
                  confidence=0.99, sumber="pengetahuan", hash_model=h)

    server = make_server("127.0.0.1", 0, palsu, threaded=True)
    _t.Thread(target=server.serve_forever, daemon=True).start()
    return server


def test_uji_kandidat_bersamaan_tidak_salah_label():
    """Regression v3: dua kandidat berbeda diuji bersamaan; hasil tiap
    permintaan harus berlabel hash kandidat yang benar-benar menjawab."""
    import threading as _t
    import urllib.request as _u
    with Lingkungan() as env:
        aktif = env.tmp / "kandidat-aktif"
        aktif.mkdir(parents=True)
        latih.KANDIDAT_AKTIF_DIR = aktif
        latih.KANDIDAT_TUNGGU = 20
        hash_b = _isi_model(latih.KANDIDAT_DIR / "run-lain", "lain")
        for d in (latih.KANDIDAT_DIR / "run-uji",
                  latih.KANDIDAT_DIR / "run-lain"):
            (d / "threshold.json").write_text(json.dumps(
                {"varian": "V3", "tau_p": 0.30, "tau_s": 0.15}))
        server = _server_kandidat_palsu(aktif)
        latih_server = None
        try:
            latih.KANDIDAT_URL = f"http://127.0.0.1:{server.server_address[1]}"
            from werkzeug.serving import make_server
            latih_server = make_server("127.0.0.1", 0, latih.app,
                                       threaded=True)
            _t.Thread(target=latih_server.serve_forever,
                      daemon=True).start()
            url = f"http://127.0.0.1:{latih_server.server_address[1]}"
            hasil = {}

            def minta(run_id, hash_harapan):
                body = json.dumps(
                    {"run_id": run_id, "hash_harapan": hash_harapan,
                     "pertanyaan": "jadwal pemupukan",
                     "token_pengguna": "x" * 20}).encode()
                req = _u.Request(url + "/kandidat/uji", data=body,
                                 headers=_headers(body))
                try:
                    with _u.urlopen(req, timeout=30) as r:
                        hasil[run_id] = (r.status, json.loads(r.read()))
                except Exception as e:  # noqa: BLE001
                    hasil[run_id] = (getattr(e, "code", 0),
                                     json.loads(e.read()))

            utas = [_t.Thread(target=minta, args=("run-uji", env.hash_baru)),
                    _t.Thread(target=minta, args=("run-lain", hash_b))]
            for t in utas:
                t.start()
            for t in utas:
                t.join(60)
            for run_id, h in (("run-uji", env.hash_baru),
                              ("run-lain", hash_b)):
                status, j = hasil[run_id]
                assert status == 200, (run_id, j)
                assert j["hash_model"] == h, (run_id, j)
                assert j["hash_diminta"] == h
                assert j["jawaban"] == f"dijawab-{h[:8]}", (run_id, j)
        finally:
            server.shutdown()
            if latih_server:
                latih_server.shutdown()


def test_uji_kandidat_identitas_aktual_tidak_cocok_dibatalkan():
    with Lingkungan() as env:
        aktif = env.tmp / "kandidat-aktif"
        aktif.mkdir(parents=True)
        latih.KANDIDAT_AKTIF_DIR = aktif
        latih.KANDIDAT_TUNGGU = 20
        # Health cocok (berkas disiapkan), tetapi /chat mengaku model lain.
        server = _server_kandidat_palsu(aktif, jeda=0, hash_paksa=None)
        try:
            latih.KANDIDAT_URL = f"http://127.0.0.1:{server.server_address[1]}"
            # Paksa identitas chat berbeda lewat health yang tetap cocok:
            # ganti berkas aktif sesudah persiapan tidak mungkin karena
            # kunci; simulasikan dengan hash_paksa pada server kedua.
            server.shutdown()
            palsu_hash = "f" * 64
            # Health harus melaporkan hash kandidat agar persiapan lolos,
            # jadi pakai server yang health-nya benar tetapi chat berbohong.
            import threading as _t
            from flask import Flask as _F, jsonify as _j
            from werkzeug.serving import make_server
            palsu = _F("kandidat-bohong")

            @palsu.get("/health")
            def _health():
                h = hashlib.sha256((aktif / "chatbot_model.joblib")
                                   .read_bytes()).hexdigest()
                return _j(status="ok", hash_model=h, model=h[:16])

            @palsu.post("/chat")
            def _chat():
                return _j(jawaban="dari model lain", intent="jadwal",
                          confidence=0.99, sumber="pengetahuan",
                          hash_model=palsu_hash)

            server = make_server("127.0.0.1", 0, palsu, threaded=True)
            _t.Thread(target=server.serve_forever, daemon=True).start()
            latih.KANDIDAT_URL = f"http://127.0.0.1:{server.server_address[1]}"
            client = latih.app.test_client()
            r = _post(client, "/kandidat/uji",
                      {"run_id": "run-uji", "hash_harapan": env.hash_baru,
                       "pertanyaan": "halo", "token_pengguna": "x" * 20})
            assert r.status_code == 502, r.get_json()
            assert r.get_json()["hash_aktual"] == palsu_hash
            assert r.get_json()["hash_diminta"] == env.hash_baru
        finally:
            server.shutdown()


def test_inisialisasi_kandidat_direktori_kosong():
    import importlib.util
    spec = importlib.util.spec_from_file_location(
        "kandidat_inisialisasi",
        Path(__file__).resolve().parent.parent / "kandidat" / "inisialisasi.py")
    ini = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(ini)
    with Lingkungan() as env:
        sumber = latih.KANDIDAT_DIR / "run-uji"
        (sumber / "threshold.json").write_text(json.dumps(
            {"varian": "V3", "tau_p": 0.30, "tau_s": 0.15}))
        (sumber / "SHA256SUMS.txt").write_text(
            "".join(f"{hashlib.sha256((sumber / n).read_bytes()).hexdigest()}"
                    f"  {n}\n" for n in BERKAS))
        tujuan = env.tmp / "kandidat-aktif-kosong"
        tujuan.mkdir(parents=True)  # kosong seperti deployment pertama
        h = ini.inisialisasi(tujuan, sumber)
        assert h == env.hash_baru
        assert ini._valid(tujuan)[0]
        # Kandidat aktif valid tidak ditimpa sumber lain.
        sumber_lain = latih.KANDIDAT_DIR / "run-lain"
        _isi_model(sumber_lain, "lain")
        (sumber_lain / "threshold.json").write_text(json.dumps(
            {"varian": "V3", "tau_p": 0.30, "tau_s": 0.15}))
        assert ini.inisialisasi(tujuan, sumber_lain) == env.hash_baru
        # Sumber rusak ditolak untuk tujuan kosong baru.
        (sumber_lain / "chatbot_model.joblib").write_bytes(b"rusak")
        try:
            ini.inisialisasi(env.tmp / "tujuan-baru", sumber_lain)
            raise AssertionError("sumber rusak harus ditolak")
        except SystemExit as e:
            assert "ditolak" in str(e)
        # Kosong tanpa sumber: gagal jelas, bukan joblib.load misterius.
        try:
            ini.inisialisasi(env.tmp / "tujuan-tanpa-sumber", "")
            raise AssertionError("tanpa sumber harus gagal")
        except SystemExit as e:
            assert "CHATBOT_KANDIDAT_AWAL_DIR" in str(e)
        # Direktori produksi ditolak sebagai tujuan.
        try:
            ini.inisialisasi(env.tmp / "models_aktif_5001", sumber)
            raise AssertionError("direktori produksi harus ditolak")
        except SystemExit as e:
            assert "produksi" in str(e)


_server_health = None


def _server_health_dari_berkas(aktif):
    """Flask mini: /health melaporkan hash berkas aktif saat ini."""
    global _server_health
    import threading as _t
    from flask import Flask as _F, jsonify as _j
    from werkzeug.serving import make_server
    app = _F("health-berkas")

    @app.get("/health")
    def _health():
        h = hashlib.sha256(
            (aktif / "chatbot_model.joblib").read_bytes()).hexdigest()
        return _j(status="ok", hash_model=h, model=h[:16])

    _server_health = make_server("127.0.0.1", 0, app, threaded=True)
    _t.Thread(target=_server_health.serve_forever, daemon=True).start()
    return f"http://127.0.0.1:{_server_health.server_address[1]}"


def _tutup_server_health():
    global _server_health
    if _server_health is not None:
        _server_health.shutdown()
        _server_health = None


def _modul_inisialisasi():
    import importlib.util
    spec = importlib.util.spec_from_file_location(
        "kandidat_inisialisasi_v4",
        Path(__file__).resolve().parent.parent / "kandidat" / "inisialisasi.py")
    ini = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(ini)
    return ini


def test_ganti_kandidat_a_ke_b_checksum_konsisten_setelah_inisialisasi_ulang():
    """Regression v3: SHA256SUMS tertinggal milik A membuat restart
    mengembalikan A. Paket harus berpindah utuh dan B tetap aktif."""
    ini = _modul_inisialisasi()
    with Lingkungan() as env:
        run_a = latih.KANDIDAT_DIR / "run-a"
        run_b = latih.KANDIDAT_DIR / "run-b"
        hash_a = _isi_model(run_a, "kandidat-a")
        hash_b = _isi_model(run_b, "kandidat-b")
        aktif = latih.KANDIDAT_AKTIF_DIR
        # Inisialisasi kandidat A dari direktori kosong.
        aktif.mkdir(parents=True)
        assert ini.inisialisasi(aktif, run_a) == hash_a
        # Pilih kandidat B lewat jalur layanan latih (health di-fake
        # melaporkan hash berkas aktif, seperti Flask sesudah reload).
        latih.KANDIDAT_URL = _server_health_dari_berkas(aktif)
        try:
            assert latih._siapkan_kandidat("run-b", hash_b) == hash_b
        finally:
            _tutup_server_health()
        ok, h, alasan = ini._valid(aktif)
        assert ok and h == hash_b, alasan
        # Jalankan ulang inisialisasi (simulasi restart): B tetap aktif,
        # tidak dikembalikan ke A, seluruh checksum valid.
        assert ini.inisialisasi(aktif, run_a) == hash_b
        ok, h, alasan = ini._valid(aktif)
        assert ok and h == hash_b, alasan
        for baris in (aktif / "SHA256SUMS.txt").read_text().splitlines():
            checksum, nama = baris.split()
            assert hashlib.sha256(
                (aktif / nama).read_bytes()).hexdigest() == checksum


def test_validasi_integritas_paket_wajib_lengkap():
    ini = _modul_inisialisasi()
    with Lingkungan() as env:
        kasus = []

        def buat(nama, ubah):
            d = env.tmp / nama
            _isi_model(d, nama)
            ubah(d)
            kasus.append((nama, d))

        buat("tanpa-sums", lambda d: (d / "SHA256SUMS.txt").unlink())
        buat("metadata-tanpa-hash", lambda d: (
            (d / "metadata.json").write_text(json.dumps({})),
            _tulis_sums(d)))
        buat("checksum-model-salah", lambda d:
             (d / "chatbot_model.joblib").write_bytes(b"berubah"))
        buat("threshold-salah", lambda d: (
            (d / "threshold.json").write_text(json.dumps(
                {"varian": "V3", "tau_p": 0.5, "tau_s": 0.15})),
            _tulis_sums(d)))
        buat("artefak-hilang", lambda d: (d / "metadata.json").unlink())
        buat("sums-kurang-entri", lambda d:
             (d / "SHA256SUMS.txt").write_text(
                 (d / "SHA256SUMS.txt").read_text().splitlines()[0] + "\n"))
        buat("metadata-hash-salah", lambda d: (
            (d / "metadata.json").write_text(
                json.dumps({"hash_model": "0" * 64})),
            _tulis_sums(d)))
        for nama, d in kasus:
            ok, _, alasan = ini._valid(d)
            assert not ok, f"{nama} harus ditolak"
            # Inisialisasi dari paket gagal verifikasi juga ditolak dan
            # tidak meninggalkan paket setengah terpasang.
            tujuan = env.tmp / f"tujuan-{nama}"
            try:
                ini.inisialisasi(tujuan, d)
                raise AssertionError(f"{nama} harus ditolak inisialisasi")
            except SystemExit as e:
                assert "ditolak" in str(e)
            assert not (tujuan / "chatbot_model.joblib").exists()
        # Layanan latih menolak kandidat tanpa checksum sebelum menyalin.
        run = latih.KANDIDAT_DIR / "run-tanpa-sums"
        _isi_model(run, "tanpa-sums")
        (run / "SHA256SUMS.txt").unlink()
        try:
            latih._siapkan_kandidat("run-tanpa-sums", None)
            raise AssertionError("kandidat tanpa SHA256SUMS harus ditolak")
        except ValueError as e:
            assert "ditolak" in str(e)
        assert not (latih.KANDIDAT_AKTIF_DIR
                    / "chatbot_model.joblib").exists()
