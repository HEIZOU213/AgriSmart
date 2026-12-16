<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\JadwalPerawatanBibit;
use App\Models\KatalogDaun;
use App\Models\MonitoringBibit;
use App\Models\Notifikasi;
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

        // Login gagal tercatat sebagai LOGIN_GAGAL
        $this->post('/login-otp', [
            'email'    => 'syahri_petani',
            'password' => 'salah_password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseHas('audit_trail', [
            'user_id'         => $petani->id,
            'modul'           => 'autentikasi',
            'jenis_aktivitas' => 'LOGIN_GAGAL',
        ]);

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

        // Admin juga login melalui 1 halaman login yang sama (/login-otp) dan diarahkan ke admin.dashboard; rute Master Control sudah dihapus
        $admin = $this->makeAdmin();
        $this->get('/master-control/masuk')->assertNotFound();

        $this->post('/login-otp', [
            'email'    => 'admin_sistem',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('audit_trail', [
            'user_id'         => $admin->id,
            'modul'           => 'autentikasi',
            'jenis_aktivitas' => 'LOGIN',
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

        // Duplikat kode_bibit ditolak validasi
        $this->actingAs($petani)->post(route('portal.pembibitan.bibit.store'), [
            'kode_bibit'    => 'BIB-001',
            'nama_varietas' => 'Bawor',
            'status'        => 'aktif',
            'kondisi'       => 'sehat',
        ])->assertSessionHasErrors('kode_bibit');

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

        // 5. Pengadaan Bibit tercatat di audit_trail
        $this->actingAs($petani)->post(route('portal.pembibitan.pengadaan.store'), [
            'nama_supplier' => 'CV Bibit Unggul',
            'nama_varietas' => 'Bawor',
            'jumlah'        => 5,
            'harga_satuan'  => 50000,
            'tanggal'       => '2026-07-10',
        ])->assertRedirect(route('portal.pembibitan.pengadaan.index'));

        $this->assertDatabaseHas('audit_trail', [
            'modul'           => 'pengadaan_bibit',
            'jenis_aktivitas' => 'INSERT',
        ]);
    }

    public function test_satu_bibit_satu_kondisi_filter_anomaly_guard_ketat_dan_riwayat_terpisah(): void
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

        // Input kondisi awal pertama: normal 14 cm, 8 daun
        $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 14,
            'jumlah_daun' => 8,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-01',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        $monitoring = MonitoringBibit::where('bibit_id', $bibit->id)->firstOrFail();

        // Salah ketik ekstrem via store (14 -> 160 cm) pada bibit yang sudah dimonitor WAJIB ditolak
        $resStoreAnomaly = $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'        => $bibit->id,
            'tinggi_cm'       => 160,
            'jumlah_daun'     => 10,
            'kondisi'         => 'sehat',
            'tanggal'         => '2026-07-05',
            'confirm_anomaly' => '1',
        ]);
        $resStoreAnomaly->assertSessionHas('anomaly_warning');
        $resStoreAnomaly->assertSessionHasErrors('tinggi_cm');
        $this->assertEquals(14.0, (float) $monitoring->fresh()->tinggi_cm);

        // Input wajar via store untuk bibit yang sama memperbarui 1 baris kondisi aktif (tidak menduplikasi)
        $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 16,
            'jumlah_daun' => 10,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-05',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));
        $this->assertEquals(1, MonitoringBibit::where('bibit_id', $bibit->id)->count());
        $this->assertEquals(16.0, (float) $monitoring->fresh()->tinggi_cm);

        // Mengakses create tanpa bibit_id menampilkan semua bibit aktif beserta snapshot terakhir, sementara create?bibit_id=X mengarahkan ke Edit
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.create'))
            ->assertOk()
            ->assertSee('BIB-002');

        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.create', ['bibit_id' => $bibit->id]))
            ->assertRedirect(route('portal.pembibitan.monitoring.edit', $monitoring));

        // Update kondisi salah ketik 16 -> 160 cm -> WAJIB ditolak walaupun mencoba kirim confirm_anomaly
        $res = $this->actingAs($petani)->put(route('portal.pembibitan.monitoring.update', $monitoring), [
            'bibit_id'        => $bibit->id,
            'tinggi_cm'       => 160,
            'jumlah_daun'     => 10,
            'kondisi'         => 'sehat',
            'tanggal'         => '2026-07-10',
            'confirm_anomaly' => '1',
        ]);
        $res->assertSessionHas('anomaly_warning');
        $res->assertSessionHasErrors('tinggi_cm');
        $this->assertEquals(16.0, (float) $monitoring->fresh()->tinggi_cm);

        // Input wajar 16 -> 18 cm pada 2026-07-10 berhasil disimpan
        $this->actingAs($petani)->put(route('portal.pembibitan.monitoring.update', $monitoring), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 18,
            'jumlah_daun' => 12,
            'kondisi'     => 'sehat',
            'tanggal'     => '2026-07-10',
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        // Grafik dari audit_trail punya 2 titik (14cm -> 16cm) dan summary laju pertumbuhan (+2 cm, +2 daun)
        $chart = AuditTrailService::buildGrowthChartFromAuditTrail($bibit->id);
        $this->assertEquals([14.0, 16.0, 18.0], $chart['tinggi']);
        $this->assertEquals([8, 10, 12], $chart['daun']);
        $this->assertEquals(4.0, $chart['summary']['selisih_tinggi']);
        $this->assertEquals(4, $chart['summary']['selisih_daun']);
        $this->assertEmpty($chart['anomalies']);

        // Tambah 1 hasil okulasi untuk menguji pemisahan Timeline Perkembangan vs Aktivitas yang Dilakukan
        HasilOkulasi::create([
            'user_id'         => $petani->id,
            'bibit_id'        => $bibit->id,
            'tanggal_okulasi' => '2026-07-12',
            'batang_bawah'    => 'Durian Lokal',
            'batang_atas'     => 'Entres Bawor',
            'status_okulasi'  => 'berhasil',
        ]);

        // Uji filter di halaman Kondisi Pertumbuhan
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.index', ['kondisi' => 'sehat', 'search' => 'BIB-002']))
            ->assertOk()
            ->assertSee('BIB-002')
            ->assertSee('18 cm');

        $this->actingAs($petani)
            ->get(route('portal.pembibitan.monitoring.index', ['kondisi' => 'kritis']))
            ->assertOk()
            ->assertDontSee('BIB-002');

        // Halaman Riwayat Perkembangan default menampilkan daftar kartu ringkas per-bibit tanpa tombol Fokus Bibit Ini
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.riwayat.index'))
            ->assertOk()
            ->assertSee('BIB-002')
            ->assertSee('Lihat Riwayat & Grafik', false)
            ->assertDontSee('Fokus Bibit Ini');

        // Halaman Riwayat Perkembangan detail bibit menampilkan grafik garis, timeline perkembangan bersih, & aktivitas terpisah
        $this->actingAs($petani)
            ->get(route('portal.pembibitan.riwayat.index', ['bibit_id' => $bibit->id]))
            ->assertOk()
            ->assertSee('BIB-002')
            ->assertSee('growthLineChart')
            ->assertSee('Timeline Perkembangan Bibit')
            ->assertSee('Aktivitas yang Dilakukan')
            ->assertSee('Entres Bawor')
            ->assertSee('Laju Tinggi')
            ->assertDontSee('Fokus Bibit Ini');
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

    public function test_notifikasi_admin_dan_petani_serta_dashboard_admin_berfungsi(): void
    {
        $petani = $this->makePetani();
        $admin = $this->makeAdmin();

        // 1. Bibit siap tanam memicu notifikasi ke petani
        $this->actingAs($petani)->post(route('portal.pembibitan.bibit.store'), [
            'kode_bibit'    => 'BIB-NTF-01',
            'nama_varietas' => 'Musang King (D197)',
            'jumlah'        => 2,
            'lokasi_blok'   => 'Blok Notif',
            'status'        => 'siap_tanam',
            'kondisi'       => 'sehat',
        ])->assertRedirect(route('portal.pembibitan.bibit.index'));

        $bibit = Bibit::where('kode_bibit', 'BIB-NTF-01')->firstOrFail();
        $this->assertTrue(
            Notifikasi::where('user_id', $petani->id)
                ->where('judul', 'like', '%Siap Tanam%')
                ->exists()
        );

        // 2. Kondisi kritis memicu notifikasi peringatan ke petani
        $this->actingAs($petani)->post(route('portal.pembibitan.monitoring.store'), [
            'bibit_id'    => $bibit->id,
            'tinggi_cm'   => 12,
            'jumlah_daun' => 4,
            'kondisi'     => 'kritis',
            'tanggal'     => now()->toDateString(),
        ])->assertRedirect(route('portal.pembibitan.monitoring.index'));

        $this->assertTrue(
            Notifikasi::where('user_id', $petani->id)
                ->where('judul', 'like', '%Kondisi Bibit Kritis%')
                ->exists()
        );

        // 3. Hasil okulasi berhasil memicu notifikasi ke petani
        $this->actingAs($petani)->post(route('portal.pembibitan.okulasi.store'), [
            'bibit_id'        => $bibit->id,
            'tanggal_okulasi' => now()->toDateString(),
            'batang_bawah'    => 'Durian Lokal',
            'batang_atas'     => 'Entres Musang King',
            'status_okulasi'  => 'berhasil',
        ])->assertRedirect(route('portal.pembibitan.okulasi.index'));

        $this->assertTrue(
            Notifikasi::where('user_id', $petani->id)
                ->where('judul', 'like', '%Okulasi Berhasil%')
                ->exists()
        );

        // 4. Jadwal perawatan hari ini memicu pengingat saat petani membuka notifikasi & mendukung tandai dibaca
        JadwalPerawatanBibit::create([
            'user_id'         => $petani->id,
            'bibit_id'        => $bibit->id,
            'jenis_perawatan' => 'Penyiraman',
            'tanggal_jadwal'  => now()->toDateString(),
            'status'          => 'pending',
        ]);

        $this->actingAs($petani)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Jadwal Perawatan Hari Ini');

        $this->actingAs($petani)
            ->getJson(route('notifikasi.json'))
            ->assertOk()
            ->assertJsonPath('unread_count', Notifikasi::where('user_id', $petani->id)->where('is_read', false)->count());

        $firstNotif = Notifikasi::where('user_id', $petani->id)->where('is_read', false)->firstOrFail();
        $this->actingAs($petani)
            ->post(route('notifikasi.read', $firstNotif))
            ->assertRedirect();
        $this->assertTrue((bool) $firstNotif->fresh()->is_read);

        $this->actingAs($petani)
            ->post(route('notifikasi.read-all'))
            ->assertRedirect();
        $this->assertEquals(0, Notifikasi::where('user_id', $petani->id)->where('is_read', false)->count());

        // 5. Login gagal berulang (3x) memicu notifikasi keamanan ke admin + endpoint cekNotifikasi & dashboard admin
        for ($i = 0; $i < 3; $i++) {
            AuditTrailService::logFailedLogin('penyusup@example.com');
        }

        $this->assertTrue(
            Notifikasi::where('user_id', $admin->id)
                ->where('judul', 'like', '%Login Gagal%')
                ->exists()
        );

        $this->actingAs($admin)
            ->getJson(route('admin.api.notifikasi'))
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'data']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Monitoring Audit Trail & Pembibitan');

        // 6. Admin melihat halaman Audit Trail tidak mencatat log AKSES milik admin sendiri
        $aksCountBefore = AuditTrail::where('user_id', $admin->id)->where('jenis_aktivitas', 'AKSES')->count();
        $this->actingAs($admin)->get(route('admin.audit-trail.index'))->assertOk();
        $aksCountAfter = AuditTrail::where('user_id', $admin->id)->where('jenis_aktivitas', 'AKSES')->count();
        $this->assertEquals($aksCountBefore, $aksCountAfter);
    }
}
