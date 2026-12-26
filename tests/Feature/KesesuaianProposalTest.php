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

    public function test_menu_latih_model_tertutup_bila_pelatihan_offline(): void
    {
        config(['chatbot.panel_latih' => false, 'chatbot.latih_aktivasi_tersedia' => true]);
        Http::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $run = ChatbotPelatihan::create(['status' => 'selesai', 'latih_status' => 'berhasil',
            'aktivasi_status' => 'belum', 'run_id' => 'run-uji', 'hash_model' => str_repeat('a', 64)]);

        $this->actingAs($admin)->get(route('admin.latih-model.index'))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.latih-model.status', $run))->assertNotFound();
        foreach (['store', 'uji', 'pulihkan', 'snapshot'] as $aksi) {
            $this->actingAs($admin)->post(route('admin.latih-model.'.$aksi))->assertNotFound();
        }
        $this->actingAs($admin)->post(route('admin.latih-model.aktifkan', $run))->assertNotFound();
        Http::assertNothingSent();
        $this->assertSame('belum', $run->fresh()->aktivasi_status);

        $this->actingAs($admin)->get(route('admin.chatbot.index'))->assertOk()
            ->assertDontSee(route('admin.latih-model.index'), false)
            ->assertSee(route('admin.chatbot.export', 'latih'), false)->assertSee('train.py');
    }

    public function test_menu_latih_model_tampil_bila_dinyalakan(): void
    {
        config(['chatbot.panel_latih' => true]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.chatbot.index'))->assertOk()
            ->assertSee(route('admin.latih-model.index'), false);
        $this->actingAs($admin)->get(route('admin.latih-model.index'))->assertOk();
    }
}
