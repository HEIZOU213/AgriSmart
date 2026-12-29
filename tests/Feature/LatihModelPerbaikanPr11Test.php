<?php

namespace Tests\Feature;

use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use App\Models\ChatbotSnapshotDemo;
use App\Models\User;
use App\Services\ChatbotPelatihanService;
use App\Services\ChatbotSnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/**
 * Perbaikan PR #11: (1) pemulihan snapshot fail-closed bila hash model
 * kosong/tidak valid, (2) notifikasi utama persisten berbasis sidik +
 * metadata, bukan flash session. Dummy terisolasi, HTTP di-fake.
 */
class LatihModelPerbaikanPr11Test extends TestCase
{
    use RefreshDatabase;

    private string $tmp;
    private User $admin;
    private string $hashLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-pr11-'.uniqid();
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
        $this->hashLain = str_repeat('b', 64);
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

    private function statusAktif(array $extra = []): ChatbotModelStatus
    {
        $status = ChatbotModelStatus::ambil();
        $status->forceFill(array_merge([
            'hash_model_aktif' => config('chatbot.dev2_hash'),
            'sumber_model' => 'dev2-arsip', 'f1_aktif' => 0.9083,
            'kelas_aktif_json' => config('chatbot.dev2_kelas'),
            'sidik_terlatih' => $this->sidikPanel(), 'perubahan' => 0,
        ], $extra))->save();

        return $status->fresh();
    }

    private function buatSnapshot(): ChatbotSnapshotDemo
    {
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();

        return ChatbotSnapshotDemo::latest('id')->firstOrFail();
    }

