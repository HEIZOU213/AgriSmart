"""Standar sidik dataset v1 (Tahap 3C): identik Python & Laravel."""
import hashlib
import unicodedata
_WS = " \t\n\r\x0b\x0c"
def sidik_dataset_v1(rows):
    def norm(s):
        return unicodedata.normalize("NFC", s).strip(_WS)
    pairs = sorted(((norm(i), norm(t)) for i, t in rows),
                   key=lambda p: (p[0].encode("utf-8"), p[1].encode("utf-8")))
    buf = [f"agrismart-sidik-dataset-v1\n{len(pairs)}\n".encode()]
    for i, t in pairs:
        ib, tb = i.encode("utf-8"), t.encode("utf-8")
        buf.append(str(len(ib)).encode() + b":" + ib + str(len(tb)).encode() + b":" + tb + b"\n")
    return "v1:" + hashlib.sha256(b"".join(buf)).hexdigest()
