<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\JadwalPerawatanBibit;
use App\Models\KatalogDaun;
use App\Models\MonitoringBibit;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditTrailAndPembibitanTest extends TestCase
{
    use RefreshDatabase;

    private function makePetani(array $overrides = []): User
    {
        return User::create(array_merge([
            'name'     => 'Syahri Petani',
            'username' => 'syahri_petani',
            'email'    => 'petani@test.local',
            'password' => Hash::make('password123'),
            'role'     => 'pekebun',
        ], $overrides));
    }

    private function makeAdmin(array $overrides = []): User
    {
        return User::create(array_merge([
            'name'     => 'Admin Sistem',
            'username' => 'admin_sistem',
            'email'    => 'admin@test.local',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
        ], $overrides));
    }

    public function test_login_logout_dan_akses_modul_tercatat_di_audit_trail(): void
    {
        $petani = $this->makePetani();

        $this->post('/login-otp', [
            'email'    => 'syahri_petani',
            'password' => 'password123',
        ])->assertRedirect(route('portal.index'));

        $this->assertDatabaseHas('audit_trail', [
            'user_id'         => $petani->id,
            'modul'           => 'autentikasi',
            'jenis_aktivitas' => 'LOGIN',
        ]);

        $this->actingAs($petani)->get(route('portal.pembibitan.bibit.index'))->assertOk();

        $this->assertDatabaseHas('audit_trail', [
            'user_id'         => $petani->id,
            'modul'           => 'data_bibit',
            'jenis_aktivitas' => 'AKSES',
        ]);

        $this->actingAs($petani)->post(route('logout'))->assertRedirect('/');

        $this->assertDatabaseHas('audit_trail', [
            'user_id'         => $petani->id,
            'modul'           => 'autentikasi',
            'jenis_aktivitas' => 'LOGOUT',
        ]);
    }

    public function test_crud_pembibitan_okulasi_pertumbuhan_jadwal_tercatat_di_audit_trail(): void
    {
        $petani = $this->makePetani();

        // 1. Tambah Bibit
        $this->actingAs($petani)->post(route('portal.pembibitan.bibit.store'), [
            'kode_bibit'    => 'BIB-001',
            'nama_varietas' => 'Musang King (D197)',
            'status'        => 'aktif',
            'kondisi'       => 'sehat',
            'tanggal_semai' => '2026-06-10',
        ])->assertRedirect(route('portal.pembibitan.bibit.index'));

        $bibit = Bibit::where('kode_bibit', 'BIB-001')->firstOrFail();

        $this->assertDatabaseHas('audit_trail', [
            'modul'           => 'data_bibit',
            'jenis_aktivitas' => 'INSERT',
            'bibit_id'        => $bibit->id,
            'kode_bibit'      => 'BIB-001',
        ]);

        // 2. Hasil Okulasi
        $this->actingAs($petani)->post(route('portal.pembibitan.okulasi.store'), [
            'bibit_id'        => $bibit->id,
            'tanggal_okulasi' => '2026-06-20',
            'batang_bawah'    => 'Durian Lokal Bengkalis',
            'batang_atas'     => 'Entres Musang King',
            'status_okulasi'  => 'berhasil',
            'keterangan'      => 'Tunas tumbuh baik',
        ])->assertRedirect(route('portal.pembibitan.okulasi.index'));

        $okulasi = HasilOkulasi::firstOrFail();
        $this->assertDatabaseHas('audit_trail', [
            'modul'           => 'hasil_okulasi',
            'jenis_aktivitas' => 'INSERT',
            'id_record'       => $okulasi->id,
            'bibit_id'        => $bibit->id,
        ]);

        // 3. Kondisi Pertumbuhan (dengan jumlah_daun)
        $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 20,
            'jumlah_daun' => 10,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-01',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        $monitoring = MonitoringBibit::firstOrFail();
        $this->assertEquals(10, $monitoring->jumlah_daun);

        // 4. Jadwal Perawatan
        $this->actingAs($petani)->post(route('portal.pembibitan.jadwal.store'), [
            'bibit_id'        => $bibit->id,
            'jenis_perawatan' => 'Penyiraman rutin dan pemupukan NPK',
            'tanggal_jadwal'  => '2026-07-09',
        ])->assertRedirect(route('portal.pembibitan.jadwal.index'));

        $jadwal = JadwalPerawatanBibit::firstOrFail();
        $this->actingAs($petani)->patch(route('portal.pembibitan.jadwal.selesai', $jadwal))->assertRedirect();

        $this->assertDatabaseHas('audit_trail', [
            'modul'           => 'jadwal_perawatan',
            'jenis_aktivitas' => 'UPDATE',
            'id_record'       => $jadwal->id,
        ]);
    }

    public function test_satu_bibit_satu_kondisi_filter_anomaly_guard_dan_koreksi_grafik(): void
    {
        $petani = $this->makePetani();
        $bibit = Bibit::create([
            'user_id'       => $petani->id,
            'kode_bibit'    => 'BIB-002',
            'nama_varietas' => 'Bawor',
            'jumlah'        => 1,
            'status'        => 'aktif',
            'kondisi'       => 'sehat',
            'tanggal_semai' => '2026-06-10',
        ]);

        // Input kondisi awal pertama: normal 20 cm, 10 daun
        $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 20,
            'jumlah_daun' => 10,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-01',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        $monitoring = MonitoringBibit::where('bibit_id', $bibit->id)->firstOrFail();

        // Tidak boleh membuat baris kedua untuk bibit yang sama (1 bibit = 1 kondisi aktif)
        $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 22,
            'jumlah_daun' => 11,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-05',
        ])->assertSessionHasErrors('bibit_id');
        $this->assertEquals(1, MonitoringBibit::where('bibit_id', $bibit->id)->count());

        // Mengakses create?bibit_id=X otomatis diarahkan ke halaman Edit
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.create', ['bibit_id' => $bibit->id]))
            ->assertRedirect(route('portal.pembibitan.monitoring.edit', $monitoring));

        // Update kondisi pada tanggal baru dengan salah ketik ekstrem (250 cm) -> ditahan anomaly_warning
        $res = $this->actingAs($petani)->put(route('portal.pembibitan.monitoring.update', $monitoring), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 250,
            'jumlah_daun' => 12,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-10',
        ]);
        $res->assertSessionHas('anomaly_warning');
        $this->assertEquals(20.0, (float) $monitoring->fresh()->tinggi_cm);

        // Simulasi jika terlanjur disimpan dengan confirm_anomaly=1 pada 2026-07-10 lalu dikoreksi menjadi 25 cm
        $this->actingAs($petani)->put(route('portal.pembibitan.monitoring.update', $monitoring), [
            'bibit_id'        => $bibit->id,
            'tinggi_cm'       => 250,
            'jumlah_daun'     => 12,
            'kondisi'         => 'sehat',
            'tanggal'         => '2026-07-10',
            'confirm_anomaly' => '1',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        // Koreksi ke 25 cm pada tanggal yang sama (2026-07-10)
        $this->actingAs($petani)->put(route('portal.pembibitan.monitoring.update', $monitoring), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 25,
            'jumlah_daun' => 12,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-10',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        // Grafik dari audit_trail tetap punya 2 titik (2026-07-01: 20cm & 2026-07-10: 25cm terkoreksi)
        $chart = AuditTrailService::buildGrowthChartFromAuditTrail($bibit->id);
        $this->assertEquals([20.0, 25.0], $chart['tinggi']);
        $this->assertEquals([10, 12], $chart['daun']);
        $this->assertEquals(1, $chart['corrected_count']);
        $this->assertEmpty($chart['anomalies']);

        // Uji filter di halaman Kondisi Pertumbuhan
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.index', ['kondisi' => 'sehat', 'search' => 'BIB-002']))
            ->assertOk()
            ->assertSee('BIB-002')
            ->assertSee('25 cm');

        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.index', ['kondisi' => 'kritis']))
            ->assertOk()
            ->assertDontSee('BIB-002');

        // Halaman Riwayat Perkembangan dapat diakses & menampilkan kode bibit
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.riwayat.index', ['bibit_id' => $bibit->id]))
            ->assertOk()
            ->assertSee('BIB-002')
            ->assertSee('Grafik Pertumbuhan Bibit');
    }

    public function test_katalog_daun_dan_admin_audit_trail_monitoring(): void
    {
        $petani = $this->makePetani();
        $admin = $this->makeAdmin();

        // Katalog daun otomatis terisi varietas mitra Bengkalis
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.katalog.index'))
            ->assertOk()
            ->assertSee('Musang King')
            ->assertSee('Super Tembaga')
            ->assertSee('Masmuar');

        $this->assertGreaterThanOrEqual(7, KatalogDaun::count());

        // Non-admin dilarang akses halaman audit trail admin
        $this->actingAs($petani)
            ->get(route('admin.audit-trail.index'))
            ->assertForbidden();

        // Buat 1 data bibit agar ada log
        Bibit::create([
            'user_id'       => $petani->id,
            'kode_bibit'    => 'BIB-099',
            'nama_varietas' => 'Blackthorn / Duri Hitam (D200)',
            'jumlah'        => 1,
            'status'        => 'aktif',
            'kondisi'       => 'sehat',
        ]);

        $log = AuditTrail::where('kode_bibit', 'BIB-099')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index'))
            ->assertOk()
            ->assertSee('BIB-099');

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.show', $log))
            ->assertOk()
            ->assertSee('BIB-099');

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
