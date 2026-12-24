<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bibit;
use App\Models\ChatbotIntent;
use App\Models\BiayaOperasional;
use App\Models\HasilPanen;
use App\Models\JadwalKebun;
use App\Models\JadwalPerawatanBibit;
use App\Models\JadwalPerawatanPohon;
use App\Models\Lahan;
use App\Models\MonitoringPertumbuhan;
use App\Models\PohonDurian;
use App\Models\Produk;
use App\Models\StokBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\ChatbotUjiKonteks;
use Illuminate\Support\Facades\Validator;

/**
 * Endpoint BACA-SAJA (read-only) untuk chatbot.
 *
 * Prinsip keamanan:
 *  - Hanya method GET. Tidak ada endpoint yang mengubah data.
 *  - Identitas pemilik data SELALU diambil dari token/sesi ($request->user()),
 *    tidak pernah dari input klien, sehingga pekebun A tidak bisa membaca data pekebun B.
 *  - Semua parameter divalidasi dengan daftar putih (in:...) atau batas panjang;
 *    karakter wildcard LIKE (% _ \) di-escape.
 *  - Hanya kolom yang dibutuhkan chatbot yang dikembalikan (kolom "catatan" bebas
 *    teks sengaja tidak ikut dikirim).
 *  - Respons diberi header Cache-Control: no-store.
 *  - Data contoh akun uji (is_data_uji) tersembunyi global scope dari
 *    semua query biasa; hanya token akun pekebun khusus uji terverifikasi
 *    yang membacanya di sini, dan dalam konteks itu HANYA data uji yang
 *    terbaca (termasuk produk: bukan campuran marketplace nyata).
 *    Pekebun asli tidak pernah melihat data uji, admin tetap 403.
 *
 * Format respons mengikuti API yang sudah ada: {"success": bool, "data": ...}.
 */
class ChatbotDataController extends Controller
{
    private const DEFAULT_LIMIT = 10;
    private const MAX_LIMIT = 20;

    /** Konteks pengujian admin: pemilik token akun uji terverifikasi. */
    private function konteksUji(Request $request): bool
    {
        return ChatbotUjiKonteks::adalahAkunUji($request->user());
    }

    /**
     * Query model data milik pengguna sesuai konteks: akun uji hanya
     * membaca baris data uji; pengguna biasa disaring global scope
     * sehingga baris data uji tidak pernah ikut terbaca.
     */
    private function queryData(string $model, bool $uji)
    {
        return $uji ? $model::hanyaDataUji() : $model::query();
    }

