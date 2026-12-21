<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Tahap 4: aditif saja. Status latih vs aktivasi terpisah, versi model, snapshot demo, audit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_pelatihan', function (Blueprint $t) {
            $t->string('run_id', 64)->nullable()->index();
            $t->string('latih_status', 20)->default('antre');
            $t->string('aktivasi_status', 20)->default('belum');
            $t->unsignedTinyInteger('progres')->default(0);
            $t->string('tahap', 100)->nullable();
            $t->string('hash_model', 64)->nullable();
            $t->unsignedInteger('jumlah_efektif')->nullable();
            $t->unsignedInteger('jumlah_tersisih_evaluasi')->nullable();
            $t->string('konfig_hash', 64)->nullable();
            $t->json('metrik_json')->nullable();
            $t->unsignedBigInteger('diaktifkan_oleh')->nullable();
            $t->timestamp('diaktifkan_at')->nullable();
            $t->string('dipulihkan_dari', 100)->nullable();
            $t->string('sidik_data', 80)->nullable()->change();
        });
        Schema::table('chatbot_model_status', function (Blueprint $t) {
            $t->string('sidik_terlatih', 80)->nullable()->change();
            $t->string('hash_model_aktif', 64)->nullable();
            $t->unsignedBigInteger('versi_aktif_id')->nullable();
            $t->string('sumber_model', 100)->nullable();
        });
        Schema::create('chatbot_model_versi', function (Blueprint $t) {
            $t->id();
            $t->string('hash_model', 64)->index();
            $t->string('sumber', 30); // dev2-arsip|kandidat|pulihan
            $t->string('run_id', 64)->nullable();
            $t->unsignedInteger('jumlah_dataset')->nullable();
            $t->string('sidik_dataset', 80)->nullable();
            $t->string('varian', 10)->nullable();
            $t->decimal('tau_p', 4, 2)->nullable();
            $t->decimal('tau_s', 4, 2)->nullable();
            $t->decimal('f1_macro', 6, 4)->nullable();
            $t->json('metrik_json')->nullable();
            $t->boolean('aktif')->default(false)->index();
            $t->unsignedBigInteger('pelaku')->nullable();
            $t->timestamp('diaktifkan_at')->nullable();
            $t->timestamps();
        });
        Schema::create('chatbot_snapshot_demo', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->string('sidik_dataset', 80)->nullable();
            $t->string('hash_model_aktif', 64)->nullable();
            $t->json('isi_json'); // dataset+intent+kb+konfig+status; tanpa kredensial
            $t->timestamp('dipulihkan_at')->nullable();
            $t->timestamps();
        });
        Schema::create('chatbot_audit_model', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('pelaku')->nullable();
            $t->string('peristiwa', 50)->index(); // latih|uji|aktivasi|pemulihan|rollback|snapshot
            $t->string('run_id', 64)->nullable();
            $t->string('hash_model', 64)->nullable();
            $t->string('sidik_dataset', 80)->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('chatbot_audit_model');
        Schema::dropIfExists('chatbot_snapshot_demo');
        Schema::dropIfExists('chatbot_model_versi');
        // Kolom aditif dibiarkan (tidak merusak data lama).
    }
};
