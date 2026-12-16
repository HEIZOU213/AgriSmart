<?php

namespace Database\Seeders;

use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\JadwalPerawatanBibit;
use App\Models\KatalogDaun;
use App\Models\MonitoringBibit;
use App\Models\Notifikasi;
use App\Models\PengadaanBibit;
use App\Models\User;
use App\Services\AuditTrailService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SkripsiPembibitanSeeder extends Seeder
{
    private Carbon $now;

    public function run(): void
    {
        $this->now = now();

        if (KatalogDaun::count() === 0) {
            (new KatalogDaunSeeder())->run();
        }

        // 1. Pastikan akun Admin & dua mitra perkebunan Bengkalis tersedia (non-destruktif terhadap akun existing)
        $admin = $this->resolveAdminAccount();
        $hsFarm = $this->resolvePartnerAccount(
            email: 'hsfarmdurianbengkalis@gmail.com',
            defaultName: 'HS Farm Durian Bengkalis (Hafizar)',
            defaultUsername: 'hsfarm_bengkalis',
            alamat: 'Jalan Mentalus, Desa Jangkang, Kecamatan Bantan, Kabupaten Bengkalis, Riau'
        );
        $wakDon = $this->resolvePartnerAccount(
            email: 'wakdon@agrismart.id',
            defaultName: 'Durian Wak Don Bengkalis (Syahri Romadona)',
            defaultUsername: 'wakdon_bengkalis',
            alamat: "Jalan H. Ja'far, Desa Resam Lapis, Kecamatan Bantan, Kabupaten Bengkalis, Riau"
        );

        // 2. Dataset realistis membentang ~2 bulan ke belakang hingga bulan ini & HARI INI
        $datasets = [
            [
                'owner'           => $hsFarm,
                'ip'              => '192.168.1.12',
                'supplier'        => 'Pembibitan Mandiri HS Farm (Hafizar)',
                'kode_bibit'      => 'BIB-HS-001',
                'varietas'        => 'Musang King (D197)',
                'asal_benih'      => 'Entres Induk HS Farm Blok A1 (Jangkang)',
                'jumlah'          => 15,
                'harga'           => 45000,
                'semai_days_ago'  => 60,
                'final_status'    => 'siap_tanam',
                'status_days_ago' => 1,
                'status_time'     => '09:15:00',
                'catatan'         => 'Bibit unggulan siap pindah tanam hasil okulasi kaki ganda.',
                'snapshots'       => [
                    ['days_ago' => 52, 'time' => '08:30:00', 'tinggi_cm' => 14.0, 'jumlah_daun' => 8,  'kondisi' => 'sehat', 'catatan' => 'Pengukuran awal pasca pindah ke polybag besar.'],
                    ['days_ago' => 36, 'time' => '08:25:00', 'tinggi_cm' => 18.0, 'jumlah_daun' => 11, 'kondisi' => 'sehat', 'catatan' => 'Pertumbuhan tunas seragam setelah pemupukan NPK.'],
                    ['days_ago' => 14, 'time' => '08:20:00', 'tinggi_cm' => 23.5, 'jumlah_daun' => 15, 'kondisi' => 'sehat', 'catatan' => 'Batang mengeras baik, daun hijau tua mengkilap.'],
                    ['days_ago' => 1,  'time' => '08:40:00', 'tinggi_cm' => 29.0, 'jumlah_daun' => 19, 'kondisi' => 'sehat', 'catatan' => 'Memenuhi standar tinggi & daun siap tanam ke lahan.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 45,
                    'create_time'     => '09:20:00',
                    'update_days_ago' => 26,
                    'update_time'     => '08:50:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis (Umur 6 Bulan)',
                    'batang_atas'     => 'Entres Musang King (D197)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Penyambungan pucuk dilakukan pagi hari.',
                    'final_note'      => 'Tunas baru muncul sempurna setelah 19 hari penyambungan.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Pemupukan NPK 16-16-16',
                        'create_days_ago'  => 36,
                        'create_time'      => '09:00:00',
                        'jadwal_days_diff' => -30,
                        'done_days_ago'    => 30,
                        'done_time'        => '15:40:00',
                        'final_status'     => 'selesai',
                        'catatan'          => 'Dosis 5 gram per polybag.',
                    ],
                    [
                        'jenis_perawatan'  => 'Penggemburan Media Polybag',
                        'create_days_ago'  => 14,
                        'create_time'      => '09:10:00',
                        'jadwal_days_diff' => -10,
                        'done_days_ago'    => 10,
                        'done_time'        => '16:05:00',
                        'final_status'     => 'selesai',
                        'catatan'          => 'Penambahan sekam bakar tipis di permukaan.',
                    ],
                    [
                        'jenis_perawatan'  => 'Penyiraman & Cek Kelembapan Media',
                        'create_days_ago'  => 1,
                        'create_time'      => '16:00:00',
                        'jadwal_days_diff' => 0, // Hari ini
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Persiapan sebelum dipindah tanam ke lahan.',
                    ],
                ],
            ],
            [
                'owner'           => $hsFarm,
                'ip'              => '192.168.1.12',
                'supplier'        => 'Penangkar Bibit Bantan Jaya',
                'kode_bibit'      => 'BIB-HS-002',
                'varietas'        => 'Bawor',
                'asal_benih'      => 'Kebun Induk Desa Jangkang (Blok B2)',
                'jumlah'          => 10,
                'harga'           => 40000,
                'semai_days_ago'  => 48,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Batch pembesaran kaki ganda varietas Bawor.',
                'snapshots'       => [
                    ['days_ago' => 40, 'time' => '08:20:00', 'tinggi_cm' => 12.0, 'jumlah_daun' => 6,  'kondisi' => 'sehat',        'catatan' => 'Kondisi awal bibit stabil.'],
                    ['days_ago' => 24, 'time' => '08:45:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 8,  'kondisi' => 'sehat',        'catatan' => 'Muncul 2 helai daun muda.'],
                    ['days_ago' => 10, 'time' => '08:30:00', 'tinggi_cm' => 16.5, 'jumlah_daun' => 7,  'kondisi' => 'kurang_sehat', 'catatan' => 'Sebagian daun bawah menguning akibat curah hujan tinggi.'],
                    ['days_ago' => 0,  'time' => '08:15:00', 'tinggi_cm' => 19.0, 'jumlah_daun' => 11, 'kondisi' => 'sehat',        'catatan' => 'Daun kembali segar & tunas baru tumbuh setelah perlakuan fungisida.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 24,
                    'create_time'     => '10:15:00',
                    'update_days_ago' => 8,
                    'update_time'     => '16:10:00',
                    'batang_bawah'    => 'Durian Lokal Kaki Ganda',
                    'batang_atas'     => 'Entres Bawor Super',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Sambung pucuk dilakukan pada 2 batang bawah.',
                    'final_note'      => 'Sungkup dibuka, sambungan menyatu hijau segar.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Aplikasi Fungisida & Pupuk Daun',
                        'create_days_ago'  => 10,
                        'create_time'      => '09:00:00',
                        'jadwal_days_diff' => -8,
                        'done_days_ago'    => 8,
                        'done_time'        => '15:50:00',
                        'final_status'     => 'selesai',
                        'catatan'          => 'Tindak lanjut daun agak menguning.',
                    ],
                    [
                        'jenis_perawatan'  => 'Pemangkasan Daun Tua Menguning',
                        'create_days_ago'  => 0,
                        'create_time'      => '08:30:00',
                        'jadwal_days_diff' => 0, // Hari ini
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Pembersihan daun sisa pasca pemulihan.',
                    ],
                ],
            ],
            [
                'owner'           => $hsFarm,
                'ip'              => '192.168.1.12',
                'supplier'        => 'Pembibitan Mandiri HS Farm (Hafizar)',
                'kode_bibit'      => 'BIB-HS-003',
                'varietas'        => 'Blackthorn / Duri Hitam (D200)',
                'asal_benih'      => 'Entres Induk D200 Terverifikasi (Blok A2)',
                'jumlah'          => 12,
                'harga'           => 55000,
                'semai_days_ago'  => 38,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Pemeliharaan intensif di bawah paranet 50%.',
                'snapshots'       => [
                    ['days_ago' => 31, 'time' => '08:15:00', 'tinggi_cm' => 11.0, 'jumlah_daun' => 6,  'kondisi' => 'sehat', 'catatan' => 'Daun muda hijau kekuningan cerah khas D200.'],
                    ['days_ago' => 15, 'time' => '08:25:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 9,  'kondisi' => 'sehat', 'catatan' => 'Pertambahan tinggi 4 cm dalam 2 minggu.'],
                    ['days_ago' => 2,  'time' => '08:35:00', 'tinggi_cm' => 20.5, 'jumlah_daun' => 13, 'kondisi' => 'sehat', 'catatan' => 'Percabangan tunas mendatar lebat dan sehat.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 20,
                    'create_time'     => '09:30:00',
                    'update_days_ago' => 4,
                    'update_time'     => '09:05:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis',
                    'batang_atas'     => 'Entres Blackthorn (D200)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Pemilihan entres mata tunas aktif D200.',
                    'final_note'      => 'Sambung pucuk berhasil menyatu rata.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Penyiangan Gulma Polybag',
                        'create_days_ago'  => 2,
                        'create_time'      => '09:00:00',
                        'jadwal_days_diff' => 2,
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Jaga kebersihan media tanam.',
                    ],
                ],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '192.168.1.15',
                'supplier'        => 'Nursery Durian Wak Don',
                'kode_bibit'      => 'BIB-WD-001',
                'varietas'        => 'Masmuar (D168)',
                'asal_benih'      => 'Induk Lokal Desa Resam Lapis (Blok Utama)',
                'jumlah'          => 20,
                'harga'           => 48000,
                'semai_days_ago'  => 58,
                'final_status'    => 'siap_tanam',
                'status_days_ago' => 1,
                'status_time'     => '10:05:00',
                'catatan'         => 'Batch unggulan siap tanam milik Durian Wak Don.',
                'snapshots'       => [
                    ['days_ago' => 50, 'time' => '08:10:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 8,  'kondisi' => 'sehat', 'catatan' => 'Pengukuran awal pasca lepas sungkup.'],
                    ['days_ago' => 33, 'time' => '08:30:00', 'tinggi_cm' => 19.0, 'jumlah_daun' => 12, 'kondisi' => 'sehat', 'catatan' => 'Pertumbuhan daun V-shape sangat aktif.'],
                    ['days_ago' => 11, 'time' => '08:45:00', 'tinggi_cm' => 25.0, 'jumlah_daun' => 16, 'kondisi' => 'sehat', 'catatan' => 'Batang kokoh dan bebas hama daun.'],
                    ['days_ago' => 1,  'time' => '09:30:00', 'tinggi_cm' => 31.0, 'jumlah_daun' => 21, 'kondisi' => 'sehat', 'catatan' => 'Siap dipindahkan ke kebun pembesaran.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 42,
                    'create_time'     => '09:00:00',
                    'update_days_ago' => 23,
                    'update_time'     => '09:15:00',
                    'batang_bawah'    => 'Durian Lokal Bantan',
                    'batang_atas'     => 'Entres Masmuar (D168)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Okulasi tempel/pucuk di rumah naungan.',
                    'final_note'      => 'Tingkat keberhasilan sambungan 95% pada batch ini.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Penyiraman Pagi & Sore + Aklimatisasi',
                        'create_days_ago'  => 20,
                        'create_time'      => '08:30:00',
                        'jadwal_days_diff' => -12,
                        'done_days_ago'    => 12,
                        'done_time'        => '16:20:00',
                        'final_status'     => 'selesai',
                        'catatan'          => 'Rutin sebelum aklimatisasi sinar matahari penuh.',
                    ],
                    [
                        'jenis_perawatan'  => 'Pemeriksaan Label Varietas & Siap Tanam',
                        'create_days_ago'  => 1,
                        'create_time'      => '10:20:00',
                        'jadwal_days_diff' => 0, // Hari ini
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Verifikasi fisik sebelum distribusi ke blok tanam.',
                    ],
                ],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '192.168.1.15',
                'supplier'        => 'Nursery Durian Wak Don',
                'kode_bibit'      => 'BIB-WD-002',
                'varietas'        => 'Super Tembaga',
                'asal_benih'      => 'Pembibitan Wak Don Blok Karantina',
                'jumlah'          => 8,
                'harga'           => 50000,
                'semai_days_ago'  => 44,
                'final_status'    => 'perawatan',
                'status_days_ago' => 0,
                'status_time'     => '08:10:00',
                'catatan'         => 'Dalam penanganan khusus pasca serangan kutu daun.',
                'snapshots'       => [
                    ['days_ago' => 35, 'time' => '08:20:00', 'tinggi_cm' => 13.0, 'jumlah_daun' => 7, 'kondisi' => 'sehat',        'catatan' => 'Awal pembesaran normal.'],
                    ['days_ago' => 13, 'time' => '08:50:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 8, 'kondisi' => 'kurang_sehat', 'catatan' => 'Ditemukan bercak dan kutu putih di bawah daun tembaga.'],
                    ['days_ago' => 0,  'time' => '08:05:00', 'tinggi_cm' => 15.5, 'jumlah_daun' => 5, 'kondisi' => 'kritis',       'catatan' => 'Beberapa daun rontok, memerlukan penyemprotan insektisida nabati segera.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 25,
                    'create_time'     => '09:40:00',
                    'update_days_ago' => 13,
                    'update_time'     => '09:10:00',
                    'batang_bawah'    => 'Durian Lokal Resam Lapis',
                    'batang_atas'     => 'Entres Super Tembaga',
                    'final_status'    => 'gagal',
                    'initial_note'    => 'Penyambungan awal pada batang bawah berdiameter kecil.',
                    'final_note'      => 'Entres mengering karena kelembapan kurang stabil; dijadwalkan okulasi ulang.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Penyemprotan Insektisida Nabati (Kutu Daun)',
                        'create_days_ago'  => 0,
                        'create_time'      => '08:15:00',
                        'jadwal_days_diff' => 0, // Hari ini
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Prioritas tinggi karena status bibit kritis.',
                    ],
                ],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '192.168.1.15',
                'supplier'        => 'Mitra Pembibitan Selatbaru',
                'kode_bibit'      => 'BIB-WD-003',
                'varietas'        => 'Montong',
                'asal_benih'      => 'Entres Montong D159 Bersertifikat (Blok C1)',
                'jumlah'          => 14,
                'harga'           => 42000,
                'semai_days_ago'  => 34,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Pertumbuhan daun lebar khas Montong.',
                'snapshots'       => [
                    ['days_ago' => 26, 'time' => '08:25:00', 'tinggi_cm' => 12.0, 'jumlah_daun' => 6,  'kondisi' => 'sehat', 'catatan' => 'Media sekam bakar + tanah gambut stabil.'],
                    ['days_ago' => 12, 'time' => '08:30:00', 'tinggi_cm' => 16.5, 'jumlah_daun' => 10, 'kondisi' => 'sehat', 'catatan' => 'Tunas baru muncul serentak.'],
                    ['days_ago' => 2,  'time' => '08:40:00', 'tinggi_cm' => 21.0, 'jumlah_daun' => 14, 'kondisi' => 'sehat', 'catatan' => 'Batang kokoh, bebas bercak daun.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 16,
                    'create_time'     => '09:15:00',
                    'update_days_ago' => 3,
                    'update_time'     => '09:00:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis',
                    'batang_atas'     => 'Entres Montong (D159)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Penyambungan pucuk pada polybag pembesaran.',
                    'final_note'      => 'Sambungan kuat dan daun mulai membuka penuh.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Pemupukan Organik Cair',
                        'create_days_ago'  => 2,
                        'create_time'      => '09:10:00',
                        'jadwal_days_diff' => 3,
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Aplikasi semprot pagi hari.',
                    ],
                ],
            ],
        ];

        foreach ($datasets as $item) {
            /** @var User $owner */
            $owner = $item['owner'];
            $ip = $item['ip'];

            if (Bibit::where('kode_bibit', $item['kode_bibit'])->exists()) {
                continue;
            }

            AuditTrailService::setDatabaseActorContext($owner->id, $ip);

            DB::transaction(function () use ($item, $owner, $ip) {
                $firstSnap = $item['snapshots'][0];
                $lastSnap = end($item['snapshots']);

                $semaiDate = $this->dateAgo($item['semai_days_ago']);
                $semaiTs = $this->realisticTimestamp($item['semai_days_ago'], '08:00:00');

                // A. Pengadaan Bibit awal (waktu realistis sesuai tanggal semai)
                $maxBefore = (int) AuditTrail::max('id');
                PengadaanBibit::create([
                    'user_id'       => $owner->id,
                    'nama_supplier' => $item['supplier'],
                    'nama_varietas' => $item['varietas'],
                    'jumlah'        => $item['jumlah'],
                    'harga_satuan'  => $item['harga'],
                    'tanggal'       => $semaiDate,
                    'catatan'       => 'Pengadaan awal batch ' . $item['kode_bibit'],
                ]);
                $this->syncNewTriggerLogs($maxBefore, $semaiTs);

                // B. Daftar Data Bibit (status awal 'aktif')
                $maxBefore = (int) AuditTrail::max('id');
                $bibit = Bibit::create([
                    'user_id'       => $owner->id,
                    'kode_bibit'    => $item['kode_bibit'],
                    'nama_varietas' => $item['varietas'],
                    'asal_benih'    => $item['asal_benih'],
                    'jumlah'        => $item['jumlah'],
                    'status'        => 'aktif',
                    'kondisi'       => $firstSnap['kondisi'],
                    'tanggal_semai' => $semaiDate,
                    'catatan'       => $item['catatan'],
                ]);
                $this->syncNewTriggerLogs($maxBefore, $this->realisticTimestamp($item['semai_days_ago'], '08:15:00'));

                // Fallback non-MySQL
                $this->ensureFallbackLog($maxBefore, [
                    'user_id'         => $owner->id,
                    'waktu_aktivitas' => $this->realisticTimestamp($item['semai_days_ago'], '08:15:00'),
                    'modul'           => 'data_bibit',
                    'jenis_aktivitas' => 'INSERT',
                    'id_record'       => $bibit->id,
                    'bibit_id'        => $bibit->id,
                    'kode_bibit'      => $bibit->kode_bibit,
                    'data_lama'       => null,
                    'data_baru'       => $bibit->only(['kode_bibit', 'nama_varietas', 'status', 'kondisi', 'tanggal_semai']),
                    'keterangan'      => "Menambahkan data bibit {$bibit->kode_bibit} ({$bibit->nama_varietas})",
                    'ip_address'      => $ip,
                ]);

                // C. Hasil Okulasi (dicatat sebagai 'proses', lalu di-UPDATE ke hasil akhir di tanggal berikutnya)
                if (!empty($item['okulasi'])) {
                    $ok = $item['okulasi'];
                    $okCreateDate = $this->dateAgo($ok['create_days_ago']);
                    $okCreateTs = $this->realisticTimestamp($ok['create_days_ago'], $ok['create_time']);
                    $okUpdateTs = $this->realisticTimestamp($ok['update_days_ago'], $ok['update_time']);

                    $maxBefore = (int) AuditTrail::max('id');
                    $okulasi = HasilOkulasi::create([
                        'user_id'         => $owner->id,
                        'bibit_id'        => $bibit->id,
                        'tanggal_okulasi' => $okCreateDate,
                        'batang_bawah'    => $ok['batang_bawah'],
                        'batang_atas'     => $ok['batang_atas'],
                        'status_okulasi'  => 'proses',
                        'keterangan'      => $ok['initial_note'],
                    ]);
                    $this->syncNewTriggerLogs($maxBefore, $okCreateTs);

                    $this->ensureFallbackLog($maxBefore, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $okCreateTs,
                        'modul'           => 'hasil_okulasi',
                        'jenis_aktivitas' => 'INSERT',
                        'id_record'       => $okulasi->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => null,
                        'data_baru'       => ['batang_bawah' => $ok['batang_bawah'], 'batang_atas' => $ok['batang_atas'], 'status_okulasi' => 'proses', 'tanggal_okulasi' => $okCreateDate],
                        'keterangan'      => "Mencatat okulasi baru ({$bibit->kode_bibit}) dalam proses",
                        'ip_address'      => $ip,
                    ]);

                    // Update status okulasi menjadi berhasil / gagal beberapa minggu kemudian
                    $maxBefore = (int) AuditTrail::max('id');
                    $okulasi->update([
                        'status_okulasi' => $ok['final_status'],
                        'keterangan'     => $ok['final_note'],
                    ]);
                    $this->syncNewTriggerLogs($maxBefore, $okUpdateTs);

                    $this->ensureFallbackLog($maxBefore, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $okUpdateTs,
                        'modul'           => 'hasil_okulasi',
                        'jenis_aktivitas' => 'UPDATE',
                        'id_record'       => $okulasi->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => ['status_okulasi' => 'proses'],
                        'data_baru'       => ['batang_bawah' => $ok['batang_bawah'], 'batang_atas' => $ok['batang_atas'], 'status_okulasi' => $ok['final_status'], 'tanggal_okulasi' => $okCreateDate],
                        'keterangan'      => "Memperbarui hasil okulasi {$bibit->kode_bibit} menjadi {$ok['final_status']}",
                        'ip_address'      => $ip,
                    ]);
                }

                // D. Kondisi Pertumbuhan bertahap hingga bulan ini & hari ini
                $monitoring = null;
                foreach ($item['snapshots'] as $idx => $snap) {
                    $snapDate = $this->dateAgo($snap['days_ago']);
                    $snapTs = $this->realisticTimestamp($snap['days_ago'], $snap['time']);

                    $maxBefore = (int) AuditTrail::max('id');
                    if ($idx === 0) {
                        $monitoring = MonitoringBibit::create([
                            'user_id'     => $owner->id,
                            'bibit_id'    => $bibit->id,
                            'tinggi_cm'   => $snap['tinggi_cm'],
                            'jumlah_daun' => $snap['jumlah_daun'],
                            'kondisi'     => $snap['kondisi'],
                            'catatan'     => $snap['catatan'],
                            'tanggal'     => $snapDate,
                        ]);
                    } else {
                        $monitoring->update([
                            'tinggi_cm'   => $snap['tinggi_cm'],
                            'jumlah_daun' => $snap['jumlah_daun'],
                            'kondisi'     => $snap['kondisi'],
                            'catatan'     => $snap['catatan'],
                            'tanggal'     => $snapDate,
                        ]);
                    }
                    $this->syncNewTriggerLogs($maxBefore, $snapTs);

                    $this->ensureFallbackLog($maxBefore, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $snapTs,
                        'modul'           => 'kondisi_pertumbuhan',
                        'jenis_aktivitas' => $idx === 0 ? 'INSERT' : 'UPDATE',
                        'id_record'       => $monitoring->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => $idx === 0 ? null : $item['snapshots'][$idx - 1],
                        'data_baru'       => [
                            'tanggal'     => $snapDate,
                            'tinggi_cm'   => $snap['tinggi_cm'],
                            'jumlah_daun' => $snap['jumlah_daun'],
                            'kondisi'     => $snap['kondisi'],
                            'catatan'     => $snap['catatan'],
                        ],
                        'keterangan'      => "Pencatatan kondisi pertumbuhan {$bibit->kode_bibit}",
                        'ip_address'      => $ip,
                    ]);

                    // Sinkron kondisi bibit bila berubah
                    if ($bibit->kondisi !== $snap['kondisi']) {
                        $maxBibit = (int) AuditTrail::max('id');
                        $bibit->update(['kondisi' => $snap['kondisi']]);
                        $this->syncNewTriggerLogs($maxBibit, $snapTs);
                    }
                }

                // E. Jadwal Perawatan (dibuat 'pending', lalu yang lampau di-UPDATE 'selesai')
                foreach ($item['jadwal'] as $j) {
                    $jadwalCreateTs = $this->realisticTimestamp($j['create_days_ago'], $j['create_time']);
                    $jadwalTargetDate = $this->now->copy()->addDays($j['jadwal_days_diff'])->toDateString();

                    $maxBefore = (int) AuditTrail::max('id');
                    $jadwal = JadwalPerawatanBibit::create([
                        'user_id'         => $owner->id,
                        'bibit_id'        => $bibit->id,
                        'jenis_perawatan' => $j['jenis_perawatan'],
                        'tanggal_jadwal'  => $jadwalTargetDate,
                        'status'          => 'pending',
                        'catatan'         => $j['catatan'],
                    ]);
                    $this->syncNewTriggerLogs($maxBefore, $jadwalCreateTs);

                    $this->ensureFallbackLog($maxBefore, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $jadwalCreateTs,
                        'modul'           => 'jadwal_perawatan',
                        'jenis_aktivitas' => 'INSERT',
                        'id_record'       => $jadwal->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => null,
                        'data_baru'       => ['jenis_perawatan' => $j['jenis_perawatan'], 'tanggal_jadwal' => $jadwalTargetDate, 'status' => 'pending'],
                        'keterangan'      => "Menjadwalkan perawatan {$j['jenis_perawatan']} ({$bibit->kode_bibit})",
                        'ip_address'      => $ip,
                    ]);

                    if ($j['final_status'] === 'selesai' && $j['done_days_ago'] !== null) {
                        $doneTs = $this->realisticTimestamp($j['done_days_ago'], $j['done_time']);
                        $maxDone = (int) AuditTrail::max('id');
                        $jadwal->update(['status' => 'selesai']);
                        $this->syncNewTriggerLogs($maxDone, $doneTs);

                        $this->ensureFallbackLog($maxDone, [
                            'user_id'         => $owner->id,
                            'waktu_aktivitas' => $doneTs,
                            'modul'           => 'jadwal_perawatan',
                            'jenis_aktivitas' => 'UPDATE',
                            'id_record'       => $jadwal->id,
                            'bibit_id'        => $bibit->id,
                            'kode_bibit'      => $bibit->kode_bibit,
                            'data_lama'       => ['status' => 'pending'],
                            'data_baru'       => ['jenis_perawatan' => $j['jenis_perawatan'], 'tanggal_jadwal' => $jadwalTargetDate, 'status' => 'selesai'],
                            'keterangan'      => "Menyelesaikan perawatan {$j['jenis_perawatan']} ({$bibit->kode_bibit})",
                            'ip_address'      => $ip,
                        ]);
                    }
                }

                // F. Update status akhir bibit ('aktif' -> 'siap_tanam' atau 'perawatan')
                if ($item['final_status'] !== 'aktif' && $item['status_days_ago'] !== null) {
                    $statusTs = $this->realisticTimestamp($item['status_days_ago'], $item['status_time']);
                    $maxStatus = (int) AuditTrail::max('id');
                    $bibit->update(['status' => $item['final_status']]);
                    $this->syncNewTriggerLogs($maxStatus, $statusTs);

                    $this->ensureFallbackLog($maxStatus, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $statusTs,
                        'modul'           => 'data_bibit',
                        'jenis_aktivitas' => 'UPDATE',
                        'id_record'       => $bibit->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => ['status' => 'aktif'],
                        'data_baru'       => ['status' => $item['final_status']],
                        'keterangan'      => "Memperbarui status bibit {$bibit->kode_bibit} menjadi {$item['final_status']}",
                        'ip_address'      => $ip,
                    ]);
                }

                // G. Notifikasi Petani
                if ($item['final_status'] === 'siap_tanam') {
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: "Bibit Siap Tanam ({$bibit->kode_bibit})",
                        pesan: "Batch {$bibit->kode_bibit} ({$bibit->nama_varietas}) telah mencapai tinggi {$lastSnap['tinggi_cm']} cm dan berstatus Siap Tanam.",
                        type: 'success',
                        url: route('portal.pembibitan.bibit.index', [], false)
                    );
                }

                if ($lastSnap['kondisi'] === 'kritis') {
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: "Peringatan Kondisi Bibit Kritis ({$bibit->kode_bibit})",
                        pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) terdeteksi berkondisi Kritis hari ini dan perlu segera ditangani.",
                        type: 'danger',
                        url: route('portal.pembibitan.monitoring.index', [], false)
                    );
                }

                if (!empty($item['okulasi']) && in_array($item['okulasi']['final_status'], ['berhasil', 'gagal'], true)) {
                    $isSuccess = $item['okulasi']['final_status'] === 'berhasil';
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: ($isSuccess ? 'Okulasi Berhasil' : 'Okulasi Gagal') . " ({$bibit->kode_bibit})",
                        pesan: "Hasil okulasi {$item['okulasi']['batang_atas']} pada {$bibit->kode_bibit} berstatus {$item['okulasi']['final_status']}.",
                        type: $isSuccess ? 'success' : 'warning',
                        url: route('portal.pembibitan.okulasi.index', [], false)
                    );
                }
            });
        }

        // 3. Histori Aktivitas Aplikasi Real (LOGIN, AKSES, LOGOUT) hingga HARI INI
        $this->seedUserSessionLogsOnce($hsFarm, '192.168.1.12', [
            ['days_ago' => 10, 'time' => '08:15:00', 'aksi' => 'LOGIN',  'modul' => 'autentikasi',          'ket' => "{$hsFarm->name} login ke sistem (jalur: web)."],
            ['days_ago' => 10, 'time' => '08:17:00', 'aksi' => 'AKSES',  'modul' => 'kondisi_pertumbuhan',  'ket' => "{$hsFarm->name} membuka modul Kondisi Pertumbuhan."],
            ['days_ago' => 10, 'time' => '09:12:00', 'aksi' => 'LOGOUT', 'modul' => 'autentikasi',          'ket' => "{$hsFarm->name} logout dari sistem."],
            ['days_ago' => 1,  'time' => '08:30:00', 'aksi' => 'LOGIN',  'modul' => 'autentikasi',          'ket' => "{$hsFarm->name} login ke sistem (jalur: web)."],
            ['days_ago' => 1,  'time' => '09:20:00', 'aksi' => 'AKSES',  'modul' => 'riwayat_perkembangan', 'ket' => "{$hsFarm->name} meninjau grafik Riwayat Perkembangan BIB-HS-001."],
            ['days_ago' => 0,  'time' => '08:05:00', 'aksi' => 'LOGIN',  'modul' => 'autentikasi',          'ket' => "{$hsFarm->name} login ke sistem (jalur: web)."],
        ]);

        $this->seedUserSessionLogsOnce($wakDon, '192.168.1.15', [
            ['days_ago' => 13, 'time' => '08:35:00', 'aksi' => 'LOGIN',  'modul' => 'autentikasi',          'ket' => "{$wakDon->name} login ke sistem (jalur: web)."],
            ['days_ago' => 13, 'time' => '09:18:00', 'aksi' => 'LOGOUT', 'modul' => 'autentikasi',          'ket' => "{$wakDon->name} logout dari sistem."],
            ['days_ago' => 1,  'time' => '09:20:00', 'aksi' => 'LOGIN',  'modul' => 'autentikasi',          'ket' => "{$wakDon->name} login ke sistem (jalur: web)."],
            ['days_ago' => 0,  'time' => '07:55:00', 'aksi' => 'LOGIN',  'modul' => 'autentikasi',          'ket' => "{$wakDon->name} login ke sistem (jalur: web)."],
            ['days_ago' => 0,  'time' => '08:20:00', 'aksi' => 'AKSES',  'modul' => 'kondisi_pertumbuhan',  'ket' => "{$wakDon->name} memeriksa kondisi kritis BIB-WD-002."],
        ]);

        // 4. Simulasi keamanan: 3x percobaan login gagal hari ini dari IP luar untuk deteksi Audit Trail Admin
        $demoFailIp = '192.168.1.99';
        $existingDemoFails = AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')
            ->where('ip_address', $demoFailIp)
            ->where('waktu_aktivitas', '>=', $this->now->copy()->subDay())
            ->count();

        for ($i = $existingDemoFails; $i < 3; $i++) {
            $failTs = $this->now->copy()->subMinutes(45 - ($i * 10))->format('Y-m-d H:i:s');
            AuditTrail::create([
                'user_id'         => null,
                'waktu_aktivitas' => $failTs,
                'modul'           => 'autentikasi',
                'jenis_aktivitas' => 'LOGIN_GAGAL',
                'data_baru'       => ['email' => 'percobaan_gagal@example.com', 'ip' => $demoFailIp],
                'keterangan'      => 'Percobaan login gagal berulang pada portal web.',
                'ip_address'      => $demoFailIp,
                'created_at'      => $failTs,
                'updated_at'      => $failTs,
            ]);
        }

        // 5. Sinkronisasi notifikasi jadwal perawatan hari ini & peringatan keamanan Admin
        NotificationService::syncFarmerScheduleReminders($hsFarm->id);
        NotificationService::syncFarmerScheduleReminders($wakDon->id);
        NotificationService::syncAdminSecurityNotifications();

        if ($admin) {
            $this->seedNotificationOnce(
                userId: $admin->id,
                judul: 'Deteksi Login Gagal Berulang',
                pesan: "IP {$demoFailIp} tercatat 3x gagal login hari ini dalam 24 jam terakhir.",
                type: 'danger',
                url: '/admin/audit-trail?jenis_aktivitas=LOGIN_GAGAL'
            );
        }

        AuditTrailService::clearDatabaseActorContext();
    }

    private function dateAgo(int $daysAgo): string
    {
        return $this->now->copy()->subDays($daysAgo)->toDateString();
    }

    /**
     * Menghasilkan timestamp WIB realistis yang tidak pernah melewati waktu sekarang.
     */
    private function realisticTimestamp(int $daysAgo, string $preferredTime): string
    {
        $candidate = $this->now->copy()->subDays($daysAgo)->setTimeFromTimeString($preferredTime);
        if ($candidate->gt($this->now)) {
            $minutesAgo = 25 - min(20, (int) substr($preferredTime, 3, 2) % 15);
            return $this->now->copy()->subMinutes(max(3, $minutesAgo))->format('Y-m-d H:i:s');
        }
        return $candidate->format('Y-m-d H:i:s');
    }

    private function syncNewTriggerLogs(int $maxAuditIdBefore, string $timestamp): void
    {
        AuditTrail::where('id', '>', $maxAuditIdBefore)
            ->update([
                'waktu_aktivitas' => $timestamp,
                'created_at'      => $timestamp,
                'updated_at'      => $timestamp,
            ]);
    }

    private function ensureFallbackLog(int $maxAuditIdBefore, array $payload): void
    {
        if (AuditTrail::where('id', '>', $maxAuditIdBefore)->exists()) {
            return;
        }

        AuditTrail::create(array_merge($payload, [
            'created_at' => $payload['waktu_aktivitas'],
            'updated_at' => $payload['waktu_aktivitas'],
        ]));
    }

    private function seedUserSessionLogsOnce(User $user, string $ip, array $entries): void
    {
        foreach ($entries as $entry) {
            $ts = $this->realisticTimestamp($entry['days_ago'], $entry['time']);
            $exists = AuditTrail::where('user_id', $user->id)
                ->where('jenis_aktivitas', $entry['aksi'])
                ->where('modul', $entry['modul'])
                ->where('keterangan', $entry['ket'])
                ->whereDate('waktu_aktivitas', substr($ts, 0, 10))
                ->exists();

            if ($exists) {
                continue;
            }

            AuditTrail::create([
                'user_id'         => $user->id,
                'waktu_aktivitas' => $ts,
                'modul'           => $entry['modul'],
                'jenis_aktivitas' => $entry['aksi'],
                'keterangan'      => $entry['ket'],
                'ip_address'      => $ip,
                'created_at'      => $ts,
                'updated_at'      => $ts,
            ]);
        }
    }

    private function resolveAdminAccount(): ?User
    {
        $admin = User::where('email', 'admin@gmail.com')->first()
            ?? User::where('role', 'admin')->first();

        if ($admin) {
            if (empty($admin->username) && !User::where('username', 'admin_agrismart')->exists()) {
                $admin->username = 'admin_agrismart';
                $admin->save();
            }
            return $admin;
        }

        return User::create([
            'name'              => 'Admin AgriSmart',
            'username'          => 'admin_agrismart',
            'email'             => 'admin@agrismart.id',
            'password'          => Hash::make('password123'),
            'role'              => 'admin',
            'email_verified_at' => $this->now,
        ]);
    }

    private function resolvePartnerAccount(
        string $email,
        string $defaultName,
        string $defaultUsername,
        string $alamat
    ): User {
        $existing = User::where('email', $email)->first();
        if ($existing) {
            $dirty = false;
            if (empty($existing->username) && !User::where('username', $defaultUsername)->exists()) {
                $existing->username = $defaultUsername;
                $dirty = true;
            }
            if (empty($existing->alamat)) {
                $existing->alamat = $alamat;
                $dirty = true;
            }
            if ($dirty) {
                $existing->save();
            }
            return $existing;
        }

        return User::create([
            'name'              => $defaultName,
            'username'          => User::where('username', $defaultUsername)->exists() ? null : $defaultUsername,
            'email'             => $email,
            'password'          => Hash::make('password123'),
            'role'              => 'pekebun',
            'alamat'            => $alamat,
            'email_verified_at' => $this->now,
        ]);
    }

    private function seedNotificationOnce(
        int $userId,
        string $judul,
        string $pesan,
        string $type,
        string $url
    ): void {
        $exists = Notifikasi::where('user_id', $userId)->where('judul', $judul)->exists();
        if (!$exists) {
            NotificationService::sendToUser($userId, $judul, $pesan, $type, $url);
        }
    }
}
