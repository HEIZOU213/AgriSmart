<?php
// Pengujian endpoint chatbot terhadap aplikasi AgriSmart (SQLite sementara).
// Jalankan dari folder aplikasi: php api_test.php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// PENGAMAN: skrip ini MENGHAPUS isi tabel. Hanya boleh jalan di SQLite khusus uji.
if (config('database.default') !== 'sqlite') {
    fwrite(STDERR, "DIBATALKAN: koneksi database = '" . config('database.default') . "'. Skrip ini menghapus isi tabel; "
        . "jalankan hanya di salinan aplikasi dengan DB_CONNECTION=sqlite.\n");
    exit(2);
}

$pass = 0; $fail = 0;
function check(string $name, bool $cond, string $detail = ''): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  PASS  $name\n"; }
    else { $fail++; echo "  FAIL  $name   $detail\n"; }
}

function call($kernel, string $uri, ?string $token, array $headers = []): array {
    $server = ['HTTP_ACCEPT' => 'application/json'];
    if ($token) $server['HTTP_AUTHORIZATION'] = "Bearer $token";
    $req = Request::create($uri, 'GET', [], [], [], array_merge($server, $headers));
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $res = $kernel->handle($req);
    $body = json_decode($res->getContent(), true);
    $kernel->terminate($req, $res);
    return [$res->getStatusCode(), $body, $res];
}

// ---------------- data uji ----------------
DB::statement('PRAGMA foreign_keys = OFF');
foreach (['users','bibit','pengadaan_bibit','pohon_durian','monitoring_pertumbuhan','jadwal_kebun','jadwal_perawatan_pohon',
          'jadwal_perawatan_bibit','lahan','hasil_panen','biaya_operasional','stok_barang','produk','kategori_produk','personal_access_tokens'] as $t) {
    DB::table($t)->delete();
}
$now = now();
$mk = fn($name, $role) => DB::table('users')->insertGetId([
    'name' => $name, 'email' => strtolower($name) . '@test.local', 'password' => Hash::make('x'), 'role' => $role,
    'created_at' => $now, 'updated_at' => $now]);
$A = $mk('PekebunA', 'pekebun'); $B = $mk('PekebunB', 'pekebun'); $C = $mk('Konsumen', 'user'); $D = $mk('Admin', 'admin');
$U = fn($id) => \App\Models\User::find($id);
$tok = fn($id) => $U($id)->createToken('t')->plainTextToken;
$tA = $tok($A); $tB = $tok($B); $tC = $tok($C); $tD = $tok($D);

$ts = ['created_at' => $now, 'updated_at' => $now];
$today = now()->toDateString(); $tomorrow = now()->addDay()->toDateString();
$yesterday = now()->subDay()->toDateString(); $nextMonth = now()->addDays(40)->toDateString();

