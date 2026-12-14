<?php

namespace Tests\Feature;

use App\Models\ChatbotPercakapan;
use App\Models\ChatbotPesan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Riwayat widget: pesan baru bisa menyambung ke percakapan lama (percakapan_id), bukan selalu ke percakapan aktif. */
class AsistenLanjutkanPercakapanTest extends TestCase
{
    use RefreshDatabase;

    private function pekebun(): User
    {
        return User::factory()->create(['role' => 'pekebun']);
    }

    private function percakapan(User $u, string $status, string $pertanyaan, $waktu = null): ChatbotPercakapan
    {
        $p = ChatbotPercakapan::create(['id_pengguna' => $u->id, 'waktu_mulai' => $waktu ?? now(), 'status' => $status]);
        ChatbotPesan::create(['id_percakapan' => $p->id_percakapan, 'teks_pertanyaan' => $pertanyaan, 'teks_jawaban' => 'jawaban', 'timestamp' => $waktu ?? now()]);

        return $p;
    }

    private function fakeFlask(): void
    {
        Http::fake(['*' => Http::response(['jawaban' => 'Stok 30 bibit.', 'intent' => 'stok_bibit', 'confidence' => 0.9, 'fallback' => false, 'sumber' => 'model'])]);
    }

    public function test_pesan_menyambung_ke_percakapan_lama_dan_mengaktifkannya_kembali(): void
    {
        $this->fakeFlask();
        $u = $this->pekebun();
        $lama = $this->percakapan($u, 'selesai', 'pertanyaan lama', now()->subDay());
        $baru = $this->percakapan($u, 'aktif', 'pertanyaan baru');   // percakapan aktif lain

        $res = $this->actingAs($u)->postJson('/portal/asisten/pesan', ['pesan' => 'lanjut stok bibit', 'percakapan_id' => $lama->id_percakapan]);

        $res->assertOk()->assertJsonPath('percakapan_id', $lama->id_percakapan);
        $this->assertSame(2, $lama->pesan()->count());                          // pesan masuk ke percakapan lama
        $this->assertSame(1, $baru->pesan()->count());                          // bukan ke yang aktif sebelumnya
        $this->assertSame('aktif', $lama->fresh()->status);
        $this->assertSame('selesai', $baru->fresh()->status);                   // hanya satu percakapan aktif
    }

    public function test_tanpa_percakapan_id_perilaku_lama_tetap(): void
    {
        $this->fakeFlask();
        $u = $this->pekebun();
        $aktif = $this->percakapan($u, 'aktif', 'sebelumnya');

        $this->actingAs($u)->postJson('/portal/asisten/pesan', ['pesan' => 'halo stok'])->assertOk()->assertJsonPath('percakapan_id', $aktif->id_percakapan);
        $this->assertSame(2, $aktif->pesan()->count());
    }

    public function test_tidak_boleh_melanjutkan_percakapan_milik_orang_lain(): void
    {
        Http::fake();
        $a = $this->pekebun();
        $b = $this->pekebun();
        $milikB = $this->percakapan($b, 'selesai', 'rahasia b');

        $this->actingAs($a)->postJson('/portal/asisten/pesan', ['pesan' => 'intip', 'percakapan_id' => $milikB->id_percakapan])->assertForbidden();
        $this->assertSame(1, $milikB->pesan()->count());
        Http::assertNothingSent();                                             // layanan chatbot tidak dipanggil
    }

    public function test_percakapan_id_tidak_valid_ditolak(): void
    {
        $u = $this->pekebun();
        $this->actingAs($u)->postJson('/portal/asisten/pesan', ['pesan' => 'x y z', 'percakapan_id' => 'abc'])->assertStatus(422);
        $this->actingAs($u)->postJson('/portal/asisten/pesan', ['pesan' => 'x y z', 'percakapan_id' => 999999])->assertForbidden();
    }

    public function test_daftar_riwayat_menandai_percakapan_yang_masih_berjalan(): void
    {
        $u = $this->pekebun();
        $this->percakapan($u, 'selesai', 'sudah selesai', now()->subDay());
        $berjalan = $this->percakapan($u, 'aktif', 'masih jalan');

        $j = $this->actingAs($u)->getJson('/portal/asisten/riwayat')->assertOk()->json('percakapan');

        $this->assertSame($berjalan->id_percakapan, $j[0]['id']);
        $this->assertTrue($j[0]['aktif']);
        $this->assertFalse($j[1]['aktif']);
        $this->assertArrayHasKey('terakhir', $j[0]);
    }

    public function test_percakapan_aktif_yang_sudah_lama_tidak_dipulihkan(): void
    {
        $u = $this->pekebun();
        $this->percakapan($u, 'aktif', 'kemarin lupa ditutup', now()->subHours(5));

        $this->assertFalse($this->actingAs($u)->getJson('/portal/asisten/riwayat')->json('percakapan.0.aktif'));
    }
}
