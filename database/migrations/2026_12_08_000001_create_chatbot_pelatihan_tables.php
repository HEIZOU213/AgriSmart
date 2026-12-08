<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat tiap permintaan "Latih Model" dari panel admin.
        Schema::create('chatbot_pelatihan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('dipicu_oleh')->nullable();   // id pengguna admin
            // antre | berjalan | selesai | ditolak (tidak lolos gerbang mutu) | gagal
            $t->string('status', 20)->default('antre')->index();
            $t->boolean('aktif')->default(false);                // true = model hasil pelatihan ini sedang dipakai
            $t->unsignedInteger('jumlah_latih')->nullable();
            $t->unsignedInteger('jumlah_ood')->nullable();
            $t->unsignedInteger('jumlah_dilewati')->nullable();  // baris yang sama dengan data validasi/uji
            $t->unsignedInteger('perubahan_saat_mulai')->default(0);
            $t->decimal('f1_baru', 6, 4)->nullable();
            $t->decimal('f1_lama', 6, 4)->nullable();
            $t->string('sidik_data', 64)->nullable();
            $t->text('pesan')->nullable();
            $t->text('log')->nullable();
            $t->timestamp('mulai_at')->nullable();
            $t->timestamp('selesai_at')->nullable();
            $t->timestamps();
        });

        // Satu baris (id = 1): jumlah perubahan data sejak pelatihan terakhir yang berhasil.
        Schema::create('chatbot_model_status', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->unsignedInteger('perubahan')->default(0);
            $t->string('sidik_terlatih', 64)->nullable();
            $t->decimal('f1_aktif', 6, 4)->nullable();
            $t->timestamp('dilatih_at')->nullable();
            $t->timestamp('perubahan_terakhir_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_model_status');
        Schema::dropIfExists('chatbot_pelatihan');
    }
};
