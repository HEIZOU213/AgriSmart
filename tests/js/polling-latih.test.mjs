// Regression v3: fetch polling yang menggantung tidak boleh menahan
// timeout keseluruhan. Script diekstrak dari Blade agar yang diuji adalah
// kode yang benar-benar disajikan panel. Jalankan: node --test tests/js/
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const blade = readFileSync(
  new URL('../../resources/views/admin/chatbot/latih-model.blade.php',
          import.meta.url), 'utf8');
const cocok = blade.match(/<script nonce=[^>]*>([\s\S]*?)<\/script>/);
assert.ok(cocok, 'script polling tidak ditemukan di Blade');
const script = cocok[1].replace(/var url = .*;/, 'var url = "/status-uji";');

function jalankan({ fetchImpl, sekarang }) {
  const elemen = {};
  const timers = [];
  let intervalFn = null;
  const konteks = {
    document: {
      getElementById: (id) => (elemen[id] ??= { textContent: '', style: {} }),
    },
    fetch: fetchImpl,
    location: { reload() { konteks.reload = true; } },
    AbortController,
    Date: { now: () => sekarang.nilai },
    setInterval: (fn) => { intervalFn = fn; return 1; },
    clearInterval: () => { konteks.intervalDibersihkan = true; },
    setTimeout: (fn, ms) => { timers.push({ fn, ms }); return timers.length; },
    clearTimeout: () => {},
    reload: false,
    intervalDibersihkan: false,
  };
  const fn = new Function(...Object.keys(konteks), script);
  fn(...Object.values(konteks));
  return { elemen, timers, konteks, tick: () => intervalFn() };
}

test('fetch menggantung: batas keseluruhan tercapai dan permintaan dibatalkan', async () => {
  const sekarang = { nilai: 1_000_000 };
  let sinyal = null;
  const fetchMenggantung = (url, opsi) => {
    sinyal = opsi.signal;
    return new Promise((_, tolak) => {
      opsi.signal.addEventListener('abort', () => {
        const e = new Error('dibatalkan'); e.name = 'AbortError'; tolak(e);
      });
    }); // tidak pernah merespons sendiri
  };
  const { elemen, timers, konteks, tick } = jalankan(
    { fetchImpl: fetchMenggantung, sekarang });
  assert.ok(sinyal, 'fetch harus menerima signal AbortController');
  assert.equal(timers.length, 1, 'batas per permintaan harus dipasang');
  assert.ok(timers[0].ms <= 15000);
  // Waktu melewati batas keseluruhan 5 menit sementara fetch menggantung:
  // poll berikutnya harus mencapai timeout (bukan tertahan guard berjalan).
  sekarang.nilai += 5 * 60 * 1000 + 1;
  tick();
  assert.equal(konteks.intervalDibersihkan, true);
  assert.match(elemen['latih-judul'].textContent, /belum pasti setelah 5 menit/);
  assert.equal(sinyal.aborted, true, 'fetch menggantung harus dibatalkan');
});

test('batas per permintaan membatalkan fetch yang menggantung', async () => {
  const sekarang = { nilai: 2_000_000 };
  let sinyal = null;
  const { timers } = jalankan({
    sekarang,
    fetchImpl: (url, opsi) => {
      sinyal = opsi.signal;
      return new Promise(() => {});
    },
  });
  timers[0].fn(); // picu timeout per permintaan
  assert.equal(sinyal.aborted, true);
});

test('polling normal memperbarui progres dan berhenti saat selesai', async () => {
  const sekarang = { nilai: 3_000_000 };
  const { elemen, konteks } = jalankan({
    sekarang,
    fetchImpl: async () => ({
      json: async () => ({ latih_status: 'berhasil', progres: 100,
        tahap: 'selesai', aktivasi_status: 'belum', selesai: true }),
    }),
  });
  await new Promise((r) => setImmediate(r));
  assert.equal(elemen['latih-progres'].textContent, '100%');
  assert.equal(konteks.intervalDibersihkan, true);
  assert.equal(konteks.reload, true);
});
