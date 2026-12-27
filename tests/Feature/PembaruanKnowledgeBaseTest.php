<?php

namespace Tests\Feature;

use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use Database\Seeders\ChatbotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClassConstant;
use Tests\TestCase;

/** Seeder memperbarui knowledge base bawaan yang lama, tetapi tidak menimpa hasil edit admin. */
class PembaruanKnowledgeBaseTest extends TestCase
{
    use RefreshDatabase;

    private const INTENT = ['cara_memilih_bibit', 'panduan_perawatan', 'panduan_umum_penyakit', 'identifikasi_gejala'];

    private function kb(string $intent): ChatbotKnowledgeBase
    {
        return ChatbotKnowledgeBase::where('id_intent', ChatbotIntent::where('nama_intent', $intent)->value('id_intent'))->firstOrFail();
    }

    private function jawabanBaru(string $intent): string
    {
        return implode("\n", json_decode(file_get_contents(base_path('chatbot/service/knowledge_id.json')), true)[$intent]);
    }

    public function test_isi_awal_sama_dengan_berkas_dan_tidak_terdaftar_sebagai_versi_lama(): void
    {
        $this->seed(ChatbotSeeder::class);
        $lama = (new ReflectionClassConstant(ChatbotSeeder::class, 'HASH_SEBELUM_DICOCOKKAN'))->getValue();
        foreach (self::INTENT as $intent) {
            $this->assertSame($this->jawabanBaru($intent), $this->kb($intent)->jawaban);
            $this->assertNotContains(hash('sha256', $this->jawabanBaru($intent)), $lama[$intent]);
        }
    }

    public function test_teks_bawaan_lama_diperbarui_dan_edit_admin_dipertahankan(): void
    {
        $this->seed(ChatbotSeeder::class);

        // Hash teks yang diubah admin tidak dikenal, jadi harus dibiarkan.
        $edit = $this->kb('panduan_perawatan');
        $edit->update(['jawaban' => $edit->jawaban."\nCatatan admin."]);

        $lama = $this->kb('cara_memilih_bibit');
        $lama->update(['jawaban' => file_get_contents(base_path('tests/Fixtures/kb_bibit_sebelum_dicocokkan.txt'))]);

        $this->seed(ChatbotSeeder::class);

        $this->assertStringEndsWith('Catatan admin.', $edit->fresh()->jawaban);
        $this->assertSame($this->jawabanBaru('cara_memilih_bibit'), $lama->fresh()->jawaban);
    }
}
