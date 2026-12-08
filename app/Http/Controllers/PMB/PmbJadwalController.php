<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\JadwalPerawatanBibit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PmbJadwalController extends PmbBaseController
{
    public function index()
    {
        $jadwal = JadwalPerawatanBibit::where('user_id', Auth::id())->with('bibit')->latest()->paginate(15);
        return view('pmb.pmb_jadwal.index', ['menuItems' => $this->menuItems(), 'jadwal' => $jadwal]);
    }

    public function create()
    {
        $bibitList = Bibit::where('user_id', Auth::id())->where('status', '!=', 'mati')->get();
        return view('pmb.pmb_jadwal.create', ['menuItems' => $this->menuItems(), 'bibitList' => $bibitList]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bibit_id' => [
                'required',
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'jenis_perawatan' => 'required|string|max:150',
            'tanggal_jadwal'  => 'required|date',
            'catatan'         => 'nullable|string',
        ]);
        $data['user_id'] = Auth::id();
        $data['status'] = 'pending';
        JadwalPerawatanBibit::create($data);

        return redirect()->route('portal.pembibitan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil ditambahkan.');
    }

    public function edit(JadwalPerawatanBibit $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $bibitList = Bibit::where('user_id', Auth::id())->where('status', '!=', 'mati')->get();
        return view('pmb.pmb_jadwal.edit', [
            'menuItems' => $this->menuItems(),
            'jadwal'    => $jadwal,
            'bibitList' => $bibitList,
        ]);
    }

    public function update(Request $request, JadwalPerawatanBibit $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'bibit_id' => [
                'required',
                Rule::exists('bibit', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'jenis_perawatan' => 'required|string|max:150',
            'tanggal_jadwal'  => 'required|date',
            'status'          => 'required|in:pending,selesai,batal',
            'catatan'         => 'nullable|string',
        ]);
        $jadwal->update($data);

        return redirect()->route('portal.pembibitan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil diperbarui.');
    }

    public function destroy(JadwalPerawatanBibit $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $jadwal->delete();
        return back()->with('success', 'Jadwal perawatan berhasil dihapus.');
    }

    public function selesai(JadwalPerawatanBibit $jadwal)
    {
        abort_if($jadwal->user_id !== Auth::id(), 403);
        $jadwal->update(['status' => 'selesai']);
        return back()->with('success', 'Jadwal ditandai selesai.');
    }
}
