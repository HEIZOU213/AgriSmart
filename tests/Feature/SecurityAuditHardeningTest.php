<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\KategoriEdukasi;
use App\Models\KategoriProduk;
use App\Models\KontenEdukasi;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityAuditHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_login_rejects_unverified_or_forged_payload(): void
    {
        config(['services.google.client_id' => 'test-client-id.apps.googleusercontent.com']);

        // Attacker sends forged email/google_id without id_token -> rejected with 422
        $this->postJson('/api/login/google', [
            'email' => 'victim@example.com',
            'google_id' => '123456',
            'name' => 'Attacker',
        ])->assertStatus(422);

        // Wrong aud from Google tokeninfo -> rejected with 401
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'other-app-client-id.apps.googleusercontent.com',
                'iss' => 'https://accounts.google.com',
                'exp' => time() + 3600,
                'email_verified' => 'true',
                'email' => 'victim@example.com',
                'sub' => 'sub-123',
            ], 200),
        ]);

        $this->postJson('/api/login/google', ['id_token' => 'fake-token'])->assertStatus(401);
    }

    public function test_google_login_rejects_admin_and_accepts_verified_user(): void
    {
        config(['services.google.client_id' => 'test-client-id.apps.googleusercontent.com']);

        User::factory()->create([
            'email' => 'admin@agrismart.test',
            'role' => 'admin',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::sequence()
                ->push([
                    'aud' => 'test-client-id.apps.googleusercontent.com',
                    'iss' => 'https://accounts.google.com',
                    'exp' => time() + 3600,
                    'email_verified' => 'true',
                    'email' => 'admin@agrismart.test',
                    'sub' => 'admin-sub',
                    'name' => 'Admin',
                ], 200)
                ->push([
                    'aud' => 'test-client-id.apps.googleusercontent.com',
                    'iss' => 'https://accounts.google.com',
                    'exp' => time() + 3600,
                    'email_verified' => 'true',
                    'email' => 'buyer@agrismart.test',
                    'sub' => 'buyer-sub',
                    'name' => 'Pembeli Baru',
                ], 200),
        ]);

        // Admin blocked
        $this->postJson('/api/login/google', ['id_token' => 'admin-token'])->assertStatus(403);

        // Verified user allowed
        $res = $this->postJson('/api/login/google', ['id_token' => 'buyer-token']);
        $res->assertOk()->assertJsonPath('success', true);
        $this->assertNotEmpty($res->json('data.token'));
        $this->assertDatabaseHas('users', [
            'email' => 'buyer@agrismart.test',
            'role' => 'user',
        ]);
    }

    public function test_public_product_api_hides_seller_secrets_and_private_fields(): void
    {
        $seller = User::factory()->create([
            'role' => 'pekebun',
            'email' => 'secret-seller@example.com',
            'no_telepon' => '081234567890',
            'nama_bank' => 'BRI',
            'no_rekening' => '1234-5678-9012',
            'no_dana' => '081299998888',
            'otp' => '654321',
            'midtrans_server_key' => 'SB-Mid-server-SECRETKEY',
            'provider_id' => 'google-secret-sub',
            'saldo' => 5000000,
        ]);

        $kategori = KategoriProduk::firstOrCreate(
            ['slug' => 'buah-durian'],
            ['nama_kategori' => 'Buah Durian']
        );

        $produk = Produk::create([
            'user_id' => $seller->id,
            'kategori_produk_id' => $kategori->id,
            'nama_produk' => 'Durian Musang King',
            'harga' => 150000,
            'stok' => 10,
        ]);

        $indexRes = $this->getJson('/api/produk')->assertOk();
        $userPayload = $indexRes->json('data.0.user');

        $this->assertEquals($seller->name, $userPayload['name']);
        foreach (['otp', 'otp_expires_at', 'midtrans_server_key', 'provider_id', 'saldo', 'email', 'no_rekening', 'no_dana', 'no_telepon', 'password'] as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $userPayload);
        }

        $showRes = $this->getJson("/api/produk/{$produk->id}")->assertOk();
        $showUser = $showRes->json('data.user');
        foreach (['otp', 'midtrans_server_key', 'provider_id', 'saldo', 'email', 'no_rekening', 'no_dana', 'no_telepon'] as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $showUser);
        }
    }

    public function test_checkout_calculates_ongkir_server_side_ignoring_tampered_client_values(): void
    {
        $pekebun = User::factory()->create([
            'role' => 'pekebun',
            'alamat' => 'Desa Selat Baru, Kec. Bantan, Bengkalis',
        ]);
        $konsumen = User::factory()->create(['role' => 'user']);
        $kategori = KategoriProduk::firstOrCreate(
            ['slug' => 'olahan-durian'],
            ['nama_kategori' => 'Olahan Durian']
        );
        $produk = Produk::create([
            'user_id' => $pekebun->id,
            'kategori_produk_id' => $kategori->id,
            'nama_produk' => 'Lempuk Durian',
            'harga' => 50000,
            'stok' => 20,
        ]);

        // Cross-kecamatan delivery (seller in Bantan, buyer in Bengkalis) + 6 units => base 15000 + extra 2000 = 17000
        // Client tries to tamper ongkir = 0 and shipping_cost = -50000
        $res = $this->actingAs($konsumen)->postJson('/api/checkout', [
            'alamat_pengiriman' => 'Jl. Sudirman, Kec. Bengkalis, Pulau Bengkalis',
            'shipping_type' => 'delivery',
            'payment_method' => 'cod',
            'ongkir' => 0,
            'shipping_cost' => -50000,
            'items' => [
                ['product_id' => $produk->id, 'quantity' => 6],
            ],
        ]);

        $res->assertOk();
        $orderId = $res->json('data.0.id');
        $order = Pesanan::findOrFail($orderId);
        $this->assertEquals(17000, (int) $order->ongkir);
        $this->assertEquals(317000, (int) $order->total_harga);
    }

    public function test_iot_upload_requires_matching_pin_for_unowned_device(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        $unowned = Device::create([
            'serial_number' => 'SN-LOCKED-01',
            'pin_code' => '998877',
            'user_id' => null,
        ]);

        // Wrong PIN attempt in batch upload must NOT claim the device or overwrite pin_code
        $this->actingAs($pekebun)->post('/layanan/devices/upload', [
            'batch_text' => "SN-LOCKED-01,000000,Kebun Curian",
        ])->assertRedirect(route('layanan.index'));

        $unowned->refresh();
        $this->assertNull($unowned->user_id);
        $this->assertEquals('998877', $unowned->pin_code);

        // Matching PIN succeeds
        $this->actingAs($pekebun)->post('/layanan/devices/upload', [
            'batch_text' => "SN-LOCKED-01,998877,Kebun Sah",
        ])->assertRedirect(route('layanan.index'));

        $unowned->refresh();
        $this->assertEquals($pekebun->id, $unowned->user_id);
        $this->assertEquals('Kebun Sah', $unowned->name);
    }

    public function test_google_mobile_code_exchange_is_single_use(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $code = str_repeat('a', 48);
        Cache::put("google_mobile_code:{$code}", $user->id, now()->addMinutes(3));

        $first = $this->postJson('/api/auth/google/exchange-code', ['code' => $code]);
        $first->assertOk()->assertJsonPath('success', true);
        $this->assertNotEmpty($first->json('data.token'));

        // Reusing same code must fail
        $this->postJson('/api/auth/google/exchange-code', ['code' => $code])->assertStatus(401);
    }

    public function test_html_sanitizer_strips_xss_and_edukasi_page_renders_safely(): void
    {
        $dirty = '<p>Teks <strong>Aman</strong></p><script>alert(1)</script><img src=x onerror="alert(2)"><a href="javascript:alert(3)">Klik</a><iframe src="https://evil.test"></iframe>';
        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<p>Teks <strong>Aman</strong></p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);

        $author = User::factory()->create(['role' => 'admin']);
        $kat = KategoriEdukasi::create(['nama_kategori' => 'Budidaya', 'slug' => 'budidaya']);
        $edukasi = KontenEdukasi::create([
            'user_id' => $author->id,
            'kategori_edukasi_id' => $kat->id,
            'judul' => 'Artikel Uji',
            'slug' => 'artikel-uji',
            'isi_konten' => $dirty,
            'tipe_konten' => 'artikel',
        ]);

        $res = $this->get(route('edukasi.show', $edukasi->slug));
        $res->assertOk();
        $res->assertDontSee('<script>alert(1)</script>', false);
        $res->assertDontSee('onerror="alert(2)"', false);
    }

    public function test_chat_show_uses_safe_escaping_and_data_attributes(): void
    {
        $buyer = User::factory()->create(['role' => 'user']);
        $seller = User::factory()->create([
            'role' => 'pekebun',
            'name' => "Pekebun';alert(1);//",
        ]);

        $res = $this->actingAs($buyer)->get(route('chat.show', $seller->id));
        $res->assertOk();
        $res->assertSee('const esc = s =>', false);
        $res->assertSee('btn-reply-msg', false);
        $res->assertDontSee("onclick=\"triggerReply(", false);
        $res->assertDontSee("Pekebun';alert(1);//", false);
    }

    public function test_csp_header_uses_nonce_without_unsafe_inline_in_script_src(): void
    {
        $res = $this->get('/login');
        $csp = (string) $res->headers->get('Content-Security-Policy');

        $this->assertNotEmpty($csp);
        preg_match("/script-src[^;]+/", $csp, $matches);
        $scriptSrc = $matches[0] ?? '';
        $this->assertStringContainsString("'nonce-", $scriptSrc);
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptSrc);
    }

    public function test_forgot_password_returns_same_response_for_existing_and_non_existing_emails(): void
    {
        $existing = User::factory()->create(['email' => 'ada@example.com']);

        $resExisting = $this->post('/forgot-password', ['email' => 'ada@example.com']);
        $resMissing = $this->post('/forgot-password', ['email' => 'tidakada@example.com']);

        $resExisting->assertRedirect(route('password.verify'));
        $resMissing->assertRedirect(route('password.verify'));
        $this->assertEquals(
            $resExisting->getSession()->get('success'),
            $resMissing->getSession()->get('success')
        );
        $this->assertNotNull($existing->fresh()->otp);
    }

    public function test_login_and_kontak_api_endpoints_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])->postJson('/api/login', [
                'email' => 'wrong@example.com',
                'password' => 'wrongpass',
            ])->assertStatus(401);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])->postJson('/api/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrongpass',
        ])->assertStatus(429);

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.20'])->postJson('/api/kontak', [
                'nama' => 'Tester',
                'email' => 'tester@example.com',
                'no_hp' => '08123456789',
                'pesan' => 'Halo',
            ])->assertStatus(201);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.20'])->postJson('/api/kontak', [
            'nama' => 'Tester',
            'email' => 'tester@example.com',
            'no_hp' => '08123456789',
            'pesan' => 'Halo',
        ])->assertStatus(429);
    }

    public function test_authenticated_checkout_seller_payment_returns_payout_fields_without_secrets(): void
    {
        $seller = User::factory()->create([
            'role' => 'pekebun',
            'email' => 'seller-payout@example.com',
            'no_telepon' => '081234567890',
            'nama_bank' => 'BRI',
            'no_rekening' => '123456789012',
            'atas_nama_rekening' => 'Syahri Kebun',
            'no_dana' => '081299998888',
            'otp' => '654321',
            'midtrans_server_key' => 'SB-Mid-server-SECRETKEY',
            'provider_id' => 'google-secret-sub',
            'saldo' => 5000000,
        ]);
        $buyer = User::factory()->create(['role' => 'user']);
        $kategori = KategoriProduk::firstOrCreate(
            ['slug' => 'buah-durian'],
            ['nama_kategori' => 'Buah Durian']
        );
        $produk = Produk::create([
            'user_id' => $seller->id,
            'kategori_produk_id' => $kategori->id,
            'nama_produk' => 'Durian Bengkalis',
            'harga' => 80000,
            'stok' => 10,
        ]);

        // Unauthenticated requests cannot access seller payout details
        $this->getJson("/api/checkout/seller-payment/{$produk->id}")->assertStatus(401);

        // Authenticated buyer gets payout fields but still no secrets
        $res = $this->actingAs($buyer)->getJson("/api/checkout/seller-payment/{$produk->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.nama_bank', 'BRI')
            ->assertJsonPath('data.user.no_rekening', '123456789012')
            ->assertJsonPath('data.user.atas_nama_rekening', 'Syahri Kebun')
            ->assertJsonPath('data.user.no_dana', '081299998888')
            ->assertJsonPath('data.user.no_telepon', '081234567890');

        $userPayload = $res->json('data.user');
        foreach (['otp', 'otp_expires_at', 'midtrans_server_key', 'provider_id', 'saldo', 'email', 'password'] as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $userPayload);
        }
    }
}
