/* Uji browser halaman Asisten Virtual (Playwright). Hanya untuk SALINAN uji (SQLite) dengan data dari api_test.php:
 *   - Laravel di http://127.0.0.1:8000 dijalankan dengan beberapa worker (lihat catatan di bawah)
 *   - Flask di http://127.0.0.1:5000 (CHATBOT_URL mengarah ke sana)
 *   - kata sandi pengguna uji diubah menjadi 'rahasia123' (pekebuna/pekebunb/konsumen @test.local)
 * Jalankan: node web_e2e.js <folder-untuk-screenshot>
 * Catatan: 'php artisan serve' biasa memakai SATU worker sehingga permintaan proxy memblokir panggilan baliknya sendiri
 * (Flask -> API Laravel) dan chatbot menjawab "tidak tersedia". Pakai PHP_CLI_SERVER_WORKERS=4 php -S ... atau php-fpm/Apache.
 * Pembatas login bawaan (5/menit/IP): bersihkan cache (php artisan cache:clear) bila uji diulang cepat. */
const { chromium } = require('playwright');
const S = process.argv[2];
let ok = 0, bad = 0;
const check = (n, c, d = '') => { c ? ok++ : bad++; console.log((c ? '  PASS  ' : '  FAIL  ') + n + (c ? '' : '  ' + d)); };
async function login(browser, email) {
  const ctx = await browser.newContext({ viewport: { width: 1100, height: 800 } });
  const p = await ctx.newPage();
  await p.goto('http://127.0.0.1:8000/login');
  await p.fill('input[name=email]', email);
  await p.fill('input[name=password]', 'rahasia123');
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('button[type=submit]')]);
  return { ctx, p };
}
async function ask(p, q) {
  const n = await p.locator('.asisten-bot').count();
  await p.fill('#asisten-input', q);
  await p.press('#asisten-input', 'Enter');
  await p.waitForFunction(k => { const b = document.querySelectorAll('.asisten-bot'); return b.length > k && !b[k].textContent.startsWith('Sedang mencari'); }, n, { timeout: 20000 });
  return (await p.locator('.asisten-bot').nth(n).textContent()).trim();
}
(async () => {
  const browser = await chromium.launch();
  console.log('== Pekebun A (login lewat form web) ==');
  const A = await login(browser, 'pekebuna@test.local');
  console.log('   setelah login di:', A.p.url());
  await A.p.goto('http://127.0.0.1:8000/portal');
  const kartu = A.p.locator('a[href$="/portal/asisten"]');
  check('kartu Asisten Virtual aktif di portal (tautan ke /portal/asisten)', await kartu.count() >= 1);
  await A.p.screenshot({ path: S + '/portal.png' });
  await kartu.first().click(); await A.p.waitForLoadState('load');
  check('halaman /portal/asisten terbuka', A.p.url().endsWith('/portal/asisten'), A.p.url());
  const html = await A.p.content();
  check('HTML halaman tidak memuat token Sanctum', !/\d+\|[A-Za-z0-9]{30,}/.test(html));
  let r = await ask(A.p, 'Berapa biaya operasional bulan ini?'); check('biaya operasional: Rp 800.000', r.includes('800.000'), r);
  r = await ask(A.p, 'jadwal pemupukan besok'); check('jadwal pemupukan (hanya pemupukan)', r.includes('Pemupukan NPK') && !r.includes('Penyiraman'), r);
  r = await ask(A.p, 'berapa stok bibit musang king'); check('stok bibit musang king = 25', r.includes('25'), r);
  r = await ask(A.p, 'resep nasi goreng'); check('di luar domain -> fallback', r.includes('hanya bisa membantu'), r);
  r = await ask(A.p, '<img src=x onerror=alert(1)> stok bibit'); check('tag HTML tidak dieksekusi / tidak muncul sebagai elemen', (await A.p.locator('.asisten-box img').count()) === 0, r);
  await A.p.click('.asisten-chip >> nth=0'); await A.p.waitForFunction(() => document.querySelectorAll('.asisten-bot').length >= 7, null, { timeout: 20000 });
  check('tombol contoh pertanyaan bekerja', true);
  await A.p.screenshot({ path: S + '/asisten.png' });
  // CSRF
  const csrf = await A.p.getAttribute('#asisten', 'data-csrf');
  let resp = await A.ctx.request.post('http://127.0.0.1:8000/portal/asisten/pesan', { data: { pesan: 'stok bibit' }, headers: { Accept: 'application/json' } });
  check('POST tanpa CSRF -> 419', resp.status() === 419, resp.status());
  resp = await A.ctx.request.post('http://127.0.0.1:8000/portal/asisten/pesan', { data: { pesan: 'x'.repeat(301) }, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
  check('pesan > 300 karakter -> 422', resp.status() === 422, resp.status());
  resp = await A.ctx.request.post('http://127.0.0.1:8000/portal/asisten/pesan', { data: {}, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
  check('pesan kosong -> 422', resp.status() === 422, resp.status());
  resp = await A.ctx.request.post('http://127.0.0.1:8000/portal/asisten/pesan', { data: { pesan: 'stok bibit', user_id: 2 }, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
  const j = await resp.json();
  check('respons ke browser hanya berisi "jawaban" (tanpa intent/token/debug)', Object.keys(j).join() === 'jawaban', JSON.stringify(j).slice(0, 120));
  check('header Cache-Control: no-store', (resp.headers()['cache-control'] || '').includes('no-store'));
  await A.ctx.close();

  console.log('== Isolasi: Pekebun B ==');
  const B = await login(browser, 'pekebunb@test.local');
  await B.p.goto('http://127.0.0.1:8000/portal/asisten');
  r = await ask(B.p, 'berapa stok bibit'); check('B hanya melihat data B (999), bukan A', r.includes('999') && !r.includes('Musang King'), r);
  await B.ctx.close();

  console.log('== Role dan tanpa login ==');
  const K = await login(browser, 'konsumen@test.local');
  let rs = await K.ctx.request.get('http://127.0.0.1:8000/portal/asisten', { maxRedirects: 0 });
  check('konsumen ke /portal/asisten ditolak (403/redirect)', [302, 403].includes(rs.status()), rs.status());
  await K.ctx.close();
  const anon = await browser.newContext();
  rs = await anon.request.get('http://127.0.0.1:8000/portal/asisten', { maxRedirects: 0 });
  check('tanpa login -> redirect ke login', rs.status() === 302 && /login/.test(rs.headers()['location'] || ''), rs.status());
  rs = await anon.request.post('http://127.0.0.1:8000/portal/asisten/pesan', { data: { pesan: 'x' }, headers: { Accept: 'application/json' }, maxRedirects: 0 });
  check('POST tanpa login -> 401/419 (bukan 200)', [401, 419].includes(rs.status()), rs.status());
  await anon.close();
  await browser.close();
  console.log(`\nHASIL WEB: ${ok} lulus, ${bad} gagal`);
  process.exit(bad ? 1 : 0);
})();
