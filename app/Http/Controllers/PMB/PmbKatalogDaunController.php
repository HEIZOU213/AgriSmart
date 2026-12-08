<?php

namespace App\Http\Controllers\PMB;

use App\Models\KatalogDaun;
use App\Services\AuditTrailService;
use Database\Seeders\KatalogDaunSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PmbKatalogDaunController extends PmbBaseController
{
    public function index(Request $request)
    {
        if (KatalogDaun::count() === 0) {
            (new KatalogDaunSeeder())->run();
        }

        $query = KatalogDaun::query();
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama_varietas', 'like', "%{$s}%")
                  ->orWhere('kode_varietas', 'like', "%{$s}%")
                  ->orWhere('bentuk_daun', 'like', "%{$s}%")
                  ->orWhere('ciri_khas', 'like', "%{$s}%");
            });
        }

        $katalog = $query->orderBy('nama_varietas')->get();

        return view('pmb.pmb_katalog.index', [
            'menuItems' => $this->menuItems(),
            'katalog'   => $katalog,
            'search'    => $request->search,
        ]);
    }

    public function create()
    {
        return view('pmb.pmb_katalog.create', [
            'menuItems' => $this->menuItems(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_varietas' => 'required|string|max:100',
            'kode_varietas' => 'nullable|string|max:30',
            'bentuk_daun'   => 'required|string|max:120',
            'ujung_daun'    => 'required|string|max:120',
            'pangkal_daun'  => 'required|string|max:120',
            'tepi_daun'     => 'required|string|max:120',
            'warna_daun'    => 'required|string|max:120',
            'ukuran_daun'   => 'required|string|max:120',
            'ciri_khas'     => 'required|string',
            'gambar_daun'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('gambar_daun')) {
            $data['gambar_daun'] = $request->file('gambar_daun')->store('katalog-daun', 'public');
        }
        $data['user_id'] = Auth::id();

        $item = KatalogDaun::create($data);

        AuditTrailService::log(
            modul: 'katalog_daun',
            jenisAktivitas: 'INSERT',
            userId: Auth::id(),
            idRecord: $item->id,
            dataBaru: $data,
            keterangan: "Menambah referensi katalog daun {$item->nama_varietas}."
        );

        return redirect()->route('portal.pembibitan.katalog.index')
            ->with('success', 'Referensi katalog daun berhasil ditambahkan.');
    }

    public function edit(KatalogDaun $katalog)
    {
        abort_if($katalog->user_id !== null && $katalog->user_id !== Auth::id(), 403);
        return view('pmb.pmb_katalog.edit', [
            'menuItems' => $this->menuItems(),
            'katalog'   => $katalog,
        ]);
    }

    public function update(Request $request, KatalogDaun $katalog)
    {
        abort_if($katalog->user_id !== null && $katalog->user_id !== Auth::id(), 403);

        $data = $request->validate([
            'nama_varietas' => 'required|string|max:100',
            'kode_varietas' => 'nullable|string|max:30',
            'bentuk_daun'   => 'required|string|max:120',
            'ujung_daun'    => 'required|string|max:120',
            'pangkal_daun'  => 'required|string|max:120',
            'tepi_daun'     => 'required|string|max:120',
            'warna_daun'    => 'required|string|max:120',
            'ukuran_daun'   => 'required|string|max:120',
            'ciri_khas'     => 'required|string',
            'gambar_daun'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $oldData = $katalog->only(['nama_varietas', 'kode_varietas', 'bentuk_daun', 'ujung_daun', 'pangkal_daun', 'tepi_daun', 'warna_daun', 'ukuran_daun', 'ciri_khas']);

        if ($request->hasFile('gambar_daun')) {
            if ($katalog->gambar_daun) {
                Storage::disk('public')->delete($katalog->gambar_daun);
            }
            $data['gambar_daun'] = $request->file('gambar_daun')->store('katalog-daun', 'public');
        }

        $katalog->update($data);

        AuditTrailService::log(
            modul: 'katalog_daun',
            jenisAktivitas: 'UPDATE',
            userId: Auth::id(),
            idRecord: $katalog->id,
            dataLama: $oldData,
            dataBaru: $katalog->only(['nama_varietas', 'kode_varietas', 'bentuk_daun', 'ujung_daun', 'pangkal_daun', 'tepi_daun', 'warna_daun', 'ukuran_daun', 'ciri_khas']),
            keterangan: "Memperbarui referensi katalog daun {$katalog->nama_varietas}."
        );

        return redirect()->route('portal.pembibitan.katalog.index')
            ->with('success', 'Referensi katalog daun berhasil diperbarui.');
    }

    public function destroy(KatalogDaun $katalog)
    {
        abort_if($katalog->user_id !== Auth::id(), 403);
        if ($katalog->gambar_daun) {
            Storage::disk('public')->delete($katalog->gambar_daun);
        }
        $oldData = $katalog->toArray();
        $id = $katalog->id;
        $nama = $katalog->nama_varietas;
        $katalog->delete();

        AuditTrailService::log(
            modul: 'katalog_daun',
            jenisAktivitas: 'DELETE',
            userId: Auth::id(),
            idRecord: $id,
            dataLama: $oldData,
            keterangan: "Menghapus referensi katalog daun {$nama}."
        );

        return back()->with('success', 'Referensi katalog daun berhasil dihapus.');
    }
}
