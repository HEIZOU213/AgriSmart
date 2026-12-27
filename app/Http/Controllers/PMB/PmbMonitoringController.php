<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\MonitoringBibit;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PmbMonitoringController extends PmbBaseController
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $query = MonitoringBibit::where('user_id', $userId)->with('bibit');

        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal', '>=', $request->dari_tanggal);
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal', '<=', $request->sampai_tanggal);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('catatan', 'like', "%{$s}%")
                  ->orWhereHas('bibit', function ($bq) use ($s) {
                      $bq->where('kode_bibit', 'like', "%{$s}%")
                         ->orWhere('nama_varietas', 'like', "%{$s}%");
                  });
            });
        }

        $monitoring = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();

        $availableBibitCount = Bibit::where('user_id', $userId)
            ->whereNotIn('status', ['mati', 'ditanam'])
            ->count();

        return view('pmb.pmb_monitoring.index', [
            'menuItems'           => $this->menuItems(),
            'monitoring'          => $monitoring,
            'availableBibitCount' => $availableBibitCount,
            'currentKondisi'      => $request->kondisi,
            'dariTanggal'         => $request->dari_tanggal,
            'sampaiTanggal'       => $request->sampai_tanggal,
            'search'              => $request->search,
        ]);
    }

    public function create(Request $request)
    {
        $userId = Auth::id();

        if ($request->filled('bibit_id')) {
            $existing = MonitoringBibit::where('user_id', $userId)
                ->where('bibit_id', $request->bibit_id)
                ->first();

            if ($existing) {
                return redirect()->route('portal.pembibitan.monitoring.edit', $existing)
                    ->with('info', 'Bibit ini sudah memiliki data kondisi pertumbuhan. Silakan perbarui melalui form Edit berikut.');
            }
        }

        $bibitList = Bibit::where('user_id', $userId)
            ->whereNotIn('status', ['mati', 'ditanam'])
            ->with('latestMonitoring')
            ->orderBy('kode_bibit')
            ->get();

        $existingSnapshots = $bibitList->mapWithKeys(function (Bibit $b) {
            $lm = $b->latestMonitoring;
            if (!$lm) {
                return [$b->id => null];
            }
            return [$b->id => [
                'tinggi_cm'   => $lm->tinggi_cm !== null ? (float) $lm->tinggi_cm : null,
                'jumlah_daun' => $lm->jumlah_daun !== null ? (int) $lm->jumlah_daun : null,
                'kondisi'     => $lm->kondisi,
                'tanggal'     => $lm->tanggal?->format('d M Y'),
            ]];
        });

        return view('pmb.pmb_monitoring.create', [
            'menuItems'         => $this->menuItems(),
            'bibitList'         => $bibitList,
            'existingSnapshots' => $existingSnapshots,
        ]);
    }

    public function store(Request $request)
    {
        $userId = Auth::id();

        $data = $request->validate([
            'bibit_id' => [
                'required',
                'integer',
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'tinggi_cm'   => 'nullable|numeric|min:0|max:500',
            'jumlah_daun' => 'nullable|integer|min:0|max:500',
            'kondisi'     => 'required|in:sehat,kurang_sehat,kritis',
            'catatan'     => 'nullable|string',
            'tanggal'     => 'required|date',
        ]);

        $existing = MonitoringBibit::where('user_id', $userId)
            ->where('bibit_id', $data['bibit_id'])
            ->first();

        if ($existing) {
            [$baselineTinggi, $baselineDaun] = $this->resolveAnomalyBaseline($existing, $data['tanggal']);
            $anomalyMessage = $this->detectInputAnomaly(
                $baselineTinggi,
                $baselineDaun,
                $data['tinggi_cm'] ?? null,
                $data['jumlah_daun'] ?? null
            );
            if ($anomalyMessage !== null) {
                return back()
                    ->withInput()
                    ->withErrors(['tinggi_cm' => $anomalyMessage])
                    ->with('anomaly_warning', $anomalyMessage);
            }
            $existing->update($data);
            $msg = 'Perkembangan bibit berhasil diperbarui dan tercatat di Riwayat & Audit Trail.';
        } else {
            $data['user_id'] = $userId;
            MonitoringBibit::create($data);
            $msg = 'Data kondisi pertumbuhan awal bibit berhasil dicatat.';
        }

        $bibitModel = Bibit::find($data['bibit_id']);
        if ($bibitModel && $bibitModel->kondisi !== $data['kondisi']) {
            $bibitModel->update(['kondisi' => $data['kondisi']]);
        }

        $this->notifyConditionAlert($bibitModel, $data['kondisi']);

        return redirect()->route('portal.pembibitan.monitoring.index')
            ->with('success', $msg);
    }

    public function edit(MonitoringBibit $monitoring)
    {
        abort_if($monitoring->user_id !== Auth::id(), 403);
        $monitoring->load('bibit');

        return view('pmb.pmb_monitoring.edit', [
            'menuItems'  => $this->menuItems(),
            'monitoring' => $monitoring,
        ]);
    }

    public function update(Request $request, MonitoringBibit $monitoring)
    {
        abort_if($monitoring->user_id !== Auth::id(), 403);

        $data = $request->validate([
            'bibit_id' => [
                'required',
                'integer',
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
                Rule::unique('monitoring_bibit', 'bibit_id')->ignore($monitoring->id),
            ],
            'tinggi_cm'   => 'nullable|numeric|min:0|max:500',
            'jumlah_daun' => 'nullable|integer|min:0|max:500',
            'kondisi'     => 'required|in:sehat,kurang_sehat,kritis',
            'catatan'     => 'nullable|string',
            'tanggal'     => 'required|date',
        ]);

        [$baselineTinggi, $baselineDaun] = $this->resolveAnomalyBaseline($monitoring, $data['tanggal']);
        $anomalyMessage = $this->detectInputAnomaly(
            $baselineTinggi,
            $baselineDaun,
            $data['tinggi_cm'] ?? null,
            $data['jumlah_daun'] ?? null
        );
        if ($anomalyMessage !== null) {
            return back()
                ->withInput()
                ->withErrors(['tinggi_cm' => $anomalyMessage])
                ->with('anomaly_warning', $anomalyMessage);
        }

        $monitoring->update($data);

        $bibitModel = Bibit::find($data['bibit_id']);
        if ($bibitModel && $bibitModel->kondisi !== $data['kondisi']) {
            $bibitModel->update(['kondisi' => $data['kondisi']]);
        }

        $this->notifyConditionAlert($bibitModel, $data['kondisi']);

        return redirect()->route('portal.pembibitan.monitoring.index')
            ->with('success', 'Kondisi pertumbuhan bibit berhasil diperbarui dan perubahan tercatat di Audit Trail.');
    }

    private function notifyConditionAlert(?Bibit $bibit, string $kondisi): void
    {
        if (!$bibit || !in_array($kondisi, ['kritis', 'kurang_sehat'], true)) {
            return;
        }

        $isCritical = $kondisi === 'kritis';
        $label = $isCritical ? 'Kritis' : 'Kurang Sehat';

        NotificationService::sendToUser(
            userId: Auth::id(),
            judul: "Peringatan Kondisi Bibit {$label} ({$bibit->kode_bibit})",
            pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) tercatat dalam kondisi {$label}. Segera jadwalkan perawatan.",
            type: $isCritical ? 'danger' : 'warning',
            url: route('portal.pembibitan.riwayat.index', ['bibit_id' => $bibit->id], false)
        );
    }

    public function destroy(MonitoringBibit $monitoring)
    {
        abort_if($monitoring->user_id !== Auth::id(), 403);
        $monitoring->delete();
        return back()->with('success', 'Data kondisi pertumbuhan berhasil dihapus (riwayat penghapusan tercatat di Audit Trail).');
    }

    /**
     * Tentukan nilai pembanding untuk Anomaly Guard:
     * - Jika tanggal pencatatan baru (berbeda dari tanggal saat ini), bandingkan dengan nilai $current.
     * - Jika tanggal sama (sedang mengoreksi input di tanggal tersebut), bandingkan dengan nilai dari tanggal sebelumnya di audit_trail.
     */
    private function resolveAnomalyBaseline(MonitoringBibit $current, string $targetDate): array
    {
        $currentDate = $current->tanggal?->format('Y-m-d');
        $targetNorm = \Carbon\Carbon::parse($targetDate)->format('Y-m-d');
        if ($currentDate !== $targetNorm) {
            return [
                $current->tinggi_cm !== null ? (float) $current->tinggi_cm : null,
                $current->jumlah_daun !== null ? (int) $current->jumlah_daun : null,
            ];
        }

        $prevLog = \App\Models\AuditTrail::where('bibit_id', $current->bibit_id)
            ->where('modul', 'kondisi_pertumbuhan')
            ->where('id_record', $current->id)
            ->whereIn('jenis_aktivitas', ['INSERT', 'UPDATE'])
            ->orderByDesc('waktu_aktivitas')
            ->orderByDesc('id')
            ->get()
            ->first(function ($log) use ($targetNorm) {
                $payload = $log->data_baru;
                if (!is_array($payload) || empty($payload['tanggal'])) {
                    return false;
                }
                return substr((string) $payload['tanggal'], 0, 10) !== $targetNorm;
            });

        if (!$prevLog || !is_array($prevLog->data_baru)) {
            return [null, null];
        }

        $p = $prevLog->data_baru;
        return [
            isset($p['tinggi_cm']) && $p['tinggi_cm'] !== null ? (float) $p['tinggi_cm'] : null,
            isset($p['jumlah_daun']) && $p['jumlah_daun'] !== null ? (int) $p['jumlah_daun'] : null,
        ];
    }

    private function detectInputAnomaly(?float $oldT, ?int $oldD, mixed $newTinggi, mixed $newDaun): ?string
    {
        $warnings = [];

        if ($newTinggi !== null && $oldT !== null && $oldT > 0) {
            $curT = (float) $newTinggi;
            if (($curT >= $oldT * 2.0 && ($curT - $oldT) >= 15) || ($curT - $oldT) >= 50) {
                $warnings[] = "Tinggi bibit melonjak terlalu jauh dari {$oldT} cm menjadi {$curT} cm.";
            } elseif ($curT < $oldT * 0.65 && ($oldT - $curT) >= 5) {
                $warnings[] = "Tinggi bibit turun terlalu drastis dari {$oldT} cm menjadi {$curT} cm.";
            }
        }

        if ($newDaun !== null && $oldD !== null && $oldD > 0) {
            $curD = (int) $newDaun;
            if (($curD >= $oldD * 2.5 && ($curD - $oldD) >= 15) || ($curD - $oldD) >= 50) {
                $warnings[] = "Jumlah daun melonjak terlalu jauh dari {$oldD} helai menjadi {$curD} helai.";
            } elseif ($curD < $oldD * 0.5 && ($oldD - $curD) >= 5) {
                $warnings[] = "Jumlah daun turun terlalu drastis dari {$oldD} helai menjadi {$curD} helai.";
            }
        }

        if (empty($warnings)) {
            return null;
        }

        return implode(' ', $warnings) . ' Periksa kembali angka yang dimasukkan agar tidak terjadi kesalahan input (contoh salah ketik 16 menjadi 160).';
    }
}
