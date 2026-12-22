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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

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
 * Perlindungan data asli (fail-closed, satu transaksi):
 *  - Username/email akun uji yang sudah dipakai akun TANPA penanda
 *    is_akun_uji_chatbot membatalkan seluruh proses; akun asli tidak
 *    pernah diubah username/email/password/role-nya menjadi akun uji.
 *  - Akun uji yang sudah ada hanya dipakai kembali bila username,
 *    email, role pekebun, dan penandanya persis terverifikasi.
 *  - Setiap baris contoh yang sudah ada harus milik akun uji DAN
 *    berpenanda is_data_uji; benturan identitas unik (kode bibit/
 *    pohon, nama produk, dsb.) dengan data asli membatalkan proses
 *    tanpa menimpa baris mana pun.
 *  - Kategori marketplace yang sudah ada dipakai apa adanya, tidak
 *    diperbarui atributnya.
 *  - Kegagalan di tengah jalan me-rollback seluruh transaksi,
 *    tidak ada data sebagian.
 *  - Idempoten termasuk dijalankan pada tanggal berbeda: identitas
 *    baris contoh tidak memuat tanggal, tanggal hanya disegarkan.
 *
 * Seluruh baris contoh berpenanda is_data_uji=true sehingga tersembunyi
 * dari marketplace publik/dashboard/laporan/statistik/transaksi
 * (global scope SembunyikanDataUji); awalan "[UJI]" hanya penanda
 * visual tambahan. Kata sandi akun acak panjang dan dirotasi setiap
 * seeder dijalankan — akun ini tidak untuk login manusia (jalur login
 * biasa/Google/OTP/pemulihan password menolak akun berpenanda uji).
 * Penanda is_data_uji/is_akun_uji_chatbot bukan fillable; seeder
 * memasangnya lewat forceFill secara eksplisit.
 */
class ChatbotAkunUjiSeeder extends Seeder
{
    public const USERNAME = 'akun_uji_chatbot';

    public const EMAIL = 'uji-chatbot@agrismart.invalid';

