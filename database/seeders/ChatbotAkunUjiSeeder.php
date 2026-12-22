<?php

namespace Database\Seeders;

use App\Models\BiayaOperasional;
use App\Models\Bibit;
use App\Models\HasilPanen;
use App\Models\JadwalKebun;
use App\Models\JadwalPerawatanBibit;
use App\Models\JadwalPerawatanPohon;
use App\Models\KategoriProduk;
use App\Models\Lahan;
use App\Models\MonitoringPertumbuhan;
use App\Models\PohonDurian;
use App\Models\Produk;
use App\Models\StokBarang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun pekebun khusus pengujian Uji Chatbot admin + data contoh
 * terisolasi (bibit, pohon per fase, jadwal, biaya, panen, stok
 * barang, produk Musang King berharga+berstok).
 *
 * SENGAJA tidak didaftarkan di DatabaseSeeder dan tidak dijalankan
 * otomatis: jalankan eksplisit lewat
 * `php artisan chatbot:siapkan-akun-uji`, lalu isi id akun hasil
 * cetakan ke CHATBOT_UJI_USER_ID di .env server.
 *
 * Seluruh baris contoh berpenanda is_data_uji=true sehingga tersembunyi
 * dari marketplace publik/dashboard/laporan/statistik/transaksi
 * (global scope SembunyikanDataUji); awalan "[UJI]" hanya penanda
 * visual tambahan. Kata sandi akun acak panjang dan dirotasi setiap
 * seeder dijalankan — akun ini tidak untuk login manusia.
 * Idempoten: dijalankan ulang memperbarui baris contoh yang sama
 * (tanggal jadwal/biaya/panen disegarkan relatif hari ini).
 */
