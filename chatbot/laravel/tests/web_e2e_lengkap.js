/* Uji browser lanjutan: widget di semua halaman pekebun, riwayat percakapan (+ IDOR), panel admin chatbot (CRUD, XSS tersimpan,
 * validasi, ekspor, hak akses) dan knowledge base dinamis. Hanya untuk SALINAN uji (SQLite).
 * Prasyarat: data uji dari api_test.php; kata sandi 'rahasia123' (pekebuna/pekebunb/konsumen/admin @test.local);
 * Laravel multi-worker di :8000; Flask di :5000 dengan CHATBOT_CACHE_TTL=2 dan CHATBOT_RATE_PER_MIN besar; 'php artisan cache:clear'. */
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const APP = process.env.APP_DIR || process.cwd() + '/agri-web';
/* sisipkan data mentah langsung ke basis data (melewati middleware penyaring) untuk menguji escape saat tampil */
const tinker = code => execFileSync('php', ['artisan', 'tinker', '--execute', code], { cwd: APP, encoding: 'utf8' });
const BASE = 'http://127.0.0.1:8000';
let ok = 0, bad = 0;
const check = (n, c, d = '') => { c ? ok++ : bad++; console.log((c ? '  PASS  ' : '  FAIL  ') + n + (c ? '' : '  ' + d)); };
const sleep = ms => new Promise(r => setTimeout(r, ms));
const J = { Accept: 'application/json' };

