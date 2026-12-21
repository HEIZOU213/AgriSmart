<?php
namespace App\Http\Controllers\ADM;
use App\Http\Controllers\Controller;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotModelVersi;
use App\Models\ChatbotPelatihan;
use App\Models\ChatbotSnapshotDemo;
use App\Services\ChatbotLatihClient;
use App\Services\ChatbotPelatihanService;
use App\Services\ChatbotSnapshotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Panel Latih Model Tahap 4: pelatihan nyata di Tencent (5010 internal via
 * HTTPS+HMAC), kandidat dulu, aktivasi/pemulihan terpisah. Hanya role admin
 * (route group role:admin + pemeriksaan backend eksplisit di tiap aksi).
 */
class ChatbotModelController extends Controller
{
    private function hanyaAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin', 403,
            'Pengelolaan pelatihan model hanya untuk role admin.');
    }
    private function audit(Request $r, string $peristiwa, ?string $runId = null, ?string $hash = null, ?string $ket = null): void
    {
        if (Schema::hasTable('chatbot_audit_model')) {
            DB::table('chatbot_audit_model')->insert(['pelaku' => $r->user()?->id,
                'peristiwa' => $peristiwa, 'run_id' => $runId, 'hash_model' => $hash,
                'keterangan' => $ket, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function index(Request $request, ChatbotPelatihanService $service)
    {
        $this->hanyaAdmin($request);
        $status = ChatbotModelStatus::ambil();
        $ringkasan = $service->ringkasan();
        if ($status->perubahan > 0 && $status->sidik_terlatih
            && hash_equals($status->sidik_terlatih, $ringkasan['sidik'])) {
            $status->update(['perubahan' => 0]);
        }
        return view('admin.chatbot.latih-model', [
            'status' => $status, 'ringkasan' => $ringkasan,
            'berjalan' => ChatbotPelatihan::berjalan(),
            'aktif' => ChatbotPelatihan::where('aktif', true)->latest('id')->first(),
            'versiAktif' => Schema::hasTable('chatbot_model_versi') ? ChatbotModelVersi::aktif() : null,
            'riwayat' => ChatbotPelatihan::latest('id')->limit(10)->get(),
            'snapshot' => Schema::hasTable('chatbot_snapshot_demo')
                ? ChatbotSnapshotDemo::latest('id')->limit(5)->get() : collect(),
            'dev2' => ['hash' => config('chatbot.dev2_hash'),
                'sidik' => config('chatbot.dev2_sidik_dataset'),
                'jumlah' => config('chatbot.dev2_jumlah_dataset')],
            'hasilUji' => session('hasil_uji'),
        ]);
    }

    public function store(Request $request, ChatbotPelatihanService $service, ChatbotLatihClient $client)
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
        $run = ChatbotPelatihan::create(['dipicu_oleh' => $request->user()->id,
            'status' => 'antre', 'latih_status' => 'antre', 'aktivasi_status' => 'belum',
            'run_id' => $resp['run_id'] ?? null, 'jumlah_latih' => $r['in_domain'],
            'jumlah_ood' => $r['ood'], 'jumlah_dilewati' => $r['tersisih'],
            'jumlah_efektif' => $r['efektif'], 'jumlah_tersisih_evaluasi' => $r['tersisih'],
            'perubahan_saat_mulai' => ChatbotModelStatus::ambil()->perubahan,
            'sidik_data' => $payload['sidik_dataset'], 'mulai_at' => now()]);
        $this->audit($request, 'latih', $run->run_id, null, 'efektif '.$r['efektif']);
        return redirect()->route('admin.latih-model.index')
            ->with('success', 'Pelatihan nyata dimulai di Tencent. Progres tampil di halaman ini.');
    }

    /** Polling progres nyata dari layanan latih; menyinkronkan status run. */
    public function status(Request $request, ChatbotPelatihan $run, ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        if ($run->run_id && in_array($run->latih_status, ['antre', 'berjalan'], true)) {
            try {
                $s = $client->status($run->run_id);
                $f1 = $s['validasi_pengembangan']['f1_macro'] ?? null;
                $run->update(['latih_status' => $s['status'] ?? $run->latih_status,
                    'status' => ($s['status'] ?? '') === 'berhasil' ? 'selesai' : ($s['status'] ?? $run->status),
                    'progres' => $s['progres'] ?? $run->progres, 'tahap' => $s['tahap'] ?? null,
                    'hash_model' => $s['hash_model'] ?? $run->hash_model,
                    'f1_baru' => $f1, 'metrik_json' => $s,
                    'pesan' => $s['pesan'] ?? $run->pesan,
                    'selesai_at' => in_array($s['status'] ?? '', ['berhasil', 'gagal'], true) ? now() : null]);
            } catch (\Throwable $e) {
                return response()->json(['error' => $e->getMessage()], 502);
            }
        }
        return response()->json(['latih_status' => $run->latih_status,
            'aktivasi_status' => $run->aktivasi_status, 'progres' => $run->progres,
            'tahap' => $run->tahap, 'hash_model' => $run->hash_model]);
    }

    public function uji(Request $request, ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        $data = $request->validate(['pertanyaan' => 'required|string|max:300']);
        try {
            $hasil = $client->ujiKandidat($data['pertanyaan']);
        } catch (\Throwable $e) {
            return back()->withErrors(['uji' => $e->getMessage()]);
        }
        $this->audit($request, 'uji', null, $hasil['hash_model'] ?? null);
        return back()->with('hasil_uji', $hasil);
    }

    public function aktifkan(Request $request, ChatbotPelatihan $run, ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        abort_unless($run->latih_status === 'berhasil' && $run->run_id, 422, 'Kandidat belum berhasil dilatih.');
        // Gerbang Macro F1 toleransi 0,02 pada evaluasi pengembangan sebanding.
        $f1Kandidat = $run->f1_baru !== null ? (float) $run->f1_baru : null;
        $f1Aktif = ChatbotModelStatus::ambil()->f1_aktif;
        if ($f1Kandidat !== null && $f1Aktif !== null
            && $f1Kandidat + (float) config('chatbot.latih_toleransi_f1') < (float) $f1Aktif) {
            $run->update(['aktivasi_status' => 'ditolak-gerbang']);
            return back()->withErrors(['aktivasi' => sprintf(
                'Kandidat ditolak gerbang mutu: F1 macro %.4f turun melebihi toleransi %.2f dari model aktif %.4f.',
                $f1Kandidat, config('chatbot.latih_toleransi_f1'), $f1Aktif)]);
        }
        try {
            $resp = $client->aktifkan($run->run_id); // backup+health+hash+rollback di layanan Tencent
        } catch (\Throwable $e) {
            $run->update(['aktivasi_status' => 'gagal-rollback']);
            $this->audit($request, 'rollback', $run->run_id, $run->hash_model, $e->getMessage());
            return back()->withErrors(['aktivasi' => 'Aktivasi gagal dan di-rollback: '.$e->getMessage()]);
        }
        DB::transaction(function () use ($request, $run, $resp) {
            ChatbotPelatihan::where('aktif', true)->update(['aktif' => false]);
            $run->update(['aktif' => true, 'aktivasi_status' => 'diaktifkan',
                'diaktifkan_oleh' => $request->user()->id, 'diaktifkan_at' => now()]);
            if (Schema::hasTable('chatbot_model_versi')) {
                ChatbotModelVersi::where('aktif', true)->update(['aktif' => false]);
                ChatbotModelVersi::create(['hash_model' => $resp['hash_model'] ?? $run->hash_model,
                    'sumber' => 'kandidat', 'run_id' => $run->run_id,
                    'jumlah_dataset' => $run->jumlah_efektif, 'sidik_dataset' => $run->sidik_data,
                    'varian' => 'V3', 'tau_p' => 0.30, 'tau_s' => 0.15, 'f1_macro' => $run->f1_baru,
                    'aktif' => true, 'pelaku' => $request->user()->id, 'diaktifkan_at' => now()]);
            }
            $status = ChatbotModelStatus::ambil();
            $status->update(['perubahan' => max(0, $status->perubahan - $run->perubahan_saat_mulai),
                'sidik_terlatih' => $run->sidik_data, 'f1_aktif' => $run->f1_baru,
                'hash_model_aktif' => $resp['hash_model'] ?? $run->hash_model, 'sumber_model' => 'kandidat']);
        });
        $this->audit($request, 'aktivasi', $run->run_id, $run->hash_model);
        return back()->with('success', 'Model kandidat aktif dan terverifikasi health/hash.');
    }

    public function pulihkan(Request $request, ChatbotLatihClient $client)
    {
        $this->hanyaAdmin($request);
        $data = $request->validate(['sumber' => 'required|string|max:100']);
        try {
            $resp = $client->pulihkan($data['sumber']); // 'dev2-arsip' atau run_id riwayat
        } catch (\Throwable $e) {
            $this->audit($request, 'rollback', null, null, $e->getMessage());
            return back()->withErrors(['pulih' => 'Pemulihan gagal dan di-rollback: '.$e->getMessage()]);
        }
        if (Schema::hasTable('chatbot_model_versi')) {
            ChatbotModelVersi::where('aktif', true)->update(['aktif' => false]);
            ChatbotModelVersi::create(['hash_model' => $resp['hash_model'] ?? '',
                'sumber' => 'pulihan', 'run_id' => $data['sumber'], 'aktif' => true,
                'pelaku' => $request->user()->id, 'diaktifkan_at' => now()]);
        }
        ChatbotModelStatus::ambil()->update(['hash_model_aktif' => $resp['hash_model'] ?? null,
            'sumber_model' => 'pulihan:'.$data['sumber']]);
        $this->audit($request, 'pemulihan', $data['sumber'], $resp['hash_model'] ?? null);
        return back()->with('success', 'Model sebelumnya dipulihkan dan terverifikasi.');
    }

    public function snapshotBuat(Request $request, ChatbotSnapshotService $svc)
    {
        $this->hanyaAdmin($request);
        $data = $request->validate(['nama' => 'required|string|max:100']);
        $snap = $svc->buat($data['nama'], $request->user()->id);
        $this->audit($request, 'snapshot', null, $snap->hash_model_aktif, $data['nama']);
        return back()->with('success', 'Snapshot pra-demo tersimpan.');
    }

    public function snapshotPulihkan(Request $request, ChatbotSnapshotDemo $snapshot, ChatbotSnapshotService $svc)
    {
        $this->hanyaAdmin($request);
        $hasil = $svc->pulihkan($snapshot);
        $this->audit($request, 'pemulihan', null, $snapshot->hash_model_aktif,
            "dataset dikembalikan {$hasil['dikembalikan']}, dipertahankan {$hasil['dipertahankan']}");
        return back()->with('success', "Snapshot dipulihkan: {$hasil['dikembalikan']} baris dikembalikan, "
            ."{$hasil['dipertahankan']} perubahan lain dipertahankan.");
    }
}
