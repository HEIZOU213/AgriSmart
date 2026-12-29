<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Pemisahan data uji chatbot dari data nyata.
 *
 * Baris berpenanda is_data_uji=true (data contoh milik akun pekebun
 * khusus pengujian) disembunyikan dari SELURUH query Eloquent biasa:
 * marketplace publik, dashboard, laporan, statistik, keranjang/checkout
 * (Produk::find tidak menemukannya sehingga tidak bisa ditransaksikan),
 * dan portal pekebun mana pun. Satu-satunya jalur yang membukanya adalah
 * endpoint baca-saja /api/chatbot/* ketika pemilik token adalah akun uji
 * terverifikasi (lihat ChatbotDataController), dengan memanggil
 * scopeTermasukDataUji()/scopeHanyaDataUji() secara eksplisit.
 *
 * Penanda nama "[UJI]" pada data contoh hanya pelengkap visual; pemisahan
 * sesungguhnya adalah kolom ini + global scope, bukan nama.
 */
trait SembunyikanDataUji
{
    public static function bootSembunyikanDataUji(): void
    {
        static::addGlobalScope('tanpa_data_uji', function (Builder $query) {
            $model = $query->getModel();
            $tabel = $model->getTable();
            $kolom = static::$kolomPenandaUji ?? 'is_data_uji';
            // Migration penanda wajib berjalan SEBELUM kode ini aktif
            // (aditif dan kompatibel dengan kode lama; lihat rencana
            // deployment). Tanpa cek skema per query agar endpoint
            // chatbot tidak terbebani query tambahan.
            $query->where($tabel.'.'.$kolom, false);
        });
    }

    /** Buka penyaringan: query ikut membaca baris data uji. Hanya untuk konteks akun uji terverifikasi. */
    public function scopeTermasukDataUji(Builder $query): Builder
    {
        return $query->withoutGlobalScope('tanpa_data_uji');
    }

    /** Hanya baris data uji (konteks pengujian terisolasi penuh). */
    public function scopeHanyaDataUji(Builder $query): Builder
    {
        $kolom = static::$kolomPenandaUji ?? 'is_data_uji';

        return $query->withoutGlobalScope('tanpa_data_uji')
            ->where($this->getTable().'.'.$kolom, true);
    }
}
