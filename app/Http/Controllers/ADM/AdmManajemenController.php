<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BiayaOperasional;
use App\Models\HasilPanen;
use App\Models\InformasiCuaca;
use App\Models\JadwalKebun;
use App\Models\Lahan;
use App\Models\StokBarang;
use App\Models\User;
use App\Services\MnjAuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller Admin Manajemen (`role: admin_mnj`) sesuai Use Case Diagram skripsi:
 * 1. Dashboard Admin
 * 2. Melihat Laporan Kebun & Ekspor CSV
 * 3. Kelola Data Pengguna MNJ (Tambah, Ubah, Hapus + tercatat ke audit_logs Hash Chain)
 * 4. Audit Log & Verifikasi Hash Chain (via AdmAuditLogHashController)
 */
class AdmManajemenController extends Controller
{
    private const ALLOWED_MNJ_ROLES = ['pekebun', 'admin_mnj'];

    public function dashboard()
    {
        $stats = [
            'total_pengguna' => User::bukanAkunUjiChatbot()->whereIn('role', self::ALLOWED_MNJ_ROLES)->count(),
            'total_pekebun'  => User::bukanAkunUjiChatbot()->where('role', 'pekebun')->count(),
            'total_admin'    => User::bukanAkunUjiChatbot()->where('role', 'admin_mnj')->count(),
            'total_lahan'    => Lahan::count(),
            'total_audit'    => AuditLog::count(),
            'audit_hari_ini' => AuditLog::whereDate('waktu', today())->count(),
            'audit_mutasi'   => AuditLog::whereIn('aktivitas', ['INSERT', 'UPDATE', 'DELETE'])->count(),
        ];

        $chainVerification = MnjAuditLogService::verifyHashChain();

        $recentLogs = AuditLog::with('user')
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('adm_mnj.dashboard', compact('stats', 'chainVerification', 'recentLogs'));
    }

