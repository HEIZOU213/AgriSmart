<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Menghapus tabel pengadaan_bibit beserta 3 trigger audit trail terkait
     * karena fitur Pengadaan Bibit tidak lagi digunakan pada modul Pembibitan.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            foreach ([
                'tr_pengadaan_bibit_after_insert',
                'tr_pengadaan_bibit_after_update',
                'tr_pengadaan_bibit_after_delete',
            ] as $trigger) {
                DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
            }
        }

        Schema::dropIfExists('pengadaan_bibit');
    }

    public function down(): void
    {
        if (!Schema::hasTable('pengadaan_bibit')) {
            Schema::create('pengadaan_bibit', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('nama_supplier', 150);
                $table->string('nama_varietas', 100);
                $table->integer('jumlah');
                $table->decimal('harga_satuan', 12, 2)->default(0);
                $table->date('tanggal');
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
    }
};
