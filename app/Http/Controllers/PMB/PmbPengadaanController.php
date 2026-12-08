<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\PengadaanBibit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PmbPengadaanController extends PmbBaseController
{
    public function index()
    {
        $pengadaan = PengadaanBibit::where('user_id', Auth::id())->latest()->paginate(15);
        return view('pmb.pmb_pengadaan.index', ['menuItems' => $this->menuItems(), 'pengadaan' => $pengadaan]);
    }

    public function create()
    {
        return view('pmb.pmb_pengadaan.create', [
            'menuItems'    => $this->menuItems(),
            'varietasList' => $this->getStandardVarietas(),
            'supplierList' => $this->getStandardSuppliers(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_supplier' => 'required|string|max:150',
            'nama_varietas' => 'required|string|max:100',
            'jumlah'        => 'required|integer|min:1',
            'harga_satuan'  => 'required|numeric|min:0',
            'tanggal'       => 'required|date',
            'catatan'       => 'nullable|string',
        ]);
        $data['user_id'] = Auth::id();
        PengadaanBibit::create($data);

        $existingBibit = Bibit::where('user_id', Auth::id())->where('nama_varietas', $data['nama_varietas'])->first();
        if ($existingBibit) {
            $existingBibit->increment('jumlah', $data['jumlah']);
        } else {
            $count = Bibit::where('user_id', Auth::id())->count() + 1;
            Bibit::create([
                'user_id'       => Auth::id(),
                'kode_bibit'    => 'BIB-' . str_pad($count, 4, '0', STR_PAD_LEFT),
                'nama_varietas' => $data['nama_varietas'],
                'asal_benih'    => 'Pengadaan: ' . $data['nama_supplier'],
                'tanggal_semai' => $data['tanggal'],
                'jumlah'        => $data['jumlah'],
                'kondisi'       => 'sehat',
                'status'        => 'aktif',
            ]);
        }

        return redirect()->route('portal.pembibitan.pengadaan.index')
            ->with('success', 'Pengadaan bibit berhasil dicatat.');
    }

    public function edit(PengadaanBibit $pengadaan)
    {
        abort_if($pengadaan->user_id !== Auth::id(), 403);
        return view('pmb.pmb_pengadaan.edit', [
            'menuItems'    => $this->menuItems(),
            'pengadaan'    => $pengadaan,
            'varietasList' => $this->getStandardVarietas(),
            'supplierList' => $this->getStandardSuppliers(),
        ]);
    }

    public function update(Request $request, PengadaanBibit $pengadaan)
    {
        abort_if($pengadaan->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'nama_supplier' => 'required|string|max:150',
            'nama_varietas' => 'required|string|max:100',
            'jumlah'        => 'required|integer|min:1',
            'harga_satuan'  => 'required|numeric|min:0',
            'tanggal'       => 'required|date',
            'catatan'       => 'nullable|string',
        ]);
        $pengadaan->update($data);

        return redirect()->route('portal.pembibitan.pengadaan.index')
            ->with('success', 'Data pengadaan bibit berhasil diperbarui.');
    }

    public function destroy(PengadaanBibit $pengadaan)
    {
        abort_if($pengadaan->user_id !== Auth::id(), 403);
        $pengadaan->delete();
        return back()->with('success', 'Data pengadaan berhasil dihapus.');
    }
}
