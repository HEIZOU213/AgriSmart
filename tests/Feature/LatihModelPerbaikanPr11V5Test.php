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
use RuntimeException;
use Tests\TestCase;

/**
 * Perbaikan PR #11 v5: (1) notifikasi snapshot memakai dipulihkan_at
 * terakhir seluruh riwayat, (2) integritas ChatbotSnapshotService pada
 * pemanggilan langsung/race/konfigurasi aktivasi false. Dummy terisolasi.
 */
class LatihModelPerbaikanPr11V5Test extends TestCase
{
    use RefreshDatabase;

    private string $tmp;
    private User $admin;
    private string $hashLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/latih-pr11v5-'.uniqid();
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

    private function buatSnapshot(string $nama = 'awal'): ChatbotSnapshotDemo
    {
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot'), ['nama' => $nama])->assertRedirect();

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

    private function keadaan(): array
    {
        $status = ChatbotModelStatus::ambil();

        return ['dataset' => ChatbotDataset::count(),
            'kb' => ChatbotKnowledgeBase::orderBy('id_kb')->pluck('jawaban')->all(),
            'hash' => $status->hash_model_aktif, 'sumber' => $status->sumber_model,
            'perubahan' => (int) $status->perubahan,
            'sidik_terlatih' => $status->sidik_terlatih];
    }

    private function tolakService(ChatbotSnapshotDemo $snap, mixed $hashTerverifikasi = null,
        ?string $hashDiharapkan = null): string
    {
        try {
            app(ChatbotSnapshotService::class)
                ->pulihkan($snap->fresh(), $hashTerverifikasi, $hashDiharapkan);
            $this->fail('service harus menolak pemulihan ini');
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }
    }

    // 1–3. Snapshot terpulihkan keluar dari 5 terbaru (6/10/20 tambahan),
    // refresh berulang + login kembali: status utama tetap data terbaru.
    public function test_notifikasi_snapshot_keluar_dari_lima_terbaru(): void
    {
        $this->statusAktif();
        $sidikAwal = $this->sidikPanel();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        // Kegagalan dengan sidik SAMA dengan panel sesudah pulih, sehingga
        // hanya waktu pemulihan yang dapat menonaktifkannya sebagai status.
        $gagal = ChatbotPelatihan::create(['status' => 'gagal', 'latih_status' => 'gagal',
            'aktivasi_status' => 'belum', 'aktif' => false, 'run_id' => 'run-gagal-v5',
            'sidik_data' => $sidikAwal, 'jumlah_efektif' => 9,
            'kelas_json' => config('chatbot.dev2_kelas'), 'perubahan_saat_mulai' => 1,
            'pesan' => 'gagal', 'mulai_at' => now()->subMinutes(5),
            'selesai_at' => now()->subMinutes(4)]);
        ChatbotModelStatus::ambil()->forceFill(['perubahan' => 1])->save();
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))
            ->assertRedirect()->assertSessionHas('success');
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertDontSee('Pelatihan model gagal.');

