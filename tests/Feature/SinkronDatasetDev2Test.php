<?php

namespace Tests\Feature;

use App\Models\ChatbotDataset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SinkronDatasetDev2Test extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/dev2-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($this->tmp);
        config([
            'database.default' => 'dev2_test',
            'database.connections.dev2_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'chatbot.dataset_dir' => base_path('chatbot/ml/data'),
            'chatbot.model_dir' => $this->tmp,
        ]);
        DB::statement('CREATE TABLE chatbot_intent (id_intent INTEGER PRIMARY KEY, nama_intent TEXT UNIQUE)');
        DB::statement('CREATE TABLE chatbot_pelatihan (status TEXT)');
        DB::statement('CREATE TABLE chatbot_model_status (id INTEGER PRIMARY KEY, perubahan INTEGER, perubahan_terakhir_at TEXT)');
        DB::statement('CREATE TABLE chatbot_dataset_pertanyaan (id_dataset INTEGER PRIMARY KEY, teks_hash TEXT UNIQUE, teks_pertanyaan TEXT, id_intent INTEGER, sumber_modul TEXT, status_validasi TEXT, created_at TEXT, updated_at TEXT)');
        foreach (['stok_bibit','status_pertumbuhan','jadwal','operasional','harga_produk','stok_produk','identifikasi_gejala','panduan_umum_penyakit','cara_memilih_bibit','panduan_perawatan','out_of_domain'] as $name) {
            DB::table('chatbot_intent')->insert(['nama_intent' => $name]);
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->tmp)) {
            File::deleteDirectory($this->tmp);
        }
        parent::tearDown();
    }

    public function test_pratinjau_penerapan_dan_pengulangan(): void
    {
        $table = 'chatbot_dataset_pertanyaan';
        $this->artisan('chatbot:sinkron-dev2')->assertSuccessful();
        $this->assertSame(0, DB::table($table)->count());
        $this->artisan('chatbot:sinkron-dev2 --terapkan')->assertSuccessful();
        $this->assertSame(3663, DB::table($table)->count());
        $this->assertSame(1256, DB::table($table)->where('sumber_modul', 'luar_domain')->count());
        $this->assertSame(3663, DB::table($table)->where('status_validasi', 'belum')->count());
        DB::table($table)->where('id_dataset', 1)->update(['status_validasi' => 'tervalidasi']);
        $this->artisan('chatbot:sinkron-dev2 --terapkan')->assertSuccessful();
        $this->assertSame('tervalidasi', DB::table($table)->where('id_dataset', 1)->value('status_validasi'));
        $this->assertCount(1, glob($this->tmp.'/app/private/sinkron-dev2/*.json'));
        $this->assertSame(0, DB::table('chatbot_pelatihan')->count());
    }

    public function test_tolak_data_tambahan_admin(): void
    {
        DB::table('chatbot_dataset_pertanyaan')->insert(['teks_pertanyaan' => 'Tambahan admin',
            'teks_hash' => ChatbotDataset::hashTeks('Tambahan admin'), 'id_intent' => 1,
            'status_validasi' => 'belum', 'sumber_modul' => 'pembibitan']);
        $this->artisan('chatbot:sinkron-dev2 --terapkan')->assertFailed();
        $this->assertSame(1, DB::table('chatbot_dataset_pertanyaan')->count());
    }

    public function test_kegagalan_insert_membatalkan_semua_batch(): void
    {
        DB::statement("CREATE TRIGGER gagal BEFORE INSERT ON chatbot_dataset_pertanyaan WHEN (SELECT COUNT(*) FROM chatbot_dataset_pertanyaan) >= 150 BEGIN SELECT RAISE(ABORT, 'gagal'); END");
        $this->artisan('chatbot:sinkron-dev2 --terapkan')->assertFailed();
        $this->assertSame(0, DB::table('chatbot_dataset_pertanyaan')->count());
    }
}
