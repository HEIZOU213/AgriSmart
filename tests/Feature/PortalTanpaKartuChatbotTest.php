<?php

namespace Tests\Feature;

use App\Http\Controllers\PUB\PubPortalController;
use Tests\TestCase;

/** Chatbot hanya berupa widget; tidak ada kartu/portal tersendiri di halaman pemilihan portal. */
class PortalTanpaKartuChatbotTest extends TestCase
{
    public function test_daftar_portal_tidak_memuat_kartu_chatbot(): void
    {
        $portals = app(PubPortalController::class)->index()->getData()['portals'];

        $this->assertNotEmpty($portals);
        $this->assertNotContains('chatbot', array_column($portals, 'key'));
        $this->assertNotContains('#asisten', array_column($portals, 'route'));
    }

    public function test_widget_tetap_dipasang_di_layout_halaman_pekebun(): void
    {
        foreach (['portal-selection-layout', 'portal-layout', 'petani-layout'] as $layout) {
            $isi = file_get_contents(resource_path("views/components/$layout.blade.php"));
            $this->assertStringContainsString("@include('partials.asisten-widget')", $isi, $layout);
        }
    }
}
