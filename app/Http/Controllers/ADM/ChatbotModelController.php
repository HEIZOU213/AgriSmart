<?php
namespace App\Http\Controllers\ADM;
use App\Http\Controllers\Controller;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotModelVersi;
use App\Models\ChatbotPelatihan;
use App\Models\ChatbotSnapshotDemo;
use App\Services\ChatbotGerbangAktivasi;
use App\Services\ChatbotLatihClient;
use App\Services\ChatbotLatihException;
use App\Services\ChatbotPelatihanService;
use App\Services\ChatbotSnapshotService;
use App\Services\ChatbotUjiKonteks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
/**
 * Panel Latih Model Tahap 4/4B: pelatihan nyata di Tencent (5010 internal
 * via HTTPS+HMAC), kandidat dulu, aktivasi/pemulihan terpisah. Hanya role
 * admin (route group role:admin + pemeriksaan backend eksplisit).
 *
 * Aktivasi dijaga gerbang F1 + cakupan kelas (ChatbotGerbangAktivasi),
 * idempoten (kunci + klaim status), dan kegagalan komunikasi dicatat
 * menunggu-verifikasi sampai hash model aktif di Tencent direkonsiliasi —
 * rollback hanya dinyatakan berhasil setelah terverifikasi.
 */
class ChatbotModelController extends Controller
{
    private function hanyaAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin', 403,
            'Pengelolaan pelatihan model hanya untuk role admin.');
    }
    /**
     * Ketersediaan aktivasi/pemulihan model (CHATBOT_LATIH_AKTIVASI_TERSEDIA).
     * Hanya boolean true yang membuka fitur; kosong/tidak valid = false.
     * True tidak melewati gerbang kualitas/kelas/hash dan bukan jaminan
     * endpoint Tencent tersedia. Bila pelatihan dari panel dimatikan
     * (chatbot.panel_latih = false), model juga hanya diganti secara offline.
     */
    private function aktivasiTersedia(): bool
    {
        return config('chatbot.panel_latih') === true
            && config('chatbot.latih_aktivasi_tersedia') === true;
    }

    private function audit(Request $r, string $peristiwa, ?string $runId = null, ?string $hash = null, ?string $ket = null): void
    {
        if (Schema::hasTable('chatbot_audit_model')) {
            DB::table('chatbot_audit_model')->insert(['pelaku' => $r->user()?->id,
                'peristiwa' => $peristiwa, 'run_id' => $runId, 'hash_model' => $hash,
                'keterangan' => $ket, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function index(Request $request, ChatbotPelatihanService $service, ChatbotGerbangAktivasi $gerbang,
        ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        // Sinkronkan run yang masih berjalan/menunggu verifikasi dari Tencent
        // sebelum halaman dirender (polling JS melanjutkan sesudahnya).
        $berjalanAwal = ChatbotPelatihan::perluPolling();
        if ($berjalanAwal) {
            try { $this->sinkronRun($berjalanAwal, $client); } catch (\Throwable) { /* tampilkan status terakhir */ }
        }
        $status = ChatbotModelStatus::ambil();
        $ringkasan = $service->ringkasan();
        if ($status->perubahan > 0 && $status->sidik_terlatih
            && hash_equals($status->sidik_terlatih, $ringkasan['sidik'])) {
            $status->update(['perubahan' => 0]);
        }
        $riwayat = ChatbotPelatihan::latest('id')->limit(10)->get();
        $penilaian = [];
        foreach ($riwayat as $r) {
            if ($r->latih_status === 'berhasil') {
                $penilaian[$r->id] = $gerbang->nilai($r, $status);
            }
        }
        return view('admin.chatbot.latih-model', [
            'status' => $status, 'ringkasan' => $ringkasan,
            'berjalan' => ChatbotPelatihan::perluPolling(),
            'aktif' => ChatbotPelatihan::where('aktif', true)->latest('id')->first(),
            'versiAktif' => Schema::hasTable('chatbot_model_versi') ? ChatbotModelVersi::aktif() : null,
            'riwayat' => $riwayat, 'penilaian' => $penilaian,
            'pembanding' => $gerbang->pembanding($status),
            'kelasAktif' => $gerbang->kelasAktif($status),
            'snapshot' => Schema::hasTable('chatbot_snapshot_demo')
                ? ChatbotSnapshotDemo::latest('id')->limit(5)->get() : collect(),
            // Waktu pemulihan terakhir dari SELURUH riwayat snapshot,
            // bukan hanya 5 yang ditampilkan: snapshot terpulihkan yang
            // keluar dari daftar tidak boleh menghidupkan kegagalan lama
            // sebagai notifikasi utama. Tipe Carbon zona aplikasi.
            'pulihTerakhirAt' => Schema::hasTable('chatbot_snapshot_demo')
                && ($maks = ChatbotSnapshotDemo::whereNotNull('dipulihkan_at')
                    ->max('dipulihkan_at'))
                ? \Carbon\Carbon::parse($maks) : null,
            'dev2' => ['hash' => config('chatbot.dev2_hash'),
                'sidik' => config('chatbot.dev2_sidik_dataset'),
                'jumlah' => config('chatbot.dev2_jumlah_dataset'),
                'f1' => config('chatbot.dev2_f1_macro'),
                'kelas' => config('chatbot.dev2_kelas')],
            'hasilUji' => session('hasil_uji'),
            'ujiSiap' => $this->konteksUjiSiap(),
            'aktivasiTersedia' => $this->aktivasiTersedia(),
        ]);
    }

    public function store(Request $request, ChatbotPelatihanService $service,
        ChatbotLatihClient $client, ChatbotGerbangAktivasi $gerbang)
    {
        $this->hanyaAdmin($request);
        if (ChatbotPelatihan::berjalan()) {
            return back()->withErrors(['latih' => 'Pelatihan sedang berjalan. Tunggu sampai selesai.']);
        }
        $payload = $service->payloadLatih();
        if ($payload['ringkasan']['masalah']) {
            return back()->withErrors(['latih' => $payload['ringkasan']['masalah']]);
        }
        try {
            $resp = $client->latih(['dataset_latih_csv' => $payload['dataset_latih_csv'],
                'ood_latih_csv' => $payload['ood_latih_csv'], 'validasi_csv' => $payload['validasi_csv'],
                'sidik_dataset' => $payload['sidik_dataset']]);
        } catch (\Throwable $e) {
            return back()->withErrors(['latih' => $e->getMessage()]);
        }
        $r = $payload['ringkasan'];
        $kelas = array_keys($r['distribusi']);
        sort($kelas);
        $run = ChatbotPelatihan::create(['dipicu_oleh' => $request->user()->id,
            'status' => 'antre', 'latih_status' => 'antre', 'aktivasi_status' => 'belum',
            'run_id' => $resp['run_id'] ?? null, 'jumlah_latih' => $r['in_domain'],
            'jumlah_ood' => $r['ood'], 'jumlah_dilewati' => $r['tersisih'],
            'jumlah_efektif' => $r['efektif'], 'jumlah_tersisih_evaluasi' => $r['tersisih'],
            'perubahan_saat_mulai' => ChatbotModelStatus::ambil()->perubahan,
            'sidik_data' => $payload['sidik_dataset'], 'kelas_json' => $kelas,
            'mulai_at' => now()]);
        $kelasAktif = $gerbang->kelasAktif();
        $bedaKelas = $kelasAktif !== null && $kelas !== $kelasAktif;
        $this->audit($request, 'latih', $run->run_id, null, 'efektif '.$r['efektif']
            .($bedaKelas ? '; kelas berbeda dari model aktif ('.count($kelas).' vs '
                .count($kelasAktif).')' : ''));
        $redirect = redirect()->route('admin.latih-model.index')
            ->with('success', 'Pelatihan nyata dimulai di Tencent. Progres tampil di halaman ini.');
        if ($bedaKelas) {
            // Latih + uji boleh; aktivasi berbasis F1 tidak sebanding.
            $redirect->with('warning', 'Himpunan kelas dataset berbeda dari model aktif ('
                .count($kelas).' kelas kandidat vs '.count($kelasAktif).' kelas aktif; baru: '
                .(implode(', ', array_diff($kelas, $kelasAktif)) ?: '-').'; hilang: '
                .(implode(', ', array_diff($kelasAktif, $kelas)) ?: '-')
                .'). Pelatihan dan uji kandidat tetap berjalan, tetapi aktivasi berbasis '
                .'gerbang F1 dilarang karena F1 antar himpunan kelas berbeda tidak sebanding; '
                .'diperlukan evaluasi tambahan yang sebanding untuk himpunan kelas baru.');
        }
        return $redirect;
    }

    /** Sinkronkan satu run dari layanan latih Tencent ke database panel. */
    private function sinkronRun(ChatbotPelatihan $run, ChatbotLatihClient $client): void
    {
        if (! $run->run_id || ! in_array($run->latih_status, ['antre', 'berjalan'], true)) return;
        $s = $client->status($run->run_id);
        $f1 = $s['validasi_pengembangan']['f1_macro'] ?? null;
        $kelas = $s['kelas'] ?? (isset($s['distribusi']) && is_array($s['distribusi'])
            ? array_keys($s['distribusi']) : $run->kelas_json);
        if (is_array($kelas)) sort($kelas);
        $run->update(['latih_status' => $s['status'] ?? $run->latih_status,
            'status' => ($s['status'] ?? '') === 'berhasil' ? 'selesai' : ($s['status'] ?? $run->status),
            'progres' => $s['progres'] ?? $run->progres, 'tahap' => $s['tahap'] ?? null,
            'hash_model' => $s['hash_model'] ?? $run->hash_model,
            'f1_baru' => $f1, 'metrik_json' => $s, 'kelas_json' => $kelas,
            'pesan' => $s['pesan'] ?? $run->pesan,
            'selesai_at' => in_array($s['status'] ?? '', ['berhasil', 'gagal'], true) ? now() : null]);
        $run->refresh();
    }

    /** Polling progres nyata; juga merekonsiliasi aktivasi yang belum pasti. */
    public function status(Request $request, ChatbotPelatihan $run, ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        try {
            $this->sinkronRun($run, $client);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
        if (in_array($run->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true)) {
            $this->rekonsiliasiRun($request, $run, $client);
            $run->refresh();
        }
        $selesai = in_array($run->latih_status, ['berhasil', 'gagal'], true)
            && ! in_array($run->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true);
        return response()->json(['latih_status' => $run->latih_status,
            'aktivasi_status' => $run->aktivasi_status, 'progres' => $run->progres,
            'tahap' => $run->tahap, 'hash_model' => $run->hash_model,
            'kelas' => $run->kelasKandidat(), 'pesan' => $run->pesan,
            'selesai' => $selesai]);
    }

    /** Apakah konteks akun uji terkonfigurasi valid (untuk keterangan modal). */
    private function konteksUjiSiap(): bool
    {
        try {
            app(ChatbotUjiKonteks::class)->akunUji();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function uji(Request $request, ChatbotLatihClient $client, ChatbotUjiKonteks $konteks)
    {
        $this->hanyaAdmin($request);
        $data = $request->validate(['pertanyaan' => 'required|string|max:300',
            'run_id' => 'required|string|max:100']);
        $run = ChatbotPelatihan::where('run_id', $data['run_id'])
            ->where('latih_status', 'berhasil')->latest('id')->first();
        if (! $run) {
            return back()->withInput()->withErrors(['uji' => 'Model hasil pelatihan terpilih tidak ditemukan atau belum berhasil dilatih.']);
        }
        // Konteks data pengujian: akun pekebun khusus uji dari konfigurasi
        // server (bukan pilihan browser, bukan pekebun asli). Tidak
        // tersedia/tidak valid = berhenti SEBELUM token dibuat dan
        // sebelum permintaan HTTP apa pun; tidak ada fallback token admin.
        try {
            $akunUji = $konteks->akunUji();
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['uji' => $e->getMessage()]);
        }
        // Token sementara atas nama akun uji, kemampuan chatbot baca-saja,
        // kedaluwarsa singkat, dan selalu dihapus sesudah uji termasuk
        // saat exception. Audit tetap mencatat admin pelaku pengujian.
        $token = $akunUji->createToken('chatbot-uji-kandidat', ['chatbot'],
            now()->addMinutes((int) config('chatbot.uji_token_menit', 5)));
        try {
            $hasil = $client->ujiKandidat($run->run_id, $run->hash_model,
                $data['pertanyaan'], $token->plainTextToken);
        } catch (\Throwable $e) {
            // Pesan ramah tanpa rincian internal (URL/token/HTTP mentah);
            // rincian teknis cukup di log server.
            report($e);
            return back()->withInput()->withErrors(['uji' =>
                'Pengujian belum dapat dilakukan karena layanan model kandidat sedang tidak dapat dihubungi. '
                .'Pertanyaan Anda belum terjawab; silakan coba lagi sebentar lagi.']);
        } finally {
            try {
                $token->accessToken->delete();
            } catch (\Throwable) {
                // Kedaluwarsa token adalah pengaman kedua.
            }
        }
        if ($run->hash_model && ($hasil['hash_model'] ?? null)
            && ! hash_equals($run->hash_model, (string) $hasil['hash_model'])) {
            return back()->withInput()->withErrors(['uji' =>
                'Model yang menjawab tidak sama dengan model hasil pelatihan terpilih; hasil pengujian dibatalkan. Silakan coba lagi.']);
        }
        // Pertanyaan selalu tampil bersama jawaban di modal.
        $hasil['run_id'] = $run->run_id;
        $hasil['pertanyaan'] = $data['pertanyaan'];
        $hasil['konteks_data'] = 'data contoh akun uji';
        $this->audit($request, 'uji', $run->run_id, $hasil['hash_model'] ?? $run->hash_model,
            'konteks akun uji #'.$akunUji->id.' (data contoh terisolasi)');
        return back()->withInput()->with('hasil_uji', $hasil);
    }

    public function aktifkan(Request $request, ChatbotPelatihan $run,
        ChatbotLatihClient $client, ChatbotGerbangAktivasi $gerbang)
    {
        $this->hanyaAdmin($request);
        if (! $this->aktivasiTersedia()) {
            // Ditolak sebelum status apa pun diubah dan sebelum permintaan
            // mutasi apa pun dikirim ke Tencent. Rekonsiliasi status yang
            // sudah berjalan tetap tersedia lewat route rekonsiliasi.
            return back()->withErrors(['aktivasi' =>
                'Fitur penggunaan dan pemulihan model sementara belum tersedia.']);
        }
        abort_unless($run->latih_status === 'berhasil' && $run->run_id, 422, 'Kandidat belum berhasil dilatih.');
        if ($run->aktivasi_status === 'diaktifkan' && $run->aktif) {
            return back()->with('success', 'Model kandidat ini sudah aktif (aktivasi idempoten, tidak diulang).');
        }
        if (in_array($run->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true)) {
            $hasil = $this->rekonsiliasiRun($request, $run, $client);
            $run->refresh();
            if ($hasil === 'diaktifkan') {
                return back()->with('success', 'Aktivasi terverifikasi lewat rekonsiliasi: model kandidat aktif di Tencent.');
            }
            if ($hasil !== 'gagal-rollback') {
                return back()->withErrors(['aktivasi' => 'Hasil aktivasi sebelumnya belum diketahui '
                    .'(status menunggu-verifikasi). Aktivasi tidak diulang agar tidak ganda; '
                    .'periksa koneksi layanan latih lalu tekan Rekonsiliasi Status.']);
            }
            // Terverifikasi model lama tetap aktif: percobaan baru boleh.
        }
        $nilai = $gerbang->nilai($run);
        if (! $nilai['boleh']) {
            $run->update(['aktivasi_status' => $nilai['status'], 'pesan' => $nilai['alasan']]);
            $this->audit($request, 'aktivasi-ditolak', $run->run_id, $run->hash_model, $nilai['alasan']);
            return back()->withErrors(['aktivasi' => $nilai['alasan']]);
        }
        // Klaim atomik + kunci idempotensi baru untuk percobaan ini.
        $kunci = (string) Str::uuid();
        $diklaim = ChatbotPelatihan::where('id', $run->id)
            ->whereIn('aktivasi_status', ['belum', 'ditolak-gerbang', 'ditolak-kelas-berbeda',
                'gagal-rollback', 'gagal-aktivasi'])
            ->update(['aktivasi_status' => 'proses-aktivasi', 'aktivasi_kunci' => $kunci,
                'f1_lama' => $nilai['pembanding']['f1'], 'pesan' => null]);
        if (! $diklaim) {
            return back()->withErrors(['aktivasi' => 'Aktivasi kandidat ini sedang diproses atau sudah selesai; tidak diulang.']);
        }
        $run->refresh();
        try {
            $resp = $client->aktifkan($run->run_id, $kunci); // backup+health+hash+rollback di Tencent
        } catch (ChatbotLatihException $e) {
            return $this->tanganiGagalAktivasi($request, $run, $client, $e);
        } catch (\Throwable $e) {
            return $this->tanganiGagalAktivasi($request, $run, $client,
                new ChatbotLatihException($e->getMessage(), 'komunikasi'));
        }
        $hash = $resp['hash_model'] ?? $run->hash_model;
        if ($run->hash_model && $hash && ! hash_equals($run->hash_model, (string) $hash)) {
            $run->update(['aktivasi_status' => 'menunggu-verifikasi',
                'pesan' => 'Hash hasil aktivasi berbeda dari hash kandidat; menunggu rekonsiliasi.']);
            $this->audit($request, 'aktivasi-tidak-diketahui', $run->run_id, $run->hash_model,
                'hash respons berbeda: '.$hash);
            return back()->withErrors(['aktivasi' => 'Hash model hasil aktivasi berbeda dari kandidat; '
                .'status menunggu-verifikasi, tekan Rekonsiliasi Status.']);
        }
        $this->catatDiaktifkan($request, $run, (string) $hash);
        $this->audit($request, 'aktivasi', $run->run_id, $run->hash_model);
        return back()->with('success', 'Model kandidat aktif dan terverifikasi health/hash.');
    }

    private function tanganiGagalAktivasi(Request $request, ChatbotPelatihan $run,
        ChatbotLatihClient $client, ChatbotLatihException $e)
    {
        if ($e->jenis === 'konfigurasi') {
            // Permintaan tidak pernah dikirim: aktivasi pasti tidak terjadi.
            $run->update(['aktivasi_status' => 'belum', 'pesan' => $e->getMessage()]);
            return back()->withErrors(['aktivasi' => $e->getMessage()]);
        }
        if ($e->jenis === 'ditolak') {
            if ($e->statusServer === 'gagal-rollback') {
                $run->update(['aktivasi_status' => 'gagal-rollback', 'pesan' => $e->getMessage()]);
                $this->audit($request, 'rollback', $run->run_id, $run->hash_model,
                    'rollback terverifikasi server: '.$e->getMessage());
                return back()->withErrors(['aktivasi' => 'Aktivasi gagal dan rollback terverifikasi '
                    .'di server (model lama kembali aktif): '.$e->getMessage()]);
            }
            if ($e->httpStatus === 409) {
                $run->update(['aktivasi_status' => 'belum', 'pesan' => $e->getMessage()]);
                return back()->withErrors(['aktivasi' => 'Proses lain sedang berjalan di layanan latih; '
                    .'aktivasi belum dimulai, coba lagi sebentar.']);
            }
            if (in_array($e->statusServer, ['rollback-tidak-terverifikasi', 'menunggu-verifikasi'], true)) {
                $run->update(['aktivasi_status' => 'menunggu-verifikasi', 'pesan' => $e->getMessage()]);
                $this->audit($request, 'aktivasi-tidak-diketahui', $run->run_id, $run->hash_model, $e->getMessage());
                return back()->withErrors(['aktivasi' => 'Aktivasi gagal dan rollback BELUM terverifikasi; '
                    .'status menunggu-verifikasi. Tekan Rekonsiliasi Status, jangan aktifkan ulang dulu.']);
            }
            $run->update(['aktivasi_status' => 'gagal-aktivasi', 'pesan' => $e->getMessage()]);
            $this->audit($request, 'aktivasi-gagal', $run->run_id, $run->hash_model, $e->getMessage());
            return back()->withErrors(['aktivasi' => 'Aktivasi ditolak layanan latih: '.$e->getMessage()]);
        }
        // Komunikasi putus: hasil di server tidak diketahui panel.
        $run->update(['aktivasi_status' => 'menunggu-verifikasi',
            'pesan' => 'Komunikasi terputus saat aktivasi; hasil di server belum diketahui.']);
        $this->audit($request, 'aktivasi-tidak-diketahui', $run->run_id, $run->hash_model, $e->getMessage());
        $hasil = $this->rekonsiliasiRun($request, $run, $client);
        if ($hasil === 'diaktifkan') {
            return back()->with('success', 'Komunikasi sempat terputus, tetapi rekonsiliasi membuktikan '
                .'model kandidat aktif di Tencent (hash terverifikasi).');
        }
        if ($hasil === 'gagal-rollback') {
            return back()->withErrors(['aktivasi' => 'Komunikasi sempat terputus; rekonsiliasi membuktikan '
                .'model lama tetap aktif di Tencent, aktivasi tidak terjadi/ter-rollback terverifikasi.']);
        }
        return back()->withErrors(['aktivasi' => 'Komunikasi terputus saat aktivasi dan hasil di server '
            .'belum diketahui (status menunggu-verifikasi, BUKAN gagal-rollback). Jangan aktifkan ulang; '
            .'tekan Rekonsiliasi Status setelah koneksi pulih.']);
    }

    /**
     * Rekonsiliasi status aktual Tencent: bandingkan hash model aktif +
     * health dengan hash kandidat dan hash model lama tercatat.
     * @return string diaktifkan|gagal-rollback|tidak-diketahui
     */
    private function rekonsiliasiRun(Request $request, ChatbotPelatihan $run, ChatbotLatihClient $client): string
    {
        try {
            $aktual = $client->modelAktif();
        } catch (\Throwable) {
            return 'tidak-diketahui';
        }
        $hashAktif = $aktual['hash_model_aktif'] ?? $aktual['hash_model'] ?? null;
        $healthCocok = $aktual['health_cocok'] ?? null;
        if ($healthCocok === null && isset($aktual['health_hash']) && $hashAktif) {
            $healthCocok = str_starts_with((string) $hashAktif, (string) $aktual['health_hash']);
        }
        if ($hashAktif && $run->hash_model && hash_equals($run->hash_model, (string) $hashAktif)
            && $healthCocok !== false) {
            $this->catatDiaktifkan($request, $run, (string) $hashAktif);
            $this->audit($request, 'rekonsiliasi', $run->run_id, $hashAktif,
                'hash kandidat terbukti aktif + health cocok');
            return 'diaktifkan';
        }
        $status = ChatbotModelStatus::ambil();
        $hashLama = $status->hash_model_aktif
            ?? (app(ChatbotGerbangAktivasi::class)->aktifAdalahDev2($status)
                ? config('chatbot.dev2_hash') : null);
        if ($hashAktif && $hashLama && hash_equals((string) $hashLama, (string) $hashAktif)
            && ! ($run->hash_model && hash_equals($run->hash_model, (string) $hashAktif))
            && $healthCocok !== false) {
            $run->update(['aktivasi_status' => 'gagal-rollback', 'aktif' => false,
                'pesan' => 'Rekonsiliasi: model lama terverifikasi tetap aktif di Tencent.']);
            $this->audit($request, 'rekonsiliasi', $run->run_id, $hashAktif,
                'model lama terbukti tetap aktif; aktivasi tidak terjadi/rollback terverifikasi');
            return 'gagal-rollback';
        }
        $run->update(['aktivasi_status' => 'menunggu-verifikasi',
            'pesan' => 'Rekonsiliasi: hash aktif di Tencent ('.($hashAktif ?? 'tidak diketahui')
                .') tidak sama dengan kandidat maupun model lama tercatat, atau health belum cocok.']);
        $this->audit($request, 'rekonsiliasi', $run->run_id, $hashAktif,
            'hasil belum dapat dipastikan');
        return 'tidak-diketahui';
    }

    public function rekonsiliasi(Request $request, ChatbotPelatihan $run, ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        $hasil = $this->rekonsiliasiRun($request, $run, $client);
        return match ($hasil) {
            'diaktifkan' => back()->with('success', 'Rekonsiliasi: model kandidat terbukti aktif di Tencent (hash + health cocok).'),
            'gagal-rollback' => back()->with('warning', 'Rekonsiliasi: model lama terbukti tetap aktif di Tencent; '
                .'aktivasi kandidat tidak terjadi/ter-rollback terverifikasi.'),
            default => back()->withErrors(['aktivasi' => 'Rekonsiliasi belum dapat memastikan status model aktif '
                .'di Tencent (menunggu-verifikasi). Periksa layanan latih, lalu coba lagi.']),
        };
    }

    private function catatDiaktifkan(Request $request, ChatbotPelatihan $run, string $hash): void
    {
        ChatbotModelStatus::ambil();
        DB::transaction(function () use ($request, $run, $hash) {
            // Kunci status model pertama: urutan yang sama dengan
            // pemulihan snapshot agar keduanya tidak saling menimpa.
            // Dataset/intent ikut dikunci lalu sidik dihitung ulang di
            // dalam transaksi: perubahan sah selama HTTP aktivasi tidak
            // boleh menghasilkan penanda 0 padahal sidik sudah berbeda.
            $statusTerkunci = ChatbotModelStatus::whereKey(1)->lockForUpdate()->first();
            foreach ([['chatbot_intent', 'id_intent'], ['chatbot_dataset_pertanyaan', 'id_dataset']] as [$t, $pk]) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->orderBy($pk)->lockForUpdate()->pluck($pk);
                }
            }
            $sidikKini = app(\App\Services\ChatbotPelatihanService::class)->sidikData();
            ChatbotPelatihan::query()->update(['aktif' => false]);
            DB::table('chatbot_pelatihan')->where('id', $run->id)->update([
                'aktif' => true, 'aktivasi_status' => 'diaktifkan', 'pesan' => null,
                'diaktifkan_oleh' => $request->user()?->id, 'diaktifkan_at' => now(),
                'updated_at' => now()]);
            if (Schema::hasTable('chatbot_model_versi')) {
                ChatbotModelVersi::query()->update(['aktif' => false]);
                $versiBaru = ChatbotModelVersi::create(['hash_model' => $hash,
                    'sumber' => 'kandidat', 'run_id' => $run->run_id,
                    'jumlah_dataset' => $run->jumlah_efektif, 'sidik_dataset' => $run->sidik_data,
                    'varian' => 'V3', 'tau_p' => 0.30, 'tau_s' => 0.15, 'f1_macro' => $run->f1_baru,
                    'kelas_json' => $run->kelasKandidat(), 'metrik_json' => $run->metrik_json,
                    'aktif' => true, 'pelaku' => $request->user()?->id, 'diaktifkan_at' => now()]);
            }
            $status = $statusTerkunci ?? ChatbotModelStatus::ambil();
            $penanda = $run->sidik_data !== null && hash_equals($run->sidik_data, $sidikKini)
                ? 0 : max(1, (int) $status->perubahan - (int) $run->perubahan_saat_mulai);
            $ubah = ['perubahan' => $penanda,
                'sidik_terlatih' => $run->sidik_data, 'f1_aktif' => $run->f1_baru,
                'hash_model_aktif' => $hash, 'sumber_model' => 'kandidat'];
            if (Schema::hasColumn('chatbot_model_status', 'kelas_aktif_json')) {
                $ubah['kelas_aktif_json'] = $run->kelasKandidat() !== null
                    ? json_encode($run->kelasKandidat()) : null;
            }
            if (isset($versiBaru) && Schema::hasColumn('chatbot_model_status', 'versi_aktif_id')) {
                $ubah['versi_aktif_id'] = $versiBaru->id;
            }
            DB::table('chatbot_model_status')->where('id', 1)->update($ubah);
        });
    }

    public function pulihkan(Request $request, ChatbotLatihClient $client, ChatbotGerbangAktivasi $gerbang)
    {
        $this->hanyaAdmin($request);
        if (! $this->aktivasiTersedia()) {
            return back()->withErrors(['pulih' =>
                'Fitur penggunaan dan pemulihan model sementara belum tersedia.']);
        }
        $data = $request->validate(['sumber' => 'required|string|max:100']);
        $sumber = $data['sumber'];
        [$hashHarapan, $kelas, $f1, $sidik] = $this->infoSumberPulih($sumber, $gerbang);
        $status = ChatbotModelStatus::ambil();
        if ($hashHarapan && $status->hash_model_aktif
            && hash_equals($hashHarapan, $status->hash_model_aktif)) {
            return back()->with('success', 'Model dari sumber itu sudah aktif (pemulihan idempoten, tidak diulang).');
        }
        $hashLama = $status->hash_model_aktif;
        try {
            $resp = $client->pulihkan($sumber, (string) Str::uuid());
        } catch (ChatbotLatihException $e) {
            if ($e->hasilTidakDiketahui()) {
                $this->audit($request, 'pemulihan-tidak-diketahui', $sumber, $hashHarapan, $e->getMessage());
                $hashAktif = $this->hashAktifTencent($client);
                if ($hashAktif && $hashHarapan && hash_equals($hashHarapan, $hashAktif)) {
                    $this->catatPulihan($request, $sumber, $hashAktif, $kelas, $f1, $sidik);
                    $this->audit($request, 'pemulihan', $sumber, $hashAktif, 'terverifikasi via rekonsiliasi');
                    return back()->with('success', 'Komunikasi sempat terputus, tetapi rekonsiliasi membuktikan model berhasil dipulihkan.');
                }
                if ($hashAktif && $hashLama && hash_equals($hashLama, $hashAktif)) {
                    return back()->withErrors(['pulih' => 'Komunikasi sempat terputus; rekonsiliasi membuktikan '
                        .'model sebelumnya tetap aktif, pemulihan tidak terjadi/ter-rollback terverifikasi.']);
                }
                return back()->withErrors(['pulih' => 'Komunikasi terputus saat pemulihan dan hasil di server '
                    .'belum diketahui (BUKAN gagal-rollback). Periksa status model aktif sebelum mencoba lagi.']);
            }
            if ($e->statusServer === 'gagal-rollback') {
                $this->audit($request, 'rollback', $sumber, $hashHarapan,
                    'rollback terverifikasi server: '.$e->getMessage());
                return back()->withErrors(['pulih' => 'Pemulihan gagal dan rollback terverifikasi di server: '.$e->getMessage()]);
            }
            if (in_array($e->statusServer, ['rollback-tidak-terverifikasi', 'menunggu-verifikasi'], true)) {
                $this->audit($request, 'pemulihan-tidak-diketahui', $sumber, $hashHarapan, $e->getMessage());
                return back()->withErrors(['pulih' => 'Pemulihan gagal dan rollback BELUM terverifikasi; '
                    .'periksa hash model aktif di Tencent sebelum mencoba lagi.']);
            }
            $this->audit($request, 'pemulihan-gagal', $sumber, $hashHarapan, $e->getMessage());
            return back()->withErrors(['pulih' => 'Pemulihan ditolak layanan latih: '.$e->getMessage()]);
        } catch (\Throwable $e) {
            $this->audit($request, 'pemulihan-tidak-diketahui', $sumber, $hashHarapan, $e->getMessage());
            return back()->withErrors(['pulih' => 'Pemulihan belum dapat dipastikan hasilnya: '.$e->getMessage()]);
        }
        $hash = (string) ($resp['hash_model'] ?? $hashHarapan ?? '');
        $this->catatPulihan($request, $sumber, $hash, $kelas, $f1, $sidik);
        $this->audit($request, 'pemulihan', $sumber, $hash ?: null);
        return back()->with('success', 'Model sebelumnya dipulihkan dan terverifikasi.');
    }

    /** @return array{0:?string,1:?array,2:?float,3:?string} hash, kelas, f1, sidik sumber pemulihan */
    private function infoSumberPulih(string $sumber, ChatbotGerbangAktivasi $gerbang): array
    {
        if ($sumber === 'dev2-arsip') {
            return [config('chatbot.dev2_hash'), $gerbang->kelasDev2(),
                config('chatbot.dev2_f1_macro') !== null ? (float) config('chatbot.dev2_f1_macro') : null,
                config('chatbot.dev2_sidik_dataset')];
        }
        $run = ChatbotPelatihan::where('run_id', $sumber)->latest('id')->first();
        if ($run) {
            return [$run->hash_model, $run->kelasKandidat(),
                $run->f1_baru !== null ? (float) $run->f1_baru : null, $run->sidik_data];
        }
        return [null, null, null, null];
    }

    private function hashAktifTencent(ChatbotLatihClient $client): ?string
    {
        try {
            $aktual = $client->modelAktif();
            $hash = $aktual['hash_model_aktif'] ?? $aktual['hash_model'] ?? null;
            return $hash ? (string) $hash : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function catatPulihan(Request $request, string $sumber, string $hash,
        ?array $kelas, ?float $f1, ?string $sidik): void
    {
        ChatbotModelStatus::ambil();
        DB::transaction(function () use ($request, $sumber, $hash, $kelas, $f1, $sidik) {
            // Kunci status model pertama, urutan sama dengan snapshot.
            $statusTerkunci = ChatbotModelStatus::whereKey(1)->lockForUpdate()->first();
            // Dataset/intent ikut dikunci lalu sidik dihitung ulang di
            // dalam transaksi (sama seperti catatDiaktifkan): penanda
            // perubahan jalur pemulihan langsung wajib sesuai sidik
            // aktual vs sidik dataset model hasil pemulihan, bukan
            // tertinggal dari sebelum pemulihan (temuan v7).
            foreach ([['chatbot_intent', 'id_intent'], ['chatbot_dataset_pertanyaan', 'id_dataset']] as [$t, $pk]) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->orderBy($pk)->lockForUpdate()->pluck($pk);
                }
            }
            $sidikKini = app(ChatbotPelatihanService::class)->sidikData();
            if (Schema::hasTable('chatbot_model_versi')) {
                ChatbotModelVersi::where('aktif', true)->update(['aktif' => false]);
                $versiBaru = ChatbotModelVersi::create(['hash_model' => $hash,
                    'sumber' => 'pulihan', 'run_id' => $sumber, 'aktif' => true,
                    'kelas_json' => $kelas, 'f1_macro' => $f1, 'sidik_dataset' => $sidik,
                    'pelaku' => $request->user()?->id, 'diaktifkan_at' => now()]);
            }
            ChatbotPelatihan::where('aktif', true)->update(['aktif' => false]);
            if ($sumber !== 'dev2-arsip') {
                ChatbotPelatihan::where('run_id', $sumber)
                    ->update(['aktif' => true, 'aktivasi_status' => 'diaktifkan']);
            }
            $penanda = $sidik !== null && hash_equals($sidik, $sidikKini)
                ? 0 : max(1, (int) ($statusTerkunci?->perubahan ?? 0));
            $ubah = ['hash_model_aktif' => $hash ?: null, 'perubahan' => $penanda,
                'sumber_model' => 'pulihan:'.$sumber, 'f1_aktif' => $f1,
                'sidik_terlatih' => $sidik];
            if (Schema::hasColumn('chatbot_model_status', 'kelas_aktif_json')) {
                $ubah['kelas_aktif_json'] = $kelas;
            }
            if (isset($versiBaru) && Schema::hasColumn('chatbot_model_status', 'versi_aktif_id')) {
                $ubah['versi_aktif_id'] = $versiBaru->id;
            }
            if (isset($ubah['kelas_aktif_json']) && is_array($ubah['kelas_aktif_json'])) {
                $ubah['kelas_aktif_json'] = json_encode($ubah['kelas_aktif_json']);
            }
            DB::table('chatbot_model_status')->where('id', 1)->update($ubah);
        });
    }

    public function snapshotBuat(Request $request, ChatbotSnapshotService $svc)
    {
        $this->hanyaAdmin($request);
        $data = $request->validate(['nama' => 'required|string|max:100']);
        $snap = $svc->buat($data['nama'], $request->user()->id);
        $this->audit($request, 'snapshot', null, $snap->hash_model_aktif, $data['nama']);
        return back()->with('success', 'Snapshot pra-demo tersimpan dan sesi demo dimulai: '
            .'perubahan Anda sejak sekarang dicatat untuk dipulihkan; perubahan sah pengguna lain dipertahankan.');
    }

    public function snapshotPulihkan(Request $request, ChatbotSnapshotDemo $snapshot,
        ChatbotSnapshotService $svc, ChatbotLatihClient $client, ChatbotGerbangAktivasi $gerbang)
    {
        $this->hanyaAdmin($request);
        // Reservasi per snapshot SEBELUM permintaan mutasi eksternal:
        // dua pemulihan bersamaan snapshot yang sama tidak boleh sama-
        // sama mengirim client->pulihkan() sebelum service mengunci
        // baris snapshot (temuan v7). Cache lock atomik antarproses
        // (store database di produksi); transaksi database TIDAK
        // ditahan selama HTTP — reservasi dilepas sesudah selesai,
        // dan kedaluwarsa sendiri bila proses mati di tengah jalan.
        $reservasi = Cache::lock('chatbot-snapshot-pulihkan-'.$snapshot->id, 300);
        if (! $reservasi->acquire()) {
            return back()->withErrors(['snapshot' =>
                'Pemulihan cadangan ini sedang diproses oleh permintaan lain; '
                .'tunggu sampai selesai lalu periksa statusnya sebelum mencoba lagi.']);
        }
        try {
            return $this->snapshotPulihkanTerkunci($request, $snapshot->fresh() ?? $snapshot,
                $svc, $client, $gerbang);
        } finally {
            $reservasi->release();
        }
    }

    private function snapshotPulihkanTerkunci(Request $request, ChatbotSnapshotDemo $snapshot,
        ChatbotSnapshotService $svc, ChatbotLatihClient $client, ChatbotGerbangAktivasi $gerbang)
    {
        if ($snapshot->dipulihkan_at !== null) {
            // Idempoten: tidak mengulang permintaan eksternal, tidak
            // menimpa waktu pemulihan pertama, tanpa audit sukses kedua.
            return back()->with('success', 'Cadangan ini sudah dipulihkan pada '
                .$snapshot->dipulihkan_at->format('d-m-Y H:i')
                .'; pemulihan tidak diulang.');
        }
        $status = ChatbotModelStatus::ambil();
        $isi = is_array($snapshot->isi_json) ? $snapshot->isi_json : [];
        // Hash snapshot wajib konsisten antara metadata dan isi_json.
        $hashSnap = ChatbotSnapshotService::hashSnapshotTerverifikasi($snapshot);
        $hashAktif = $status->hash_model_aktif ?? null;
        $hashAktifAwal = $hashAktif;
        $hashTerpulihkanTerverifikasi = null;
        // Fail-closed: identitas model snapshot dan model aktif wajib
        // hash SHA-256 valid. Kosong/null/tidak valid tidak pernah
        // dianggap model yang sama, dan fallback konfigurasi Dev2 tidak
        // menggantikan metadata yang hilang. Penolakan terjadi sebelum
        // dataset, metadata, sesi snapshot, atau Tencent diubah.
        if (! ChatbotSnapshotService::hashModelValid($hashSnap)
            || ! ChatbotSnapshotService::hashModelValid($hashAktif)) {
            $this->audit($request, 'pemulihan-ditolak', null,
                ChatbotSnapshotService::hashModelValid($hashSnap) ? $hashSnap : null,
                'identitas model snapshot/aktif kosong atau tidak valid; pemulihan ditolak fail-closed');
            return back()->withErrors(['snapshot' =>
                ChatbotSnapshotService::PESAN_IDENTITAS_TIDAK_LENGKAP]);
        }
        $modelSama = ChatbotSnapshotService::identitasModelSama($hashSnap, $hashAktif);
        if (! $modelSama && ! $this->aktivasiTersedia()) {
            // Pemulihan cadangan ini membutuhkan pergantian model, tetapi
            // fitur penggunaan/pemulihan model belum tersedia: tolak utuh
            // sebelum dataset/database diubah sebagian dan sebelum ada
            // permintaan mutasi ke Tencent. Hash valid yang sama tidak
            // masuk cabang ini, jadi pemulihan dataset tetap dapat dilakukan.
            $this->audit($request, 'pemulihan-ditolak', null, $hashSnap,
                'snapshot memerlukan pergantian model; aktivasi/pemulihan belum tersedia');
            return back()->withErrors(['snapshot' =>
                'Cadangan ini memerlukan pergantian model, sedangkan fitur penggunaan '
                .'dan pemulihan model sementara belum tersedia. Cadangan belum dipulihkan '
                .'agar dataset dan model tetap konsisten.']);
        }
        if (! $modelSama) {
            // Model aktif berubah sejak snapshot: sumber pemulihan wajib
            // tersedia dan identitasnya terverifikasi sebelum dataset
            // dipulihkan; jangan setengah memulihkan dataset saja.
            $sumber = hash_equals(strtolower((string) config('chatbot.dev2_hash')), strtolower($hashSnap))
                && ChatbotSnapshotService::hashModelValid(config('chatbot.dev2_hash'))
                ? 'dev2-arsip' : ($isi['model_versi']['run_id'] ?? null);
            if ($sumber !== null && $sumber !== 'dev2-arsip') {
                $runSumber = ChatbotPelatihan::where('run_id', $sumber)->latest('id')->first();
                if (! $runSumber
                    || ! ChatbotSnapshotService::identitasModelSama($hashSnap, $runSumber->hash_model)) {
                    $sumber = null;
                }
            }
            if (! $sumber) {
                $this->audit($request, 'pemulihan-ditolak', null, $hashSnap,
                    'sumber pemulihan model snapshot tidak tersedia/tidak terverifikasi');
                return back()->withErrors(['snapshot' =>
                    ChatbotSnapshotService::PESAN_IDENTITAS_TIDAK_LENGKAP]);
            }
            try {
                // Kunci idempotensi deterministik per operasi snapshot
                // (snapshot + hash tujuan + hash aktif awal): percobaan
                // bersamaan/ulang sesudah timeout memakai kunci yang
                // sama, sehingga ledger layanan latih tidak memasang
                // model dua kali untuk operasi yang sama.
                $kunciIdempotensi = 'snapshot-'.$snapshot->id.'-'
                    .substr(strtolower((string) $hashSnap), 0, 16).'-'
                    .substr(strtolower((string) $hashAktifAwal), 0, 16);
                $resp = $client->pulihkan($sumber, $kunciIdempotensi);
                // Bukti identitas hasil pemulihan: hash respons Tencent,
                // bukan boolean kepercayaan.
                $hashTerpulihkanTerverifikasi = isset($resp['hash_model'])
                    && ChatbotSnapshotService::identitasModelSama($hashSnap, (string) $resp['hash_model'])
                    ? strtolower((string) $resp['hash_model']) : null;
            } catch (\Throwable $e) {
                $hashTencent = $this->hashAktifTencent($client);
                $hashTerpulihkanTerverifikasi =
                    ChatbotSnapshotService::identitasModelSama($hashSnap, $hashTencent)
                        ? strtolower((string) $hashTencent) : null;
                if (! $hashTerpulihkanTerverifikasi) {
                    $this->audit($request, 'pemulihan-tidak-diketahui', $sumber, $hashSnap, $e->getMessage());
                    return back()->withErrors(['snapshot' => 'Model aktif berubah sejak snapshot dan '
                        .'pemulihannya di Tencent belum terverifikasi; snapshot BELUM dipulihkan. '
                        .'Periksa layanan latih lalu coba lagi.']);
                }
            }
            if (! $hashTerpulihkanTerverifikasi) {
                $this->audit($request, 'pemulihan-ditolak', $sumber, $hashSnap,
                    'hash hasil pemulihan tidak sama dengan hash snapshot');
                return back()->withErrors(['snapshot' => 'Hash model hasil pemulihan tidak sama dengan '
                    .'hash snapshot; snapshot belum dipulihkan.']);
            }
        }
        try {
            $hasil = $svc->pulihkan($snapshot, $hashTerpulihkanTerverifikasi, $hashAktifAwal);
        } catch (\Throwable $e) {
            // Service sudah mencatat audit penolakan sesudah transaksi batal.
            if ($hashTerpulihkanTerverifikasi) {
                // Model Tencent sudah berubah tetapi transaksi lokal gagal:
                // jangan nyatakan berhasil; perlu rekonsiliasi.
                $this->audit($request, 'pemulihan-tidak-diketahui', null, $hashSnap,
                    'model Tencent terpulihkan terverifikasi tetapi pemulihan lokal gagal: '
                    .$e->getMessage());
                return back()->withErrors(['snapshot' => 'Model di Tencent sudah dipulihkan '
                    .'dan terverifikasi, tetapi pemulihan dataset di panel gagal dan belum '
                    .'dinyatakan berhasil: '.$e->getMessage().' Periksa status model aktif '
                    .'dan dataset sebelum mencoba lagi (rekonsiliasi diperlukan).']);
            }
            return back()->withErrors(['snapshot' => 'Pemulihan snapshot gagal: '.$e->getMessage()]);
        }
        if (! empty($hasil['sudah_dipulihkan'])) {
            return back()->with('success', 'Cadangan ini sudah dipulihkan sebelumnya; '
                .'pemulihan tidak diulang.');
        }
        $ket = "dataset dikembalikan {$hasil['dikembalikan']}, tambahan demo dihapus {$hasil['dihapus_demo']}, "
            ."dipertahankan {$hasil['dipertahankan']}, konflik ".count($hasil['konflik'])
            .', sidik '.($hasil['sidik_cocok'] ? 'cocok' : 'berbeda').' '.$hasil['sidik_akhir']
            .($hasil['konflik'] ? '; '.implode(' | ', $hasil['konflik']) : '');
        $this->audit($request, 'pemulihan', null, $snapshot->hash_model_aktif, $ket);
        $redirect = back()->with('success', "Cadangan dataset berhasil dipulihkan. {$hasil['dikembalikan']} baris dikembalikan, "
            ."{$hasil['dihapus_demo']} tambahan demo dihapus, {$hasil['dipertahankan']} perubahan lain dipertahankan. "
            .'Sidik dataset v1 '.($hasil['sidik_cocok'] ? 'cocok dengan snapshot.' : 'berbeda dari snapshot karena perubahan sah/konflik dipertahankan.'));
        if ($hasil['konflik']) {
            $redirect->with('warning', 'Konflik tidak ditimpa otomatis: '.implode(' ', $hasil['konflik']));
        }
        return $redirect;
    }
}
