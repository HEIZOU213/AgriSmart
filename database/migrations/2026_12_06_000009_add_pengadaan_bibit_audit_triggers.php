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

        DB::unprepared("
            CREATE TRIGGER tr_pengadaan_bibit_after_insert AFTER INSERT ON pengadaan_bibit
            FOR EACH ROW
            BEGIN
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'pengadaan_bibit',
                    'INSERT',
                    NEW.id,
                    NULL,
                    NULL,
                    NULL,
                    JSON_OBJECT(
                        'nama_supplier', NEW.nama_supplier,
                        'nama_varietas', NEW.nama_varietas,
                        'jumlah', NEW.jumlah,
                        'harga_satuan', NEW.harga_satuan,
                        'tanggal', NEW.tanggal,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Mencatat pengadaan bibit ', NEW.nama_varietas, ' sebanyak ', NEW.jumlah, ' dari ', NEW.nama_supplier),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_pengadaan_bibit_after_update AFTER UPDATE ON pengadaan_bibit
            FOR EACH ROW
            BEGIN
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), NEW.user_id),
                    NOW(),
                    'pengadaan_bibit',
                    'UPDATE',
                    NEW.id,
                    NULL,
                    NULL,
                    JSON_OBJECT(
                        'nama_supplier', OLD.nama_supplier,
                        'nama_varietas', OLD.nama_varietas,
                        'jumlah', OLD.jumlah,
                        'harga_satuan', OLD.harga_satuan,
                        'tanggal', OLD.tanggal,
                        'catatan', OLD.catatan
                    ),
                    JSON_OBJECT(
                        'nama_supplier', NEW.nama_supplier,
                        'nama_varietas', NEW.nama_varietas,
                        'jumlah', NEW.jumlah,
                        'harga_satuan', NEW.harga_satuan,
                        'tanggal', NEW.tanggal,
                        'catatan', NEW.catatan
                    ),
                    CONCAT('Memperbarui data pengadaan bibit ', NEW.nama_varietas),
                    @audit_ip,
                    NOW(),
                    NOW()
                );
            END
        ");

        DB::unprepared("
            CREATE TRIGGER tr_pengadaan_bibit_after_delete AFTER DELETE ON pengadaan_bibit
            FOR EACH ROW
            BEGIN
                INSERT INTO audit_trail (
                    user_id, waktu_aktivitas, modul, jenis_aktivitas, id_record,
                    bibit_id, kode_bibit, data_lama, data_baru, keterangan, ip_address,
                    created_at, updated_at
                ) VALUES (
                    COALESCE(NULLIF(@audit_user_id, 0), OLD.user_id),
                    NOW(),
                    'pengadaan_bibit',
                    'DELETE',
                    OLD.id,
                    NULL,
                    NULL,
                    JSON_OBJECT(
                        'nama_supplier', OLD.nama_supplier,
                        'nama_varietas', OLD.nama_varietas,
                        'jumlah', OLD.jumlah,
                        'harga_satuan', OLD.harga_satuan,
                        'tanggal', OLD.tanggal,
                        'catatan', OLD.catatan
                    ),
                    NULL,
                    CONCAT('Menghapus data pengadaan bibit ', OLD.nama_varietas),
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
        foreach ([
            'tr_pengadaan_bibit_after_insert',
            'tr_pengadaan_bibit_after_update',
            'tr_pengadaan_bibit_after_delete',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
