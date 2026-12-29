<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Lahan;
use App\Models\StokBarang;
use App\Models\HasilPanen;
use App\Models\BiayaOperasional;
use App\Models\JadwalKebun;
use App\Models\InformasiCuaca;
use App\Models\AuditLog;
use App\Models\AuditTrail;
use App\Models\PohonDurian;
use App\Models\Bibit;
use App\Services\MnjAuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ManajemenPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $pekebun;
    private User $otherPekebun;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pekebun = User::factory()->create([
            'role' => 'pekebun',
        ]);

        $this->otherPekebun = User::factory()->create([
            'role' => 'pekebun',
        ]);
    }

    public function test_pekebun_can_access_manajemen_dashboard_with_all_statistics()
    {
        $lahan = Lahan::create([
            'user_id'      => $this->pekebun->id,
            'nama_lahan'   => 'Blok A Sentosa',
            'luas_ha'      => 2.5,
            'kondisi'      => 'baik',
            'jumlah_pohon' => 50,
        ]);

        PohonDurian::create([
            'user_id'       => $this->pekebun->id,
            'lahan_id'      => $lahan->id,
            'kode_pohon'    => 'PHN-001',
            'nama_varietas' => 'Musang King',
            'tanggal_tanam' => now()->subYears(3),
            'kondisi'       => 'sehat',
            'fase'          => 'produktif',
        ]);

        StokBarang::create([
            'user_id'      => $this->pekebun->id,
            'nama_barang'  => 'Pupuk NPK 16-16-16',
            'kategori'     => 'Pupuk',
            'jumlah'       => 3,
            'satuan'       => 'Sak',
            'harga_satuan' => 450000,
        ]);

        HasilPanen::create([
            'user_id'       => $this->pekebun->id,
            'lahan_id'      => $lahan->id,
            'varietas'      => 'Musang King',
            'jumlah_kg'     => 120.5,
            'harga_per_kg'  => 150000,
            'tanggal_panen' => now(),
        ]);

        BiayaOperasional::create([
            'user_id'     => $this->pekebun->id,
            'jenis_biaya' => 'Upah Tenaga Kerja',
            'jumlah'      => 750000,
            'tanggal'     => now(),
        ]);

        JadwalKebun::create([
            'user_id'         => $this->pekebun->id,
            'lahan_id'        => $lahan->id,
            'jenis_aktivitas' => 'Pembersihan Gulma',
            'tanggal'         => now()->addDays(2),
            'status'          => 'pending',
        ]);

        $response = $this->actingAs($this->pekebun)->get(route('portal.manajemen.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Blok A Sentosa');
        $response->assertSee('Pupuk NPK 16-16-16');
        $response->assertSee('Pembersihan Gulma');
        $response->assertSee('Musang King');
        $response->assertSee('Hasil Panen (6 Bulan Terakhir)');
        $response->assertSee('Biaya Operasional (6 Bulan Terakhir)');
        $response->assertSee('Aktivitas Terbaru');
        $response->assertSee('Jadwal Tanam Akan Datang');
        $response->assertSee('Jadwal Panen Akan Datang');
        $response->assertSee('Persediaan Hampir Habis');
    }

    public function test_pekebun_can_create_edit_update_and_delete_lahan()
    {
        // 1. Create
        $response = $this->actingAs($this->pekebun)->post(route('portal.manajemen.lahan.store'), [
            'nama_lahan'   => 'Kebun Durian Lereng',
            'luas_ha'      => 1.75,
            'kondisi'      => 'baik',
            'jumlah_pohon' => 30,
            'lokasi'       => 'Kecamatan Cisarua',
            'catatan'      => 'Tanah subur berpasir',
        ]);
        $response->assertRedirect(route('portal.manajemen.lahan.index'));
        $this->assertDatabaseHas('lahan', [
            'user_id'    => $this->pekebun->id,
            'nama_lahan' => 'Kebun Durian Lereng',
        ]);

        $lahan = Lahan::where('nama_lahan', 'Kebun Durian Lereng')->first();

        // 2. Edit View
        $editResponse = $this->actingAs($this->pekebun)->get(route('portal.manajemen.lahan.edit', $lahan));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Kebun Durian Lereng');

        // 3. Update
        $updateResponse = $this->actingAs($this->pekebun)->put(route('portal.manajemen.lahan.update', $lahan), [
            'nama_lahan'   => 'Kebun Durian Lereng Updated',
            'luas_ha'      => 2.0,
            'kondisi'      => 'sedang',
            'jumlah_pohon' => 35,
        ]);
        $updateResponse->assertRedirect(route('portal.manajemen.lahan.index'));
        $this->assertDatabaseHas('lahan', [
            'id'         => $lahan->id,
            'nama_lahan' => 'Kebun Durian Lereng Updated',
            'kondisi'    => 'sedang',
        ]);

        // 4. Delete
        $deleteResponse = $this->actingAs($this->pekebun)->delete(route('portal.manajemen.lahan.destroy', $lahan));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('lahan', ['id' => $lahan->id]);
    }

    public function test_pekebun_can_create_edit_update_and_delete_jadwal_kebun()
    {
        // 1. Create
        $response = $this->actingAs($this->pekebun)->post(route('portal.manajemen.jadwal.store'), [
            'jenis_aktivitas' => 'Pengecekan Saluran Air',
            'tanggal'         => now()->addDays(3)->format('Y-m-d'),
            'catatan'         => 'Pastikan pipa tidak bocor',
        ]);
        $response->assertRedirect(route('portal.manajemen.jadwal.index'));
        $this->assertDatabaseHas('jadwal_kebun', [
            'user_id'         => $this->pekebun->id,
            'jenis_aktivitas' => 'Pengecekan Saluran Air',
            'status'          => 'pending',
        ]);

        $jadwal = JadwalKebun::where('jenis_aktivitas', 'Pengecekan Saluran Air')->first();

        // 2. Edit View
        $editResponse = $this->actingAs($this->pekebun)->get(route('portal.manajemen.jadwal.edit', $jadwal));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Pengecekan Saluran Air');

        // 3. Update
        $updateResponse = $this->actingAs($this->pekebun)->put(route('portal.manajemen.jadwal.update', $jadwal), [
            'jenis_aktivitas' => 'Pengecekan Saluran Air & Valve',
            'tanggal'         => now()->addDays(4)->format('Y-m-d'),
            'status'          => 'pending',
            'catatan'         => 'Valve diganti yang baru',
        ]);
        $updateResponse->assertRedirect(route('portal.manajemen.jadwal.index'));
        $this->assertDatabaseHas('jadwal_kebun', [
            'id'              => $jadwal->id,
            'jenis_aktivitas' => 'Pengecekan Saluran Air & Valve',
        ]);

        // 4. Mark Selesai
        $finishResponse = $this->actingAs($this->pekebun)->patch(route('portal.manajemen.jadwal.selesai', $jadwal));
        $finishResponse->assertRedirect();
        $this->assertEquals('selesai', $jadwal->fresh()->status);

        // 5. Delete
        $deleteResponse = $this->actingAs($this->pekebun)->delete(route('portal.manajemen.jadwal.destroy', $jadwal));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('jadwal_kebun', ['id' => $jadwal->id]);
    }

    public function test_pekebun_can_create_edit_update_and_delete_biaya_operasional()
    {
        // 1. Create
        $response = $this->actingAs($this->pekebun)->post(route('portal.manajemen.biaya.store'), [
            'jenis_biaya' => 'Pembelian Pestisida Alami',
            'jumlah'      => 320000,
            'tanggal'     => now()->format('Y-m-d'),
            'catatan'     => 'Toko Tani Subur',
        ]);
        $response->assertRedirect(route('portal.manajemen.biaya.index'));
        $this->assertDatabaseHas('biaya_operasional', [
            'user_id'     => $this->pekebun->id,
            'jenis_biaya' => 'Pembelian Pestisida Alami',
            'jumlah'      => 320000,
        ]);

        $biaya = BiayaOperasional::where('jenis_biaya', 'Pembelian Pestisida Alami')->first();

        // 2. Edit View
        $editResponse = $this->actingAs($this->pekebun)->get(route('portal.manajemen.biaya.edit', $biaya));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Pembelian Pestisida Alami');

        // 3. Update
        $updateResponse = $this->actingAs($this->pekebun)->put(route('portal.manajemen.biaya.update', $biaya), [
            'jenis_biaya' => 'Pembelian Pestisida & Fungisida',
            'jumlah'      => 450000,
            'tanggal'     => now()->format('Y-m-d'),
        ]);
        $updateResponse->assertRedirect(route('portal.manajemen.biaya.index'));
        $this->assertDatabaseHas('biaya_operasional', [
            'id'     => $biaya->id,
            'jumlah' => 450000,
        ]);

        // 4. Delete
        $deleteResponse = $this->actingAs($this->pekebun)->delete(route('portal.manajemen.biaya.destroy', $biaya));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('biaya_operasional', ['id' => $biaya->id]);
    }

    public function test_pekebun_can_create_edit_update_and_delete_panen()
    {
        // 1. Create
        $response = $this->actingAs($this->pekebun)->post(route('portal.manajemen.panen.store'), [
            'varietas'      => 'Duri Hitam / Ochee',
            'jumlah_kg'     => 85.5,
            'harga_per_kg'  => 250000,
            'tanggal_panen' => now()->format('Y-m-d'),
            'catatan'       => 'Panen perdana pohon nomor 5',
        ]);
        $response->assertRedirect(route('portal.manajemen.panen.index'));
        $this->assertDatabaseHas('hasil_panen', [
            'user_id'   => $this->pekebun->id,
            'varietas'  => 'Duri Hitam / Ochee',
            'jumlah_kg' => 85.5,
        ]);

        $panen = HasilPanen::where('varietas', 'Duri Hitam / Ochee')->first();

        // 2. Edit View
        $editResponse = $this->actingAs($this->pekebun)->get(route('portal.manajemen.panen.edit', $panen));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Duri Hitam / Ochee');

        // 3. Update
        $updateResponse = $this->actingAs($this->pekebun)->put(route('portal.manajemen.panen.update', $panen), [
            'varietas'      => 'Duri Hitam / Ochee Grade A',
            'jumlah_kg'     => 90.0,
            'harga_per_kg'  => 260000,
            'tanggal_panen' => now()->format('Y-m-d'),
        ]);
        $updateResponse->assertRedirect(route('portal.manajemen.panen.index'));
        $this->assertDatabaseHas('hasil_panen', [
            'id'        => $panen->id,
            'varietas'  => 'Duri Hitam / Ochee Grade A',
            'jumlah_kg' => 90.0,
        ]);

        // 4. Delete
        $deleteResponse = $this->actingAs($this->pekebun)->delete(route('portal.manajemen.panen.destroy', $panen));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('hasil_panen', ['id' => $panen->id]);
    }

    public function test_admin_and_admin_mnj_can_view_manajemen_laporan_and_pekebun_has_no_laporan_route()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $adminMnj = User::factory()->create(['role' => 'admin_mnj']);

        HasilPanen::create([
            'user_id'       => $this->pekebun->id,
            'varietas'      => 'Bawor Banyumas',
            'jumlah_kg'     => 200,
            'harga_per_kg'  => 100000,
            'tanggal_panen' => now(),
        ]);

        BiayaOperasional::create([
            'user_id'     => $this->pekebun->id,
            'jenis_biaya' => 'Bahan Bakar Mesin Pompa',
            'jumlah'      => 500000,
            'tanggal'     => now(),
        ]);

        // Sesuai Use Case Diagram: Melihat laporan berada di bagian Admin, bukan Pekebun
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('portal.manajemen.laporan'));
        $this->actingAs($this->pekebun)->get(route('admin.laporan-mnj'))->assertForbidden();
        $this->actingAs($this->pekebun)->get(route('admin-mnj.laporan'))->assertForbidden();

        // Admin Panel Utama (/admin/laporan-mnj)
        $resGlobalAdmin = $this->actingAs($admin)->get(route('admin.laporan-mnj'));
        $resGlobalAdmin->assertStatus(200)
            ->assertSee('Bawor Banyumas')
            ->assertSee('Bahan Bakar Mesin Pompa')
            ->assertSee('200')
            ->assertSee('Laporan MNJ');

        // Admin MNJ (/admin-mnj/laporan)
        $response = $this->actingAs($adminMnj)->get(route('admin-mnj.laporan'));
        $response->assertStatus(200)
            ->assertSee('Bawor Banyumas')
            ->assertSee('Bahan Bakar Mesin Pompa')
            ->assertSee('200');
    }

    public function test_pekebun_cannot_modify_or_delete_other_pekebun_manajemen_resources()
    {
        $otherLahan = Lahan::create([
            'user_id'    => $this->otherPekebun->id,
            'nama_lahan' => 'Lahan Rahasia',
            'luas_ha'    => 5.0,
            'kondisi'    => 'baik',
        ]);

        $otherJadwal = JadwalKebun::create([
            'user_id'         => $this->otherPekebun->id,
            'jenis_aktivitas' => 'Agenda Rahasia',
            'tanggal'         => now(),
            'status'          => 'pending',
        ]);

        $otherBiaya = BiayaOperasional::create([
            'user_id'     => $this->otherPekebun->id,
            'jenis_biaya' => 'Gaji Rahasia',
            'jumlah'      => 1000000,
            'tanggal'     => now(),
        ]);

        $otherPanen = HasilPanen::create([
            'user_id'       => $this->otherPekebun->id,
            'varietas'      => 'Super Tembaga',
            'jumlah_kg'     => 50,
            'tanggal_panen' => now(),
        ]);

        // Attempt edit & delete with 403 response
        $this->actingAs($this->pekebun)->get(route('portal.manajemen.lahan.edit', $otherLahan))->assertStatus(403);
        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.lahan.destroy', $otherLahan))->assertStatus(403);

        $this->actingAs($this->pekebun)->get(route('portal.manajemen.jadwal.edit', $otherJadwal))->assertStatus(403);
        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.jadwal.destroy', $otherJadwal))->assertStatus(403);

        $this->actingAs($this->pekebun)->get(route('portal.manajemen.biaya.edit', $otherBiaya))->assertStatus(403);
        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.biaya.destroy', $otherBiaya))->assertStatus(403);

        $this->actingAs($this->pekebun)->get(route('portal.manajemen.panen.edit', $otherPanen))->assertStatus(403);
        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.panen.destroy', $otherPanen))->assertStatus(403);
    }

    public function test_bibit_single_tag_input_defaults_to_one_and_dropdowns_render()
    {
        // 1. Test bibit create page renders dropdown options
        $createPage = $this->actingAs($this->pekebun)->get(route('portal.pembibitan.bibit.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('Musang King (D197)');
        $createPage->assertSee('Duri Hitam / Ochee (D200)');
        $createPage->assertSee('Okulasi Mata Tempel Bersertifikat');

        // 2. Test bibit can be stored without passing 'jumlah' (1 tag = 1 bibit individual)
        $response = $this->actingAs($this->pekebun)->post(route('portal.pembibitan.bibit.store'), [
            'kode_bibit'    => 'BBT-SINGLE-001',
            'nama_varietas' => 'Musang King (D197)',
            'asal_benih'    => 'Okulasi Mata Tempel Bersertifikat',
            'status'        => 'siap_tanam',
            'kondisi'       => 'sehat',
            'tanggal_semai' => now()->format('Y-m-d'),
        ]);
        $response->assertRedirect(route('portal.pembibitan.bibit.index'));

        $this->assertDatabaseHas('bibit', [
            'user_id'       => $this->pekebun->id,
            'kode_bibit'    => 'BBT-SINGLE-001',
            'nama_varietas' => 'Musang King (D197)',
            'jumlah'        => 1, // Otomatis bernilai 1
        ]);
    }

    public function test_pekebun_can_manage_persediaan_kebun_linked_to_lahan()
    {
        $lahan = Lahan::create([
            'user_id'    => $this->pekebun->id,
            'nama_lahan' => 'Lahan Barat',
            'luas_ha'    => 2.0,
            'kondisi'    => 'baik',
        ]);

        // Create
        $res = $this->actingAs($this->pekebun)->post(route('portal.manajemen.stok.store'), [
            'lahan_id'     => $lahan->id,
            'nama_barang'  => 'Pupuk Organik Cair',
            'kategori'     => 'Pupuk',
            'jumlah'       => 15,
            'satuan'       => 'Liter',
            'harga_satuan' => 75000,
        ]);
        $res->assertRedirect(route('portal.manajemen.stok.index'));
        $this->assertDatabaseHas('stok_barang', [
            'user_id'     => $this->pekebun->id,
            'lahan_id'    => $lahan->id,
            'nama_barang' => 'Pupuk Organik Cair',
            'kategori'    => 'Pupuk',
        ]);

        $stok = StokBarang::where('nama_barang', 'Pupuk Organik Cair')->firstOrFail();
        $this->assertEquals($lahan->id, $stok->lahan->id);
        $this->assertTrue($lahan->stokBarang->contains($stok));

        // Update
        $this->actingAs($this->pekebun)->put(route('portal.manajemen.stok.update', $stok), [
            'lahan_id'    => $lahan->id,
            'nama_barang' => 'Pupuk Organik Cair Premium',
            'kategori'    => 'Pupuk',
            'jumlah'      => 20,
            'satuan'      => 'Liter',
        ])->assertRedirect(route('portal.manajemen.stok.index'));

        $this->assertDatabaseHas('stok_barang', [
            'id'          => $stok->id,
            'nama_barang' => 'Pupuk Organik Cair Premium',
            'jumlah'      => 20,
        ]);

        // Forbidden for other pekebun
        $this->actingAs($this->otherPekebun)->get(route('portal.manajemen.stok.edit', $stok))->assertStatus(403);
        $this->actingAs($this->otherPekebun)->delete(route('portal.manajemen.stok.destroy', $stok))->assertStatus(403);

        // Delete
        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.stok.destroy', $stok))->assertRedirect();
        $this->assertDatabaseMissing('stok_barang', ['id' => $stok->id]);
    }

    public function test_erd_fields_for_panen_biaya_and_jadwal_tanam_panen()
    {
        $lahan = Lahan::create([
            'user_id'    => $this->pekebun->id,
            'nama_lahan' => 'Blok Timur',
            'luas_ha'    => 1.5,
            'kondisi'    => 'baik',
        ]);

        // Hasil Panen with satuan & kualitas
        $this->actingAs($this->pekebun)->post(route('portal.manajemen.panen.store'), [
            'lahan_id'      => $lahan->id,
            'varietas'      => 'Musang King (D197)',
            'jumlah_kg'     => 45,
            'satuan'        => 'Buah',
            'kualitas'      => 'Super (Grade A)',
            'harga_per_kg'  => 180000,
            'tanggal_panen' => '2026-12-10',
        ])->assertRedirect(route('portal.manajemen.panen.index'));

        $this->assertDatabaseHas('hasil_panen', [
            'lahan_id' => $lahan->id,
            'satuan'   => 'Buah',
            'kualitas' => 'Super (Grade A)',
        ]);

        // Biaya Operasional with lahan_id & kategori_biaya
        $this->actingAs($this->pekebun)->post(route('portal.manajemen.biaya.store'), [
            'lahan_id'       => $lahan->id,
            'kategori_biaya' => 'Pupuk & Nutrisi',
            'jumlah'         => 600000,
            'tanggal'        => '2026-12-11',
        ])->assertRedirect(route('portal.manajemen.biaya.index'));

        $this->assertDatabaseHas('biaya_operasional', [
            'lahan_id'       => $lahan->id,
            'kategori_biaya' => 'Pupuk & Nutrisi',
            'jenis_biaya'    => 'Pupuk & Nutrisi',
            'jumlah'         => 600000,
        ]);

        // Jadwal Tanam Panen with varietas_durian, tanggal_tanam, tanggal_panen
        $this->actingAs($this->pekebun)->post(route('portal.manajemen.jadwal.store'), [
            'lahan_id'        => $lahan->id,
            'varietas_durian' => 'Bawor Banyumas',
            'tanggal_tanam'   => '2026-12-01',
            'tanggal_panen'   => '2027-04-01',
        ])->assertRedirect(route('portal.manajemen.jadwal.index'));

        $this->assertDatabaseHas('jadwal_kebun', [
            'lahan_id'        => $lahan->id,
            'varietas_durian' => 'Bawor Banyumas',
            'tanggal_tanam'   => '2026-12-01 00:00:00',
            'tanggal_panen'   => '2027-04-01 00:00:00',
        ]);

        $this->assertCount(1, $lahan->panen);
        $this->assertCount(1, $lahan->biayaOperasional);
        $this->assertCount(1, $lahan->jadwal);
    }

    public function test_pekebun_can_manage_and_sync_informasi_cuaca_per_lahan()
    {
        $lahan = Lahan::create([
            'user_id'    => $this->pekebun->id,
            'nama_lahan' => 'Blok Jangkang',
            'lokasi'     => 'Desa Jangkang, Bengkalis',
            'luas_ha'    => 2.5,
            'kondisi'    => 'baik',
        ]);

        // 1. Manual Create
        $this->actingAs($this->pekebun)->post(route('portal.manajemen.cuaca.store'), [
            'lahan_id'        => $lahan->id,
            'tanggal'         => '2026-12-16',
            'suhu'            => 29.5,
            'kondisi_cuaca'   => 'Cerah Berawan',
            'kelembaban'      => 78,
            'kecepatan_angin' => 11.2,
        ])->assertRedirect(route('portal.manajemen.cuaca.index'));

        $this->assertDatabaseHas('informasi_cuaca', [
            'user_id'       => $this->pekebun->id,
            'lahan_id'      => $lahan->id,
            'kondisi_cuaca' => 'Cerah Berawan',
            'sumber'        => 'manual',
        ]);

        $cuaca = InformasiCuaca::firstOrFail();

        // 2. Edit & Update
        $this->actingAs($this->pekebun)->get(route('portal.manajemen.cuaca.edit', $cuaca))->assertOk();
        $this->actingAs($this->pekebun)->put(route('portal.manajemen.cuaca.update', $cuaca), [
            'lahan_id'      => $lahan->id,
            'tanggal'       => '2026-12-16',
            'suhu'          => 27.0,
            'kondisi_cuaca' => 'Hujan Ringan',
        ])->assertRedirect(route('portal.manajemen.cuaca.index'));

        $this->assertDatabaseHas('informasi_cuaca', [
            'id'            => $cuaca->id,
            'kondisi_cuaca' => 'Hujan Ringan',
        ]);

        // 3. Ownership check
        $this->actingAs($this->otherPekebun)->get(route('portal.manajemen.cuaca.edit', $cuaca))->assertStatus(403);
        $this->actingAs($this->otherPekebun)->delete(route('portal.manajemen.cuaca.destroy', $cuaca))->assertStatus(403);

        // 4. Sync from Weather API (Open-Meteo mocked with 5-day daily forecast)
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time'                 => '2026-12-16T12:00',
                    'temperature_2m'       => 30.4,
                    'relative_humidity_2m' => 72,
                    'weather_code'         => 2,
                    'wind_speed_10m'       => 9.5,
                ],
                'daily' => [
                    'time'                          => ['2026-12-16', '2026-12-17'],
                    'weather_code'                  => [2, 61],
                    'temperature_2m_max'            => [32.0, 29.0],
                    'temperature_2m_min'            => [24.0, 23.0],
                    'precipitation_probability_max' => [20, 80],
                ],
            ], 200),
        ]);

        $syncRes = $this->actingAs($this->pekebun)->post(route('portal.manajemen.cuaca.sync'), [
            'lahan_id'  => $lahan->id,
            'latitude'  => 1.4796,
            'longitude' => 102.1167,
        ]);
        $syncRes->assertRedirect(route('portal.manajemen.cuaca.index'));

        $this->assertDatabaseHas('informasi_cuaca', [
            'lahan_id'      => $lahan->id,
            'kondisi_cuaca' => 'Cerah Berawan',
            'sumber'        => 'open-meteo',
        ]);

        $this->actingAs($this->pekebun)->get(route('portal.manajemen.cuaca.index'))
            ->assertOk()
            ->assertSee('Prakiraan Cuaca 5 Hari ke Depan')
            ->assertSee('Hujan Ringan');

        // 5. Delete
        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.cuaca.destroy', $cuaca))->assertRedirect();
        $this->assertDatabaseMissing('informasi_cuaca', ['id' => $cuaca->id]);
    }

    public function test_mnj_crud_and_access_are_recorded_in_audit_logs_not_audit_trail_and_laporan_filters_work()
    {
        $this->actingAs($this->pekebun)->post(route('portal.manajemen.lahan.store'), [
            'nama_lahan' => 'Lahan Audit Uji',
            'luas_ha'    => 1.2,
            'kondisi'    => 'baik',
        ])->assertRedirect(route('portal.manajemen.lahan.index'));

        $lahan = Lahan::where('nama_lahan', 'Lahan Audit Uji')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $this->pekebun->id,
            'modul'     => 'data_lahan',
            'aktivitas' => 'INSERT',
            'id_record' => $lahan->id,
        ]);

        // Memastikan tabel audit_trail tidak terganggu oleh aktivitas modul MNJ
        $this->assertDatabaseMissing('audit_trail', [
            'modul' => 'data_lahan',
        ]);

        $this->actingAs($this->pekebun)->get(route('portal.manajemen.cuaca.index'))->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $this->pekebun->id,
            'modul'     => 'informasi_cuaca',
            'aktivitas' => 'AKSES',
        ]);
        $this->assertDatabaseMissing('audit_trail', [
            'modul' => 'informasi_cuaca',
        ]);

        HasilPanen::create([
            'user_id'       => $this->pekebun->id,
            'lahan_id'      => $lahan->id,
            'varietas'      => 'Montong Kani',
            'jumlah_kg'     => 100,
            'satuan'        => 'Kg',
            'kualitas'      => 'Baik (Grade B)',
            'harga_per_kg'  => 90000,
            'tanggal_panen' => '2026-12-05',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $adminMnj = User::factory()->create(['role' => 'admin_mnj']);

        $resLaporan = $this->actingAs($admin)->get(route('admin.laporan-mnj', [
            'pekebun_id'     => $this->pekebun->id,
            'lahan_id'       => $lahan->id,
            'dari_tanggal'   => '2026-12-01',
            'sampai_tanggal' => '2026-12-31',
        ]));
        $resLaporan->assertOk()->assertSee('Montong Kani')->assertSee('Lahan Audit Uji');

        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $admin->id,
            'modul'     => 'laporan_manajemen',
            'aktivitas' => 'AKSES',
        ]);
        $this->assertDatabaseMissing('audit_trail', [
            'modul' => 'laporan_manajemen',
        ]);

        // Filter dengan preset periode bulan_ini & ekspor CSV oleh Admin (/admin/laporan-mnj) maupun Admin MNJ
        $this->actingAs($admin)->get(route('admin.laporan-mnj', [
            'periode' => 'bulan_ini',
        ]))->assertOk()->assertSee('Unduh Laporan (CSV)');

        $this->actingAs($adminMnj)->get(route('admin-mnj.laporan', [
            'pekebun_id' => $this->pekebun->id,
        ]))->assertOk()->assertSee('Montong Kani');

        $exportRes = $this->actingAs($admin)->get(route('admin.laporan-mnj.export', [
            'pekebun_id'     => $this->pekebun->id,
            'lahan_id'       => $lahan->id,
            'dari_tanggal'   => '2026-12-01',
            'sampai_tanggal' => '2026-12-31',
        ]));
        $exportRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportRes->headers->get('content-type'));
        $csvContent = $exportRes->streamedContent();
        $this->assertStringContainsString('Montong Kani', $csvContent);
        $this->assertStringContainsString('Lahan Audit Uji', $csvContent);
    }

    public function test_hash_chain_audit_log_skenario_genesis_rantai_validasi_dan_deteksi_manipulasi()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Skenario 1: Inisialisasi Log Pertama (Genesis) di tabel audit_logs
        $this->actingAs($this->pekebun)->post(route('portal.manajemen.lahan.store'), [
            'nama_lahan' => 'Lahan Chain 1',
            'luas_ha'    => 2.0,
            'kondisi'    => 'baik',
        ])->assertRedirect(route('portal.manajemen.lahan.index'));

        $lahan = Lahan::where('nama_lahan', 'Lahan Chain 1')->firstOrFail();

        $log1 = AuditLog::orderBy('id')->firstOrFail();
        $this->assertEquals(MnjAuditLogService::GENESIS_HASH, $log1->previous_hash);
        $this->assertEquals(64, strlen((string) $log1->current_hash));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $log1->current_hash);

        // Skenario 2: Pembentukan Rantai Log Berurutan (Log #2 & Log #3)
        $this->actingAs($this->pekebun)->put(route('portal.manajemen.lahan.update', $lahan), [
            'nama_lahan' => 'Lahan Chain 1 Revisi',
            'luas_ha'    => 2.5,
            'kondisi'    => 'baik',
        ])->assertRedirect(route('portal.manajemen.lahan.index'));

        $this->actingAs($this->pekebun)->delete(route('portal.manajemen.lahan.destroy', $lahan))
            ->assertRedirect();

        $logs = AuditLog::orderBy('id')->get();
        $this->assertGreaterThanOrEqual(3, $logs->count());
        $this->assertEquals($logs[0]->current_hash, $logs[1]->previous_hash);
        $this->assertEquals($logs[1]->current_hash, $logs[2]->previous_hash);
        $this->assertEquals(0, AuditTrail::count()); // audit_trail tetap bersih

        // Skenario 3: Verifikasi Kondisi Normal (Hash Chain hanya pada Admin; Pekebun hanya lihat Aktivitas Terbaru biasa)
        $verifyNormal = MnjAuditLogService::verifyHashChain();
        $this->assertTrue($verifyNormal['is_valid']);
        $this->assertEquals('valid', $verifyNormal['status']);
        $this->assertEquals(0, $verifyNormal['broken_count']);

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('portal.manajemen.aktivitas'));
        $this->actingAs($this->pekebun)->get(route('admin.audit-log.index'))->assertForbidden();
        $this->actingAs($this->pekebun)->get(route('admin-mnj.audit-log.index'))->assertForbidden();

        $this->actingAs($this->pekebun)->get(route('portal.manajemen.dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas Terbaru')
            ->assertDontSee('Hash Chain Valid')
            ->assertDontSee('Hash Chain Broken')
            ->assertDontSee('Hash (SHA-256)');

        $this->actingAs($admin)->post(route('admin.audit-log.verify'))
            ->assertRedirect(route('admin.audit-log.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)->get(route('admin.audit-log.show', $log1))
            ->assertOk()
            ->assertSee($log1->current_hash);

        $this->actingAs($admin)->get(route('admin.audit-log.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Skenario 4: Simulasi Manipulasi Isi Log langsung di database -> Hash Chain Broken
        $log2 = $logs[1];
        DB::table('audit_logs')
            ->where('id', $log2->id)
            ->update(['aktivitas' => 'DELETE', 'keterangan' => 'Manipulasi ilegal']);

        $verifyTampered = MnjAuditLogService::verifyHashChain();
        $this->assertFalse($verifyTampered['is_valid']);
        $this->assertEquals('broken', $verifyTampered['status']);
        $this->assertEquals($log2->id, $verifyTampered['first_broken_id']);
        $this->assertGreaterThanOrEqual(2, $verifyTampered['broken_count']);

        $this->actingAs($admin)->post(route('admin.audit-log.verify'))
            ->assertRedirect(route('admin.audit-log.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('Hash Chain Broken');

        // Skenario 5: Simulasi Penghapusan Log di tengah rantai -> Hash Chain Broken
        DB::table('audit_logs')->where('id', $log2->id)->delete();

        $verifyDeleted = MnjAuditLogService::verifyHashChain();
        $this->assertFalse($verifyDeleted['is_valid']);
        $this->assertEquals('broken', $verifyDeleted['status']);
        $this->assertEquals($logs[2]->id, $verifyDeleted['first_broken_id']);
    }

    public function test_admin_mnj_role_is_isolated_to_mnj_tables_and_routes_only()
    {
        $adminMnj = User::factory()->create([
            'role'     => 'admin_mnj',
            'username' => 'admin_mnj_test',
            'email'    => 'admin.mnj.test@agrismart.id',
            'password' => 'password123',
        ]);
        $konsumen = User::factory()->create([
            'name' => 'Konsumen Rahasia Non MNJ',
            'role' => 'user',
        ]);
        $globalAdmin = User::factory()->create([
            'name' => 'Superadmin Non MNJ',
            'role' => 'admin',
        ]);

        // Login mengarahkan langsung ke admin-mnj.dashboard
        $this->post('/login-otp', [
            'email'    => 'admin_mnj_test',
            'password' => 'password123',
        ])->assertRedirect(route('admin-mnj.dashboard'));

        $this->actingAs($adminMnj)->get(route('dashboard'))
            ->assertRedirect(route('admin-mnj.dashboard'));

        // 1. Dashboard Admin MNJ & Audit Log Hash Chain
        $this->actingAs($adminMnj)->get(route('admin-mnj.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Kelola Data Pengguna');

        // 2. Kelola Data Pengguna (Lihat, Tambah, Ubah, Hapus) — terisolasi hanya akun MNJ
        $this->actingAs($adminMnj)->get(route('admin-mnj.pengguna.index'))
            ->assertOk()
            ->assertSee($this->pekebun->email)
            ->assertDontSee($konsumen->name)
            ->assertDontSee($globalAdmin->name);

        $this->actingAs($adminMnj)->get(route('admin-mnj.pengguna.create'))->assertOk();

        $auditTrailBefore = AuditTrail::count();

        // Tambah pengguna MNJ -> tercatat di audit_logs (INSERT), tidak menyentuh audit_trail
        $this->actingAs($adminMnj)->post(route('admin-mnj.pengguna.store'), [
            'name'                  => 'Pemilik Kebun Baru MNJ',
            'username'              => 'pekebun_mnj_baru',
            'email'                 => 'pekebun.mnj.baru@agrismart.id',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role'                  => 'pekebun',
        ])->assertRedirect(route('admin-mnj.pengguna.index'));

        $createdUser = User::where('email', 'pekebun.mnj.baru@agrismart.id')->firstOrFail();
        $this->assertEquals('pekebun', $createdUser->role);
        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $adminMnj->id,
            'modul'     => 'data_pengguna',
            'aktivitas' => 'INSERT',
            'id_record' => $createdUser->id,
        ]);

        // Ubah pengguna MNJ -> tercatat di audit_logs (UPDATE)
        $this->actingAs($adminMnj)->get(route('admin-mnj.pengguna.edit', $createdUser))->assertOk();
        $this->actingAs($adminMnj)->put(route('admin-mnj.pengguna.update', $createdUser), [
            'name'     => 'Pemilik Kebun Revisi MNJ',
            'username' => 'pekebun_mnj_revisi',
            'email'    => 'pekebun.mnj.baru@agrismart.id',
            'role'     => 'pekebun',
        ])->assertRedirect(route('admin-mnj.pengguna.index'));

        $this->assertDatabaseHas('users', [
            'id'   => $createdUser->id,
            'name' => 'Pemilik Kebun Revisi MNJ',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $adminMnj->id,
            'modul'     => 'data_pengguna',
            'aktivitas' => 'UPDATE',
            'id_record' => $createdUser->id,
        ]);

        // Hapus pengguna MNJ -> tercatat di audit_logs (DELETE)
        $this->actingAs($adminMnj)->delete(route('admin-mnj.pengguna.destroy', $createdUser))
            ->assertRedirect(route('admin-mnj.pengguna.index'));
        $this->assertDatabaseMissing('users', ['id' => $createdUser->id]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $adminMnj->id,
            'modul'     => 'data_pengguna',
            'aktivitas' => 'DELETE',
            'id_record' => $createdUser->id,
        ]);
        $this->assertEquals($auditTrailBefore, AuditTrail::count());

        // Akun non-MNJ tidak bisa diubah/dihapus dari Admin MNJ
        $this->actingAs($adminMnj)->get(route('admin-mnj.pengguna.edit', $konsumen))->assertForbidden();
        $this->actingAs($adminMnj)->delete(route('admin-mnj.pengguna.destroy', $globalAdmin))->assertForbidden();

        // 3. Audit Log & Verifikasi Hash Chain tetap Valid setelah Tambah/Ubah/Hapus pengguna
        $this->actingAs($adminMnj)->get(route('admin-mnj.audit-log.index'))->assertOk();
        $this->actingAs($adminMnj)->post(route('admin-mnj.audit-log.verify'))
            ->assertRedirect(route('admin-mnj.audit-log.index'))
            ->assertSessionHas('success');

        // admin_mnj diblokir dari rute admin non-MNJ dan portal pekebun
        $this->actingAs($adminMnj)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($adminMnj)->get(route('admin.audit-trail.index'))->assertForbidden();
        $this->actingAs($adminMnj)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($adminMnj)->get(route('portal.manajemen.dashboard'))->assertForbidden();

        // Role lain tidak bisa mengakses admin-mnj
        $this->actingAs($this->pekebun)->get(route('admin-mnj.dashboard'))->assertForbidden();
        $this->actingAs($globalAdmin)->get(route('admin-mnj.dashboard'))->assertForbidden();
    }

    public function test_informasi_cuaca_and_dashboard_automatically_fetch_live_weather_api_on_page_load()
    {
        \Illuminate\Support\Facades\Cache::flush();

        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time'                 => '2026-12-17T08:00',
                    'temperature_2m'       => 28.7,
                    'relative_humidity_2m' => 81,
                    'weather_code'         => 63,
                    'wind_speed_10m'       => 12.4,
                ],
                'daily' => [
                    'time'                          => ['2026-12-17', '2026-12-18'],
                    'weather_code'                  => [63, 1],
                    'temperature_2m_max'            => [31.5, 33.0],
                    'temperature_2m_min'            => [23.8, 24.5],
                    'precipitation_probability_max' => [85, 15],
                ],
            ], 200),
        ]);

        // Tanpa record DB informasi_cuaca, membuka halaman cuaca langsung menarik API Open-Meteo
        $this->actingAs($this->pekebun)->get(route('portal.manajemen.cuaca.index'))
            ->assertOk()
            ->assertSee('Live API Open-Meteo')
            ->assertSee('28,7')
            ->assertSee('Hujan Sedang')
            ->assertSee('Prakiraan Cuaca 5 Hari ke Depan');

        // Dashboard juga otomatis menampilkan fallback live API Open-Meteo bila DB kosong
        $this->actingAs($this->pekebun)->get(route('portal.manajemen.dashboard'))
            ->assertOk()
            ->assertSee('28,7')
            ->assertSee('Hujan Sedang');
    }
}
