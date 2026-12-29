<?php
namespace Tests\Unit;
use App\Support\SidikDataset;
use PHPUnit\Framework\TestCase;
class SidikDatasetTest extends TestCase
{
    public function test_vektor_uji_standar_v1(): void
    {
        $this->assertSame('v1:70bc9fffb6c0fe2ea741454861ff57cbb4eb3fef8654b4ae472cf2f3a2c1bcbf',
            SidikDataset::hitung([['stok_bibit', 'Ada bibit?'], ['harga_produk', 'Berapa harga durian?']]));
    }
    public function test_urutan_dan_spasi_tepi_tidak_mengubah_sidik(): void
    {
        $a = SidikDataset::hitung([['jadwal', 'Kapan siram?'], ['stok_bibit', 'Ada bibit?']]);
        $b = SidikDataset::hitung([['stok_bibit', '  Ada bibit? '], ['jadwal', 'Kapan siram?']]);
        $this->assertSame($a, $b);
    }
}
