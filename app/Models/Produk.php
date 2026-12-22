<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    use SembunyikanDataUji;
    protected $casts = ['is_data_uji' => 'boolean'];

    use HasFactory;

    /**
     * Menentukan nama tabel yang terkait dengan model.
     *
     * @var string
     */
    protected $table = 'produk';

    // =================================================================
    // 🔥 SOLUSI PAMUNGKAS: AUTO LOAD RELASI
    // Tambahkan baris ini agar data Petani & Kategori SELALU terkirim
    // ke Flutter, tidak peduli lewat controller mana.
    // =================================================================
    protected $with = ['user', 'kategoriProduk'];

    /**
     * KOLOM YANG BOLEH DIISI (Mass Assignment)
     */
    protected $fillable = [
        'user_id',            // ID Petani
        'kategori_produk_id', // ID Kategori
        'nama_produk',
        'deskripsi',
        'harga',
        'satuan',
        'stok',
        'foto_produk',
        'tipe_produk',        // 'ready_stock' atau 'booking_panen'
        'estimasi_panen',     // Tanggal / waktu panen yang ditentukan petani
        'is_data_uji',        // data contoh akun uji chatbot (tersembunyi dari marketplace)
    ];

    /**
     * Relasi Many-to-One: Satu Produk dimiliki oleh satu User (Petani)
     */
    public function user(): BelongsTo
    {
        // Pastikan foreign key-nya benar 'user_id'
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi Many-to-One: Satu Produk dimiliki oleh satu Kategori Produk
     */
    public function kategoriProduk(): BelongsTo
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_produk_id');
    }

    /**
     * Relasi One-to-Many: Satu Produk bisa ada di banyak Detail Pesanan
     */
    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(UlasanProduk::class, 'produk_id');
    }

    /**
     * Apakah nama produk/kategori termasuk buah durian segar (satuan kg)?
     */
    public function isFreshDurianProduct(): bool
    {
        if ($this->tipe_produk === 'booking_panen') {
            return true;
        }

        $slug = strtolower(trim((string) ($this->kategoriProduk?->slug ?? '')));
        $catName = strtolower(trim((string) ($this->kategoriProduk?->nama_kategori ?? '')));
        if (in_array((int) $this->kategori_produk_id, [1, 6], true) ||
            in_array($slug, ['buah-durian', 'durian-segar'], true) ||
            str_contains($catName, 'buah') ||
            str_contains($catName, 'durian segar')) {
            return true;
        }

        $name = strtolower(trim((string) $this->nama_produk));
        if ($this->kategori_produk_id === null && str_contains($name, 'durian')) {
            foreach (['dodol', 'lempuk', 'tempoyak', 'pancake', 'keripik', 'biji', 'bibit', 'pupuk', 'olahan', 'daging', 'beku'] as $nonFresh) {
                if (str_contains($name, $nonFresh)) {
                    return false;
                }
            }
            return true;
        }

        return false;
    }

    /**
     * Satuan display text (misal: 'kg', 'bibit', 'pcs')
     */
    public function getSatuanDisplayAttribute(): string
    {
        $raw = trim((string) $this->satuan);
        if ($raw === '' || (strtolower($raw) === 'pcs' && $this->isFreshDurianProduct())) {
            if ($this->isFreshDurianProduct()) {
                return 'kg';
            }
            return $this->kategoriProduk?->satuan_default ?? 'pcs';
        }
        return $raw;
    }

    /**
     * Apakah produk ini kategori Buah Durian (booking DP) atau bertipe booking_panen?
     */
    public function isBookingDurian(): bool
    {
        if ($this->tipe_produk === 'booking_panen') {
            return true;
        }
        if ($this->kategoriProduk) {
            return $this->kategoriProduk->isBooking();
        }
        return false;
    }

    /**
     * Minimal kuantitas pemesanan:
     * 2 kg untuk produk buah/durian segar/kg atau booking panen; 1 untuk satuan selain kg (pcs/bibit/pack).
     */
    public function getMinOrderQty(): int
    {
        if ($this->isBookingDurian()) {
            return 2;
        }

        $unit = strtolower(trim((string) $this->getSatuanDisplayAttribute()));
        $slug = strtolower(trim((string) ($this->kategoriProduk?->slug ?? '')));
        $catName = strtolower(trim((string) ($this->kategoriProduk?->nama_kategori ?? '')));

        if ($unit === 'kg' ||
            in_array($slug, ['buah-durian', 'durian-segar'], true) ||
            in_array((int) $this->kategori_produk_id, [1, 6], true) ||
            str_contains($catName, 'buah') ||
            str_contains($catName, 'durian segar')) {
            return 2;
        }

        return 1;
    }
}