        $dibuat = 0;
        foreach ([5, 6, 10, 20] as $target) {
            while ($dibuat < $target) {
                $dibuat++;
                $this->buatSnapshot('tambahan-'.$dibuat);
            }
            // Daftar tampil tetap 5; snapshot terpulihkan di luar daftar
            // sejak tambahan ke-5, tetapi status tidak boleh berbalik.
            if ($target >= 5) {
                $this->assertFalse(ChatbotSnapshotDemo::latest('id')->limit(5)
                    ->pluck('id')->contains($snap->id));
            }
            foreach (range(1, 2) as $refresh) {
                $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.')
                    ->assertDontSee('Pelatihan model gagal.');
            }
        }
        auth()->logout();
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertDontSee('Pelatihan model gagal.');
        $this->assertDatabaseHas('chatbot_pelatihan',
            ['id' => $gagal->id, 'latih_status' => 'gagal']); // riwayat tetap
        $this->assertNotNull($snap->fresh()->dipulihkan_at);
    }

    // 4. Kegagalan baru sesudah pemulihan (di luar 5 terbaru) tetap jujur.
    public function test_kegagalan_baru_setelah_snapshot_keluar_lima(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        Http::fake();
        $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap))->assertRedirect();
        for ($i = 1; $i <= 6; $i++) {
            $this->buatSnapshot('tambahan-'.$i);
        }
        $this->halaman()->assertSee('Chatbot sudah menggunakan data terbaru.');
        ChatbotPelatihan::create(['status' => 'gagal', 'latih_status' => 'gagal',
            'aktivasi_status' => 'belum', 'aktif' => false, 'run_id' => 'run-gagal-baru',
            'sidik_data' => $this->sidikPanel(), 'jumlah_efektif' => 9,
            'kelas_json' => config('chatbot.dev2_kelas'), 'perubahan_saat_mulai' => 0,
            'mulai_at' => now()->addMinute(), 'selesai_at' => now()->addMinutes(2)]);
        $this->halaman()
            ->assertSee('Pelatihan model gagal. Silakan periksa detail kesalahan.')
            ->assertSee('Chatbot tetap menggunakan model yang sedang aktif.');
    }

    // 5. Hash valid sama + aktivasi false: service langsung boleh pulih.
    public function test_service_hash_sama_false_boleh(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        $hasil = app(ChatbotSnapshotService::class)->pulihkan($snap->fresh());
        $this->assertSame(9, ChatbotDataset::count());
        $this->assertTrue($hasil['sidik_cocok']);
        $this->assertNotNull($snap->fresh()->dipulihkan_at);
    }

    // 6–8 + 11 + 15. Hash berbeda: false menolak walau ada klaim hash;
    // true tanpa bukti menolak; klaim boolean tanpa hash menolak.
    // Semua penolakan utuh tanpa perubahan sebagian.
    public function test_service_hash_berbeda_tanpa_bukti_ditolak_utuh(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $this->hashLain,
            'sumber_model' => 'kandidat', 'perubahan' => 3])->save();
        $sebelum = $this->keadaan();
        $sesi = $snap->fresh()->sesi_status;

        // Aktivasi false + klaim hash terverifikasi: tetap ditolak service.
        $pesan = $this->tolakService($snap, config('chatbot.dev2_hash'));
        $this->assertStringContainsString('belum tersedia', $pesan);
        $this->assertSame($sebelum, $this->keadaan());
        $this->assertNull($snap->fresh()->dipulihkan_at);
        $this->assertSame($sesi, $snap->fresh()->sesi_status);

        config(['chatbot.latih_aktivasi_tersedia' => true]);
        // Tanpa bukti pemulihan.
        $pesan = $this->tolakService($snap);
        $this->assertStringContainsString('belum terverifikasi', $pesan);
        // Klaim boolean true tanpa bukti hash (terpaksa jadi string invalid).
        $pesan = $this->tolakService($snap, true);
        $this->assertStringContainsString('belum terverifikasi', $pesan);
        // Hash bukti berbeda dari snapshot.
        $pesan = $this->tolakService($snap, str_repeat('c', 64));
        $this->assertStringContainsString('belum terverifikasi', $pesan);

        $this->assertSame($sebelum, $this->keadaan());
        $this->assertNull($snap->fresh()->dipulihkan_at);
        $this->assertSame($sesi, $snap->fresh()->sesi_status);
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'pemulihan-ditolak']);
        $this->assertDatabaseMissing('chatbot_audit_model', ['peristiwa' => 'pemulihan']);
    }

    // 9–10. Hash kosong/invalid dan ketidaksesuaian metadata vs isi_json
    // (termasuk model_versi) ditolak service langsung maupun route.
    public function test_service_hash_invalid_dan_bertentangan_ditolak(): void
    {
        $kasus = [
            'metadata null' => [null, config('chatbot.dev2_hash'), null],
            'isi null' => [config('chatbot.dev2_hash'), null, null],
            'isi invalid' => [config('chatbot.dev2_hash'), 'pendek', null],
            'isi berbeda metadata' => [config('chatbot.dev2_hash'), $this->hashLain, null],
            'versi berbeda' => [config('chatbot.dev2_hash'), config('chatbot.dev2_hash'),
                $this->hashLain],
        ];
        foreach ($kasus as $label => [$meta, $isiHash, $versiHash]) {
            $this->statusAktif();
            $snap = $this->buatSnapshot();
            $this->tambahPertanyaan('tambahan '.$label);
            $isi = $snap->isi_json;
            $isi['status']['hash_model_aktif'] = $isiHash;
            if ($versiHash !== null) {
                $isi['model_versi'] = ['id' => 999, 'hash_model' => $versiHash,
                    'sumber' => 'kandidat', 'run_id' => 'run-x'];
            }
            $snap->forceFill(['hash_model_aktif' => $meta, 'isi_json' => $isi])->save();
            $sebelum = $this->keadaan();
            $pesan = $this->tolakService($snap);
            $this->assertStringContainsString('informasi model tidak lengkap', $pesan, $label);
            $this->assertSame($sebelum, $this->keadaan(), $label);
            $this->assertNull($snap->fresh()->dipulihkan_at, $label);

            Http::fake();
            $this->actingAs($this->admin)
                ->post(route('admin.latih-model.snapshot-pulihkan', $snap->fresh()))
                ->assertSessionHasErrors('snapshot');
            Http::assertNothingSent();
            ChatbotDataset::where('teks_pertanyaan', 'tambahan '.$label)->delete();
            $snap->delete();
        }
    }

    // 12–13. Identitas berubah / menjadi null antara pemeriksaan awal
    // dan transaksi: dihentikan aman, dataset tidak berubah.
    public function test_service_identitas_berubah_sebelum_transaksi(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        $hashAwal = config('chatbot.dev2_hash');

        // Aktivasi lain mengubah hash aktif sesudah pemeriksaan awal.
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $this->hashLain,
            'sumber_model' => 'kandidat', 'perubahan' => 2])->save();
        $sebelum = $this->keadaan();
        $pesan = $this->tolakService($snap, $hashAwal, $hashAwal);
        $this->assertStringContainsString('berubah sebelum pemulihan', $pesan);
        $this->assertSame($sebelum, $this->keadaan());
        $this->assertNull($snap->fresh()->dipulihkan_at);

        // Hash menjadi null sesudah pemeriksaan awal.
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => null])->save();
        $pesan = $this->tolakService($snap, $hashAwal, $hashAwal);
        $this->assertStringContainsString('informasi model tidak lengkap', $pesan);
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertNull($snap->fresh()->dipulihkan_at);
    }

    // 12 (jalur controller). Identitas lokal berubah selama komunikasi
    // HTTP pemulihan Tencent: dataset tidak dipulihkan, pesan rekonsiliasi.
    public function test_controller_race_selama_http_tencent(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $this->hashLain,
            'sumber_model' => 'kandidat', 'perubahan' => 2])->save();
        Http::fake(['*' => function () {
            // Aktivasi konkuren mengubah identitas lokal di tengah jalan.
            ChatbotModelStatus::ambil()->forceFill(
                ['hash_model_aktif' => str_repeat('c', 64)])->save();

            return Http::response(['hash_model' => config('chatbot.dev2_hash')], 200);
        }]);
        $resp = $this->actingAs($this->admin)
            ->post(route('admin.latih-model.snapshot-pulihkan', $snap));
        $resp->assertSessionHasErrors('snapshot');
        $this->assertStringContainsString('rekonsiliasi',
            session('errors')->first('snapshot'));
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertNull($snap->fresh()->dipulihkan_at);
        $this->assertDatabaseHas('chatbot_audit_model',
            ['peristiwa' => 'pemulihan-tidak-diketahui']);
    }

    // 14 + 17. Pemulihan benar-benar terverifikasi: dataset pulih dan
    // status + versi aktif konsisten dengan hash snapshot.
    public function test_service_pemulihan_terverifikasi_konsisten(): void
    {
        config(['chatbot.latih_aktivasi_tersedia' => true]);
        $versiSnap = ChatbotModelVersi::create(['hash_model' => config('chatbot.dev2_hash'),
            'sumber' => 'dev2-arsip', 'aktif' => true, 'jumlah_dataset' => 9]);
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        $versiLain = ChatbotModelVersi::create(['hash_model' => $this->hashLain,
            'sumber' => 'kandidat', 'aktif' => true]);
        $versiSnap->update(['aktif' => false]);
        ChatbotModelStatus::ambil()->forceFill(['hash_model_aktif' => $this->hashLain,
            'sumber_model' => 'kandidat', 'perubahan' => 2])->save();

        $hasil = app(ChatbotSnapshotService::class)->pulihkan($snap->fresh(),
            config('chatbot.dev2_hash'), $this->hashLain);
        $this->assertTrue($hasil['sidik_cocok']);
        $this->assertSame(9, ChatbotDataset::count());
        $status = ChatbotModelStatus::ambil();
        $this->assertSame(config('chatbot.dev2_hash'), $status->hash_model_aktif);
        $this->assertSame('dev2-arsip', $status->sumber_model);
        $this->assertTrue($versiSnap->fresh()->aktif);
        $this->assertFalse($versiLain->fresh()->aktif);
        $this->assertSame(1, ChatbotModelVersi::where('aktif', true)->count());
        $this->assertNotNull($snap->fresh()->dipulihkan_at);
    }

    // 16. Perubahan sah pengguna lain dipertahankan pada pemulihan
    // terverifikasi maupun hash sama.
    public function test_perubahan_sah_lain_dipertahankan(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot();
        $this->tambahPertanyaan('tambahan demo');
        $lain = User::factory()->create(['role' => 'admin']);
        $this->actingAs($lain);
        $this->tambahPertanyaan('tambahan sah pengguna lain');
        $this->actingAs($this->admin);
        app(ChatbotSnapshotService::class)->pulihkan($snap->fresh());
        $this->assertDatabaseHas('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'tambahan sah pengguna lain']);
        $this->assertDatabaseMissing('chatbot_dataset_pertanyaan',
            ['teks_pertanyaan' => 'tambahan demo']);
        $this->assertSame(10, ChatbotDataset::count());
        $this->assertGreaterThan(0, (int) ChatbotModelStatus::ambil()->perubahan);
    }

    // 17b. Hash sama tetapi versi aktif menunjuk model lain: versi salah
    // tidak lagi diklaim aktif sesudah pemulihan.
    public function test_versi_aktif_tidak_konsisten_dibersihkan(): void
    {
        $this->statusAktif();
        $snap = $this->buatSnapshot(); // tanpa baris versi snapshot
        $versiSalah = ChatbotModelVersi::create(['hash_model' => $this->hashLain,
            'sumber' => 'kandidat', 'aktif' => true]);
        $this->tambahPertanyaan('tambahan demo');
        app(ChatbotSnapshotService::class)->pulihkan($snap->fresh());
        $this->assertFalse($versiSalah->fresh()->aktif);
        $this->assertSame(config('chatbot.dev2_hash'),
            ChatbotModelStatus::ambil()->hash_model_aktif);
        // v6: tepat satu versi aktif ber-hash snapshot (bukan nol).
        $aktif = DB::table('chatbot_model_versi')->where('aktif', true)->get();
        $this->assertCount(1, $aktif);
        $this->assertSame(config('chatbot.dev2_hash'), $aktif[0]->hash_model);
    }
}
