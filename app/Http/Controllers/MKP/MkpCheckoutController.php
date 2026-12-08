<?php

namespace App\Http\Controllers\MKP;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use App\Models\Keranjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class MkpCheckoutController extends Controller
{
    /**
     * Tampilkan halaman checkout (Hanya item yang dipilih).
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        $selectedCartIds = $request->input('selected', []);

        if (empty($selectedCartIds)) {
            return redirect()->route('cart.index')->with('error', 'Silakan pilih produk yang ingin dibeli terlebih dahulu.');
        }

        $cartItems = Keranjang::where('user_id', $userId)
            ->whereIn('id', $selectedCartIds)
            ->with('produk.user')
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Produk yang dipilih tidak ditemukan.');
        }

        $cart = [];
        $total = 0;

        foreach ($cartItems as $item) {
            if ($item->jumlah > $item->produk->stok) {
                return redirect()->route('cart.index')
                    ->with('error', "Stok untuk produk {$item->produk->nama_produk} tidak mencukupi.");
            }

            $cart[] = [
                "id" => $item->id,
                "produk_id" => $item->produk_id,
                "nama" => $item->produk->nama_produk,
                "jumlah" => $item->jumlah,
                "harga" => $item->produk->harga,
                "foto" => $item->produk->foto_produk,
                "petani" => $item->produk->user ? $item->produk->user->name : 'AgriSmart Seller',
                "subtotal" => $item->produk->harga * $item->jumlah
            ];
            $total += $item->produk->harga * $item->jumlah;
        }

        return view('mkp.mkp_checkout.index', [
            'cart' => $cart,
            'user' => Auth::user(),
            'total' => $total,
            'selectedCartIds' => $selectedCartIds
        ]);
    }

    /**
     * Proses Checkout: MEMECAH Pesanan & GENERATE MIDTRANS TOKEN
     */
    public function store(Request $request)
    {
        $userId = Auth::id();
        $request->validate([
            'alamat_kirim' => 'required|string',
            'selected_cart_ids' => 'required|array',
            'selected_cart_ids.*' => 'exists:keranjangs,id'
        ]);

        $selectedIds = $request->input('selected_cart_ids');
        $cartItems = Keranjang::where('user_id', $userId)
            ->whereIn('id', $selectedIds)
            ->with(['produk.user', 'produk.kategoriProduk'])
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Tidak ada produk yang diproses.');
        }

        $groupedItems = $cartItems->groupBy(fn($item) => $item->produk->user_id);

        DB::beginTransaction();
        try {
            foreach ($groupedItems as $petaniId => $items) {
                $seller = \App\Models\User::find($petaniId);

                // Deteksi apakah ada produk Buah Durian (Sistem Booking DP Rp 100.000)
                $isBookingDurian = $items->contains(function ($it) {
                    return $it->produk && ($it->produk->isBookingDurian() || $it->produk->kategoriProduk?->slug === 'buah-durian');
                });

                $totalPerPetani = 0;
                foreach ($items as $item) {
                    $itemIsBookingDurian = $item->produk && ($item->produk->isBookingDurian() || $item->produk->kategoriProduk?->slug === 'buah-durian');
                    if ($itemIsBookingDurian && $item->jumlah < 2) {
                        DB::rollBack();
                        return redirect()->route('cart.index')->with('error', 'Minimal pemesanan untuk Buah Durian (' . $item->produk->nama_produk . ') adalah 2 kg.');
                    }

                    if ($item->produk->stok < $item->jumlah) {
                        DB::rollBack();
                        return redirect()->route('cart.index')->with('error', 'Stok produk ' . $item->produk->nama_produk . ' habis!');
                    }
                    $totalPerPetani += $item->produk->harga * $item->jumlah;
                }

                // Zero admin penampungan: pembayaran langsung ke akun Midtrans Pekebun
                $adminFee = 0;

                if ($isBookingDurian) {
                    $dpAmount = 100000; // DP flat wajib Rp 100.000 dengan minimal pembelian 2 kg
                    $sellerIncome = $dpAmount;
                    $grossAmount = $dpAmount;
                    $kodePesanan = 'BKG-' . date('Ymd') . '-' . strtoupper(Str::random(6));
                    $tipePesanan = 'booking_durian';
                } else {
                    $dpAmount = 0;
                    $sellerIncome = $totalPerPetani;
                    $grossAmount = $totalPerPetani;
                    $kodePesanan = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6));
                    $tipePesanan = 'langsung';
                }

