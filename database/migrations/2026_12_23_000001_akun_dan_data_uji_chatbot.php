<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda akun pekebun khusus pengujian Uji Chatbot admin dan data
 * contoh terisolasinya.
 *
 * Alasan: token sementara Uji Chatbot sebelumnya dibuat atas nama admin
 * sehingga ditolak (403) endpoint /api/chatbot/* yang khusus pekebun.
 * Perbaikan memakai token atas nama satu akun pekebun khusus uji berisi
 * data contoh; hak akses endpoint TIDAK dilonggarkan dan admin tetap
 * tidak dapat membaca data pekebun asli mana pun.
 *
 * Dampak: murni aditif. Kolom boolean baru berdefault false + indeks;
 * seluruh baris lama dianggap data nyata dan perilaku aplikasi tidak
 * berubah sampai akun/data uji dibuat dan CHATBOT_UJI_USER_ID diisi.
 * Baris is_data_uji=true disembunyikan global scope
 * SembunyikanDataUji dari marketplace/dashboard/laporan/statistik/
 * transaksi; hanya endpoint chatbot baca-saja dengan token akun uji
 * yang dapat membacanya. Rollback: down() menghapus kolom penanda
 * (data contoh menjadi data biasa — hapus baris uji lebih dulu bila
 * rollback sungguhan, lihat rencana deployment/rollback).
 */
return new class extends Migration
{
    /** Tabel data contoh yang dapat dimiliki akun uji. */
    private array $tabelData = [
        'produk', 'bibit', 'pohon_durian', 'lahan', 'jadwal_kebun',
        'jadwal_perawatan_bibit', 'jadwal_perawatan_pohon',
        'monitoring_pertumbuhan', 'monitoring_bibit',
        'biaya_operasional', 'hasil_panen', 'stok_barang',
    ];

    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_akun_uji_chatbot')->default(false)->index();
            });
        }
        foreach ($this->tabelData as $tabel) {
            if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, 'is_data_uji')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->boolean('is_data_uji')->default(false)->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tabelData as $tabel) {
            if (Schema::hasTable($tabel) && Schema::hasColumn($tabel, 'is_data_uji')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('is_data_uji'));
            }
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_akun_uji_chatbot'));
        }
    }
};
