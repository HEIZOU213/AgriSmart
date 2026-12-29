// Konsistensi modal Uji Chatbot: jawaban kandidat A tidak boleh tampil
// seolah berasal dari kandidat B. Script diekstrak dari Blade agar yang
// diuji adalah kode yang benar-benar disajikan panel.
// Jalankan: node --test tests/js/
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const blade = readFileSync(
  new URL('../../resources/views/admin/chatbot/latih-model.blade.php',
          import.meta.url), 'utf8');
const scripts = [...blade.matchAll(/<script nonce=[^>]*>([\s\S]*?)<\/script>/g)];
assert.ok(scripts.length >= 1, 'script modal tidak ditemukan di Blade');
const script = scripts[scripts.length - 1][1];

function elemen() {
  return {
    dataset: {}, textContent: '', value: '', disabled: false,
    classList: {
      _set: new Set(['hidden']),
      add(c) { this._set.add(c); },
      remove(c) { this._set.delete(c); },
      contains(c) { return this._set.has(c); },
    },
    addEventListener() {}, querySelector() { return null; }, focus() {},
  };
}

function jalankan({ runTerpilih = 'run-a', runHasil = 'run-a' } = {}) {
  const hasil = elemen();
  hasil.dataset.runId = runHasil;
  let hasilDihapus = false;
  hasil.remove = () => { hasilDihapus = true; };

  const pilihan = elemen();
  pilihan.value = runTerpilih;
  pilihan.selectedIndex = runTerpilih === 'run-b' ? 2 : 1;
  pilihan.options = [
    { dataset: {} },
    { dataset: { identitas: 'Model A' } },
    { dataset: { identitas: 'Model B' } },
  ];
  let pendengarChange = null;
  pilihan.addEventListener = (jenis, fn) => { if (jenis === 'change') pendengarChange = fn; };
  pilihan.dispatchEvent = () => pendengarChange && pendengarChange();

  const elemenPerId = {
    'hasil-uji': hasil,
    'uji-run-id': pilihan,
    'identitas-uji': elemen(),
    'status-uji': elemen(),
    'modal-uji-chatbot': elemen(),
  };
  elemenPerId['modal-uji-chatbot'].dataset.bukaOtomatis = '0';

  let pendengarKlik = null;
  const konteks = {
    document: {
      getElementById: (id) => elemenPerId[id] ?? null,
      addEventListener: (jenis, fn) => { if (jenis === 'click') pendengarKlik = fn; },
      querySelectorAll: () => [],
      body: elemen(),
    },
    navigator: {},
    Event: class { constructor(jenis) { this.type = jenis; } },
    setTimeout,
  };
  const fn = new Function(...Object.keys(konteks), script);
  fn(...Object.values(konteks));
  return {
    pilihan,
    hasilDihapus: () => hasilDihapus,
    gantiDropdown(run) {
      pilihan.value = run;
      pilihan.selectedIndex = run === 'run-b' ? 2 : 1;
      pendengarChange();
    },
    klikTombolKandidat(run) {
      const pembuka = {
        dataset: { bukaModal: 'modal-uji-chatbot', ujiRun: run,
                   ujiIdentitas: 'Model ' + run },
      };
      pendengarKlik({ target: { closest: (sel) =>
        sel === '[data-buka-modal]' ? pembuka : null } });
    },
  };
}

test('kandidat sama: jawaban benar dipertahankan sesudah pengujian', () => {
  const ui = jalankan({ runTerpilih: 'run-a', runHasil: 'run-a' });
  assert.equal(ui.hasilDihapus(), false);
});

test('dropdown A ke B: jawaban dan detail lama dibersihkan', () => {
  const ui = jalankan({ runTerpilih: 'run-a', runHasil: 'run-a' });
  ui.gantiDropdown('run-b');
  assert.equal(ui.hasilDihapus(), true);
});

test('modal dibuka dari tombol kandidat B: jawaban A dibersihkan', () => {
  const ui = jalankan({ runTerpilih: 'run-a', runHasil: 'run-a' });
  ui.klikTombolKandidat('run-b');
  assert.equal(ui.hasilDihapus(), true);
  assert.equal(ui.pilihan.value, 'run-b');
});

test('modal dibuka lagi dari tombol kandidat A: jawaban tetap tampil', () => {
  const ui = jalankan({ runTerpilih: 'run-a', runHasil: 'run-a' });
  ui.klikTombolKandidat('run-a');
  assert.equal(ui.hasilDihapus(), false);
});
