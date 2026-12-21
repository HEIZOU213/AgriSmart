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
 * Beberapa test sengaja MEMAKU (pin) perilaku saat ini yang berisiko dan
 * diberi komentar PERINGATAN; perilaku itu dilaporkan, bukan diubah di sini.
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
    }
    protected function tearDown(): void { File::deleteDirectory($this->tmp); parent::tearDown(); }

    private function runKandidat(array $extra = []): ChatbotPelatihan
    {
        return ChatbotPelatihan::create(array_merge(['status' => 'selesai',
            'latih_status' => 'berhasil', 'aktivasi_status' => 'belum', 'aktif' => false,
            'run_id' => 'run-kandidat', 'hash_model' => 'hash-kandidat',
            'sidik_data' => 'v1:sidik-kandidat', 'jumlah_efektif' => 9,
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
        Http::fake(['*' => Http::response(['intent' => 'jadwal', 'hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'), ['pertanyaan' => 'jadwal panen?'])
            ->assertRedirect()->assertSessionHas('hasil_uji');
        $this->assertDatabaseHas('chatbot_audit_model', ['peristiwa' => 'uji']);
        Http::fake(fn () => throw new ConnectionException('koneksi putus'));
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'), ['pertanyaan' => 'jadwal panen?'])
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

    // PERINGATAN (pin perilaku saat ini): tanpa metrik pembanding gerbang
    // dilewati sepenuhnya — kandidat F1 rendah pun bisa diaktifkan.
    public function test_aktivasi_tanpa_metrik_pembanding_saat_ini_tetap_jalan(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => null]);
        $run = $this->runKandidat(['f1_baru' => 0.50]);
        Http::fake(['*' => Http::response(['hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHas('success');
        $this->assertSame('diaktifkan', $run->fresh()->aktivasi_status);
    }

    // PERINGATAN (pin): kandidat tanpa F1 (mis. validasi kosong) juga
    // melewati gerbang walau model aktif punya F1 pembanding.
    public function test_aktivasi_kandidat_tanpa_f1_saat_ini_tetap_jalan(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95]);
        $run = $this->runKandidat(['f1_baru' => null]);
        Http::fake(['*' => Http::response(['hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHas('success');
        $this->assertSame('diaktifkan', $run->fresh()->aktivasi_status);
        $this->assertNull(ChatbotModelStatus::ambil()->f1_aktif);
    }

    // PERINGATAN (pin): panel tidak membandingkan himpunan kelas kandidat
    // vs model aktif; label metrik berbeda tidak menghentikan aktivasi.
    public function test_aktivasi_kelas_berbeda_saat_ini_tidak_diperiksa_panel(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95]);
        // metrik_json tanpa cast array di model: simpan sebagai string JSON.
        $run = $this->runKandidat(['metrik_json' => json_encode(['validasi_pengembangan' => [
            'f1_macro' => 0.94,
            'confusion_matrix' => ['labels' => ['harga_produk', 'jadwal']], // tanpa out_of_domain
        ]])]);
        Http::fake(['*' => Http::response(['hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHas('success');
        $this->assertSame('diaktifkan', $run->fresh()->aktivasi_status);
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

    // PERINGATAN (pin): putus komunikasi saat aktivasi dicatat panel sebagai
    // 'gagal-rollback' padahal hasil di server tidak diketahui panel.
    public function test_aktivasi_komunikasi_gagal_dicatat_gagal_rollback(): void
    {
        ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95, 'hash_model_aktif' => 'hash-lama']);
        $run = $this->runKandidat();
        Http::fake(fn () => throw new ConnectionException('koneksi putus'));
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('gagal-rollback', $run->fresh()->aktivasi_status);
        $this->assertFalse((bool) $run->fresh()->aktif);
        $this->assertSame('hash-lama', ChatbotModelStatus::ambil()->hash_model_aktif);
        $this->assertSame(0, ChatbotModelVersi::count());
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
        ChatbotModelStatus::ambil()->update(['hash_model_aktif' => 'hash-aktif']);
        $snap = $this->snapshot();
        $this->assertStringStartsWith('v1:', $snap->sidik_dataset);
        $this->assertSame('hash-aktif', $snap->hash_model_aktif);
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

    // PERINGATAN (pin): ubah teks pertanyaan saat demo tidak ter-undo penuh —
    // teks asli dikembalikan, tetapi teks ubahan dipertahankan sebagai baris
    // baru (deteksi snapshot hanya via teks_hash).
    public function test_snapshot_pulih_ubah_teks_pertanyaan(): void
    {
        $snap = $this->snapshot();
        $baris = ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first();
        $baris->update(['teks_pertanyaan' => 'jadwal contoh satu diubah demo',
            'teks_hash' => ChatbotDataset::hashTeks('jadwal contoh satu diubah demo')]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'jadwal contoh 1']);
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'jadwal contoh satu diubah demo']);
        $this->assertSame(10, ChatbotDataset::count());
    }

    // PERINGATAN (pin): pertanyaan TAMBAHAN saat demo tidak dihapus oleh
    // pemulihan snapshot (semua baris non-snapshot dipertahankan, demo
    // maupun pengguna lain tidak bisa dibedakan).
    public function test_snapshot_pulih_tambah_pertanyaan_demo_dipertahankan(): void
    {
        $snap = $this->snapshot();
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => 'pertanyaan tambahan demo',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan tambahan demo')]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'pertanyaan tambahan demo']);
        $this->assertSame(10, ChatbotDataset::count());
    }

    public function test_snapshot_pulih_tambah_intent_dan_hapus_intent_snapshot(): void
    {
        $snap = $this->snapshot();
        // Intent baru sah pengguna lain (+ dataset + KB) harus dipertahankan.
        $baru = ChatbotIntent::create(['nama_intent' => 'intent_baru_sah']);
        ChatbotDataset::create(['id_intent' => $baru->id_intent,
            'teks_pertanyaan' => 'pertanyaan intent baru sah',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan intent baru sah')]);
        ChatbotKnowledgeBase::create(['id_intent' => $baru->id_intent,
            'jawaban' => 'jawaban intent baru', 'sumber_referensi' => 'uji']);
        // Intent snapshot dihapus saat demo (cascade dataset+KB ikut hilang).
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
}
