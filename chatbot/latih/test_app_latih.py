"""Tahap 4B: test layanan latih (app.py) dengan filesystem sementara.

Tidak menyentuh model produksi/arsip nyata: semua direktori diarahkan ke
tmp, health produksi di-fake. Jalankan dari folder ini:
    LATIH_TOKEN=token-uji LATIH_HMAC_SECRET=rahasia-uji python test_app_latih.py
atau dengan pytest. Butuh dependensi layanan latih (flask, pandas,
scikit-learn, joblib, nltk, Sastrawi) seperti di venv server.
Beberapa test MEMAKU (pin) perilaku saat ini yang berisiko, ditandai
PERINGATAN; perilaku itu dilaporkan, bukan diubah di sini.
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


def _isi_model(direktori, penanda):
    direktori.mkdir(parents=True, exist_ok=True)
    for nama in BERKAS:
        (direktori / nama).write_bytes(f"{penanda}-{nama}".encode())
    return hashlib.sha256((direktori / "chatbot_model.joblib").read_bytes()).hexdigest()


def _baca(direktori):
    return {nama: (direktori / nama).read_bytes() for nama in BERKAS}


class Lingkungan:
    """Arahkan semua direktori layanan ke tmp; pulihkan setelah selesai."""

    def __enter__(self):
        self.tmp = Path(tempfile.mkdtemp(prefix="latih4b-"))
        self.asli = {k: getattr(latih, k) for k in
                     ("AKTIF_DIR", "KANDIDAT_DIR", "ARSIP_DIR", "STATUS_DIR",
                      "_health_hash", "KANDIDAT_URL")}
        latih.AKTIF_DIR = self.tmp / "aktif"
        latih.KANDIDAT_DIR = self.tmp / "kandidat"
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
        assert r.get_json()["aktivasi_status"] == "gagal-rollback"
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
        r = _post(client, "/kandidat/uji", {"pertanyaan": "halo"})
        assert r.status_code == 502
        assert _post(client, "/kandidat/uji", {}).status_code == 422


def test_metrik_kelas_berbeda():
    # Kelas yang sama: metrik lengkap.
    m = latih._metrik(["a", "b"], ["a", "b"], ["a", "b"])
    assert m["f1_macro"] == 1.0 and m["accuracy"] == 1.0
    # PERINGATAN (pin): label validasi di luar labels (kelas berbeda)
    # hilang dari confusion matrix/support; f1_macro terlihat lebih baik
    # (0.75) daripada accuracy sebenarnya (0.5).
    m = latih._metrik(["a", "b", "c", "c"], ["a", "b", "a", "a"], ["a", "b"])
    assert m["accuracy"] == 0.5
    assert m["f1_macro"] == 0.75
    assert sum(sum(b) for b in m["confusion_matrix"]["matrix"]) == 2
    assert sum(v["support"] for v in m["per_kelas"].values()) == 2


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