    public function indexPengguna(Request $request)
    {
        $query = User::bukanAkunUjiChatbot()->whereIn('role', self::ALLOWED_MNJ_ROLES)
            ->withCount('lahan');

        if ($request->filled('role') && in_array($request->input('role'), self::ALLOWED_MNJ_ROLES, true)) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('username', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $users = $query->orderByRaw("CASE WHEN role = 'admin_mnj' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('adm_mnj.pengguna.index', compact('users'));
    }

    public function createPengguna()
    {
        return view('adm_mnj.pengguna.create');
    }

    public function storePengguna(Request $request)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'username'   => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'role'       => ['required', Rule::in(self::ALLOWED_MNJ_ROLES)],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'alamat'     => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create([
            'name'              => $validated['name'],
            'username'          => !empty($validated['username']) ? $validated['username'] : null,
            'email'             => $validated['email'],
            'password'          => Hash::make($validated['password']),
            'role'              => $validated['role'],
            'no_telepon'        => $validated['no_telepon'] ?? null,
            'alamat'            => $validated['alamat'] ?? null,
            'email_verified_at' => now(),
        ]);

        MnjAuditLogService::log(
            modul: 'data_pengguna',
            aktivitas: 'INSERT',
            userId: Auth::id(),
            idRecord: $user->id,
            dataLama: null,
            dataBaru: $this->safeUserSnapshot($user),
            keterangan: "Admin menambahkan pengguna MNJ {$user->name} ({$user->role})",
            ipAddress: $request->ip()
        );

        return redirect()
            ->route('admin-mnj.pengguna.index')
            ->with('success', "Data pengguna {$user->name} berhasil ditambahkan dan tercatat di Audit Log.");
    }

    public function editPengguna(User $user)
    {
        $this->ensureMnjUser($user);

        return view('adm_mnj.pengguna.edit', compact('user'));
    }

    public function updatePengguna(Request $request, User $user)
    {
        $this->ensureMnjUser($user);

        $oldSnapshot = $this->safeUserSnapshot($user);

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'username'   => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email'      => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'       => ['required', Rule::in(self::ALLOWED_MNJ_ROLES)],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'alamat'     => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'name'       => $validated['name'],
            'username'   => !empty($validated['username']) ? $validated['username'] : null,
            'email'      => $validated['email'],
            'role'       => $validated['role'],
            'no_telepon' => $validated['no_telepon'] ?? null,
            'alamat'     => $validated['alamat'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->refresh();

        MnjAuditLogService::log(
            modul: 'data_pengguna',
            aktivitas: 'UPDATE',
            userId: Auth::id(),
            idRecord: $user->id,
            dataLama: $oldSnapshot,
            dataBaru: $this->safeUserSnapshot($user),
            keterangan: "Admin memperbarui data pengguna MNJ {$user->name} ({$user->role})",
            ipAddress: $request->ip()
        );

        return redirect()
            ->route('admin-mnj.pengguna.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui dan tercatat di Audit Log.");
    }

    public function destroyPengguna(Request $request, User $user)
    {
        $this->ensureMnjUser($user);

        if ((int) $user->id === (int) Auth::id()) {
            return redirect()
                ->route('admin-mnj.pengguna.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
        }

        $oldSnapshot = $this->safeUserSnapshot($user);
        $targetId = $user->id;
        $targetName = $user->name;
        $targetRole = $user->role;

        $user->delete();

        MnjAuditLogService::log(
            modul: 'data_pengguna',
            aktivitas: 'DELETE',
            userId: Auth::id(),
            idRecord: $targetId,
            dataLama: $oldSnapshot,
            dataBaru: null,
            keterangan: "Admin menghapus pengguna MNJ {$targetName} ({$targetRole})",
            ipAddress: $request->ip()
        );

        return redirect()
            ->route('admin-mnj.pengguna.index')
            ->with('success', "Data pengguna {$targetName} berhasil dihapus dan tercatat di Audit Log.");
    }

    private function ensureMnjUser(User $user): void
    {
        if (!in_array($user->role, self::ALLOWED_MNJ_ROLES, true)) {
            abort(403, 'Akun ini bukan bagian dari modul Manajemen Kebun (MNJ).');
        }
    }

    private function safeUserSnapshot(User $user): array
    {
        return [
            'name'       => $user->name,
            'username'   => $user->username,
            'email'      => $user->email,
            'role'       => $user->role,
            'no_telepon' => $user->no_telepon,
            'alamat'     => $user->alamat,
        ];
    }

    // ── Laporan Kebun (Admin MNJ sesuai Use Case Diagram) ────────
    public function laporan(Request $request)
    {
        return view('adm_mnj.laporan', $this->buildLaporanData($request));
    }

    public function laporanExport(Request $request): StreamedResponse
    {
        $data = $this->buildLaporanData($request);
        $filename = 'laporan-manajemen-kebun-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $selectedPekebun = $data['pekebunList']->firstWhere('id', (int) ($data['filters']['pekebun_id'] ?? 0));

            fputcsv($out, ['LAPORAN MANAJEMEN PERKEBUNAN DURIAN']);
            fputcsv($out, ['Admin Pencetak', Auth::user()->name]);
            fputcsv($out, ['Pemilik Kebun', $selectedPekebun?->name ?? 'Semua Pemilik Kebun']);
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
            fputcsv($out, ['Lahan', 'Pemilik Kebun', 'Luas (Ha)', 'Total Panen', 'Nilai Panen (Rp)', 'Total Biaya (Rp)', 'Laba/Rugi (Rp)', 'Item Persediaan', 'Jadwal']);
            foreach ($data['ringkasanPerLahan'] as $row) {
                fputcsv($out, [
                    $row->lahan->nama_lahan,
                    $row->lahan->user?->name ?? '-',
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

    private function buildLaporanData(Request $request): array
    {
        $periode = $request->input('periode', '');
        $dariTanggal = $request->input('dari_tanggal');
        $sampaiTanggal = $request->input('sampai_tanggal');
        $lahanId = $request->input('lahan_id');
        $pekebunId = $request->input('pekebun_id');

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

        $panenQuery = HasilPanen::query();
        $biayaQuery = BiayaOperasional::query();
        $stokQuery = StokBarang::with('lahan');
        $jadwalQuery = JadwalKebun::with('lahan');
        $cuacaQuery = Schema::hasTable('informasi_cuaca')
            ? InformasiCuaca::with('lahan')
            : null;

        if ($pekebunId) {
            $panenQuery->where('user_id', $pekebunId);
            $biayaQuery->where('user_id', $pekebunId);
            $stokQuery->where('user_id', $pekebunId);
            $jadwalQuery->where('user_id', $pekebunId);
            $cuacaQuery?->where('user_id', $pekebunId);
        }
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

        $pekebunList = User::bukanAkunUjiChatbot()->where('role', 'pekebun')->orderBy('name')->get(['id', 'name', 'email']);
        $lahanList = Lahan::with('user')
            ->when($pekebunId, fn ($q) => $q->where('user_id', $pekebunId))
            ->orderBy('nama_lahan')
            ->get();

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

        $isAdminMnj = request()->routeIs('admin-mnj.*');

        return [
            'layoutComponent'   => $isAdminMnj ? 'admin-mnj-layout' : 'admin-layout',
            'laporanRoute'      => $isAdminMnj ? 'admin-mnj.laporan' : 'admin.laporan-mnj',
            'laporanExportRoute'=> $isAdminMnj ? 'admin-mnj.laporan.export' : 'admin.laporan-mnj.export',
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
            'pekebunList'       => $pekebunList,
            'lahanList'         => $lahanList,
            'ringkasanPerLahan' => $ringkasanPerLahan,
            'filters'           => [
                'periode'        => $periode,
                'dari_tanggal'   => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
                'lahan_id'       => $lahanId,
                'pekebun_id'     => $pekebunId,
            ],
        ];
    }
}