// bibit
DB::table('bibit')->insert([
  ['user_id'=>$A,'kode_bibit'=>'A-B1','nama_varietas'=>'Musang King','jumlah'=>20,'status'=>'aktif','kondisi'=>'sehat']+$ts,
  ['user_id'=>$A,'kode_bibit'=>'A-B2','nama_varietas'=>'Monthong','jumlah'=>10,'status'=>'siap_tanam','kondisi'=>'sehat']+$ts,
  ['user_id'=>$A,'kode_bibit'=>'A-B3','nama_varietas'=>'Musang King','jumlah'=>5,'status'=>'mati','kondisi'=>'kritis']+$ts,
  ['user_id'=>$A,'kode_bibit'=>'A-B4','nama_varietas'=>'Monthong','jumlah'=>8,'status'=>'ditanam','kondisi'=>'sehat']+$ts,   // sudah jadi pohon: bukan stok
  ['user_id'=>$A,'kode_bibit'=>'A-B5','nama_varietas'=>'Bawor','jumlah'=>0,'status'=>'aktif','kondisi'=>'sehat']+$ts,        // habis: bukan stok
  ['user_id'=>$B,'kode_bibit'=>'B-B1','nama_varietas'=>'RAHASIA-B','jumlah'=>999,'status'=>'aktif','kondisi'=>'sehat']+$ts,
]);
DB::table('pengadaan_bibit')->insert([
  ['user_id'=>$A,'nama_supplier'=>'Supplier A','nama_varietas'=>'Musang King','jumlah'=>30,'harga_satuan'=>50000,'tanggal'=>$yesterday]+$ts,
  ['user_id'=>$B,'nama_supplier'=>'Supplier RAHASIA-B','nama_varietas'=>'X','jumlah'=>1,'harga_satuan'=>1,'tanggal'=>$today]+$ts,
]);
// pohon + monitoring
$pA = DB::table('pohon_durian')->insertGetId(['user_id'=>$A,'kode_pohon'=>'A-P1','nama_varietas'=>'Musang King','fase'=>'vegetatif','kondisi'=>'sehat','tanggal_tanam'=>now()->subDays(100)->toDateString()]+$ts);
$pA2 = DB::table('pohon_durian')->insertGetId(['user_id'=>$A,'kode_pohon'=>'A-P2','nama_varietas'=>'Monthong','fase'=>'produktif','kondisi'=>'bermasalah']+$ts);
$pB = DB::table('pohon_durian')->insertGetId(['user_id'=>$B,'kode_pohon'=>'B-P1','nama_varietas'=>'RAHASIA-B','fase'=>'generatif','kondisi'=>'sehat']+$ts);
DB::table('monitoring_pertumbuhan')->insert([
  ['user_id'=>$A,'pohon_id'=>$pA,'tinggi_cm'=>120.5,'diameter_batang'=>3.2,'jumlah_cabang'=>4,'kondisi'=>'sehat','tanggal'=>$yesterday]+$ts,
  ['user_id'=>$B,'pohon_id'=>$pB,'tinggi_cm'=>777,'diameter_batang'=>9,'jumlah_cabang'=>9,'kondisi'=>'sehat','tanggal'=>$today]+$ts,
]);
// jadwal
$lA = DB::table('lahan')->insertGetId(['user_id'=>$A,'nama_lahan'=>'Lahan Utara','luas_ha'=>2.5,'kondisi'=>'baik','jumlah_pohon'=>50]+$ts);
DB::table('lahan')->insert([
  ['user_id'=>$A,'nama_lahan'=>'Lahan Selatan','luas_ha'=>1.5,'kondisi'=>'sedang','jumlah_pohon'=>30]+$ts,
  ['user_id'=>$B,'nama_lahan'=>'Lahan RAHASIA-B','luas_ha'=>99,'kondisi'=>'baik','jumlah_pohon'=>9999]+$ts,
]);
DB::table('jadwal_kebun')->insert([
  ['user_id'=>$A,'lahan_id'=>$lA,'jenis_aktivitas'=>'Pemupukan NPK','tanggal'=>$tomorrow,'status'=>'pending']+$ts,
  ['user_id'=>$A,'lahan_id'=>$lA,'jenis_aktivitas'=>'Penyiangan gulma','tanggal'=>$yesterday,'status'=>'pending']+$ts,
  ['user_id'=>$A,'lahan_id'=>$lA,'jenis_aktivitas'=>'Pemangkasan','tanggal'=>$yesterday,'status'=>'selesai']+$ts,
  ['user_id'=>$B,'lahan_id'=>null,'jenis_aktivitas'=>'Jadwal RAHASIA-B','tanggal'=>$tomorrow,'status'=>'pending']+$ts,
]);
DB::table('jadwal_perawatan_pohon')->insert([
  ['user_id'=>$A,'pohon_id'=>$pA,'jenis_perawatan'=>'Penyiraman','tanggal_jadwal'=>$today,'status'=>'pending']+$ts,
  ['user_id'=>$A,'pohon_id'=>$pA,'jenis_perawatan'=>'Pupuk kandang','tanggal_jadwal'=>$nextMonth,'status'=>'pending']+$ts,
]);
$bA = DB::table('bibit')->where('kode_bibit','A-B1')->value('id');
DB::table('jadwal_perawatan_bibit')->insert([
  ['user_id'=>$A,'bibit_id'=>$bA,'jenis_perawatan'=>'Penyemprotan','tanggal_jadwal'=>$tomorrow,'status'=>'pending']+$ts,
]);
// operasional
DB::table('hasil_panen')->insert([
  ['user_id'=>$A,'lahan_id'=>$lA,'pohon_id'=>$pA,'varietas'=>'Musang King','jumlah_kg'=>100,'harga_per_kg'=>80000,'tanggal_panen'=>$today]+$ts,
  ['user_id'=>$A,'lahan_id'=>$lA,'pohon_id'=>null,'varietas'=>'Monthong','jumlah_kg'=>50,'harga_per_kg'=>70000,'tanggal_panen'=>now()->subYears(2)->toDateString()]+$ts,
  ['user_id'=>$B,'lahan_id'=>null,'pohon_id'=>null,'varietas'=>'RAHASIA-B','jumlah_kg'=>5000,'harga_per_kg'=>1,'tanggal_panen'=>$today]+$ts,
]);
DB::table('biaya_operasional')->insert([
  ['user_id'=>$A,'jenis_biaya'=>'Pupuk','jumlah'=>500000,'tanggal'=>$today]+$ts,
  ['user_id'=>$A,'jenis_biaya'=>'Tenaga kerja','jumlah'=>300000,'tanggal'=>$today]+$ts,
  ['user_id'=>$A,'jenis_biaya'=>'Perbaikan','jumlah'=>200000,'tanggal'=>now()->subYears(2)->toDateString()]+$ts,
  ['user_id'=>$B,'jenis_biaya'=>'RAHASIA-B','jumlah'=>9000000,'tanggal'=>$today]+$ts,
]);
DB::table('stok_barang')->insert([
  ['user_id'=>$A,'nama_barang'=>'Pupuk NPK','kategori'=>'Pupuk','jumlah'=>3,'satuan'=>'kg','harga_satuan'=>20000]+$ts,
  ['user_id'=>$A,'nama_barang'=>'Fungisida','kategori'=>'Pestisida','jumlah'=>50,'satuan'=>'liter','harga_satuan'=>100000]+$ts,
  ['user_id'=>$B,'nama_barang'=>'RAHASIA-B','kategori'=>'X','jumlah'=>1,'satuan'=>'kg','harga_satuan'=>1]+$ts,
]);
// produk
DB::table('kategori_produk')->insert([['id'=>1,'nama_kategori'=>'Buah Durian','slug'=>'buah-durian']+$ts,['id'=>2,'nama_kategori'=>'Bibit Durian','slug'=>'bibit-durian']+$ts,['id'=>3,'nama_kategori'=>'Produk Turunan Durian','slug'=>'produk-turunan-durian']+$ts]);
DB::table('produk')->insert([
  ['user_id'=>$A,'kategori_produk_id'=>1,'nama_produk'=>'Durian Musang King','harga'=>150000,'satuan'=>'kg','stok'=>12,'tipe_produk'=>'ready_stock','estimasi_panen'=>null]+$ts,
  ['user_id'=>$A,'kategori_produk_id'=>1,'nama_produk'=>'Durian Monthong','harga'=>90000,'satuan'=>'kg','stok'=>0,'tipe_produk'=>'ready_stock','estimasi_panen'=>null]+$ts,
  ['user_id'=>$B,'kategori_produk_id'=>1,'nama_produk'=>'Durian Bawor','harga'=>70000,'satuan'=>'kg','stok'=>3,'tipe_produk'=>'booking_panen','estimasi_panen'=>'Januari']+$ts,
  ['user_id'=>$B,'kategori_produk_id'=>3,'nama_produk'=>'Pupuk Organik Durian','harga'=>45000,'satuan'=>'kg','stok'=>20,'tipe_produk'=>'ready_stock','estimasi_panen'=>null]+$ts,
  ['user_id'=>$B,'kategori_produk_id'=>2,'nama_produk'=>'Bibit Durian Monthong','harga'=>85000,'satuan'=>'bibit','stok'=>40,'tipe_produk'=>'ready_stock','estimasi_panen'=>null]+$ts,
]);

