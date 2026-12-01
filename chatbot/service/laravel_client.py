"""Klien baca-saja ke endpoint /api/chatbot/* milik AgriSmart. Token milik pengguna diteruskan apa adanya."""
import requests


class DataError(Exception):
    """kind: auth | forbidden | notfound | rate | invalid | unavailable"""

    def __init__(self, kind, status=None):
        super().__init__(kind)
        self.kind, self.status = kind, status


class LaravelClient:
    def __init__(self, base_url, timeout=5, session=None):
        self.base = base_url.rstrip("/")
        self.timeout = timeout
        self.http = session or requests.Session()

    def get(self, path, token, params=None):
        try:
            r = self.http.get(f"{self.base}/api/chatbot/{path}", params=params or {}, timeout=self.timeout,
                              allow_redirects=False,                       # 302 ke /login = tidak berhak
                              headers={"Authorization": f"Bearer {token}", "Accept": "application/json"})
        except requests.RequestException:
            raise DataError("unavailable")
        if r.status_code in (301, 302, 303, 307, 308, 401):
            raise DataError("auth", r.status_code)
        if r.status_code == 403:
            raise DataError("forbidden", 403)
        if r.status_code == 404:
            raise DataError("notfound", 404)
        if r.status_code == 429:
            raise DataError("rate", 429)
        if r.status_code == 422:
            raise DataError("invalid", 422)
        if r.status_code != 200:
            raise DataError("unavailable", r.status_code)
        try:
            body = r.json()
        except ValueError:
            raise DataError("unavailable", r.status_code)
        if not isinstance(body, dict) or not body.get("success") or not isinstance(body.get("data"), dict):
            raise DataError("unavailable", r.status_code)
        return body["data"]
