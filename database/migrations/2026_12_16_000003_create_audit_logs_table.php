<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan kolom hash chain pada audit_trail bila sempat terpasang sebelumnya
        if (Schema::hasTable('audit_trail')) {
            Schema::table('audit_trail', function (Blueprint $table) {
                if (Schema::hasColumn('audit_trail', 'current_hash')) {
                    $table->dropIndex('idx_audit_current_hash');
                    $table->dropColumn('current_hash');
                }
                if (Schema::hasColumn('audit_trail', 'previous_hash')) {
                    $table->dropColumn('previous_hash');
                }
            });
        }

        // Tabel terpisah khusus Audit Log berbasis Hash Chain (SHA-256) untuk modul MNJ
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('modul', 60);
                $table->string('aktivitas', 30);
                $table->unsignedBigInteger('id_record')->nullable();
                $table->json('data_lama')->nullable();
                $table->json('data_baru')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('waktu')->useCurrent();
                $table->string('previous_hash', 64);
                $table->string('current_hash', 64)->nullable();
                $table->timestamps();

                $table->index(['user_id', 'waktu'], 'idx_audit_logs_user_waktu');
                $table->index(['modul', 'aktivitas'], 'idx_audit_logs_modul_aktivitas');
                $table->index('waktu', 'idx_audit_logs_waktu');
                $table->index('current_hash', 'idx_audit_logs_current_hash');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