    // ------------------------------------------------------------------
    // Intent: stok_bibit, cara_memilih_bibit (data stok)  -> modul pembibitan
    // GET /api/chatbot/bibit?varietas=&status=
    // ------------------------------------------------------------------
    public function bibit(Request $request): JsonResponse
    {
        $v = Validator::make($request->query(), [
            'varietas' => ['nullable', 'string', 'max:100'],
            'status'   => ['nullable', 'in:aktif,perawatan,siap_tanam,mati,ditanam'],
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first());
        }
        $in  = $v->validated();
        $uid = $request->user()->id;

        // Definisi sama dengan portal pembibitan: stok bibit = bukan 'mati' dan bukan 'ditanam' (sudah jadi pohon), jumlah > 0.
        // Bila pengguna menyebut status tertentu (mis. "yang mati"), status itu yang ditampilkan.
        $stokAktif = fn ($q) => $q->whereNotIn('status', ['mati', 'ditanam'])->where('jumlah', '>', 0);
        $uji  = $this->konteksUji($request);
        $base = $this->queryData(Bibit::class, $uji)
            ->where('user_id', $uid)
            ->when($in['varietas'] ?? null, fn ($q, $x) => $q->where('nama_varietas', 'like', $this->like($x)))
            ->when($in['status'] ?? null, fn ($q, $x) => $q->where('status', $x), $stokAktif);

        $perStatus = (clone $base)
            ->selectRaw('status, SUM(jumlah) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n) => (int) $n);

        $perVarietas = (clone $base)
            ->selectRaw('nama_varietas, status, kondisi, SUM(jumlah) as total')
            ->groupBy('nama_varietas', 'status', 'kondisi')
            ->orderBy('nama_varietas')
            ->limit(50)
            ->get()
            ->map(fn ($r) => [
                'varietas' => $r->nama_varietas,
                'status'   => $r->status,
                'kondisi'  => $r->kondisi,
                'jumlah'   => (int) $r->total,
            ]);

        $mati    = (int) $this->queryData(Bibit::class, $uji)->where('user_id', $uid)->where('status', 'mati')
            ->when($in['varietas'] ?? null, fn ($q, $x) => $q->where('nama_varietas', 'like', $this->like($x)))->sum('jumlah');
        $ditanam = (int) $this->queryData(Bibit::class, $uji)->where('user_id', $uid)->where('status', 'ditanam')
            ->when($in['varietas'] ?? null, fn ($q, $x) => $q->where('nama_varietas', 'like', $this->like($x)))->sum('jumlah');

        return $this->ok([
            'total_semua'       => (int) $perStatus->sum(),           // stok bibit (tanpa yang mati/sudah ditanam) kecuali status dipilih
            'total_tidak_mati'  => (int) $perStatus->except('mati')->sum(),
            'total_mati'        => $mati,
            'total_ditanam'     => $ditanam,
            'status_dipilih'    => $in['status'] ?? null,
            'per_status'        => $perStatus,
            'per_varietas'      => $perVarietas,
            'pengadaan_terakhir' => null,
        ]);
    }

    // ------------------------------------------------------------------
    // Intent: status_pertumbuhan, panduan_perawatan (data pohon) -> modul pertumbuhan
    // GET /api/chatbot/pertumbuhan?kode_pohon=&limit=
    // ------------------------------------------------------------------
    public function pertumbuhan(Request $request): JsonResponse
    {
        $v = Validator::make($request->query(), [
            'kode_pohon' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'fase'       => ['nullable', 'in:vegetatif,generatif,produktif'],
            'limit'      => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_LIMIT],
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first());
        }
        $in    = $v->validated();
        $uid   = $request->user()->id;
        $limit = (int) ($in['limit'] ?? 5);

        $uji   = $this->konteksUji($request);
        $pohon = $this->queryData(PohonDurian::class, $uji)->where('user_id', $uid);

        $perFase = (clone $pohon)->selectRaw('fase, COUNT(*) as total')
            ->groupBy('fase')->pluck('total', 'fase')->map(fn ($n) => (int) $n);
        $perKondisi = (clone $pohon)->selectRaw('kondisi, COUNT(*) as total')
            ->groupBy('kondisi')->pluck('total', 'kondisi')->map(fn ($n) => (int) $n);

        $detail = null;
        if (!empty($in['kode_pohon'])) {
            $p = (clone $pohon)->where('kode_pohon', $in['kode_pohon'])->first();
            if ($p) {
                $detail = [
                    'kode_pohon'   => $p->kode_pohon,
                    'varietas'     => $p->nama_varietas,
                    'fase'         => $p->fase,
                    'kondisi'      => $p->kondisi,
                    'tanggal_tanam' => optional($p->tanggal_tanam)->toDateString(),
                    'umur_hari'    => $p->tanggal_tanam ? (int) $p->tanggal_tanam->diffInDays(now()) : null,
                ];
            }
        }

        $monitoring = $this->queryData(MonitoringPertumbuhan::class, $uji)
            ->with(['pohon' => fn ($q) => $q->when($uji, fn ($x) => $x->hanyaDataUji())
                ->select('id', 'kode_pohon', 'nama_varietas', 'fase')])
            ->where('user_id', $uid)
            ->when(!empty($in['kode_pohon']), function ($q) use ($in, $uid, $uji) {
                $q->whereHas('pohon', fn ($p) => $p->when($uji, fn ($x) => $x->hanyaDataUji())
                    ->where('user_id', $uid)->where('kode_pohon', $in['kode_pohon']));
            })
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn ($m) => [
                'kode_pohon'      => optional($m->pohon)->kode_pohon,
                'varietas'        => optional($m->pohon)->nama_varietas,
                'tanggal'         => optional($m->tanggal)->toDateString(),
                'tinggi_cm'       => $m->tinggi_cm !== null ? (float) $m->tinggi_cm : null,
                'diameter_batang' => $m->diameter_batang !== null ? (float) $m->diameter_batang : null,
                'jumlah_cabang'   => $m->jumlah_cabang,
                'kondisi'         => $m->kondisi,
            ]);