    private function tambahPertanyaan(string $teks): void
    {
        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => $teks, 'teks_hash' => ChatbotDataset::hashTeks($teks)]);
    }

    private function halaman()
    {
        $this->withoutVite();

        return $this->actingAs($this->admin)->get('/admin/latih-model')->assertOk();
    }

    private function runGagal(array $extra = []): ChatbotPelatihan
    {
        return ChatbotPelatihan::create(array_merge([
            'status' => 'gagal', 'latih_status' => 'gagal',
            'aktivasi_status' => 'belum', 'aktif' => false,
            'run_id' => 'run-gagal-'.uniqid(), 'sidik_data' => $this->sidikPanel(),
            'jumlah_efektif' => 10, 'kelas_json' => config('chatbot.dev2_kelas'),
            'perubahan_saat_mulai' => 1, 'pesan' => 'layanan latih gagal',
            'mulai_at' => now()->subMinutes(5), 'selesai_at' => now()->subMinutes(4),
        ], $extra));
    }

    // 1–6 + 11–12. Hash kosong/null/tidak valid: tolak fail-closed utuh.
    public function test_hash_kosong_atau_tidak_valid_ditolak_fail_closed(): void
    {
        $kasus = [
            'keduanya null' => [null, null],
            'snapshot kosong aktif valid' => ['', config('chatbot.dev2_hash')],
            'snapshot valid aktif kosong' => [config('chatbot.dev2_hash'), ''],
            'keduanya string kosong' => ['', ''],
            'panjang tidak valid' => [str_repeat('a', 63), str_repeat('a', 63)],
            'non-heksadesimal' => [str_repeat('g', 64), str_repeat('g', 64)],
            'snapshot null aktif valid' => [null, config('chatbot.dev2_hash')],
            'snapshot valid aktif null' => [config('chatbot.dev2_hash'), null],
        ];
        foreach ($kasus as $label => [$hashSnap, $hashAktif]) {
            $this->statusAktif();
            $snap = $this->buatSnapshot();
            $this->tambahPertanyaan('tambahan demo '.$label);
            $isi = $snap->isi_json;
            $isi['status']['hash_model_aktif'] = $hashSnap;
            $snap->forceFill(['hash_model_aktif' => $hashSnap, 'isi_json' => $isi])->save();
            ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $hashAktif])->save();
            $sebelum = ChatbotDataset::count();
            $perubahan = (int) ChatbotModelStatus::ambil()->perubahan;

            Http::fake();
            $resp = $this->actingAs($this->admin)
                ->post(route('admin.latih-model.snapshot-pulihkan', $snap));
            $resp->assertSessionHasErrors('snapshot');
            $this->assertStringContainsString(
                'Cadangan belum dapat dipulihkan karena informasi model tidak lengkap.',
                session('errors')->first('snapshot'), $label);
            Http::assertNothingSent();
            // Dataset, metadata, sesi tidak berubah; tanpa riwayat berhasil.
            $this->assertSame($sebelum, ChatbotDataset::count(), $label);
            $this->assertSame($hashAktif, ChatbotModelStatus::ambil()->hash_model_aktif, $label);
            $this->assertSame($perubahan, (int) ChatbotModelStatus::ambil()->perubahan, $label);
            $this->assertNull($snap->fresh()->dipulihkan_at, $label);
            $this->assertDatabaseHas('chatbot_audit_model',
                ['peristiwa' => 'pemulihan-ditolak']);
            $this->assertDatabaseMissing('chatbot_audit_model',
                ['peristiwa' => 'pemulihan', 'hash_model' => $hashSnap]);

            // Pemanggilan internal service juga fail-closed.
            try {
                app(ChatbotSnapshotService::class)->pulihkan($snap->fresh());
                $this->fail("service harus menolak: $label");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('informasi model tidak lengkap', $e->getMessage());
            }
            $this->assertSame($sebelum, ChatbotDataset::count(), $label);

            ChatbotDataset::where('teks_pertanyaan', 'tambahan demo '.$label)->delete();
            $snap->delete();
        }
        // Dua hash kosong tidak pernah dianggap sama.
        $this->assertFalse(ChatbotSnapshotService::identitasModelSama(null, null));
        $this->assertFalse(ChatbotSnapshotService::identitasModelSama('', ''));
    }

    // 7. Kedua hash valid dan sama: pulih dataset saat aktivasi false.
    public function test_hash_valid_sama_pulih_ketika_false(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        Http::assertNothingSent();
        $this->assertSame(9, ChatbotDataset::count());
        $this->assertNotNull($snap->fresh()->dipulihkan_at);
    }

    // 8. Hash valid berbeda + aktivasi false: tolak utuh.
    public function test_hash_berbeda_ditolak_ketika_false(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $this->hashLain,
            'sumber_model' => 'kandidat'])->save();
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertSessionHasErrors('snapshot');
        Http::assertNothingSent();
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertNull($snap->fresh()->dipulihkan_at);
    }

    // 9. Hash berbeda + aktivasi true, sumber pemulihan tidak tersedia.
    public function test_hash_berbeda_sumber_tidak_tersedia_ditolak_sebelum_dataset(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusAktif(['hash_model_aktif' => $this->hashLain, 'sumber_model' => 'kandidat']);
        $snap = $this->buatSnapshot(); // hash snapshot = hashLain
        $this->tambahPertanyaan('tambahan demo');
        // Model aktif berganti ke hash valid lain tanpa sumber tercatat.
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => str_repeat('c', 64)])->save();
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertSessionHasErrors('snapshot');
        Http::assertNothingSent(); // tidak menebak sumber ke Tencent
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertNull($snap->fresh()->dipulihkan_at);
    }

    // 10. Hash berbeda + pemulihan terverifikasi: dataset baru dipulihkan.
    public function test_hash_berbeda_pemulihan_terverifikasi(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusAktif(); // snapshot Dev2
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $this->hashLain,
            'sumber_model' => 'kandidat'])->save();
        Http::fake(['*' => Http::response(
            ['hash_model' => config('chatbot.dev2_hash')], 200)]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(9, ChatbotDataset::count());
        $this->assertSame(config('chatbot.dev2_hash'),
            ChatbotModelStatus::ambil()->hash_model_aktif);
        $this->assertNotNull($snap->fresh()->dipulihkan_at);
    }

    // 13 + 15–18 + 24. Skenario A: gagal lalu pulih; status persisten
    // sesudah refresh berulang, flash kedaluwarsa, login kembali.
    public function test_notifikasi_persisten_setelah_pemulihan_dan_refresh(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        $gagal = $this->runGagal(); // dilatih pada dataset 10, gagal
        ChatbotModelStatus::ambil()->forceFill(['perubahan' => 1])->save();

        Http::fake();
        $this->withoutVite();
        $this->actingAs($this->admin)->from('/admin/latih-model')->followingRedirects()
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertOk()
            ->assertSee('Cadangan dataset berhasil dipulihkan.')
            ->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertDontSee('Pelatihan model gagal.');
        $this->assertSame(9, ChatbotDataset::count());
        $this->assertSame(0, (int) ChatbotModelStatus::ambil()->perubahan);

        // Refresh pertama + berulang (tanpa flash): status tetap sama.
        foreach (range(1, 3) as $i) {
            $this->halaman()
                ->assertSee('Chatbot sudah menggunakan data terbaru.')
                ->assertDontSee('Pelatihan model gagal.')
                ->assertDontSee('Cadangan dataset berhasil dipulihkan.');
        }
        // Flash kedaluwarsa / teks flash lain tidak mengubah status utama.
        $this->actingAs($this->admin)
            ->withSession(['success' => 'Pesan lain apa pun'])
            ->get('/admin/latih-model')->assertOk()
            ->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertDontSee('Pelatihan model gagal.');
        // Login kembali tanpa flash lama.
        auth()->logout();
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertDontSee('Pelatihan model gagal.');
        // Riwayat kegagalan lama tetap tersimpan.
        $this->assertDatabaseHas('chatbot_pelatihan',
            ['id' => $gagal->id, 'latih_status' => 'gagal']);
    }

    // 14. Skenario B: kandidat ditolak, dataset dipulihkan sesuai aktif.
    public function test_notifikasi_kandidat_ditolak_lalu_pulih(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'ditolak-gerbang', 'aktif' => false,
            'run_id' => 'run-ditolak', 'hash_model' => $this->hashLain,
            'sidik_data' => $this->sidikPanel(), 'jumlah_efektif' => 10,
            'kelas_json' => config('chatbot.dev2_kelas'),
            'perubahan_saat_mulai' => 1, 'f1_baru' => 0.50,
            'selesai_at' => now()->subMinutes(3)]);
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertSee('Tidak memenuhi kualitas') // tetap di riwayat
            ->assertDontSee('Model baru selesai dilatih, tetapi tidak memenuhi pemeriksaan kualitas.');
    }

    // 19. Skenario C: kegagalan baru sesudah pemulihan tetap jujur.
    public function test_kegagalan_baru_setelah_pemulihan(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.');

        // Pelatihan baru sesudah pemulihan, pada dataset saat ini, gagal.
        $this->runGagal(['mulai_at' => now()->addMinute(),
            'selesai_at' => now()->addMinutes(2), 'jumlah_efektif' => 9]);
        $this->halaman()
            ->assertSee('Pelatihan model gagal. Silakan periksa detail kesalahan.')
            ->assertSee('Chatbot tetap menggunakan model yang sedang aktif.');
    }

    // 20. Skenario D: dataset berubah kembali sesudah pemulihan.
    public function test_dataset_berubah_kembali_setelah_pemulihan(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.');

        $this->tambahPertanyaan('perubahan baru sesudah pulih');
        ChatbotModelStatus::ambil()->forceFill(['perubahan' => 1])->save();
        foreach (range(1, 2) as $i) { // benar sesudah refresh juga
            $this->halaman()
                ->assertSee('Terdapat 1 perubahan data. Latih model untuk mempelajari perubahan terbaru.')
                ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
        }
    }

    // 21. Skenario E: perubahan sah lain dipertahankan, sidik aktual.
    public function test_pemulihan_perubahan_sah_lain_status_aktual(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        $lain = User::factory()->create(['role' => 'admin']);
        $this->actingAs($lain);
        $this->tambahPertanyaan('tambahan sah pengguna lain');
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'tambahan sah pengguna lain']);
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertGreaterThan(0, (int) ChatbotModelStatus::ambil()->perubahan);
        $this->halaman()->assertDontSee('Chatbot sudah menggunakan data terbaru.');
    }

    // 22–23. Skenario F + jumlah sama sidik beda / hash tidak valid.
    public function test_metadata_tidak_lengkap_atau_hash_tidak_valid(): void
    {
        foreach ([null, '', 'hash-pendek', str_repeat('g', 64)] as $hash) {
            $this->statusAktif(['hash_model_aktif' => $hash]);
            $this->halaman()
                ->assertSee('Kesesuaian data dengan model aktif belum dapat diverifikasi.')
                ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
        }
        // Jumlah sama tetapi sidik berbeda tetap perubahan data.
        $sidikAwal = $this->sidikPanel();
        $this->statusAktif(['sidik_terlatih' => $sidikAwal]);
        $baris = ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first();
        $baris->update(['teks_pertanyaan' => 'jadwal contoh satu diganti',
            'teks_hash' => ChatbotDataset::hashTeks('jadwal contoh satu diganti')]);
        $this->assertSame(9, ChatbotDataset::count());
        ChatbotModelStatus::ambil()->forceFill(['perubahan' => 0])->save();
        $this->halaman()
            ->assertSee('Terdapat perubahan data. Latih model untuk mempelajari perubahan terbaru.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
        $this->assertSame(0, DB::table('chatbot_pelatihan')->count());
    }
}
