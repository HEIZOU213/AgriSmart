<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\HasilOkulasi;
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
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'tanggal_okulasi' => 'required|date',
            'batang_bawah'    => 'required|string|max:150',
            'batang_atas'     => 'required|string|max:150',
            'status_okulasi'  => 'required|in:proses,berhasil,gagal',
            'keterangan'      => 'nullable|string',
        ]);

        $data['user_id'] = Auth::id();
        HasilOkulasi::create($data);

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
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'tanggal_okulasi' => 'required|date',
            'batang_bawah'    => 'required|string|max:150',
            'batang_atas'     => 'required|string|max:150',
            'status_okulasi'  => 'required|in:proses,berhasil,gagal',
            'keterangan'      => 'nullable|string',
        ]);

        $okulasi->update($data);

        return redirect()->route('portal.pembibitan.okulasi.index')
            ->with('success', 'Data hasil okulasi berhasil diperbarui.');
    }

    public function destroy(HasilOkulasi $okulasi)
    {
        abort_if($okulasi->user_id !== Auth::id(), 403);
        $okulasi->delete();
        return back()->with('success', 'Data hasil okulasi berhasil dihapus.');
    }
}
