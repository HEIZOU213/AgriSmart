<?php

namespace Tests\Feature;

use App\Models\BiayaOperasional;
use App\Models\HasilPanen;
use App\Models\JadwalKebun;
use App\Models\Lahan;
use App\Models\MonitoringPertumbuhan;
use App\Models\PohonDurian;
use App\Models\StokBarang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Kinerja endpoint data chatbot: hasil harus TETAP sama persis, tetapi dengan lebih sedikit query dan memakai indeks.
 */
class KinerjaChatbotDataTest extends TestCase
{
    use RefreshDatabase;

    private function pekebun(string $email = 'pk@example.test'): User
    {
        return User::create(['name' => 'Pekebun '.$email, 'email' => $email, 'password' => bcrypt('x'), 'role' => 'pekebun']);
    }

    private function jumlahQuery(callable $fn): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $fn();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    public function test_indeks_gabungan_terpasang_pada_tabel_yang_dibaca_chatbot(): void
    {
        $harus = [
            'biaya_operasional' => 'biaya_operasional_user_tanggal_idx',
            'hasil_panen' => 'hasil_panen_user_tanggal_idx',
            'monitoring_pertumbuhan' => 'monitoring_pertumbuhan_user_tanggal_idx',
            'jadwal_kebun' => 'jadwal_kebun_user_status_tanggal_idx',
            'jadwal_perawatan_pohon' => 'jadwal_pohon_user_status_tanggal_idx',
            'jadwal_perawatan_bibit' => 'jadwal_bibit_user_status_tanggal_idx',
            'bibit' => 'bibit_user_status_idx',
            'stok_barang' => 'stok_barang_user_jumlah_idx',
        ];
        foreach ($harus as $tabel => $indeks) {
            $this->assertTrue(Schema::hasIndex($tabel, $indeks), "Indeks $indeks pada $tabel belum ada");
        }
    }

    public function test_pertumbuhan_dengan_kode_pohon_hanya_memuat_pemantauan_pohon_itu(): void
    {
        $u = $this->pekebun();
        foreach (['P-01' => 120, 'P-02' => 90] as $kode => $tinggi) {
            $pohon = PohonDurian::create(['user_id' => $u->id, 'kode_pohon' => $kode, 'nama_varietas' => 'Bawor',
                'lokasi' => 'Blok A', 'fase' => 'vegetatif', 'kondisi' => 'sehat']);
            MonitoringPertumbuhan::create(['user_id' => $u->id, 'pohon_id' => $pohon->id,
                'tanggal' => '2026-12-01', 'tinggi_cm' => $tinggi, 'kondisi' => 'sehat']);
        }
        Sanctum::actingAs($u, ['chatbot:read']);

        $this->getJson('/api/chatbot/pertumbuhan?kode_pohon=P-01')->assertOk()
            ->assertJsonPath('data.pohon.kode_pohon', 'P-01')
            ->assertJsonCount(1, 'data.monitoring_terbaru')
            ->assertJsonPath('data.monitoring_terbaru.0.kode_pohon', 'P-01');
    }

