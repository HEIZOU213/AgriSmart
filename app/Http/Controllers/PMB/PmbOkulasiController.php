<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PmbOkulasiController extends PmbBaseController
{
    public function index(Request $request)
    {
        $query = HasilOkulasi::where('user_id', Auth::id())->with('bibit');

        if ($request->filled('status_okulasi')) {
            $query->where('status_okulasi', $request->status_okulasi);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('batang_bawah', 'like', "%{$s}%")
                  ->orWhere('batang_atas', 'like', "%{$s}%")
                  ->orWhereHas('bibit', fn ($bq) => $bq->where('kode_bibit', 'like', "%{$s}%")->orWhere('nama_varietas', 'like', "%{$s}%"));
            });
        }

        $okulasi = $query->latest('tanggal_okulasi')->latest()->paginate(15)->withQueryString();

        return view('pmb.pmb_okulasi.index', [
            'menuItems'     => $this->menuItems(),
            'okulasi'       => $okulasi,
            'currentStatus' => $request->status_okulasi,
            'search'        => $request->search,
        ]);
    }

    public function create()
    {
        $bibitList = Bibit::where('user_id', Auth::id())->where('status', '!=', 'mati')->get();
        return view('pmb.pmb_okulasi.create', [
            'menuItems' => $this->menuItems(),
            'bibitList' => $bibitList,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bibit_id' => [
                'required',
                'integer',
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'tanggal_okulasi' => 'required|date',
            'batang_bawah'    => 'required|string|max:150',
            'batang_atas'     => 'required|string|max:150',
            'status_okulasi'  => 'required|in:proses,berhasil,gagal',
            'keterangan'      => 'nullable|string',
        ]);

        $data['user_id'] = Auth::id();
        $okulasi = HasilOkulasi::create($data);

        $this->notifyOkulasiOutcome($okulasi);

        return redirect()->route('portal.pembibitan.okulasi.index')
            ->with('success', 'Data hasil okulasi berhasil dicatat.');
    }

    public function edit(HasilOkulasi $okulasi)
    {
        abort_if($okulasi->user_id !== Auth::id(), 403);
        $bibitList = Bibit::where('user_id', Auth::id())->where('status', '!=', 'mati')->get();
        return view('pmb.pmb_okulasi.edit', [
            'menuItems' => $this->menuItems(),
            'okulasi'   => $okulasi,
            'bibitList' => $bibitList,
        ]);
    }

    public function update(Request $request, HasilOkulasi $okulasi)
    {
        abort_if($okulasi->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'bibit_id' => [
                'required',
                'integer',
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'tanggal_okulasi' => 'required|date',
            'batang_bawah'    => 'required|string|max:150',
            'batang_atas'     => 'required|string|max:150',
            'status_okulasi'  => 'required|in:proses,berhasil,gagal',
            'keterangan'      => 'nullable|string',
        ]);

        $oldStatus = $okulasi->status_okulasi;
        $okulasi->update($data);

        if ($oldStatus !== $okulasi->status_okulasi) {
            $this->notifyOkulasiOutcome($okulasi);
        }

        return redirect()->route('portal.pembibitan.okulasi.index')
            ->with('success', 'Data hasil okulasi berhasil diperbarui.');
    }

    private function notifyOkulasiOutcome(HasilOkulasi $okulasi): void
    {
        if (!in_array($okulasi->status_okulasi, ['berhasil', 'gagal'], true)) {
            return;
        }

        $kode = $okulasi->bibit?->kode_bibit ?? ('Bibit #' . $okulasi->bibit_id);
        $isSuccess = $okulasi->status_okulasi === 'berhasil';

        NotificationService::sendToUser(
            userId: Auth::id(),
            judul: $isSuccess ? "Okulasi Berhasil ({$kode})" : "Okulasi Gagal ({$kode})",
            pesan: "Hasil okulasi {$okulasi->batang_bawah} + {$okulasi->batang_atas} pada bibit {$kode} berstatus {$okulasi->status_okulasi}.",
            type: $isSuccess ? 'success' : 'warning',
            url: route('portal.pembibitan.okulasi.index', [], false)
        );
    }

    public function destroy(HasilOkulasi $okulasi)
    {
        abort_if($okulasi->user_id !== Auth::id(), 403);
        $okulasi->delete();
        return back()->with('success', 'Data hasil okulasi berhasil dihapus.');
    }
}
