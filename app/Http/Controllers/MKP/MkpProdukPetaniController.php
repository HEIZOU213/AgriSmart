<?php

namespace App\Http\Controllers\MKP;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\KategoriProduk;
use App\Models\MutasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage; // <-- 1. IMPORT FACADE STORAGE
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class MkpProdukPetaniController extends Controller
{
    /**
     * Menampilkan daftar produk milik pekebun durian yang sedang login.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        // 1. Stats Ringkasan Katalog Petani (sesuai Mobile)
        $baseQuery = Produk::where('user_id', $userId);
        $stats = [
            'total_produk'       => (clone $baseQuery)->count(),
            'ready_stock_count'  => (clone $baseQuery)->where(function($q) {
                $q->where('tipe_produk', 'ready_stock')->orWhereNull('tipe_produk');
            })->count(),
            'booking_panen_count'=> (clone $baseQuery)->where('tipe_produk', 'booking_panen')->count(),
            'total_stok'         => (clone $baseQuery)->sum('stok'),
        ];

        // 2. Query Produk dengan Filter
        $query = Produk::where('user_id', $userId)->with('kategoriProduk');

        // Filter Tipe Produk (Ready Stock vs Booking Panen)
        if ($request->filled('tipe_produk') && $request->tipe_produk !== 'all') {
            if ($request->tipe_produk === 'ready_stock') {
                $query->where(function($q) {
                    $q->where('tipe_produk', 'ready_stock')->orWhereNull('tipe_produk');
                });
            } else {
                $query->where('tipe_produk', $request->tipe_produk);
            }
        }

        // Filter Kategori
        if ($request->filled('kategori_id')) {
            $query->where('kategori_produk_id', $request->kategori_id);
        }

        // Pencarian Nama / Varietas Produk
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where('nama_produk', 'like', "%{$keyword}%");
        }

        $produk = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        $kategoriList = KategoriProduk::all();

        return view('mkp.mkp_petani.produk.index', [
            'produk'       => $produk,
            'stats'        => $stats,
            'kategoriList' => $kategoriList,
        ]);
    }

    /**
     * Menampilkan form untuk membuat produk baru.
     * Pekebun WAJIB mengisi konfigurasi Midtrans sebelum bisa menambah produk.
     */
    public function create()
    {
        if (!Auth::user()->hasCustomMidtrans()) {
            return redirect()->route('petani.midtrans.index')
                ->with('error', 'Anda harus mengisi konfigurasi akun Midtrans terlebih dahulu sebelum dapat menambahkan produk. Pembayaran konsumen akan langsung masuk ke akun Midtrans Anda.');
        }

        $kategori = KategoriProduk::all();
        return view('mkp.mkp_petani.produk.create', ['kategori' => $kategori]);
    }

    /**
     * Menyimpan produk baru ke database.
     */
    public function store(Request $request)
    {
        // Guard: Midtrans wajib dikonfigurasi
        if (!Auth::user()->hasCustomMidtrans()) {
            return redirect()->route('petani.midtrans.index')
                ->with('error', 'Konfigurasi Midtrans wajib diisi sebelum menambahkan produk.');
        }

        // 1. Validasi input
        $request->validate([
            'nama_produk'        => 'required|string|max:255',
            'kategori_produk_id' => 'required|exists:kategori_produk,id',
            'deskripsi'          => 'nullable|string',
            'harga'              => 'required|numeric|min:0',
            'stok'               => 'required|integer|min:0',
            'foto_produk'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'tipe_produk'        => 'nullable|string|in:ready_stock,booking_panen',
            'estimasi_panen'     => 'nullable|string|max:255',
        ]);

        $path = null;

        // 2. Upload file foto produk
        if ($request->hasFile('foto_produk')) {
            $path = $request->file('foto_produk')->store('produk', 'public');
        }

        $kategori = KategoriProduk::find($request->kategori_produk_id);
        $satuan = $request->input('satuan') ?: ($kategori?->satuan_default ?? 'pcs');
        if (strtolower(trim((string) $satuan)) === 'pcs' &&
            (in_array((int) $request->kategori_produk_id, [1, 6], true) ||
             in_array(strtolower((string) ($kategori?->slug ?? '')), ['buah-durian', 'durian-segar'], true) ||
             $request->input('tipe_produk') === 'booking_panen')) {
            $satuan = 'kg';
        }

        // 3. Buat dan simpan data
        $produk = new Produk();
        $produk->user_id = Auth::id();
        $produk->kategori_produk_id = $request->kategori_produk_id;
        $produk->nama_produk = $request->nama_produk;
        $produk->deskripsi = $request->deskripsi;
        $produk->harga = $request->harga;
        $produk->satuan = $satuan;
        $produk->stok = $request->stok;
        $produk->tipe_produk = $request->input('tipe_produk', 'ready_stock');
        $produk->estimasi_panen = $request->input('estimasi_panen');
        $produk->foto_produk = $path;
        $produk->save();

        if ((int) $produk->stok > 0) {
            MutasiStok::record($produk, 'in', (int) $produk->stok, 0, (int) $produk->stok, 'Stok awal produk baru');
        }

        return redirect()->route('petani.produk.index')
                         ->with('success', 'Produk panen durian berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail produk (opsional untuk pekebun durian).
     */
    public function show(string $id)
    {
        $produk = Produk::where('user_id', Auth::id())->findOrFail($id);
        return redirect()->route('petani.produk.edit', $produk->id);
    }

    /**
     * Menampilkan form untuk mengedit produk.
     */
    public function edit(string $id)
    {
        $produk = Produk::where('user_id', Auth::id())->findOrFail($id);
        $kategori = KategoriProduk::all();
        
        return view('mkp.mkp_petani.produk.edit', [
            'produk' => $produk,
            'kategori' => $kategori
        ]);
    }

    /**
     * Memperbarui data produk di database.
     */
    public function update(Request $request, string $id)
    {
        $produk = Produk::where('user_id', Auth::id())->findOrFail($id);

        $request->validate([
            'nama_produk'        => 'required|string|max:255',
            'kategori_produk_id' => 'required|exists:kategori_produk,id',
            'deskripsi'          => 'nullable|string',
            'harga'              => 'required|numeric|min:0',
            'stok'               => 'required|integer|min:0',
            'foto_produk'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'tipe_produk'        => 'nullable|string|in:ready_stock,booking_panen',
            'estimasi_panen'     => 'nullable|string|max:255',
        ]);

        $path = $produk->foto_produk; // Ambil path foto yang lama

        // 1. --- [TAMBAHAN] LOGIKA UPDATE FILE ---
        if ($request->hasFile('foto_produk')) {
            // 2. Hapus foto lama jika ada
            if ($produk->foto_produk) {
                Storage::disk('public')->delete($produk->foto_produk);
            }

            // 3. Simpan foto baru
            $path = $request->file('foto_produk')->store('produk', 'public');
        }

        // 4. Update data produk
        $kategori = KategoriProduk::find($request->kategori_produk_id);
        $satuan = $request->input('satuan') ?: ($produk->satuan ?: ($kategori?->satuan_default ?? 'pcs'));
        if (strtolower(trim((string) $satuan)) === 'pcs' &&
            (in_array((int) $request->kategori_produk_id, [1, 6], true) ||
             in_array(strtolower((string) ($kategori?->slug ?? '')), ['buah-durian', 'durian-segar'], true) ||
             $request->input('tipe_produk', $produk->tipe_produk) === 'booking_panen')) {
            $satuan = 'kg';
        }

        $oldStok = (int) $produk->stok;
        $produk->kategori_produk_id = $request->kategori_produk_id;
        $produk->nama_produk = $request->nama_produk;
        $produk->deskripsi = $request->deskripsi;
        $produk->harga = $request->harga;
        $produk->satuan = $satuan;
        $produk->stok = $request->stok;
        $produk->tipe_produk = $request->input('tipe_produk', $produk->tipe_produk ?? 'ready_stock');
        $produk->estimasi_panen = $request->input('estimasi_panen');
        $produk->foto_produk = $path;
        $produk->save();

        $newStok = (int) $produk->stok;
        if ($newStok !== $oldStok) {
            $diff = $newStok - $oldStok;
            MutasiStok::record(
                $produk,
                $diff > 0 ? 'in' : 'out',
                abs($diff),
                $oldStok,
                $newStok,
                'Pembaruan stok dari data produk'
            );
        }

        return redirect()->route('petani.produk.index')
                         ->with('success', 'Produk panen durian berhasil diperbarui.');
    }

    /**
     * Menghapus produk dari database.
     */
    public function destroy(string $id)
    {
        $produk = Produk::where('user_id', Auth::id())->findOrFail($id);
        
        // 1. --- [TAMBAHAN] HAPUS FILE FOTO ---
        if ($produk->foto_produk) {
            Storage::disk('public')->delete($produk->foto_produk);
        }
        
        // 2. Hapus data dari database
        $produk->delete();

        return redirect()->route('petani.produk.index')
                         ->with('success', 'Produk panen durian berhasil dihapus.');
    }

    /**
     * API: Menampilkan List Produk milik Pekebun yang sedang login
     */
    public function apiIndex(Request $request)
    {
        $user = $request->user();

        // Ambil produk dimana user_id sesuai dengan user yang login
        $produk = Produk::with('kategoriProduk')
                        ->where('user_id', $user->id)
                        ->orderBy('created_at', 'desc')
                        ->get();

        // Modifikasi data foto agar URL-nya lengkap dan normalkan satuan (untuk Flutter)
        $produk->transform(function ($item) {
            if ($item->foto_produk && !str_starts_with($item->foto_produk, 'http')) {
                // Pastikan URL gambar lengkap
                $item->foto_produk = url('storage/' . $item->foto_produk);
            }
            $item->satuan = $item->getSatuanDisplayAttribute();
            return $item;
        });

        return response()->json([
            'success' => true,
            'message' => 'List Produk Pekebun',
            'data' => $produk
        ]);
    }

    /**
     * API: Tambah Produk Baru
     */
    public function apiStore(Request $request)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login telah berakhir. Silakan login kembali.'
            ], 401);
        }

        $hasCategoryName = $request->filled('kategori_nama') || $request->filled('kategori_slug');
        $rules = [
            'nama_produk' => 'required|string|max:255',
            'kategori_produk_id' => $hasCategoryName
                ? 'nullable|integer'
                : 'required|exists:kategori_produk,id',
            'kategori_nama' => 'nullable|string|max:120',
            'kategori_slug' => 'nullable|string|max:120',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'deskripsi' => 'nullable|string',
            'tipe_produk' => 'nullable|string|in:ready_stock,booking_panen',
            'estimasi_panen' => 'nullable|string|max:255',
        ];

        if ($request->hasFile('foto_produk')) {
            $rules['foto_produk'] = 'image|mimes:jpeg,png,jpg,webp|max:3072';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = $request->user() ?: Auth::user();
            $data = $request->except(['foto_produk', 'kategori_nama', 'kategori_slug']);
            $data['user_id'] = $user->id; // Set Pemilik Produk

            $resolvedKategori = $this->resolveKategoriForApi($request);
            if ($resolvedKategori) {
                $data['kategori_produk_id'] = $resolvedKategori->id;
            }

            // 1. Self-healing schema: pastikan kolom baru ada di tabel produk
            if (!Schema::hasColumn('produk', 'tipe_produk')) {
                try {
                    Schema::table('produk', function (Blueprint $table) {
                        $table->string('tipe_produk')->default('ready_stock')->nullable()->after('stok');
                    });
                    $data['tipe_produk'] = $request->input('tipe_produk', 'ready_stock');
                } catch (\Throwable $th) {
                    unset($data['tipe_produk']);
                }
            } else {
                $data['tipe_produk'] = $request->input('tipe_produk', 'ready_stock');
            }

            if (!Schema::hasColumn('produk', 'estimasi_panen')) {
                try {
                    Schema::table('produk', function (Blueprint $table) {
                        $table->string('estimasi_panen')->nullable()->after('tipe_produk');
                    });
                    $data['estimasi_panen'] = $request->input('estimasi_panen');
                } catch (\Throwable $th) {
                    unset($data['estimasi_panen']);
                }
            } else {
                $data['estimasi_panen'] = $request->input('estimasi_panen');
            }

            if (!Schema::hasColumn('produk', 'satuan')) {
                try {
                    Schema::table('produk', function (Blueprint $table) {
                        $table->string('satuan')->default('pcs')->nullable()->after('harga');
                    });
                    $kategori = KategoriProduk::find($data['kategori_produk_id'] ?? null);
                    $data['satuan'] = $data['satuan'] ?? ($kategori?->satuan_default ?? 'pcs');
                } catch (\Throwable $th) {
                    unset($data['satuan']);
                }
            } else {
                if (empty($data['satuan'])) {
                    $kategori = KategoriProduk::find($data['kategori_produk_id'] ?? null);
                    $data['satuan'] = $kategori?->satuan_default ?? 'pcs';
                }
                $catObj = KategoriProduk::find($data['kategori_produk_id'] ?? null);
                if (strtolower(trim((string) ($data['satuan'] ?? ''))) === 'pcs' &&
                    (in_array((int) ($data['kategori_produk_id'] ?? 0), [1, 6], true) ||
                     in_array(strtolower((string) ($catObj?->slug ?? '')), ['buah-durian', 'durian-segar'], true) ||
                     ($data['tipe_produk'] ?? 'ready_stock') === 'booking_panen')) {
                    $data['satuan'] = 'kg';
                }
            }

            // 2. Upload Foto jika ada
            if ($request->hasFile('foto_produk')) {
                try {
                    Storage::disk('public')->makeDirectory('produk');
                } catch (\Throwable $e) {}
                $path = $request->file('foto_produk')->store('produk', 'public');
                $data['foto_produk'] = $path;
            }

            // 3. Simpan ke Database
            $produk = Produk::create($data);
            $produk->load(['user', 'kategoriProduk']);

            if ((int) $produk->stok > 0) {
                MutasiStok::record(
                    $produk,
                    'in',
                    (int) $produk->stok,
                    0,
                    (int) $produk->stok,
                    'Stok awal produk baru'
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Produk Durian Berhasil Ditambahkan',
                'data' => $produk
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan produk: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Update Produk
     */
    public function apiUpdate(Request $request, $id)
    {
        $user = $request->user() ?: Auth::user();

        // 1. Cari Produk milik pekebun yang sedang login (Cegah IDOR)
        $query = Produk::query();
        if ($user && $user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }
        $produk = $query->find($id);

        if (!$produk) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan atau bukan milik Anda'], 404);
        }

        $hasCategoryName = $request->filled('kategori_nama') || $request->filled('kategori_slug');
        $rules = [
            'nama_produk' => 'required|string|max:255',
            'harga'       => 'required|numeric|min:0',
            'stok'        => 'required|integer|min:0',
            'kategori_produk_id' => $hasCategoryName
                ? 'nullable|integer'
                : 'required|exists:kategori_produk,id',
            'kategori_nama' => 'nullable|string|max:120',
            'kategori_slug' => 'nullable|string|max:120',
            'deskripsi'   => 'nullable|string',
            'tipe_produk' => 'nullable|string|in:ready_stock,booking_panen',
            'estimasi_panen' => 'nullable|string|max:255',
        ];

        if ($request->hasFile('foto_produk')) {
            $rules['foto_produk'] = 'image|mimes:jpeg,png,jpg,webp|max:3072';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $oldStok = (int) $produk->stok;
            $resolvedKategori = $this->resolveKategoriForApi($request);
            // Update Data Teks
            $produk->nama_produk = $request->nama_produk;
            $produk->deskripsi   = $request->deskripsi;
            $produk->harga       = $request->harga;
            $produk->stok        = $request->stok;
            $produk->kategori_produk_id = $resolvedKategori ? $resolvedKategori->id : $request->kategori_produk_id;
            if ($request->has('tipe_produk') && Schema::hasColumn('produk', 'tipe_produk')) {
                $produk->tipe_produk = $request->tipe_produk;
            }
            if ($request->has('estimasi_panen') && Schema::hasColumn('produk', 'estimasi_panen')) {
                $produk->estimasi_panen = $request->estimasi_panen;
            }
            if ($request->has('satuan') && Schema::hasColumn('produk', 'satuan')) {
                $produk->satuan = $request->satuan;
            }
            $produk->load('kategoriProduk');
            if (Schema::hasColumn('produk', 'satuan')) {
                $produk->satuan = $produk->getSatuanDisplayAttribute();
            }

            // Cek Apakah Ada Gambar Baru?
            if ($request->hasFile('foto_produk')) {
                try {
                    Storage::disk('public')->makeDirectory('produk');
                } catch (\Throwable $e) {}
                // Hapus gambar lama jika ada (opsional, biar server gak penuh)
                if ($produk->foto_produk && Storage::disk('public')->exists($produk->foto_produk)) {
                    Storage::disk('public')->delete($produk->foto_produk);
                }

                $path = $request->file('foto_produk')->store('produk', 'public');
                $produk->foto_produk = $path;
            }

            $produk->save();
            $produk->load(['user', 'kategoriProduk']);

            $newStok = (int) $produk->stok;
            if ($newStok !== $oldStok) {
                $diff = $newStok - $oldStok;
                MutasiStok::record(
                    $produk,
                    $diff > 0 ? 'in' : 'out',
                    abs($diff),
                    $oldStok,
                    $newStok,
                    'Pembaruan stok dari menu Produk'
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil diperbarui!',
                'data'    => $produk
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Hapus Produk
     */
    public function apiDestroy(Request $request, $id)
    {
        $user = $request->user();
        $produk = Produk::find($id);

        if (!$produk) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan'], 404);
        }

        if ($user->role !== 'admin' && $produk->user_id != $user->id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin menghapus produk ini'], 403);
        }

        try {
            // Hapus file foto jika ada
            if ($produk->foto_produk && Storage::disk('public')->exists($produk->foto_produk)) {
                Storage::disk('public')->delete($produk->foto_produk);
            }

            $produk->delete();

            return response()->json([
                'success' => true,
                'message' => 'Produk Berhasil Dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus produk: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Penyesuaian Stok Produk Kebun (Masuk / Keluar)
     */
    public function apiAdjustStock(Request $request, $id)
    {
        $user = $request->user() ?: Auth::user();
        $query = Produk::query();
        if ($user && $user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }
        $produk = $query->find($id);

        if (!$produk) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan atau bukan milik Anda'], 404);
        }

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:in,out',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $qty = (int) $request->quantity;
        $oldStok = (int) $produk->stok;
        if ($request->type === 'in') {
            $produk->stok = $oldStok + $qty;
        } else {
            if ($oldStok < $qty) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok tidak mencukupi untuk pengurangan sejumlah ' . $qty . ' ' . ($produk->satuan ?? 'kg') . '.',
                ], 422);
            }
            $produk->stok = $oldStok - $qty;
        }

        $produk->loadMissing('kategoriProduk');
        $normalizedUnit = $produk->getSatuanDisplayAttribute();
        if (strtolower((string) $produk->satuan) !== strtolower($normalizedUnit)) {
            $produk->satuan = $normalizedUnit;
        }
        $produk->save();
        $newStok = (int) $produk->stok;

        $notes = trim((string) $request->input('notes', ''));
        $mutasi = MutasiStok::record(
            $produk,
            $request->type,
            $qty,
            $oldStok,
            $newStok,
            $notes !== '' ? $notes : ($request->type === 'in' ? 'Restok panen kebun' : 'Penjualan kebun langsung')
        );
        if ($mutasi) {
            $mutasi->load('produk.kategoriProduk');
            $mutasi->satuan = MutasiStok::resolveHistorySatuan($mutasi);
        }

        return response()->json([
            'success' => true,
            'message' => 'Stok produk berhasil diperbarui.',
            'data' => $produk,
            'mutasi' => $mutasi,
        ]);
    }

    /**
     * API: Ambil Riwayat Mutasi Stok Milik Pekebun
     */
    public function apiStockHistories(Request $request)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        MutasiStok::ensureTableExists();

        $query = MutasiStok::with('produk.kategoriProduk')->orderByDesc('id');
        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $histories = $query->limit(200)->get();
        $histories->transform(function ($item) {
            $item->satuan = MutasiStok::resolveHistorySatuan($item);
            if ($item->produk) {
                $item->produk->satuan = $item->produk->getSatuanDisplayAttribute();
            }
            return $item;
        });

        return response()->json([
            'success' => true,
            'histories' => $histories,
        ]);
    }

    /**
     * Resolve KategoriProduk dari nama/slug (prioritas) atau fallback ID legacy agar
     * pilihan kategori dari mobile selalu sinkron dengan ID database aktif.
     */
    private function resolveKategoriForApi(Request $request): ?KategoriProduk
    {
        $requestedName = trim((string) $request->input('kategori_nama', ''));
        $requestedSlug = trim((string) $request->input('kategori_slug', ''));
        $needle = strtolower($requestedSlug !== '' ? $requestedSlug : $requestedName);

        if ($needle !== '') {
            $canonical = match (true) {
                str_contains($needle, 'bibit') => [
                    'slugs' => ['bibit-durian'],
                    'likes' => ['bibit'],
                    'create' => [
                        'nama_kategori' => 'Bibit Durian',
                        'slug' => 'bibit-durian',
                        'tipe_penjualan' => 'langsung',
                        'satuan_default' => 'bibit',
                        'dp_amount' => 0,
                    ],
                ],
                str_contains($needle, 'olahan') || str_contains($needle, 'turunan') => [
                    'slugs' => ['produk-turunan-durian', 'olahan-durian'],
                    'likes' => ['turunan', 'olahan'],
                    'create' => [
                        'nama_kategori' => 'Produk Turunan Durian',
                        'slug' => 'produk-turunan-durian',
                        'tipe_penjualan' => 'langsung',
                        'satuan_default' => 'pcs',
                        'dp_amount' => 0,
                    ],
                ],
                str_contains($needle, 'perawatan') || str_contains($needle, 'pupuk') => [
                    'slugs' => ['perawatan-pupuk-kebun', 'perawatan-pupuk'],
                    'likes' => ['perawatan', 'pupuk'],
                    'create' => [
                        'nama_kategori' => 'Perawatan & Pupuk Kebun',
                        'slug' => 'perawatan-pupuk-kebun',
                        'tipe_penjualan' => 'langsung',
                        'satuan_default' => 'pcs',
                        'dp_amount' => 0,
                    ],
                ],
                default => [
                    'slugs' => ['buah-durian', 'durian-segar'],
                    'likes' => ['buah durian', 'durian segar'],
                    'create' => [
                        'nama_kategori' => 'Buah Durian',
                        'slug' => 'buah-durian',
                        'tipe_penjualan' => 'booking_dp',
                        'satuan_default' => 'kg',
                        'dp_amount' => 50000,
                    ],
                ],
            };

            $found = KategoriProduk::whereIn('slug', $canonical['slugs'])->first();
            if (!$found) {
                $found = KategoriProduk::where(function ($q) use ($canonical) {
                    foreach ($canonical['likes'] as $like) {
                        $q->orWhere('nama_kategori', 'like', '%' . $like . '%');
                    }
                })->first();
            }
            if (!$found) {
                $createData = $canonical['create'];
                if (!Schema::hasColumn('kategori_produk', 'tipe_penjualan')) {
                    unset($createData['tipe_penjualan'], $createData['satuan_default'], $createData['dp_amount']);
                }
                $found = KategoriProduk::create($createData);
            }
            return $found;
        }

        $id = $request->input('kategori_produk_id');
        $kategori = $id ? KategoriProduk::find($id) : null;
        if ($kategori) {
            $slug = strtolower((string) $kategori->slug);
            $namaProduk = strtolower((string) $request->input('nama_produk', ''));
            $tipeProduk = (string) $request->input('tipe_produk', 'ready_stock');
            $satuan = strtolower((string) $request->input('satuan', ''));

            if (in_array($slug, ['sayuran', 'sayur'], true)
                && ($tipeProduk === 'booking_panen' || $satuan === 'kg' || str_contains($namaProduk, 'durian'))) {
                $durian = KategoriProduk::whereIn('slug', ['buah-durian', 'durian-segar'])->first();
                if ($durian) {
                    return $durian;
                }
            }
            if (in_array($slug, ['buah-buahan', 'biji-bijian'], true)
                && (str_contains($namaProduk, 'dodol') || str_contains($namaProduk, 'lempuk')
                    || str_contains($namaProduk, 'tempoyak') || str_contains($namaProduk, 'pancake')
                    || str_contains($namaProduk, 'olahan'))) {
                $olahan = KategoriProduk::whereIn('slug', ['produk-turunan-durian', 'olahan-durian'])->first();
                if ($olahan) {
                    return $olahan;
                }
            }
        }

        return $kategori;
    }
}


