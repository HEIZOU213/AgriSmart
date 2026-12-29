<?php
namespace Tests\Feature;

use App\Models\Bibit;
use App\Models\KategoriProduk;
use App\Models\MonitoringPertumbuhan;
use App\Models\PohonDurian;
use App\Models\Produk;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\ChatbotAkunUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * Perbaikan selektif v2 Uji Chatbot admin: perlindungan akun/data asli
 * pada seeder (fail-closed, transaksi), flag tidak mass-assignable,
 * akun uji tidak dapat login manusia, token uji efektif baca-saja di
 * backend, dan modal tanpa pertanyaan dobel/Markdown mentah.
 */
class UjiChatbotAdminV2Test extends TestCase
{
    use RefreshDatabase;

    private function penggunaAsli(array $atribut = []): User
    {
        return User::factory()->create($atribut + [
            'role' => 'pekebun', 'name' => 'Pekebun Asli',
            'username' => 'pekebun_asli', 'email' => 'asli@example.test',
            'password' => Hash::make('kata-sandi-asli')]);
    }

    public function test_benturan_username_akun_asli_membatalkan_tanpa_mengubah(): void
    {
        $asli = $this->penggunaAsli(['username' => ChatbotAkunUjiSeeder::USERNAME]);
        $sebelum = $asli->fresh()->getAttributes();

        try {
            (new ChatbotAkunUjiSeeder)->run();
            $this->fail('seeder harus batal saat username dipakai akun asli');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('dibatalkan', $e->getMessage());
        }
        $this->assertSame($sebelum, $asli->fresh()->getAttributes(), 'akun asli tidak boleh berubah');
        $this->assertFalse((bool) $asli->fresh()->is_akun_uji_chatbot);
        $this->assertSame(0, Produk::termasukDataUji()->count(), 'rollback: tidak ada data sebagian');
    }

    public function test_benturan_email_akun_asli_membatalkan_tanpa_mengubah(): void
    {
        $asli = $this->penggunaAsli(['email' => ChatbotAkunUjiSeeder::EMAIL]);
        $sebelum = $asli->fresh()->getAttributes();

        $this->expectException(RuntimeException::class);
        try {
            (new ChatbotAkunUjiSeeder)->run();
        } finally {
            $this->assertSame($sebelum, $asli->fresh()->getAttributes());
            $this->assertSame(1, User::count());
        }
    }

    public function test_benturan_kode_bibit_dan_pohon_asli_rollback_utuh(): void
    {
        $asli = $this->penggunaAsli();
        $bibit = Bibit::create(['user_id' => $asli->id, 'kode_bibit' => 'UJI-BBT-001',
            'nama_varietas' => 'Musang King Asli', 'jumlah' => 99, 'status' => 'aktif', 'kondisi' => 'sehat']);
        $sebelum = $bibit->fresh()->getAttributes();

        try {
            (new ChatbotAkunUjiSeeder)->run();
            $this->fail('seeder harus batal saat kode bibit bertabrakan');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('bertabrakan', $e->getMessage());
        }
        $this->assertSame($sebelum, $bibit->fresh()->getAttributes(), 'bibit asli tidak ditimpa');
        // Rollback utuh: akun uji dan baris contoh lain tidak tertinggal.
        $this->assertSame(0, User::where('is_akun_uji_chatbot', true)->count());
        $this->assertSame(0, Produk::termasukDataUji()->count());
        $this->assertSame(1, Bibit::termasukDataUji()->count());

        // Pohon asli berkode sama juga membatalkan.
        $bibit->delete();
        $pohon = PohonDurian::create(['user_id' => $asli->id, 'kode_pohon' => 'UJI-PHN-002',
            'nama_varietas' => 'Bawor Asli', 'fase' => 'produktif', 'kondisi' => 'sehat']);
        $sebelumPohon = $pohon->fresh()->getAttributes();
        try {
            (new ChatbotAkunUjiSeeder)->run();
            $this->fail('seeder harus batal saat kode pohon bertabrakan');
        } catch (RuntimeException) {
        }
        $this->assertSame($sebelumPohon, $pohon->fresh()->getAttributes());
        $this->assertSame(0, User::where('is_akun_uji_chatbot', true)->count());
    }

