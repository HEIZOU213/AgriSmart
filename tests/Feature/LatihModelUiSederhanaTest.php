<?php

namespace Tests\Feature;

use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use App\Models\User;
use App\Services\ChatbotPelatihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perbaikan selektif UI sederhana Latih Model: konsistensi modal uji
 * per run_id, terakhir dilatih/diaktifkan terpisah, dan notifikasi
 * dataset berubah sejak pelatihan terakhir. Hanya tampilan.
 */
class LatihModelUiSederhanaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function statusDev2(): ChatbotModelStatus
    {
        $status = ChatbotModelStatus::ambil();
        $status->forceFill([
            'hash_model_aktif' => config('chatbot.dev2_hash'),
            'sumber_model' => 'dev2-arsip',
            'f1_aktif' => 0.9083,
            'kelas_aktif_json' => config('chatbot.dev2_kelas'),
            'sidik_terlatih' => config('chatbot.dev2_sidik_dataset'),
            'perubahan' => 0,
        ])->save();

        return $status->fresh();
    }

    private function isiData(): void
    {
        foreach (['harga_produk', 'jadwal', 'out_of_domain'] as $nama) {
            $i = ChatbotIntent::firstOrCreate(['nama_intent' => $nama]);
            for ($n = 1; $n <= 3; $n++) {
                ChatbotDataset::create(['id_intent' => $i->id_intent,
                    'teks_pertanyaan' => "$nama contoh $n",
                    'teks_hash' => ChatbotDataset::hashTeks("$nama contoh $n"),
                    'sumber_modul' => 'umum', 'status_validasi' => 'belum']);
            }
        }
    }

    private function runBerhasil(array $tambahan = []): ChatbotPelatihan
    {
        return ChatbotPelatihan::create(array_merge([
            'status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'aktif' => false,
            'run_id' => 'run-'.uniqid(), 'f1_baru' => 0.95,
            'kelas_json' => config('chatbot.dev2_kelas'),
            'jumlah_efektif' => 9, 'selesai_at' => now()->subDay(),
        ], $tambahan));
    }

    public function test_kondisi_awal_dev2_tanpa_riwayat_konsisten(): void
    {
        $this->withoutVite();
        $this->isiData();
        $status = $this->statusDev2();
        // Sidik dataset panel sama dengan sidik dataset model aktif.
        $status->forceFill(['sidik_terlatih' =>
            app(ChatbotPelatihanService::class)->ringkasan()['sidik']])->save();

        $this->actingAs($this->admin())->get('/admin/latih-model')->assertOk()
            ->assertSee('Chatbot sudah menggunakan data terbaru.')
            ->assertSee('Model bawaan')
            ->assertSee('Terakhir dilatih melalui panel')
            ->assertSee('Belum pernah')
            ->assertSee('Terakhir diaktifkan')
            ->assertSee('Tidak tercatat')
            ->assertSee('Belum ada riwayat pelatihan model.');
    }

    public function test_berhasil_belum_diaktifkan_terakhir_dilatih_dari_riwayat(): void
    {
        $this->withoutVite();
        $this->isiData();
        $this->statusDev2();
        $sidik = app(ChatbotPelatihanService::class)->ringkasan()['sidik'];
        $selesai = now()->subDays(2)->setTime(10, 30);
        $this->runBerhasil(['sidik_data' => $sidik, 'selesai_at' => $selesai]);

        $this->actingAs($this->admin())->get('/admin/latih-model')->assertOk()
            ->assertSee('Model baru berhasil dilatih. Uji terlebih dahulu sebelum digunakan.')
            ->assertSee($selesai->timezone(config('app.timezone'))->translatedFormat('d M Y H:i'))
            ->assertSee('Terakhir diaktifkan')
            ->assertSee('Tidak tercatat')
            ->assertSee('Gunakan Model Ini')
            ->assertDontSee('Dataset telah diperbarui sejak pelatihan terakhir.');
    }

    public function test_dataset_berubah_setelah_pelatihan_notifikasi_jujur(): void
    {
        $this->withoutVite();
        $this->isiData();
        $status = $this->statusDev2();
        $status->forceFill(['perubahan' => 2])->save();
        // Sidik kandidat berbeda dari sidik panel saat ini.
        $this->runBerhasil(['sidik_data' => 'v1:'.str_repeat('a', 64)]);

        $this->actingAs($this->admin())->get('/admin/latih-model')->assertOk()
            ->assertSee('Dataset telah diperbarui sejak pelatihan terakhir. Latih kembali model untuk mempelajari perubahan terbaru.')
            ->assertDontSee('Model baru berhasil dilatih. Uji terlebih dahulu sebelum digunakan.')
            ->assertDontSee('Chatbot sudah menggunakan data terbaru.');
    }

    public function test_prioritas_gagal_di_atas_notifikasi_dataset_berubah(): void
    {
        $this->withoutVite();
        $this->isiData();
        $this->statusDev2();
        $this->runBerhasil(['sidik_data' => 'v1:'.str_repeat('b', 64)]);
        ChatbotPelatihan::create(['status' => 'gagal', 'latih_status' => 'gagal',
            'aktivasi_status' => 'belum', 'run_id' => 'run-gagal']);

        $this->actingAs($this->admin())->get('/admin/latih-model')->assertOk()
            ->assertSee('Pelatihan model gagal. Silakan periksa detail kesalahan.')
            ->assertDontSee('Dataset telah diperbarui sejak pelatihan terakhir.');
    }

    public function test_hasil_uji_beridentitas_run_id_dan_js_membersihkan_saat_ganti_kandidat(): void
    {
        $this->withoutVite();
        $this->isiData();
        $this->statusDev2();
        $sidik = app(ChatbotPelatihanService::class)->ringkasan()['sidik'];
        $this->runBerhasil(['run_id' => 'run-a', 'sidik_data' => $sidik]);
        $this->runBerhasil(['run_id' => 'run-b', 'sidik_data' => $sidik]);

        $this->actingAs($this->admin())
            ->withSession(['hasil_uji' => ['run_id' => 'run-a',
                'jawaban' => 'Jawaban khusus kandidat A', 'intent' => 'jadwal',
                'confidence' => 0.99, 'sumber' => 'uji']])
            ->get('/admin/latih-model')->assertOk()
            // Jawaban benar dipertahankan untuk kandidat yang sama,
            // terikat run_id-nya; JS membersihkan saat kandidat berganti
            // (perilaku JS diuji di tests/js/uji-chatbot.test.mjs).
            ->assertSee('id="hasil-uji" data-run-id="run-a"', false)
            ->assertSee('Jawaban khusus kandidat A')
            ->assertSee('data-uji-run="run-b"', false)
            ->assertSee('bersihkanHasilUji', false);
    }
}
