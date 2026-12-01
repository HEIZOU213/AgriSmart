<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Notifikasi;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\UlasanProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MarketplaceEnhancementController extends Controller
{
    /**
     * API: Upload foto bukti transfer / DANA oleh pembeli untuk pesanan tertentu.
     */
    public function uploadBuktiPembayaran(Request $request, $id)
    {
        $request->validate([
            'bukti_pembayaran' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
            'payment_method' => 'nullable|string|max:50',
        ]);

        $pesanan = Pesanan::with('detailPesanan.produk')->find($id);
        if (!$pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ((int) $pesanan->user_id !== (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak',
            ], 403);
        }

        if (!empty($pesanan->bukti_pembayaran) && Storage::disk('public')->exists($pesanan->bukti_pembayaran)) {
            Storage::disk('public')->delete($pesanan->bukti_pembayaran);
        }

        $path = $request->file('bukti_pembayaran')->store('bukti_pembayaran', 'public');
        $pesanan->bukti_pembayaran = $path;
        if ($request->filled('payment_method')) {
            $pesanan->payment_method = $request->input('payment_method');
        }
        $pesanan->save();

        try {
            $sellerId = optional($pesanan->detailPesanan->first()?->produk)->user_id;
            if ($sellerId) {
                Notifikasi::create([
                    'user_id' => $sellerId,
                    'judul' => 'Bukti Pembayaran #' . ($pesanan->kode_pesanan ?? $pesanan->id),
                    'pesan' => 'Pembeli telah mengunggah bukti transfer. Silakan cek dan verifikasi pesanan.',
                    'type' => 'info',
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan upload jika notifikasi gagal dibuat
        }

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah',
            'bukti_pembayaran' => $path,
            'bukti_url' => url('storage/' . $path),
            'data' => $pesanan->fresh(['detailPesanan.produk', 'ulasan']),
        ]);
    }

    /**
     * API: Simpan atau perbarui rating & ulasan pembeli untuk produk pada pesanan selesai.
     */
    public function storeReview(Request $request)
    {
        $request->validate([
            'pesanan_id' => 'required|integer|exists:pesanan,id',
            'produk_id' => 'required|integer|exists:produk,id',
            'rating' => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:1000',
        ]);

        $userId = Auth::id();
        $pesanan = Pesanan::where('id', $request->pesanan_id)
            ->where('user_id', $userId)
            ->first();

        if (!$pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        $statusLower = strtolower(trim((string) $pesanan->status));
        if (!in_array($statusLower, ['done', 'selesai', 'completed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan hanya dapat diberikan setelah pesanan selesai.',
            ], 422);
        }

        $hasProduct = DetailPesanan::where('pesanan_id', $pesanan->id)
            ->where('produk_id', $request->produk_id)
            ->exists();

        if (!$hasProduct) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak termasuk dalam pesanan tersebut.',
            ], 422);
        }

        $review = UlasanProduk::updateOrCreate(
            [
                'pesanan_id' => $pesanan->id,
                'produk_id' => $request->produk_id,
                'user_id' => $userId,
            ],
            [
                'rating' => (int) $request->rating,
                'komentar' => $request->komentar ? trim($request->komentar) : null,
            ]
        );

        try {
            $produk = Produk::find($request->produk_id);
            if ($produk && $produk->user_id) {
                Notifikasi::create([
                    'user_id' => $produk->user_id,
                    'judul' => 'Ulasan Baru (' . $review->rating . '/5)',
                    'pesan' => 'Produk "' . $produk->nama_produk . '" mendapat ulasan baru dari pembeli.',
                    'type' => 'success',
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $e) {
        }

        $review->load('user:id,name,foto_profil');

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih! Rating dan ulasan Anda telah tersimpan.',
            'data' => $review,
        ]);
    }

    /**
     * API: Ambil daftar rating & ulasan untuk satu produk.
     */
    public function getProductReviews($produkId)
    {
        $produk = Produk::find($produkId);
        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        $reviews = UlasanProduk::where('produk_id', $produkId)
            ->with('user:id,name,foto_profil')
            ->orderByDesc('created_at')
            ->get();

        $count = $reviews->count();
        $avg = $count > 0 ? round($reviews->avg('rating'), 1) : 0.0;

        return response()->json([
            'success' => true,
            'rating_avg' => $avg,
            'rating_count' => $count,
            'data' => $reviews,
        ]);
    }
}
