<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->dropTriggers();

        // 1. Trigger tabel bibit
        DB::unprepared("
            CREATE TRIGGER tr_bibit_after_insert AFTER INSERT ON bibit
            FOR EACH ROW
            BEGIN
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'data_bibit',
                    'INSERT',
                    NEW.id,
                    NEW.id,
                    NEW.kode_bibit,
                    NULL,
                    JSON_OBJECT(
                        'kode_bibit', NEW.kode_bibit,
                        'nama_varietas', NEW.nama_varietas,
                        'asal_benih', NEW.asal_benih,
                        'jumlah', NEW.jumlah,
                        'status', NEW.status,
                        'kondisi', NEW.kondisi,
                        'tanggal_semai', NEW.tanggal_semai,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Menambahkan data bibit ', NEW.kode_bibit, ' (', NEW.nama_varietas, ')'),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_bibit_after_update AFTER UPDATE ON bibit
            FOR EACH ROW
            BEGIN
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'data_bibit',
                    'UPDATE',
                    NEW.id,
                    NEW.id,
                    NEW.kode_bibit,
                    JSON_OBJECT(
                        'kode_bibit', OLD.kode_bibit,
                        'nama_varietas', OLD.nama_varietas,
                        'asal_benih', OLD.asal_benih,
                        'jumlah', OLD.jumlah,
                        'status', OLD.status,
                        'kondisi', OLD.kondisi,
                        'tanggal_semai', OLD.tanggal_semai,
                        'catatan', OLD.catatan
                    ),
                    JSON_OBJECT(
                        'kode_bibit', NEW.kode_bibit,
                        'nama_varietas', NEW.nama_varietas,
                        'asal_benih', NEW.asal_benih,
                        'jumlah', NEW.jumlah,
                        'status', NEW.status,
                        'kondisi', NEW.kondisi,
                        'tanggal_semai', NEW.tanggal_semai,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Memperbarui data bibit ', NEW.kode_bibit),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_bibit_after_delete AFTER DELETE ON bibit
            FOR EACH ROW
            BEGIN
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), OLD.user_id),
                    NOW(),
                    'data_bibit',
                    'DELETE',
                    OLD.id,
                    OLD.id,
                    OLD.kode_bibit,
                    JSON_OBJECT(
                        'kode_bibit', OLD.kode_bibit,
                        'nama_varietas', OLD.nama_varietas,
                        'asal_benih', OLD.asal_benih,
                        'jumlah', OLD.jumlah,
                        'status', OLD.status,
                        'kondisi', OLD.kondisi,
                        'tanggal_semai', OLD.tanggal_semai,
                        'catatan', OLD.catatan
                    ),
                    NULL,
                    CONCAT('Menghapus data bibit ', OLD.kode_bibit),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        // 2. Trigger tabel hasil_okulasi
        DB::unprepared("
            CREATE TRIGGER tr_hasil_okulasi_after_insert AFTER INSERT ON hasil_okulasi
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = NEW.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'hasil_okulasi',
                    'INSERT',
                    NEW.id,
                    NEW.bibit_id,
                    v_kode,
                    NULL,
                    JSON_OBJECT(
                        'bibit_id', NEW.bibit_id,
                        'tanggal_okulasi', NEW.tanggal_okulasi,
                        'batang_bawah', NEW.batang_bawah,
                        'batang_atas', NEW.batang_atas,
                        'status_okulasi', NEW.status_okulasi,
                        'keterangan', NEW.keterangan
                    ),
                    CONCAT('Mencatat hasil okulasi untuk bibit ', COALESCE(v_kode, NEW.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_hasil_okulasi_after_update AFTER UPDATE ON hasil_okulasi
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = NEW.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'hasil_okulasi',
                    'UPDATE',
                    NEW.id,
                    NEW.bibit_id,
                    v_kode,
                    JSON_OBJECT(
                        'bibit_id', OLD.bibit_id,
                        'tanggal_okulasi', OLD.tanggal_okulasi,
                        'batang_bawah', OLD.batang_bawah,
                        'batang_atas', OLD.batang_atas,
                        'status_okulasi', OLD.status_okulasi,
                        'keterangan', OLD.keterangan
                    ),
                    JSON_OBJECT(
                        'bibit_id', NEW.bibit_id,
                        'tanggal_okulasi', NEW.tanggal_okulasi,
                        'batang_bawah', NEW.batang_bawah,
                        'batang_atas', NEW.batang_atas,
                        'status_okulasi', NEW.status_okulasi,
                        'keterangan', NEW.keterangan
                    ),
                    CONCAT('Memperbarui hasil okulasi bibit ', COALESCE(v_kode, NEW.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_hasil_okulasi_after_delete AFTER DELETE ON hasil_okulasi
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = OLD.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), OLD.user_id),
                    NOW(),
                    'hasil_okulasi',
                    'DELETE',
                    OLD.id,
                    OLD.bibit_id,
                    v_kode,
                    JSON_OBJECT(
                        'bibit_id', OLD.bibit_id,
                        'tanggal_okulasi', OLD.tanggal_okulasi,
                        'batang_bawah', OLD.batang_bawah,
                        'batang_atas', OLD.batang_atas,
                        'status_okulasi', OLD.status_okulasi,
                        'keterangan', OLD.keterangan
                    ),
                    NULL,
                    CONCAT('Menghapus hasil okulasi bibit ', COALESCE(v_kode, OLD.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        // 3. Trigger tabel monitoring_bibit (Kondisi Pertumbuhan)
        DB::unprepared("
            CREATE TRIGGER tr_monitoring_bibit_after_insert AFTER INSERT ON monitoring_bibit
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = NEW.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'kondisi_pertumbuhan',
                    'INSERT',
                    NEW.id,
                    NEW.bibit_id,
                    v_kode,
                    NULL,
                    JSON_OBJECT(
                        'bibit_id', NEW.bibit_id,
                        'tanggal', NEW.tanggal,
                        'tinggi_cm', NEW.tinggi_cm,
                        'jumlah_daun', NEW.jumlah_daun,
                        'kondisi', NEW.kondisi,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Mencatat kondisi pertumbuhan bibit ', COALESCE(v_kode, NEW.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_monitoring_bibit_after_update AFTER UPDATE ON monitoring_bibit
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = NEW.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'kondisi_pertumbuhan',
                    'UPDATE',
                    NEW.id,
                    NEW.bibit_id,
                    v_kode,
                    JSON_OBJECT(
                        'bibit_id', OLD.bibit_id,
                        'tanggal', OLD.tanggal,
                        'tinggi_cm', OLD.tinggi_cm,
                        'jumlah_daun', OLD.jumlah_daun,
                        'kondisi', OLD.kondisi,
                        'catatan', OLD.catatan
                    ),
                    JSON_OBJECT(
                        'bibit_id', NEW.bibit_id,
                        'tanggal', NEW.tanggal,
                        'tinggi_cm', NEW.tinggi_cm,
                        'jumlah_daun', NEW.jumlah_daun,
                        'kondisi', NEW.kondisi,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Memperbarui kondisi pertumbuhan bibit ', COALESCE(v_kode, NEW.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_monitoring_bibit_after_delete AFTER DELETE ON monitoring_bibit
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = OLD.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), OLD.user_id),
                    NOW(),
                    'kondisi_pertumbuhan',
                    'DELETE',
                    OLD.id,
                    OLD.bibit_id,
                    v_kode,
                    JSON_OBJECT(
                        'bibit_id', OLD.bibit_id,
                        'tanggal', OLD.tanggal,
                        'tinggi_cm', OLD.tinggi_cm,
                        'jumlah_daun', OLD.jumlah_daun,
                        'kondisi', OLD.kondisi,
                        'catatan', OLD.catatan
                    ),
                    NULL,
                    CONCAT('Menghapus catatan kondisi pertumbuhan bibit ', COALESCE(v_kode, OLD.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        // 4. Trigger tabel jadwal_perawatan_bibit
        DB::unprepared("
            CREATE TRIGGER tr_jadwal_perawatan_bibit_after_insert AFTER INSERT ON jadwal_perawatan_bibit
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = NEW.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'jadwal_perawatan',
                    'INSERT',
                    NEW.id,
                    NEW.bibit_id,
                    v_kode,
                    NULL,
                    JSON_OBJECT(
                        'bibit_id', NEW.bibit_id,
                        'jenis_perawatan', NEW.jenis_perawatan,
                        'tanggal_jadwal', NEW.tanggal_jadwal,
                        'status', NEW.status,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Menambah jadwal perawatan (', NEW.jenis_perawatan, ') untuk bibit ', COALESCE(v_kode, NEW.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_jadwal_perawatan_bibit_after_update AFTER UPDATE ON jadwal_perawatan_bibit
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = NEW.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'jadwal_perawatan',
                    'UPDATE',
                    NEW.id,
                    NEW.bibit_id,
                    v_kode,
                    JSON_OBJECT(
                        'bibit_id', OLD.bibit_id,
                        'jenis_perawatan', OLD.jenis_perawatan,
                        'tanggal_jadwal', OLD.tanggal_jadwal,
                        'status', OLD.status,
                        'catatan', OLD.catatan
                    ),
                    JSON_OBJECT(
                        'bibit_id', NEW.bibit_id,
                        'jenis_perawatan', NEW.jenis_perawatan,
                        'tanggal_jadwal', NEW.tanggal_jadwal,
                        'status', NEW.status,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Memperbarui jadwal perawatan bibit ', COALESCE(v_kode, NEW.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_jadwal_perawatan_bibit_after_delete AFTER DELETE ON jadwal_perawatan_bibit
            FOR EACH ROW
            BEGIN
                DECLARE v_kode VARCHAR(50);
                SET v_kode = (SELECT kode_bibit FROM bibit WHERE id = OLD.bibit_id LIMIT 1);
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), OLD.user_id),
                    NOW(),
                    'jadwal_perawatan',
                    'DELETE',
                    OLD.id,
                    OLD.bibit_id,
                    v_kode,
                    JSON_OBJECT(
                        'bibit_id', OLD.bibit_id,
                        'jenis_perawatan', OLD.jenis_perawatan,
                        'tanggal_jadwal', OLD.tanggal_jadwal,
                        'status', OLD.status,
                        'catatan', OLD.catatan
                    ),
                    NULL,
                    CONCAT('Menghapus jadwal perawatan bibit ', COALESCE(v_kode, OLD.bibit_id)),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->dropTriggers();
    }

    private function dropTriggers(): void
    {
        $triggers = [
            'tr_bibit_after_insert',
            'tr_bibit_after_update',
            'tr_bibit_after_delete',
            'tr_hasil_okulasi_after_insert',
            'tr_hasil_okulasi_after_update',
            'tr_hasil_okulasi_after_delete',
            'tr_monitoring_bibit_after_insert',
            'tr_monitoring_bibit_after_update',
            'tr_monitoring_bibit_after_delete',
            'tr_jadwal_perawatan_bibit_after_insert',
            'tr_jadwal_perawatan_bibit_after_update',
            'tr_jadwal_perawatan_bibit_after_delete',
        ];

        foreach ($triggers as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