    public function test_kategori_lama_tidak_diubah_dan_idempoten_tanggal_berbeda(): void
    {
        $kategori = KategoriProduk::firstOrCreate(['slug' => 'buah-durian'],
            ['nama_kategori' => 'Buah Durian']);
        $kategori->update(['nama_kategori' => 'Buah Durian Asli']);
        $akun = (new ChatbotAkunUjiSeeder)->run();
        $this->assertSame('Buah Durian Asli', $kategori->fresh()->nama_kategori,
            'atribut kategori lama tidak boleh diperbarui seeder');
        $jumlah = fn () => [
            User::where('is_akun_uji_chatbot', true)->count(),
            Produk::hanyaDataUji()->count(), Bibit::hanyaDataUji()->count(),
            PohonDurian::hanyaDataUji()->count(), MonitoringPertumbuhan::hanyaDataUji()->count()];
        $awal = $jumlah();

        // Pengulangan pada tanggal berbeda: baris yang sama, tanggal segar.
        Carbon::setTestNow(now()->addDays(40));
        try {
            $lagi = (new ChatbotAkunUjiSeeder)->run();
            $this->assertSame($akun->id, $lagi->id);
            $this->assertSame($awal, $jumlah(), 'tidak ada baris contoh ganda');
            $this->assertSame(now()->subDays(7)->toDateString(),
                MonitoringPertumbuhan::hanyaDataUji()->first()->tanggal->toDateString());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_flag_tidak_mass_assignable_dari_input_biasa(): void
    {
        $asli = $this->penggunaAsli();
        $kategori = KategoriProduk::firstOrCreate(['slug' => 'buah-durian'],
            ['nama_kategori' => 'Buah Durian']);
        $produk = Produk::create(['user_id' => $asli->id, 'kategori_produk_id' => $kategori->id,
            'nama_produk' => 'Durian Asli', 'harga' => 100000, 'satuan' => 'kg', 'stok' => 5,
            'tipe_produk' => 'ready_stock', 'is_data_uji' => true]);
        $this->assertFalse((bool) $produk->fresh()->is_data_uji);
        $bibit = Bibit::create(['user_id' => $asli->id, 'kode_bibit' => 'ASLI-9',
            'nama_varietas' => 'Bawor', 'jumlah' => 3, 'status' => 'aktif',
            'kondisi' => 'sehat', 'is_data_uji' => true]);
        $this->assertFalse((bool) $bibit->fresh()->is_data_uji);
        $pengguna = User::create(['name' => 'Penyusup', 'username' => 'penyusup',
            'email' => 'penyusup@example.test', 'password' => Hash::make('rahasia-kuat'),
            'role' => 'pekebun', 'is_akun_uji_chatbot' => true]);
        $this->assertFalse((bool) $pengguna->fresh()->is_akun_uji_chatbot);
        $asli->update(['is_akun_uji_chatbot' => true]);
        $this->assertFalse((bool) $asli->fresh()->is_akun_uji_chatbot);
    }

    public function test_akun_uji_tidak_bisa_login_manusia_jalur_apa_pun(): void
    {
        $akunUji = (new ChatbotAkunUjiSeeder)->run();
        // Beri kata sandi diketahui untuk membuktikan penolakan bukan
        // sekadar kata sandi acak yang tidak diketahui manusia.
        $akunUji->forceFill(['password' => Hash::make('kata-sandi-diketahui')])->save();

        $this->post('/login', ['email' => ChatbotAkunUjiSeeder::USERNAME,
            'password' => 'kata-sandi-diketahui'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login-otp', ['email' => ChatbotAkunUjiSeeder::EMAIL,
            'password' => 'kata-sandi-diketahui'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull($akunUji->fresh()->otp);

        $this->postJson('/api/login', ['email' => ChatbotAkunUjiSeeder::EMAIL,
            'password' => 'kata-sandi-diketahui'])->assertUnauthorized();
        $this->assertSame(0, DB::table('personal_access_tokens')->count());

        // Pemulihan password: OTP tidak dibuat, kata sandi tidak berubah.
        $hashSebelum = $akunUji->fresh()->password;
        $this->post('/forgot-password', ['email' => ChatbotAkunUjiSeeder::EMAIL]);
        $this->assertNull($akunUji->fresh()->otp);
        $this->withSession(['can_reset_password' => true,
            'reset_email' => ChatbotAkunUjiSeeder::EMAIL])
            ->post('/reset-password', ['password' => 'kata-sandi-baru-kuat',
                'password_confirmation' => 'kata-sandi-baru-kuat']);
        $this->assertSame($hashSebelum, $akunUji->fresh()->password);
    }

    public function test_token_uji_efektif_hanya_chatbot_baca_saja(): void
    {
        $akunUji = (new ChatbotAkunUjiSeeder)->run();
        config(['chatbot.uji_user_id' => $akunUji->id]);
        $token = $akunUji->createToken('uji', ['chatbot'], now()->addMinutes(5))->plainTextToken;
        $h = ['Authorization' => 'Bearer '.$token];

        $this->getJson('/api/chatbot/produk', $h)->assertOk();
        // Operasi tulis dan endpoint di luar chatbot ditolak backend.
        $this->postJson('/api/petani/produk/store', [], $h)->assertForbidden();
        $this->deleteJson('/api/petani/produk/1', [], $h)->assertForbidden();
        $this->getJson('/api/petani/dashboard', $h)->assertForbidden();
        // Route tulis chatbot memang tidak ada (405) — yang penting
        // token uji tidak dapat menulis lewat jalur mana pun.
        $this->assertContains($this->postJson('/api/chatbot/produk', [], $h)->status(), [403, 405]);

        // Bahkan token ber-abilities '*' milik akun uji dibatasi sama.
        $this->app['auth']->forgetGuards();
        $tokenBintang = $akunUji->createToken('bintang', ['*'], now()->addMinutes(5))->plainTextToken;
        $hb = ['Authorization' => 'Bearer '.$tokenBintang];
        $this->postJson('/api/petani/produk/store', [], $hb)->assertForbidden();
        $this->getJson('/api/chatbot/produk', $hb)->assertOk();
    }

    public function test_endpoint_fase_dan_status_siap_tanam_relevan(): void
    {
        $akunUji = (new ChatbotAkunUjiSeeder)->run();
        config(['chatbot.uji_user_id' => $akunUji->id]);
        $token = $akunUji->createToken('uji', ['chatbot'], now()->addMinutes(5))->plainTextToken;
        $h = ['Authorization' => 'Bearer '.$token];

        $bibit = $this->getJson('/api/chatbot/bibit?status=siap_tanam', $h)->assertOk()->json('data');
        $this->assertSame(25, $bibit['total_semua'], 'siap tanam saja, bukan total 80');
        $this->assertSame('siap_tanam', $bibit['status_dipilih']);

        $pohon = $this->getJson('/api/chatbot/pertumbuhan?fase=produktif', $h)->assertOk()->json('data');
        $this->assertSame('produktif', $pohon['fase_dipilih']);
        $this->assertSame(1, $pohon['jumlah_fase_dipilih']);
        $this->assertSame(3, $pohon['total_pohon']);
    }

    public function test_modal_pertanyaan_tidak_dobel_dan_markdown_dirapikan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->withoutVite();
        $respons = $this->actingAs($admin)
            ->withSession(['hasil_uji' => ['run_id' => 'run-uji',
                'pertanyaan' => 'Durian Musang King harganya berapa?',
                'jawaban' => "## Harga\nAda **1 produk**: [UJI] Musang King **Rp 95.000**/kg <script>alert(1)</script>",
                'intent' => 'harga_produk', 'confidence' => 0.9985, 'sumber' => 'data']])
            ->get('/admin/latih-model')->assertOk();
        $html = $respons->getContent();
        $this->assertSame(1, substr_count($html, 'Durian Musang King harganya berapa?'),
            'pertanyaan tampil sekali (di hasil), textarea kosong');
        $respons->assertSee('Rp 95.000')->assertDontSee('**Rp')->assertDontSee('## Harga')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('data contoh')->assertSee('Detail Hasil Pengujian');
    }
}
