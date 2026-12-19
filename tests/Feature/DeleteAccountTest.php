<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Device;
use App\Models\KategoriProduk;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_with_iot_device_products_and_orders_can_delete_account_cleanly(): void
    {
        $pekebun = User::factory()->create(['role' => 'pekebun']);
        $pembeli = User::factory()->create(['role' => 'user']);

        $device = Device::create([
            'serial_number' => 'AGRI-TEST-001',
            'pin_code' => '1234',
            'nama_alat' => 'Pompa Kebun 1',
            'user_id' => $pekebun->id,
        ]);

        $kategori = KategoriProduk::create([
            'nama_kategori' => 'Durian Segar',
            'slug' => 'durian-segar',
            'tipe_penjualan' => 'booking_durian',
            'satuan_default' => 'kg',
            'dp_amount' => 100000,
        ]);

        $produk = Produk::create([
            'user_id' => $pekebun->id,
            'kategori_produk_id' => $kategori->id,
            'nama_produk' => 'Durian Montong Uji Hapus',
            'harga' => 75000,
            'stok' => 10,
            'satuan' => 'kg',
            'tipe_produk' => 'booking_panen',
            'estimasi_panen' => '10 Desember 2026',
        ]);

        $pesanan = Pesanan::create([
            'user_id' => $pembeli->id,
            'kode_pesanan' => 'BKG-20261215-DEL001',
            'tipe_pesanan' => 'booking_durian',
            'dp_amount' => 100000,
            'total_harga' => 100000,
            'alamat_kirim' => 'Ambil di kebun',
            'status' => 'booked',
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'jumlah' => 2,
            'harga_satuan' => 75000,
        ]);

        DB::table('market_chats')->insert([
            'sender_id' => $pembeli->id,
            'receiver_id' => $pekebun->id,
            'message' => 'Halo petani',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $pekebun->createToken('auth_token')->plainTextToken;

        $res = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/profile/delete-account');

        $res->assertStatus(200);
        $res->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $pekebun->id]);
        $this->assertDatabaseMissing('produk', ['id' => $produk->id]);
        $this->assertDatabaseHas('devices', [
            'id' => $device->id,
            'user_id' => null,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_cannot_delete_account_via_mobile_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $res = $this->actingAs($admin, 'sanctum')->deleteJson('/api/profile/delete-account');
        $res->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
