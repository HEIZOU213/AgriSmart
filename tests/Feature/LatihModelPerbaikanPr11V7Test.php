<?php

namespace Tests\Feature;

use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotModelVersi;
use App\Models\ChatbotSnapshotDemo;
use App\Models\User;
use App\Services\ChatbotPelatihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Perbaikan PR #11 v7 (temuan ChatGPT atas v6):
 * 1) kbDestroy massal melewati observer jurnal sesi demo;
 * 2) dua pemulihan snapshot bersamaan hash beda dapat mengirim dua
 *    mutasi eksternal sebelum service mengunci snapshot;
 * 3) penanda perubahan catatPulihan jalur pemulihan langsung.
 * Dummy terisolasi; konkurensi dua proses dibuktikan harness MariaDB.
 */
class LatihModelPerbaikanPr11V7Test extends TestCase
{
    use RefreshDatabase;

    private string $tmp;
    private User $adminA;
    private User $adminB;
    private string $hashA;
    private string $hashB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-pr11v7-'.uniqid();
        File::ensureDirectoryExists($this->tmp);
        file_put_contents($this->tmp.'/dataset_referensi.csv',
            "teks_pertanyaan,intent\n\"harga_produk contoh 1\",harga_produk\n");
        file_put_contents($this->tmp.'/validasi_threshold.csv',
            "teks_pertanyaan,intent\n\"pertanyaan validasi saja\",harga_produk\n");
        config(['chatbot.dataset_dir' => $this->tmp, 'chatbot.latih_min_per_intent' => 2,
            'chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji',
            'chatbot.latih_toleransi_f1' => 0.02,
            'chatbot.latih_aktivasi_tersedia' => false]);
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
        $this->adminA = User::factory()->create(['role' => 'admin']);
        $this->adminB = User::factory()->create(['role' => 'admin']);
        $this->hashA = str_repeat('a', 64);
        $this->hashB = str_repeat('b', 64);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function sidikPanel(): string
    {
        return app(ChatbotPelatihanService::class)->ringkasan()['sidik'];
    }

    private function statusHash(string $hash, int $perubahan = 0, ?string $sidik = null): void
    {
        $status = ChatbotModelStatus::ambil();
        $status->forceFill([
            'hash_model_aktif' => $hash, 'sumber_model' => 'uji',
            'f1_aktif' => 0.9083, 'kelas_aktif_json' => config('chatbot.dev2_kelas'),
            'sidik_terlatih' => $sidik ?? $this->sidikPanel(), 'perubahan' => $perubahan,
        ])->save();
        ChatbotModelVersi::query()->update(['aktif' => false]);
        ChatbotModelVersi::create(['hash_model' => $hash, 'sumber' => 'uji',
            'aktif' => true, 'sidik_dataset' => $sidik ?? $this->sidikPanel(),
            'f1_macro' => 0.9083]);
    }

