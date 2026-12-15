<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Regresi temuan audit keamanan: login Google mobile harus memverifikasi ID token di server,
 * login API dan formulir kontak harus dibatasi laju, dan pesan kontak dibatasi panjangnya.
 */
class AuditKeamananTest extends TestCase
{
    use RefreshDatabase;

    private function klaim(array $ubah = []): array
    {
        return array_merge([
            'iss' => 'https://accounts.google.com', 'aud' => 'klien-mobile.apps.googleusercontent.com',
            'sub' => '1234567890', 'email' => 'korban@example.com', 'email_verified' => 'true',
            'name' => 'Korban', 'picture' => 'https://foto.example/a.jpg', 'exp' => (string) (time() + 600),
        ], $ubah);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'klien-web.apps.googleusercontent.com',
            'services.google.mobile_client_ids' => 'klien-mobile.apps.googleusercontent.com']);
        RateLimiter::clear('x');
    }

    public function test_tanpa_id_token_ditolak_walau_email_admin_diketahui(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin']);

        $this->postJson('/api/login/google', ['email' => 'admin@example.com', 'name' => 'x', 'google_id' => 'palsu'])
            ->assertStatus(422);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_token_palsu_dari_google_ditolak(): void
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_token'], 400)]);

        $this->postJson('/api/login/google', ['id_token' => 'palsu'])->assertStatus(401);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_audiens_salah_penerbit_salah_kedaluwarsa_dan_email_belum_terverifikasi_ditolak(): void
    {
        foreach ([['aud' => 'aplikasi-lain'], ['iss' => 'https://evil.example'], ['exp' => (string) (time() - 5)], ['email_verified' => 'false']] as $ubah) {
            Http::fake(['oauth2.googleapis.com/*' => Http::response($this->klaim($ubah), 200)]);
            $this->postJson('/api/login/google', ['id_token' => 'x'])->assertStatus(401);
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_token_sah_masuk_dan_memakai_email_dari_token_bukan_dari_klien(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin']);
        Http::fake(['oauth2.googleapis.com/*' => Http::response($this->klaim(), 200)]);

        $res = $this->postJson('/api/login/google', ['id_token' => 'sah', 'email' => 'admin@example.com'])->assertOk();

        $this->assertSame('korban@example.com', $res->json('data.user.email'));
        $this->assertSame('user', $res->json('data.user.role'));
        $this->assertNotEmpty($res->json('data.token'));
        $this->assertDatabaseMissing('users', ['email' => 'korban@example.com', 'role' => 'admin']);
    }

    public function test_gagal_tertutup_bila_client_id_belum_dikonfigurasi(): void
    {
        config(['services.google.client_id' => null, 'services.google.mobile_client_ids' => null]);
        Http::fake(['oauth2.googleapis.com/*' => Http::response($this->klaim(), 200)]);

        $this->postJson('/api/login/google', ['id_token' => 'sah'])->assertStatus(503);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_api_dibatasi_laju_terhadap_tebak_kata_sandi(): void
    {
        $kode = [];
        for ($i = 0; $i < 12; $i++) {
            $kode[] = $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.1'])
                ->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'salah'.$i])
                ->status();
        }
        $this->assertContains(429, $kode);
    }

    public function test_pesan_kontak_dibatasi_panjang_dan_laju(): void
    {
        $dasar = ['nama' => 'uji', 'email' => 'a@example.com', 'no_hp' => '0812'];
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.2'])
            ->postJson('/api/kontak', $dasar + ['pesan' => str_repeat('x', 2001)])
            ->assertStatus(422);

        $kode = [];
        for ($i = 0; $i < 12; $i++) {
            $kode[] = $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.2'])
                ->postJson('/api/kontak', $dasar + ['pesan' => 'halo'])
                ->status();
        }
        $this->assertContains(429, $kode);
    }
}
