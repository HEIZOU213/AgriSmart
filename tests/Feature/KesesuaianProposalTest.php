<?php

namespace Tests\Feature;

use App\Models\ChatbotPelatihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Rancangan proposal: widget di seluruh halaman (3.3.7) dan pelatihan ulang di luar sistem produksi (3.3.5). */
class KesesuaianProposalTest extends TestCase
{
    use RefreshDatabase;

    private const WIDGET = 'data-asisten';

    public function test_widget_tampil_di_halaman_umum_untuk_pekebun(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        foreach (['/tentang', '/kontak', '/edukasi'] as $url) {
            $this->actingAs($pekebun)->get($url)->assertOk()->assertSee(self::WIDGET, false);
        }
    }

    public function test_widget_tidak_tampil_untuk_tamu_dan_konsumen(): void
    {
        $this->get('/tentang')->assertOk()->assertDontSee(self::WIDGET, false);
        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/tentang')->assertOk()->assertDontSee(self::WIDGET, false);
    }

    public function test_panel_tanpa_pelatihan_menolak_latih_dan_ganti_model(): void
    {
        config(['chatbot.panel_latih' => false, 'chatbot.latih_aktivasi_tersedia' => true]);
        Http::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $run = ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'run_id' => 'run-uji', 'hash_model' => str_repeat('a', 64)]);

        $this->actingAs($admin)->post(route('admin.latih-model.store'))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.latih-model.aktifkan', $run))->assertSessionHasErrors('aktivasi');
        Http::assertNothingSent();
        $this->assertSame('belum', $run->fresh()->aktivasi_status);
    }

    public function test_uji_chatbot_dan_cadangan_tetap_tersedia_tanpa_pelatihan(): void
    {
        config(['chatbot.panel_latih' => false]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.latih-model.index'))->assertOk()
            ->assertDontSee('id="form-latih-model"', false)
            ->assertSee('id="form-uji-chatbot"', false)
            ->assertSee(route('admin.latih-model.snapshot'), false);
        $this->actingAs($admin)->get(route('admin.chatbot.index'))->assertOk()
            ->assertDontSee(route('admin.latih-model.store').'">Latih Model', false)->assertSee('train.py');
        $this->actingAs($admin)->post(route('admin.latih-model.snapshot'), ['nama' => 'sebelum uji'])
            ->assertSessionHasNoErrors();
    }
}
