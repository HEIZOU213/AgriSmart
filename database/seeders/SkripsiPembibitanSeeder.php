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

    /**
     * Kumpulkan jejak hari & modul aktivitas per aktor untuk membangun log LOGIN / AKSES / LOGOUT kronologis.
     *
     * @var array<int, array<int, array{user: User, ip: string, time: string, modul: string, path: string, bibit_id: ?int, kode_bibit: ?string}>>
     */
    private array $activitySessions = [];

    public function run(): void
    {
        $this->now = now();
        $this->activitySessions = [];

        // 1. Pastikan Katalog Daun terisi lengkap (7 varietas referensi nyata)
        (new KatalogDaunSeeder())->run();

        // 2. Pastikan akun Admin & dua mitra perkebunan Bengkalis tersedia (akun existing TIDAK pernah dihapus)
        $admin = $this->resolveAdminAccount();
        $hsFarm = $this->resolvePartnerAccount(
            email: 'hsfarmdurianbengkalis@gmail.com',
            defaultName: 'HS Farm Durian Bengkalis',
            defaultUsername: 'hsfarm_bengkalis',
            alamat: 'Jalan Mentalus, Desa Jangkang, Kecamatan Bantan, Kabupaten Bengkalis, Riau'
        );
        $wakDon = $this->resolvePartnerAccount(
            email: 'wakdon@agrismart.id',
            defaultName: 'Durian Wak Don Bengkalis (Syahri Romadona)',
            defaultUsername: 'wakdon_bengkalis',
            alamat: "Jalan H. Ja'far, Desa Resam Lapis, Kecamatan Bantan, Kabupaten Bengkalis, Riau"
        );

        // 3. Bersihkan data lama modul pembibitan, audit trail, dan notifikasi (kecuali tabel users & katalog_daun)
        //    agar data setiap modul 100% identik dengan Audit Trail.
        $this->resetPembibitanAndAuditTables();

        // 4. Dataset nyata: tepat 5 data inputan bibit individual (1 kode = 1 bibit) per mitra per modul
        //    (total 10 bibit, 10 pengadaan, 10 hasil okulasi, 10 monitoring terkini + riwayat audit, dan jadwal perawatan).
        $datasets = $this->buildDatasets($hsFarm, $wakDon);

        foreach ($datasets as $item) {
            /** @var User $owner */
            $owner = $item['owner'];
            $ip = $item['ip'];

            AuditTrailService::setDatabaseActorContext($owner->id, $ip);

            DB::transaction(function () use ($item, $owner, $ip) {
                $firstSnap = $item['snapshots'][0];
                $lastSnap = end($item['snapshots']);

                $semaiDate = $this->dateAgo($item['semai_days_ago']);
                $pengadaanTs = $this->realisticTimestamp($item['semai_days_ago'], '08:05:00');
                $bibitTs = $this->realisticTimestamp($item['semai_days_ago'], '08:15:00');

                // A. Data Bibit (dibuat lebih dulu agar relasi bibit_id pada pengadaan juga terhubung konsisten)
                $maxBefore = (int) AuditTrail::max('id');
                $bibit = new Bibit([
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
                $bibit->timestamps = false;
                $bibit->created_at = $bibitTs;
                $bibit->updated_at = $bibitTs;
                $bibit->save();

                $this->syncNewTriggerLogs($maxBefore, $bibitTs);
                $this->ensureFallbackLog($maxBefore, [
                    'user_id'         => $owner->id,
                    'waktu_aktivitas' => $bibitTs,
                    'modul'           => 'data_bibit',
                    'jenis_aktivitas' => 'INSERT',
                    'id_record'       => $bibit->id,
                    'bibit_id'        => $bibit->id,
                    'kode_bibit'      => $bibit->kode_bibit,
                    'data_lama'       => null,
                    'data_baru'       => $bibit->only(['kode_bibit', 'nama_varietas', 'asal_benih', 'jumlah', 'status', 'kondisi', 'tanggal_semai', 'catatan']),
                    'keterangan'      => "Menambahkan data bibit {$bibit->kode_bibit} ({$bibit->nama_varietas})",
                    'ip_address'      => $ip,
                ]);
                $this->trackActivity($owner, $ip, $bibitTs, 'data_bibit', 'portal/pembibitan/bibit', $bibit->id, $bibit->kode_bibit);

                // B. Pengadaan Bibit (5 data per mitra, selaras varietas, jumlah, supplier, & tanggal dengan batch bibit)
                $maxBefore = (int) AuditTrail::max('id');
                $pengadaan = new PengadaanBibit([
                    'user_id'       => $owner->id,
                    'nama_supplier' => $item['supplier'],
                    'nama_varietas' => $item['varietas'],
                    'jumlah'        => $item['jumlah'],
                    'harga_satuan'  => $item['harga'],
                    'tanggal'       => $semaiDate,
                    'catatan'       => "Pengadaan awal bibit {$item['kode_bibit']} ({$item['asal_benih']}).",
                ]);
                $pengadaan->timestamps = false;
                $pengadaan->created_at = $pengadaanTs;
                $pengadaan->updated_at = $pengadaanTs;
                $pengadaan->save();

                $this->syncNewTriggerLogs($maxBefore, $pengadaanTs);
                $this->ensureFallbackLog($maxBefore, [
                    'user_id'         => $owner->id,
                    'waktu_aktivitas' => $pengadaanTs,
                    'modul'           => 'pengadaan_bibit',
                    'jenis_aktivitas' => 'INSERT',
                    'id_record'       => $pengadaan->id,
                    'bibit_id'        => null,
                    'kode_bibit'      => null,
                    'data_lama'       => null,
                    'data_baru'       => $pengadaan->only(['nama_supplier', 'nama_varietas', 'jumlah', 'harga_satuan', 'tanggal', 'catatan']),
                    'keterangan'      => "Mencatat pengadaan bibit {$item['varietas']} sebanyak {$item['jumlah']} dari {$item['supplier']}",
                    'ip_address'      => $ip,
                ]);
                $this->trackActivity($owner, $ip, $pengadaanTs, 'pengadaan_bibit', 'portal/pembibitan/pengadaan');

                // C. Hasil Okulasi (5 data per mitra; dicatat 'proses' dulu lalu di-UPDATE jika sudah ada hasil evaluasi)
                $ok = $item['okulasi'];
                $okCreateDate = $this->dateAgo($ok['create_days_ago']);
                $okCreateTs = $this->realisticTimestamp($ok['create_days_ago'], $ok['create_time']);

                $maxBefore = (int) AuditTrail::max('id');
                $okulasi = new HasilOkulasi([
                    'user_id'         => $owner->id,
                    'bibit_id'        => $bibit->id,
                    'tanggal_okulasi' => $okCreateDate,
                    'batang_bawah'    => $ok['batang_bawah'],
                    'batang_atas'     => $ok['batang_atas'],
                    'status_okulasi'  => 'proses',
                    'keterangan'      => $ok['initial_note'],
                ]);
                $okulasi->timestamps = false;
                $okulasi->created_at = $okCreateTs;
                $okulasi->updated_at = $okCreateTs;
                $okulasi->save();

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
                    'data_baru'       => $okulasi->only(['bibit_id', 'tanggal_okulasi', 'batang_bawah', 'batang_atas', 'status_okulasi', 'keterangan']),
                    'keterangan'      => "Mencatat hasil okulasi untuk bibit {$bibit->kode_bibit}",
                    'ip_address'      => $ip,
                ]);
                $this->trackActivity($owner, $ip, $okCreateTs, 'hasil_okulasi', 'portal/pembibitan/okulasi', $bibit->id, $bibit->kode_bibit);

                if ($ok['final_status'] !== 'proses' && $ok['update_days_ago'] !== null) {
                    $okUpdateTs = $this->realisticTimestamp($ok['update_days_ago'], $ok['update_time']);
                    $oldOk = $okulasi->only(['bibit_id', 'tanggal_okulasi', 'batang_bawah', 'batang_atas', 'status_okulasi', 'keterangan']);

                    $maxBefore = (int) AuditTrail::max('id');
                    $okulasi->timestamps = false;
                    $okulasi->status_okulasi = $ok['final_status'];
                    $okulasi->keterangan = $ok['final_note'];
                    $okulasi->updated_at = $okUpdateTs;
                    $okulasi->save();

                    $this->syncNewTriggerLogs($maxBefore, $okUpdateTs);
                    $this->ensureFallbackLog($maxBefore, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $okUpdateTs,
                        'modul'           => 'hasil_okulasi',
                        'jenis_aktivitas' => 'UPDATE',
                        'id_record'       => $okulasi->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => $oldOk,
                        'data_baru'       => $okulasi->only(['bibit_id', 'tanggal_okulasi', 'batang_bawah', 'batang_atas', 'status_okulasi', 'keterangan']),
                        'keterangan'      => "Memperbarui hasil okulasi bibit {$bibit->kode_bibit}",
                        'ip_address'      => $ip,
                    ]);
                    $this->trackActivity($owner, $ip, $okUpdateTs, 'hasil_okulasi', 'portal/pembibitan/okulasi', $bibit->id, $bibit->kode_bibit);
                }

                // D. Kondisi Pertumbuhan (5 record aktif per mitra dengan beberapa pencatatan historis di Audit Trail)
                $monitoring = null;
                foreach ($item['snapshots'] as $idx => $snap) {
                    $snapDate = $this->dateAgo($snap['days_ago']);
                    $snapTs = $this->realisticTimestamp($snap['days_ago'], $snap['time']);

                    $maxBefore = (int) AuditTrail::max('id');
                    if ($idx === 0) {
                        $monitoring = new MonitoringBibit([
                            'user_id'     => $owner->id,
                            'bibit_id'    => $bibit->id,
                            'tinggi_cm'   => $snap['tinggi_cm'],
                            'jumlah_daun' => $snap['jumlah_daun'],
                            'kondisi'     => $snap['kondisi'],
                            'catatan'     => $snap['catatan'],
                            'tanggal'     => $snapDate,
                        ]);
                        $monitoring->timestamps = false;
                        $monitoring->created_at = $snapTs;
                        $monitoring->updated_at = $snapTs;
                        $monitoring->save();
                    } else {
                        $oldMon = $monitoring->only(['bibit_id', 'tanggal', 'tinggi_cm', 'jumlah_daun', 'kondisi', 'catatan']);
                        $monitoring->timestamps = false;
                        $monitoring->fill([
                            'tinggi_cm'   => $snap['tinggi_cm'],
                            'jumlah_daun' => $snap['jumlah_daun'],
                            'kondisi'     => $snap['kondisi'],
                            'catatan'     => $snap['catatan'],
                            'tanggal'     => $snapDate,
                        ]);
                        $monitoring->updated_at = $snapTs;
                        $monitoring->save();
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
                        'data_lama'       => $idx === 0 ? null : ($oldMon ?? null),
                        'data_baru'       => [
                            'bibit_id'    => $bibit->id,
                            'tanggal'     => $snapDate,
                            'tinggi_cm'   => $snap['tinggi_cm'],
                            'jumlah_daun' => $snap['jumlah_daun'],
                            'kondisi'     => $snap['kondisi'],
                            'catatan'     => $snap['catatan'],
                        ],
                        'keterangan'      => ($idx === 0 ? 'Mencatat' : 'Memperbarui') . " kondisi pertumbuhan bibit {$bibit->kode_bibit}",
                        'ip_address'      => $ip,
                    ]);
                    $this->trackActivity($owner, $ip, $snapTs, 'kondisi_pertumbuhan', 'portal/pembibitan/monitoring', $bibit->id, $bibit->kode_bibit);

                    // Sinkron kondisi pada tabel bibit bila berubah (persis seperti PmbMonitoringController::store/update)
                    if ($bibit->kondisi !== $snap['kondisi']) {
                        $oldBibitData = $bibit->only(['kode_bibit', 'nama_varietas', 'asal_benih', 'jumlah', 'status', 'kondisi', 'tanggal_semai', 'catatan']);
                        $maxBibit = (int) AuditTrail::max('id');
                        $bibit->timestamps = false;
                        $bibit->kondisi = $snap['kondisi'];
                        $bibit->updated_at = $snapTs;
                        $bibit->save();

                        $this->syncNewTriggerLogs($maxBibit, $snapTs);
                        $this->ensureFallbackLog($maxBibit, [
                            'user_id'         => $owner->id,
                            'waktu_aktivitas' => $snapTs,
                            'modul'           => 'data_bibit',
                            'jenis_aktivitas' => 'UPDATE',
                            'id_record'       => $bibit->id,
                            'bibit_id'        => $bibit->id,
                            'kode_bibit'      => $bibit->kode_bibit,
                            'data_lama'       => $oldBibitData,
                            'data_baru'       => $bibit->only(['kode_bibit', 'nama_varietas', 'asal_benih', 'jumlah', 'status', 'kondisi', 'tanggal_semai', 'catatan']),
                            'keterangan'      => "Memperbarui data bibit {$bibit->kode_bibit}",
                            'ip_address'      => $ip,
                        ]);
                    }
                }

                // E. Jadwal Perawatan (dibuat 'pending', lalu yang lampau di-UPDATE 'selesai')
                foreach ($item['jadwal'] as $j) {
                    $jadwalCreateTs = $this->realisticTimestamp($j['create_days_ago'], $j['create_time']);
                    $jadwalTargetDate = $this->now->copy()->addDays($j['jadwal_days_diff'])->toDateString();

                    $maxBefore = (int) AuditTrail::max('id');
                    $jadwal = new JadwalPerawatanBibit([
                        'user_id'         => $owner->id,
                        'bibit_id'        => $bibit->id,
                        'jenis_perawatan' => $j['jenis_perawatan'],
                        'tanggal_jadwal'  => $jadwalTargetDate,
                        'status'          => 'pending',
                        'catatan'         => $j['catatan'],
                    ]);
                    $jadwal->timestamps = false;
                    $jadwal->created_at = $jadwalCreateTs;
                    $jadwal->updated_at = $jadwalCreateTs;
                    $jadwal->save();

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
                        'data_baru'       => ['bibit_id' => $bibit->id, 'jenis_perawatan' => $j['jenis_perawatan'], 'tanggal_jadwal' => $jadwalTargetDate, 'status' => 'pending', 'catatan' => $j['catatan']],
                        'keterangan'      => "Menambah jadwal perawatan ({$j['jenis_perawatan']}) untuk bibit {$bibit->kode_bibit}",
                        'ip_address'      => $ip,
                    ]);
                    $this->trackActivity($owner, $ip, $jadwalCreateTs, 'jadwal_perawatan', 'portal/pembibitan/jadwal', $bibit->id, $bibit->kode_bibit);

                    if ($j['final_status'] === 'selesai' && $j['done_days_ago'] !== null) {
                        $doneTs = $this->realisticTimestamp($j['done_days_ago'], $j['done_time']);
                        $oldJadwal = ['bibit_id' => $bibit->id, 'jenis_perawatan' => $j['jenis_perawatan'], 'tanggal_jadwal' => $jadwalTargetDate, 'status' => 'pending', 'catatan' => $j['catatan']];

                        $maxDone = (int) AuditTrail::max('id');
                        $jadwal->timestamps = false;
                        $jadwal->status = 'selesai';
                        $jadwal->updated_at = $doneTs;
                        $jadwal->save();

                        $this->syncNewTriggerLogs($maxDone, $doneTs);
                        $this->ensureFallbackLog($maxDone, [
                            'user_id'         => $owner->id,
                            'waktu_aktivitas' => $doneTs,
                            'modul'           => 'jadwal_perawatan',
                            'jenis_aktivitas' => 'UPDATE',
                            'id_record'       => $jadwal->id,
                            'bibit_id'        => $bibit->id,
                            'kode_bibit'      => $bibit->kode_bibit,
                            'data_lama'       => $oldJadwal,
                            'data_baru'       => ['bibit_id' => $bibit->id, 'jenis_perawatan' => $j['jenis_perawatan'], 'tanggal_jadwal' => $jadwalTargetDate, 'status' => 'selesai', 'catatan' => $j['catatan']],
                            'keterangan'      => "Memperbarui jadwal perawatan bibit {$bibit->kode_bibit}",
                            'ip_address'      => $ip,
                        ]);
                        $this->trackActivity($owner, $ip, $doneTs, 'jadwal_perawatan', 'portal/pembibitan/jadwal', $bibit->id, $bibit->kode_bibit);
                    }
                }

                // F. Update status akhir bibit ('aktif' -> 'siap_tanam' atau 'perawatan')
                if ($item['final_status'] !== 'aktif' && $item['status_days_ago'] !== null) {
                    $statusTs = $this->realisticTimestamp($item['status_days_ago'], $item['status_time']);
                    $oldBibitData = $bibit->only(['kode_bibit', 'nama_varietas', 'asal_benih', 'jumlah', 'status', 'kondisi', 'tanggal_semai', 'catatan']);

                    $maxStatus = (int) AuditTrail::max('id');
                    $bibit->timestamps = false;
                    $bibit->status = $item['final_status'];
                    $bibit->updated_at = $statusTs;
                    $bibit->save();

                    $this->syncNewTriggerLogs($maxStatus, $statusTs);
                    $this->ensureFallbackLog($maxStatus, [
                        'user_id'         => $owner->id,
                        'waktu_aktivitas' => $statusTs,
                        'modul'           => 'data_bibit',
                        'jenis_aktivitas' => 'UPDATE',
                        'id_record'       => $bibit->id,
                        'bibit_id'        => $bibit->id,
                        'kode_bibit'      => $bibit->kode_bibit,
                        'data_lama'       => $oldBibitData,
                        'data_baru'       => $bibit->only(['kode_bibit', 'nama_varietas', 'asal_benih', 'jumlah', 'status', 'kondisi', 'tanggal_semai', 'catatan']),
                        'keterangan'      => "Memperbarui data bibit {$bibit->kode_bibit}",
                        'ip_address'      => $ip,
                    ]);
                    $this->trackActivity($owner, $ip, $statusTs, 'data_bibit', 'portal/pembibitan/bibit', $bibit->id, $bibit->kode_bibit);
                }

                // G. Notifikasi Petani yang konsisten 100% dengan status/kondisi/okulasi aktual
                if ($item['final_status'] === 'siap_tanam') {
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: "Bibit Siap Tanam ({$bibit->kode_bibit})",
                        pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) mencapai tinggi {$lastSnap['tinggi_cm']} cm dan kini berstatus Siap Tanam.",
                        type: 'success',
                        url: route('portal.pembibitan.bibit.index', ['status' => 'siap_tanam'], false),
                        timestamp: $this->realisticTimestamp($item['status_days_ago'], $item['status_time'])
                    );
                }

                if ($lastSnap['kondisi'] === 'kritis') {
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: "Peringatan Kondisi Bibit Kritis ({$bibit->kode_bibit})",
                        pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) terdeteksi dalam kondisi KRITIS. Segera lakukan penanganan perawatan.",
                        type: 'danger',
                        url: route('portal.pembibitan.monitoring.index', ['kondisi' => 'kritis'], false),
                        timestamp: $this->realisticTimestamp($lastSnap['days_ago'], $lastSnap['time'])
                    );
                } elseif ($lastSnap['kondisi'] === 'kurang_sehat') {
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: "Perhatian Bibit Kurang Sehat ({$bibit->kode_bibit})",
                        pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) tercatat Kurang Sehat. Silakan pantau pertumbuhan dan jadwalkan perawatan.",
                        type: 'warning',
                        url: route('portal.pembibitan.monitoring.index', ['kondisi' => 'kurang_sehat'], false),
                        timestamp: $this->realisticTimestamp($lastSnap['days_ago'], $lastSnap['time'])
                    );
                }

                if (in_array($ok['final_status'], ['berhasil', 'gagal'], true) && $ok['update_days_ago'] !== null) {
                    $isSuccess = $ok['final_status'] === 'berhasil';
                    $this->seedNotificationOnce(
                        userId: $owner->id,
                        judul: ($isSuccess ? 'Okulasi Berhasil' : 'Okulasi Gagal') . " ({$bibit->kode_bibit})",
                        pesan: "Hasil okulasi {$ok['batang_bawah']} + {$ok['batang_atas']} pada bibit {$bibit->kode_bibit} berstatus {$ok['final_status']}.",
                        type: $isSuccess ? 'success' : 'warning',
                        url: route('portal.pembibitan.okulasi.index', [], false),
                        timestamp: $this->realisticTimestamp($ok['update_days_ago'], $ok['update_time'])
                    );
                }
            });
        }

        // 5. Bangun log sesi LOGIN, AKSES modul (termasuk Riwayat Perkembangan & Laporan), dan LOGOUT
        //    secara kronologis tepat mengapit aktivitas data masing-masing mitra!
        $this->seedChronologicalSessionsFromActivities($hsFarm, $wakDon, $admin);

        // 6. Simulasi keamanan nyata: 3x percobaan login gagal dalam 24 jam terakhir dari IP luar
        //    sesuai format persis AuditTrailService::logFailedLogin() agar deteksi Admin & Audit Trail akurat
        $this->seedFailedLoginSimulation($admin);

        // 7. Sinkronisasi pengingat jadwal perawatan hari ini & alert keamanan Admin
        NotificationService::syncFarmerScheduleReminders($hsFarm->id);
        NotificationService::syncFarmerScheduleReminders($wakDon->id);
        NotificationService::syncAdminSecurityNotifications();

        AuditTrailService::clearDatabaseActorContext();
    }

    /**
     * Definisi 5 data inputan lengkap untuk masing-masing mitra (HS Farm & Durian Wak Don)
     * membentang dari ~2 bulan lalu hingga bulan ini & hari ini.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildDatasets(User $hsFarm, User $wakDon): array
    {
        return [
            // =========================================================================
            // MITRA 1: HS FARM DURIAN BENGKALIS (5 DATA LENGKAP)
            // =========================================================================
            [
                'owner'           => $hsFarm,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Penangkar Bibit Lokal Mandiri',
                'kode_bibit'      => 'BIB-HS-001',
                'varietas'        => 'Musang King (D197)',
                'asal_benih'      => 'Okulasi Mata Tempel Bersertifikat',
                'jumlah'          => 1,
                'harga'           => 45000,
                'semai_days_ago'  => 55,
                'final_status'    => 'siap_tanam',
                'status_days_ago' => 2,
                'status_time'     => '09:15:00',
                'catatan'         => 'Bibit unggulan Musang King kaki ganda Blok A1 HS Farm.',
                'snapshots'       => [
                    ['days_ago' => 50, 'time' => '08:30:00', 'tinggi_cm' => 14.0, 'jumlah_daun' => 8,  'kondisi' => 'sehat', 'catatan' => 'Pengukuran awal pasca pindah ke polybag pembesaran 35x40 cm.'],
                    ['days_ago' => 34, 'time' => '08:25:00', 'tinggi_cm' => 18.5, 'jumlah_daun' => 11, 'kondisi' => 'sehat', 'catatan' => 'Pertumbuhan tunas seragam setelah pemupukan NPK seimbang.'],
                    ['days_ago' => 15, 'time' => '08:20:00', 'tinggi_cm' => 23.5, 'jumlah_daun' => 15, 'kondisi' => 'sehat', 'catatan' => 'Batang mengeras baik, daun hijau tua mengkilap khas D197.'],
                    ['days_ago' => 2,  'time' => '08:40:00', 'tinggi_cm' => 29.0, 'jumlah_daun' => 19, 'kondisi' => 'sehat', 'catatan' => 'Tinggi dan jumlah daun memenuhi standar siap pindah tanam.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 45,
                    'create_time'     => '09:20:00',
                    'update_days_ago' => 24,
                    'update_time'     => '08:50:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis (Umur 6 Bulan)',
                    'batang_atas'     => 'Entres Musang King (D197)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Penyambungan pucuk dilakukan pagi hari di naungan paranet.',
                    'final_note'      => 'Tunas baru muncul sempurna setelah 21 hari penyambungan.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Pemupukan NPK 16-16-16',
                        'create_days_ago'  => 34,
                        'create_time'      => '09:00:00',
                        'jadwal_days_diff' => -30,
                        'done_days_ago'    => 30,
                        'done_time'        => '15:40:00',
                        'final_status'     => 'selesai',
                        'catatan'          => 'Dosis 5 gram larut air per polybag.',
                    ],
                    [
                        'jenis_perawatan'  => 'Penyiraman & Cek Kelembapan Media',
                        'create_days_ago'  => 1,
                        'create_time'      => '16:00:00',
                        'jadwal_days_diff' => 0,
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Persiapan kelembapan media menjelang pindah tanam ke lahan.',
                    ],
                ],
            ],
            [
                'owner'           => $hsFarm,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Penangkar Bibit Durian Banyumas',
                'kode_bibit'      => 'BIB-HS-002',
                'varietas'        => 'Bawor',
                'asal_benih'      => 'Sambung Pucuk (Top Grafting) Resmi',
                'jumlah'          => 1,
                'harga'           => 40000,
                'semai_days_ago'  => 42,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Bibit pembesaran kaki ganda varietas Bawor Blok B2.',
                'snapshots'       => [
                    ['days_ago' => 38, 'time' => '08:20:00', 'tinggi_cm' => 12.0, 'jumlah_daun' => 6,  'kondisi' => 'sehat',        'catatan' => 'Kondisi awal adaptasi bibit Bawor stabil.'],
                    ['days_ago' => 22, 'time' => '08:45:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 8,  'kondisi' => 'sehat',        'catatan' => 'Muncul 2 helai daun muda lebar pada pucuk utama.'],
                    ['days_ago' => 10, 'time' => '08:30:00', 'tinggi_cm' => 16.5, 'jumlah_daun' => 7,  'kondisi' => 'kurang_sehat', 'catatan' => 'Sebagian daun bawah menguning akibat curah hujan tinggi.'],
                    ['days_ago' => 0,  'time' => '08:15:00', 'tinggi_cm' => 19.5, 'jumlah_daun' => 11, 'kondisi' => 'sehat',        'catatan' => 'Daun kembali hijau segar dan tunas baru tumbuh pasca perlakuan fungisida.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 30,
                    'create_time'     => '10:15:00',
                    'update_days_ago' => 10,
                    'update_time'     => '16:10:00',
                    'batang_bawah'    => 'Durian Lokal Kaki Ganda',
                    'batang_atas'     => 'Entres Bawor Super',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Sambung pucuk dilakukan pada 2 batang penopang.',
                    'final_note'      => 'Sungkup dilepas, sambungan menyatu hijau segar.',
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
                        'catatan'          => 'Tindak lanjut daun bawah yang sempat menguning.',
                    ],
                ],
            ],
            [
                'owner'           => $hsFarm,
                'ip'              => '127.0.0.1',
                'supplier'        => 'PT Benih Unggul Nusantara',
                'kode_bibit'      => 'BIB-HS-003',
                'varietas'        => 'Blackthorn / Duri Hitam (D200)',
                'asal_benih'      => 'Sertifikasi Penangkar Resmi BBTH',
                'jumlah'          => 1,
                'harga'           => 55000,
                'semai_days_ago'  => 28,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Pemeliharaan intensif di bawah naungan paranet 50%.',
                'snapshots'       => [
                    ['days_ago' => 24, 'time' => '08:15:00', 'tinggi_cm' => 11.5, 'jumlah_daun' => 6,  'kondisi' => 'sehat', 'catatan' => 'Daun muda hijau kekuningan cerah khas D200.'],
                    ['days_ago' => 12, 'time' => '08:25:00', 'tinggi_cm' => 15.5, 'jumlah_daun' => 9,  'kondisi' => 'sehat', 'catatan' => 'Pertambahan tinggi 4 cm dalam dua minggu.'],
                    ['days_ago' => 3,  'time' => '08:35:00', 'tinggi_cm' => 20.5, 'jumlah_daun' => 13, 'kondisi' => 'sehat', 'catatan' => 'Percabangan tunas mendatar lebat dan kokoh.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 20,
                    'create_time'     => '09:30:00',
                    'update_days_ago' => 4,
                    'update_time'     => '09:05:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis',
                    'batang_atas'     => 'Entres Blackthorn (D200)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Pemilihan entres mata tunas aktif D200 terverifikasi.',
                    'final_note'      => 'Sambung pucuk berhasil menyatu rata tanpa pembusukan.',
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
                        'catatan'          => 'Pembersihan rumput liar dan penambahan sekam bakar.',
                    ],
                ],
            ],
            [
                'owner'           => $hsFarm,
                'ip'              => '127.0.0.1',
                'supplier'        => 'CV Tani Makmur Sejahtera',
                'kode_bibit'      => 'BIB-HS-004',
                'varietas'        => 'Super Tembaga',
                'asal_benih'      => 'Indukan Pohon Juara Kontes',
                'jumlah'          => 1,
                'harga'           => 50000,
                'semai_days_ago'  => 14,
                'final_status'    => 'perawatan',
                'status_days_ago' => 0,
                'status_time'     => '08:35:00',
                'catatan'         => 'Bibit Super Tembaga dalam pemantauan kelembapan & hama daun.',
                'snapshots'       => [
                    ['days_ago' => 11, 'time' => '08:15:00', 'tinggi_cm' => 12.5, 'jumlah_daun' => 6, 'kondisi' => 'sehat',        'catatan' => 'Pencatatan awal pasca pengadaan Desember.'],
                    ['days_ago' => 5,  'time' => '08:30:00', 'tinggi_cm' => 14.0, 'jumlah_daun' => 8, 'kondisi' => 'sehat',        'catatan' => 'Tunas daun baru muncul dengan sisik tembaga jelas.'],
                    ['days_ago' => 0,  'time' => '08:30:00', 'tinggi_cm' => 15.5, 'jumlah_daun' => 7, 'kondisi' => 'kurang_sehat', 'catatan' => 'Ditemukan bercak daun ringan; dipindahkan ke rak perawatan.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 9,
                    'create_time'     => '09:15:00',
                    'update_days_ago' => 1,
                    'update_time'     => '09:10:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis',
                    'batang_atas'     => 'Entres Super Tembaga',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Sambung pucuk pengadaan Desember pagi hari.',
                    'final_note'      => 'Sambungan mulai pecah tunas hijau.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Penyemprotan Fungisida & Isolasi Polybag',
                        'create_days_ago'  => 0,
                        'create_time'      => '08:40:00',
                        'jadwal_days_diff' => 0,
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Penanganan bercak daun agar tidak menular ke bibit lain.',
                    ],
                ],
            ],
            [
                'owner'           => $hsFarm,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Penangkar Bibit Lokal Mandiri',
                'kode_bibit'      => 'BIB-HS-005',
                'varietas'        => 'Tembaga (Lokal Unggul)',
                'asal_benih'      => 'Semai Biji Pilihan (Rootstock)',
                'jumlah'          => 1,
                'harga'           => 38000,
                'semai_days_ago'  => 5,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Bibit baru Desember untuk penguatan koleksi varietas Tembaga Lokal.',
                'snapshots'       => [
                    ['days_ago' => 4, 'time' => '08:25:00', 'tinggi_cm' => 11.5, 'jumlah_daun' => 6, 'kondisi' => 'sehat', 'catatan' => 'Bibit baru adaptasi baik pada media tanah gambut-mineral.'],
                    ['days_ago' => 0, 'time' => '08:45:00', 'tinggi_cm' => 12.5, 'jumlah_daun' => 7, 'kondisi' => 'sehat', 'catatan' => 'Mulai tumbuh daun baru di pucuk batang.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 2,
                    'create_time'     => '09:40:00',
                    'update_days_ago' => null,
                    'update_time'     => null,
                    'batang_bawah'    => 'Durian Lokal Bengkalis',
                    'batang_atas'     => 'Entres Tembaga (Lokal Unggul)',
                    'final_status'    => 'proses',
                    'initial_note'    => 'Baru disambung pucuk dan diberi sungkup plastik transparan.',
                    'final_note'      => null,
                ],
                'jadwal' => [],
            ],

            // =========================================================================
            // MITRA 2: DURIAN WAK DON BENGKALIS (5 DATA LENGKAP)
            // =========================================================================
            [
                'owner'           => $wakDon,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Penangkar Bibit Lokal Mandiri',
                'kode_bibit'      => 'BIB-WD-001',
                'varietas'        => 'Masmuar (D168)',
                'asal_benih'      => 'Okulasi Mata Tempel Bersertifikat',
                'jumlah'          => 1,
                'harga'           => 48000,
                'semai_days_ago'  => 52,
                'final_status'    => 'siap_tanam',
                'status_days_ago' => 1,
                'status_time'     => '10:05:00',
                'catatan'         => 'Bibit unggulan Masmuar D168 milik Durian Wak Don.',
                'snapshots'       => [
                    ['days_ago' => 48, 'time' => '08:10:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 8,  'kondisi' => 'sehat', 'catatan' => 'Pengukuran awal pasca lepas sungkup.'],
                    ['days_ago' => 32, 'time' => '08:30:00', 'tinggi_cm' => 19.5, 'jumlah_daun' => 12, 'kondisi' => 'sehat', 'catatan' => 'Pertumbuhan daun V-shape sangat aktif.'],
                    ['days_ago' => 14, 'time' => '08:45:00', 'tinggi_cm' => 25.5, 'jumlah_daun' => 16, 'kondisi' => 'sehat', 'catatan' => 'Batang kokoh dan bebas serangan hama daun.'],
                    ['days_ago' => 1,  'time' => '09:30:00', 'tinggi_cm' => 31.0, 'jumlah_daun' => 21, 'kondisi' => 'sehat', 'catatan' => 'Memenuhi standar tinggi & daun siap pindah ke kebun.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 40,
                    'create_time'     => '09:00:00',
                    'update_days_ago' => 21,
                    'update_time'     => '09:15:00',
                    'batang_bawah'    => 'Durian Lokal Bantan',
                    'batang_atas'     => 'Entres Masmuar (D168)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Okulasi tempel/pucuk di rumah naungan Blok Utama.',
                    'final_note'      => 'Tingkat keberhasilan sambungan sangat baik pada bibit ini.',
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
                        'catatan'          => 'Aklimatisasi sinar matahari penuh sebelum pindah tanam.',
                    ],
                    [
                        'jenis_perawatan'  => 'Pemeriksaan Label Varietas & Siap Tanam',
                        'create_days_ago'  => 1,
                        'create_time'      => '10:20:00',
                        'jadwal_days_diff' => 0,
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Verifikasi fisik sebelum distribusi ke blok tanam.',
                    ],
                ],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '127.0.0.1',
                'supplier'        => 'CV Tani Makmur Sejahtera',
                'kode_bibit'      => 'BIB-WD-002',
                'varietas'        => 'Super Tembaga',
                'asal_benih'      => 'Sambung Pucuk (Top Grafting) Resmi',
                'jumlah'          => 1,
                'harga'           => 50000,
                'semai_days_ago'  => 40,
                'final_status'    => 'perawatan',
                'status_days_ago' => 0,
                'status_time'     => '08:10:00',
                'catatan'         => 'Dalam karantina khusus pasca serangan kutu daun putih.',
                'snapshots'       => [
                    ['days_ago' => 34, 'time' => '08:20:00', 'tinggi_cm' => 13.0, 'jumlah_daun' => 7, 'kondisi' => 'sehat',        'catatan' => 'Awal pembesaran normal di blok karantina.'],
                    ['days_ago' => 13, 'time' => '08:50:00', 'tinggi_cm' => 15.0, 'jumlah_daun' => 8, 'kondisi' => 'kurang_sehat', 'catatan' => 'Ditemukan bercak dan kutu putih di bawah daun.'],
                    ['days_ago' => 0,  'time' => '08:05:00', 'tinggi_cm' => 15.5, 'jumlah_daun' => 5, 'kondisi' => 'kritis',       'catatan' => 'Beberapa daun rontok, butuh penyemprotan insektisida nabati segera.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 24,
                    'create_time'     => '09:40:00',
                    'update_days_ago' => 13,
                    'update_time'     => '09:10:00',
                    'batang_bawah'    => 'Durian Lokal Resam Lapis',
                    'batang_atas'     => 'Entres Super Tembaga',
                    'final_status'    => 'gagal',
                    'initial_note'    => 'Penyambungan awal pada batang bawah berdiameter kecil.',
                    'final_note'      => 'Entres mengering karena kelembapan tidak stabil; dijadwalkan ulang.',
                ],
                'jadwal' => [
                    [
                        'jenis_perawatan'  => 'Penyemprotan Insektisida Nabati (Kutu Daun)',
                        'create_days_ago'  => 0,
                        'create_time'      => '08:15:00',
                        'jadwal_days_diff' => 0,
                        'done_days_ago'    => null,
                        'done_time'        => null,
                        'final_status'     => 'pending',
                        'catatan'          => 'Prioritas tinggi karena kondisi bibit kritis.',
                    ],
                ],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Sentra Bibit Durian Majalengka',
                'kode_bibit'      => 'BIB-WD-003',
                'varietas'        => 'Montong',
                'asal_benih'      => 'Sertifikasi Penangkar Resmi BBTH',
                'jumlah'          => 1,
                'harga'           => 42000,
                'semai_days_ago'  => 26,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Pertumbuhan daun lebar dan cepat khas varietas Montong.',
                'snapshots'       => [
                    ['days_ago' => 22, 'time' => '08:25:00', 'tinggi_cm' => 12.0, 'jumlah_daun' => 6,  'kondisi' => 'sehat', 'catatan' => 'Media sekam bakar dan kompos daun stabil.'],
                    ['days_ago' => 11, 'time' => '08:30:00', 'tinggi_cm' => 16.5, 'jumlah_daun' => 10, 'kondisi' => 'sehat', 'catatan' => 'Tunas baru muncul serentak.'],
                    ['days_ago' => 2,  'time' => '08:40:00', 'tinggi_cm' => 21.0, 'jumlah_daun' => 14, 'kondisi' => 'sehat', 'catatan' => 'Batang kokoh dan bebas bercak daun.'],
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
                        'jenis_perawatan'  => 'Penggemburan Media & Sekam Bakar',
                        'create_days_ago'  => 8,
                        'create_time'      => '09:10:00',
                        'jadwal_days_diff' => -6,
                        'done_days_ago'    => 6,
                        'done_time'        => '16:15:00',
                        'final_status'     => 'selesai',
                        'catatan'          => 'Penambahan media porus di permukaan polybag.',
                    ],
                ],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Balai Benih Tanaman Hortikultura (BBTH)',
                'kode_bibit'      => 'BIB-WD-004',
                'varietas'        => 'Musang King (D197)',
                'asal_benih'      => 'Okulasi Mata Tempel Bersertifikat',
                'jumlah'          => 1,
                'harga'           => 58000,
                'semai_days_ago'  => 12,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Pengadaan tambahan Desember varietas Musang King Blok B1.',
                'snapshots'       => [
                    ['days_ago' => 10, 'time' => '08:20:00', 'tinggi_cm' => 13.5, 'jumlah_daun' => 7,  'kondisi' => 'sehat', 'catatan' => 'Pencatatan awal pasca kedatangan bibit dari BBTH.'],
                    ['days_ago' => 5,  'time' => '08:30:00', 'tinggi_cm' => 15.5, 'jumlah_daun' => 9,  'kondisi' => 'sehat', 'catatan' => 'Adaptasi baik terhadap iklim pesisir Bengkalis.'],
                    ['days_ago' => 1,  'time' => '08:50:00', 'tinggi_cm' => 17.5, 'jumlah_daun' => 11, 'kondisi' => 'sehat', 'catatan' => 'Tunas ujung aktif memanjang dengan baik.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 8,
                    'create_time'     => '09:30:00',
                    'update_days_ago' => 1,
                    'update_time'     => '09:40:00',
                    'batang_bawah'    => 'Durian Lokal Bengkalis',
                    'batang_atas'     => 'Entres Musang King (D197)',
                    'final_status'    => 'berhasil',
                    'initial_note'    => 'Okulasi penguat cabang pada periode Desember.',
                    'final_note'      => 'Mata tempel tetap hijau dan mulai bertunas.',
                ],
                'jadwal' => [],
            ],
            [
                'owner'           => $wakDon,
                'ip'              => '127.0.0.1',
                'supplier'        => 'Penangkar Bibit Durian Banyumas',
                'kode_bibit'      => 'BIB-WD-005',
                'varietas'        => 'Bawor',
                'asal_benih'      => 'Sambung Pucuk (Top Grafting) Resmi',
                'jumlah'          => 1,
                'harga'           => 44000,
                'semai_days_ago'  => 4,
                'final_status'    => 'aktif',
                'status_days_ago' => null,
                'status_time'     => null,
                'catatan'         => 'Bibit baru Desember varietas Bawor untuk pengadaan periode Januari.',
                'snapshots'       => [
                    ['days_ago' => 3, 'time' => '08:25:00', 'tinggi_cm' => 12.0, 'jumlah_daun' => 6, 'kondisi' => 'sehat', 'catatan' => 'Bibit datang sehat dengan akar serabut padat.'],
                    ['days_ago' => 0, 'time' => '08:30:00', 'tinggi_cm' => 13.0, 'jumlah_daun' => 7, 'kondisi' => 'sehat', 'catatan' => 'Penambahan 1 daun baru pada pucuk tanaman.'],
                ],
                'okulasi' => [
                    'create_days_ago' => 1,
                    'create_time'     => '09:45:00',
                    'update_days_ago' => null,
                    'update_time'     => null,
                    'batang_bawah'    => 'Durian Lokal Kaki Ganda',
                    'batang_atas'     => 'Entres Bawor Super',
                    'final_status'    => 'proses',
                    'initial_note'    => 'Baru disambung pucuk dan ditempatkan di rak pembibitan.',
                    'final_note'      => null,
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
                        'catatan'          => 'Aplikasi semprot pagi hari untuk stimulasi daun muda.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Bersihkan tabel modul pembibitan, audit_trail, dan notifikasis tanpa memicu trigger DELETE palsu
     * serta tanpa menghapus akun users maupun katalog_daun.
     */
    private function resetPembibitanAndAuditTables(): void
    {
        $driver = DB::connection()->getDriverName();
        $tables = [
            'notifikasis',
            'audit_trail',
            'jadwal_perawatan_bibit',
            'monitoring_bibit',
            'hasil_okulasi',
            'pengadaan_bibit',
            'bibit',
        ];

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            return;
        }

        foreach ($tables as $table) {
            DB::table($table)->delete();
        }
    }

    private function trackActivity(
        User $user,
        string $ip,
        string $timestamp,
        string $modul,
        string $path,
        ?int $bibitId = null,
        ?string $kodeBibit = null
    ): void {
        $date = substr($timestamp, 0, 10);
        $this->activitySessions[$user->id][$date][] = [
            'user'       => $user,
            'ip'         => $ip,
            'time'       => $timestamp,
            'modul'      => $modul,
            'path'       => $path,
            'bibit_id'   => $bibitId,
            'kode_bibit' => $kodeBibit,
        ];
    }

    /**
     * Menghasilkan log LOGIN, AKSES modul (format AuditContextMiddleware), dan LOGOUT untuk setiap hari aktivitas
     * sehingga Audit Trail 100% sesuai alur pemakaian web asli.
     */
    private function seedChronologicalSessionsFromActivities(User $hsFarm, User $wakDon, ?User $admin): void
    {
        $today = $this->now->toDateString();

        // Tambahkan akses Riwayat Perkembangan & Laporan Pembibitan pada 2 hari terakhir untuk masing-masing mitra
        $hsFirst = Bibit::where('user_id', $hsFarm->id)->where('kode_bibit', 'BIB-HS-001')->first();
        $hsFourth = Bibit::where('user_id', $hsFarm->id)->where('kode_bibit', 'BIB-HS-004')->first();
        if ($hsFirst) {
            $this->trackActivity($hsFarm, '127.0.0.1', $this->realisticTimestamp(2, '09:20:00'), 'riwayat_perkembangan', 'portal/pembibitan/riwayat-perkembangan', $hsFirst->id, $hsFirst->kode_bibit);
        }
        if ($hsFourth) {
            $this->trackActivity($hsFarm, '127.0.0.1', $this->realisticTimestamp(0, '08:50:00'), 'riwayat_perkembangan', 'portal/pembibitan/riwayat-perkembangan', $hsFourth->id, $hsFourth->kode_bibit);
        }
        $this->trackActivity($hsFarm, '127.0.0.1', $this->realisticTimestamp(0, '08:55:00'), 'laporan_pembibitan', 'portal/pembibitan/laporan');

        $wdFirst = Bibit::where('user_id', $wakDon->id)->where('kode_bibit', 'BIB-WD-001')->first();
        $wdSecond = Bibit::where('user_id', $wakDon->id)->where('kode_bibit', 'BIB-WD-002')->first();
        if ($wdFirst) {
            $this->trackActivity($wakDon, '127.0.0.1', $this->realisticTimestamp(1, '10:25:00'), 'riwayat_perkembangan', 'portal/pembibitan/riwayat-perkembangan', $wdFirst->id, $wdFirst->kode_bibit);
        }
        if ($wdSecond) {
            $this->trackActivity($wakDon, '127.0.0.1', $this->realisticTimestamp(0, '08:20:00'), 'riwayat_perkembangan', 'portal/pembibitan/riwayat-perkembangan', $wdSecond->id, $wdSecond->kode_bibit);
        }
        $this->trackActivity($wakDon, '127.0.0.1', $this->realisticTimestamp(0, '08:35:00'), 'laporan_pembibitan', 'portal/pembibitan/laporan');

        foreach ($this->activitySessions as $dates) {
            ksort($dates);
            foreach ($dates as $date => $events) {
                usort($events, fn ($a, $b) => strcmp($a['time'], $b['time']));
                /** @var User $user */
                $user = $events[0]['user'];
                $ip = $events[0]['ip'];

                $earliest = Carbon::parse($events[0]['time']);
                $latest = Carbon::parse(end($events)['time']);

                $loginTs = $earliest->copy()->subMinutes(7)->format('Y-m-d H:i:s');
                $dashTs = $earliest->copy()->subMinutes(6)->format('Y-m-d H:i:s');

                // 1. LOGIN sesi tanggal tersebut
                AuditTrail::create([
                    'user_id'         => $user->id,
                    'waktu_aktivitas' => $loginTs,
                    'modul'           => 'autentikasi',
                    'jenis_aktivitas' => 'LOGIN',
                    'id_record'       => $user->id,
                    'keterangan'      => "Pengguna {$user->name} ({$user->role}) berhasil login via web.",
                    'ip_address'      => $ip,
                    'created_at'      => $loginTs,
                    'updated_at'      => $loginTs,
                ]);

                // 2. AKSES Dashboard Pembibitan setelah login
                AuditTrail::create([
                    'user_id'         => $user->id,
                    'waktu_aktivitas' => $dashTs,
                    'modul'           => 'dashboard_pembibitan',
                    'jenis_aktivitas' => 'AKSES',
                    'keterangan'      => 'Mengakses halaman dashboard pembibitan (portal/pembibitan)',
                    'ip_address'      => $ip,
                    'created_at'      => $dashTs,
                    'updated_at'      => $dashTs,
                ]);

                // 3. AKSES tiap modul sebelum/saat melakukan operasi di modul tersebut (dedupe per modul + bibit_id di hari yg sama)
                $seenAccess = [];
                foreach ($events as $ev) {
                    $key = $ev['modul'] . '_' . ($ev['bibit_id'] ?? '0');
                    if (isset($seenAccess[$key])) {
                        continue;
                    }
                    $seenAccess[$key] = true;

                    $aksTs = Carbon::parse($ev['time'])->subMinutes(2)->format('Y-m-d H:i:s');
                    if ($aksTs <= $loginTs) {
                        $aksTs = Carbon::parse($ev['time'])->subSeconds(30)->format('Y-m-d H:i:s');
                    }

                    AuditTrail::create([
                        'user_id'         => $user->id,
                        'waktu_aktivitas' => $aksTs,
                        'modul'           => $ev['modul'],
                        'jenis_aktivitas' => 'AKSES',
                        'bibit_id'        => $ev['bibit_id'],
                        'kode_bibit'      => $ev['kode_bibit'],
                        'keterangan'      => 'Mengakses halaman ' . str_replace('_', ' ', $ev['modul']) . ' (' . $ev['path'] . ')',
                        'ip_address'      => $ip,
                        'created_at'      => $aksTs,
                        'updated_at'      => $aksTs,
                    ]);
                }

                // 4. LOGOUT di akhir sesi pada hari-hari lampau
                if ($date < $today) {
                    $logoutTs = $latest->copy()->addMinutes(12)->format('Y-m-d H:i:s');
                    AuditTrail::create([
                        'user_id'         => $user->id,
                        'waktu_aktivitas' => $logoutTs,
                        'modul'           => 'autentikasi',
                        'jenis_aktivitas' => 'LOGOUT',
                        'id_record'       => $user->id,
                        'keterangan'      => "Pengguna {$user->name} ({$user->role}) melakukan logout.",
                        'ip_address'      => $ip,
                        'created_at'      => $logoutTs,
                        'updated_at'      => $logoutTs,
                    ]);
                }
            }
        }

        // 5. Log aktivitas pengawasan Admin yang realistis (LOGIN & AKSES modul pengguna)
        if ($admin) {
            foreach ([2, 0] as $daysAgo) {
                $admLogin = $this->realisticTimestamp($daysAgo, '09:30:00');
                $admUsers = $this->realisticTimestamp($daysAgo, '09:33:00');
                $admLogout = $this->realisticTimestamp($daysAgo, '10:05:00');

                AuditTrail::create([
                    'user_id'         => $admin->id,
                    'waktu_aktivitas' => $admLogin,
                    'modul'           => 'autentikasi',
                    'jenis_aktivitas' => 'LOGIN',
                    'id_record'       => $admin->id,
                    'keterangan'      => "Pengguna {$admin->name} ({$admin->role}) berhasil login via web.",
                    'ip_address'      => '127.0.0.1',
                    'created_at'      => $admLogin,
                    'updated_at'      => $admLogin,
                ]);

                AuditTrail::create([
                    'user_id'         => $admin->id,
                    'waktu_aktivitas' => $admUsers,
                    'modul'           => 'manajemen_pengguna',
                    'jenis_aktivitas' => 'AKSES',
                    'keterangan'      => 'Mengakses halaman manajemen pengguna (admin/users/petani)',
                    'ip_address'      => '127.0.0.1',
                    'created_at'      => $admUsers,
                    'updated_at'      => $admUsers,
                ]);

                if ($daysAgo > 0) {
                    AuditTrail::create([
                        'user_id'         => $admin->id,
                        'waktu_aktivitas' => $admLogout,
                        'modul'           => 'autentikasi',
                        'jenis_aktivitas' => 'LOGOUT',
                        'id_record'       => $admin->id,
                        'keterangan'      => "Pengguna {$admin->name} ({$admin->role}) melakukan logout.",
                        'ip_address'      => '127.0.0.1',
                        'created_at'      => $admLogout,
                        'updated_at'      => $admLogout,
                    ]);
                }
            }
        }
    }

    private function seedFailedLoginSimulation(?User $admin): void
    {
        $demoFailIp = '127.0.0.1';
        $identifiers = ['admin_bengkalis', 'admin@gmail.com', 'admin@gmail.com'];
        $lastEntry = null;
        $lastFailTs = null;

        for ($i = 0; $i < 3; $i++) {
            $failTs = $this->now->copy()->subMinutes(45 - ($i * 10))->format('Y-m-d H:i:s');
            $identifier = $identifiers[$i];
            $targetUserId = str_contains($identifier, '@') ? ($admin?->id) : null;

            $lastEntry = AuditTrail::create([
                'user_id'         => $targetUserId,
                'waktu_aktivitas' => $failTs,
                'modul'           => 'autentikasi',
                'jenis_aktivitas' => 'LOGIN_GAGAL',
                'id_record'       => $targetUserId,
                'data_baru'       => ['identifier' => $identifier],
                'keterangan'      => "Percobaan login gagal untuk '{$identifier}': Kredensial salah.",
                'ip_address'      => $demoFailIp,
                'created_at'      => $failTs,
                'updated_at'      => $failTs,
            ]);
            $lastFailTs = $failTs;
        }

        if ($lastEntry && $admin) {
            NotificationService::evaluateSecurityAlertsForAudit($lastEntry);
            Notifikasi::where('user_id', $admin->id)
                ->where('judul', 'Deteksi Login Gagal Berulang')
                ->update(['created_at' => $lastFailTs, 'updated_at' => $lastFailTs]);
        }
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
        string $url,
        ?string $timestamp = null
    ): void {
        $exists = Notifikasi::where('user_id', $userId)->where('judul', $judul)->exists();
        if ($exists) {
            return;
        }

        $notif = NotificationService::sendToUser($userId, $judul, $pesan, $type, $url);
        if ($notif && $timestamp) {
            $notif->timestamps = false;
            $notif->created_at = $timestamp;
            $notif->updated_at = $timestamp;
            $notif->save();
        }
    }
}
