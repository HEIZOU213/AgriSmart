<?php

namespace Tests\Feature;

use App\Models\KategoriProduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPanenMobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_panen_product_checkout_and_weighing_api_inputs_work_end_to_end(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        $konsumen = User::factory()->create(['role' => 'user']);

        $kategori = KategoriProduk::create([
            'nama_kategori' => 'Durian Segar',
            'slug' => 'durian-segar',
            'tipe_penjualan' => 'booking_durian',
            'satuan_default' => 'kg',
            'dp_amount' => 50000,
        ]);

        // 1. Petani input produk Booking Panen baru + jadwal estimasi panen
        $storeRes = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Durian Montong Booking Panen',
            'kategori_produk_id' => $kategori->id,
            'harga' => 80000,
            'stok' => 25,
            'satuan' => 'kg',
            'deskripsi' => 'Booking buah langsung di pohon.',
            'tipe_produk' => 'booking_panen',
            'estimasi_panen' => '20 November 2026',
        ]);
        $storeRes->assertStatus(201);
        $storeRes->assertJsonPath('success', true);
        $storeRes->assertJsonPath('data.tipe_produk', 'booking_panen');
        $storeRes->assertJsonPath('data.estimasi_panen', '20 November 2026');

        $productId = (int) $storeRes->json('data.id');

        // 2. Petani edit jadwal panen manual
        $updateRes = $this->actingAs($pekebun, 'sanctum')->postJson("/api/petani/produk/{$productId}", [
            'nama_produk' => 'Durian Montong Booking Panen',
            'kategori_produk_id' => $kategori->id,
            'harga' => 85000,
            'stok' => 25,
            'satuan' => 'kg',
            'deskripsi' => 'Booking buah langsung di pohon.',
            'tipe_produk' => 'booking_panen',
            'estimasi_panen' => 'Minggu ke-4 November 2026',
        ]);
        $updateRes->assertStatus(200);
        $updateRes->assertJsonPath('data.estimasi_panen', 'Minggu ke-4 November 2026');

        // 3. Konsumen input pesanan Booking Panen (misal 3 kg)
        $checkoutRes = $this->actingAs($konsumen, 'sanctum')->postJson('/api/checkout', [
            'alamat_pengiriman' => 'Ambil di kebun saat panen',
            'payment_method' => 'transfer',
            'type' => 'booking_panen',
            'shipping_type' => 'pickup',
            'items' => [
                [
                    'product_id' => $productId,
                    'quantity' => 3,
                ],
            ],
        ]);
        $checkoutRes->assertStatus(200);
        $checkoutRes->assertJsonPath('success', true);
        $orderId = (int) $checkoutRes->json('data.0.id');
        $this->assertEquals(50000, (int) $checkoutRes->json('data.0.dp_amount'));
        $this->assertEquals('booking_durian', $checkoutRes->json('data.0.tipe_pesanan'));

        // 4. Petani input berat timbangan aktual (4.5 kg x 85.000 = 382.500 -> sisa 332.500)
        $timbangRes = $this->actingAs($pekebun, 'sanctum')->postJson("/api/petani/pesanan/{$orderId}/timbangan", [
            'berat_aktual_kg' => 4.5,
        ]);
        $timbangRes->assertStatus(200);
        $timbangRes->assertJsonPath('success', true);
        $timbangRes->assertJsonPath('data.status', 'menunggu_pelunasan');
        $this->assertEquals(4.5, (float) $timbangRes->json('data.berat_aktual_kg'));
        $this->assertEquals(382500, (int) $timbangRes->json('data.total_setelah_timbang'));
        $this->assertEquals(332500, (int) $timbangRes->json('data.sisa_pelunasan'));
    }

    public function test_fresh_durian_stock_mutation_normalizes_pcs_to_kg_and_adjust_stock_works(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        $kategori = KategoriProduk::create([
            'nama_kategori' => 'Durian Segar',
            'slug' => 'durian-segar',
            'tipe_penjualan' => 'ready_stock',
            'satuan_default' => 'kg',
            'dp_amount' => 0,
        ]);

        // 1. Produk durian segar meski dikirim satuan=pcs harus ternormalisasi menjadi kg & mutasi KG
        $storeRes = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Durian Montong Bengkalis',
            'kategori_produk_id' => $kategori->id,
            'harga' => 85000,
            'stok' => 20,
            'satuan' => 'pcs',
            'tipe_produk' => 'ready_stock',
        ]);
        $storeRes->assertStatus(201)->assertJsonPath('data.satuan', 'kg');
        $productId = (int) $storeRes->json('data.id');

        // 2. Manual adjust-stock (Catat Stok) menambah & mengurangi stok dengan satuan KG
        $inRes = $this->actingAs($pekebun, 'sanctum')->postJson("/api/petani/produk/{$productId}/adjust-stock", [
            'type' => 'in',
            'quantity' => 5,
            'notes' => 'Panen pagi kebun',
        ]);
        $inRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stok', 25)
            ->assertJsonPath('mutasi.satuan', 'KG')
            ->assertJsonPath('mutasi.stok_sebelum', 20)
            ->assertJsonPath('mutasi.stok_sesudah', 25);

        $outRes = $this->actingAs($pekebun, 'sanctum')->postJson("/api/petani/produk/{$productId}/adjust-stock", [
            'type' => 'out',
            'quantity' => 3,
            'notes' => 'Penjualan langsung',
        ]);
        $outRes->assertOk()
            ->assertJsonPath('data.stok', 22)
            ->assertJsonPath('mutasi.satuan', 'KG');

        // 3. Riwayat lama bertanda PCS pada durian segar juga ternormalisasi menjadi KG saat dibaca API
        \App\Models\MutasiStok::create([
            'user_id' => $pekebun->id,
            'produk_id' => $productId,
            'product_name' => 'Durian Montong Bengkalis',
            'satuan' => 'PCS',
            'type' => 'out',
            'quantity' => 2,
            'stok_sebelum' => 48,
            'stok_sesudah' => 46,
            'notes' => 'Riwayat lama',
        ]);

        $histRes = $this->actingAs($pekebun, 'sanctum')->getJson('/api/petani/stock-histories');
        $histRes->assertOk()->assertJsonPath('success', true);
        foreach ($histRes->json('histories') as $row) {
            $this->assertEquals('KG', $row['satuan']);
        }
    }

    public function test_farmer_can_confirm_transfer_payment_and_progress_order_status(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        $konsumen = User::factory()->create(['role' => 'user']);

        $kategori = KategoriProduk::create([
            'nama_kategori' => 'Durian Segar',
            'slug' => 'durian-segar',
            'tipe_penjualan' => 'ready_stock',
            'satuan_default' => 'kg',
            'dp_amount' => 0,
        ]);

        $storeRes = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Durian Kampung Ready',
            'kategori_produk_id' => $kategori->id,
            'harga' => 65000,
            'stok' => 10,
            'satuan' => 'kg',
            'tipe_produk' => 'ready_stock',
        ]);
        $storeRes->assertStatus(201);
        $productId = (int) $storeRes->json('data.id');

        $checkoutRes = $this->actingAs($konsumen, 'sanctum')->postJson('/api/checkout', [
            'alamat_pengiriman' => 'Jl. Sudirman, Kec. Bengkalis, Pulau Bengkalis',
            'payment_method' => 'transfer',
            'type' => 'ready_stock',
            'shipping_type' => 'delivery',
            'items' => [
                ['product_id' => $productId, 'quantity' => 2],
            ],
        ]);
        $checkoutRes->assertOk();
        $orderId = (int) $checkoutRes->json('data.0.id');

        // Petani konfirmasi pembayaran transfer -> paid -> dikemas -> shipping -> done
        $this->actingAs($pekebun, 'sanctum')
            ->postJson("/api/petani/pesanan/{$orderId}/update-status", ['status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->actingAs($pekebun, 'sanctum')
            ->postJson("/api/petani/pesanan/{$orderId}/update-status", ['status' => 'dikemas'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dikemas');

        $this->actingAs($pekebun, 'sanctum')
            ->postJson("/api/petani/pesanan/{$orderId}/update-status", ['status' => 'shipping'])
            ->assertOk()
            ->assertJsonPath('data.status', 'shipping');

        $this->actingAs($konsumen, 'sanctum')
            ->postJson("/api/orders/{$orderId}/selesai")
            ->assertOk()
            ->assertJsonPath('data.status', 'done');
    }

    public function test_contact_api_accepts_mobile_payload_with_phone_number(): void
    {
        $res = $this->postJson('/api/kontak', [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'no_hp' => '081234567890',
            'pesan' => 'Mohon bantuan verifikasi akun kebun.',
        ]);

        $res->assertStatus(201)->assertJsonPath('success', true);
    }

    public function test_mobile_product_category_mapping_avoids_legacy_sayuran_and_syncs_by_name(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);

        KategoriProduk::query()->delete();

        $sayuran = KategoriProduk::create([
            'id' => 1,
            'nama_kategori' => 'Sayuran',
            'slug' => 'sayuran',
            'tipe_penjualan' => 'langsung',
            'satuan_default' => 'pcs',
            'dp_amount' => 0,
        ]);
        $buahDurian = KategoriProduk::create([
            'id' => 4,
            'nama_kategori' => 'Buah Durian',
            'slug' => 'buah-durian',
            'tipe_penjualan' => 'booking_dp',
            'satuan_default' => 'kg',
            'dp_amount' => 50000,
        ]);
        $olahan = KategoriProduk::create([
            'id' => 5,
            'nama_kategori' => 'Produk Turunan Durian',
            'slug' => 'produk-turunan-durian',
            'tipe_penjualan' => 'langsung',
            'satuan_default' => 'pcs',
            'dp_amount' => 0,
        ]);

        // 1. Endpoint /api/kategori mengecualikan kategori legacy 'Sayuran'
        $catRes = $this->getJson('/api/kategori')->assertOk();
        $slugs = collect($catRes->json('data'))->pluck('slug')->all();
        $this->assertNotContains('sayuran', $slugs);
        $this->assertContains('buah-durian', $slugs);
        $this->assertContains('produk-turunan-durian', $slugs);

        // 2. Pengiriman kategori_nama='Durian Segar' selalu masuk ke Buah Durian meski ID legacy = 1
        $res1 = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Durian Musang King',
            'kategori_produk_id' => $sayuran->id,
            'kategori_nama' => 'Durian Segar',
            'harga' => 85000,
            'stok' => 20,
            'satuan' => 'kg',
            'tipe_produk' => 'ready_stock',
        ])->assertStatus(201);
        $this->assertSame($buahDurian->id, (int) $res1->json('data.kategori_produk_id'));

        // 3. APK lama tanpa kategori_nama yg mengirim id=1 (Sayuran) untuk produk durian/kg tetap dipetakan ke Buah Durian
        $res2 = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Durian Montong Kebun',
            'kategori_produk_id' => $sayuran->id,
            'harga' => 75000,
            'stok' => 10,
            'satuan' => 'kg',
            'tipe_produk' => 'ready_stock',
        ])->assertStatus(201);
        $this->assertSame($buahDurian->id, (int) $res2->json('data.kategori_produk_id'));

        // 4. Olahan Durian masuk ke Produk Turunan Durian
        $res3 = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Dodol Durian Asli',
            'kategori_produk_id' => 2,
            'kategori_nama' => 'Olahan Durian',
            'harga' => 35000,
            'stok' => 15,
            'satuan' => 'pcs',
            'tipe_produk' => 'ready_stock',
        ])->assertStatus(201);
        $this->assertSame($olahan->id, (int) $res3->json('data.kategori_produk_id'));

        // 5. Perawatan & Pupuk Kebun dibuatkan otomatis bila belum ada di database
        $res4 = $this->actingAs($pekebun, 'sanctum')->postJson('/api/petani/produk/store', [
            'nama_produk' => 'Pupuk Organik Durian',
            'kategori_nama' => 'Perawatan & Pupuk Kebun',
            'harga' => 45000,
            'stok' => 30,
            'satuan' => 'pcs',
            'tipe_produk' => 'ready_stock',
        ])->assertStatus(201);
        $this->assertSame('perawatan-pupuk-kebun', $res4->json('data.kategori_produk.slug'));
    }
}
