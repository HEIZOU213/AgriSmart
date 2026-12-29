<?php
namespace Tests\Feature;

use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Models\User;
use App\Services\ChatbotUjiKonteks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * v3: konsistensi identitas akun uji. CHATBOT_UJI_USER_ID wajib
 * bilangan bulat positif valid; controller/service/middleware/endpoint
 * memakai identitas yang sama (ID terkonfigurasi + role pekebun +
 * penanda). Akun berpenanda uji ber-ID lain ditolak di semua endpoint
 * API tanpa fallback ke data pengguna asli, dan produk contoh dibatasi
 * is_data_uji + kepemilikan akun uji terkonfigurasi.
 */
class UjiChatbotAdminV3Test extends TestCase
{
    use RefreshDatabase;

    private function akunUji(string $username): User
    {
        $u = User::factory()->create(['role' => 'pekebun', 'username' => $username,
            'email' => $username.'@example.test']);
        $u->forceFill(['is_akun_uji_chatbot' => true])->save();

        return $u->fresh();
    }

    private function produkUji(User $pemilik, string $nama, int $harga): Produk
    {
        $kategori = KategoriProduk::firstOrCreate(['slug' => 'buah-durian'],
            ['nama_kategori' => 'Buah Durian']);
        $p = new Produk(['user_id' => $pemilik->id, 'kategori_produk_id' => $kategori->id,
            'nama_produk' => $nama,
            'harga' => $harga, 'stok' => 10, 'satuan' => 'kg']);
        $p->forceFill(['is_data_uji' => true])->save();

        return $p;
    }

    public function test_id_terkonfigurasi_hanya_bilangan_bulat_positif_valid(): void
    {
        foreach ([5, '5', '123'] as $valid) {
            config(['chatbot.uji_user_id' => $valid]);
            $this->assertSame((int) $valid, ChatbotUjiKonteks::idTerkonfigurasi(), var_export($valid, true));
        }
        foreach ([null, '', 0, -3, '0', '-3', '1.5', 1.5, '1e3', '+5', ' 5', '5 ', 'abc',
            '05', true, false, [], '99999999999999999999999'] as $tidakValid) {
            config(['chatbot.uji_user_id' => $tidakValid]);
            $this->assertNull(ChatbotUjiKonteks::idTerkonfigurasi(), var_export($tidakValid, true));
        }
    }

    public function test_konfigurasi_tidak_valid_tanpa_fallback_ke_pengguna_asli(): void
    {
        $uji = $this->akunUji('uji_satu');
        foreach (['1.5', 'abc', null, 0] as $tidakValid) {
            config(['chatbot.uji_user_id' => $tidakValid]);
            $this->assertFalse(ChatbotUjiKonteks::adalahAkunUji($uji));
            try {
                app(ChatbotUjiKonteks::class)->akunUji();
                $this->fail('akunUji harus menolak konfigurasi tidak valid');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('belum disiapkan', $e->getMessage());
            }
        }
    }

    public function test_dua_akun_uji_hanya_terkonfigurasi_yang_sah(): void
    {
        $terkonfigurasi = $this->akunUji('uji_terkonfigurasi');
        $lain = $this->akunUji('uji_lain');
        config(['chatbot.uji_user_id' => (string) $terkonfigurasi->id]);

        $this->assertTrue(ChatbotUjiKonteks::adalahAkunUji($terkonfigurasi));
        $this->assertFalse(ChatbotUjiKonteks::adalahAkunUji($lain));
        $this->assertTrue(ChatbotUjiKonteks::berpenandaTapiBukanTerkonfigurasi($lain));
        $this->assertSame($terkonfigurasi->id, app(ChatbotUjiKonteks::class)->akunUji()->id);

        // Produk contoh kedua akun: konteks terkonfigurasi hanya membaca miliknya.
        $this->produkUji($terkonfigurasi, '[UJI] Durian Musang King', 95000);
        $this->produkUji($lain, '[UJI] Durian Musang King Lain', 111000);
        $token = $terkonfigurasi->createToken('chatbot-uji-kandidat', ['chatbot'])->plainTextToken;
        $respons = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/chatbot/produk?q=Musang+King');
        $respons->assertOk();
        $nama = collect($respons->json('data.produk'))->pluck('nama_produk')->all();
        $this->assertSame(['[UJI] Durian Musang King'], $nama,
            'produk contoh akun berpenanda lain tidak boleh ikut terbaca');

        // Token akun berpenanda ber-ID lain: ditolak di endpoint chatbot
        // maupun API lain (tanpa fallback membaca data asli/marketplace).
        $tokenLain = $lain->createToken('chatbot-uji-kandidat', ['chatbot'])->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$tokenLain)
            ->getJson('/api/chatbot/produk?q=Musang+King')->assertForbidden();
        $this->withHeader('Authorization', 'Bearer '.$tokenLain)
            ->getJson('/api/chatbot/mapping')->assertForbidden();
        $tokenLainPenuh = $lain->createToken('penuh', ['*'])->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$tokenLainPenuh)
            ->getJson('/api/chatbot/produk')->assertForbidden();
    }

    public function test_konfigurasi_berpindah_ke_akun_uji_lain_mengubah_konteks(): void
    {
        $satu = $this->akunUji('uji_satu');
        $dua = $this->akunUji('uji_dua');
        $this->produkUji($satu, '[UJI] Durian Satu', 1000);
        $this->produkUji($dua, '[UJI] Durian Dua', 2000);

        config(['chatbot.uji_user_id' => $dua->id]);
        $token = $dua->createToken('chatbot-uji-kandidat', ['chatbot'])->plainTextToken;
        $respons = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/chatbot/produk?q=Durian');
        $respons->assertOk();
        $this->assertSame(['[UJI] Durian Dua'],
            collect($respons->json('data.produk'))->pluck('nama_produk')->all());
        $tokenSatu = $satu->createToken('chatbot-uji-kandidat', ['chatbot'])->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$tokenSatu)
            ->getJson('/api/chatbot/produk?q=Durian')->assertForbidden();
    }
}