                $pesanan = new Pesanan();
                $pesanan->user_id = $userId;
                $pesanan->kode_pesanan = $kodePesanan;
                $pesanan->tipe_pesanan = $tipePesanan;
                $pesanan->total_harga = $grossAmount;
                $pesanan->dp_amount = $dpAmount;
                $pesanan->alamat_kirim = $request->alamat_kirim;
                $pesanan->admin_fee = $adminFee;
                $pesanan->seller_income = $sellerIncome;
                $pesanan->status = 'pending';
                $pesanan->save();

                foreach ($items as $item) {
                    DetailPesanan::create([
                        'pesanan_id' => $pesanan->id,
                        'produk_id' => $item->produk_id,
                        'jumlah' => $item->jumlah,
                        'harga_satuan' => $item->produk->harga,
                    ]);
                    Produk::find($item->produk_id)->decrement('stok', $item->jumlah);
                }

                $params = [
                    'transaction_details' => [
                        'order_id' => $pesanan->kode_pesanan,
                        'gross_amount' => (int) $grossAmount,
                    ],
                    'customer_details' => [
                        'first_name' => Auth::user()->name,
                        'email' => Auth::user()->email,
                    ],
                ];

                // Konfigurasi Midtrans dinamis per-Pekebun
                $sellerServerKey = $seller?->getMidtransServerKey();
                $sellerIsProduction = $seller?->isMidtransProduction() ?? false;

