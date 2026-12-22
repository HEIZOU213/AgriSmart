<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda data uji pada audit_trail (perbaikan v4 PR #12).
 *
 * Penyebab temuan v3: trigger audit pembibitan menulis baris audit untuk
 * data contoh akun uji tanpa identitas uji apa pun, sehingga lima baris
 * contoh ikut tampil di daftar/statistik/ekspor Audit Trail operasional.
 * Filter user_id saja tidak cukup: (1) aktor sesi (@audit_user_id) bisa
 * admin yang menjalankan seeder, bukan akun uji; (2) FK user_id
 * ON DELETE SET NULL membuat baris contoh kehilangan pemilik saat akun
 * uji dihapus dan tak terbedakan dari aktivitas guest/sistem.
 *
 * Solusi aditif minimal: kolom boolean is_data_uji (default false,
 * berindeks) yang diisi trigger BEFORE INSERT dari penanda baris sumber
 * (bibit.is_data_uji) atau penanda akun aktor untuk mutasi
 * INSERT/UPDATE/DELETE. Aktivitas autentikasi/keamanan (LOGIN,
 * LOGIN_GAGAL, RESET_PASSWORD, AKSES, LOGOUT) TIDAK ditandai agar tetap
 * terlihat dan tertinjau di operasional. Trigger audit lama tidak
 * dinonaktifkan dan riwayat tidak dihapus; baris contoh tetap ada dan
 * tertelusur terpisah (scope hanyaDataUji), hanya disembunyikan dari
 * query operasional lewat global scope model AuditTrail.
 *
 * Rollback: down() menghapus trigger penanda + kolom. JANGAN jalankan
 * sebelum baris audit contoh dibersihkan terverifikasi atau kolom
 * dibiarkan ada — tanpa kolom, baris contoh lama tampil lagi di kode
 * lama. Lihat docs/UJI-CHATBOT-ADMIN.md bagian Rollback.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_trail')) {
            return;
        }
        if (! Schema::hasColumn('audit_trail', 'is_data_uji')) {
            Schema::table('audit_trail', function (Blueprint $table) {
                $table->boolean('is_data_uji')->default(false)->index();
            });
        }

        // Backfill baris lama yang terbukti contoh: bibit berpenanda uji
        // atau aktor akun uji pada mutasi data. Baris autentikasi tidak
        // ditandai (tetap operasional/keamanan).
        if (Schema::hasTable('bibit') && Schema::hasColumn('bibit', 'is_data_uji')) {
            DB::statement(
                "UPDATE audit_trail SET is_data_uji = 1
                 WHERE jenis_aktivitas IN ('INSERT','UPDATE','DELETE')
                   AND bibit_id IN (SELECT id FROM bibit WHERE is_data_uji = 1)"
            );
        }
        if (Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
            DB::statement(
                "UPDATE audit_trail SET is_data_uji = 1
                 WHERE jenis_aktivitas IN ('INSERT','UPDATE','DELETE')
                   AND user_id IN (SELECT id FROM users WHERE is_akun_uji_chatbot = 1)"
            );
        }

        if (DB::getDriverName() !== 'mysql'
            || ! Schema::hasTable('bibit') || ! Schema::hasColumn('bibit', 'is_data_uji')
            || ! Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS tr_audit_trail_tandai_data_uji');
        DB::unprepared("
            CREATE TRIGGER tr_audit_trail_tandai_data_uji
            BEFORE INSERT ON audit_trail
            FOR EACH ROW
            BEGIN
                IF NEW.jenis_aktivitas IN ('INSERT','UPDATE','DELETE') THEN
                    SET NEW.is_data_uji = COALESCE(NEW.is_data_uji, 0)
                        OR COALESCE((SELECT is_data_uji FROM bibit WHERE id = NEW.bibit_id LIMIT 1), 0)
                        OR COALESCE((SELECT is_akun_uji_chatbot FROM users WHERE id = NEW.user_id LIMIT 1), 0);
                END IF;
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tr_audit_trail_tandai_data_uji');
        }
        if (Schema::hasTable('audit_trail') && Schema::hasColumn('audit_trail', 'is_data_uji')) {
            Schema::table('audit_trail', fn (Blueprint $table) => $table->dropColumn('is_data_uji'));
        }
    }
};
