<?php
namespace Tests\Feature;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotModelVersi;
use App\Models\ChatbotPelatihan;
use App\Models\ChatbotSnapshotDemo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tahap 4B: cakupan tambahan integrasi panel <-> layanan latih Tencent.
 * HTTP layanan latih di-fake, DB sqlite in-memory (phpunit.xml).
 * Perilaku berisiko temuan 4B kini diperbaiki dan dipaku sebagai regression
 * test: gerbang F1/kelas, menunggu-verifikasi + rekonsiliasi, idempotensi,
 * dan snapshot demo per sesi dengan identitas baris stabil.
 */
class LatihModelTencentCakupanTest extends TestCase
{
    use RefreshDatabase;
    private string $tmp;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih4b-'.uniqid();
        File::ensureDirectoryExists($this->tmp);
        file_put_contents($this->tmp.'/dataset_referensi.csv',
            "teks_pertanyaan,intent\n\"harga_produk contoh 1\",harga_produk\n");
        file_put_contents($this->tmp.'/validasi_threshold.csv',
            "teks_pertanyaan,intent\n\"pertanyaan validasi saja\",harga_produk\n");
        config(['chatbot.dataset_dir' => $this->tmp, 'chatbot.latih_min_per_intent' => 2,
            'chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji',
            'chatbot.latih_aktivasi_tersedia' => true,
            'chatbot.latih_toleransi_f1' => 0.02]);
        foreach (['harga_produk', 'jadwal', 'out_of_domain'] as $nama) {
            $i = ChatbotIntent::create(['nama_intent' => $nama]);
            ChatbotKnowledgeBase::create(['id_intent' => $i->id_intent,
                'jawaban' => "jawaban $nama", 'sumber_referensi' => 'uji']);
            for ($n = 1; $n <= 3; $n++) {
                ChatbotDataset::create(['id_intent' => $i->id_intent,
                    'teks_pertanyaan' => "$nama contoh $n",
                    'teks_hash' => ChatbotDataset::hashTeks("$nama contoh $n")]);
            }
        }
        $this->admin = User::factory()->create(['role' => 'admin']);
        // Konteks Uji Chatbot: akun pekebun khusus uji dari konfigurasi.
        $akunUji = User::factory()->create(['role' => 'pekebun', 'is_akun_uji_chatbot' => true]);
        config(['chatbot.uji_user_id' => $akunUji->id]);
        ChatbotModelStatus::ambil()->update(['kelas_aktif_json' =>
            ['harga_produk', 'jadwal', 'out_of_domain'],
            'hash_model_aktif' => config('chatbot.dev2_hash'),
            'sumber_model' => 'dev2-arsip']);
    }
    protected function tearDown(): void { File::deleteDirectory($this->tmp); parent::tearDown(); }

    private function runKandidat(array $extra = []): ChatbotPelatihan
    {
        return ChatbotPelatihan::create(array_merge(['status' => 'selesai',
            'latih_status' => 'berhasil', 'aktivasi_status' => 'belum', 'aktif' => false,
            'run_id' => 'run-kandidat', 'hash_model' => 'hash-kandidat',
            'sidik_data' => 'v1:sidik-kandidat', 'jumlah_efektif' => 9,
            'kelas_json' => ['harga_produk', 'jadwal', 'out_of_domain'],
            'perubahan_saat_mulai' => 0, 'f1_baru' => 0.94], $extra));
    }
    private function snapshot(): ChatbotSnapshotDemo
    {
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'pra-demo'])->assertRedirect();
        return ChatbotSnapshotDemo::firstOrFail();
    }

    // ── Hak akses route baru: guest + 4 role, semua route ────────────────
    public function test_guest_ditolak_semua_route_latih_model(): void
    {
        $run = $this->runKandidat();
        $snap = $this->snapshot();
        auth()->logout();
        $this->get(route('admin.latih-model.index'))->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.store'))->assertRedirect(route('login'));
        $this->get(route('admin.latih-model.status', $run))->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.uji'), ['pertanyaan' => 'halo'])->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.aktifkan', $run))->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.pulihkan'), ['sumber' => 'dev2-arsip'])->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.rekonsiliasi', $run))->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.snapshot'), ['nama' => 'x'])->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect(route('login'));
        Http::fake();
        $this->assertSame('belum', $run->fresh()->aktivasi_status);
    }

    public function test_role_non_admin_ditolak_403_semua_route_latih_model(): void
    {
        $run = $this->runKandidat();
        $snap = $this->snapshot();
        foreach (['admin_mnj', 'pekebun', 'user'] as $role) {
            $u = User::factory()->create(['role' => $role]);
            $this->actingAs($u)->get(route('admin.latih-model.index'))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.store'))->assertForbidden();
            $this->actingAs($u)->get(route('admin.latih-model.status', $run))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.uji'), ['pertanyaan' => 'halo'])->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.aktifkan', $run))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.pulihkan'), ['sumber' => 'dev2-arsip'])->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.rekonsiliasi', $run))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.snapshot'), ['nama' => 'x'])->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertForbidden();
        }
        $this->assertSame('belum', $run->fresh()->aktivasi_status);
        $this->assertSame(1, ChatbotSnapshotDemo::count());
    }

    public function test_admin_bisa_index_dan_status_polling(): void
    {
        $run = $this->runKandidat();
        $this->actingAs($this->admin)->get(route('admin.latih-model.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.latih-model.status', $run))
            ->assertOk()->assertJson(['latih_status' => 'berhasil', 'aktivasi_status' => 'belum']);
    }

    // ── Kandidat belum aktif ─────────────────────────────────────────────
    public function test_polling_berjalan_saat_aktivasi_menunggu_verifikasi(): void
    {
        // Regression v3: latih berhasil + aktivasi belum pasti harus tetap
        // memunculkan banner/script polling (bukan berhenti diam-diam).
        foreach (['menunggu-verifikasi', 'proses-aktivasi'] as $aktivasi) {
            $run = $this->runKandidat(['run_id' => 'run-'.$aktivasi,
                'aktivasi_status' => $aktivasi]);
            $this->assertSame($run->id, ChatbotPelatihan::perluPolling()?->id);
            Http::fake(['*' => Http::response(['hash_model_aktif' => 'hash-lain',
                'health_hash' => 'hash-lain', 'health_cocok' => true], 200)]);
            $halaman = $this->actingAs($this->admin)
                ->get(route('admin.latih-model.index'))->assertOk();
            $halaman->assertSee('latih-judul', false)
                ->assertSee('menunggu verifikasi', false)
                ->assertSee('BATAS = 5 * 60 * 1000', false)
                ->assertSee('if (berjalan) return', false)
                ->assertSee('Periksa Status', false);
            $status = $this->actingAs($this->admin)
                ->get(route('admin.latih-model.status', $run))->assertOk()
                ->assertJson(['latih_status' => 'berhasil', 'selesai' => false]);
            // Rekonsiliasi boleh mengubah proses-aktivasi menjadi
            // menunggu-verifikasi; keduanya tetap belum selesai dipolling.
            $this->assertContains($status->json('aktivasi_status'),
                ['menunggu-verifikasi', 'proses-aktivasi']);
            $run->delete();
        }
    }

    public function test_kandidat_belum_aktif_setelah_latih_dan_polling_berhasil(): void
    {
        ChatbotModelStatus::ambil()->update(['hash_model_aktif' => 'hash-lama', 'f1_aktif' => 0.95]);
        $run = $this->runKandidat(['status' => 'berjalan', 'latih_status' => 'berjalan',
            'hash_model' => null, 'f1_baru' => null]);
        Http::fake(['*' => Http::response(['status' => 'berhasil', 'progres' => 100,
            'tahap' => 'selesai', 'hash_model' => 'hash-kandidat',
            'validasi_pengembangan' => ['f1_macro' => 0.94]], 200)]);
        $this->actingAs($this->admin)->get(route('admin.latih-model.status', $run))
            ->assertOk()->assertJson(['latih_status' => 'berhasil', 'aktivasi_status' => 'belum']);
        $run->refresh();
        $this->assertSame('selesai', $run->status);
        $this->assertFalse((bool) $run->aktif);
        $this->assertSame('belum', $run->aktivasi_status);
        $this->assertEqualsWithDelta(0.94, (float) $run->f1_baru, 0.0001);
        $this->assertNotNull(DB::table('chatbot_pelatihan')->where('id', $run->id)->value('metrik_json'));
        $status = ChatbotModelStatus::ambil();
        $this->assertSame('hash-lama', $status->hash_model_aktif);
        $this->assertEqualsWithDelta(0.95, (float) $status->f1_aktif, 0.0001);
        $this->assertSame(0, ChatbotModelVersi::count());
    }

    public function test_aktifkan_kandidat_belum_berhasil_ditolak_422_tanpa_http(): void
    {
        Http::fake();
        foreach (['antre', 'berjalan', 'gagal'] as $latihStatus) {
            $run = $this->runKandidat(['latih_status' => $latihStatus, 'run_id' => 'run-'.$latihStatus]);
            $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
                ->assertStatus(422);
            $this->assertSame('belum', $run->fresh()->aktivasi_status);
            $this->assertFalse((bool) $run->fresh()->aktif);
        }
        Http::assertNothingSent();
    }

    // ── Dua latih bersamaan (sisi panel) ─────────────────────────────────
    public function test_latih_kedua_ditolak_saat_pelatihan_berjalan(): void
    {
        Http::fake(['*' => Http::response(['run_id' => 'run-baru', 'status' => 'antre'], 202)]);
        ChatbotPelatihan::create(['status' => 'berjalan', 'latih_status' => 'berjalan',
            'aktivasi_status' => 'belum', 'run_id' => 'run-sedang-jalan']);
        $this->actingAs($this->admin)->post(route('admin.latih-model.store'))
            ->assertSessionHasErrors('latih');
        $this->assertSame(1, ChatbotPelatihan::count());
        Http::assertNothingSent();
    }

    // ── Komunikasi gagal ─────────────────────────────────────────────────
    public function test_latih_komunikasi_gagal_tidak_membuat_run(): void
    {
        Http::fake(fn () => throw new ConnectionException('koneksi putus'));
        $this->actingAs($this->admin)->post(route('admin.latih-model.store'))
            ->assertSessionHasErrors('latih');
        $this->assertSame(0, ChatbotPelatihan::count());
        $this->assertSame(0, DB::table('chatbot_audit_model')->count());
    }

    public function test_latih_ditolak_layanan_409_tidak_membuat_run(): void
    {
        Http::fake(['*' => Http::response(['error' => 'pelatihan lain sedang berjalan'], 409)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.store'))
            ->assertSessionHasErrors('latih');
        $this->assertSame(0, ChatbotPelatihan::count());
    }

    public function test_status_polling_komunikasi_gagal_502_db_tidak_berubah(): void
    {
        $run = $this->runKandidat(['status' => 'berjalan', 'latih_status' => 'berjalan', 'progres' => 40]);
        Http::fake(fn () => throw new ConnectionException('koneksi putus'));
        $this->actingAs($this->admin)->get(route('admin.latih-model.status', $run))->assertStatus(502);
        $run->refresh();
        $this->assertSame('berjalan', $run->latih_status);
        $this->assertSame(40, (int) $run->progres);
        $this->assertSame('belum', $run->aktivasi_status);
    }

    public function test_uji_kandidat_sukses_dan_komunikasi_gagal(): void
    {
        $this->runKandidat();
        Http::fake(['*' => Http::response(['intent' => 'jadwal', 'hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-kandidat', 'pertanyaan' => 'jadwal panen?'])
            ->assertRedirect()->assertSessionHas('hasil_uji');
        $this->assertDatabaseHas('chatbot_audit_model', ['peristiwa' => 'uji', 'run_id' => 'run-kandidat']);
        Http::fake(fn () => throw new ConnectionException('koneksi putus'));
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-kandidat', 'pertanyaan' => 'jadwal panen?'])
            ->assertSessionHasErrors('uji');
        $this->assertSame(1, DB::table('chatbot_audit_model')->where('peristiwa', 'uji')->count());
    }

    // ── Gerbang F1: lolos dalam toleransi + konsistensi status DB ────────
    public function test_aktivasi_lolos_gerbang_dan_konsistensi_status_db(): void
    {
        $lama = $this->runKandidat(['run_id' => 'run-lama', 'aktif' => true,
            'aktivasi_status' => 'diaktifkan', 'hash_model' => 'hash-lama']);
        ChatbotModelVersi::create(['hash_model' => 'hash-lama', 'sumber' => 'kandidat',
            'run_id' => 'run-lama', 'aktif' => true]);
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'perubahan' => 5,
            'hash_model_aktif' => 'hash-lama', 'sidik_terlatih' => 'v1:sidik-lama']);
        $run = $this->runKandidat(['perubahan_saat_mulai' => 3]); // f1 0.94, turun 0.01 <= toleransi 0.02
        Http::fake(['*' => Http::response(['hash_model' => 'hash-kandidat',
            'aktivasi_status' => 'diaktifkan'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertRedirect()->assertSessionHas('success');
        $run->refresh();
        $this->assertTrue((bool) $run->aktif);
        $this->assertSame('diaktifkan', $run->aktivasi_status);
        $this->assertSame($this->admin->id, (int) $run->diaktifkan_oleh);
        $this->assertNotNull($run->diaktifkan_at);
        $this->assertFalse((bool) $lama->fresh()->aktif);
        $this->assertSame(1, ChatbotPelatihan::where('aktif', true)->count());
        $versi = ChatbotModelVersi::where('aktif', true)->get();
        $this->assertCount(1, $versi);
        $this->assertSame('hash-kandidat', $versi[0]->hash_model);
        $this->assertSame('run-kandidat', $versi[0]->run_id);
        $status = ChatbotModelStatus::ambil();
        $this->assertSame('hash-kandidat', $status->hash_model_aktif);
        $this->assertSame('v1:sidik-kandidat', $status->sidik_terlatih);
        $this->assertEqualsWithDelta(0.94, (float) $status->f1_aktif, 0.0001);
        $this->assertSame(2, (int) $status->perubahan); // 5 - 3 perubahan saat mulai
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'aktivasi', 'run_id' => 'run-kandidat']);
    }

    public function test_gerbang_f1_tepat_di_batas_toleransi_lolos(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95]);
        $run = $this->runKandidat(['f1_baru' => 0.93]); // turun tepat 0.02
        Http::fake(['*' => Http::response(['hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHas('success');
        $this->assertSame('diaktifkan', $run->fresh()->aktivasi_status);
    }

    // Regression 4B: tanpa f1_aktif, baseline Dev2 0,9083 (11 kelas) jadi
    // pembanding; kandidat jauh di bawahnya ditolak tanpa HTTP.
    public function test_aktivasi_tanpa_f1_aktif_dijaga_baseline_dev2(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => null,
            'hash_model_aktif' => null, 'sumber_model' => null, 'kelas_aktif_json' => null]);
        $run = $this->runKandidat(['f1_baru' => 0.50,
            'kelas_json' => config('chatbot.dev2_kelas')]);
        Http::fake();
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('ditolak-gerbang', $run->fresh()->aktivasi_status);
        $this->assertStringContainsString('baseline Dev2', $run->fresh()->pesan);
        Http::assertNothingSent();
        // Dalam toleransi baseline (0,9083 - 0,02 = 0,8883) boleh aktif.
        $run2 = $this->runKandidat(['run_id' => 'run-baseline-ok', 'f1_baru' => 0.89,
            'kelas_json' => config('chatbot.dev2_kelas')]);
        Http::fake(['*' => Http::response(['hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run2))
            ->assertSessionHas('success');
        $this->assertSame('diaktifkan', $run2->fresh()->aktivasi_status);
        $this->assertEqualsWithDelta(0.9083, (float) $run2->fresh()->f1_lama, 0.0001);
    }

    // Regression 4B: pembanding benar-benar tidak tersedia (model aktif
    // bukan Dev2 dan f1_aktif kosong) = aktivasi ditolak, gerbang tidak
    // dilewati walau F1 kandidat tinggi.
    public function test_aktivasi_pembanding_tidak_tersedia_ditolak(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => null,
            'hash_model_aktif' => 'hash-asing', 'sumber_model' => 'kandidat']);
        $run = $this->runKandidat(['f1_baru' => 0.99]);
        Http::fake();
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('ditolak-gerbang', $run->fresh()->aktivasi_status);
        $this->assertStringContainsString('tidak tersedia', $run->fresh()->pesan);
        Http::assertNothingSent();
    }

    // Regression 4B: kandidat tanpa F1 ditolak walau pembanding ada.
    public function test_aktivasi_kandidat_tanpa_f1_ditolak(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95]);
        $run = $this->runKandidat(['f1_baru' => null]);
        Http::fake();
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('ditolak-gerbang', $run->fresh()->aktivasi_status);
        $this->assertEqualsWithDelta(0.95, (float) ChatbotModelStatus::ambil()->f1_aktif, 0.0001);
        Http::assertNothingSent();
    }

    // Regression 4B: kelas berbeda (intent hilang/baru) — aktivasi berbasis
    // F1 dilarang, info jelas di flash/pesan/audit; tanpa HTTP aktivasi.
    public function test_aktivasi_kelas_berbeda_dilarang_dengan_info_jelas(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95]);
        $run = $this->runKandidat(['f1_baru' => 0.99,
            'kelas_json' => ['harga_produk', 'jadwal', 'intent_baru']]);
        Http::fake();
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $run->refresh();
        $this->assertSame('ditolak-kelas-berbeda', $run->aktivasi_status);
        $this->assertStringContainsString('intent_baru', $run->pesan);
        $this->assertStringContainsString('out_of_domain', $run->pesan);
        $this->assertStringContainsString('evaluasi tambahan', $run->pesan);
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'aktivasi-ditolak', 'run_id' => 'run-kandidat']);
        Http::assertNothingSent();
        // Panel menampilkan alasan yang sama ke admin.
        $this->actingAs($this->admin)->get(route('admin.latih-model.index'))
            ->assertOk()->assertSee('tidak sebanding');
    }

    public function test_metrik_json_cast_array_dan_kelas_dari_metrik(): void
    {
        $run = $this->runKandidat(['kelas_json' => null, 'metrik_json' => [
            'kelas' => ['jadwal', 'harga_produk', 'out_of_domain'],
            'validasi_pengembangan' => ['f1_macro' => 0.94]]]);
        $this->assertIsArray($run->fresh()->metrik_json);
        $this->assertSame(['harga_produk', 'jadwal', 'out_of_domain'],
            $run->fresh()->kelasKandidat());
    }

    // ── Health/hash gagal & rollback (sisi panel) ────────────────────────
    public function test_aktivasi_health_gagal_rollback_status_db_tetap(): void
    {
        $lama = $this->runKandidat(['run_id' => 'run-lama', 'aktif' => true,
            'aktivasi_status' => 'diaktifkan', 'hash_model' => 'hash-lama']);
        ChatbotModelVersi::create(['hash_model' => 'hash-lama', 'sumber' => 'kandidat',
            'run_id' => 'run-lama', 'aktif' => true]);
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'hash_model_aktif' => 'hash-lama']);
        $run = $this->runKandidat();
        Http::fake(['*' => Http::response(['error' => 'health produksi tidak memuat hash model baru',
            'aktivasi_status' => 'gagal-rollback'], 500)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('gagal-rollback', $run->fresh()->aktivasi_status);
        $this->assertFalse((bool) $run->fresh()->aktif);
        $this->assertTrue((bool) $lama->fresh()->aktif);
        $this->assertSame('hash-lama', ChatbotModelVersi::aktif()->hash_model);
        $this->assertSame('hash-lama', ChatbotModelStatus::ambil()->hash_model_aktif);
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'rollback', 'run_id' => 'run-kandidat']);
    }

    // Regression 4B: putus komunikasi saat aktivasi = menunggu-verifikasi
    // (bukan gagal-rollback); rekonsiliasi hash membuktikan hasil akhirnya.
    public function test_aktivasi_komunikasi_gagal_menunggu_verifikasi_lalu_rekonsiliasi(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'hash_model_aktif' => 'hash-lama']);
        $run = $this->runKandidat();
        $mode = 'putus';
        $terkirimAktifkan = 0;
        Http::fake(function ($req) use (&$mode, &$terkirimAktifkan) {
            if (str_contains($req->url(), '/aktifkan')) $terkirimAktifkan++;
            if ($mode === 'putus') throw new ConnectionException('koneksi putus');
            return Http::response(['hash_model_aktif' => 'hash-kandidat',
                'health_hash' => 'hash-kandidat', 'health_cocok' => true], 200);
        });
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $run->refresh();
        $this->assertSame('menunggu-verifikasi', $run->aktivasi_status);
        $this->assertNotNull($run->aktivasi_kunci);
        $this->assertFalse((bool) $run->aktif);
        $this->assertSame('hash-lama', ChatbotModelStatus::ambil()->hash_model_aktif);
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'aktivasi-tidak-diketahui', 'run_id' => 'run-kandidat']);
        // Aktivasi ulang saat menunggu tidak mengirim POST /aktifkan lagi.
        $sebelum = $terkirimAktifkan;
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame($sebelum, $terkirimAktifkan);
        $this->assertSame('menunggu-verifikasi', $run->fresh()->aktivasi_status);
        // Koneksi pulih: hash kandidat terbukti aktif + health cocok.
        $mode = 'pulih';
        $this->actingAs($this->admin)->post(route('admin.latih-model.rekonsiliasi', $run))
            ->assertSessionHas('success');
        $run->refresh();
        $this->assertSame('diaktifkan', $run->aktivasi_status);
        $this->assertTrue((bool) $run->aktif);
        $this->assertSame('hash-kandidat', ChatbotModelStatus::ambil()->hash_model_aktif);
        $this->assertSame('hash-kandidat', ChatbotModelVersi::aktif()->hash_model);
    }

    public function test_rekonsiliasi_hash_lama_membuktikan_rollback(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'hash_model_aktif' => 'hash-lama']);
        $run = $this->runKandidat(['aktivasi_status' => 'menunggu-verifikasi']);
        Http::fake(['*' => Http::response(['hash_model_aktif' => 'hash-lama',
            'health_cocok' => true], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.rekonsiliasi', $run))
            ->assertSessionHas('warning');
        $this->assertSame('gagal-rollback', $run->fresh()->aktivasi_status);
        $this->assertFalse((bool) $run->fresh()->aktif);
    }

    public function test_aktivasi_rollback_tidak_terverifikasi_jadi_menunggu(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'hash_model_aktif' => 'hash-lama']);
        $run = $this->runKandidat();
        Http::fake(['*' => Http::response(['error' => 'health tidak memuat hash baru',
            'aktivasi_status' => 'rollback-tidak-terverifikasi'], 500)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('menunggu-verifikasi', $run->fresh()->aktivasi_status);
    }

    // Idempotensi panel: klik aktivasi kedua tidak mengirim ulang, dan
    // permintaan membawa idempotency_key.
    public function test_aktivasi_idempoten_tidak_ganda(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'hash_model_aktif' => 'hash-lama']);
        $run = $this->runKandidat();
        $terkirim = 0;
        Http::fake(function ($req) use (&$terkirim) {
            $terkirim++;
            return Http::response(['hash_model' => 'hash-kandidat'], 200);
        });
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run->fresh()))
            ->assertSessionHas('success');
        $this->assertSame(1, $terkirim);
        $this->assertSame(1, ChatbotModelVersi::count());
        Http::assertSent(fn ($req) => str_contains($req->body(), 'idempotency_key'));
    }

    // ── Pemulihan model ──────────────────────────────────────────────────
    public function test_pulihkan_dev2_sukses_konsistensi_db(): void
    {
        ChatbotModelVersi::create(['hash_model' => 'hash-kandidat', 'sumber' => 'kandidat',
            'run_id' => 'run-kandidat', 'aktif' => true]);
        ChatbotModelStatus::ambil()->update(['hash_model_aktif' => 'hash-kandidat',
            'sumber_model' => 'kandidat']);
        Http::fake(['*' => Http::response(['hash_model' => 'hash-dev2',
            'aktivasi_status' => 'dipulihkan'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.pulihkan'),
            ['sumber' => 'dev2-arsip'])->assertRedirect()->assertSessionHas('success');
        $versi = ChatbotModelVersi::where('aktif', true)->get();
        $this->assertCount(1, $versi);
        $this->assertSame('hash-dev2', $versi[0]->hash_model);
        $this->assertSame('pulihan', $versi[0]->sumber);
        $status = ChatbotModelStatus::ambil();
        $this->assertSame('hash-dev2', $status->hash_model_aktif);
        $this->assertSame('pulihan:dev2-arsip', $status->sumber_model);
        $this->assertDatabaseHas('chatbot_audit_model', ['peristiwa' => 'pemulihan']);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/pulihkan')
            && str_contains($req->body(), 'dev2-arsip'));
    }

    public function test_pulihkan_gagal_status_db_tetap_dan_audit_rollback(): void
    {
        ChatbotModelVersi::create(['hash_model' => 'hash-kandidat', 'sumber' => 'kandidat',
            'run_id' => 'run-kandidat', 'aktif' => true]);
        ChatbotModelStatus::ambil()->update(['hash_model_aktif' => 'hash-kandidat',
            'sumber_model' => 'kandidat']);
        Http::fake(['*' => Http::response(['error' => 'health produksi tidak memuat hash model baru',
            'aktivasi_status' => 'gagal-rollback'], 500)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.pulihkan'),
            ['sumber' => 'dev2-arsip'])->assertSessionHasErrors('pulih');
        $this->assertSame('hash-kandidat', ChatbotModelVersi::aktif()->hash_model);
        $this->assertSame(1, ChatbotModelVersi::count());
        $status = ChatbotModelStatus::ambil();
        $this->assertSame('hash-kandidat', $status->hash_model_aktif);
        $this->assertSame('kandidat', $status->sumber_model);
        $this->assertDatabaseHas('chatbot_audit_model', ['peristiwa' => 'rollback']);
    }

    // ── Snapshot demo ────────────────────────────────────────────────────
    public function test_snapshot_mencatat_sidik_hash_dan_isi(): void
    {
        ChatbotModelStatus::ambil()->update(['hash_model_aktif' => str_repeat('a', 64)]);
        $snap = $this->snapshot();
        $this->assertStringStartsWith('v1:', $snap->sidik_dataset);
        $this->assertSame(str_repeat('a', 64), $snap->hash_model_aktif);
        $this->assertCount(9, $snap->isi_json['dataset']);
        $this->assertCount(3, $snap->isi_json['intent']);
        $this->assertCount(3, $snap->isi_json['kb']);
        $this->assertSame($this->admin->id, (int) $snap->dibuat_oleh);
    }

    public function test_snapshot_pulih_hapus_ubah_validasi_dan_ubah_kb(): void
    {
        $snap = $this->snapshot();
        // Demo: hapus satu pertanyaan, ubah status validasi, ubah KB.
        ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->delete();
        ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 2')
            ->update(['status_validasi' => 'tervalidasi']);
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotKnowledgeBase::where('id_intent', $jadwal->id_intent)
            ->update(['jawaban' => 'jawaban demo diubah']);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'jadwal contoh 1', 'status_validasi' => 'belum']);
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'jadwal contoh 2', 'status_validasi' => 'belum']);
        $this->assertDatabaseHas('chatbot_knowledge_base',
            ['id_intent' => $jadwal->id_intent, 'jawaban' => 'jawaban jadwal']);
        $this->assertNotNull($snap->fresh()->dipulihkan_at);
        $this->assertSame(9, ChatbotDataset::count());
    }

    // Regression 4B: ubah teks pertanyaan saat demo ter-undo penuh ke baris
    // yang sama (identitas id_dataset stabil + jurnal sesi demo).
    public function test_snapshot_pulih_ubah_teks_pertanyaan(): void
    {
        $snap = $this->snapshot();
        $baris = ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first();
        $baris->update(['teks_pertanyaan' => 'jadwal contoh satu diubah demo',
            'teks_hash' => ChatbotDataset::hashTeks('jadwal contoh satu diubah demo')]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['id_dataset' => $baris->id_dataset, 'teks_pertanyaan' => 'jadwal contoh 1']);
        $this->assertDatabaseMissing('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'jadwal contoh satu diubah demo']);
        $this->assertSame(9, ChatbotDataset::count());
    }

    // Regression 4B: pertanyaan TAMBAHAN demo dihapus pemulihan snapshot
    // (jurnal sesi membedakan demo dari perubahan sah pelaku lain).
    public function test_snapshot_pulih_tambah_pertanyaan_demo_dihapus(): void
    {
        $snap = $this->snapshot();
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => 'pertanyaan tambahan demo',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan tambahan demo')]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseMissing('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'pertanyaan tambahan demo']);
        $this->assertSame(9, ChatbotDataset::count());
    }

    public function test_snapshot_pulih_tambah_intent_dan_hapus_intent_snapshot(): void
    {
        $snap = $this->snapshot();
        // Intent baru sah pengguna LAIN (+ dataset + KB) harus dipertahankan.
        $lain = User::factory()->create(['role' => 'admin']);
        $this->actingAs($lain);
        $baru = ChatbotIntent::create(['nama_intent' => 'intent_baru_sah']);
        ChatbotDataset::create(['id_intent' => $baru->id_intent,
            'teks_pertanyaan' => 'pertanyaan intent baru sah',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan intent baru sah')]);
        ChatbotKnowledgeBase::create(['id_intent' => $baru->id_intent,
            'jawaban' => 'jawaban intent baru', 'sumber_referensi' => 'uji']);
        // Intent snapshot dihapus saat demo oleh pembuat snapshot
        // (cascade dataset+KB ikut hilang).
        $this->actingAs($this->admin);
        ChatbotIntent::where('nama_intent', 'jadwal')->delete();
        $this->assertDatabaseMissing('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'jadwal contoh 1']);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        // Intent snapshot kembali beserta dataset dan KB-nya.
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        $this->assertNotNull($jadwal);
        $this->assertSame(3, ChatbotDataset::where('id_intent', $jadwal->id_intent)->count());
        $this->assertDatabaseHas('chatbot_knowledge_base',
            ['id_intent' => $jadwal->id_intent, 'jawaban' => 'jawaban jadwal']);
        // Perubahan sah lain dipertahankan utuh.
        $this->assertDatabaseHas('chatbot_intent', ['nama_intent' => 'intent_baru_sah']);
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'pertanyaan intent baru sah']);
        $this->assertDatabaseHas('chatbot_knowledge_base',
            ['id_intent' => $baru->id_intent, 'jawaban' => 'jawaban intent baru']);
    }

    public function test_snapshot_pulih_kb_dihapus_dikembalikan(): void
    {
        $snap = $this->snapshot();
        $harga = ChatbotIntent::where('nama_intent', 'harga_produk')->first();
        ChatbotKnowledgeBase::where('id_intent', $harga->id_intent)->delete();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_knowledge_base',
            ['id_intent' => $harga->id_intent, 'jawaban' => 'jawaban harga_produk']);
    }

    public function test_snapshot_pulih_tambah_intent_demo_dan_ubah_label(): void
    {
        $snap = $this->snapshot();
        // Demo: intent baru + dataset + KB, dan ubah label pertanyaan lama.
        $demo = ChatbotIntent::create(['nama_intent' => 'intent_demo']);
        ChatbotDataset::create(['id_intent' => $demo->id_intent,
            'teks_pertanyaan' => 'pertanyaan intent demo',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan intent demo')]);
        ChatbotKnowledgeBase::create(['id_intent' => $demo->id_intent,
            'jawaban' => 'jawaban demo', 'sumber_referensi' => 'demo']);
        $harga = ChatbotIntent::where('nama_intent', 'harga_produk')->first();
        $baris = ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first();
        $baris->update(['id_intent' => $harga->id_intent]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('chatbot_intent', ['nama_intent' => 'intent_demo']);
        $this->assertDatabaseMissing('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'pertanyaan intent demo']);
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        $this->assertSame($jadwal->id_intent, $baris->fresh()->id_intent);
        $this->assertSame(9, ChatbotDataset::count());
    }

    public function test_snapshot_konflik_baris_sama_tidak_ditimpa(): void
    {
        $snap = $this->snapshot();
        $baris = ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first();
        // Demo mengubah teks, lalu pelaku lain mengubah baris yang sama.
        $baris->update(['teks_pertanyaan' => 'ubahan demo',
            'teks_hash' => ChatbotDataset::hashTeks('ubahan demo')]);
        $lain = User::factory()->create(['role' => 'admin']);
        $this->actingAs($lain);
        $baris->fresh()->update(['teks_pertanyaan' => 'ubahan sah pengguna lain',
            'teks_hash' => ChatbotDataset::hashTeks('ubahan sah pengguna lain')]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('warning');
        // Konflik dilaporkan, perubahan sah tidak ditimpa otomatis.
        $this->assertSame('ubahan sah pengguna lain', $baris->fresh()->teks_pertanyaan);
        $this->assertDatabaseHas('chatbot_audit_model', ['peristiwa' => 'pemulihan']);
    }

    public function test_snapshot_pulih_status_perubahan_dan_sidik_cocok(): void
    {
        ChatbotModelStatus::ambil()->update(['perubahan' => 2,
            'hash_model_aktif' => str_repeat('a', 64), 'f1_aktif' => 0.95,
            'sidik_terlatih' => 'v1:sidik-awal']);
        $snap = $this->snapshot();
        ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first()->delete();
        ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 2')->first()
            ->update(['status_validasi' => 'tervalidasi']);
        $this->assertNotSame(2, (int) ChatbotModelStatus::ambil()->perubahan);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $status = ChatbotModelStatus::ambil();
        $this->assertSame(2, (int) $status->perubahan);
        $this->assertSame(str_repeat('a', 64), $status->hash_model_aktif);
        $this->assertEqualsWithDelta(0.95, (float) $status->f1_aktif, 0.0001);
        $this->assertSame($snap->sidik_dataset,
            app(\App\Services\ChatbotPelatihanService::class)->sidikData());
    }

    public function test_snapshot_pulih_konfigurasi_latih(): void
    {
        config(['chatbot.latih_toleransi_f1' => 0.05, 'chatbot.latih_hanya_valid' => true]);
        $snap = $this->snapshot();
        config(['chatbot.latih_toleransi_f1' => 0.02, 'chatbot.latih_hanya_valid' => false]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $status = ChatbotModelStatus::ambil();
        $this->assertEqualsWithDelta(0.05, $status->toleransiF1(), 0.0001);
        $this->assertTrue($status->latihHanyaValid());
    }

    // Intent baru: latih tetap boleh, admin diperingatkan aktivasi F1
    // tidak sebanding sejak awal.
    public function test_latih_kelas_berbeda_boleh_dengan_peringatan(): void
    {
        $baru = ChatbotIntent::create(['nama_intent' => 'intent_baru']);
        for ($n = 1; $n <= 3; $n++) {
            ChatbotDataset::create(['id_intent' => $baru->id_intent,
                'teks_pertanyaan' => "intent baru contoh $n",
                'teks_hash' => ChatbotDataset::hashTeks("intent baru contoh $n")]);
        }
        Http::fake(['*' => Http::response(['run_id' => 'run-kelas-baru', 'status' => 'antre'], 202)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.store'))
            ->assertRedirect()->assertSessionHas('warning');
        $run = ChatbotPelatihan::firstOrFail();
        $this->assertContains('intent_baru', $run->kelas_json);
        $this->assertSame('antre', $run->latih_status);
    }
}
