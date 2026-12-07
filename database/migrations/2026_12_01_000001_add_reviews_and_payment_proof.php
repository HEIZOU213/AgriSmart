<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                if (!Schema::hasColumn('pesanan', 'bukti_pembayaran')) {
                    $table->string('bukti_pembayaran')->nullable()->after('status');
                }
                if (!Schema::hasColumn('pesanan', 'payment_method')) {
                    $table->string('payment_method', 50)->nullable()->after('bukti_pembayaran');
                }
                if (!Schema::hasColumn('pesanan', 'shipping_type')) {
                    $table->string('shipping_type', 30)->nullable()->after('payment_method');
                }
                if (!Schema::hasColumn('pesanan', 'ongkir')) {
                    $table->decimal('ongkir', 12, 2)->default(0)->after('shipping_type');
                }
            });
        }

        if (!Schema::hasTable('ulasan_produk')) {
            Schema::create('ulasan_produk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pesanan_id')->constrained('pesanan')->onDelete('cascade');
                $table->foreignId('produk_id')->constrained('produk')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->unsignedTinyInteger('rating');
                $table->text('komentar')->nullable();
                $table->timestamps();

                $table->unique(['pesanan_id', 'produk_id', 'user_id'], 'ulasan_pesanan_produk_user_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan_produk');
    }
};