        return $this->ok([
            'total_pohon'  => (int) $perFase->sum(),
            'fase_dipilih' => $in['fase'] ?? null,
            'jumlah_fase_dipilih' => isset($in['fase']) ? (int) ($perFase[$in['fase']] ?? 0) : null,
            'per_fase'     => $perFase,
            'per_kondisi'  => $perKondisi,
            'pohon'        => $detail,
            'monitoring_terbaru' => $monitoring,
        ]);
    }

    // ------------------------------------------------------------------
    // Intent: jadwal -> modul manajemen kebun + jadwal perawatan pohon/bibit
    // GET /api/chatbot/jadwal?status=&rentang=&kata=&limit=
    // ------------------------------------------------------------------
    public function jadwal(Request $request): JsonResponse
    {
        $v = Validator::make($request->query(), [
            'status' => ['nullable', 'in:pending,selesai,batal'],
            'rentang' => ['nullable', 'in:hari_ini,besok,minggu_ini,bulan_ini,terlewat,mendatang,semua'],
            // Boleh beberapa kata alternatif dipisah koma, mis. "pupuk,pemupukan" (maks. 3).
            // Chatbot yang memakai stemming sebaiknya mengirim bentuk stem DAN bentuk aslinya,
            // karena "pemupukan" tidak mengandung potongan "pupuk".
            'kata'   => ['nullable', 'string', 'max:150'],
            'limit'  => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_LIMIT],
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first());
        }
        $in      = $v->validated();
        $uid     = $request->user()->id;
        $status  = $in['status'] ?? 'pending';
        $rentang = $in['rentang'] ?? 'mendatang';
        $limit   = (int) ($in['limit'] ?? self::DEFAULT_LIMIT);
        $terms   = $this->terms($in['kata'] ?? null);

        $today = now()->startOfDay();
        [$from, $to] = match ($rentang) {
            'hari_ini'   => [$today->copy(), $today->copy()],
            'besok'      => [$today->copy()->addDay(), $today->copy()->addDay()],
            'minggu_ini' => [$today->copy(), $today->copy()->endOfWeek()],
            'bulan_ini'  => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'terlewat'   => [null, $today->copy()->subDay()],
            'mendatang'  => [$today->copy(), null],
            default      => [null, null],
        };
        $dir = $rentang === 'terlewat' ? 'desc' : 'asc';

        $uji = $this->konteksUji($request);
        // Relasi objek ikut konteks: jadwal uji menunjuk lahan/pohon/bibit uji.
        $relasi = fn (string $nama, array $kolom) => [$nama => fn ($q) => $q
            ->when($uji, fn ($x) => $x->hanyaDataUji())->select($kolom)];
        // [label sumber, query, kolom aktivitas, kolom tanggal, pengambil nama objek]
        $sources = [
            ['kebun', $this->queryData(JadwalKebun::class, $uji)->with($relasi('lahan', ['id', 'nama_lahan'])),
                'jenis_aktivitas', 'tanggal', fn ($r) => optional($r->lahan)->nama_lahan],
            ['pohon', $this->queryData(JadwalPerawatanPohon::class, $uji)->with($relasi('pohon', ['id', 'kode_pohon'])),
                'jenis_perawatan', 'tanggal_jadwal', fn ($r) => optional($r->pohon)->kode_pohon],
            ['bibit', $this->queryData(JadwalPerawatanBibit::class, $uji)->with($relasi('bibit', ['id', 'kode_bibit'])),
                'jenis_perawatan', 'tanggal_jadwal', fn ($r) => optional($r->bibit)->kode_bibit],
        ];

        $items = collect();
        $total = 0;
        foreach ($sources as [$label, $query, $kolomAktivitas, $kolomTanggal, $objek]) {
            $query->where('user_id', $uid)->where('status', $status);
            if ($terms) {
                $query->where(function ($q) use ($terms, $kolomAktivitas) {
                    foreach ($terms as $t) {
                        $q->orWhere($kolomAktivitas, 'like', $this->like($t));
                    }
                });
            }
            if ($from) {
                $query->where($kolomTanggal, '>=', $from->toDateString());   // kolom bertipe date: tanpa DATE() agar indeks terpakai
            }
            if ($to) {
                // '< hari berikutnya' (bukan '<= hari ini'): tetap benar bila nilai tersimpan berjam (Y-m-d 00:00:00), mis. di SQLite
                $query->where($kolomTanggal, '<', $to->copy()->addDay()->toDateString());
            }

            $total += (clone $query)->count();
            $query->orderBy($kolomTanggal, $dir)->orderBy('id')->limit($limit)->get()
                ->each(function ($r) use ($items, $label, $kolomAktivitas, $kolomTanggal, $objek) {
                    $items->push([
                        'sumber'    => $label,
                        'aktivitas' => $r->{$kolomAktivitas},
                        'objek'     => $objek($r),
                        'tanggal'   => \Illuminate\Support\Carbon::parse($r->{$kolomTanggal})->toDateString(),
                        'status'    => $r->status,
                    ]);
                });
        }

        $items = ($dir === 'desc'
            ? $items->sortByDesc('tanggal')
            : $items->sortBy('tanggal'))->values()->take($limit);

        return $this->ok([
            'filter'  => ['status' => $status, 'rentang' => $rentang, 'kata' => $terms],
            'jumlah_total' => $total,
            'jadwal'  => $items,
        ]);
    }

    // ------------------------------------------------------------------
    // Intent: operasional -> lahan, hasil panen, biaya, stok barang
    // GET /api/chatbot/operasional?bagian=semua|lahan|panen|biaya|stok&batas=
    // ------------------------------------------------------------------
    public function operasional(Request $request): JsonResponse
    {
        $v = Validator::make($request->query(), [
            'bagian' => ['nullable', 'in:semua,lahan,panen,biaya,stok'],
            'batas'  => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first());
        }
        $in     = $v->validated();
        $uid    = $request->user()->id;
        $bagian = $in['bagian'] ?? 'semua';
        $batas  = (float) ($in['batas'] ?? 5);        // portal: stok menipis = jumlah <= 5
        $want   = fn (string $b) => $bagian === 'semua' || $bagian === $b;
        $uji    = $this->konteksUji($request);
        $out    = [];

        if ($want('lahan')) {
            $lahan = $this->queryData(Lahan::class, $uji)->where('user_id', $uid);
            $ag = (clone $lahan)->selectRaw('COUNT(*) as n, COALESCE(SUM(luas_ha), 0) as luas, COALESCE(SUM(jumlah_pohon), 0) as pohon')->first();
            $out['lahan'] = [
                'jumlah_lahan'  => (int) $ag->n,
                'total_luas_ha' => (float) $ag->luas,
                'total_pohon'   => (int) $ag->pohon,
                'per_kondisi'   => (clone $lahan)->selectRaw('kondisi, COUNT(*) as total')
                    ->groupBy('kondisi')->pluck('total', 'kondisi')->map(fn ($n) => (int) $n),
                'daftar'        => (clone $lahan)->orderBy('nama_lahan')->limit(self::DEFAULT_LIMIT)
                    ->get(['nama_lahan', 'luas_ha', 'kondisi', 'jumlah_pohon'])
                    ->map(fn ($l) => [
                        'nama'         => $l->nama_lahan,
                        'luas_ha'      => (float) $l->luas_ha,
                        'kondisi'      => $l->kondisi,
                        'jumlah_pohon' => (int) $l->jumlah_pohon,
                    ]),
            ];
        }

        if ($want('panen')) {
            $panen   = $this->queryData(HasilPanen::class, $uji)->where('user_id', $uid);
            $bulan   = [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
            $tahun   = [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()];
            $terakhir = (clone $panen)->orderByDesc('tanggal_panen')->orderByDesc('id')
                ->first(['varietas', 'jumlah_kg', 'tanggal_panen']);
            // Satu kali baca tabel untuk semua total (sebelumnya 6 query terpisah): SUM bersyarat per periode.
            $ag = (clone $panen)->selectRaw(
                'COALESCE(SUM(jumlah_kg), 0) as kg_total,'
                . ' COALESCE(SUM(jumlah_kg * harga_per_kg), 0) as rp_total,'
                . ' COALESCE(SUM(CASE WHEN tanggal_panen BETWEEN ? AND ? THEN jumlah_kg ELSE 0 END), 0) as kg_bulan,'
                . ' COALESCE(SUM(CASE WHEN tanggal_panen BETWEEN ? AND ? THEN jumlah_kg * harga_per_kg ELSE 0 END), 0) as rp_bulan,'
                . ' COALESCE(SUM(CASE WHEN tanggal_panen BETWEEN ? AND ? THEN jumlah_kg ELSE 0 END), 0) as kg_tahun,'
                . ' COALESCE(SUM(CASE WHEN tanggal_panen BETWEEN ? AND ? THEN jumlah_kg * harga_per_kg ELSE 0 END), 0) as rp_tahun',
                [...$bulan, ...$bulan, ...$tahun, ...$tahun]
            )->first();
            $out['panen'] = [
                'kg_total'     => (float) $ag->kg_total,
                'pendapatan_total' => (float) $ag->rp_total,
                'pendapatan_bulan_ini' => (float) $ag->rp_bulan,
                'kg_bulan_ini' => (float) $ag->kg_bulan,
                'kg_tahun_ini' => (float) $ag->kg_tahun,
                'pendapatan_tahun_ini' => (float) $ag->rp_tahun,
                'per_varietas_tahun_ini' => (clone $panen)->whereBetween('tanggal_panen', $tahun)
                    ->selectRaw('varietas, SUM(jumlah_kg) as kg')->groupBy('varietas')->orderByDesc('kg')->limit(10)
                    ->get()->map(fn ($r) => ['varietas' => $r->varietas, 'kg' => (float) $r->kg]),
                'panen_terakhir' => $terakhir ? [
                    'varietas' => $terakhir->varietas,
                    'jumlah_kg' => (float) $terakhir->jumlah_kg,
                    'tanggal'  => optional($terakhir->tanggal_panen)->toDateString(),
                ] : null,
            ];
        }

        if ($want('biaya')) {
            $biaya = $this->queryData(BiayaOperasional::class, $uji)->where('user_id', $uid);
            $ini   = [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
            $lalu  = [now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                      now()->subMonthNoOverflow()->endOfMonth()->toDateString()];
            $ag = (clone $biaya)->selectRaw(
                'COALESCE(SUM(jumlah), 0) as semua,'
                . ' COALESCE(SUM(CASE WHEN tanggal BETWEEN ? AND ? THEN jumlah ELSE 0 END), 0) as ini,'
                . ' COALESCE(SUM(CASE WHEN tanggal BETWEEN ? AND ? THEN jumlah ELSE 0 END), 0) as lalu',
                [...$ini, ...$lalu]
            )->first();
            $out['biaya'] = [
                'total_semua'      => (float) $ag->semua,
                'total_bulan_ini'  => (float) $ag->ini,
                'total_bulan_lalu' => (float) $ag->lalu,
                'terbesar_bulan_ini' => (clone $biaya)->whereBetween('tanggal', $ini)
                    ->selectRaw('jenis_biaya, SUM(jumlah) as total')->groupBy('jenis_biaya')
                    ->orderByDesc('total')->limit(5)->get()
                    ->map(fn ($r) => ['jenis' => $r->jenis_biaya, 'total' => (float) $r->total]),
            ];
        }

        if ($want('stok')) {
            $stok = $this->queryData(StokBarang::class, $uji)->where('user_id', $uid);
            $ag = (clone $stok)->selectRaw('COUNT(*) as n, COALESCE(SUM(jumlah * COALESCE(harga_satuan, 0)), 0) as nilai')->first();
            $out['stok_barang'] = [
                'jumlah_jenis' => (int) $ag->n,
                'total_nilai'  => (float) $ag->nilai,
                'batas_menipis' => $batas,
                'menipis' => (clone $stok)->where('jumlah', '<=', $batas)->orderBy('jumlah')->limit(self::DEFAULT_LIMIT)
                    ->get(['nama_barang', 'kategori', 'jumlah', 'satuan'])
                    ->map(fn ($s) => [
                        'nama'     => $s->nama_barang,
                        'kategori' => $s->kategori,
                        'jumlah'   => (float) $s->jumlah,
                        'satuan'   => $s->satuan,
                    ]),
            ];
        }

        return $this->ok($out);
    }

    // ------------------------------------------------------------------
    // Intent: harga_produk, stok_produk -> modul marketplace
    // GET /api/chatbot/produk?q=&kategori=&tipe_produk=&stok=&milik_saya=&limit=
    // Boleh diakses role pekebun dan user (data produk memang publik di marketplace).
    // ------------------------------------------------------------------
    public function produk(Request $request): JsonResponse
    {
        $v = Validator::make($request->query(), [
            'q'           => ['nullable', 'string', 'max:100'],
            'tipe_produk' => ['nullable', 'in:ready_stock,booking_panen'],
            'kategori'    => ['nullable', 'in:buah-durian,bibit-durian,produk-turunan-durian'],
            'stok'        => ['nullable', 'in:habis,menipis,tersedia'],
            'milik_saya'  => ['nullable', 'boolean'],
            'urut'        => ['nullable', 'in:termurah,termahal,terbaru'],
            'limit'       => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_LIMIT],
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first());
        }
        $in    = $v->validated();
        $user  = $request->user();
        $limit = (int) ($in['limit'] ?? self::DEFAULT_LIMIT);

        $mine = filter_var($in['milik_saya'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($mine && $user->role !== 'pekebun' && $user->role !== 'petani') {
            return $this->fail('Filter milik_saya hanya untuk pekebun.', 403);
        }

        // Konteks uji: hanya produk contoh MILIK akun uji terkonfigurasi
        // (is_data_uji + user_id persis konfigurasi; produk contoh akun
        // berpenanda lain tidak ikut terbaca, tidak dicampur marketplace
        // nyata); konteks biasa: global scope menyembunyikan produk uji.
        $uji   = $this->konteksUji($request);
        $query = $this->queryData(Produk::class, $uji)->with('user:id,name')
            ->when($uji, fn ($q) => $q->where('user_id',
                ChatbotUjiKonteks::idTerkonfigurasi()));
        if ($mine) {
            $query->where('user_id', $user->id);
        }
        if (!empty($in['q'])) {
            foreach (array_slice(preg_split('/\s+/', trim($in['q'])), 0, 4) as $kata) {   // setiap kata harus ada di nama ("pupuk durian" cocok "Pupuk Organik Durian")
                $query->where('nama_produk', 'like', $this->like($kata));
            }
        }
        if (!empty($in['kategori'])) {      // "harga durian" = buah durian, bukan pupuk/bibit/olahan yang namanya memuat kata durian
            $query->whereHas('kategoriProduk', fn ($k) => $k->where('slug', $in['kategori']));
        }
        if (!empty($in['tipe_produk'])) {
            if ($in['tipe_produk'] === 'ready_stock') {
                $query->where(fn ($q) => $q->where('tipe_produk', 'ready_stock')->orWhereNull('tipe_produk'));
            } else {
                $query->where('tipe_produk', 'booking_panen');
            }
        }
        match ($in['stok'] ?? null) {
            'habis'    => $query->where('stok', '<=', 0),
            'menipis'  => $query->where('stok', '>', 0)->where('stok', '<=', 5),
            'tersedia' => $query->where('stok', '>', 0),
            default    => null,
        };

        $total = (clone $query)->count();
        match ($in['urut'] ?? 'terbaru') {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default    => $query->orderByDesc('id'),
        };

        $produk = $query->limit($limit)->get()->map(fn ($p) => [
            'id'             => $p->id,
            'nama_produk'    => $p->nama_produk,
            'kategori'       => optional($p->kategoriProduk)->nama_kategori,
            'harga'          => (float) $p->harga,
            'satuan'         => $p->satuan ?: 'pcs',
            'stok'           => (int) $p->stok,
            'tipe_produk'    => $p->tipe_produk ?: 'ready_stock',
            'estimasi_panen' => $p->estimasi_panen,
            'penjual'        => optional($p->user)->name,
        ]);

        return $this->ok(['jumlah_total' => $total, 'produk' => $produk]);
    }

    // ------------------------------------------------------------------
    // Intent: identifikasi_gejala, panduan_umum_penyakit -> modul hama & penyakit
    // Modul belum tersedia: kembalikan jawaban terstruktur agar chatbot tidak error.
    // GET /api/chatbot/hama-penyakit
    // ------------------------------------------------------------------
    public function hamaPenyakit(Request $request): JsonResponse
    {
        return $this->ok([
            'tersedia' => false,
            'pesan'    => 'Modul hama dan penyakit belum tersedia pada sistem ini.',
        ]);
    }

    // ------------------------------------------------------------------
    // Knowledge base & pemetaan intent -> endpoint (bukan data milik pengguna)
    // GET /api/chatbot/knowledge/{intent}   GET /api/chatbot/mapping
    // ------------------------------------------------------------------
    public function knowledge(string $intent): JsonResponse
    {
        if (!preg_match('/^[a-z_]{1,50}$/', $intent)) {
            return $this->fail('Nama intent tidak valid.');
        }
        $kb = ChatbotIntent::where('nama_intent', $intent)->first()?->knowledgeBase;
        if (!$kb) {
            return $this->fail('Knowledge base untuk intent ini belum diisi.', 404);
        }

        return $this->ok(['intent' => $intent, 'jawaban' => $kb->jawaban, 'sumber_referensi' => $kb->sumber_referensi]);
    }

    public function mapping(): JsonResponse
    {
        $rows = ChatbotIntent::with('mapping')->whereHas('mapping')->orderBy('nama_intent')->get()
            ->map(fn ($i) => ['intent' => $i->nama_intent, 'sumber_data' => $i->mapping->sumber_data, 'endpoint' => $i->mapping->endpoint]);

        return $this->ok(['mapping' => $rows->values()->all()]);
    }

    // ------------------------------------------------------------------
    // Util
    // ------------------------------------------------------------------

    /** Bungkus kata untuk LIKE '%kata%' dengan meng-escape wildcard (% _ \). */
    private function like(string $value): string
    {
        return '%' . addcslashes($value, '\\%_') . '%';
    }

    /** Pecah "a,b,c" menjadi maksimal 3 kata kunci bersih (masing-masing maks. 50 karakter). */
    private function terms(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $parts = array_map(fn ($t) => mb_substr(trim($t), 0, 50), explode(',', $raw));

        return array_slice(array_values(array_unique(array_filter($parts, fn ($t) => $t !== ''))), 0, 3);
    }

    private function ok(array $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data])
            ->header('Cache-Control', 'no-store');
    }

    private function fail(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status)
            ->header('Cache-Control', 'no-store');
    }
}
