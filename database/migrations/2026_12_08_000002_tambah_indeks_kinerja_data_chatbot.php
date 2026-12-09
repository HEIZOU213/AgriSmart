<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks gabungan untuk query endpoint /api/chatbot/* (bibit, pertumbuhan, jadwal, operasional).
 *
 * Semua query itu selalu memfilter user_id lalu status/tanggal. Tanpa indeks gabungan, basis data membaca
 * SEMUA baris milik pengguna (puluhan ribu pada kebun yang sudah lama dipakai) setiap kali chatbot ditanya.
 * Hanya menambah indeks (tidak mengubah data/kolom), aman dijalankan ulang dan dapat di-rollback.
 */
return new class extends Migration
{
    /** tabel => [nama indeks => kolom] */
    private const INDEKS = [
        'biaya_operasional'      => ['biaya_operasional_user_tanggal_idx' => ['user_id', 'tanggal']],
        'hasil_panen'            => ['hasil_panen_user_tanggal_idx' => ['user_id', 'tanggal_panen']],
        'monitoring_pertumbuhan' => ['monitoring_pertumbuhan_user_tanggal_idx' => ['user_id', 'tanggal']],
        'jadwal_kebun'           => ['jadwal_kebun_user_status_tanggal_idx' => ['user_id', 'status', 'tanggal']],
        'jadwal_perawatan_pohon' => ['jadwal_pohon_user_status_tanggal_idx' => ['user_id', 'status', 'tanggal_jadwal']],
        'jadwal_perawatan_bibit' => ['jadwal_bibit_user_status_tanggal_idx' => ['user_id', 'status', 'tanggal_jadwal']],
        'bibit'                  => ['bibit_user_status_idx' => ['user_id', 'status']],
        'stok_barang'            => ['stok_barang_user_jumlah_idx' => ['user_id', 'jumlah']],
    ];

    public function up(): void
    {
        foreach (self::INDEKS as $tabel => $daftar) {
            if (!Schema::hasTable($tabel)) {
                continue;
            }
            foreach ($daftar as $nama => $kolom) {
                if (Schema::hasIndex($tabel, $nama) || !Schema::hasColumns($tabel, $kolom)) {
                    continue;
                }
                Schema::table($tabel, fn (Blueprint $t) => $t->index($kolom, $nama));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEKS as $tabel => $daftar) {
            if (!Schema::hasTable($tabel)) {
                continue;
            }
            foreach (array_keys($daftar) as $nama) {
                if (Schema::hasIndex($tabel, $nama)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->dropIndex($nama));
                }
            }
        }
    }
};
