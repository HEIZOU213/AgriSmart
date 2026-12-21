<?php
namespace Tests\Feature;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotPelatihan;
use App\Models\User;
use App\Services\ChatbotPelatihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
/** Tahap 4: integrasi panel <-> layanan latih Tencent (HTTP di-fake, DB sqlite memori). */
class LatihModelTencentTest extends TestCase
{
    use RefreshDatabase;
    private string $tmp;
    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih4-'.uniqid();
        File::ensureDirectoryExists($this->tmp);
        // Referensi berisi pertanyaan panel (533-style): TIDAK boleh menyisihkan.
        file_put_contents($this->tmp.'/dataset_referensi.csv',
            "teks_pertanyaan,intent\n\"harga_produk contoh 1\",harga_produk\n");
        file_put_contents($this->tmp.'/validasi_threshold.csv',
            "teks_pertanyaan,intent\n\"pertanyaan validasi saja\",harga_produk\n");
        config(['chatbot.dataset_dir' => $this->tmp, 'chatbot.latih_min_per_intent' => 2,
            'chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji',
            'chatbot.latih_aktivasi_tersedia' => true]);
        foreach (['harga_produk', 'jadwal', 'out_of_domain'] as $nama) {
            $i = ChatbotIntent::create(['nama_intent' => $nama]);
            for ($n = 1; $n <= 3; $n++) {
                ChatbotDataset::create(['id_intent' => $i->id_intent,
                    'teks_pertanyaan' => "$nama contoh $n",
                    'teks_hash' => ChatbotDataset::hashTeks("$nama contoh $n")]);
            }
        }
    }
    protected function tearDown(): void { File::deleteDirectory($this->tmp); parent::tearDown(); }

    public function test_referensi_tidak_menyisihkan_dan_sidik_v1(): void
    {
        $r = app(ChatbotPelatihanService::class)->ringkasan();
        $this->assertSame(9, $r['efektif']); $this->assertSame(0, $r['tersisih']);
        $this->assertStringStartsWith('v1:', $r['sidik']);
    }
    public function test_hanya_admin_bisa_latih_uji_aktivasi_pulih(): void
    {
        foreach (['admin_mnj', 'pekebun', 'user'] as $role) {
            $u = User::factory()->create(['role' => $role]);
            $this->actingAs($u)->post(route('admin.latih-model.store'))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.uji'), ['pertanyaan' => 'halo'])->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.pulihkan'), ['sumber' => 'dev2-arsip'])->assertForbidden();
        }
    }
    public function test_latih_mengirim_hmac_dan_status_terpisah(): void
    {
        Http::fake(['*' => Http::response(['run_id' => 'run-uji', 'status' => 'antre'], 202)]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.latih-model.store'))->assertRedirect();
        $run = ChatbotPelatihan::first();
        $this->assertSame('run-uji', $run->run_id);
        $this->assertSame('antre', $run->latih_status);
        $this->assertSame('belum', $run->aktivasi_status);
        $this->assertSame(9, $run->jumlah_efektif);
        Http::assertSent(fn ($req) => $req->hasHeader('X-Latih-Token', 'token-uji')
            && $req->hasHeader('X-Latih-Signature')
            && str_contains($req->body(), 'sidik_dataset'));
    }
    public function test_gerbang_f1_menolak_kandidat_turun(): void
    {
        Http::fake(['*' => Http::response(['hash_model' => 'abc'], 200)]);
        $admin = User::factory()->create(['role' => 'admin']);
        \App\Models\ChatbotModelStatus::ambil()->update(['f1_aktif' => 0.95,
            'kelas_aktif_json' => ['harga_produk', 'jadwal', 'out_of_domain']]);
        $run = ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'run_id' => 'run-x', 'f1_baru' => 0.90,
            'kelas_json' => ['harga_produk', 'jadwal', 'out_of_domain']]);
        $this->actingAs($admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->assertSame('ditolak-gerbang', $run->fresh()->aktivasi_status);
        Http::assertNothingSent();
    }
    public function test_snapshot_dan_pulih_mempertahankan_perubahan_lain(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        \App\Models\ChatbotModelStatus::ambil()->update([
            'hash_model_aktif' => config('chatbot.dev2_hash'), 'sumber_model' => 'dev2-arsip']);
        $this->actingAs($admin)->post(route('admin.latih-model.snapshot'), ['nama' => 'pra-demo'])
            ->assertRedirect();
        $i = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        $lain = User::factory()->create(['role' => 'admin']);
        $this->actingAs($lain);
        ChatbotDataset::create(['id_intent' => $i->id_intent, 'teks_pertanyaan' => 'pertanyaan pengguna lain',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan pengguna lain')]);
        $this->actingAs($admin);
        $snap = \App\Models\ChatbotSnapshotDemo::first();
        $this->actingAs($admin)->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'pertanyaan pengguna lain']);
    }
}