    public function run(): User
    {
        return DB::transaction(fn () => User::withoutEvents(function () {
            $akun = $this->siapkanAkun();
            $uid = $akun->id;

            $lahan = $this->barisUji(Lahan::class,
                ['user_id' => $uid, 'nama_lahan' => '[UJI] Kebun Contoh'],
                ['luas_ha' => 1.5, 'lokasi' => 'Data contoh pengujian',
                    'kondisi' => 'baik', 'jumlah_pohon' => 120], $uid, 'lahan contoh');

            $bibitMk = null;
            foreach ([
                ['UJI-BBT-001', 'Musang King', 25, 'siap_tanam'],
                ['UJI-BBT-002', 'Bawor', 40, 'perawatan'],
                ['UJI-BBT-003', 'Duri Hitam', 15, 'aktif'],
            ] as [$kode, $varietas, $jumlah, $status]) {
                $b = $this->barisUji(Bibit::class,
                    ['kode_bibit' => $kode],
                    ['user_id' => $uid, 'nama_varietas' => $varietas,
                        'asal_benih' => 'Data contoh pengujian', 'jumlah' => $jumlah,
                        'status' => $status, 'kondisi' => 'sehat',
                        'tanggal_semai' => now()->subMonths(8)->toDateString()],
                    $uid, "bibit contoh {$kode}");
                $bibitMk ??= $b;
            }

            $pohonMk = null;
            foreach ([
                ['UJI-PHN-001', 'Musang King', 'produktif', 4],
                ['UJI-PHN-002', 'Bawor', 'generatif', 3],
                ['UJI-PHN-003', 'Duri Hitam', 'vegetatif', 1],
            ] as [$kode, $varietas, $fase, $tahun]) {
                $p = $this->barisUji(PohonDurian::class,
                    ['kode_pohon' => $kode],
                    ['user_id' => $uid, 'lahan_id' => $lahan->id,
                        'nama_varietas' => $varietas, 'fase' => $fase,
                        'kondisi' => 'sehat',
                        'tanggal_tanam' => now()->subYears($tahun)->toDateString()],
                    $uid, "pohon contoh {$kode}");
                $pohonMk ??= $p;
            }

            // Identitas tanpa tanggal: pengulangan di tanggal berbeda
            // memperbarui baris yang sama, bukan menambah baris baru.
            $this->barisUji(MonitoringPertumbuhan::class,
                ['user_id' => $uid, 'pohon_id' => $pohonMk->id],
                ['tanggal' => now()->subDays(7)->toDateString(),
                    'tinggi_cm' => 520, 'diameter_batang' => 28.5,
                    'jumlah_cabang' => 18, 'kondisi' => 'sehat'],
                $uid, 'monitoring pohon contoh');

            $this->barisUji(JadwalKebun::class,
                ['user_id' => $uid, 'jenis_aktivitas' => '[UJI] Pemupukan kebun contoh'],
                ['lahan_id' => $lahan->id, 'varietas_durian' => 'Musang King',
                    'tanggal' => now()->addDays(3)->toDateString(),
                    'status' => 'pending'], $uid, 'jadwal kebun contoh');
            $this->barisUji(JadwalPerawatanPohon::class,
                ['user_id' => $uid, 'pohon_id' => $pohonMk->id,
                    'jenis_perawatan' => '[UJI] Penyiraman pohon contoh'],
                ['tanggal_jadwal' => now()->addDay()->toDateString(),
                    'status' => 'pending'], $uid, 'jadwal perawatan pohon contoh');
            $this->barisUji(JadwalPerawatanBibit::class,
                ['user_id' => $uid, 'bibit_id' => $bibitMk->id,
                    'jenis_perawatan' => '[UJI] Pemupukan bibit contoh'],
                ['tanggal_jadwal' => now()->addDays(2)->toDateString(),
                    'status' => 'pending'], $uid, 'jadwal perawatan bibit contoh');

            $awalBulan = now()->startOfMonth();
            foreach ([['pupuk', '[UJI] Pupuk contoh', 750000],
                ['tenaga_kerja', '[UJI] Tenaga kerja contoh', 500000]] as [$kat, $jenis, $jumlah]) {
                $this->barisUji(BiayaOperasional::class,
                    ['user_id' => $uid, 'jenis_biaya' => $jenis],
                    ['lahan_id' => $lahan->id, 'kategori_biaya' => $kat,
                        'jumlah' => $jumlah,
                        'tanggal' => $awalBulan->copy()->addDays(min(4, now()->day - 1))->toDateString()],
                    $uid, "biaya contoh {$jenis}");
            }

            $this->barisUji(HasilPanen::class,
                ['user_id' => $uid, 'varietas' => '[UJI] Musang King'],
                ['lahan_id' => $lahan->id, 'pohon_id' => $pohonMk->id,
                    'jumlah_kg' => 120, 'satuan' => 'kg', 'kualitas' => 'A',
                    'harga_per_kg' => 85000,
                    'tanggal_panen' => $awalBulan->copy()->addDays(min(9, now()->day - 1))->toDateString()],
                $uid, 'panen contoh');

            foreach ([['[UJI] Pupuk NPK contoh', 'pupuk', 3, 'kg', 12000],
                ['[UJI] Gunting pangkas contoh', 'alat', 20, 'pcs', 45000]] as [$nama, $kat, $jumlah, $satuan, $harga]) {
                $this->barisUji(StokBarang::class,
                    ['user_id' => $uid, 'nama_barang' => $nama],
                    ['lahan_id' => $lahan->id, 'kategori' => $kat,
                        'jumlah' => $jumlah, 'satuan' => $satuan,
                        'harga_satuan' => $harga], $uid, "stok contoh {$nama}");
            }

            // Kategori yang sudah ada dipakai apa adanya (atributnya
            // tidak diperbarui); hanya dibuat bila belum ada.
            $kategori = KategoriProduk::query()->where('slug', 'buah-durian')->first()
                ?? KategoriProduk::query()->create([
                    'slug' => 'buah-durian', 'nama_kategori' => 'Buah Durian']);
            foreach ([
                ['[UJI] Durian Musang King Contoh', 95000, 50],
                ['[UJI] Durian Bawor Contoh', 65000, 30],
            ] as [$nama, $harga, $stok]) {
                $this->barisUji(Produk::class,
                    ['user_id' => $uid, 'nama_produk' => $nama],
                    ['kategori_produk_id' => $kategori->id,
                        'deskripsi' => 'Produk contoh khusus pengujian chatbot; tidak dijual.',
                        'harga' => $harga, 'satuan' => 'kg', 'stok' => $stok,
                        'tipe_produk' => 'ready_stock'], $uid, "produk contoh {$nama}");
            }

            return $akun;
        }));
    }