    private function buatSnapshotOleh(User $admin): ChatbotSnapshotDemo
    {
        $this->actingAs($admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();

        return ChatbotSnapshotDemo::latest('id')->firstOrFail();
    }

    public function test_kb_hapus_admin_lain_via_route_terjurnal_dan_dipertahankan_saat_pulih(): void
    {
        $this->statusHash($this->hashA);
        $snap = $this->buatSnapshotOleh($this->adminA);
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->firstOrFail();
        $kb = ChatbotKnowledgeBase::where('id_intent', $jadwal->id_intent)->firstOrFail();

        // Admin B menghapus KB lewat route panel sebenarnya.
        $this->actingAs($this->adminB)
            ->delete(route('admin.chatbot.kb.destroy', $jadwal->id_intent))
            ->assertRedirect();
        $this->assertDatabaseMissing('chatbot_knowledge_base', ['id_kb' => $kb->id_kb]);
        // Jurnal sesi demo wajib mencatat penghapusan sah pelaku B.
        $this->assertDatabaseHas('chatbot_perubahan_demo', [
            'snapshot_id' => $snap->id, 'tabel' => 'kb', 'baris_id' => $kb->id_kb,
            'aksi' => 'hapus', 'pelaku' => $this->adminB->id]);

        // Admin A memulihkan: penghapusan sah B dipertahankan + konflik.
        $resp = $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap));
        $resp->assertRedirect()
            ->assertSessionHas('warning', fn ($m) => str_contains($m, 'KB intent jadwal dihapus pelaku lain'));
        $this->assertDatabaseMissing('chatbot_knowledge_base', ['id_kb' => $kb->id_kb]);
    }

    public function test_kb_hapus_pembuat_snapshot_via_route_dipulihkan_demo(): void
    {
        $this->statusHash($this->hashA);
        $snap = $this->buatSnapshotOleh($this->adminA);
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->firstOrFail();
        $kb = ChatbotKnowledgeBase::where('id_intent', $jadwal->id_intent)->firstOrFail();

        $this->actingAs($this->adminA)
            ->delete(route('admin.chatbot.kb.destroy', $jadwal->id_intent))
            ->assertRedirect();
        $this->assertDatabaseHas('chatbot_perubahan_demo', [
            'snapshot_id' => $snap->id, 'tabel' => 'kb', 'baris_id' => $kb->id_kb,
            'aksi' => 'hapus', 'pelaku' => $this->adminA->id]);

        $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('chatbot_knowledge_base', [
            'id_kb' => $kb->id_kb, 'jawaban' => 'jawaban jadwal']);
    }

    public function test_intent_dengan_dataset_dan_kb_tidak_dihapus_turunannya_utuh(): void
    {
        $this->statusHash($this->hashA);
        $snap = $this->buatSnapshotOleh($this->adminA);
        // Turunan dibuat admin B (perubahan sah, bukan demo pembuat snapshot).
        $this->actingAs($this->adminB);
        $intent = ChatbotIntent::create(['nama_intent' => 'intent_uji_v7']);
        ChatbotKnowledgeBase::create(['id_intent' => $intent->id_intent,
            'jawaban' => 'jawaban intent uji', 'sumber_referensi' => 'uji']);
        ChatbotDataset::create(['id_intent' => $intent->id_intent,
            'teks_pertanyaan' => 'pertanyaan intent uji',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan intent uji')]);

        // Admin B mencoba menghapus intent berelasi lewat route panel.
        $this->actingAs($this->adminB)
            ->delete(route('admin.chatbot.intent.destroy', $intent->id_intent))
            ->assertRedirect()->assertSessionHasErrors('intent');
        // Intent + turunan dataset/KB tidak hilang.
        $this->assertDatabaseHas('chatbot_intent', ['id_intent' => $intent->id_intent]);
        $this->assertDatabaseHas('chatbot_knowledge_base', ['id_intent' => $intent->id_intent]);
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan', ['id_intent' => $intent->id_intent]);

        // Pemulihan snapshot tidak menghilangkan turunan sah tersebut.
        $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_intent', ['id_intent' => $intent->id_intent]);
        $this->assertDatabaseHas('chatbot_knowledge_base', ['id_intent' => $intent->id_intent]);
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan', ['id_intent' => $intent->id_intent]);
    }

    public function test_pulih_snapshot_saat_reservasi_diheld_tidak_mengirim_mutasi_eksternal(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true,
            'chatbot.dev2_hash' => $this->hashA]);
        $this->statusHash($this->hashA);
        $snap = $this->buatSnapshotOleh($this->adminA);
        // Model aktif berubah sesudah snapshot: pemulihan butuh eksternal.
        DB::table('chatbot_model_status')->where('id', 1)
            ->update(['hash_model_aktif' => $this->hashB]);
        Http::fake(['*' => Http::response(['hash_model' => $this->hashA], 200)]);

        // Permintaan pertama (proses lain) memegang reservasi snapshot.
        $kunci = Cache::lock('chatbot-snapshot-pulihkan-'.$snap->id, 60);
        $this->assertTrue($kunci->acquire());
        try {
            $resp = $this->actingAs($this->adminB)
                ->post(route('admin.latih-model.snapshot-pulihkan', $snap));
            $resp->assertRedirect()->assertSessionHasErrors('snapshot');
            Http::assertNothingSent();
            $this->assertNull(ChatbotSnapshotDemo::find($snap->id)->dipulihkan_at);
            $this->assertSame(0, DB::table('chatbot_audit_model')
                ->where('peristiwa', 'pemulihan')->count());
        } finally {
            $kunci->release();
        }
    }

    public function test_kunci_idempotensi_eksternal_deterministik_antar_percobaan(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true,
            'chatbot.dev2_hash' => $this->hashA]);
        $this->statusHash($this->hashA);
        $snap = $this->buatSnapshotOleh($this->adminA);
        DB::table('chatbot_model_status')->where('id', 1)
            ->update(['hash_model_aktif' => $this->hashB]);

        $kunciTerkirim = [];
        Http::fake(function ($request) use (&$kunciTerkirim) {
            if (str_contains($request->url(), '/pulihkan')) {
                $kunciTerkirim[] = $request['idempotency_key'] ?? null;
                // Percobaan pertama gagal belum terverifikasi, kedua sukses.
                return count($kunciTerkirim) === 1
                    ? Http::response(['error' => 'sementara'], 500)
                    : Http::response(['hash_model' => $this->hashA], 200);
            }

            return Http::response(['hash_model_aktif' => $this->hashB], 200);
        });

        $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertNull(ChatbotSnapshotDemo::find($snap->id)->dipulihkan_at);
        $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertCount(2, $kunciTerkirim);
        $this->assertNotEmpty($kunciTerkirim[0]);
        // Kunci sama: ledger layanan latih tidak memasang model dua kali
        // untuk operasi snapshot yang sama (timeout/retry aman).
        $this->assertSame($kunciTerkirim[0], $kunciTerkirim[1]);
        $this->assertStringStartsWith('snapshot-'.$snap->id.'-', $kunciTerkirim[0]);
        $this->assertSame(1, DB::table('chatbot_audit_model')
            ->where('peristiwa', 'pemulihan')->count());
    }

    public function test_catat_pulihan_langsung_penanda_sesuai_sidik_aktual(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        // Sidik dataset panel cocok dengan sidik sumber Dev2 dummy:
        // penanda lama 5 wajib menjadi 0 sesudah pemulihan langsung.
        config(['chatbot.dev2_sidik_dataset' => $this->sidikPanel()]);
        $this->statusHash($this->hashB, perubahan: 5, sidik: 'v1:'.str_repeat('0', 64));
        Http::fake(['*' => Http::response(
            ['hash_model' => config('chatbot.dev2_hash')], 200)]);
        $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.pulihkan'), ['sumber' => 'dev2-arsip'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, (int) DB::table('chatbot_model_status')
            ->where('id', 1)->value('perubahan'));

        // Sidik sumber berbeda dari dataset aktual: penanda tidak boleh 0.
        config(['chatbot.dev2_sidik_dataset' => 'v1:'.str_repeat('1', 64)]);
        DB::table('chatbot_model_status')->where('id', 1)->update([
            'hash_model_aktif' => $this->hashB, 'perubahan' => 0]);
        $this->actingAs($this->adminA)
            ->post(route('admin.latih-model.pulihkan'), ['sumber' => 'dev2-arsip'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertGreaterThan(0, (int) DB::table('chatbot_model_status')
            ->where('id', 1)->value('perubahan'));
    }
}
