<?php

namespace Tests\Feature;

use App\Jobs\LatihModelChatbot;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use App\Models\User;
use App\Services\ChatbotPelatihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Menu "Latih Model": penanda perubahan, tombol latih (antrean), gerbang mutu, dan aktivasi model. */
class LatihModelChatbotTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-'.uniqid();
        File::ensureDirectoryExists($this->tmp.'/data');
        File::ensureDirectoryExists($this->tmp.'/model');
        // data tetap (validasi/uji) berisi satu pertanyaan yang nanti juga "ditambah admin"
        file_put_contents($this->tmp.'/data/validasi_threshold.csv', "teks_pertanyaan,intent,sumber_modul,status_validasi\nHarga bibit musang king?,harga_produk,marketplace,belum\n");
        file_put_contents($this->tmp.'/data/uji_akhir.csv', "teks_pertanyaan,intent,sumber_modul,status_validasi\ncek jadwal,jadwal,manajemen_kebun,belum\n");
        file_put_contents($this->tmp.'/model/chatbot_model.joblib', 'lama');
        config([
            'chatbot.dataset_dir' => $this->tmp.'/data', 'chatbot.kerja_dir' => $this->tmp.'/kerja',
            'chatbot.model_dir' => $this->tmp.'/model', 'chatbot.latih_min_per_intent' => 2,
            'chatbot.latih_baseline_csv' => $this->tmp.'/tidak-ada.csv', 'chatbot.latih_tunggu_muat' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function isiData(int $per = 3): void
    {
        foreach (['harga_produk', 'jadwal', 'out_of_domain'] as $nama) {
            $i = ChatbotIntent::firstOrCreate(['nama_intent' => $nama]);
            for ($n = 1; $n <= $per; $n++) {
                ChatbotDataset::create(['id_intent' => $i->id_intent, 'teks_pertanyaan' => "$nama contoh $n", 'teks_hash' => ChatbotDataset::hashTeks("$nama contoh $n"),
                    'sumber_modul' => $nama === 'out_of_domain' ? 'luar_domain' : 'umum', 'status_validasi' => 'belum']);
            }
        }
    }

    /** Pura-pura `train.py`: menulis ringkasan uji dan berkas model ke --out-dir. */
    private function fakeTrain(float $f1): void
    {
        Process::fake(function ($proses) use ($f1) {
            $cmd = $proses->command;
            $out = $cmd[array_search('--out-dir', $cmd) + 1];
            File::ensureDirectoryExists($out.'/results');
            File::ensureDirectoryExists($out.'/models');
            file_put_contents($out.'/results/uji_ringkasan.csv', "data,skenario,accuracy,precision_macro,recall_macro,f1_macro\nuji_v1,B. End-to-end 11 kelas (varian V3),0.9,0.9,0.9,0.5\nuji_v3,B. End-to-end 11 kelas (varian V3),0.9,0.9,0.9,{$f1}\n");
            foreach (['chatbot_model.joblib' => 'baru', 'threshold.json' => '{}', 'metadata.json' => '{}'] as $n => $isi) {
                file_put_contents($out.'/models/'.$n, $isi);
            }

            return Process::result('Selesai.');
        });
        Http::fake(['*' => Http::response(['status' => 'ok', 'model' => substr(hash('sha256', 'baru'), 0, 16)])]);
    }

    private function jalankan(): ChatbotPelatihan
    {
        $run = ChatbotPelatihan::create(['status' => 'antre', 'perubahan_saat_mulai' => ChatbotModelStatus::ambil()->perubahan]);
        (new LatihModelChatbot($run->id))->handle(app(ChatbotPelatihanService::class));

        return $run->fresh();
    }

    // ------------------------------------------------------------ penanda perubahan

    public function test_perubahan_dataset_dan_intent_menaikkan_penanda_tapi_knowledge_base_tidak(): void
    {
        $this->assertSame(0, ChatbotModelStatus::jumlahBelumDilatih());
        $i = ChatbotIntent::create(['nama_intent' => 'jadwal']);                       // +1
        $d = ChatbotDataset::create(['id_intent' => $i->id_intent, 'teks_pertanyaan' => 'a b', 'teks_hash' => ChatbotDataset::hashTeks('a b'), 'sumber_modul' => 'umum', 'status_validasi' => 'belum']);  // +1
        $d->update(['teks_pertanyaan' => 'a b c']);                                    // +1
        $this->assertSame(3, ChatbotModelStatus::jumlahBelumDilatih());

        ChatbotKnowledgeBase::create(['id_intent' => $i->id_intent, 'jawaban' => 'x', 'sumber_referensi' => 'y']);
        $this->assertSame(3, ChatbotModelStatus::jumlahBelumDilatih());

        $d->delete();                                                                   // +1
        $this->assertSame(4, ChatbotModelStatus::jumlahBelumDilatih());
    }

    public function test_menu_latih_model_paling_akhir_dan_ada_tanda_saat_data_berubah(): void
    {
        $this->withoutVite();
        $this->isiData();
        $res = $this->actingAs($this->admin())->get('/admin/chatbot');
        $res->assertOk();
        $html = $res->getContent();
        $this->assertGreaterThan(strpos($html, 'Inbox Pesan'), strpos($html, 'Latih Model'), 'Latih Model harus setelah menu lain');
        $this->assertStringContainsString('belum dilatih ke model', $html);            // tooltip badge
    }

    public function test_halaman_jujur_bila_metadata_model_aktif_tidak_tersedia(): void
    {
        $this->withoutVite();
        // Tanpa metadata model aktif tercatat, kesesuaian dataset tidak
        // boleh diklaim terbaru hanya dari penanda perubahan nol.
        $this->actingAs($this->admin())->get('/admin/latih-model')->assertOk()
            ->assertSee('Kesesuaian data dengan model aktif belum dapat diverifikasi.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.')
            ->assertSee('Total Pertanyaan')->assertSee('Kategori Pertanyaan')
            ->assertSee('Perubahan Data')->assertSee('Model yang Digunakan')
            ->assertSee('Kelola Pertanyaan')->assertSee('Pengaturan Lanjutan');
    }

    // ------------------------------------------------------------ tombol latih

    public function test_tombol_latih_hanya_mengantrekan_job_dan_menolak_ganda(): void
    {
        // Tahap 4: tombol memanggil layanan latih Tencent (HTTP di-fake), bukan cron antrean.
        $this->isiData();
        config(['chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji']);
        Http::fake(['*' => Http::response(['run_id' => 'run-uji', 'status' => 'antre'], 202)]);
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/latih-model')->assertRedirect('/admin/latih-model');
        $this->assertSame('antre', ChatbotPelatihan::first()->status);
        $this->assertSame('run-uji', ChatbotPelatihan::first()->run_id);

        $this->actingAs($admin)->from('/admin/latih-model')->post('/admin/latih-model')->assertSessionHasErrors('latih');
        $this->assertSame(1, ChatbotPelatihan::count());
    }

    public function test_hanya_admin_yang_boleh_melatih(): void
    {
        Queue::fake();
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->post('/admin/latih-model')->assertForbidden();
        $this->get('/admin/latih-model')->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_pelatihan_macet_dianggap_gagal_dan_tidak_memblokir(): void
    {
        $r = ChatbotPelatihan::create(['status' => 'antre']);
        $r->forceFill(['created_at' => now()->subMinutes(45)])->save();
        $this->isiData();
        config(['chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji']);
        Http::fake(['*' => Http::response(['run_id' => 'run-baru', 'status' => 'antre'], 202)]);
        // tandaiKedaluwarsa dipanggil halaman panel; run macet tidak memblokir latih baru.
        ChatbotPelatihanService::tandaiKedaluwarsa();
        $this->actingAs($this->admin())->post('/admin/latih-model')->assertRedirect();
        $this->assertSame('gagal', $r->fresh()->status);
        $this->assertSame(2, ChatbotPelatihan::count());
    }

    // ------------------------------------------------------------ job & gerbang mutu

    public function test_pelatihan_berhasil(): void
    {
        $this->isiData();
        $sebelum = ChatbotModelStatus::jumlahBelumDilatih();
        $this->assertGreaterThan(0, $sebelum);
        $this->fakeTrain(0.95);

        $run = $this->jalankan();

        $this->assertSame('selesai', $run->status, $run->pesan);
        $this->assertTrue($run->aktif);
        $this->assertEqualsWithDelta(0.95, (float) $run->f1_baru, 0.00001);
        $this->assertSame('baru', file_get_contents($this->tmp.'/model/chatbot_model.joblib'));
        $this->assertCount(1, glob($this->tmp.'/kerja/riwayat-model/*/chatbot_model.joblib'));      // model lama dicadangkan
        $this->assertSame('lama', file_get_contents(glob($this->tmp.'/kerja/riwayat-model/*/chatbot_model.joblib')[0]));
        $this->assertSame(0, ChatbotModelStatus::jumlahBelumDilatih());
        $this->assertStringContainsString('sudah memuat', $run->pesan);
    }

    public function test_perubahan_saat_pelatihan_berjalan_tidak_hilang(): void
    {
        $this->isiData();
        $this->fakeTrain(0.95);
        $run = ChatbotPelatihan::create(['status' => 'antre', 'perubahan_saat_mulai' => ChatbotModelStatus::ambil()->perubahan]);
        $i = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $i->id_intent, 'teks_pertanyaan' => 'tambahan baru', 'teks_hash' => ChatbotDataset::hashTeks('tambahan baru'), 'sumber_modul' => 'umum', 'status_validasi' => 'belum']);
        (new LatihModelChatbot($run->id))->handle(app(ChatbotPelatihanService::class));

        $this->assertSame(1, ChatbotModelStatus::jumlahBelumDilatih());               // yang masuk saat pelatihan masih menunggu
    }

    public function test_model_ditolak_bila_f1_turun_melebihi_toleransi(): void
    {
        $this->isiData();
        ChatbotPelatihan::create(['status' => 'selesai', 'aktif' => true, 'f1_baru' => 0.97]);
        $this->fakeTrain(0.90);

        $run = $this->jalankan();

        $this->assertSame('ditolak', $run->status);
        $this->assertFalse($run->aktif);
        $this->assertStringContainsString('TIDAK diaktifkan', $run->pesan);
        $this->assertSame('lama', file_get_contents($this->tmp.'/model/chatbot_model.joblib'));        // model aktif tidak berubah
        $this->assertGreaterThan(0, ChatbotModelStatus::jumlahBelumDilatih());                          // penanda tetap menyala
    }

    public function test_penurunan_kecil_dalam_toleransi_tetap_diaktifkan(): void
    {
        $this->isiData();
        ChatbotPelatihan::create(['status' => 'selesai', 'aktif' => true, 'f1_baru' => 0.96]);
        $this->fakeTrain(0.95);

        $this->assertSame('selesai', $this->jalankan()->status);
    }

    public function test_pertanyaan_yang_sama_dengan_data_uji_dilewati_bukan_gagal(): void
    {
        $this->isiData();
        $i = ChatbotIntent::where('nama_intent', 'harga_produk')->first();
        ChatbotDataset::create(['id_intent' => $i->id_intent, 'teks_pertanyaan' => 'harga bibit musang king', 'teks_hash' => ChatbotDataset::hashTeks('harga bibit musang king'), 'sumber_modul' => 'umum', 'status_validasi' => 'belum']);
        $this->fakeTrain(0.95);

        $run = $this->jalankan();

        $this->assertSame('selesai', $run->status, $run->pesan);
        $this->assertSame(1, $run->jumlah_dilewati);
        $this->assertSame(6, $run->jumlah_latih);                                       // 2 intent x 3, tanpa baris yang bentrok
        $csv = file_get_contents($this->tmp.'/kerja/'.$run->id.'/data/dataset_latih.csv');
        $this->assertStringNotContainsString('musang king', $csv);
    }

    public function test_intent_dengan_pertanyaan_terlalu_sedikit_ditolak_dengan_pesan_jelas(): void
    {
        config(['chatbot.latih_min_per_intent' => 5]);
        $this->isiData(3);
        $this->fakeTrain(0.95);

        $run = $this->jalankan();

        $this->assertSame('ditolak', $run->status);
        $this->assertStringContainsString('kurang dari 5 pertanyaan', $run->pesan);
        Process::assertNothingRan();
    }

    public function test_kegagalan_train_py_dicatat_dengan_pesan_terakhir(): void
    {
        $this->isiData();
        Process::fake(fn () => Process::result('', 'Pertanyaan yang sama muncul di latih dan uji_v1', 1));

        $run = $this->jalankan();

        $this->assertSame('gagal', $run->status);
        $this->assertStringContainsString('Pertanyaan yang sama muncul', $run->pesan);
        $this->assertSame('lama', file_get_contents($this->tmp.'/model/chatbot_model.joblib'));
    }

    public function test_layanan_flask_mati_tidak_membatalkan_aktivasi(): void
    {
        $this->isiData();
        $this->fakeTrain(0.95);
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('mati'));

        $run = $this->jalankan();

        $this->assertSame('selesai', $run->status);
        $this->assertStringContainsString('tidak terjangkau', $run->pesan);
        $this->assertSame('baru', file_get_contents($this->tmp.'/model/chatbot_model.joblib'));
    }
}