    /**
     * Buat akun uji baru, atau pakai kembali akun uji lama yang
     * identitasnya terverifikasi persis. Benturan username/email
     * dengan akun tanpa penanda uji membatalkan seluruh proses.
     */
    private function siapkanAkun(): User
    {
        $bertabrakan = User::query()
            ->where('username', self::USERNAME)
            ->orWhereRaw('LOWER(email) = ?', [self::EMAIL])
            ->lockForUpdate()
            ->get();

        if ($bertabrakan->isNotEmpty()) {
            $akun = $bertabrakan->count() === 1 ? $bertabrakan->first() : null;
            if (! $akun
                || $akun->username !== self::USERNAME
                || strtolower((string) $akun->email) !== self::EMAIL
                || $akun->role !== 'pekebun'
                || ! $akun->is_akun_uji_chatbot) {
                throw new RuntimeException(
                    'Penyiapan akun uji dibatalkan: username "'.self::USERNAME.'" atau email "'
                    .self::EMAIL.'" sudah digunakan akun yang bukan akun khusus pengujian '
                    .'terverifikasi. Akun asli tidak diubah; selesaikan benturan identitas '
                    .'secara manual oleh pengelola sistem sebelum mencoba lagi.');
            }
            // Akun uji terverifikasi: hanya kata sandi acak dirotasi dan
            // sisa OTP/provider dibersihkan; identitas tidak diubah.
            $akun->forceFill([
                'password' => Hash::make(Str::random(64)),
                'otp' => null,
                'otp_expires_at' => null,
                'provider' => null,
                'provider_id' => null,
            ])->save();

            return $akun;
        }

        $akun = new User;
        $akun->forceFill([
            'name' => 'Akun Uji Chatbot',
            'username' => self::USERNAME,
            'email' => self::EMAIL,
            'password' => Hash::make(Str::random(64)),
            'role' => 'pekebun',
            'is_akun_uji_chatbot' => true,
        ])->save();

        return $akun;
    }

    /**
     * Buat/perbarui satu baris data contoh secara fail-closed: baris
     * yang sudah ada pada identitas tersebut wajib milik akun uji dan
     * berpenanda is_data_uji, selain itu seluruh seeder dibatalkan
     * (transaksi rollback) tanpa menimpa data asli.
     */
    private function barisUji(string $model, array $identitas, array $nilai, int $uid, string $label): Model
    {
        $ada = $model::termasukDataUji()->where($identitas)->lockForUpdate()->get();
        if ($ada->count() > 1) {
            throw new RuntimeException(
                "Penyiapan data contoh dibatalkan: identitas {$label} ditemukan lebih dari satu baris; "
                .'periksa manual sebelum mencoba lagi. Tidak ada data yang diubah.');
        }
        $baris = $ada->first();
        if ($baris) {
            if ((int) $baris->user_id !== $uid || ! $baris->is_data_uji) {
                throw new RuntimeException(
                    "Penyiapan data contoh dibatalkan: identitas {$label} bertabrakan dengan data "
                    .'yang bukan data contoh akun uji (kemungkinan data asli). Data tersebut tidak '
                    .'diubah; selesaikan benturan identitas secara manual sebelum mencoba lagi.');
            }
            $baris->forceFill($nilai + ['is_data_uji' => true])->save();

            return $baris;
        }

        $baris = new $model;
        $baris->forceFill($identitas + $nilai + ['is_data_uji' => true])->save();

        return $baris;
    }
}
