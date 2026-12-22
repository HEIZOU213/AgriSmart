<?php
namespace Tests\Feature;

use App\Models\Bibit;
use App\Models\ChatbotPelatihan;
use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Models\User;
use Database\Seeders\ChatbotAkunUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Perbaikan Uji Chatbot admin: token sementara atas akun pekebun khusus
 * uji (konfigurasi server, penanda is_akun_uji_chatbot) berisi data
 * contoh terisolasi (is_data_uji), bukan token admin dan bukan data
 * pekebun asli. Admin tetap tidak berhak atas endpoint data chatbot.
 */
class UjiChatbotAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $akunUji;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.latih_url' => 'https://latih.example.test/internal/latih',
            'chatbot.latih_token' => 'token-latih-uji',
            'chatbot.latih_hmac_secret' => 'rahasia-latih-uji']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->akunUji = (new ChatbotAkunUjiSeeder)->run();
        config(['chatbot.uji_user_id' => $this->akunUji->id]);
        ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'run_id' => 'run-uji', 'hash_model' => 'hash-uji']);
    }

    private function uji(string $pertanyaan = 'Durian Musang King yang dijual sekarang harganya berapa?')
    {
        return $this->actingAs($this->admin)->post(route('admin.latih-model.uji'),
            ['run_id' => 'run-uji', 'pertanyaan' => $pertanyaan]);
    }

    public function test_token_atas_akun_uji_audit_admin_pertanyaan_dan_token_dihapus(): void
    {
        $pemilikToken = null;
        $kedaluwarsa = null;
        Http::fake(function ($req) use (&$pemilikToken, &$kedaluwarsa) {
            $body = json_decode($req->body(), true);
            $tokenId = (int) explode('|', $body['token_pengguna'])[0];
            $baris = DB::table('personal_access_tokens')->where('id', $tokenId)->first();
            $pemilikToken = (int) $baris->tokenable_id;
            $kedaluwarsa = $baris->expires_at;
            $this->assertSame(['chatbot'], json_decode($baris->abilities, true));

            return Http::response(['jawaban' => 'Harga contoh Rp 95.000', 'intent' => 'harga_produk',
                'confidence' => 0.9985, 'sumber' => 'data', 'hash_model' => 'hash-uji'], 200);
        });

        $this->uji()->assertRedirect()->assertSessionHas('hasil_uji', function ($hasil) {
            return $hasil['run_id'] === 'run-uji'
                && $hasil['pertanyaan'] === 'Durian Musang King yang dijual sekarang harganya berapa?'
                && $hasil['intent'] === 'harga_produk';
        });
        $this->assertSame($this->akunUji->id, $pemilikToken, 'token harus milik akun uji, bukan admin');
        $this->assertNotNull($kedaluwarsa);
        $this->assertTrue(now()->addMinutes(6)->greaterThan($kedaluwarsa));
        $this->assertSame(0, DB::table('personal_access_tokens')->where('name', 'chatbot-uji-kandidat')->count());
        $this->assertDatabaseHas('chatbot_audit_model', ['peristiwa' => 'uji',
            'run_id' => 'run-uji', 'pelaku' => $this->admin->id]);
    }

    public function test_konteks_tidak_tersedia_atau_invalid_berhenti_sebelum_token_dan_http(): void
    {
        $pekebunAsli = User::factory()->create(['role' => 'pekebun']);
        foreach ([null, '', 'bukan-angka', 999999, $pekebunAsli->id, $this->admin->id] as $id) {
            config(['chatbot.uji_user_id' => $id]);
            Http::fake();
            $this->uji()->assertSessionHasErrors('uji');
            Http::assertNothingSent();
            $this->assertSame(0, DB::table('personal_access_tokens')->count(),
                'tidak boleh ada token untuk konfigurasi '.var_export($id, true));
        }
    }

    public function test_api_gagal_pesan_ramah_tanpa_internal_dan_token_tetap_dihapus(): void
    {
        Http::fake(fn () => throw new ConnectionException('koneksi ke 10.0.0.9:5010 token=rahasia gagal'));
        $respons = $this->uji();
        $respons->assertSessionHasErrors('uji');
        $pesan = session('errors')->first('uji');
        $this->assertStringNotContainsString('10.0.0.9', $pesan);
        $this->assertStringNotContainsString('rahasia', $pesan);
        $this->assertSame('Durian Musang King yang dijual sekarang harganya berapa?',
            session('_old_input.pertanyaan'));
        $this->assertSame(0, DB::table('personal_access_tokens')->where('name', 'chatbot-uji-kandidat')->count());
    }

    public function test_endpoint_akun_uji_hanya_data_contoh_dan_pekebun_asli_tidak_melihatnya(): void
    {
        // Data nyata pekebun asli yang tidak boleh bocor ke konteks uji.
        $asli = User::factory()->create(['role' => 'pekebun', 'name' => 'Pekebun Asli']);
        $kategori = KategoriProduk::where('slug', 'buah-durian')->firstOrFail();
        Produk::create(['user_id' => $asli->id, 'kategori_produk_id' => $kategori->id,
            'nama_produk' => 'Durian Musang King Asli', 'harga' => 150000,
            'satuan' => 'kg', 'stok' => 10, 'tipe_produk' => 'ready_stock']);
        Bibit::create(['user_id' => $asli->id, 'kode_bibit' => 'ASLI-001',
            'nama_varietas' => 'Musang King', 'jumlah' => 7, 'status' => 'aktif', 'kondisi' => 'sehat']);

        $tokenUji = $this->akunUji->createToken('uji', ['chatbot'], now()->addMinutes(5))->plainTextToken;
        $h = ['Authorization' => 'Bearer '.$tokenUji];

        $produk = $this->getJson('/api/chatbot/produk?q=Musang+King', $h)->assertOk()->json('data.produk');
        $this->assertCount(1, $produk);
        $this->assertSame('[UJI] Durian Musang King Contoh', $produk[0]['nama_produk']);
        $this->assertEquals(95000, $produk[0]['harga']);
        $this->assertSame(50, $produk[0]['stok']);

        $bibit = $this->getJson('/api/chatbot/bibit', $h)->assertOk()->json('data');
        $this->assertSame(80, $bibit['total_semua']); // 25+40+15 contoh, tanpa 7 milik pekebun asli
        $pohon = $this->getJson('/api/chatbot/pertumbuhan', $h)->assertOk()->json('data');
        $this->assertSame(3, $pohon['total_pohon']);
        $this->assertSame(1, $pohon['per_fase']['produktif']);
        $jadwal = $this->getJson('/api/chatbot/jadwal?kata=pupuk,pemupukan', $h)->assertOk()->json('data');
        $this->assertGreaterThanOrEqual(2, $jadwal['jumlah_total']);
        $ops = $this->getJson('/api/chatbot/operasional', $h)->assertOk()->json('data');
        $this->assertEquals(120, $ops['panen']['kg_bulan_ini']);
        $this->assertEquals(1250000, $ops['biaya']['total_bulan_ini']);

        // Pekebun asli: produk contoh tidak muncul, datanya sendiri utuh.
        $this->app['auth']->forgetGuards();
        $tokenAsli = $asli->createToken('asli', ['chatbot'], now()->addMinutes(5))->plainTextToken;
        $ha = ['Authorization' => 'Bearer '.$tokenAsli];
        $produkAsli = $this->getJson('/api/chatbot/produk?q=Musang+King', $ha)->assertOk()->json('data.produk');
        $this->assertCount(1, $produkAsli);
        $this->assertSame('Durian Musang King Asli', $produkAsli[0]['nama_produk']);
        $this->assertSame(7, $this->getJson('/api/chatbot/bibit', $ha)->json('data.total_semua'));
    }

    public function test_data_contoh_tersembunyi_dari_marketplace_statistik_dan_transaksi(): void
    {
        $dummy = Produk::termasukDataUji()->where('nama_produk', 'like', '%Musang King Contoh%')->firstOrFail();
        $this->assertNull(Produk::find($dummy->id), 'checkout/keranjang tidak boleh menemukan produk contoh');
        $this->assertSame(0, Produk::count());
        $this->assertSame(0, Bibit::count());
        $this->assertSame(0, User::bukanAkunUjiChatbot()->where('role', 'pekebun')->count());
        // Seeder idempoten: tidak menggandakan akun/data contoh.
        (new ChatbotAkunUjiSeeder)->run();
        $this->assertSame(1, User::where('is_akun_uji_chatbot', true)->count());
        $this->assertSame(2, Produk::hanyaDataUji()->count());
        $this->assertSame(3, Bibit::hanyaDataUji()->count());
    }

    public function test_admin_tetap_403_dan_token_kedaluwarsa_401(): void
    {
        $tokenAdmin = $this->admin->createToken('admin', ['chatbot'], now()->addMinutes(5))->plainTextToken;
        $this->getJson('/api/chatbot/mapping', ['Authorization' => 'Bearer '.$tokenAdmin])->assertForbidden();
        $this->getJson('/api/chatbot/produk', ['Authorization' => 'Bearer '.$tokenAdmin])->assertForbidden();
        $this->getJson('/api/chatbot/bibit', ['Authorization' => 'Bearer '.$tokenAdmin])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $kedaluwarsa = $this->akunUji->createToken('lama', ['chatbot'], now()->subMinute())->plainTextToken;
        $this->getJson('/api/chatbot/produk', ['Authorization' => 'Bearer '.$kedaluwarsa])->assertUnauthorized();
    }

    public function test_widget_pekebun_tetap_token_sendiri_dan_dihapus(): void
    {
        $asli = User::factory()->create(['role' => 'pekebun']);
        config(['chatbot.url' => 'http://127.0.0.1:5000']);
        $pemilik = null;
        Http::fake(function ($req) use (&$pemilik) {
            $token = str_replace('Bearer ', '', $req->header('Authorization')[0]);
            $pemilik = (int) DB::table('personal_access_tokens')
                ->where('id', (int) explode('|', $token)[0])->value('tokenable_id');

            return Http::response(['jawaban' => 'ok', 'intent' => 'jadwal', 'sumber' => 'data',
                'confidence' => 0.9, 'fallback' => false], 200);
        });
        $this->actingAs($asli)->postJson('/portal/asisten/pesan', ['pesan' => 'jadwal pemupukan'])
            ->assertOk();
        $this->assertSame($asli->id, $pemilik);
        $this->assertSame(0, DB::table('personal_access_tokens')->where('name', 'chatbot-sementara')->count());
    }

    public function test_modal_menampilkan_pertanyaan_data_contoh_dan_pisah_error(): void
    {
        $this->withoutVite();
        $this->actingAs($this->admin)
            ->withSession(['hasil_uji' => ['run_id' => 'run-uji',
                'pertanyaan' => 'Durian Musang King harganya berapa?',
                'jawaban' => 'Maaf, data gagal diambil.', 'intent' => 'harga_produk',
                'confidence' => 0.9985, 'sumber' => 'error']])
            ->get('/admin/latih-model')->assertOk()
            ->assertSee('Pertanyaan Anda')
            ->assertSee('Durian Musang King harganya berapa?')
            ->assertSee('data contoh')
            ->assertSee('Klasifikasi pertanyaan berhasil')
            ->assertSee('bukan kegagalan pengenalan pertanyaan')
            ->assertSee('id="hasil-uji" data-run-id="run-uji"', false)
            ->assertSee('bersihkanHasilUji', false);
    }
}