class ChatbotAkunUjiSeeder extends Seeder
{
    public function run(): User
    {
        return User::withoutEvents(function () {
            $akun = User::updateOrCreate(
                ['username' => 'akun_uji_chatbot'],
                ['name' => 'Akun Uji Chatbot',
                    'email' => 'uji-chatbot@agrismart.invalid',
                    'password' => Hash::make(Str::random(64)),
                    'role' => 'pekebun',
                    'is_akun_uji_chatbot' => true]);
            $uid = $akun->id;
            $uji = ['is_data_uji' => true];

            $lahan = Lahan::termasukDataUji()->updateOrCreate(
                ['user_id' => $uid, 'nama_lahan' => '[UJI] Kebun Contoh'],
                ['luas_ha' => 1.5, 'lokasi' => 'Data contoh pengujian',
                    'kondisi' => 'baik', 'jumlah_pohon' => 120] + $uji);

            $bibitMk = null;
            foreach ([
                ['UJI-BBT-001', 'Musang King', 25, 'siap_tanam'],
                ['UJI-BBT-002', 'Bawor', 40, 'perawatan'],
                ['UJI-BBT-003', 'Duri Hitam', 15, 'aktif'],
            ] as [$kode, $varietas, $jumlah, $status]) {
                $b = Bibit::termasukDataUji()->updateOrCreate(
                    ['kode_bibit' => $kode],
                    ['user_id' => $uid, 'nama_varietas' => $varietas,
                        'asal_benih' => 'Data contoh pengujian', 'jumlah' => $jumlah,
                        'status' => $status, 'kondisi' => 'sehat',
                        'tanggal_semai' => now()->subMonths(8)->toDateString()] + $uji);
                $bibitMk ??= $b;
            }

            $pohonMk = null;
            foreach ([
                ['UJI-PHN-001', 'Musang King', 'produktif', 4],
                ['UJI-PHN-002', 'Bawor', 'generatif', 3],
                ['UJI-PHN-003', 'Duri Hitam', 'vegetatif', 1],
            ] as [$kode, $varietas, $fase, $tahun]) {
                $p = PohonDurian::termasukDataUji()->updateOrCreate(
                    ['kode_pohon' => $kode],
                    ['user_id' => $uid, 'lahan_id' => $lahan->id,
                        'nama_varietas' => $varietas, 'fase' => $fase,
                        'kondisi' => 'sehat',
                        'tanggal_tanam' => now()->subYears($tahun)->toDateString()] + $uji);
                $pohonMk ??= $p;
            }

            MonitoringPertumbuhan::termasukDataUji()->updateOrCreate(
                ['user_id' => $uid, 'pohon_id' => $pohonMk->id,
                    'tanggal' => now()->subDays(7)->toDateString()],
                ['tinggi_cm' => 520, 'diameter_batang' => 28.5,
                    'jumlah_cabang' => 18, 'kondisi' => 'sehat'] + $uji);

            JadwalKebun::termasukDataUji()->updateOrCreate(
                ['user_id' => $uid, 'jenis_aktivitas' => '[UJI] Pemupukan kebun contoh'],
                ['lahan_id' => $lahan->id, 'varietas_durian' => 'Musang King',
                    'tanggal' => now()->addDays(3)->toDateString(),
                    'status' => 'pending'] + $uji);
            JadwalPerawatanPohon::termasukDataUji()->updateOrCreate(
                ['user_id' => $uid, 'pohon_id' => $pohonMk->id,
                    'jenis_perawatan' => '[UJI] Penyiraman pohon contoh'],
                ['tanggal_jadwal' => now()->addDay()->toDateString(),
                    'status' => 'pending'] + $uji);
            JadwalPerawatanBibit::termasukDataUji()->updateOrCreate(
                ['user_id' => $uid, 'bibit_id' => $bibitMk->id,
                    'jenis_perawatan' => '[UJI] Pemupukan bibit contoh'],
                ['tanggal_jadwal' => now()->addDays(2)->toDateString(),
                    'status' => 'pending'] + $uji);

            $awalBulan = now()->startOfMonth();
            foreach ([['pupuk', '[UJI] Pupuk contoh', 750000],
                ['tenaga_kerja', '[UJI] Tenaga kerja contoh', 500000]] as [$kat, $jenis, $jumlah]) {
                BiayaOperasional::termasukDataUji()->updateOrCreate(
                    ['user_id' => $uid, 'jenis_biaya' => $jenis],
                    ['lahan_id' => $lahan->id, 'kategori_biaya' => $kat,
                        'jumlah' => $jumlah,
                        'tanggal' => $awalBulan->copy()->addDays(min(4, now()->day - 1))->toDateString()] + $uji);
            }

            HasilPanen::termasukDataUji()->updateOrCreate(
                ['user_id' => $uid, 'varietas' => '[UJI] Musang King'],
                ['lahan_id' => $lahan->id, 'pohon_id' => $pohonMk->id,
                    'jumlah_kg' => 120, 'satuan' => 'kg', 'kualitas' => 'A',
                    'harga_per_kg' => 85000,
                    'tanggal_panen' => $awalBulan->copy()->addDays(min(9, now()->day - 1))->toDateString()] + $uji);

            foreach ([['[UJI] Pupuk NPK contoh', 'pupuk', 3, 'kg', 12000],
                ['[UJI] Gunting pangkas contoh', 'alat', 20, 'pcs', 45000]] as [$nama, $kat, $jumlah, $satuan, $harga]) {
                StokBarang::termasukDataUji()->updateOrCreate(
                    ['user_id' => $uid, 'nama_barang' => $nama],
                    ['lahan_id' => $lahan->id, 'kategori' => $kat,
                        'jumlah' => $jumlah, 'satuan' => $satuan,
                        'harga_satuan' => $harga] + $uji);
            }

            $kategori = KategoriProduk::updateOrCreate(
                ['slug' => 'buah-durian'],
                ['nama_kategori' => 'Buah Durian']);
            foreach ([
                ['[UJI] Durian Musang King Contoh', 95000, 50],
                ['[UJI] Durian Bawor Contoh', 65000, 30],
            ] as [$nama, $harga, $stok]) {
                Produk::termasukDataUji()->updateOrCreate(
                    ['user_id' => $uid, 'nama_produk' => $nama],
                    ['kategori_produk_id' => $kategori->id,
                        'deskripsi' => 'Produk contoh khusus pengujian chatbot; tidak dijual.',
                        'harga' => $harga, 'satuan' => 'kg', 'stok' => $stok,
                        'tipe_produk' => 'ready_stock'] + $uji);
            }

            return $akun;
        });
    }
}