    public function test_operasional_menghitung_total_dengan_benar_dan_tanpa_banyak_query(): void
    {
        $u = $this->pekebun();
        $lain = $this->pekebun('lain@example.test');
        Sanctum::actingAs($u, ['chatbot']);

        $lahan = Lahan::create(['user_id' => $u->id, 'nama_lahan' => 'Lahan A', 'luas_ha' => 2.5, 'jumlah_pohon' => 100, 'kondisi' => 'baik']);
        Lahan::create(['user_id' => $u->id, 'nama_lahan' => 'Lahan B', 'luas_ha' => 1.5, 'jumlah_pohon' => 50, 'kondisi' => 'baik']);
        Lahan::create(['user_id' => $lain->id, 'nama_lahan' => 'Milik orang lain', 'luas_ha' => 99, 'jumlah_pohon' => 999, 'kondisi' => 'baik']);

        $bulanIni = now()->startOfMonth()->addDays(2);
        $tahunIni = now()->startOfYear()->addDay();
        $tahunLalu = now()->subYear();
        HasilPanen::create(['user_id' => $u->id, 'lahan_id' => $lahan->id, 'varietas' => 'Montong', 'jumlah_kg' => 100, 'harga_per_kg' => 50000, 'tanggal_panen' => $bulanIni]);
        HasilPanen::create(['user_id' => $u->id, 'lahan_id' => $lahan->id, 'varietas' => 'Montong', 'jumlah_kg' => 40, 'harga_per_kg' => 60000, 'tanggal_panen' => $tahunIni]);
        HasilPanen::create(['user_id' => $u->id, 'lahan_id' => $lahan->id, 'varietas' => 'Bawor', 'jumlah_kg' => 10, 'harga_per_kg' => null, 'tanggal_panen' => $tahunLalu]);
        HasilPanen::create(['user_id' => $lain->id, 'varietas' => 'Montong', 'jumlah_kg' => 5000, 'harga_per_kg' => 1, 'tanggal_panen' => $bulanIni]);

        BiayaOperasional::create(['user_id' => $u->id, 'jenis_biaya' => 'pupuk', 'jumlah' => 300000, 'tanggal' => $bulanIni]);
        BiayaOperasional::create(['user_id' => $u->id, 'jenis_biaya' => 'bbm', 'jumlah' => 100000, 'tanggal' => $bulanIni]);
        BiayaOperasional::create(['user_id' => $u->id, 'jenis_biaya' => 'pupuk', 'jumlah' => 250000, 'tanggal' => now()->subMonthNoOverflow()->startOfMonth()->addDay()]);
        BiayaOperasional::create(['user_id' => $u->id, 'jenis_biaya' => 'pupuk', 'jumlah' => 70000, 'tanggal' => now()->subYear()]);
        BiayaOperasional::create(['user_id' => $lain->id, 'jenis_biaya' => 'pupuk', 'jumlah' => 9999999, 'tanggal' => $bulanIni]);

        StokBarang::create(['user_id' => $u->id, 'nama_barang' => 'Pupuk NPK', 'jumlah' => 3, 'harga_satuan' => 10000, 'satuan' => 'kg']);
        StokBarang::create(['user_id' => $u->id, 'nama_barang' => 'Gunting', 'jumlah' => 20, 'harga_satuan' => null, 'satuan' => 'pcs']);

        $res = null;
        $n = $this->jumlahQuery(function () use (&$res) {
            $res = $this->getJson('/api/chatbot/operasional');
        });
        $res->assertOk()->assertJson(['success' => true]);
        $d = $res->json('data');

        $this->assertSame(2, $d['lahan']['jumlah_lahan']);
        $this->assertEquals(4.0, $d['lahan']['total_luas_ha']);
        $this->assertSame(150, $d['lahan']['total_pohon']);

        $this->assertEquals(150.0, $d['panen']['kg_total']);                  // 100 + 40 + 10, milik orang lain tidak ikut
        $this->assertEquals(100 * 50000 + 40 * 60000, $d['panen']['pendapatan_total']);   // harga NULL tidak menambah pendapatan
        $this->assertEquals(100.0, $d['panen']['kg_bulan_ini']);
        $this->assertEquals(5000000.0, $d['panen']['pendapatan_bulan_ini']);
        $this->assertEquals(140.0, $d['panen']['kg_tahun_ini']);
        $this->assertEquals(5000000.0 + 2400000.0, $d['panen']['pendapatan_tahun_ini']);

        $this->assertEquals(720000.0, $d['biaya']['total_semua']);
        $this->assertEquals(400000.0, $d['biaya']['total_bulan_ini']);
        $this->assertEquals(250000.0, $d['biaya']['total_bulan_lalu']);
        $this->assertSame('pupuk', $d['biaya']['terbesar_bulan_ini'][0]['jenis']);

        $this->assertSame(2, $d['stok_barang']['jumlah_jenis']);
        $this->assertEquals(30000.0, $d['stok_barang']['total_nilai']);       // 3 x 10000 + 20 x 0
        $this->assertSame('Pupuk NPK', $d['stok_barang']['menipis'][0]['nama']);

        // Sebelum optimasi: 20 query. Batas 12 menjaga agar tidak kembali ke satu-query-per-angka.
        $this->assertLessThanOrEqual(12, $n, "operasional memakai $n query");
    }

    public function test_operasional_tanpa_data_mengembalikan_nol_bukan_error(): void
    {
        Sanctum::actingAs($this->pekebun(), ['chatbot']);

        $d = $this->getJson('/api/chatbot/operasional')->assertOk()->json('data');

        $this->assertSame(0, $d['lahan']['jumlah_lahan']);
        $this->assertEquals(0.0, $d['panen']['kg_total']);
        $this->assertNull($d['panen']['panen_terakhir']);
        $this->assertEquals(0.0, $d['biaya']['total_semua']);
        $this->assertSame(0, $d['stok_barang']['jumlah_jenis']);
    }

    public function test_filter_tanggal_jadwal_tidak_membungkus_kolom_dengan_fungsi_dan_batas_hari_tepat(): void
    {
        $u = $this->pekebun();
        Sanctum::actingAs($u, ['chatbot']);
        foreach ([-1 => 'kemarin', 0 => 'hari ini', 1 => 'besok', 2 => 'lusa'] as $selisih => $ket) {
            JadwalKebun::create(['user_id' => $u->id, 'jenis_aktivitas' => $ket, 'tanggal' => now()->addDays($selisih)->toDateString(), 'status' => 'pending']);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $hariIni = $this->getJson('/api/chatbot/jadwal?rentang=hari_ini')->assertOk()->json('data');
        $sql = implode(' ', array_column(DB::getQueryLog(), 'query'));
        DB::disableQueryLog();

        $this->assertDoesNotMatchRegularExpression('/strftime|date\(|cast\(/i', $sql, 'whereDate() mematikan pemakaian indeks');
        $this->assertSame(['hari ini'], array_column($hariIni['jadwal'], 'aktivitas'));

        $mendatang = $this->getJson('/api/chatbot/jadwal?rentang=mendatang')->json('data');
        $this->assertSame(['hari ini', 'besok', 'lusa'], array_column($mendatang['jadwal'], 'aktivitas'));

        $lewat = $this->getJson('/api/chatbot/jadwal?rentang=terlewat')->json('data');
        $this->assertSame(['kemarin'], array_column($lewat['jadwal'], 'aktivitas'));
    }
}
