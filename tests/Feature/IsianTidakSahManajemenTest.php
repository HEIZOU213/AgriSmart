<?php

namespace Tests\Feature;

use App\Models\BiayaOperasional;
use App\Models\Lahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Isian tidak sah yang dulu dijawab HTTP 500 pada MySQL (temuan OWASP ZAP 27 Desember 2026):
 * id yang diakhiri tanda petik, dan isian yang hanya berisi tag HTML.
 */
class IsianTidakSahManajemenTest extends TestCase
{
    use RefreshDatabase;

    private function kirimBiaya(User $pekebun, string $lahanId)
    {
        return $this->actingAs($pekebun)->post(route('portal.manajemen.biaya.store'), [
            'lahan_id'       => $lahanId,
            'kategori_biaya' => 'pupuk',
            'jenis_biaya'    => 'Pupuk',
            'jumlah'         => 1000,
            'tanggal'        => '2026-12-27',
        ]);
    }

    public function test_id_lahan_yang_bukan_angka_ditolak_oleh_validasi(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        $lahan = Lahan::create(['user_id' => $pekebun->id, 'nama_lahan' => 'Blok A', 'luas_ha' => 1]);

        $this->kirimBiaya($pekebun, $lahan->id."'")
            ->assertSessionHasErrors(['lahan_id' => __('validation.integer', ['attribute' => 'lahan id'])]);
        $this->assertSame(0, BiayaOperasional::count());

        $this->kirimBiaya($pekebun, (string) $lahan->id)->assertSessionHasNoErrors();
        $this->assertSame($lahan->id, (int) BiayaOperasional::sole()->lahan_id);
    }

    public function test_isian_yang_hanya_berisi_tag_disimpan_sebagai_kosong(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);

        $this->kirimBiaya($pekebun, '<b></b>')->assertSessionHasNoErrors();
        $this->assertNull(BiayaOperasional::sole()->lahan_id);
    }

    public function test_jumlah_pohon_kosong_disimpan_sebagai_nol(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);

        $this->actingAs($pekebun)->post(route('portal.manajemen.lahan.store'), [
            'nama_lahan'   => 'Blok B',
            'luas_ha'      => 1,
            'kondisi'      => 'baik',
            'jumlah_pohon' => '',
        ])->assertRedirect(route('portal.manajemen.lahan.index'));

        $this->assertSame(0, (int) Lahan::sole()->jumlah_pohon);
    }
}
