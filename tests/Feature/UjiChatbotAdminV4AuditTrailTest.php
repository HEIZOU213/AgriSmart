<?php
namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\User;
use App\Services\AuditTrailService;
use Database\Seeders\ChatbotAkunUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * v4: isolasi Audit Trail. Baris audit data contoh akun uji ditandai
 * is_data_uji dan tidak muncul di daftar/statistik/pencarian/ekspor
 * operasional standar, termasuk sesudah akun uji dihapus (FK SET NULL)
 * dan sesudah rollback. Aktivitas asli (termasuk teks mirip penanda)
 * dan aktivitas keamanan tetap operasional.
 */
class UjiChatbotAdminV4AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $asli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_v4']);
        $this->asli = User::factory()->create(['role' => 'pekebun', 'username' => 'pekebun_asli_v4']);
    }

    private function bibitAsliMiripPenanda(): Bibit
    {
        // Teks menyerupai penanda contoh tidak boleh menyembunyikan data asli.
        return Bibit::create([
            'user_id' => $this->asli->id,
            'kode_bibit' => 'BBT-ASLI-UJI-001',
            'nama_varietas' => '[UJI] Musang King Asli',
            'jumlah' => 30,
            'status' => 'siap_tanam',
            'kondisi' => 'sehat',
            'tanggal_semai' => '2026-06-10',
        ]);
    }

    /**
     * Di SQLite seeder berjalan tanpa event model sehingga observer
     * audit tidak terpicu; di MariaDB trigger DB tetap menulis baris
     * audit contoh (dibuktikan staging MariaDB). Di sini baris yang
     * sama dibuat lewat AuditTrailService agar jalur penandaan dan
     * isolasi ekspor teruji.
     */
    private function auditContohSeeder(User $akunUji): void
    {
        foreach (Bibit::termasukDataUji()->where('user_id', $akunUji->id)->get() as $bibit) {
            AuditTrailService::log('data_bibit', 'INSERT', $akunUji->id, $bibit->id,
                $bibit->id, $bibit->kode_bibit, null, ['kode_bibit' => $bibit->kode_bibit],
                "Menambahkan data bibit {$bibit->kode_bibit}");
        }
    }

    private function ekspor(array $params = []): string
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.audit-trail.export', $params));
        $response->assertOk();

        return $response->streamedContent();
    }

    public function test_ekspor_operasional_bersih_dari_contoh_seeder_berulang(): void
    {
        $this->bibitAsliMiripPenanda();
        $this->assertStringContainsString('BBT-ASLI-UJI-001', $this->ekspor());

        $akunUji = (new ChatbotAkunUjiSeeder())->run();
        $this->auditContohSeeder($akunUji);
        (new ChatbotAkunUjiSeeder())->run(); // idempoten, termasuk audit

        $contoh = AuditTrail::hanyaDataUji()->get();
        $this->assertGreaterThanOrEqual(3, $contoh->count(), 'audit contoh harus tertelusur terpisah');
        foreach ($contoh as $baris) {
            $this->assertTrue((bool) $baris->is_data_uji);
        }

        $csv = $this->ekspor();
        $this->assertStringContainsString('BBT-ASLI-UJI-001', $csv);
        foreach ($contoh->pluck('kode_bibit')->filter()->unique() as $kode) {
            $this->assertStringNotContainsString($kode, $csv, "kode contoh {$kode} bocor ke ekspor operasional");
        }
        // Penelusuran terpisah eksplisit tetap bisa.
        $csvUji = $this->ekspor(['sumber' => 'pengujian']);
        $this->assertStringContainsString($contoh->first()->kode_bibit, $csvUji);
        $this->assertStringNotContainsString('BBT-ASLI-UJI-001', $csvUji);

        // Daftar + pencarian + statistik operasional konsisten.
        $this->actingAs($this->admin)->get(route('admin.audit-trail.index'))
            ->assertOk()->assertDontSee($contoh->first()->kode_bibit);
        // Kata kunci pencarian tergema di form, jadi periksa data view.
        $hasilCari = $this->actingAs($this->admin)
            ->get(route('admin.audit-trail.index', ['search' => $contoh->first()->kode_bibit]))
            ->assertOk();
        $this->assertCount(0, $hasilCari->viewData('logs'));
        $this->assertSame(
            DB::table('audit_trail')->where('is_data_uji', false)->count(),
            AuditTrail::count()
        );
        $this->assertSame($akunUji->id, (int) $contoh->first()->user_id);
    }

    public function test_hapus_akun_uji_fk_null_tidak_menghidupkan_contoh_dan_rollback(): void
    {
        $this->bibitAsliMiripPenanda();
        $akunUji = (new ChatbotAkunUjiSeeder())->run();
        $this->auditContohSeeder($akunUji);
        $idAuditContoh = AuditTrail::hanyaDataUji()->pluck('id');
        $this->assertNotEmpty($idAuditContoh);

        // Rollback: bersihkan contoh terverifikasi + akun uji.
        DB::transaction(function () use ($akunUji) {
            foreach (['jadwal_perawatan_bibit', 'monitoring_bibit', 'bibit'] as $tabel) {
                DB::table($tabel)->where('is_data_uji', true)
                    ->where('user_id', $akunUji->id)->delete();
            }
            $akunUji->delete();
        });

        // Baris audit contoh tetap ada (riwayat utuh), user_id NULL,
        // penanda melekat: tidak muncul lagi di operasional/ekspor.
        $sisa = DB::table('audit_trail')->whereIn('id', $idAuditContoh)->get();
        $this->assertCount($idAuditContoh->count(), $sisa);
        foreach ($sisa as $baris) {
            $this->assertNull($baris->user_id);
            $this->assertSame(1, (int) $baris->is_data_uji);
        }
        $csv = $this->ekspor();
        $this->assertStringContainsString('BBT-ASLI-UJI-001', $csv);
        foreach ($sisa->pluck('kode_bibit')->filter()->unique() as $kode) {
            $this->assertStringNotContainsString($kode, $csv);
        }
        $this->assertSame($sisa->count(), AuditTrail::hanyaDataUji()->count());

        // Migration+seeder kembali: contoh baru tetap terisolasi.
        $akunBaru = (new ChatbotAkunUjiSeeder())->run();
        $this->auditContohSeeder($akunBaru);
        $this->assertNotNull($akunBaru);
        $this->assertStringNotContainsString(
            AuditTrail::hanyaDataUji()->first()->kode_bibit,
            $this->ekspor()
        );
    }

    public function test_aktivitas_keamanan_akun_uji_tetap_operasional(): void
    {
        $akunUji = (new ChatbotAkunUjiSeeder())->run();
        AuditTrailService::logFailedLogin($akunUji->username, $akunUji, 'Akses tidak sah ditolak');

        $gagal = AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')->firstOrFail();
        $this->assertFalse((bool) $gagal->is_data_uji);
        $this->assertStringContainsString('LOGIN_GAGAL', $this->ekspor());
        $this->actingAs($this->admin)->get(route('admin.audit-trail.index'))->assertOk();
    }

    public function test_mutasi_contoh_oleh_admin_tetap_ditandai(): void
    {
        $akunUji = (new ChatbotAkunUjiSeeder())->run();
        $bibitContoh = Bibit::termasukDataUji()->where('user_id', $akunUji->id)->firstOrFail();
        $this->actingAs($this->admin);
        $bibitContoh->update(['jumlah' => 81]);

        $terakhir = AuditTrail::hanyaDataUji()->latest('id')->firstOrFail();
        $this->assertSame('UPDATE', $terakhir->jenis_aktivitas);
        $this->assertStringNotContainsString($bibitContoh->kode_bibit, $this->ekspor());
    }
}
