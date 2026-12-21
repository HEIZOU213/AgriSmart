<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/**
 * Tahap 4B perbaikan: aditif saja.
 * - kelas kandidat/aktif/versi untuk gerbang cakupan kelas,
 * - kunci idempotensi aktivasi (anti aktivasi ganda),
 * - sesi demo + jurnal perubahan per sesi untuk snapshot selektif,
 * - aktivasi_status dilebarkan (menunggu-verifikasi, ditolak-kelas-berbeda).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_pelatihan', function (Blueprint $t) {
            $t->json('kelas_json')->nullable();
            $t->string('aktivasi_kunci', 64)->nullable()->unique();
            $t->string('aktivasi_status', 40)->default('belum')->change();
        });
        Schema::table('chatbot_model_status', function (Blueprint $t) {
            $t->json('kelas_aktif_json')->nullable();
            // Override konfigurasi latih yang dapat dipulihkan snapshot demo;
            // null = ikuti .env/config.
            $t->boolean('konfig_latih_hanya_valid')->nullable();
            $t->decimal('konfig_toleransi_f1', 4, 3)->nullable();
        });
        Schema::table('chatbot_model_versi', function (Blueprint $t) {
            $t->json('kelas_json')->nullable();
        });
        Schema::table('chatbot_snapshot_demo', function (Blueprint $t) {
            // aktif = sesi demo berjalan (perubahan dicatat); selesai = sudah
            // dipulihkan/digantikan snapshot lain.
            $t->string('sesi_status', 20)->default('selesai')->index();
        });
        Schema::create('chatbot_perubahan_demo', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('snapshot_id')->index();
            $t->string('tabel', 40); // dataset|intent|kb
            $t->unsignedBigInteger('baris_id');
            $t->string('aksi', 10); // tambah|ubah|hapus
            $t->unsignedBigInteger('pelaku')->nullable(); // auth id saat perubahan
            $t->json('sebelum_json')->nullable();
            $t->json('sesudah_json')->nullable();
            $t->timestamps();
            $t->index(['snapshot_id', 'tabel', 'baris_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('chatbot_perubahan_demo');
        // Kolom aditif lain dibiarkan (tidak merusak data lama).
    }
};
