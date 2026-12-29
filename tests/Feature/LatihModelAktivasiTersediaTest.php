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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Konfigurasi CHATBOT_LATIH_AKTIVASI_TERSEDIA + notifikasi berbasis sidik
 * sesudah pemulihan snapshot. Data dummy terisolasi, layanan eksternal
 * di-stub Http::fake; tidak ada pelatihan/aktivasi nyata.
 */
class LatihModelAktivasiTersediaTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-aktivasi-'.uniqid();
        File::ensureDirectoryExists($this->tmp);
        file_put_contents($this->tmp.'/dataset_referensi.csv',
            "teks_pertanyaan,intent\n\"harga_produk contoh 1\",harga_produk\n");
        file_put_contents($this->tmp.'/validasi_threshold.csv',
            "teks_pertanyaan,intent\n\"pertanyaan validasi saja\",harga_produk\n");
        config(['chatbot.dataset_dir' => $this->tmp, 'chatbot.latih_min_per_intent' => 2,
            'chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-uji', 'chatbot.latih_hmac_secret' => 'rahasia-uji',
            'chatbot.latih_toleransi_f1' => 0.02]);
        // Default konfigurasi aktivasi harus false (tidak diset di sini).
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

    /** Metadata model aktif tercatat, sidik dataset aktif = $sidikAktif. */
    private function statusAktif(?string $sidikAktif = null, array $extra = []): ChatbotModelStatus
    {
        $status = ChatbotModelStatus::ambil();
        $status->forceFill(array_merge([
            'hash_model_aktif' => config('chatbot.dev2_hash'),
            'sumber_model' => 'dev2-arsip',
            'f1_aktif' => 0.9083,
            'kelas_aktif_json' => config('chatbot.dev2_kelas'),
            'sidik_terlatih' => $sidikAktif ?? $this->sidikPanel(),
            'perubahan' => 0,
        ], $extra))->save();

        return $status->fresh();
    }

    private function runBerhasil(array $extra = []): ChatbotPelatihan
    {
        return ChatbotPelatihan::create(array_merge([
            'status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'aktif' => false,
            'run_id' => 'run-'.uniqid(), 'hash_model' => 'hash-kandidat',
            'sidik_data' => $this->sidikPanel(), 'jumlah_efektif' => 9,
            'kelas_json' => config('chatbot.dev2_kelas'),
            'perubahan_saat_mulai' => 0, 'f1_baru' => 0.95,
            'selesai_at' => now()->subHour(),
        ], $extra));
    }

    private function halaman()
    {
        $this->withoutVite();

        return $this->actingAs($this->admin)->get('/admin/latih-model')->assertOk();
    }

    // 1–2. Default false; nilai tidak valid tetap false.
    public function test_konfigurasi_default_false_dan_tidak_valid_ditolak(): void
    {
        $this->assertFalse(config('chatbot.latih_aktivasi_tersedia'));
        $this->assertStringContainsString('CHATBOT_LATIH_AKTIVASI_TERSEDIA=false',
            file_get_contents(base_path('.env.example')));

        // Parsing env: hanya boolean true yang sah yang membuka fitur.
        foreach (['tidak-valid', '', '2', 'ya'] as $nilai) {
            $_SERVER['CHATBOT_LATIH_AKTIVASI_TERSEDIA'] = $nilai;
            $_ENV['CHATBOT_LATIH_AKTIVASI_TERSEDIA'] = $nilai;
            $cfg = require config_path('chatbot.php');
            $this->assertFalse($cfg['latih_aktivasi_tersedia'], "nilai '$nilai' harus false");
        }
        $_SERVER['CHATBOT_LATIH_AKTIVASI_TERSEDIA'] = 'true';
        $_ENV['CHATBOT_LATIH_AKTIVASI_TERSEDIA'] = 'true';
        $cfg = require config_path('chatbot.php');
        $this->assertTrue($cfg['latih_aktivasi_tersedia']);
        unset($_SERVER['CHATBOT_LATIH_AKTIVASI_TERSEDIA'], $_ENV['CHATBOT_LATIH_AKTIVASI_TERSEDIA']);

        // Nilai runtime bukan boolean true juga ditolak backend.
        $this->statusAktif();
        $run = $this->runBerhasil();
        foreach (['true', 1, 'ya'] as $nilai) {
            config(['chatbot.latih_aktivasi_tersedia' => $nilai]);
            Http::fake();
            $this->actingAs($this->admin)
                ->post(route('admin.latih-model.aktifkan', $run))
                ->assertSessionHasErrors('aktivasi');
            Http::assertNothingSent();
        }
    }

    // 3–4. Tombol nonaktif ketika false, aktif ketika true.
    public function test_tombol_aktivasi_dan_pemulihan_nonaktif_ketika_false(): void
    {
        $this->statusAktif('v1:'.str_repeat('a', 64));
        $this->runBerhasil();
        $this->runBerhasil(['run_id' => 'run-pernah', 'aktivasi_status' => 'diaktifkan']);

        $html = $this->halaman()
            ->assertSee('Fitur penggunaan dan pemulihan model sementara belum tersedia.')
            ->assertSee('Gunakan Model Ini')->assertSee('Pulihkan Model Bawaan')
            ->getContent();
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Gunakan Model Ini/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Pulihkan Model Bawaan/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Pulihkan\s*<\/button>/s', $html);

        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $html = $this->halaman()
            ->assertDontSee('Fitur penggunaan dan pemulihan model sementara belum tersedia.')
            ->getContent();
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*disabled[^>]*>\s*Gunakan Model Ini/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*disabled[^>]*>\s*Pulihkan Model Bawaan/s', $html);
    }

    // 5–7. Backend menolak langsung; nol mutasi Tencent; tanpa status palsu.
    public function test_backend_menolak_aktivasi_dan_pemulihan_ketika_false_tanpa_http(): void
    {
        $status = $this->statusAktif();
        $run = $this->runBerhasil();
        Http::fake();

        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        $this->actingAs($this->admin)->post(route('admin.latih-model.pulihkan'),
            ['sumber' => 'dev2-arsip'])->assertSessionHasErrors('pulih');
        $this->actingAs($this->admin)->post(route('admin.latih-model.pulihkan'),
            ['sumber' => $run->run_id])->assertSessionHasErrors('pulih');

        Http::assertNothingSent();
        $run->refresh();
        $this->assertSame('belum', $run->aktivasi_status);
        $this->assertFalse((bool) $run->aktif);
        $this->assertNull($run->diaktifkan_at);
        $this->assertSame($status->hash_model_aktif,
            ChatbotModelStatus::ambil()->hash_model_aktif);
        $this->assertSame(0, ChatbotModelVersi::count());
    }

    // 8–9. Pelatihan + uji kandidat tetap tersedia ketika false.
    public function test_latih_dan_uji_kandidat_tetap_tersedia_ketika_false(): void
    {
        $this->statusAktif();
        Http::fake(['*' => Http::response(['run_id' => 'run-baru', 'status' => 'antre'], 202)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.store'))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('chatbot_pelatihan', ['run_id' => 'run-baru']);

        $run = $this->runBerhasil(['run_id' => 'run-kandidat']);
        Http::fake(['*' => Http::response(['intent' => 'jadwal',
            'jawaban' => 'jawaban kandidat', 'hash_model' => 'hash-kandidat'], 200)]);
        $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-kandidat', 'pertanyaan' => 'jadwal panen?'])
            ->assertRedirect()->assertSessionHas('hasil_uji');
    }

    // 10 + 17. Snapshot hash sama dipulihkan ketika false; notifikasi benar.
    public function test_snapshot_hash_sama_dipulihkan_ketika_false_dan_notifikasi_data_terbaru(): void
    {
        $this->statusAktif(); // Dev2, sidik panel = sidik aktif, perubahan 0
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();
        $snap = ChatbotSnapshotDemo::firstOrFail();

        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => 'pertanyaan tambahan demo',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan tambahan demo')]);
        $this->assertSame(10, ChatbotDataset::count());
        // Kandidat dilatih pada dataset 10, belum diaktifkan.
        $this->runBerhasil(['sidik_data' => $this->sidikPanel(), 'jumlah_efektif' => 10]);

        Http::fake();
        $this->withoutVite();
        $this->actingAs($this->admin)->from('/admin/latih-model')->followingRedirects()
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertOk()
            ->assertSee('Cadangan dataset berhasil dipulihkan.')
            ->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertSee('Dataset pelatihan berbeda dari dataset saat ini.')
            ->assertDontSee('Dataset telah diperbarui sejak pelatihan terakhir.')
            ->assertDontSee('Latih kembali model');
        Http::assertNothingSent(); // tanpa endpoint pemulihan model
        $this->assertSame(9, ChatbotDataset::count());
        $status = ChatbotModelStatus::ambil();
        $this->assertSame(config('chatbot.dev2_hash'), $status->hash_model_aktif);
        $this->assertSame(0, (int) $status->perubahan);
        $this->assertSame($this->sidikPanel(), $status->sidik_terlatih);
        $this->assertSame(1, ChatbotPelatihan::count()); // riwayat kandidat dipertahankan
    }

    // 11. Snapshot memerlukan pergantian model + false: tolak utuh.
    public function test_snapshot_perlu_ganti_model_ditolak_utuh_ketika_false(): void
    {
        $this->statusAktif();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();
        $snap = ChatbotSnapshotDemo::firstOrFail();

        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => 'pertanyaan tambahan demo',
            'teks_hash' => ChatbotDataset::hashTeks('pertanyaan tambahan demo')]);
        // Model aktif berubah sejak snapshot (hash berbeda).
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => str_repeat('b', 64),
            'sumber_model' => 'kandidat'])->save();

        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertSessionHasErrors('snapshot');
        Http::assertNothingSent();
        // Tidak ada pemulihan sebagian: dataset + status tidak berubah.
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertNull($snap->fresh()->dipulihkan_at);
        $this->assertSame(str_repeat('b', 64), ChatbotModelStatus::ambil()->hash_model_aktif);
    }

    // 12. True mempertahankan gerbang kualitas.
    public function test_true_tetap_menjaga_gerbang_kualitas(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusAktif();
        $run = $this->runBerhasil(['f1_baru' => 0.50]); // jauh di bawah baseline
        Http::fake();
        $this->actingAs($this->admin)->post(route('admin.latih-model.aktifkan', $run))
            ->assertSessionHasErrors('aktivasi');
        Http::assertNothingSent();
        $this->assertSame('ditolak-gerbang', $run->fresh()->aktivasi_status);
        $this->assertFalse((bool) $run->fresh()->aktif);
    }

    // 13. Skenario 1: panel = aktif.
    public function test_notifikasi_panel_sama_model_aktif(): void
    {
        $this->statusAktif();
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertDontSee('Terdapat perubahan data')
            ->assertDontSee('belum dapat diverifikasi');
    }

    // 14. Skenario 2: panel beda aktif, belum ada kandidat sesuai.
    public function test_notifikasi_dataset_berubah_sebelum_pelatihan(): void
    {
        $this->statusAktif('v1:'.str_repeat('a', 64), ['perubahan' => 3]);
        $this->halaman()
            ->assertSee('Terdapat 3 perubahan data. Latih model untuk mempelajari perubahan terbaru.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');

        ChatbotModelStatus::ambil()->forceFill(['perubahan' => 0])->save();
        $this->halaman()
            ->assertSee('Terdapat perubahan data. Latih model untuk mempelajari perubahan terbaru.');
    }

    // 15. Skenario 3: kandidat sesuai panel, belum diaktifkan.
    public function test_notifikasi_kandidat_berhasil_belum_diaktifkan(): void
    {
        $this->statusAktif('v1:'.str_repeat('a', 64), ['perubahan' => 2]);
        $this->runBerhasil(); // sidik kandidat = sidik panel
        $this->halaman()
            ->assertSee('Model baru berhasil dilatih. Uji terlebih dahulu sebelum digunakan.')
            ->assertSee('Fitur penggunaan model sementara belum tersedia, jadi model baru belum dapat digunakan.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
    }

    // 16. Skenario 4: dataset berubah setelah pelatihan.
    public function test_notifikasi_dataset_berubah_setelah_pelatihan(): void
    {
        $this->statusAktif('v1:'.str_repeat('a', 64), ['perubahan' => 2]);
        $this->runBerhasil(['sidik_data' => 'v1:'.str_repeat('b', 64)]);
        $this->halaman()
            ->assertSee('Dataset telah diperbarui sejak pelatihan terakhir. Latih kembali model untuk mempelajari perubahan terbaru.')
            ->assertSee('Dataset pelatihan berbeda dari dataset saat ini.')
            ->assertDontSee('Model baru berhasil dilatih.');
    }

    // Kandidat berhasil dataset identik model aktif tetap diinformasikan,
    // tanpa menyatakan model produksi berganti.
    public function test_notifikasi_kandidat_identik_model_aktif(): void
    {
        $this->statusAktif();
        $this->runBerhasil();
        $this->halaman()
            ->assertSee('Model baru berhasil dilatih. Uji terlebih dahulu sebelum digunakan.')
            ->assertSee('chatbot tetap memakai model saat ini');
    }

    // 18. Skenario 6: perubahan sah pengguna lain dipertahankan.
    public function test_snapshot_perubahan_sah_lain_dipertahankan_dan_notifikasi_jujur(): void
    {
        $this->statusAktif();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();
        $snap = ChatbotSnapshotDemo::firstOrFail();

        $jadwal = ChatbotIntent::where('nama_intent', 'jadwal')->first();
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => 'tambahan demo',
            'teks_hash' => ChatbotDataset::hashTeks('tambahan demo')]);
        $lain = User::factory()->create(['role' => 'admin']);
        $this->actingAs($lain);
        ChatbotDataset::create(['id_intent' => $jadwal->id_intent,
            'teks_pertanyaan' => 'tambahan sah pengguna lain',
            'teks_hash' => ChatbotDataset::hashTeks('tambahan sah pengguna lain')]);

        Http::fake();
        $this->withoutVite();
        $this->actingAs($this->admin)->from('/admin/latih-model')->followingRedirects()
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertOk()
            ->assertSee('Cadangan dataset berhasil dipulihkan.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
        Http::assertNothingSent();
        $this->assertDatabaseMissing('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'tambahan demo']);
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'tambahan sah pengguna lain']);
        $this->assertNotSame($this->sidikPanel(),
            ChatbotModelStatus::ambil()->sidik_terlatih);
    }

    // 19. Sidik berbeda meskipun jumlah data sama.
    public function test_sidik_berbeda_jumlah_sama_tetap_perubahan(): void
    {
        $sidikAwal = $this->sidikPanel();
        $this->statusAktif($sidikAwal);
        $baris = ChatbotDataset::where('teks_pertanyaan', 'jadwal contoh 1')->first();
        $baris->update(['teks_pertanyaan' => 'jadwal contoh satu diganti',
            'teks_hash' => ChatbotDataset::hashTeks('jadwal contoh satu diganti')]);
        $this->assertSame(9, ChatbotDataset::count());
        $this->assertNotSame($sidikAwal, $this->sidikPanel());
        ChatbotModelStatus::ambil()->forceFill(['perubahan' => 0])->save();
        $this->halaman()
            ->assertSee('Terdapat perubahan data. Latih model untuk mempelajari perubahan terbaru.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
    }

    // 20. Skenario 7: metadata tidak tersedia, tanpa fallback Dev2.
    public function test_notifikasi_metadata_tidak_tersedia(): void
    {
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => null,
            'sumber_model' => null, 'sidik_terlatih' => null, 'perubahan' => 0])->save();
        $this->halaman()
            ->assertSee('Kesesuaian data dengan model aktif belum dapat diverifikasi.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');

        // Hash tercatat tetapi sidik aktif kosong: tetap belum terverifikasi.
        ChatbotModelStatus::ambil()->forceFill([
            'hash_model_aktif' => config('chatbot.dev2_hash'),
            'sumber_model' => 'dev2-arsip', 'sidik_terlatih' => null])->save();
        $this->halaman()
            ->assertSee('Kesesuaian data dengan model aktif belum dapat diverifikasi.');
    }

    // Prioritas: menunggu verifikasi > berjalan > gagal relevan.
    public function test_prioritas_notifikasi_menunggu_verifikasi_dan_berjalan(): void
    {
        $this->statusAktif('v1:'.str_repeat('a', 64), ['perubahan' => 2]);
        $run = $this->runBerhasil(['aktivasi_status' => 'menunggu-verifikasi',
            'status' => 'selesai']);
        Http::fake(['*' => Http::response(['hash_model_aktif' => 'hash-lain',
            'health_cocok' => true], 200)]);
        $this->halaman()
            ->assertSee('Status penggunaan model baru masih menunggu verifikasi.')
            ->assertDontSee('Terdapat 2 perubahan data');

        $run->update(['aktivasi_status' => 'belum']);
        ChatbotPelatihan::create(['status' => 'berjalan', 'latih_status' => 'berjalan',
            'aktivasi_status' => 'belum', 'run_id' => 'run-jalan', 'progres' => 40]);
        Http::fake(['*' => Http::response(['status' => 'berjalan', 'progres' => 40], 200)]);
        $this->halaman()->assertSee('Pelatihan model sedang berlangsung.');
    }

    // 21. Rekonsiliasi tetap berfungsi ketika false.
    public function test_rekonsiliasi_tetap_berfungsi_ketika_false(): void
    {
        $this->statusAktif();
        $run = $this->runBerhasil(['aktivasi_status' => 'menunggu-verifikasi']);
        Http::fake(['*' => Http::response(['hash_model_aktif' => 'hash-kandidat',
            'health_cocok' => true], 200)]);
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.rekonsiliasi', $run))
            ->assertRedirect()->assertSessionHas('success');
        $run->refresh();
        $this->assertSame('diaktifkan', $run->aktivasi_status);
        $this->assertTrue((bool) $run->aktif);
    }

    // 22–23. A/B + polling: perilaku JS di tests/js; di sini identitas
    // run_id hasil uji dan endpoint polling ketika false.
    public function test_hasil_uji_run_id_dan_polling_ketika_false(): void
    {
        $this->statusAktif();
        $this->runBerhasil(['run_id' => 'run-a']);
        $this->runBerhasil(['run_id' => 'run-b']);
        $this->withoutVite();
        $this->actingAs($this->admin)
            ->withSession(['hasil_uji' => ['run_id' => 'run-a',
                'jawaban' => 'Jawaban kandidat A', 'intent' => 'jadwal',
                'confidence' => 0.99, 'sumber' => 'uji']])
            ->get('/admin/latih-model')->assertOk()
            ->assertSee('id="hasil-uji" data-run-id="run-a"', false)
            ->assertSee('bersihkanHasilUji', false);

        $jalan = ChatbotPelatihan::create(['status' => 'berjalan',
            'latih_status' => 'berjalan', 'aktivasi_status' => 'belum',
            'run_id' => 'run-jalan', 'progres' => 10]);
        Http::fake(['*' => Http::response(['status' => 'berjalan',
            'progres' => 55, 'tahap' => 'melatih'], 200)]);
        $this->actingAs($this->admin)->get(route('admin.latih-model.status', $jalan))
            ->assertOk()->assertJson(['latih_status' => 'berjalan', 'progres' => 55]);
    }

    // 24. Hak akses semua role ketika false.
    public function test_hak_akses_semua_role_ketika_false(): void
    {
        $this->statusAktif();
        $run = $this->runBerhasil();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => 'awal'])->assertRedirect();
        $snap = ChatbotSnapshotDemo::firstOrFail();
        Http::fake();

        foreach (['admin_mnj', 'pekebun', 'user'] as $role) {
            $u = User::factory()->create(['role' => $role]);
            $this->actingAs($u)->get(route('admin.latih-model.index'))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.aktifkan', $run))->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.pulihkan'),
                ['sumber' => 'dev2-arsip'])->assertForbidden();
            $this->actingAs($u)->post(route('admin.latih-model.snapshot-pulihkan', $snap))
                ->assertForbidden();
        }
        auth()->logout();
        $this->get(route('admin.latih-model.index'))->assertRedirect(route('login'));
        $this->post(route('admin.latih-model.aktifkan', $run))->assertRedirect(route('login'));
        Http::assertNothingSent();
    }
}
