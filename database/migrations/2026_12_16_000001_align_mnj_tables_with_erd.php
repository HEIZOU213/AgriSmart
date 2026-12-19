<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Persediaan Kebun (stok_barang): relasi Lahan (1) -> (N) Persediaan Kebun
        if (Schema::hasTable('stok_barang') && !Schema::hasColumn('stok_barang', 'lahan_id')) {
            Schema::table('stok_barang', function (Blueprint $table) {
                $table->foreignId('lahan_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('lahan')
                    ->nullOnDelete();
            });
        }

        // 2. Biaya Operasional: relasi Lahan (1) -> (N) Biaya Operasional + kategori_biaya
        if (Schema::hasTable('biaya_operasional')) {
            Schema::table('biaya_operasional', function (Blueprint $table) {
                if (!Schema::hasColumn('biaya_operasional', 'lahan_id')) {
                    $table->foreignId('lahan_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('lahan')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('biaya_operasional', 'kategori_biaya')) {
                    $table->string('kategori_biaya', 100)
                        ->nullable()
                        ->after('lahan_id');
                }
            });
        }

        // 3. Hasil Panen: tambah satuan & kualitas sesuai ERD
        if (Schema::hasTable('hasil_panen')) {
            Schema::table('hasil_panen', function (Blueprint $table) {
                if (!Schema::hasColumn('hasil_panen', 'satuan')) {
                    $table->string('satuan', 30)
                        ->default('Kg')
                        ->after('jumlah_kg');
                }
                if (!Schema::hasColumn('hasil_panen', 'kualitas')) {
                    $table->string('kualitas', 50)
                        ->nullable()
                        ->after('satuan');
                }
            });
        }

        // 4. Jadwal Tanam & Panen (jadwal_kebun): tambah varietas_durian, tanggal_tanam, tanggal_panen
        if (Schema::hasTable('jadwal_kebun')) {
            Schema::table('jadwal_kebun', function (Blueprint $table) {
                if (!Schema::hasColumn('jadwal_kebun', 'varietas_durian')) {
                    $table->string('varietas_durian', 100)
                        ->nullable()
                        ->after('lahan_id');
                }
                if (!Schema::hasColumn('jadwal_kebun', 'tanggal_tanam')) {
                    $table->date('tanggal_tanam')
                        ->nullable()
                        ->after('varietas_durian');
                }
                if (!Schema::hasColumn('jadwal_kebun', 'tanggal_panen')) {
                    $table->date('tanggal_panen')
                        ->nullable()
                        ->after('tanggal_tanam');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jadwal_kebun')) {
            Schema::table('jadwal_kebun', function (Blueprint $table) {
                foreach (['tanggal_panen', 'tanggal_tanam', 'varietas_durian'] as $col) {
                    if (Schema::hasColumn('jadwal_kebun', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('hasil_panen')) {
            Schema::table('hasil_panen', function (Blueprint $table) {
                foreach (['kualitas', 'satuan'] as $col) {
                    if (Schema::hasColumn('hasil_panen', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('biaya_operasional')) {
            Schema::table('biaya_operasional', function (Blueprint $table) {
                if (Schema::hasColumn('biaya_operasional', 'kategori_biaya')) {
                    $table->dropColumn('kategori_biaya');
                }
                if (Schema::hasColumn('biaya_operasional', 'lahan_id')) {
                    $table->dropForeign(['lahan_id']);
                    $table->dropColumn('lahan_id');
                }
            });
        }

        if (Schema::hasTable('stok_barang') && Schema::hasColumn('stok_barang', 'lahan_id')) {
            Schema::table('stok_barang', function (Blueprint $table) {
                $table->dropForeign(['lahan_id']);
                $table->dropColumn('lahan_id');
            });
        }
    }
};
