<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_trail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waktu_aktivitas')->useCurrent();
            $table->string('modul', 60);
            $table->string('jenis_aktivitas', 30);
            $table->unsignedBigInteger('id_record')->nullable();
            $table->unsignedBigInteger('bibit_id')->nullable();
            $table->string('kode_bibit', 50)->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'waktu_aktivitas'], 'idx_audit_user_waktu');
            $table->index(['modul', 'jenis_aktivitas'], 'idx_audit_modul_jenis');
            $table->index(['bibit_id', 'waktu_aktivitas'], 'idx_audit_bibit_waktu');
            $table->index('waktu_aktivitas', 'idx_audit_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_trail');
    }
};