$raw = fn($b) => json_encode($b);

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 1. Autentikasi & role ==\n";
[$s] = call($kernel, '/api/chatbot/bibit', null);              check('tanpa token -> 401', $s === 401, "got $s");
[$s] = call($kernel, '/api/chatbot/bibit', 'bukan-token-valid'); check('token palsu -> 401', $s === 401, "got $s");
[$s] = call($kernel, '/api/chatbot/bibit', $tC);               check('konsumen ke /bibit -> 403', $s === 403, "got $s");
[$s] = call($kernel, '/api/chatbot/jadwal', $tD);              check('admin ke /jadwal -> 403', $s === 403, "got $s");
[$s] = call($kernel, '/api/chatbot/produk', $tC);              check('konsumen ke /produk -> 200', $s === 200, "got $s");
[$s] = call($kernel, '/api/chatbot/produk', $tD);              check('admin ke /produk -> 403', $s === 403, "got $s");

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 2. /bibit ==\n";
[$s,$b,$r] = call($kernel, '/api/chatbot/bibit', $tA);
check('200 & success', $s === 200 && ($b['success'] ?? false), "got $s");
check('stok bibit = 30 (20+10; tanpa mati 5, ditanam 8, jumlah 0) - sama dengan portal', ($b['data']['total_semua'] ?? null) === 30, $raw($b['data'] ?? []));
check('total_mati = 5 dan total_ditanam = 8 dilaporkan terpisah', ($b['data']['total_mati'] ?? null) === 5 && ($b['data']['total_ditanam'] ?? null) === 8, $raw($b['data'] ?? []));
check('per_status tidak memuat mati/ditanam', !array_key_exists('mati', $b['data']['per_status'] ?? []) && !array_key_exists('ditanam', $b['data']['per_status'] ?? []), $raw($b['data']['per_status'] ?? []));
check('pengadaan terakhir milik A', ($b['data']['pengadaan_terakhir']['supplier'] ?? '') === 'Supplier A');
check('tidak bocor data B', !str_contains($raw($b), 'RAHASIA-B') && !str_contains($raw($b), '999'));
check('header Cache-Control: no-store', str_contains($r->headers->get('Cache-Control',''), 'no-store'));
[$s,$b] = call($kernel, '/api/chatbot/bibit?varietas=Monthong', $tA);
check('filter varietas=Monthong -> total 10', ($b['data']['total_semua'] ?? null) === 10, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/bibit?status=siap_tanam', $tA);
check('filter status=siap_tanam -> total 10', ($b['data']['total_semua'] ?? null) === 10);
[$s,$b] = call($kernel, '/api/chatbot/bibit?status=mati', $tA);
check('status=mati -> 5', ($b['data']['total_semua'] ?? null) === 5, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/bibit?status=ditanam', $tA);
check('status=ditanam -> 8', ($b['data']['total_semua'] ?? null) === 8, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/bibit', $tB);
check('B hanya melihat datanya (999)', ($b['data']['total_semua'] ?? null) === 999);

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 3. /pertumbuhan ==\n";
[$s,$b] = call($kernel, '/api/chatbot/pertumbuhan', $tA);
check('total_pohon = 2', ($b['data']['total_pohon'] ?? null) === 2, $raw($b['data'] ?? []));
check('per_fase vegetatif=1', ($b['data']['per_fase']['vegetatif'] ?? null) === 1);
check('monitoring terbaru: 120.5 cm', ($b['data']['monitoring_terbaru'][0]['tinggi_cm'] ?? null) === 120.5);
check('tidak bocor data B', !str_contains($raw($b), 'RAHASIA-B') && !str_contains($raw($b), '777'));
[$s,$b] = call($kernel, '/api/chatbot/pertumbuhan?kode_pohon=A-P1', $tA);
check('detail pohon A-P1 + umur 100 hari', ($b['data']['pohon']['kode_pohon'] ?? '') === 'A-P1' && ($b['data']['pohon']['umur_hari'] ?? null) === 100, $raw($b['data']['pohon'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/pertumbuhan?kode_pohon=B-P1', $tA);
check('IDOR: A meminta pohon milik B -> pohon null, monitoring kosong', array_key_exists('pohon', $b['data'] ?? []) && $b['data']['pohon'] === null && isset($b['data']['monitoring_terbaru']) && count($b['data']['monitoring_terbaru']) === 0, $raw($b));
[$s,$b] = call($kernel, "/api/chatbot/pertumbuhan?kode_pohon=" . urlencode("A-P1' OR '1'='1"), $tA);
check('kode_pohon dengan SQL injection -> 422', $s === 422, "got $s");

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 4. /jadwal ==\n";
[$s,$b] = call($kernel, '/api/chatbot/jadwal', $tA);
$akt = array_column($b['data']['jadwal'] ?? [], 'aktivitas');
check('default mendatang+pending: Penyiraman, Pemupukan NPK, Penyemprotan, Pupuk kandang',
      count(array_diff(['Penyiraman','Pemupukan NPK','Penyemprotan','Pupuk kandang'], $akt)) === 0 && !in_array('Penyiangan gulma', $akt) && !in_array('Pemangkasan', $akt), $raw($akt));
check('terurut naik menurut tanggal', ($b['data']['jadwal'][0]['aktivitas'] ?? '') === 'Penyiraman', $raw($b['data']['jadwal'][0] ?? []));
check('tidak bocor jadwal B', !str_contains($raw($b), 'RAHASIA-B'));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?rentang=hari_ini', $tA);
check('hari_ini -> hanya Penyiraman', array_column($b['data']['jadwal'] ?? [], 'aktivitas') === ['Penyiraman'], $raw($b['data']['jadwal'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?rentang=terlewat', $tA);
check('terlewat -> Penyiangan gulma', array_column($b['data']['jadwal'] ?? [], 'aktivitas') === ['Penyiangan gulma'], $raw($b['data']['jadwal'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?status=selesai&rentang=semua', $tA);
check('status=selesai -> Pemangkasan', array_column($b['data']['jadwal'] ?? [], 'aktivitas') === ['Pemangkasan'], $raw($b['data']['jadwal'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?kata=pupuk', $tA);
check('kata=pupuk (substring) -> hanya Pupuk kandang; "Pemupukan" tidak ikut', array_column($b['data']['jadwal'] ?? [], 'aktivitas') === ['Pupuk kandang'], $raw($b['data']['jadwal'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?kata=' . urlencode('pupuk,pemupukan'), $tA);
$aktv = array_column($b['data']['jadwal'] ?? [], 'aktivitas');
check('kata=pupuk,pemupukan -> Pemupukan NPK + Pupuk kandang', count(array_diff(['Pemupukan NPK','Pupuk kandang'], $aktv)) === 0 && count($aktv) === 2, $raw($aktv));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?kata=' . urlencode('a,b,c,d,e'), $tA);
check('lebih dari 3 kata alternatif dipangkas jadi 3', $s === 200 && ($b['data']['filter']['kata'] ?? []) === ['a','b','c'], $raw($b['data']['filter'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?kata=' . urlencode(',, ,'), $tA);
check('kata hanya koma/spasi -> diabaikan (tanpa filter)', $s === 200 && ($b['data']['filter']['kata'] ?? null) === [] && count($b['data']['jadwal'] ?? []) >= 4, $raw($b['data']['filter'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?kata=' . urlencode("pupuk,%,_"), $tA);
check('wildcard % dan _ di antara alternatif tetap di-escape', count(array_diff(array_column($b['data']['jadwal'] ?? [], 'aktivitas'), ['Pupuk kandang'])) === 0, $raw($b['data']['jadwal'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?kata=' . urlencode('%'), $tA);
check('wildcard % di-escape (tidak cocok semua)', count($b['data']['jadwal'] ?? [1]) === 0, $raw($b['data']['jadwal'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/jadwal?status=hapus', $tA);   check('status tidak valid -> 422', $s === 422, "got $s");
[$s,$b] = call($kernel, '/api/chatbot/jadwal?limit=9999', $tA);      check('limit di atas batas -> 422', $s === 422, "got $s");

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 5. /operasional ==\n";
[$s,$b] = call($kernel, '/api/chatbot/operasional', $tA);
$d = $b['data'] ?? [];
check('lahan: 2 lahan, 4.0 ha, 80 pohon', ($d['lahan']['jumlah_lahan'] ?? 0) === 2 && ($d['lahan']['total_luas_ha'] ?? 0) == 4.0 && ($d['lahan']['total_pohon'] ?? 0) === 80, $raw($d['lahan'] ?? []));
check('panen bulan ini = 100 kg, pendapatan tahun ini = 8.000.000', ($d['panen']['kg_bulan_ini'] ?? 0) == 100.0 && ($d['panen']['pendapatan_tahun_ini'] ?? 0) == 8000000.0, $raw($d['panen'] ?? []));
check('biaya bulan ini = 800.000, total semua = 1.000.000 (sama dengan laporan portal)', ($d['biaya']['total_bulan_ini'] ?? 0) == 800000.0 && ($d['biaya']['total_semua'] ?? 0) == 1000000.0, $raw($d['biaya'] ?? []));
check('panen: total 150 kg, pendapatan bulan ini 8.000.000, total 11.500.000', ($d['panen']['kg_total'] ?? 0) == 150.0 && ($d['panen']['pendapatan_bulan_ini'] ?? 0) == 8000000.0 && ($d['panen']['pendapatan_total'] ?? 0) == 11500000.0, $raw($d['panen'] ?? []));
check('stok: nilai = 3*20000 + 50*100000 = 5.060.000', ($d['stok_barang']['total_nilai'] ?? 0) == 5060000.0, $raw($d['stok_barang'] ?? []));
check('stok menipis (<=5, sama dengan portal): hanya Pupuk NPK', array_column($d['stok_barang']['menipis'] ?? [], 'nama') === ['Pupuk NPK'], $raw($d['stok_barang']['menipis'] ?? []));
check('tidak bocor data B', !str_contains($raw($b), 'RAHASIA-B') && !str_contains($raw($b), '9999') && !str_contains($raw($b), '9000000'));
[$s,$b] = call($kernel, '/api/chatbot/operasional?bagian=biaya', $tA);
check('bagian=biaya -> hanya kunci biaya', array_keys($b['data'] ?? []) === ['biaya'], $raw(array_keys($b['data'] ?? [])));
[$s,$b] = call($kernel, '/api/chatbot/operasional?bagian=semua;DROP', $tA); check('bagian tidak valid -> 422', $s === 422, "got $s");

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 6. /produk ==\n";
[$s,$b] = call($kernel, '/api/chatbot/produk', $tC);
check('konsumen melihat 5 produk (publik)', ($b['data']['jumlah_total'] ?? null) === 5, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?kategori=buah-durian', $tC);
check('kategori=buah-durian -> hanya 3 buah (tanpa pupuk/bibit)', ($b['data']['jumlah_total'] ?? null) === 3 && !in_array('Pupuk Organik Durian', array_column($b['data']['produk'] ?? [], 'nama_produk')), $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?kategori=bibit-durian', $tC);
check('kategori=bibit-durian -> bibit saja', array_column($b['data']['produk'] ?? [], 'nama_produk') === ['Bibit Durian Monthong'], $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?kategori=produk-turunan-durian', $tC);
check('kategori=produk-turunan-durian -> pupuk/olahan saja', array_column($b['data']['produk'] ?? [], 'nama_produk') === ['Pupuk Organik Durian'], $raw($b['data'] ?? []));
[$s,$b] = call($kernel, "/api/chatbot/produk?kategori=' OR 1=1 --", $tC);
check('kategori di luar daftar -> 422/400, bukan data', $s >= 400 && $s < 500, "got $s");
[$s,$b] = call($kernel, '/api/chatbot/produk?q=musang', $tC);
check('q=musang -> 1 produk, harga 150000', ($b['data']['jumlah_total'] ?? null) === 1 && ($b['data']['produk'][0]['harga'] ?? 0) == 150000.0, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?stok=habis', $tC);
check('stok=habis -> Monthong', array_column($b['data']['produk'] ?? [], 'nama_produk') === ['Durian Monthong'], $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?tipe_produk=booking_panen', $tC);
check('booking_panen -> Bawor + estimasi Januari', ($b['data']['produk'][0]['nama_produk'] ?? '') === 'Durian Bawor' && ($b['data']['produk'][0]['estimasi_panen'] ?? '') === 'Januari');
[$s,$b] = call($kernel, '/api/chatbot/produk?urut=termurah', $tC);
check('urut termurah -> Pupuk (45.000) lebih dulu', ($b['data']['produk'][0]['nama_produk'] ?? '') === 'Pupuk Organik Durian');
[$s,$b] = call($kernel, '/api/chatbot/produk?q=pupuk durian', $tC);
check('q berkata banyak: setiap kata harus cocok', array_column($b['data']['produk'] ?? [], 'nama_produk') === ['Pupuk Organik Durian'], $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?milik_saya=1', $tA);
check('pekebun A milik_saya -> 2 produk', ($b['data']['jumlah_total'] ?? null) === 2, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/produk?milik_saya=1', $tC);
check('konsumen milik_saya -> 403', $s === 403, "got $s");
check('respons tidak memuat email/password penjual', !str_contains($raw($b), '@test.local'));
[$s,$b] = call($kernel, '/api/chatbot/produk', $tA);
check('produk tidak mengekspos email penjual', !str_contains($raw($b), '@test.local') && !str_contains($raw($b), 'password'));

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 7. /hama-penyakit (stub) ==\n";
[$s,$b] = call($kernel, '/api/chatbot/hama-penyakit', $tA);
check('200 & tersedia=false', $s === 200 && ($b['data']['tersedia'] ?? null) === false, $raw($b));

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 8. Input berbahaya ==\n";
[$s,$b] = call($kernel, '/api/chatbot/bibit?varietas=' . urlencode("<script>alert(1)</script>"), $tA);
check('XSS di parameter tidak dipantulkan', $s === 200 && !str_contains($raw($b), '<script>'), "got $s");
[$s,$b] = call($kernel, '/api/chatbot/bibit?varietas=' . urlencode("' OR 1=1 --"), $tA);
check("SQLi ' OR 1=1 -- tidak membocorkan data (total 0)", $s === 200 && ($b['data']['total_semua'] ?? null) === 0, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/bibit?user_id=' . $B, $tA);
check('parameter user_id=B diabaikan (tetap data A)', ($b['data']['total_semua'] ?? null) === 30, $raw($b['data'] ?? []));
[$s,$b] = call($kernel, '/api/chatbot/bibit', $tA, ['HTTP_X_USER_ID' => (string)$B]);
check('header X-User-Id diabaikan', ($b['data']['total_semua'] ?? null) === 30);
\Illuminate\Support\Facades\Auth::forgetGuards();
$r2 = $kernel->handle(Request::create('/api/chatbot/bibit', 'POST', [], [], [], ['HTTP_ACCEPT'=>'application/json','HTTP_AUTHORIZATION'=>"Bearer $tA"]));
check('POST ke endpoint chatbot ditolak (405)', $r2->getStatusCode() === 405, 'got ' . $r2->getStatusCode());

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 8b. /knowledge dan /mapping (knowledge base & pemetaan dari basis data) ==\n";
\Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'ChatbotSeeder', '--force' => true]);
[$s] = call($kernel, '/api/chatbot/knowledge/cara_memilih_bibit', null);    check('knowledge tanpa token -> 401', $s === 401, "got $s");
[$s] = call($kernel, '/api/chatbot/knowledge/cara_memilih_bibit', $tC);      check('knowledge oleh konsumen -> 403', $s === 403, "got $s");
[$s] = call($kernel, '/api/chatbot/knowledge/cara_memilih_bibit', $tD);      check('knowledge oleh admin lewat token API -> 403', $s === 403, "got $s");
[$s,$b] = call($kernel, '/api/chatbot/knowledge/cara_memilih_bibit', $tA);
check('knowledge cara_memilih_bibit -> 200 berisi jawaban + sumber', $s === 200 && str_contains($b['data']['jawaban'] ?? '', 'memilih bibit durian') && !empty($b['data']['sumber_referensi']), $raw($b));
[$s] = call($kernel, '/api/chatbot/knowledge/stok_bibit', $tA);               check('intent tanpa KB -> 404', $s === 404, "got $s");
[$s] = call($kernel, '/api/chatbot/knowledge/tidak_ada', $tA);                check('intent tidak dikenal -> 404', $s === 404, "got $s");
[$s] = call($kernel, '/api/chatbot/knowledge/' . urlencode("x' OR 1=1 --"), $tA); check('intent berisi SQL -> 404 (tidak cocok pola rute)', $s === 404, "got $s");
[$s] = call($kernel, '/api/chatbot/knowledge/' . str_repeat('a', 60), $tA);    check('intent terlalu panjang -> 404', $s === 404, "got $s");
[$s,$b] = call($kernel, '/api/chatbot/mapping', $tA);
$mp = collect($b['data']['mapping'] ?? [])->pluck('endpoint', 'intent')->all();
check('mapping memuat 7 intent -> endpoint', $s === 200 && count($mp) === 7 && ($mp['stok_bibit'] ?? '') === '/api/chatbot/bibit' && ($mp['harga_produk'] ?? '') === '/api/chatbot/produk', $raw($b));
[$s] = call($kernel, '/api/chatbot/mapping', $tC);                           check('mapping oleh konsumen -> 403', $s === 403, "got $s");
[$s] = call($kernel, '/api/chatbot/mapping', null);                          check('mapping tanpa token -> 401', $s === 401, "got $s");
$r3 = $kernel->handle(Request::create('/api/chatbot/mapping', 'DELETE', [], [], [], ['HTTP_ACCEPT'=>'application/json','HTTP_AUTHORIZATION'=>"Bearer $tA"]));
check('DELETE ke /mapping ditolak (405)', $r3->getStatusCode() === 405, 'got ' . $r3->getStatusCode());
\Illuminate\Support\Facades\Auth::forgetGuards();

echo "\n== 8b. Pembersihan riwayat otomatis (chatbot:bersihkan-riwayat) ==\n";
\Illuminate\Support\Facades\DB::table('chatbot_pesan')->delete(); \Illuminate\Support\Facades\DB::table('chatbot_percakapan')->delete();
$lama = now()->subDays(200); $baru = now()->subDays(2);
$mk = function ($uid, $mulai, $pesanDi) {
    $id = \Illuminate\Support\Facades\DB::table('chatbot_percakapan')->insertGetId(['id_pengguna' => $uid, 'waktu_mulai' => $mulai, 'status' => 'selesai']);
    foreach ((array) $pesanDi as $t) {
        \Illuminate\Support\Facades\DB::table('chatbot_pesan')->insert(['id_percakapan' => $id, 'teks_pertanyaan' => 'q', 'teks_jawaban' => 'a', 'timestamp' => $t]);
    }
    return $id;
};
$cLama   = $mk($A, $lama, [$lama]);                 // semua pesan lama -> dihapus
$cKosong = $mk($A, $lama, []);                      // tanpa pesan & lama -> dihapus
$cSambung = $mk($A, $lama, [$lama, $baru]);         // dimulai lama tetapi ada pesan baru -> dipertahankan
$cBaru   = $mk($B, $baru, [$baru]);                 // baru -> dipertahankan
$ada = fn ($id) => \Illuminate\Support\Facades\DB::table('chatbot_percakapan')->where('id_percakapan', $id)->exists();
\Illuminate\Support\Facades\Artisan::call('chatbot:bersihkan-riwayat', ['--hari' => 90, '--dry-run' => true]);
check('--dry-run tidak menghapus apa pun', $ada($cLama) && $ada($cKosong) && $ada($cSambung) && $ada($cBaru));
\Illuminate\Support\Facades\Artisan::call('chatbot:bersihkan-riwayat', ['--hari' => 0]);
check('--hari=0 -> pembersihan nonaktif (tidak ada yang dihapus)', $ada($cLama) && $ada($cKosong));
\Illuminate\Support\Facades\Artisan::call('chatbot:bersihkan-riwayat', ['--hari' => 90]);
check('percakapan lama (>90 hari) dihapus', !$ada($cLama) && !$ada($cKosong));
check('percakapan lama yang masih punya pesan baru dipertahankan', $ada($cSambung));
check('percakapan baru milik pengguna lain dipertahankan', $ada($cBaru));
check('pesan percakapan terhapus ikut hilang (cascade)', \Illuminate\Support\Facades\DB::table('chatbot_pesan')->where('id_percakapan', $cLama)->count() === 0);
check('terjadwal harian di scheduler', str_contains(\Illuminate\Support\Facades\Artisan::call('schedule:list') . \Illuminate\Support\Facades\Artisan::output(), 'chatbot:bersihkan-riwayat'));

\Illuminate\Support\Facades\Cache::flush(); echo "\n== 9. Rate limiting (30/menit per pengguna) ==\n";
$codes = [];
for ($i = 1; $i <= 32; $i++) { [$s] = call($kernel, '/api/chatbot/produk', $tD2 = $tC); $codes[] = $s; }
// Konsumen C sudah memakai beberapa request di atas; cukup cek bahwa 429 muncul dan pengguna lain tidak terdampak.
check('429 muncul setelah batas terlampaui', in_array(429, $codes, true), $raw(array_count_values($codes)));
[$s] = call($kernel, '/api/chatbot/bibit', $tB);
check('pengguna lain (B) tidak terkena limit milik C', $s === 200, "got $s");

echo "\n----------------------------------------\n";
echo "HASIL: $pass lulus, $fail gagal\n";
exit($fail ? 1 : 0);
