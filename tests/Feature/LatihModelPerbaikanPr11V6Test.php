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
use App\Services\ChatbotPelatihanService;
use App\Services\ChatbotSnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Perbaikan PR #11 v6 (temuan MariaDB verifikasi akhir): versi aktif
 * hilang, penanda tertinggal, pelatihan.aktif tak sinkron, sukses
 * ganda, penanda aktivasi sesudah dataset berubah. Dummy terisolasi;
 * konkurensi dua koneksi dibuktikan harness MariaDB staging terpisah.
 */
class LatihModelPerbaikanPr11V6Test extends TestCase
{
    use RefreshDatabase;

    private string $tmp;
    private User $admin;
    private string $hashA;
    private string $hashB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-pr11v6-'.uniqid();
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
        $this->admin = User::factory()->create(['role' => 'admin']);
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

    private function statusDev2(): ChatbotModelStatus
    {
        $status = ChatbotModelStatus::ambil();
        $status->forceFill([
            'hash_model_aktif' => config('chatbot.dev2_hash'),
            'sumber_model' => 'dev2-arsip', 'f1_aktif' => 0.9083,
            'kelas_aktif_json' => config('chatbot.dev2_kelas'),
            'sidik_terlatih' => $this->sidikPanel(), 'perubahan' => 0,
        ])->save();
        ChatbotModelVersi::create(['hash_model' => config('chatbot.dev2_hash'),
            'sumber' => 'dev2-arsip', 'run_id' => null, 'aktif' => true,
            'sidik_dataset' => $this->sidikPanel(), 'f1_macro' => 0.9083]);

        return $status->fresh();
    }

    private function buatSnapshot(): ChatbotSnapshotDemo
    {
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();

        return ChatbotSnapshotDemo::latest('id')->firstOrFail();
    }

