<?php

namespace Tests\Feature;

use App\Models\ChatbotPercakapan;
use App\Models\ChatbotPesan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Membuka detail riwayat percakapan milik orang lain langsung di peramban harus menampilkan
 * halaman galat berdesain AgriSmart (bukan JSON mentah), sementara widget/API tetap menerima JSON.
 * Kode status tetap 403 (bukan milik pengguna) dan 404 (tidak ada).
 */
class AsistenRiwayatHalamanGalatTest extends TestCase
{
    use RefreshDatabase;

    private function pekebun(): User
    {
        return User::factory()->create(['role' => 'pekebun']);
    }

    private function percakapan(User $u): ChatbotPercakapan
    {
        $p = ChatbotPercakapan::create(['id_pengguna' => $u->id, 'waktu_mulai' => now(), 'status' => 'selesai']);
        ChatbotPesan::create(['id_percakapan' => $p->id_percakapan, 'teks_pertanyaan' => 'rahasia', 'teks_jawaban' => 'jawaban', 'timestamp' => now()]);

        return $p;
    }

    public function test_peramban_buka_riwayat_orang_lain_dapat_halaman_403_berdesain(): void
    {
        $a = $this->pekebun();
        $milikB = $this->percakapan($this->pekebun());

        $res = $this->actingAs($a)->get('/portal/asisten/riwayat/' . $milikB->id_percakapan);

        $res->assertStatus(403);
        $res->assertSee('Akses ditolak');                 // judul halaman galat berdesain
        $res->assertDontSee('Anda tidak berhak mengakses percakapan ini.'); // tidak membocorkan JSON mentah
    }

    public function test_widget_json_tetap_dapat_403_json(): void
    {
        $a = $this->pekebun();
        $milikB = $this->percakapan($this->pekebun());

        $res = $this->actingAs($a)->getJson('/portal/asisten/riwayat/' . $milikB->id_percakapan);

        $res->assertStatus(403)->assertJsonPath('jawaban', 'Anda tidak berhak mengakses percakapan ini.');
    }

    public function test_peramban_percakapan_tak_ada_dapat_halaman_404_berdesain(): void
    {
        $a = $this->pekebun();

        $res = $this->actingAs($a)->get('/portal/asisten/riwayat/999999');

        $res->assertStatus(404);
        $res->assertSee('Halaman tidak ditemukan');
    }

    public function test_widget_json_percakapan_tak_ada_dapat_404_json(): void
    {
        $a = $this->pekebun();

        $res = $this->actingAs($a)->getJson('/portal/asisten/riwayat/999999');

        $res->assertStatus(404)->assertJsonPath('jawaban', 'Percakapan tidak ditemukan.');
    }

    public function test_pemilik_tetap_menerima_json_200(): void
    {
        $a = $this->pekebun();
        $milikA = $this->percakapan($a);

        // Baik lewat JSON (widget) maupun langsung, pemilik boleh melihat isinya.
        $this->actingAs($a)->getJson('/portal/asisten/riwayat/' . $milikA->id_percakapan)
            ->assertStatus(200)->assertJsonPath('id', $milikA->id_percakapan);
    }
}