                if (app()->environment('testing') || empty($sellerServerKey)) {
                    $pesanan->snap_token = 'MOCK-SNAP-TOKEN-' . Str::random(12);
                } else {
                    try {
                        Config::$serverKey = $sellerServerKey;
                        Config::$isProduction = $sellerIsProduction;
                        Config::$isSanitized = true;
                        Config::$is3ds = true;
                        $pesanan->snap_token = Snap::getSnapToken($params);
                    } catch (\Exception $snapException) {
                        \Illuminate\Support\Facades\Log::warning('Midtrans Snap generation fallback: ' . $snapException->getMessage());
                        $pesanan->snap_token = 'FALLBACK-SNAP-' . Str::random(12);
                    }
                }
                $pesanan->save();
            }

            Keranjang::where('user_id', $userId)->whereIn('id', $selectedIds)->delete();
            DB::commit();

            return redirect()->route('konsumen.pesanan.index')->with('success', 'Pesanan dibuat. Silakan selesaikan pembayaran.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('cart.index')->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /**
     * Tampilan setelah bayar (Redirect Frontend)
     * Digunakan untuk rute /payment-finish agar tidak Error "Invalid Signature"
     */
    public function paymentFinish(Request $request)
    {
        $rawOrderId = $request->query('order_id');
        $isPelunasan = str_starts_with((string)$rawOrderId, 'PELUNASAN-');
        $orderId = $isPelunasan ? substr($rawOrderId, 10) : $rawOrderId;

        $pesanan = Pesanan::where('kode_pesanan', $orderId)->first();

        if (!$pesanan) return redirect('/')->with('error', 'Pesanan tidak ditemukan.');

        if ($isPelunasan) {
            return redirect()->route('konsumen.pesanan.kwitansi', $pesanan->id)->with('success', 'Pelunasan Berhasil!');
        }

        // Hanya tampilkan status berdasarkan data terakhir di database
        if (in_array($pesanan->status, ['paid', 'settlement', 'success', 'booked'])) {
            return redirect()->route('konsumen.pesanan.show', $pesanan->id)->with('success', 'Pembayaran Berhasil!');
        }
        return redirect()->route('konsumen.pesanan.show', $pesanan->id)->with('info', 'Status: ' . $pesanan->status);
    }

    /**
     * Webhook Midtrans (Backend to Backend)
     * Rute ini dipanggil otomatis oleh server Midtrans di background
     */
    public function callback(Request $request)
    {
        $rawOrderId = $request->order_id;
        $isPelunasan = str_starts_with((string)$rawOrderId, 'PELUNASAN-');
        $lookupOrderId = $isPelunasan ? substr($rawOrderId, 10) : $rawOrderId;

        // Gunakan eager loading untuk efisiensi
        $pesanan = Pesanan::with(['detailPesanan.produk.user'])->where('kode_pesanan', $lookupOrderId)->first();
        
        if (!$pesanan) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $seller = $pesanan->getPekebun();
        $serverKey = $seller?->getMidtransServerKey() ?: config('services.midtrans.server_key');

        $hashed = hash("sha512", $rawOrderId . $request->status_code . $request->gross_amount . $serverKey);

        if (!hash_equals($hashed, $request->signature_key)) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $status = $request->transaction_status;
        
        // Gunakan DB Transaction agar update status dan saldo aman
        DB::transaction(function () use ($pesanan, $status, $isPelunasan, $seller, $request) {
            if ($status == 'capture' || $status == 'settlement') {
                if ($isPelunasan) {
                    $pesanan->update([
                        'status' => 'paid',
                        'pelunasan_paid_at' => now(),
                    ]);
                    if ($seller) {
                        $seller->increment('saldo', $pesanan->sisa_pelunasan ?: (float)$request->gross_amount);
                    }
                } elseif ($pesanan->isBookingDurian() && $pesanan->status == 'pending') {
                    $pesanan->update([
                        'status' => 'booked',
                        'dp_paid_at' => now(),
                    ]);
                    if ($seller) {
                        $seller->increment('saldo', $pesanan->dp_amount);
                    }
                } elseif ($pesanan->status == 'pending') {
                    $pesanan->update(['status' => 'paid']);
                    if ($seller) {
                        $seller->increment('saldo', $pesanan->seller_income);
                    }
                }
            } elseif (in_array($status, ['expire', 'cancel', 'deny'])) {
                if ($pesanan->status !== 'cancelled') {
                    // Kembalikan stok
                    foreach ($pesanan->detailPesanan as $detail) {
                        if ($detail->produk) {
                            $detail->produk->increment('stok', $detail->jumlah);
                        }
                    }
                    $pesanan->update(['status' => 'cancelled']);
                }
            }
        });

        return response()->json(['message' => 'OK']);
    }

    /**
     * Batalkan Pesanan Manual oleh User (Delegasikan ke Konsumen\PesananController)
     */
    public function cancelOrder($id)
    {
        return app(\App\Http\Controllers\MKP\MkpPesananKonsumenController::class)->cancel($id);
    }
    
     // ================= API SECTION (Mobile & IoT) =================

    public function apiProcess(Request $request)
    {
        // Validasi Input API
        $request->validate([
            'alamat_pengiriman' => 'required|string',
        ]);

        $userId = Auth::id();

        // 2. Ambil Data Keranjang atau Data Items langsung (Direct Buy / Booking)
        $cartItems = collect();
        if ($request->has('items') && is_array($request->items) && count($request->items) > 0) {
            foreach ($request->items as $it) {
                $pId = $it['product_id'] ?? $it['id'] ?? null;
                $qty = $it['quantity'] ?? $it['jumlah'] ?? $it['qty'] ?? 1;
                if ($pId) {
                    $prod = Produk::with('user')->find($pId);
                    if ($prod) {
                        $cartItems->push((object)[
                            'produk_id' => $prod->id,
                            'jumlah' => (int)$qty,
                            'produk' => $prod
                        ]);
                    }
                }
            }
        } else {
            $cartItems = Keranjang::where('user_id', $userId)->with('produk.user')->get();
        }

        if ($cartItems->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Keranjang atau item pesanan kosong'], 400);
        }

        // 3. GROUPING: Pisahkan item berdasarkan ID Pekebun (User ID pemilik produk)
        // Ini agar jika beli dari 2 pekebun durian, jadi 2 Pesanan berbeda.
        $groupedItems = $cartItems->groupBy(function ($item) {
            return $item->produk->user_id;
        });

        DB::beginTransaction();

        try {
            $createdOrders = []; // Untuk menampung pesanan yang berhasil dibuat

            // Loop setiap kelompok pekebun durian
            foreach ($groupedItems as $petaniId => $items) {
                $seller = \App\Models\User::find($petaniId);

                // Cek apakah ada produk Buah Durian
                $isBookingDurian = ($request->has('type') && $request->type == 'booking_panen') || $items->contains(function ($it) {
                    return $it->produk && ($it->produk->isBookingDurian() || $it->produk->kategoriProduk?->slug === 'buah-durian');
                });

                // A. Hitung Total per Pekebun & Cek Stok
                $totalPerPetani = 0;
                foreach ($items as $item) {
                    // Cek Stok
                    $itemIsBookingDurian = $item->produk && ($item->produk->isBookingDurian() || $item->produk->kategoriProduk?->slug === 'buah-durian');
                    if ($itemIsBookingDurian && $item->jumlah < 2) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Minimal pemesanan untuk Buah Durian (' . $item->produk->nama_produk . ') adalah 2 kg.'
                        ], 400);
                    }

                    if ($item->produk->stok < $item->jumlah) {
                        DB::rollBack(); // Batalkan semua jika ada 1 stok kurang
                        return response()->json([
                            'success' => false,
                            'message' => 'Stok untuk produk ' . $item->produk->nama_produk . ' tidak mencukupi!'
                        ], 400);
                    }
                    $totalPerPetani += $item->produk->harga * $item->jumlah;
                }

                // Hitung Ongkir: Flat Rp 15.000 jika delivery / kirim ke alamat
                $shippingType = strtolower(trim((string)$request->input('shipping_type', $request->input('metode_pengiriman', ''))));
                $alamatKirimLower = strtolower(trim((string)$request->alamat_pengiriman));
                $isDelivery = ($shippingType === 'delivery' || $shippingType === 'kirim') || 
                              (!empty($alamatKirimLower) && !str_starts_with($alamatKirimLower, 'ambil'));

                $ongkir = $isDelivery ? (int)$request->input('ongkir', $request->input('shipping_cost', 15000)) : 0;
                $adminFee = 0; // Zero admin fee

                if ($isBookingDurian) {
                    $dpAmount = 100000; // DP flat wajib Rp 100.000 dengan minimal pembelian 2 kg
                    $grandTotal = $dpAmount + $ongkir;
                    $sellerIncome = $dpAmount;
                    $prefix = 'BKG-';
                    $tipePesanan = 'booking_durian';
                } else {
                    $dpAmount = 0;
                    $grandTotal = $totalPerPetani + $ongkir;
                    $sellerIncome = $totalPerPetani;
                    $prefix = ($request->input('payment_method') == 'cod') ? 'COD-' : 'INV-';
                    $tipePesanan = 'langsung';
                }

                // B. Buat Order Baru (Satu Order per Pekebun)
                $pesanan = Pesanan::create([
                    'user_id' => $userId,
                    'kode_pesanan' => $prefix . date('Ymd') . '-' . strtoupper(Str::random(6)),
                    'tipe_pesanan' => $tipePesanan,
                    'dp_amount' => $dpAmount,
                    'alamat_kirim' => $request->alamat_pengiriman,
                    'status' => 'pending',
                    'total_harga' => $grandTotal,
                    'admin_fee' => $adminFee,       // Zero fee
                    'seller_income' => $sellerIncome, // Pendapatan pekebun langsung
                    'is_seen' => 0,
                    'konsumen_arsip' => 0
                ]);

                // C. Simpan Detail Pesanan & POTONG STOK
                foreach ($items as $item) {
                    DetailPesanan::create([
                        'pesanan_id' => $pesanan->id,
                        'produk_id' => $item->produk_id,
                        'jumlah' => $item->jumlah,
                        'harga_satuan' => $item->produk->harga,
                    ]);

                    // Potong Stok Produk
                    $produk = Produk::find($item->produk_id);
                    if ($produk) {
                        $produk->decrement('stok', $item->jumlah);
                    }
                }

                // D. Generate Midtrans Token untuk Pesanan Ini (jika bukan COD)
                if ($request->input('payment_method') != 'cod') {
                    $sellerServerKey = $seller?->getMidtransServerKey();
                    $sellerIsProduction = $seller?->isMidtransProduction() ?? false;

                    $params = [
                        'transaction_details' => [
                            'order_id' => $pesanan->kode_pesanan,
                            'gross_amount' => (int) $grandTotal,
                        ],
                        'customer_details' => [
                            'first_name' => Auth::user()->name,
                            'email' => Auth::user()->email,
                        ],
                    ];

                    if (app()->environment('testing') || empty($sellerServerKey)) {
                        $pesanan->snap_token = 'MOCK-SNAP-TOKEN-' . Str::random(12);
                        $pesanan->save();
                    } else {
                        try {
                            Config::$serverKey = $sellerServerKey;
                            Config::$isProduction = $sellerIsProduction;
                            Config::$isSanitized = true;
                            Config::$is3ds = true;
                            $snapToken = Snap::getSnapToken($params);
                            $pesanan->snap_token = $snapToken;
                            $pesanan->save();
                        } catch (\Exception $e) {
                            \Log::error('Midtrans token failed for order ' . $pesanan->kode_pesanan . ': ' . $e->getMessage());
                            $pesanan->snap_token = 'FALLBACK-SNAP-' . Str::random(12);
                            $pesanan->save();
                        }
                    }
                }

                $pesanan->load('detailPesanan.produk');
                $createdOrders[] = $pesanan;
            }

            // E. Hapus Keranjang setelah semua berhasil
            if (!$request->has('items')) {
                Keranjang::where('user_id', $userId)->delete();
            } else {
                $orderedProductIds = $cartItems->pluck('produk_id')->toArray();
                Keranjang::where('user_id', $userId)->whereIn('produk_id', $orderedProductIds)->delete();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat',
                'data' => $createdOrders // Mengembalikan ARRAY pesanan (karena bisa lebih dari 1)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Verifikasi atau Konfirmasi Pembayaran Midtrans (Mobile)
     */
    public function apiVerifyPayment(Request $request, $id)
    {
        $pesanan = Pesanan::with(['detailPesanan.produk.user'])->find($id);

        if (!$pesanan) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan'], 404);
        }

        if ($pesanan->user_id != Auth::id() && Auth::user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        DB::transaction(function () use ($pesanan) {
            if ($pesanan->status == 'pending') {
                $pesanan->update(['status' => 'paid']);

                if ($pesanan->detailPesanan->isNotEmpty()) {
                    $detail = $pesanan->detailPesanan->first();
                    if ($detail->produk && $detail->produk->user) {
                        $petani = $detail->produk->user;
                        $petani->increment('saldo', $pesanan->seller_income);
                    }
                }
            }
        });

        $pesanan->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran pesanan #' . $pesanan->kode_pesanan . ' berhasil diverifikasi!',
            'data' => $pesanan
        ]);
    }
}

