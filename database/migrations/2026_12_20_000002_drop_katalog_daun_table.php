<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Menghapus tabel katalog_daun karena fitur Katalog Daun
     * tidak lagi digunakan pada modul Pembibitan.
     */
    public function up(): void
    {
        Schema::dropIfExists('katalog_daun');
    }

    public function down(): void
    {
        if (!Schema::hasTable('katalog_daun')) {
            Schema::create('katalog_daun', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('nama_varietas', 100);
                $table->string('kode_varietas', 30)->nullable();
                $table->string('bentuk_daun', 120);
                $table->string('ujung_daun', 120);
                $table->string('pangkal_daun', 120);
                $table->string('tepi_daun', 120);
                $table->string('warna_daun', 120);
                $table->string('ukuran_daun', 120);
                $table->text('ciri_khas');
                $table->string('gambar_daun', 255)->nullable();
                $table->timestamps();
            });
        }
    }
};
