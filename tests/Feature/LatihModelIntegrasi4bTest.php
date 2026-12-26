<?php
namespace Tests\Feature;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use App\Models\User;
use App\Services\ChatbotPelatihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Perbaikan 4 temuan integrasi pemeriksaan paket 4B:
 * pemilihan kandidat by run_id, kontrak uji + token pengguna, polling
 * progres nyata, kelompok CV berkelompok, baseline F1 presisi penuh.
 */
class LatihModelIntegrasi4bTest extends TestCase
{
    use RefreshDatabase;
    private string $tmp;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-int4b-'.uniqid();
        File::ensureDirectoryExists($this->tmp);
        file_put_contents($this->tmp.'/validasi_threshold.csv',
            "teks_pertanyaan,intent\n\"pertanyaan validasi saja\",harga_produk\n");
        // CSV penelitian mini: kelompok asli harus dipertahankan ekspor.
        file_put_contents($this->tmp.'/dataset_latih.csv',
            "teks_pertanyaan,intent,sumber_modul,status_validasi,kelompok\n"
            ."\"harga durian berapa\",harga_produk,umum,belum,K001\n"
            ."\"berapa harga durian\",harga_produk,umum,belum,K001\n"
            ."\"jadwal panen kapan\",jadwal,umum,belum,K002\n");
        config(['chatbot.dataset_dir' => $this->tmp, 'chatbot.latih_min_per_intent' => 1,
            'chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji']);
        foreach (['harga_produk', 'jadwal', 'out_of_domain'] as $nama) {
            ChatbotIntent::create(['nama_intent' => $nama]);
        }
        $this->admin = User::factory()->create(['role' => 'admin']);
        // Konteks Uji Chatbot: akun pekebun khusus uji dari konfigurasi.
        $akunUji = User::factory()->create(['role' => 'pekebun', 'is_akun_uji_chatbot' => true]);
        config(['chatbot.uji_user_id' => $akunUji->id]);
        ChatbotModelStatus::ambil();
    }
    protected function tearDown(): void { File::deleteDirectory($this->tmp); parent::tearDown(); }

    private function dataset(string $intent, string $teks, ?string $kelompok = null): ChatbotDataset
    {
        return ChatbotDataset::create([
            'id_intent' => ChatbotIntent::where('nama_intent', $intent)->value('id_intent'),
            'teks_pertanyaan' => $teks, 'teks_hash' => ChatbotDataset::hashTeks($teks),
            'kelompok' => $kelompok]);
    }

    public function test_payload_membawa_kelompok_asli_dan_baru_yang_dapat_dijelaskan(): void
    {
        $this->dataset('harga_produk', 'harga durian berapa');       // cocok CSV -> K001
        $this->dataset('harga_produk', 'berapa harga durian');       // cocok CSV -> K001
        $this->dataset('jadwal', 'jadwal panen kapan');              // cocok CSV -> K002
        $this->dataset('jadwal', 'variasi jadwal panen', 'K002');    // admin: kelompok sama
        $baru = $this->dataset('harga_produk', 'pertanyaan yang benar benar baru');
        $this->dataset('out_of_domain', 'topik acak');

        $payload = app(ChatbotPelatihanService::class)->payloadLatih();
        $csv = $payload['dataset_latih_csv'];
        $this->assertStringContainsString('teks_pertanyaan,intent,sumber_modul,status_validasi,kelompok', $csv);
        $this->assertSame(2, substr_count($csv, '"K001"'));
        $this->assertSame(2, substr_count($csv, '"K002"'));
        $this->assertStringContainsString('"baru-'.substr($baru->teks_hash, 0, 16).'"', $csv);
        $this->assertSame(3, $payload['ringkasan']['jumlah_kelompok']);
    }

    public function test_kelompok_csv_penelitian_2407_722(): void
    {
        config(['chatbot.dataset_dir' => base_path('chatbot/ml/data')]);
        $peta = app(ChatbotPelatihanService::class)->kelompokPenelitian();
        $this->assertCount(2407, $peta);
        $this->assertCount(722, array_unique(array_values($peta)));
    }

    public function test_uji_kandidat_by_run_id_meneruskan_token_dan_menolak_hash_beda(): void
    {
        $run = ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'run_id' => 'run-pilih', 'hash_model' => 'hash-pilih',
            'kelas_json' => ['harga_produk', 'jadwal', 'out_of_domain']]);
        Http::fakeSequence()
            ->push(['jawaban' => 'ok', 'intent' => 'jadwal',
                'hash_model' => 'hash-pilih', 'run_id' => 'run-pilih'], 200)
            ->push(['jawaban' => 'ok', 'hash_model' => 'hash-lain'], 200);
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-pilih', 'pertanyaan' => 'jadwal panen?'])
            ->assertRedirect()->assertSessionHas('hasil_uji');
        Http::assertSent(function ($req) {
            $body = json_decode($req->body(), true);
            return ($body['run_id'] ?? '') === 'run-pilih'
                && ($body['hash_harapan'] ?? '') === 'hash-pilih'
                && ! empty($body['token_pengguna'])
                && str_contains($body['token_pengguna'], '|');
        });
        // Token sementara dihapus sesudah uji.
        $this->assertSame(0, DB::table('personal_access_tokens')
            ->where('name', 'chatbot-uji-kandidat')->count());
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'uji', 'run_id' => 'run-pilih']);

        // Hash termuat berbeda -> hasil dibatalkan.
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-pilih', 'pertanyaan' => 'jadwal panen?'])
            ->assertSessionHasErrors('uji');
        // Run tidak dikenal / belum berhasil -> ditolak sebelum HTTP.
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-gaib', 'pertanyaan' => 'halo'])->assertSessionHasErrors('uji');
    }

    public function test_polling_progres_berurutan_sampai_selesai(): void
    {
        $run = ChatbotPelatihan::create(['status' => 'antre', 'latih_status' => 'antre',
            'aktivasi_status' => 'belum', 'run_id' => 'run-poll', 'progres' => 0]);
        Http::fakeSequence()
            ->push(['status' => 'berjalan', 'progres' => 40, 'tahap' => 'CV fold 2/5'], 200)
            ->push(['status' => 'berjalan', 'progres' => 40, 'tahap' => 'CV fold 2/5'], 200)
            ->push(['status' => 'berhasil', 'progres' => 100, 'tahap' => 'selesai',
                'hash_model' => 'hash-poll',
                'validasi_pengembangan' => ['f1_macro' => 0.91]], 200);
        $this->actingAs($this->admin)->get(route('admin.latih-model.status', $run))
            ->assertOk()->assertJson(['latih_status' => 'berjalan', 'progres' => 40,
                'selesai' => false]);
        // Saat berjalan halaman memuat polling fetch + bilah progres.
        $this->actingAs($this->admin)->get(route('admin.latih-model.index'))
            ->assertOk()->assertSee('latih-bar', false)
            // Timeout polling: AbortController per permintaan dan batas
            // keseluruhan diperiksa sebelum guard anti-tumpuk, agar fetch
            // menggantung tidak menahan mekanisme timeout (test perilaku
            // HTTP menggantung ada di tests/js/polling-latih.test.mjs).
            ->assertSee('new AbortController()', false)
            ->assertSee('signal: kontrol.signal', false)
            ->assertDontSee('setTimeout(function () { location.reload(); }, 4000)', false);
        $blade = file_get_contents(resource_path('views/admin/chatbot/latih-model.blade.php'));
        $this->assertLessThan(strpos($blade, 'if (berjalan) return;'),
            strpos($blade, 'var sisa = BATAS'));
        $this->actingAs($this->admin)->get(route('admin.latih-model.status', $run))
            ->assertOk()->assertJson(['latih_status' => 'berhasil', 'progres' => 100,
                'selesai' => true, 'hash_model' => 'hash-poll']);
        $run->refresh();
        $this->assertSame('berhasil', $run->latih_status);
    }

    public function test_baseline_f1_presisi_penuh_dan_tampilan_evaluasi(): void
    {
        $this->assertSame(0.9082704061420369, config('chatbot.dev2_f1_macro'));
        ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'ditolak-gerbang', 'run_id' => 'run-eval',
            'hash_model' => 'hash-eval', 'f1_baru' => 0.85,
            'kelas_json' => ['harga_produk', 'jadwal', 'out_of_domain'],
            'metrik_json' => ['validasi_pengembangan' => ['n' => 309,
                'accuracy' => 0.9126, 'precision_macro' => 0.9027,
                'recall_macro' => 0.9184, 'f1_macro' => 0.9083,
                'confusion_matrix' => ['labels' => ['a', 'b'],
                    'matrix' => [[1, 0], [0, 1]]]]]]);
        $resp = $this->actingAs($this->admin)->get(route('admin.latih-model.index'));
        $resp->assertOk()->assertSee('Validasi pengembangan 309 baris')
            ->assertSee('Confusion matrix')->assertSee('run-eval');
        // Kandidat ditolak: tidak ada tombol aktivasi yang dapat digunakan.
        $resp->assertDontSee('Aktifkan Model');
    }
}
