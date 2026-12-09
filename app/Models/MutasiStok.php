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
            $unit = strtoupper(trim((string) $produk->getSatuanDisplayAttribute()));
            if ($unit === '') {
                $unit = 'KG';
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
                'notes' => $notes ?: ($type === 'in' ? 'Restok panen kebun' : 'Pengurangan stok kebun'),
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
