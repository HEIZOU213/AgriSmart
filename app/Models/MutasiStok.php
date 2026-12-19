<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MutasiStok extends Model
{
    use HasFactory;

    protected $table = 'mutasi_stok';

    protected $fillable = [
        'user_id',
        'produk_id',
        'product_name',
        'satuan',
        'type',
        'quantity',
        'stok_sebelum',
        'stok_sesudah',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    /**
     * Pastikan tabel mutasi_stok tersedia (self-healing jika file di-upload ke hosting tanpa artisan migrate).
     */
    public static function ensureTableExists(): void
    {
        if (!Schema::hasTable('mutasi_stok')) {
            Schema::create('mutasi_stok', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('produk_id')->nullable()->index();
                $table->string('product_name');
                $table->string('satuan', 32)->default('KG');
                $table->enum('type', ['in', 'out']);
                $table->integer('quantity');
                $table->integer('stok_sebelum')->nullable();
                $table->integer('stok_sesudah')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Normalkan satuan riwayat mutasi agar produk durian segar selalu bertanda KG (termasuk data lama).
     */
    public static function resolveHistorySatuan(self $item): string
    {
        $rawUnit = strtoupper(trim((string) $item->satuan));
        if ($item->relationLoaded('produk') && $item->produk) {
            $prodUnit = strtoupper(trim((string) $item->produk->getSatuanDisplayAttribute()));
            if ($prodUnit !== '' && ($rawUnit === '' || ($rawUnit === 'PCS' && $prodUnit !== 'PCS'))) {
                return $prodUnit;
            }
        }

        $name = strtolower(trim((string) $item->product_name));
        if (($rawUnit === '' || $rawUnit === 'PCS') && str_contains($name, 'durian')) {
            $isNonFresh = false;
            foreach (['dodol', 'lempuk', 'tempoyak', 'pancake', 'keripik', 'biji', 'bibit', 'pupuk', 'olahan', 'daging', 'beku'] as $kw) {
                if (str_contains($name, $kw)) {
                    $isNonFresh = true;
                    break;
                }
            }
            if (!$isNonFresh) {
                return 'KG';
            }
        }

        return $rawUnit !== '' ? $rawUnit : 'KG';
    }

    /**
     * Catat satu riwayat mutasi stok secara aman tanpa menggagalkan transaksi utama.
     */
    public static function record(
        Produk $produk,
        string $type,
        int $quantity,
        ?int $stokSebelum = null,
        ?int $stokSesudah = null,
        ?string $notes = null
    ): ?self {
        if ($quantity <= 0) {
            return null;
        }

        try {
            self::ensureTableExists();
            $produk->loadMissing('kategoriProduk');
            $unit = strtoupper(trim((string) $produk->getSatuanDisplayAttribute()));
            if ($unit === '') {
                $unit = 'KG';
            }
            $cleanNotes = trim((string) ($notes ?: ($type === 'in' ? 'Restok panen kebun' : 'Pengurangan stok kebun')));
            if (mb_strlen($cleanNotes) > 250) {
                $cleanNotes = mb_substr($cleanNotes, 0, 250);
            }

            return self::create([
                'user_id' => (int) $produk->user_id,
                'produk_id' => (int) $produk->id,
                'product_name' => (string) ($produk->nama_produk ?: 'Produk Durian'),
                'satuan' => $unit,
                'type' => $type === 'out' ? 'out' : 'in',
                'quantity' => $quantity,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'notes' => $cleanNotes,
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