async function login(browser, email, url = '/login') {
  const ctx = await browser.newContext({ viewport: { width: 1200, height: 900 } });
  const p = await ctx.newPage();
  await p.goto(BASE + url);
  await p.fill('input[name=email]', email);
  await p.fill('input[name=password]', 'rahasia123');
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('button[type=submit]')]);
  return { ctx, p };
}
async function ask(p, q) {
  const n = await p.locator('.cbw-log .cbw-bot').count();
  await p.fill('.cbw-input', q);
  await p.press('.cbw-input', 'Enter');
  await p.waitForFunction(k => { const b = document.querySelectorAll('.cbw-log .cbw-bot'); return b.length > k && !b[k].querySelector('.cbw-typing'); }, n, { timeout: 20000 });
  return (await p.locator('.cbw-log .cbw-bot').nth(n).textContent()).trim();
}
const csrfOf = async p => (await p.content()).match(/name="csrf-token" content="([^"]+)"/)?.[1] || (await p.content()).match(/data-csrf="([^"]+)"/)?.[1];

(async () => {
  const browser = await chromium.launch();

  console.log('== Widget di halaman pekebun, tidak di halaman lain ==');
  const A = await login(browser, 'pekebuna@test.local');
  for (const path of ['/portal', '/portal/pembibitan', '/portal/pertumbuhan', '/portal/manajemen']) {
    const r = await A.p.goto(BASE + path);
    check(`widget ada di ${path} (status ${r.status()})`, r.status() === 200 && await A.p.locator('.cbw-fab').count() === 1);
  }
  const K = await login(browser, 'konsumen@test.local');
  await K.p.goto(BASE + '/produk');
  check('widget TIDAK ada untuk konsumen (halaman marketplace)', await K.p.locator('.cbw-fab').count() === 0);
  const anonCtx = await browser.newContext(); const anonP = await anonCtx.newPage();
  await anonP.goto(BASE + '/login');
  check('widget TIDAK ada untuk tamu (halaman login)', await anonP.locator('.cbw-fab').count() === 0);
  const ADM = await login(browser, 'admin@test.local', '/master-control/masuk');
  await ADM.p.goto(BASE + '/admin/dashboard');
  check('widget TIDAK ada di dashboard admin', await ADM.p.locator('.cbw-fab').count() === 0);

  console.log('== Desain widget (tinjauan UI) ==');
  await A.p.goto(BASE + '/portal/pembibitan');
  await A.p.click('.cbw-fab');
  await A.p.waitForTimeout(500);
  check('hanya satu tombol tutup: tombol mengambang disembunyikan saat panel terbuka', !(await A.p.locator('.cbw-fab').isVisible()) && await A.p.locator('.cbw-head .cbw-ibtn[aria-label="Tutup"]').isVisible());
  const kat = await A.p.locator('.cbw-welcome .cbw-cat-h span').allTextContents();
  check('tampilan awal memuat 4 kategori pertanyaan', kat.join('|') === 'Bibit & stok|Hama & penyakit|Jadwal pemupukan|Perawatan tanaman', kat.join('|'));
  check('tiap kategori punya 2 contoh pertanyaan', await A.p.locator('.cbw-welcome .cbw-ex').count() === 8);
  check('baris saran disembunyikan selama tampilan awal (tidak dobel)', !(await A.p.locator('.cbw-chips').isVisible()));
  const warnaKirim = await A.p.locator('.cbw-send').evaluate(e => getComputedStyle(e).backgroundColor);
  check('tombol kirim kosong tampak jelas nonaktif (abu-abu, bukan pucat transparan)', warnaKirim === 'rgb(226, 232, 240)', warnaKirim);
  await A.p.fill('.cbw-input', 'stok bibit');
  const gradKirim = await A.p.locator('.cbw-send').evaluate(e => getComputedStyle(e).backgroundImage);
  check('tombol kirim aktif berwarna hijau tua (kontras tinggi)', /rgb\(21, 128, 61\)/.test(gradKirim) && /rgb\(20, 83, 45\)/.test(gradKirim), gradKirim);
  await A.p.fill('.cbw-input', '');
  await A.p.click('.cbw-ex >> nth=0');                                  // contoh pertanyaan dari tampilan awal
  await A.p.waitForFunction(() => document.querySelectorAll('.cbw-bot').length > 0 && !document.querySelector('.cbw-typing'), null, { timeout: 20000 });
  check('klik contoh pertanyaan mengirim dan menampilkan jawaban', (await A.p.locator('.cbw-bot').first().textContent()).toLowerCase().includes('bibit'));
  /* format jawaban panjang: langkah bernomor, huruf tebal, subjudul, poin; semua node teks (bukan HTML) */
  const tanam = await ask(A.p, 'cara menanam durian yang benar');
  const bTanam = A.p.locator('.cbw-log .cbw-bot').last();
  check('jawaban cara menanam tampil sebagai 7 langkah bernomor', (await bTanam.locator('.cbw-nm').count()) === 7, tanam.slice(0, 150));
  check('teks **tebal** tampil sebagai huruf tebal, tanda ** tidak terlihat', (await bTanam.locator('strong').count()) >= 2 && !tanam.includes('**'), tanam.slice(0, 150));
  const kanker = await ask(A.p, 'apa itu kanker batang');
  const bKanker = A.p.locator('.cbw-log .cbw-bot').last();
  check('jawaban panjang (kanker batang) punya 2 subjudul dan banyak poin', (await bKanker.locator('.cbw-h').count()) === 2 && (await bKanker.locator('.cbw-li').count()) >= 8, kanker.slice(0, 150));
  check('tanda ## tidak tampil mentah', !kanker.includes('##'), kanker.slice(0, 150));
  check('jawaban data memakai poin dan angka tebal (stok bibit)', await (async () => { await ask(A.p, 'berapa stok bibit musang king'); const b = A.p.locator('.cbw-log .cbw-bot').last(); return (await b.locator('strong').count()) >= 1 && (await b.locator('.cbw-li').count()) >= 1; })());
  check('setelah percakapan mulai, baris saran muncul', await A.p.locator('.cbw-chips').isVisible());
  await A.p.waitForTimeout(300);
  check('baris saran bisa digeser: panah kanan muncul', await A.p.locator('.cbw-cr.cbw-on').count() === 1);
  await A.p.click('.cbw-cr'); await A.p.waitForTimeout(700);
  check('setelah digeser, panah kiri muncul', await A.p.locator('.cbw-cl.cbw-on').count() === 1);
  await A.p.route('**/asisten/pesan', r => r.abort());
  await A.p.fill('.cbw-input', 'stok bibit'); await A.p.press('.cbw-input', 'Enter');
  await A.p.waitForSelector('.cbw-err .cbw-retry', { timeout: 10000 });
  check('galat jaringan tampil seragam (ikon + pesan + tombol Coba lagi)', await A.p.locator('.cbw-err .cbw-err-i').count() === 1 && (await A.p.locator('.cbw-err').textContent()).includes('Tidak dapat menghubungi server'));
  await A.p.unroute('**/asisten/pesan');
  await A.p.click('.cbw-retry');
  await A.p.waitForFunction(() => !document.querySelector('.cbw-typing') && !document.querySelector('.cbw-err'), null, { timeout: 20000 });
  check('tombol Coba lagi mengirim ulang dan galat hilang', (await A.p.locator('.cbw-bot').last().textContent()).includes('Stok bibit Anda'));
  await A.p.click('.cbw-head .cbw-ibtn[aria-label="Tutup"]'); await A.p.waitForTimeout(600);
  check('setelah ditutup, tombol mengambang muncul kembali', await A.p.locator('.cbw-fab').isVisible());
  await A.p.goto(BASE + '/portal/pembibitan');
  await A.p.click('.cbw-fab');

  console.log('== Intent + keyakinan per jawaban ==');
  await ask(A.p, 'berapa biaya operasional bulan ini');
  let meta = (await A.p.locator('.cbw-log .cbw-bot .cbw-meta').last().textContent()).trim();
  check('garis meta: topik + keyakinan (%)', /^Operasional\d{1,3}%\d{1,2}:\d{2}$/.test(meta), meta);
  await ask(A.p, 'siapa presiden indonesia');
  meta = (await A.p.locator('.cbw-log .cbw-bot .cbw-meta').last().textContent()).trim();
  check('di luar domain: meta "Di luar topik" + keyakinan', /^Di luar topik kebun durian\d{1,3}%\d{1,2}:\d{2}$/.test(meta), meta);

  console.log('== Riwayat percakapan ==');
  await A.p.click('.cbw-ibtn[aria-label="Riwayat percakapan"]');
  await A.p.waitForSelector('.cbw-open-btn');
  check('riwayat menampilkan daftar percakapan', await A.p.locator('.cbw-open-btn').count() >= 1);
  check('panel riwayat menutupi area chat saat dibuka', await A.p.locator('.cbw-hist.cbw-show').count() === 1);
  await A.p.click('.cbw-open-btn >> nth=0');
  await A.p.waitForSelector('.cbw-hhead .cbw-ibtn[data-act="list"]');
  await A.p.waitForSelector('.cbw-detail .cbw-msg');
  const det = await A.p.locator('.cbw-hist').textContent();
  check('detail riwayat memuat pertanyaan & jawaban sebelumnya', det.includes('berapa biaya operasional bulan ini') && det.includes('Rp 800.000'));
  check('detail riwayat memuat meta intent', det.includes('Operasional'));
  await A.p.click('.cbw-hhead .cbw-ibtn[data-act="list"]');           // detail -> daftar
  await A.p.click('.cbw-hhead .cbw-ibtn[data-act="chat"]');           // daftar -> chat
  check('tombol Kembali menampilkan chat lagi', await A.p.locator('.cbw-log').isVisible());
  const list0 = await (await A.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J })).json();
  const idA = list0.percakapan[0].id;
  const csrfA = await csrfOf(A.p);
  await A.p.click('.cbw-ibtn[aria-label="Mulai percakapan baru"]');
  await A.p.waitForFunction(() => document.querySelector('.cbw-log .cbw-welcome'));
  await ask(A.p, 'berapa stok bibit');
  const list1 = await (await A.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J })).json();
  check('"Baru" memulai percakapan baru (id berbeda, 2 percakapan)', list1.percakapan.length === list0.percakapan.length + 1 && list1.percakapan[0].id !== idA, JSON.stringify(list1));

  const B = await login(browser, 'pekebunb@test.local');
  let r = await B.ctx.request.get(BASE + '/portal/asisten/riwayat/' + idA, { headers: J });
  check('IDOR: B membuka percakapan milik A -> 403', r.status() === 403, r.status());
  check('403 tidak membocorkan isi percakapan', !(await r.text()).includes('Rp 800.000'));
  r = await B.ctx.request.get(BASE + '/portal/asisten/riwayat/99999', { headers: J });
  check('ID tidak ada -> 404', r.status() === 404, r.status());
  r = await B.ctx.request.get(BASE + '/portal/asisten/riwayat/abc', { headers: J });
  check('ID non-angka -> 404', r.status() === 404, r.status());
  r = await B.ctx.request.get(BASE + '/portal/asisten/riwayat/99999999999999999999', { headers: J });
  check('ID terlalu besar -> 404 (bukan 500)', r.status() === 404, r.status());
  r = await B.ctx.request.get(BASE + '/portal/asisten/riwayat/' + idA + "' OR 1=1", { headers: J });
  check('ID berisi SQL -> 404', r.status() === 404, r.status());
  const lb = await (await B.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J })).json();
  check('daftar riwayat B tidak memuat percakapan A', !lb.percakapan.some(x => x.id === idA) && !JSON.stringify(lb).includes('biaya operasional'));
  r = await B.ctx.request.post(BASE + '/portal/asisten/percakapan-baru', { headers: J });
  check('percakapan-baru tanpa CSRF -> 419', r.status() === 419, r.status());
  console.log('== Hapus riwayat (manual) ==');
  const csrfB = await csrfOf(B.p);
  const HB = { ...J, 'X-CSRF-TOKEN': csrfB };
  r = await B.ctx.request.delete(BASE + '/portal/asisten/riwayat/' + idA, { headers: J });
  check('hapus tanpa CSRF -> 419', r.status() === 419, r.status());
  r = await B.ctx.request.delete(BASE + '/portal/asisten/riwayat/' + idA, { headers: HB });
  check('IDOR hapus: B menghapus percakapan A -> 403', r.status() === 403, r.status());
  r = await A.ctx.request.get(BASE + '/portal/asisten/riwayat/' + idA, { headers: J });
  check('percakapan A tetap ada setelah percobaan hapus oleh B', r.status() === 200, r.status());
  r = await B.ctx.request.delete(BASE + '/portal/asisten/riwayat/99999', { headers: HB });
  check('hapus ID tidak ada -> 404', r.status() === 404, r.status());
  r = await B.ctx.request.delete(BASE + '/portal/asisten/riwayat/abc', { headers: HB });
  check('hapus ID non-angka -> 404', r.status() === 404, r.status());
  r = await B.ctx.request.delete(BASE + "/portal/asisten/riwayat/1' OR 1=1", { headers: HB });
  check('hapus ID berisi SQL -> 404', r.status() === 404, r.status());
  r = await B.ctx.request.delete(BASE + '/portal/asisten/riwayat', { headers: HB });
  check('B "hapus semua" -> 200 (hanya riwayat B)', r.status() === 200, r.status());
  const listA = await (await A.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J })).json();
  check('"hapus semua" milik B tidak menyentuh riwayat A', listA.percakapan.length === list1.percakapan.length, JSON.stringify(listA));
  await A.p.click('.cbw-ibtn[aria-label="Riwayat percakapan"]');
  await A.p.waitForSelector('.cbw-card');
  const n0 = await A.p.locator('.cbw-card').count();
  await A.p.click('.cbw-trash >> nth=0');                              // klik pertama hanya meminta konfirmasi
  await sleep(500);
  check('klik pertama tombol Hapus hanya meminta konfirmasi -> tidak ada yang terhapus', (await A.p.locator('.cbw-card').count()) === n0);
  await A.p.click('.cbw-trash >> nth=0');                              // klik kedua = konfirmasi
  await sleep(1200);
  const nSesudah = await A.p.locator('.cbw-card').count();
  check('hapus satu percakapan lewat widget (konfirmasi OK) -> daftar berkurang 1', nSesudah === n0 - 1, `${n0} -> ${nSesudah}`);
  const listA2 = await (await A.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J })).json();
  check('percakapan yang dihapus hilang dari server', listA2.percakapan.length === n0 - 1, JSON.stringify(listA2));
  if (nSesudah > 0) {
    await A.p.click('.cbw-delall'); await A.p.click('.cbw-delall');   // dua klik: minta konfirmasi lalu hapus
    await sleep(1200);
  }
  check('"Hapus semua riwayat" lewat widget -> daftar kosong', (await A.p.locator('.cbw-hist').textContent()).includes('Belum ada riwayat percakapan'));
  const listA3 = await (await A.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J })).json();
  check('riwayat A kosong di server', listA3.percakapan.length === 0, JSON.stringify(listA3));
  const dbSisa = tinker("echo \\App\\Models\\ChatbotPesan::whereNotIn('id_percakapan', \\App\\Models\\ChatbotPercakapan::pluck('id_percakapan'))->count();");
  check('pesan yatim tidak tersisa di database (cascade)', /(^|\n)0\s*$/.test(dbSisa.trim()) || dbSisa.trim().endsWith('0'), dbSisa);
  await A.p.click('.cbw-hhead .cbw-ibtn[data-act="chat"]');
  const sesudahHapus = await ask(A.p, 'berapa stok bibit');
  check('setelah riwayat dihapus, chatbot tetap bisa dipakai (percakapan baru dibuat)', sesudahHapus.includes('Stok bibit Anda'), sesudahHapus);
  r = await K.ctx.request.get(BASE + '/portal/asisten/riwayat', { headers: J, maxRedirects: 0 });
  check('konsumen tidak bisa membaca riwayat (bukan 200)', r.status() !== 200, r.status());
  r = await anonCtx.request.get(BASE + '/portal/asisten/riwayat', { headers: J, maxRedirects: 0 });
  check('tamu tidak bisa membaca riwayat (bukan 200)', r.status() !== 200, r.status());
  await B.ctx.close();

  console.log('== Panel admin chatbot: hak akses ==');
  for (const [nama, c] of [['pekebun', A], ['konsumen', K], ['tamu', { ctx: anonCtx }]]) {
    for (const path of ['/admin/chatbot', '/admin/chatbot/dataset', '/admin/chatbot/export/latih']) {
      const x = await c.ctx.request.get(BASE + path, { maxRedirects: 0 });
      check(`${nama} -> ${path} ditolak (bukan 200)`, x.status() !== 200, x.status());
    }
  }
  let x = await A.ctx.request.post(BASE + '/admin/chatbot/dataset', { form: { teks_pertanyaan: 'uji', id_intent: 1 }, maxRedirects: 0 });
  check('pekebun tidak bisa POST dataset admin', x.status() !== 200 && x.status() !== 302 || x.headers().location?.includes('login'), x.status());

  console.log('== Panel admin chatbot: dataset ==');
  const P = ADM.p;
  const sub = () => Promise.all([P.waitForNavigation({ waitUntil: 'load' }), P.click('button:has-text("Simpan")')]);
  await P.goto(BASE + '/admin/chatbot');
  check('halaman ringkasan chatbot tampil (11 intent)', (await P.content()).includes('Chatbot Asisten Virtual') && (await P.locator('tbody tr').count()) === 11);
  check('menu "Chatbot" ada di sidebar admin', await P.locator('aside a:has-text("Chatbot")').count() >= 1);
  const intentId = async nama => (await P.locator(`tr:has(td:text-is("${nama}")) a:has-text("Ubah")`).first().getAttribute('href')).match(/intent\/(\d+)/)[1];

  // intent baru: validasi
  await P.goto(BASE + '/admin/chatbot/intent/create');
  await P.evaluate(() => { document.querySelector('#nama_intent').removeAttribute('pattern'); });
  await P.fill('#nama_intent', 'Nama Salah!'); await sub();
  check('nama intent tidak valid ditolak', (await P.content()).includes('Nama intent hanya huruf kecil'));
  await P.fill('#nama_intent', 'stok_bibit'); await sub();
  check('nama intent duplikat ditolak', /sudah|taken/i.test(await P.locator('p.text-red-600').first().textContent()));
  await P.fill('#nama_intent', 'info_uji'); await P.fill('#deskripsi', '<b>x</b>'); await sub();
  check('intent baru tersimpan', (await P.content()).includes('Intent ditambahkan') && (await P.content()).includes('info_uji'));
  check('tag HTML pada deskripsi tidak menjadi elemen (disaring middleware)', await P.locator('td b').count() === 0 && !(await P.content()).includes('<b>x</b>'));
  tinker(`DB::table('chatbot_intent')->insert(['nama_intent'=>'info_db','deskripsi'=>'<b id=\\"dbb\\">tebal</b><script>window.__d=1</script>','created_at'=>now(),'updated_at'=>now()]);`);
  await P.goto(BASE + '/admin/chatbot');
  check('lapisan 2: deskripsi mentah dari DB di-escape saat tampil (tanpa elemen/eksekusi)', await P.locator('#dbb').count() === 0 && await P.evaluate(() => window.__d) === undefined && (await P.locator('td:has-text("tebal")').count()) >= 1);
  tinker(`DB::table('chatbot_intent')->where('nama_intent','info_db')->delete();`);
  const iUji = await intentId('info_uji');

  // dataset: validasi + XSS
  const tambah = async (teks, intent = iUji, extra = {}) => {
    await P.goto(BASE + '/admin/chatbot/dataset/create');
    await P.evaluate(() => { const t = document.querySelector('#teks_pertanyaan'); t.removeAttribute('minlength'); t.removeAttribute('maxlength'); });
    await P.fill('#teks_pertanyaan', teks);
    await P.selectOption('#id_intent', intent);
    if (extra.status) await P.selectOption('#status_validasi', extra.status);
    await sub();
    return P.content();
  };
  let h = await tambah('=cmd|calc');
  check('teks diawali "=" ditolak', h.includes('tidak boleh diawali'));
  h = await tambah('@SUM(A1)'); check('teks diawali "@" ditolak', h.includes('tidak boleh diawali'));
  h = await tambah('ab'); check('teks terlalu pendek ditolak', /minimal|at least|3/i.test(h) && !h.includes('Pertanyaan ditambahkan'));
  h = await tambah('x'.repeat(301)); check('teks > 300 karakter ditolak', !h.includes('Pertanyaan ditambahkan'));
  h = await tambah('!!!???'); check('teks tanpa huruf/angka ditolak', h.includes('huruf atau angka'));
  h = await tambah('apa itu cuaca besok hari');
  check('pertanyaan valid tersimpan', h.includes('Pertanyaan ditambahkan'));
  h = await tambah('Apa Itu   Cuaca, Besok Hari!'); check('duplikat (beda huruf besar/spasi/tanda baca) ditolak', h.includes('sudah ada'));
  const xss = '<script>window.__xss=1</script><img src=x onerror="window.__xss=2">';
  h = await tambah(xss, iUji);
  check('payload XSS pada dataset tidak merusak penyimpanan', h.includes('Pertanyaan ditambahkan'));
  await P.goto(BASE + '/admin/chatbot/dataset?q=xss');
  check('XSS lewat formulir: tag dibuang, tidak dieksekusi', await P.evaluate(() => window.__xss) === undefined && await P.locator('table img, table script').count() === 0 && !(await P.locator('tbody').innerHTML()).includes('<script'));
  tinker(`DB::table('chatbot_dataset_pertanyaan')->insert(['id_intent'=>${iUji},'teks_pertanyaan'=>'<img src=x onerror="window.__xss=3"> mentah-db','teks_hash'=>hash('sha256','mentahdb'),'sumber_modul'=>'umum','status_validasi'=>'belum','created_at'=>now(),'updated_at'=>now()]);`);
  await P.goto(BASE + '/admin/chatbot/dataset?q=mentah-db');
  check('lapisan 2: teks mentah dari DB tampil sebagai teks, tidak dieksekusi', await P.evaluate(() => window.__xss) === undefined && await P.locator('tbody img').count() === 0 && (await P.locator('tbody').textContent()).includes('<img src=x'));
  await P.goto(BASE + '/admin/chatbot/dataset?intent=' + iUji);
  check('filter intent bekerja (3 baris)', await P.locator('tbody tr').count() === 3, await P.locator('tbody tr').count());
  await P.goto(BASE + "/admin/chatbot/dataset?q=%25' OR 1=1 --");
  check('pencarian berisi SQL/wildcard aman (tanpa galat)', (await P.content()).includes('Dataset Pertanyaan Chatbot') && await P.locator('tbody tr').count() <= 1);
  r = await ADM.ctx.request.get(BASE + '/admin/chatbot/dataset?intent=abc', { headers: J });
  check('filter intent tidak valid -> 422', r.status() === 422, r.status());
  // ubah + hapus
  await P.goto(BASE + '/admin/chatbot/dataset?q=cuaca');
  await P.click('tbody a:has-text("Ubah")');
  await P.fill('#teks_pertanyaan', 'bagaimana cuaca besok'); await P.selectOption('#status_validasi', 'tervalidasi'); await sub();
  check('ubah pertanyaan + status tervalidasi', (await P.content()).includes('Pertanyaan diperbarui'));
  await P.goto(BASE + '/admin/chatbot/dataset?q=cuaca');
  check('perubahan terlihat di daftar', (await P.locator('tbody').textContent()).includes('tervalidasi'));
  const tokenAdm = await csrfOf(P);
  x = await ADM.ctx.request.post(BASE + '/admin/chatbot/dataset/1', { form: { _method: 'DELETE' }, maxRedirects: 0 });
  check('hapus tanpa CSRF -> 419', x.status() === 419, x.status());
  await P.goto(BASE + '/admin/chatbot/dataset?intent=' + iUji);
  while (await P.locator('tbody form button:has-text("Hapus")').count()) {
    P.once('dialog', d => d.accept());
    await Promise.all([P.waitForNavigation(), P.click('tbody form button:has-text("Hapus") >> nth=0')]);
  }
  check('hapus pertanyaan sampai kosong', await P.locator('tbody tr:has-text("Tidak ada data")').count() === 1);
  // intent: hapus
  await P.goto(BASE + '/admin/chatbot');
  check('intent bawaan tidak punya tombol Hapus', await P.locator('tr:has(td:text-is("stok_bibit")) button:has-text("Hapus")').count() === 0);
  x = await ADM.ctx.request.delete(BASE + '/admin/chatbot/intent/' + await intentId('stok_bibit'), { headers: { ...J, 'X-CSRF-TOKEN': tokenAdm }, maxRedirects: 0 });
  await P.goto(BASE + '/admin/chatbot');
  check('menghapus intent bawaan lewat permintaan langsung ditolak (tetap ada)', await P.locator('td:text-is("stok_bibit")').count() === 1);
  P.once('dialog', d => d.accept());
  await Promise.all([P.waitForNavigation(), P.click('tr:has(td:text-is("info_uji")) button:has-text("Hapus")')]);
  check('intent kosong buatan admin dapat dihapus', await P.locator('td:text-is("info_uji")').count() === 0);

  console.log('== Knowledge base dinamis ==');
  await P.goto(BASE + '/admin/chatbot');
  const iBibit = await intentId('cara_memilih_bibit');
  await P.goto(BASE + `/admin/chatbot/kb/${iBibit}/edit`);
  const tulis = '<img src=x onerror="window.__kb=1"> Pilih bibit bersertifikat BARU-KB-123.';
  await P.fill('#jawaban', tulis);
  await P.fill('#jawaban', tulis); await P.fill('#sumber_referensi', 'Uji otomatis');
  await sub();
  check('knowledge base tersimpan', (await P.content()).includes('Knowledge base disimpan'));
  await P.goto(BASE + `/admin/chatbot/kb/${iBibit}/edit`);
  const tersimpan = await P.locator('#jawaban').inputValue();
  check('KB lewat formulir: tag dibuang, teks tetap', !tersimpan.includes('<img') && tersimpan.includes('BARU-KB-123'), tersimpan);
  tinker(`DB::table('chatbot_knowledge_base')->where('id_intent',${iBibit})->update(['jawaban'=>'<img id="kbimg" src=x onerror="window.__kb=1"> Pilih bibit bersertifikat BARU-KB-123.']);`);
  await P.goto(BASE + `/admin/chatbot/kb/${iBibit}/edit`);
  check('lapisan 2: KB mentah dari DB tampil sebagai teks di form (tanpa elemen)', (await P.locator('#jawaban').inputValue()).includes('<img id="kbimg"') && await P.locator('#kbimg').count() === 0 && await P.evaluate(() => window.__kb) === undefined);
  await P.evaluate(() => { const j = document.querySelector('#jawaban'); j.removeAttribute('required'); j.removeAttribute('minlength'); });
  await P.fill('#jawaban', ''); await sub();
  check('KB kosong ditolak', !(await P.content()).includes('Knowledge base disimpan'));
  await P.goto(BASE + '/admin/chatbot');
  r = await ADM.ctx.request.get(BASE + `/admin/chatbot/kb/${await intentId('out_of_domain')}/edit`, { headers: J });
  check('KB untuk out_of_domain tidak ada (404)', r.status() === 404, r.status());
  await sleep(3000);                                                    // tunggu cache Flask (TTL uji = 2 dtk)
  await A.p.goto(BASE + '/portal/pembibitan'); await A.p.click('.cbw-fab');
  await A.p.waitForTimeout(1200);                                       // tunggu widget memulihkan percakapan terakhir
  const kbJ = await ask(A.p, 'bagaimana cara memilih bibit durian yang bagus');
  check('chatbot memakai KB dari basis data', kbJ.includes('BARU-KB-123'), kbJ.slice(0, 120));
  check('HTML mentah pada KB tampil sebagai teks di widget (tanpa elemen img)', kbJ.includes('<img id="kbimg"') && await A.p.locator('#cbw-root img').count() === 0 && await A.p.evaluate(() => window.__kb) === undefined);
  await P.goto(BASE + `/admin/chatbot/kb/${iBibit}/edit`);
  P.once('dialog', d => d.accept());
  await Promise.all([P.waitForNavigation(), P.click('button:has-text("Hapus knowledge base ini")')]);
  await sleep(3000);
  const kbK = await ask(A.p, 'bagaimana cara memilih bibit durian yang bagus');
  check('KB dihapus -> chatbot memakai teks cadangan', !kbK.includes('BARU-KB-123') && kbK.includes('Spesifikasi benih durian yang baik'), kbK.slice(0, 100));

  console.log('== Ekspor CSV ==');
  const ex = await ADM.ctx.request.get(BASE + '/admin/chatbot/export/latih');
  const csv = await ex.text();
  check('ekspor latih: header sesuai train.py', csv.split('\n')[0].trim() === 'teks_pertanyaan,intent,sumber_modul,status_validasi', csv.split('\n')[0]);
  check('ekspor latih: tanpa kelas out_of_domain, 1513 baris', !csv.includes(',out_of_domain,') && csv.trim().split('\n').length === 1514, csv.trim().split('\n').length);
  check('ekspor latih: header unduhan + no-store', /attachment/.test(ex.headers()['content-disposition'] || '') && /no-store/.test(ex.headers()['cache-control'] || ''));
  const eo = await (await ADM.ctx.request.get(BASE + '/admin/chatbot/export/ood')).text();
  check('ekspor ood: hanya out_of_domain, 1074 baris', eo.trim().split('\n').length === 1075 && !eo.includes(',stok_bibit,'), eo.trim().split('\n').length);
  x = await ADM.ctx.request.get(BASE + '/admin/chatbot/export/semua', { maxRedirects: 0 });
  check('jenis ekspor tidak dikenal -> 404', x.status() === 404, x.status());

  console.log(`\nHASIL WEB LANJUTAN: ${ok} lulus, ${bad} gagal`);
  await browser.close();
  process.exit(bad ? 1 : 0);
})().catch(e => { console.error('GALAT UJI:', e.message); process.exit(2); });
