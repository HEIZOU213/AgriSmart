<?php

namespace App\Http\Controllers\MNJ;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BiayaOperasional;
use App\Models\HasilPanen;
use App\Models\InformasiCuaca;
use App\Models\JadwalKebun;
use App\Models\Lahan;
use App\Models\PohonDurian;
use App\Models\StokBarang;
use App\Services\MnjAuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MnjManajemenController extends Controller
{
    private function menuItems(): array
    {
        return [
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
                'label' => 'Dashboard',
                'route' => 'portal.manajemen.dashboard',
                'match' => 'portal.manajemen.dashboard',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>',
                'label' => 'Data Lahan',
                'route' => 'portal.manajemen.lahan.index',
                'match' => 'portal.manajemen.lahan.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
                'label' => 'Persediaan Kebun',
                'route' => 'portal.manajemen.stok.index',
                'match' => 'portal.manajemen.stok.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
                'label' => 'Hasil Panen',
                'route' => 'portal.manajemen.panen.index',
                'match' => 'portal.manajemen.panen.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
                'label' => 'Jadwal Tanam & Panen',
                'route' => 'portal.manajemen.jadwal.index',
                'match' => 'portal.manajemen.jadwal.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                'label' => 'Biaya Operasional',
                'route' => 'portal.manajemen.biaya.index',
                'match' => 'portal.manajemen.biaya.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>',
                'label' => 'Informasi Cuaca',
                'route' => 'portal.manajemen.cuaca.index',
                'match' => 'portal.manajemen.cuaca.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                'label' => 'Laporan',
                'route' => 'portal.manajemen.laporan',
                'match' => 'portal.manajemen.laporan*',
            ],
        ];
    }

    private function varietasList(): array
    {
        return [
            'Musang King (D197)',
            'Duri Hitam / Ochee (D200)',
            'Bawor Banyumas',
            'Super Tembaga Bangka',
            'Montong Kani',
            'Petruk Jepara',
            'Namlung / Cumasi',
            'Matahari',
            'Pelangi Papua',
        ];
    }

    private function satuanPanenList(): array
    {
        return [
            'Kg'        => 'Kilogram (Kg)',
            'Buah'      => 'Buah',
            'Kuintal'   => 'Kuintal',
            'Keranjang' => 'Keranjang',
        ];
    }

    private function kualitasPanenList(): array
    {
        return [
            'Super (Grade A)'  => 'Super (Grade A)',
            'Baik (Grade B)'   => 'Baik (Grade B)',
            'Sedang (Grade C)' => 'Sedang (Grade C)',
        ];
    }

    private function kategoriBiayaList(): array
    {
        return [
            'Pupuk & Nutrisi',
            'Pestisida & Obat',
            'Tenaga Kerja',
            'Peralatan & Sarana',
            'Irigasi & Bahan Bakar',
            'Lainnya',
        ];
    }

    private function kondisiCuacaList(): array
    {
        return [
            'Cerah'         => 'Cerah',
            'Cerah Berawan' => 'Cerah Berawan',
            'Berawan'       => 'Berawan',
            'Mendung'       => 'Mendung',
            'Berkabut'      => 'Berkabut',
            'Gerimis'       => 'Gerimis',
            'Hujan Ringan'  => 'Hujan Ringan',
            'Hujan Sedang'  => 'Hujan Sedang',
            'Hujan Lebat'   => 'Hujan Lebat',
            'Badai Petir'   => 'Badai Petir',
        ];
    }

    private function lokasiCuacaPresets(): array
    {
        return [
            ['label' => 'Kabupaten Bengkalis (Pusat)', 'lat' => 1.4796, 'lon' => 102.1167],
            ['label' => 'Desa Jangkang, Kec. Bantan (HS Farm)', 'lat' => 1.5312, 'lon' => 102.2145],
            ['label' => 'Desa Resam Lapis, Kec. Bantan (Wak Don)', 'lat' => 1.5095, 'lon' => 102.1920],
            ['label' => 'Pekanbaru, Riau', 'lat' => 0.5071, 'lon' => 101.4478],
        ];
    }

    private function ownedLahanRule(): array
    {
        return [
            'nullable',
            'integer',
            Rule::exists('lahan', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
        ];
    }

    public function dashboard(Request $request)
    {
        $userId = Auth::id();
        $today = now()->toDateString();

        $totalBiaya = (float) BiayaOperasional::where('user_id', $userId)->sum('jumlah');
        $biayaBulanIni = (float) BiayaOperasional::where('user_id', $userId)
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');

        $stokHabis = StokBarang::where('user_id', $userId)->where('jumlah', '<=', 0)->count();
        $stokMenipisCount = StokBarang::where('user_id', $userId)->where('jumlah', '>', 0)->where('jumlah', '<=', 5)->count();

        $jadwalTanamMendatang = JadwalKebun::where('user_id', $userId)
            ->where('status', 'pending')
            ->where(function ($q) use ($today) {
                $q->whereDate('tanggal_tanam', '>=', $today)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->whereNull('tanggal_tanam')->whereDate('tanggal', '>=', $today);
                    });
            })
            ->count();

        $jadwalPanenMendatang = JadwalKebun::where('user_id', $userId)
            ->where('status', 'pending')
            ->whereNotNull('tanggal_panen')
            ->whereDate('tanggal_panen', '>=', $today)
            ->count();

        $stats = [
            'total_lahan'            => Lahan::where('user_id', $userId)->count(),
            'total_luas_ha'          => (float) Lahan::where('user_id', $userId)->sum('luas_ha'),
            'total_pohon'            => PohonDurian::where('user_id', $userId)->count(),
            'total_stok_item'        => StokBarang::where('user_id', $userId)->count(),
            'stok_habis'             => $stokHabis,
            'stok_menipis'           => $stokMenipisCount,
            'persediaan_hampir_habis'=> $stokHabis + $stokMenipisCount,
            'total_panen_kg'         => (float) HasilPanen::where('user_id', $userId)->sum('jumlah_kg'),
            'total_biaya'            => $totalBiaya,
            'biaya_bulan_ini'        => $biayaBulanIni,
            'pendapatan_panen'       => (float) (HasilPanen::where('user_id', $userId)
                ->whereMonth('tanggal_panen', now()->month)
                ->whereYear('tanggal_panen', now()->year)
                ->selectRaw('SUM(jumlah_kg * COALESCE(harga_per_kg, 0)) as total')
                ->value('total') ?? 0),
            'jadwal_pending'         => JadwalKebun::where('user_id', $userId)->where('status', 'pending')->count(),
            'jadwal_tanam_mendatang' => $jadwalTanamMendatang,
            'jadwal_panen_mendatang' => $jadwalPanenMendatang,
            'total_cuaca'            => Schema::hasTable('informasi_cuaca')
                ? InformasiCuaca::where('user_id', $userId)->count()
                : 0,
        ];

        // Grafik 6 Bulan Terakhir: Hasil Panen (Kg) & Biaya Operasional (Rp)
        $bulanNama = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $start6Bulan = now()->subMonthsNoOverflow(5)->startOfMonth();

        $panen6BulanRaw = HasilPanen::where('user_id', $userId)
            ->whereDate('tanggal_panen', '>=', $start6Bulan->toDateString())
            ->get(['tanggal_panen', 'jumlah_kg'])
            ->groupBy(fn ($item) => optional($item->tanggal_panen)->format('Y-m'));

        $biaya6BulanRaw = BiayaOperasional::where('user_id', $userId)
            ->whereDate('tanggal', '>=', $start6Bulan->toDateString())
            ->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($item) => optional($item->tanggal)->format('Y-m'));

        $chartPanen6Bulan = [];
        $chartBiaya6Bulan = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonthsNoOverflow($i);
            $ym = $dt->format('Y-m');
            $lbl = $bulanNama[(int) $dt->format('n')] ?? $dt->format('M');
            $kg = isset($panen6BulanRaw[$ym]) ? (float) $panen6BulanRaw[$ym]->sum('jumlah_kg') : 0.0;
            $rp = isset($biaya6BulanRaw[$ym]) ? (float) $biaya6BulanRaw[$ym]->sum('jumlah') : 0.0;

            $chartPanen6Bulan[] = ['ym' => $ym, 'label' => $lbl, 'total' => $kg];
            $chartBiaya6Bulan[] = ['ym' => $ym, 'label' => $lbl, 'total' => $rp];
        }

        $maxPanenChart = max(array_column($chartPanen6Bulan, 'total') ?: [0]);
        $maxBiayaChart = max(array_column($chartBiaya6Bulan, 'total') ?: [0]);

        $jadwalMendatang = JadwalKebun::where('user_id', $userId)
            ->where('status', 'pending')
            ->with('lahan')
            ->orderBy('tanggal')
            ->take(5)
            ->get();

        $panenTerbaru = HasilPanen::where('user_id', $userId)
            ->with(['lahan', 'pohon'])
            ->latest('tanggal_panen')
            ->take(5)
            ->get();

        $lahanList = Lahan::where('user_id', $userId)
            ->withCount(['stokBarang', 'panen', 'jadwal', 'biayaOperasional', 'informasiCuaca'])
            ->take(6)
            ->get();

        $stokMenipis = StokBarang::where('user_id', $userId)
            ->with('lahan')
            ->where('jumlah', '<=', 5)
            ->take(6)
            ->get();

        $cuacaTerkini = Schema::hasTable('informasi_cuaca')
            ? InformasiCuaca::where('user_id', $userId)
                ->with('lahan')
                ->latest('tanggal')
                ->latest('id')
                ->first()
            : null;

        if (!$cuacaTerkini) {
            [$lat, $lon] = $this->resolveWeatherCoords($request);
            $liveWeather = $this->fetchOpenMeteoWeather($lat, $lon);
            if ($liveWeather) {
                $cuacaTerkini = new InformasiCuaca([
                    'user_id'         => $userId,
                    'tanggal'         => $liveWeather['current']['tanggal'],
                    'suhu'            => $liveWeather['current']['suhu'],
                    'kondisi_cuaca'   => $liveWeather['current']['kondisi_cuaca'],
                    'kelembaban'      => $liveWeather['current']['kelembaban'],
                    'kecepatan_angin' => $liveWeather['current']['kecepatan_angin'],
                    'sumber'          => 'open-meteo',
                    'catatan'         => "Data live API Open-Meteo (Lat: {$lat}, Lon: {$lon})",
                ]);
            }
        }

        $aktivitasTerbaru = Schema::hasTable('audit_logs')
            ? AuditLog::where('user_id', $userId)
                ->latest('waktu')
                ->latest('id')
                ->take(6)
                ->get()
            : collect();

        $hashChainStatus = Schema::hasTable('audit_logs')
            ? MnjAuditLogService::verifyHashChain($userId)
            : null;

        return view('mnj.mnj_dashboard', [
            'menuItems'        => $this->menuItems(),
            'stats'            => $stats,
            'chartPanen6Bulan' => $chartPanen6Bulan,
            'chartBiaya6Bulan' => $chartBiaya6Bulan,
            'maxPanenChart'    => $maxPanenChart > 0 ? $maxPanenChart : 1,
            'maxBiayaChart'    => $maxBiayaChart > 0 ? $maxBiayaChart : 1,
            'jadwalMendatang'  => $jadwalMendatang,
            'panenTerbaru'     => $panenTerbaru,
            'lahanList'        => $lahanList,
            'lahanSummary'     => $lahanList,
            'stokMenipis'      => $stokMenipis,
            'cuacaTerkini'     => $cuacaTerkini,
            'rekomendasiCuaca' => $this->buildWeatherRecommendation($cuacaTerkini),
            'aktivitasTerbaru' => $aktivitasTerbaru,
            'hashChainStatus'  => $hashChainStatus,
        ]);
    }

    // ── Audit Log Hash Chain (MNJ) ───────────────────────────────
    public function aktivitasIndex(Request $request)
    {
        $userId = Auth::id();
        $query = AuditLog::where('user_id', $userId);

        if ($request->filled('modul')) {
            $query->where('modul', $request->input('modul'));
        }
        if ($request->filled('aktivitas')) {
            $query->where('aktivitas', $request->input('aktivitas'));
        } elseif ($request->filled('jenis_aktivitas')) {
            $query->where('aktivitas', $request->input('jenis_aktivitas'));
        }

        $logs = $query->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $chainVerification = MnjAuditLogService::verifyHashChain($userId);

        return view('mnj.mnj_aktivitas', [
            'menuItems'         => $this->menuItems(),
            'logs'              => $logs,
            'chainVerification' => $chainVerification,
            'mnjModulOptions'   => MnjAuditLogService::MNJ_MODULS,
        ]);
    }

    public function aktivitasVerifikasi()
    {
        $result = MnjAuditLogService::verifyHashChain(Auth::id());

        $message = $result['is_valid']
            ? "Verifikasi Hash Chain SHA-256 Valid ({$result['valid_count']} dari {$result['total_checked']} catatan log utuh)."
            : "PERINGATAN: Hash Chain Broken terdeteksi pada {$result['broken_count']} catatan log (dimulai dari Log #{$result['first_broken_id']}).";

        return redirect()
            ->route('portal.manajemen.aktivitas')
            ->with('hash_chain_verified', $result)
            ->with($result['is_valid'] ? 'success' : 'error', $message);
    }

    // ── Lahan ────────────────────────────────────────────────────
    public function lahanIndex(Request $request)
    {
        $query = Lahan::where('user_id', Auth::id())
            ->withCount(['stokBarang', 'panen', 'jadwal', 'biayaOperasional', 'informasiCuaca']);

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('nama_lahan', 'like', "%{$term}%")
                  ->orWhere('lokasi', 'like', "%{$term}%");
            });
        }

        $lahan = $query->latest()->paginate(12)->withQueryString();

        return view('mnj.mnj_lahan.index', [
            'menuItems' => $this->menuItems(),
            'lahan'     => $lahan,
            'search'    => $request->input('search', ''),
        ]);
    }

    public function lahanCreate()
    {
        return view('mnj.mnj_lahan.create', ['menuItems' => $this->menuItems()]);
    }

    public function lahanStore(Request $request)
    {
        $data = $request->validate([
            'nama_lahan'   => 'required|string|max:150',
            'luas_ha'      => 'required|numeric|min:0',
            'lokasi'       => 'nullable|string|max:300',
            'kondisi'      => 'required|in:baik,sedang,buruk',
            'jumlah_pohon' => 'nullable|integer|min:0',
            'catatan'      => 'nullable|string',
        ]);
        $data['jumlah_pohon'] = $data['jumlah_pohon'] ?? 0; // kolom tidak boleh null
        $data['user_id'] = Auth::id();
        Lahan::create($data);
        return redirect()->route('portal.manajemen.lahan.index')->with('success', 'Data lahan berhasil ditambahkan.');
    }

    public function lahanEdit(Lahan $lahan)
    {
        abort_if($lahan->user_id !== Auth::id(), 403);
        return view('mnj.mnj_lahan.edit', ['menuItems' => $this->menuItems(), 'lahan' => $lahan]);
    }

    public function lahanUpdate(Request $request, Lahan $lahan)
    {
        abort_if($lahan->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'nama_lahan'   => 'required|string|max:150',
            'luas_ha'      => 'required|numeric|min:0',
            'lokasi'       => 'nullable|string|max:300',
            'kondisi'      => 'required|in:baik,sedang,buruk',
            'jumlah_pohon' => 'nullable|integer|min:0',
            'catatan'      => 'nullable|string',
        ]);
        $data['jumlah_pohon'] = $data['jumlah_pohon'] ?? 0; // kolom tidak boleh null
        $lahan->update($data);
        return redirect()->route('portal.manajemen.lahan.index')->with('success', 'Data lahan diperbarui.');
    }

    public function lahanDestroy(Lahan $lahan)
    {
        abort_if($lahan->user_id !== Auth::id(), 403);
        $lahan->delete();
        return back()->with('success', 'Data lahan dihapus.');
    }

    // ── Persediaan Kebun (Stok Barang) ───────────────────────────
    public function stokIndex(Request $request)
    {
        $userId = Auth::id();
        $query = StokBarang::where('user_id', $userId)->with('lahan');

        if ($request->filled('lahan_id')) {
            $query->where('lahan_id', $request->input('lahan_id'));
        }

        $stok = $query->latest()->paginate(15)->withQueryString();
        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();

        return view('mnj.mnj_stok.index', [
            'menuItems' => $this->menuItems(),
            'stok'      => $stok,
            'lahanList' => $lahanList,
        ]);
    }

    public function stokCreate()
    {
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_stok.create', [
            'menuItems' => $this->menuItems(),
            'lahanList' => $lahanList,
        ]);
    }

    public function stokStore(Request $request)
    {
        $data = $request->validate([
            'lahan_id'     => $this->ownedLahanRule(),
            'nama_barang'  => 'required|string|max:150',
            'kategori'     => 'required|string|max:100',
            'jumlah'       => 'required|numeric|min:0',
            'satuan'       => 'required|string|max:30',
            'harga_satuan' => 'nullable|numeric|min:0',
            'catatan'      => 'nullable|string',
        ]);
        $data['user_id'] = Auth::id();
        StokBarang::create($data);
        return redirect()->route('portal.manajemen.stok.index')->with('success', 'Persediaan kebun berhasil ditambahkan.');
    }

    public function stokEdit(StokBarang $stok)
    {
        abort_if($stok->user_id !== Auth::id(), 403);
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_stok.edit', [
            'menuItems' => $this->menuItems(),
            'stok'      => $stok,
            'lahanList' => $lahanList,
        ]);
    }

    public function stokUpdate(Request $request, StokBarang $stok)
    {
        abort_if($stok->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'lahan_id'     => $this->ownedLahanRule(),
            'nama_barang'  => 'required|string|max:150',
            'kategori'     => 'required|string|max:100',
            'jumlah'       => 'required|numeric|min:0',
            'satuan'       => 'required|string|max:30',
            'harga_satuan' => 'nullable|numeric|min:0',
            'catatan'      => 'nullable|string',
        ]);
        $stok->update($data);
        return redirect()->route('portal.manajemen.stok.index')->with('success', 'Persediaan kebun diperbarui.');
    }

    public function stokDestroy(StokBarang $stok)
    {
        abort_if($stok->user_id !== Auth::id(), 403);
        $stok->delete();
        return back()->with('success', 'Persediaan kebun dihapus.');
    }

    // ── Hasil Panen ──────────────────────────────────────────────
    public function panenIndex(Request $request)
    {
        $userId = Auth::id();
        $query = HasilPanen::where('user_id', $userId)->with(['lahan', 'pohon']);

        if ($request->filled('lahan_id')) {
            $query->where('lahan_id', $request->input('lahan_id'));
        }

        $panen = $query->latest('tanggal_panen')->paginate(15)->withQueryString();
        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();

        return view('mnj.mnj_panen.index', [
            'menuItems' => $this->menuItems(),
            'panen'     => $panen,
            'lahanList' => $lahanList,
        ]);
    }

    public function panenCreate()
    {
        $userId = Auth::id();
        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();
        $pohonList = PohonDurian::where('user_id', $userId)
            ->with('lahan')
            ->orderByRaw("CASE WHEN fase = 'produktif' THEN 1 WHEN fase = 'generatif' THEN 2 ELSE 3 END")
            ->get();

        return view('mnj.mnj_panen.create', [
            'menuItems'    => $this->menuItems(),
            'lahanList'    => $lahanList,
            'pohonList'    => $pohonList,
            'varietasList' => $this->varietasList(),
            'satuanList'   => $this->satuanPanenList(),
            'kualitasList' => $this->kualitasPanenList(),
        ]);
    }

    public function panenStore(Request $request)
    {
        $data = $request->validate([
            'lahan_id'      => $this->ownedLahanRule(),
            'pohon_id'      => [
                'nullable',
                'integer',
                Rule::exists('pohon_durian', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'varietas'      => 'required|string|max:100',
            'jumlah_kg'     => 'required|numeric|min:0',
            'satuan'        => 'nullable|string|max:30',
            'kualitas'      => 'nullable|string|max:50',
            'harga_per_kg'  => 'nullable|numeric|min:0',
            'tanggal_panen' => 'required|date',
            'catatan'       => 'nullable|string',
        ]);

        if ($request->filled('pohon_id')) {
            $pohon = PohonDurian::where('id', $request->pohon_id)->where('user_id', Auth::id())->first();
            if ($pohon) {
                if (empty($data['lahan_id']) && $pohon->lahan_id) {
                    $data['lahan_id'] = $pohon->lahan_id;
                }
                if (empty($data['varietas'])) {
                    $data['varietas'] = $pohon->nama_varietas;
                }
            }
        }

        $data['satuan'] = !empty($data['satuan']) ? $data['satuan'] : 'Kg';
        $data['user_id'] = Auth::id();
        HasilPanen::create($data);
        return redirect()->route('portal.manajemen.panen.index')->with('success', 'Hasil panen berhasil dicatat.');
    }

    public function panenEdit(HasilPanen $panen)
    {
        abort_if($panen->user_id !== Auth::id(), 403);
        $userId = Auth::id();
        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();
        $pohonList = PohonDurian::where('user_id', $userId)->with('lahan')->get();

        return view('mnj.mnj_panen.edit', [
            'menuItems'    => $this->menuItems(),
            'panen'        => $panen,
            'lahanList'    => $lahanList,
            'pohonList'    => $pohonList,
            'varietasList' => $this->varietasList(),
            'satuanList'   => $this->satuanPanenList(),
            'kualitasList' => $this->kualitasPanenList(),
        ]);
    }

    public function panenUpdate(Request $request, HasilPanen $panen)
    {
        abort_if($panen->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'lahan_id'      => $this->ownedLahanRule(),
            'pohon_id'      => [
                'nullable',
                'integer',
                Rule::exists('pohon_durian', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'varietas'      => 'required|string|max:100',
            'jumlah_kg'     => 'required|numeric|min:0',
            'satuan'        => 'nullable|string|max:30',
            'kualitas'      => 'nullable|string|max:50',
            'harga_per_kg'  => 'nullable|numeric|min:0',
            'tanggal_panen' => 'required|date',
            'catatan'       => 'nullable|string',
        ]);
        $data['satuan'] = !empty($data['satuan']) ? $data['satuan'] : ($panen->satuan ?: 'Kg');
        $panen->update($data);
        return redirect()->route('portal.manajemen.panen.index')->with('success', 'Data panen berhasil diperbarui.');
    }

    public function panenDestroy(HasilPanen $panen)
    {
        abort_if($panen->user_id !== Auth::id(), 403);
        $panen->delete();
        return back()->with('success', 'Data panen dihapus.');
    }

    // ── Biaya Operasional ────────────────────────────────────────
    public function biayaIndex(Request $request)
    {
        $userId = Auth::id();
        $query = BiayaOperasional::where('user_id', $userId)->with('lahan');

        if ($request->filled('lahan_id')) {
            $query->where('lahan_id', $request->input('lahan_id'));
        }

        $biaya = $query->latest('tanggal')->paginate(15)->withQueryString();
        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();

        return view('mnj.mnj_biaya.index', [
            'menuItems' => $this->menuItems(),
            'biaya'     => $biaya,
            'lahanList' => $lahanList,
        ]);
    }

    public function biayaCreate()
    {
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_biaya.create', [
            'menuItems'         => $this->menuItems(),
            'lahanList'         => $lahanList,
            'kategoriBiayaList' => $this->kategoriBiayaList(),
        ]);
    }

    public function biayaStore(Request $request)
    {
        $data = $request->validate([
            'lahan_id'       => $this->ownedLahanRule(),
            'kategori_biaya' => 'nullable|string|max:100',
            'jenis_biaya'    => 'required_without:kategori_biaya|nullable|string|max:150',
            'jumlah'         => 'required|numeric|min:0',
            'tanggal'        => 'required|date',
            'catatan'        => 'nullable|string',
        ]);
        $data['kategori_biaya'] = !empty($data['kategori_biaya']) ? $data['kategori_biaya'] : $data['jenis_biaya'];
        $data['jenis_biaya'] = !empty($data['jenis_biaya']) ? $data['jenis_biaya'] : $data['kategori_biaya'];
        $data['user_id'] = Auth::id();
        BiayaOperasional::create($data);
        return redirect()->route('portal.manajemen.biaya.index')->with('success', 'Biaya operasional berhasil dicatat.');
    }

    public function biayaEdit(BiayaOperasional $biaya)
    {
        abort_if($biaya->user_id !== Auth::id(), 403);
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_biaya.edit', [
            'menuItems'         => $this->menuItems(),
            'biaya'             => $biaya,
            'lahanList'         => $lahanList,
            'kategoriBiayaList' => $this->kategoriBiayaList(),
        ]);
    }

    public function biayaUpdate(Request $request, BiayaOperasional $biaya)
    {
        abort_if($biaya->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'lahan_id'       => $this->ownedLahanRule(),
            'kategori_biaya' => 'nullable|string|max:100',
            'jenis_biaya'    => 'required_without:kategori_biaya|nullable|string|max:150',
            'jumlah'         => 'required|numeric|min:0',
            'tanggal'        => 'required|date',
            'catatan'        => 'nullable|string',
        ]);
        $data['kategori_biaya'] = !empty($data['kategori_biaya']) ? $data['kategori_biaya'] : $data['jenis_biaya'];
        $data['jenis_biaya'] = !empty($data['jenis_biaya']) ? $data['jenis_biaya'] : $data['kategori_biaya'];
        $biaya->update($data);
        return redirect()->route('portal.manajemen.biaya.index')->with('success', 'Biaya operasional berhasil diperbarui.');
    }

    public function biayaDestroy(BiayaOperasional $biaya)
    {
        abort_if($biaya->user_id !== Auth::id(), 403);
        $biaya->delete();
        return back()->with('success', 'Data biaya dihapus.');
    }

    // ── Jadwal Tanam & Panen (Jadwal Kebun) ─────────────────────
    public function jadwalIndex(Request $request)
    {
        $userId = Auth::id();
        $query = JadwalKebun::where('user_id', $userId)->with('lahan');

        if ($request->filled('lahan_id')) {
            $query->where('lahan_id', $request->input('lahan_id'));
        }

        $jadwal = $query->orderBy('tanggal')->paginate(15)->withQueryString();
        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();

        return view('mnj.mnj_jadwal.index', [
            'menuItems' => $this->menuItems(),
            'jadwal'    => $jadwal,
            'lahanList' => $lahanList,
        ]);
    }

    public function jadwalCreate()
    {
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_jadwal.create', [
            'menuItems'    => $this->menuItems(),
            'lahanList'    => $lahanList,
            'varietasList' => $this->varietasList(),
        ]);
    }

    public function jadwalStore(Request $request)
    {
        $data = $request->validate([
            'lahan_id'        => $this->ownedLahanRule(),
            'varietas_durian' => 'nullable|string|max:100',
            'tanggal_tanam'   => 'nullable|date',
            'tanggal_panen'   => 'nullable|date|after_or_equal:tanggal_tanam',
            'jenis_aktivitas' => 'required_without:varietas_durian|nullable|string|max:150',
            'tanggal'         => 'nullable|date',
            'catatan'         => 'nullable|string',
        ]);

        if (empty($data['tanggal'])) {
            $data['tanggal'] = $data['tanggal_tanam'] ?? $data['tanggal_panen'] ?? now()->toDateString();
        }
        if (empty($data['jenis_aktivitas'])) {
            $data['jenis_aktivitas'] = 'Tanam & Panen ' . ($data['varietas_durian'] ?? 'Durian');
        }

        $data['user_id'] = Auth::id();
        $data['status'] = 'pending';
        JadwalKebun::create($data);
        return redirect()->route('portal.manajemen.jadwal.index')->with('success', 'Jadwal tanam & panen berhasil ditambahkan.');
    }

    public function jadwalEdit(JadwalKebun $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_jadwal.edit', [
            'menuItems'    => $this->menuItems(),
            'jadwal'       => $jadwal,
            'lahanList'    => $lahanList,
            'varietasList' => $this->varietasList(),
        ]);
    }

    public function jadwalUpdate(Request $request, JadwalKebun $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'lahan_id'        => $this->ownedLahanRule(),
            'varietas_durian' => 'nullable|string|max:100',
            'tanggal_tanam'   => 'nullable|date',
            'tanggal_panen'   => 'nullable|date|after_or_equal:tanggal_tanam',
            'jenis_aktivitas' => 'required_without:varietas_durian|nullable|string|max:150',
            'tanggal'         => 'nullable|date',
            'status'          => 'required|in:pending,selesai,batal',
            'catatan'         => 'nullable|string',
        ]);

        if (empty($data['tanggal'])) {
            $data['tanggal'] = $data['tanggal_tanam'] ?? $data['tanggal_panen'] ?? optional($jadwal->tanggal)->toDateString() ?? now()->toDateString();
        }
        if (empty($data['jenis_aktivitas'])) {
            $data['jenis_aktivitas'] = 'Tanam & Panen ' . ($data['varietas_durian'] ?? 'Durian');
        }

        $jadwal->update($data);
        return redirect()->route('portal.manajemen.jadwal.index')->with('success', 'Jadwal tanam & panen berhasil diperbarui.');
    }

    public function jadwalDestroy(JadwalKebun $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $jadwal->delete();
        return back()->with('success', 'Jadwal kebun dihapus.');
    }

    public function jadwalSelesai(JadwalKebun $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $jadwal->update(['status' => 'selesai']);
        return back()->with('success', 'Jadwal ditandai selesai.');
    }

    // ── Informasi Cuaca ──────────────────────────────────────────
    public function cuacaIndex(Request $request)
    {
        $userId = Auth::id();
        $query = InformasiCuaca::where('user_id', $userId)->with('lahan');

        if ($request->filled('lahan_id')) {
            $query->where('lahan_id', $request->input('lahan_id'));
        }
        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal', '>=', $request->input('dari_tanggal'));
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal', '<=', $request->input('sampai_tanggal'));
        }

        $cuaca = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();
        $cuacaTerkini = InformasiCuaca::where('user_id', $userId)
            ->when($request->filled('lahan_id'), fn ($q) => $q->where('lahan_id', $request->input('lahan_id')))
            ->with('lahan')
            ->latest('tanggal')
            ->latest('id')
            ->first();

        [$activeLat, $activeLon] = $this->resolveWeatherCoords($request);
        $forceRefresh = $request->boolean('refresh');
        $liveWeather = $this->fetchOpenMeteoWeather($activeLat, $activeLon, $forceRefresh);

        $liveCurrentModel = null;
        if ($liveWeather) {
            $liveCurrentModel = new InformasiCuaca([
                'user_id'         => $userId,
                'tanggal'         => $liveWeather['current']['tanggal'],
                'suhu'            => $liveWeather['current']['suhu'],
                'kondisi_cuaca'   => $liveWeather['current']['kondisi_cuaca'],
                'kelembaban'      => $liveWeather['current']['kelembaban'],
                'kecepatan_angin' => $liveWeather['current']['kecepatan_angin'],
                'sumber'          => 'open-meteo-live',
                'catatan'         => "Data live API Open-Meteo (Lat: {$activeLat}, Lon: {$activeLon})",
            ]);
        }

        if (!$cuacaTerkini && $liveCurrentModel) {
            $cuacaTerkini = $liveCurrentModel;
        }

        $prakiraanHarian = !empty($liveWeather['forecast'])
            ? $liveWeather['forecast']
            : session('mnj_cuaca_forecast', []);

        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();

        $cuacaPerLahan = $lahanList->map(function (Lahan $l) use ($userId) {
            return (object) [
                'lahan' => $l,
                'cuaca' => InformasiCuaca::where('user_id', $userId)
                    ->where('lahan_id', $l->id)
                    ->latest('tanggal')
                    ->latest('id')
                    ->first(),
            ];
        });

        return view('mnj.mnj_cuaca.index', [
            'menuItems'        => $this->menuItems(),
            'cuaca'            => $cuaca,
            'cuacaTerkini'     => $cuacaTerkini,
            'liveWeather'      => $liveWeather,
            'activeLat'        => $activeLat,
            'activeLon'        => $activeLon,
            'cuacaPerLahan'    => $cuacaPerLahan,
            'lahanList'        => $lahanList,
            'lokasiPresets'    => $this->lokasiCuacaPresets(),
            'prakiraanHarian'  => $prakiraanHarian,
            'rekomendasiCuaca' => $this->buildWeatherRecommendation($liveCurrentModel ?? $cuacaTerkini),
        ]);
    }

    public function cuacaCreate()
    {
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();
        return view('mnj.mnj_cuaca.create', [
            'menuItems'        => $this->menuItems(),
            'lahanList'        => $lahanList,
            'kondisiCuacaList' => $this->kondisiCuacaList(),
        ]);
    }

    public function cuacaStore(Request $request)
    {
        $data = $request->validate([
            'lahan_id'        => $this->ownedLahanRule(),
            'tanggal'         => 'required|date',
            'suhu'            => 'required|numeric|min:-20|max:60',
            'kondisi_cuaca'   => 'required|string|max:100',
            'kelembaban'      => 'nullable|integer|min:0|max:100',
            'kecepatan_angin' => 'nullable|numeric|min:0|max:300',
            'catatan'         => 'nullable|string',
        ]);
        $data['user_id'] = Auth::id();
        $data['sumber'] = 'manual';

        InformasiCuaca::create($data);
        return redirect()->route('portal.manajemen.cuaca.index')->with('success', 'Data informasi cuaca berhasil dicatat.');
    }

    public function cuacaSync(Request $request)
    {
        $data = $request->validate([
            'lahan_id'  => $this->ownedLahanRule(),
            'latitude'  => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        // Default koordinat Kabupaten Bengkalis, Riau
        $lat = (float) ($data['latitude'] ?? 1.4796);
        $lon = (float) ($data['longitude'] ?? 102.1167);

        $fetched = $this->fetchOpenMeteoWeather($lat, $lon, true, $errorReason);
        if (!$fetched) {
            return back()->with('error', $errorReason ?: 'Tidak dapat terhubung ke layanan API cuaca. Silakan catat secara manual atau coba lagi.');
        }

        $current = $fetched['current'];

        InformasiCuaca::create([
            'user_id'         => Auth::id(),
            'lahan_id'        => $data['lahan_id'] ?? null,
            'tanggal'         => $current['tanggal'],
            'suhu'            => $current['suhu'],
            'kondisi_cuaca'   => $current['kondisi_cuaca'],
            'kelembaban'      => $current['kelembaban'],
            'kecepatan_angin' => $current['kecepatan_angin'],
            'sumber'          => 'open-meteo',
            'catatan'         => "Sinkronisasi otomatis API Cuaca (Lat: {$lat}, Lon: {$lon})",
        ]);

        session([
            'mnj_cuaca_forecast' => $fetched['forecast'],
            'mnj_cuaca_coords'   => [$lat, $lon],
        ]);

        return redirect()->route('portal.manajemen.cuaca.index')
            ->with('success', "Informasi cuaca berhasil disinkronkan ({$current['kondisi_cuaca']}, {$current['suhu']}°C).");
    }

    private function resolveWeatherCoords(Request $request): array
    {
        $saved = session('mnj_cuaca_coords');
        $defaultLat = is_array($saved) && isset($saved[0]) ? (float) $saved[0] : 1.4796;
        $defaultLon = is_array($saved) && isset($saved[1]) ? (float) $saved[1] : 102.1167;

        $lat = $request->filled('latitude') && is_numeric($request->input('latitude'))
            ? max(-90.0, min(90.0, (float) $request->input('latitude')))
            : $defaultLat;
        $lon = $request->filled('longitude') && is_numeric($request->input('longitude'))
            ? max(-180.0, min(180.0, (float) $request->input('longitude')))
            : $defaultLon;

        return [$lat, $lon];
    }

    /**
     * Ambil data cuaca terkini & prakiraan 5 hari dari API Open-Meteo (dengan cache 15 menit).
     */
    private function fetchOpenMeteoWeather(
        float $lat,
        float $lon,
        bool $forceRefresh = false,
        ?string &$errorMessage = null
    ): ?array {
        $cacheKey = 'mnj_open_meteo_' . number_format($lat, 4, '.', '') . '_' . number_format($lon, 4, '.', '');
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        } else {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $response = Http::timeout(8)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude'      => $lat,
                'longitude'     => $lon,
                'current'       => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'daily'         => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'forecast_days' => 5,
                'timezone'      => 'Asia/Jakarta',
            ]);

            if (!$response->successful()) {
                $errorMessage = 'Gagal mengambil data dari layanan API cuaca (HTTP ' . $response->status() . ').';
                return null;
            }

            $current = $response->json('current');
            if (!is_array($current) || !isset($current['temperature_2m'])) {
                $errorMessage = 'Respons layanan API cuaca tidak valid.';
                return null;
            }

            $kodeCuaca = (int) ($current['weather_code'] ?? 0);
            $parsedCurrent = [
                'tanggal'         => !empty($current['time']) ? substr((string) $current['time'], 0, 10) : now()->toDateString(),
                'waktu_api'       => (string) ($current['time'] ?? now()->format('Y-m-d H:i')),
                'suhu'            => (float) $current['temperature_2m'],
                'kondisi_cuaca'   => $this->mapWeatherCodeToIndonesian($kodeCuaca),
                'kelembaban'      => isset($current['relative_humidity_2m']) ? (int) round($current['relative_humidity_2m']) : null,
                'kecepatan_angin' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
            ];

            $daily = $response->json('daily');
            $forecast = [];
            if (is_array($daily) && !empty($daily['time']) && is_array($daily['time'])) {
                foreach ($daily['time'] as $idx => $tgl) {
                    $dCode = (int) ($daily['weather_code'][$idx] ?? 0);
                    $forecast[] = [
                        'tanggal'       => (string) $tgl,
                        'kondisi'       => $this->mapWeatherCodeToIndonesian($dCode),
                        'suhu_max'      => $daily['temperature_2m_max'][$idx] ?? null,
                        'suhu_min'      => $daily['temperature_2m_min'][$idx] ?? null,
                        'peluang_hujan' => $daily['precipitation_probability_max'][$idx] ?? null,
                    ];
                }
            }

            $payload = [
                'latitude'   => $lat,
                'longitude'  => $lon,
                'fetched_at' => now()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB',
                'current'    => $parsedCurrent,
                'forecast'   => $forecast,
            ];

            Cache::put($cacheKey, $payload, now()->addMinutes(15));
            return $payload;
        } catch (\Throwable $e) {
            $errorMessage = 'Tidak dapat terhubung ke layanan API cuaca. Silakan catat secara manual atau coba lagi.';
            return null;
        }
    }

    public function cuacaEdit(InformasiCuaca $cuaca)
    {
        abort_if($cuaca->user_id !== Auth::id(), 403);
        $lahanList = Lahan::where('user_id', Auth::id())->orderBy('nama_lahan')->get();

        return view('mnj.mnj_cuaca.edit', [
            'menuItems'        => $this->menuItems(),
            'cuaca'            => $cuaca,
            'lahanList'        => $lahanList,
            'kondisiCuacaList' => $this->kondisiCuacaList(),
        ]);
    }

    public function cuacaUpdate(Request $request, InformasiCuaca $cuaca)
    {
        abort_if($cuaca->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'lahan_id'        => $this->ownedLahanRule(),
            'tanggal'         => 'required|date',
            'suhu'            => 'required|numeric|min:-20|max:60',
            'kondisi_cuaca'   => 'required|string|max:100',
            'kelembaban'      => 'nullable|integer|min:0|max:100',
            'kecepatan_angin' => 'nullable|numeric|min:0|max:300',
            'catatan'         => 'nullable|string',
        ]);

        $cuaca->update($data);
        return redirect()->route('portal.manajemen.cuaca.index')->with('success', 'Data informasi cuaca berhasil diperbarui.');
    }

    public function cuacaDestroy(InformasiCuaca $cuaca)
    {
        abort_if($cuaca->user_id !== Auth::id(), 403);
        $cuaca->delete();
        return back()->with('success', 'Data informasi cuaca dihapus.');
    }

    private function mapWeatherCodeToIndonesian(int $code): string
    {
        return match (true) {
            $code === 0 => 'Cerah',
            in_array($code, [1, 2], true) => 'Cerah Berawan',
            $code === 3 => 'Berawan',
            in_array($code, [45, 48], true) => 'Berkabut',
            in_array($code, [51, 53, 55, 56, 57], true) => 'Gerimis',
            in_array($code, [61, 80], true) => 'Hujan Ringan',
            in_array($code, [63, 81], true) => 'Hujan Sedang',
            in_array($code, [65, 66, 67, 82], true) => 'Hujan Lebat',
            in_array($code, [95, 96, 99], true) => 'Badai Petir',
            default => 'Berawan',
        };
    }

    private function buildWeatherRecommendation(?InformasiCuaca $cuaca): ?array
    {
        if (!$cuaca) {
            return null;
        }

        $kondisi = strtolower((string) $cuaca->kondisi_cuaca);
        $suhu = (float) $cuaca->suhu;

        if (str_contains($kondisi, 'badai') || str_contains($kondisi, 'hujan lebat')) {
            return [
                'tone'  => 'amber',
                'judul' => 'Waspada Curah Hujan Tinggi',
                'saran' => 'Periksa saluran drainase di sekitar blok lahan agar akar durian tidak tergenang, dan tunda penyemprotan pupuk daun atau pestisida sementara waktu.',
            ];
        }

        if (str_contains($kondisi, 'hujan') || str_contains($kondisi, 'gerimis')) {
            return [
                'tone'  => 'sky',
                'judul' => 'Kelembaban Cukup Tinggi',
                'saran' => 'Kurangi jadwal penyiraman manual dan pantau kelembaban tajuk untuk mencegah serangan jamur akar maupun busuk buah.',
            ];
        }

        if ($suhu >= 32) {
            return [
                'tone'  => 'rose',
                'judul' => 'Suhu Kebun Cukup Panas (' . number_format($suhu, 1, ',', '.') . '°C)',
                'saran' => 'Pastikan penyiraman pagi/sore berjalan optimal terutama pada tanaman muda dan cek ketebalan mulsa di sekitar pangkal batang.',
            ];
        }

        return [
            'tone'  => 'emerald',
            'judul' => 'Kondisi Cuaca Mendukung Operasional',
            'saran' => 'Cuaca ideal untuk melakukan pemupukan rutin, pemangkasan ranting, penyiangan gulma, dan pemeriksaan kualitas buah durian.',
        ];
    }

    // ── Laporan ──────────────────────────────────────────────────
    private function buildLaporanData(Request $request): array
    {
        $userId = Auth::id();
        $periode = $request->input('periode', '');
        $dariTanggal = $request->input('dari_tanggal');
        $sampaiTanggal = $request->input('sampai_tanggal');
        $lahanId = $request->input('lahan_id');

        if (!empty($periode) && $periode !== 'kustom') {
            [$dariTanggal, $sampaiTanggal] = match ($periode) {
                'bulan_ini' => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
                '3_bulan'   => [now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
                '6_bulan'   => [now()->subMonthsNoOverflow(5)->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
                'tahun_ini' => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                default     => [null, null],
            };
        } elseif (!empty($dariTanggal) || !empty($sampaiTanggal)) {
            $periode = 'kustom';
        }

        $panenQuery = HasilPanen::where('user_id', $userId);
        $biayaQuery = BiayaOperasional::where('user_id', $userId);
        $stokQuery = StokBarang::where('user_id', $userId)->with('lahan');
        $jadwalQuery = JadwalKebun::where('user_id', $userId)->with('lahan');
        $cuacaQuery = Schema::hasTable('informasi_cuaca')
            ? InformasiCuaca::where('user_id', $userId)->with('lahan')
            : null;

        if ($lahanId) {
            $panenQuery->where('lahan_id', $lahanId);
            $biayaQuery->where('lahan_id', $lahanId);
            $stokQuery->where('lahan_id', $lahanId);
            $jadwalQuery->where('lahan_id', $lahanId);
            $cuacaQuery?->where('lahan_id', $lahanId);
        }
        if ($dariTanggal) {
            $panenQuery->whereDate('tanggal_panen', '>=', $dariTanggal);
            $biayaQuery->whereDate('tanggal', '>=', $dariTanggal);
            $jadwalQuery->whereDate('tanggal', '>=', $dariTanggal);
            $cuacaQuery?->whereDate('tanggal', '>=', $dariTanggal);
        }
        if ($sampaiTanggal) {
            $panenQuery->whereDate('tanggal_panen', '<=', $sampaiTanggal);
            $biayaQuery->whereDate('tanggal', '<=', $sampaiTanggal);
            $jadwalQuery->whereDate('tanggal', '<=', $sampaiTanggal);
            $cuacaQuery?->whereDate('tanggal', '<=', $sampaiTanggal);
        }

        $totalPanen = (float) (clone $panenQuery)->sum('jumlah_kg');
        $totalPendapatan = (float) ((clone $panenQuery)->selectRaw('SUM(jumlah_kg * COALESCE(harga_per_kg, 0)) as total')->value('total') ?? 0);
        $totalBiaya = (float) (clone $biayaQuery)->sum('jumlah');
        $labaRugi = $totalPendapatan - $totalBiaya;

        $allPanen = (clone $panenQuery)->with(['lahan', 'pohon'])->latest('tanggal_panen')->get();
        $panenPerBulan = $allPanen->filter(fn ($p) => !empty($p->tanggal_panen))
            ->groupBy(fn ($p) => (int) $p->tanggal_panen->format('n'))
            ->map(function ($items, $bulan) {
                return (object) [
                    'bulan'    => $bulan,
                    'total_kg' => (float) $items->sum('jumlah_kg'),
                ];
            })
            ->sortBy('bulan')
            ->values();

        $biayaList = (clone $biayaQuery)->with('lahan')->latest('tanggal')->get();

        $panenPerVarietas = $allPanen
            ->groupBy(fn ($p) => $p->varietas ?: 'Lainnya')
            ->map(function ($items, $varietas) {
                return (object) [
                    'varietas'    => $varietas,
                    'total_kg'    => (float) $items->sum('jumlah_kg'),
                    'total_nilai' => (float) $items->sum(fn ($p) => (float) $p->jumlah_kg * (float) ($p->harga_per_kg ?? 0)),
                ];
            })
            ->sortByDesc('total_kg')
            ->values();

        $biayaPerJenis = $biayaList
            ->groupBy(fn ($b) => !empty($b->kategori_biaya) ? $b->kategori_biaya : ($b->jenis_biaya ?: 'Lainnya'))
            ->map(function ($items, $jenis) {
                return (object) [
                    'jenis_biaya' => $jenis,
                    'total_biaya' => (float) $items->sum('jumlah'),
                ];
            })
            ->sortByDesc('total_biaya')
            ->values();
        $stokList = $stokQuery->orderBy('nama_barang')->get();
        $jadwalList = $jadwalQuery->orderBy('tanggal')->get();
        $cuacaList = $cuacaQuery ? $cuacaQuery->latest('tanggal')->latest('id')->take(10)->get() : collect();

        $lahanList = Lahan::where('user_id', $userId)->orderBy('nama_lahan')->get();

        $ringkasanPerLahan = $lahanList
            ->when($lahanId, fn ($col) => $col->where('id', (int) $lahanId))
            ->map(function (Lahan $l) use ($dariTanggal, $sampaiTanggal) {
                $pQ = HasilPanen::where('lahan_id', $l->id);
                $bQ = BiayaOperasional::where('lahan_id', $l->id);
                $jQ = JadwalKebun::where('lahan_id', $l->id);
                if ($dariTanggal) {
                    $pQ->whereDate('tanggal_panen', '>=', $dariTanggal);
                    $bQ->whereDate('tanggal', '>=', $dariTanggal);
                    $jQ->whereDate('tanggal', '>=', $dariTanggal);
                }
                if ($sampaiTanggal) {
                    $pQ->whereDate('tanggal_panen', '<=', $sampaiTanggal);
                    $bQ->whereDate('tanggal', '<=', $sampaiTanggal);
                    $jQ->whereDate('tanggal', '<=', $sampaiTanggal);
                }
                $nilaiPanen = (float) ((clone $pQ)->selectRaw('SUM(jumlah_kg * COALESCE(harga_per_kg, 0)) as total')->value('total') ?? 0);
                $biayaLahan = (float) $bQ->sum('jumlah');

                return (object) [
                    'lahan'         => $l,
                    'total_panen'   => (float) $pQ->sum('jumlah_kg'),
                    'nilai_panen'   => $nilaiPanen,
                    'total_biaya'   => $biayaLahan,
                    'laba_rugi'     => $nilaiPanen - $biayaLahan,
                    'jumlah_stok'   => StokBarang::where('lahan_id', $l->id)->count(),
                    'jumlah_jadwal' => $jQ->count(),
                ];
            })
            ->values();

        return [
            'menuItems'         => $this->menuItems(),
            'totalPanen'        => $totalPanen,
            'totalPendapatan'   => $totalPendapatan,
            'totalBiaya'        => $totalBiaya,
            'labaRugi'          => $labaRugi,
            'panenPerBulan'     => $panenPerBulan,
            'panenPerVarietas'  => $panenPerVarietas,
            'biayaPerJenis'     => $biayaPerJenis,
            'panenList'         => $allPanen,
            'biayaList'         => $biayaList,
            'stokList'          => $stokList,
            'jadwalList'        => $jadwalList,
            'cuacaList'         => $cuacaList,
            'lahanList'         => $lahanList,
            'ringkasanPerLahan' => $ringkasanPerLahan,
            'filters'           => [
                'periode'        => $periode,
                'dari_tanggal'   => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
                'lahan_id'       => $lahanId,
            ],
        ];
    }

    public function laporan(Request $request)
    {
        return view('mnj.mnj_laporan', $this->buildLaporanData($request));
    }

    public function laporanExport(Request $request): StreamedResponse
    {
        $data = $this->buildLaporanData($request);
        $filename = 'laporan-manajemen-kebun-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter terbaca rapi di Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN MANAJEMEN PERKEBUNAN DURIAN']);
            fputcsv($out, ['Pemilik Kebun', Auth::user()->name]);
            fputcsv($out, ['Tanggal Unduh', now()->format('d-m-Y H:i:s')]);
            fputcsv($out, [
                'Periode',
                ($data['filters']['dari_tanggal'] ?: 'Awal') . ' s/d ' . ($data['filters']['sampai_tanggal'] ?: 'Sekarang'),
            ]);
            fputcsv($out, []);

            fputcsv($out, ['RINGKASAN KEUANGAN & PRODUKSI']);
            fputcsv($out, ['Total Hasil Panen (Kg)', number_format($data['totalPanen'], 2, '.', '')]);
            fputcsv($out, ['Total Nilai Panen (Rp)', number_format($data['totalPendapatan'], 0, '.', '')]);
            fputcsv($out, ['Total Biaya Operasional (Rp)', number_format($data['totalBiaya'], 0, '.', '')]);
            fputcsv($out, ['Estimasi Laba Bersih (Rp)', number_format($data['labaRugi'], 0, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, ['REKAPITULASI PER LAHAN']);
            fputcsv($out, ['Lahan', 'Luas (Ha)', 'Total Panen', 'Nilai Panen (Rp)', 'Total Biaya (Rp)', 'Laba/Rugi (Rp)', 'Item Persediaan', 'Jadwal']);
            foreach ($data['ringkasanPerLahan'] as $row) {
                fputcsv($out, [
                    $row->lahan->nama_lahan,
                    $row->lahan->luas_ha,
                    $row->total_panen,
                    $row->nilai_panen,
                    $row->total_biaya,
                    $row->laba_rugi,
                    $row->jumlah_stok,
                    $row->jumlah_jadwal,
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['RINCIAN HASIL PANEN']);
            fputcsv($out, ['Tanggal Panen', 'Lahan', 'Varietas', 'Jumlah', 'Satuan', 'Kualitas', 'Estimasi Nilai (Rp)']);
            foreach ($data['panenList'] as $p) {
                fputcsv($out, [
                    optional($p->tanggal_panen)->format('Y-m-d'),
                    $p->lahan->nama_lahan ?? 'Umum',
                    $p->varietas,
                    $p->jumlah_kg,
                    $p->satuan ?? 'Kg',
                    $p->kualitas ?? '-',
                    $p->harga_per_kg ? ($p->jumlah_kg * $p->harga_per_kg) : 0,
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['RINCIAN BIAYA OPERASIONAL']);
            fputcsv($out, ['Tanggal', 'Lahan', 'Kategori Biaya', 'Rincian', 'Jumlah (Rp)', 'Catatan']);
            foreach ($data['biayaList'] as $b) {
                fputcsv($out, [
                    optional($b->tanggal)->format('Y-m-d'),
                    $b->lahan->nama_lahan ?? 'Umum',
                    $b->kategori_biaya ?: $b->jenis_biaya,
                    $b->jenis_biaya,
                    $b->jumlah,
                    $b->catatan ?? '-',
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['PERSEDIAAN KEBUN']);
            fputcsv($out, ['Nama Barang', 'Lahan', 'Kategori', 'Stok', 'Satuan', 'Harga Satuan (Rp)']);
            foreach ($data['stokList'] as $s) {
                fputcsv($out, [
                    $s->nama_barang,
                    $s->lahan->nama_lahan ?? 'Umum',
                    $s->kategori,
                    $s->jumlah,
                    $s->satuan,
                    $s->harga_satuan ?? 0,
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['JADWAL TANAM & PANEN']);
            fputcsv($out, ['Lahan', 'Varietas Durian', 'Aktivitas', 'Tanggal Tanam', 'Tanggal Panen', 'Status']);
            foreach ($data['jadwalList'] as $j) {
                fputcsv($out, [
                    $j->lahan->nama_lahan ?? 'Umum',
                    $j->varietas_durian ?? '-',
                    $j->jenis_aktivitas,
                    optional($j->tanggal_tanam)->format('Y-m-d') ?? optional($j->tanggal)->format('Y-m-d'),
                    optional($j->tanggal_panen)->format('Y-m-d') ?? '-',
                    $j->status,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
