/* Uji browser widget Asisten Virtual (Playwright). Hanya untuk SALINAN uji (SQLite) dengan data dari api_test.php:
 *   - Laravel di http://127.0.0.1:8000 dengan beberapa worker; Flask di http://127.0.0.1:5000 (CHATBOT_URL ke sana)
 *   - kata sandi pengguna uji 'rahasia123' (pekebuna/pekebunb/konsumen @test.local)
 * Jalankan: node web_e2e.js <folder-untuk-screenshot>
 * Catatan: 'php artisan serve' satu worker macet (Flask menelepon balik ke Laravel yang sama); pakai PHP_CLI_SERVER_WORKERS=4 php -S ...,
 * Apache/php-fpm, atau dua server artisan (port berbeda untuk LARAVEL_URL Flask). Pembatas login bawaan 5/menit/IP:
 * jalankan 'php artisan cache:clear' bila uji diulang cepat. */
const { chromium } = require('playwright');
const S = process.argv[2] || '.';
const BASE = 'http://127.0.0.1:8000';
let ok = 0, bad = 0;
const check = (n, c, d = '') => { c ? ok++ : bad++; console.log((c ? '  PASS  ' : '  FAIL  ') + n + (c ? '' : '  ' + d)); };
async function login(browser, email) {
  const ctx = await browser.newContext({ viewport: { width: 1100, height: 800 } });
  const p = await ctx.newPage();
  await p.goto(BASE + '/login');
  await p.fill('input[name=email]', email);
  await p.fill('input[name=password]', 'rahasia123');
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('button[type=submit]')]);
  return { ctx, p };
}
async function ask(p, q) {
  const n = await p.locator('.cbw-bot').count();
  await p.fill('.cbw-input', q);
  await p.press('.cbw-input', 'Enter');
  await p.waitForFunction(k => { const b = document.querySelectorAll('.cbw-bot'); return b.length > k && !b[k].querySelector('.cbw-typing'); }, n, { timeout: 20000 });
  return (await p.locator('.cbw-bot').nth(n).textContent()).trim();
}
(async () => {
  const browser = await chromium.launch();
  console.log('== Pekebun A (login lewat form web) ==');
  const A = await login(browser, 'pekebuna@test.local');
  await A.p.goto(BASE + '/portal');
  check('widget (tombol mengambang) ada di portal', await A.p.locator('.cbw-fab').count() === 1);
  check('widget tertutup di awal', await A.p.locator('.cbw-box').isHidden());
  check('tidak ada kartu portal tersendiri untuk chatbot (hanya widget)', await A.p.locator('a[href="#asisten"]').count() === 0);
  await A.p.click('.cbw-fab');
  check('klik tombol mengambang membuka widget', await A.p.locator('.cbw-box').isVisible());
  const html = await A.p.content();
  check('HTML halaman tidak memuat token Sanctum', !/\d+\|[A-Za-z0-9]{30,}/.test(html));
  let r = await ask(A.p, 'Berapa biaya operasional bulan ini?'); check('biaya operasional: Rp 800.000', r.includes('800.000'), r);
  r = await ask(A.p, 'jadwal pemupukan besok'); check('jadwal pemupukan (hanya pemupukan)', r.includes('Pemupukan NPK') && !r.includes('Penyiraman'), r);
  r = await ask(A.p, 'berapa stok bibit musang king'); check('stok bibit musang king = 20 (yang mati tidak dihitung)', r.includes('20 bibit'), r);
  r = await ask(A.p, 'resep nasi goreng'); check('di luar domain -> fallback', r.includes('bisa bantu soal kebun durian'), r);
  r = await ask(A.p, '<img src=x onerror=alert(1)> stok bibit'); check('tag HTML tidak menjadi elemen', (await A.p.locator('#cbw-root img').count()) === 0, r);
  const nBot = await A.p.locator('.cbw-bot').count();
  await A.p.click('.cbw-chip >> nth=0'); await A.p.waitForFunction(k => document.querySelectorAll('.cbw-bot').length > k && !document.querySelectorAll('.cbw-bot')[k].querySelector('.cbw-typing'), nBot, { timeout: 20000 });
  check('tombol contoh pertanyaan bekerja', true);
  await A.p.screenshot({ path: S + '/widget_open.png' });
  await A.p.keyboard.press('Escape');
  await A.p.locator('.cbw-box').waitFor({ state: 'hidden', timeout: 3000 }).catch(() => {});   // widget baru menutup dengan animasi
  check('tombol Esc menutup widget', await A.p.locator('.cbw-box').isHidden());
  const resp0 = await A.p.goto(BASE + '/portal/pertumbuhan');
  check('widget juga ada di halaman modul portal lain', resp0.status() < 400 && await A.p.locator('.cbw-fab').count() === 1, resp0.status());
  await A.p.goto(BASE + '/portal#asisten');
  check('alamat #asisten langsung membuka widget', await A.p.locator('.cbw-box').isVisible());
  const csrf = (await A.p.content()).match(/data-csrf="([^"]+)"/)[1];
  let resp = await A.ctx.request.post(BASE + '/portal/asisten/pesan', { data: { pesan: 'stok bibit' }, headers: { Accept: 'application/json' } });
  check('POST tanpa CSRF -> 419', resp.status() === 419, resp.status());
  resp = await A.ctx.request.post(BASE + '/portal/asisten/pesan', { data: { pesan: 'x'.repeat(301) }, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
  check('pesan > 300 karakter -> 422', resp.status() === 422, resp.status());
  resp = await A.ctx.request.post(BASE + '/portal/asisten/pesan', { data: {}, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
  check('pesan kosong -> 422', resp.status() === 422, resp.status());
  resp = await A.ctx.request.post(BASE + '/portal/asisten/pesan', { data: { pesan: 'stok bibit', user_id: 2 }, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
  const j = await resp.json();
  check('respons ke browser hanya berisi jawaban + metadata (tanpa token/debug)', Object.keys(j).sort().join() === 'confidence,fallback,intent,jawaban,percakapan_id', JSON.stringify(j).slice(0, 120));
  check('respons tidak memuat token/Bearer', !/\|[A-Za-z0-9]{20,}|Bearer|debug|similarity/.test(JSON.stringify(j)));
  check('header Cache-Control: no-store', (resp.headers()['cache-control'] || '').includes('no-store'));
  await A.ctx.close();

  console.log('== Isolasi: Pekebun B ==');
  const B = await login(browser, 'pekebunb@test.local');
  await B.p.goto(BASE + '/portal'); await B.p.click('.cbw-fab');
  r = await ask(B.p, 'berapa stok bibit'); check('B hanya melihat data B (999), bukan A', r.includes('999') && !r.includes('Musang King'), r);
  await B.ctx.close();

  console.log('== Role dan tanpa login ==');
  const K = await login(browser, 'konsumen@test.local');
  let rs = await K.ctx.request.post(BASE + '/portal/asisten/pesan', { data: { pesan: 'stok bibit' }, headers: { Accept: 'application/json' }, maxRedirects: 0 });
  check('konsumen tidak bisa memakai endpoint asisten pekebun (bukan 200)', rs.status() !== 200, rs.status());
  await K.ctx.close();
  const anon = await browser.newContext();
  rs = await anon.request.post(BASE + '/portal/asisten/pesan', { data: { pesan: 'x' }, headers: { Accept: 'application/json' }, maxRedirects: 0 });
  check('POST tanpa login -> 401/419 (bukan 200)', [401, 419].includes(rs.status()), rs.status());
  await anon.close();
  await browser.close();
  console.log(`\nHASIL WEB: ${ok} lulus, ${bad} gagal`);
  process.exit(bad ? 1 : 0);
})();