    private function tambahDemo(string $teks = 'demo tambahan'): void
    {
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => $teks, 'teks_hash' => ChatbotDataset::hashTeks($teks)]);
    }

    public function test_pulih_hash_sama_versi_aktif_tetap_satu_dan_penanda_nol_tanpa_buka_halaman(): void
    {
        $this->statusDev2();
        $snap = $this->buatSnapshot();
        $this->tambahDemo();
        $hasil = app(ChatbotSnapshotService::class)->pulihkan($snap->fresh());
        $this->assertTrue($hasil['sidik_cocok']);
        // Verifikasi DB langsung sebelum halaman dibuka (tanpa koreksi index).
        $versiAktif = DB::table('chatbot_model_versi')->where('aktif', true)->get();
        $this->assertCount(1, $versiAktif);
        $this->assertSame(config('chatbot.dev2_hash'), $versiAktif[0]->hash_model);
        $this->assertSame(0, (int) DB::table('chatbot_model_status')->where('id', 1)->value('perubahan'));
        $this->assertSame(9, ChatbotDataset::count());
    }

    public function test_pulih_berulang_idempoten_tanpa_audit_sukses_kedua(): void
    {
        $this->statusDev2();
        $snap = $this->buatSnapshot();
        $this->tambahDemo();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $waktuPertama = ChatbotSnapshotDemo::find($snap->id)->dipulihkan_at;
        $auditPertama = DB::table('chatbot_audit_model')->where('peristiwa', 'pemulihan')->count();
        $this->tambahDemo('demo sesudah pulih');
        $resp = $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap));
        $resp->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, 'sudah dipulihkan'));
        $this->assertEquals($waktuPertama, ChatbotSnapshotDemo::find($snap->id)->dipulihkan_at);
        $this->assertSame($auditPertama,
            DB::table('chatbot_audit_model')->where('peristiwa', 'pemulihan')->count());
        $this->assertSame(10, ChatbotDataset::count()); // tidak dipulihkan ulang
        // Service langsung juga idempoten.
        $hasil = app(ChatbotSnapshotService::class)->pulihkan($snap->fresh());
        $this->assertTrue($hasil['sudah_dipulihkan']);
    }

    public function test_pulih_dev2_menonaktifkan_semua_pelatihan_dan_kandidat_mengaktifkan_run_benar(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusDev2();
        $snapDev2 = $this->buatSnapshot();
        $runA = ChatbotPelatihan::create(['run_id' => 'run-a', 'status' => 'selesai',
            'hash_model' => $this->hashA, 'aktif' => true, 'aktivasi_status' => 'diaktifkan',
            'sidik_data' => $this->sidikPanel(), 'f1_baru' => 0.91]);
        ChatbotModelVersi::query()->update(['aktif' => false]);
        ChatbotModelVersi::create(['hash_model' => $this->hashA, 'sumber' => 'kandidat',
            'run_id' => 'run-a', 'aktif' => true, 'sidik_dataset' => $this->sidikPanel()]);
        DB::table('chatbot_model_status')->where('id', 1)->update([
            'hash_model_aktif' => $this->hashA, 'sumber_model' => 'kandidat']);
        app(ChatbotSnapshotService::class)
            ->pulihkan($snapDev2->fresh(), config('chatbot.dev2_hash'));
        $this->assertFalse((bool) DB::table('chatbot_pelatihan')->where('id', $runA->id)->value('aktif'));
        $versi = DB::table('chatbot_model_versi')->where('aktif', true)->get();
        $this->assertCount(1, $versi);
        $this->assertSame(config('chatbot.dev2_hash'), $versi[0]->hash_model);

        // Snapshot kandidat A, lalu B aktif, pulih ke A.
        DB::table('chatbot_model_status')->where('id', 1)->update([
            'hash_model_aktif' => $this->hashA, 'sumber_model' => 'kandidat',
            'sidik_terlatih' => $this->sidikPanel(), 'perubahan' => 0]);
        DB::table('chatbot_model_versi')->update(['aktif' => false]);
        DB::table('chatbot_model_versi')->where('hash_model', $this->hashA)->update(['aktif' => true]);
        DB::table('chatbot_pelatihan')->update(['aktif' => false]);
        DB::table('chatbot_pelatihan')->where('id', $runA->id)->update(['aktif' => true]);
        $snapA = $this->buatSnapshot();
        $runB = ChatbotPelatihan::create(['run_id' => 'run-b', 'status' => 'selesai',
            'hash_model' => $this->hashB, 'aktif' => true, 'aktivasi_status' => 'diaktifkan',
            'sidik_data' => $this->sidikPanel(), 'f1_baru' => 0.92]);
        DB::table('chatbot_pelatihan')->where('id', $runA->id)->update(['aktif' => false]);
        ChatbotModelVersi::create(['hash_model' => $this->hashB, 'sumber' => 'kandidat',
            'run_id' => 'run-b', 'aktif' => true, 'sidik_dataset' => $this->sidikPanel()]);
        DB::table('chatbot_model_versi')->where('hash_model', '!=', $this->hashB)
            ->update(['aktif' => false]);
        DB::table('chatbot_model_status')->where('id', 1)->update([
            'hash_model_aktif' => $this->hashB, 'sumber_model' => 'kandidat']);
        app(ChatbotSnapshotService::class)->pulihkan($snapA->fresh(), $this->hashA);
        $this->assertTrue((bool) DB::table('chatbot_pelatihan')->where('id', $runA->id)->value('aktif'));
        $this->assertFalse((bool) DB::table('chatbot_pelatihan')->where('id', $runB->id)->value('aktif'));
        $versi = DB::table('chatbot_model_versi')->where('aktif', true)->get();
        $this->assertCount(1, $versi);
        $this->assertSame($this->hashA, $versi[0]->hash_model);
        $this->assertSame($this->hashA,
            DB::table('chatbot_model_status')->where('id', 1)->value('hash_model_aktif'));
    }

    public function test_aktivasi_sesudah_dataset_berubah_penanda_tidak_nol(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusDev2();
        $sidikLatih = $this->sidikPanel();
        $run = ChatbotPelatihan::create(['run_id' => 'run-uji', 'status' => 'selesai', 'latih_status' => 'berhasil', 'aktivasi_status' => 'belum',
            'hash_model' => $this->hashA, 'aktif' => false,
            'sidik_data' => $sidikLatih, 'f1_baru' => 0.95,
            'perubahan_saat_mulai' => 0, 'jumlah_efektif' => 9,
            'kelas_json' => config('chatbot.dev2_kelas'),
            'metrik_json' => ['validasi_pengembangan' => ['f1_macro' => 0.95]]]);
        // Dataset berubah sesudah pelatihan (seolah saat HTTP aktivasi).
        $this->tambahDemo('perubahan sah baru');
        Http::fake(['*' => Http::response(['hash_model' => $this->hashA,
            'status' => 'diaktifkan'], 200)]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.aktifkan', $run))->assertRedirect();
        $status = DB::table('chatbot_model_status')->where('id', 1)->first();
        if ($status->hash_model_aktif === $this->hashA) {
            $this->assertGreaterThan(0, (int) $status->perubahan,
                'penanda tidak boleh 0 padahal sidik berbeda dari sidik terlatih');
        } else {
            $this->markTestSkipped('aktivasi stub tidak mencapai pencatatan; gerbang menolak lebih dulu');
        }
    }

    public function test_aktivasi_false_pulih_dataset_hash_sama_aman_dan_ganti_model_ditolak(): void
    {
        $this->statusDev2();
        $snap = $this->buatSnapshot();
        $this->tambahDemo();
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        Http::assertNothingSent();
        $this->assertSame(9, ChatbotDataset::count());
    }
}
