<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\Lahan;
use App\Models\PohonDurian;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PmbBibitController extends PmbBaseController
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $query = Bibit::where('user_id', $userId)->with('latestMonitoring');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->whereNotIn('status', ['ditanam'])->where('jumlah', '>', 0);
        }

        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama_varietas', 'like', "%{$s}%")
                  ->orWhere('kode_bibit', 'like', "%{$s}%");
            });
        }

        $bibit = $query->latest()->paginate(15)->withQueryString();

        $bibitSummary = [
            'total'         => Bibit::where('user_id', $userId)->count(),
            'aktif'         => Bibit::where('user_id', $userId)->where('status', 'aktif')->count(),
            'hasil_okulasi' => HasilOkulasi::where('user_id', $userId)->where('status_okulasi', 'berhasil')->distinct('bibit_id')->count('bibit_id'),
            'siap_tanam'    => Bibit::where('user_id', $userId)->where('status', 'siap_tanam')->count(),
            'nonaktif'      => Bibit::where('user_id', $userId)->whereIn('status', ['mati', 'ditanam'])->count(),
        ];

        return view('pmb.pmb_bibit.index', [
            'menuItems'      => $this->menuItems(),
            'bibit'          => $bibit,
            'bibitSummary'   => $bibitSummary,
            'currentStatus'  => $request->status,
            'currentKondisi' => $request->kondisi,
            'search'         => $request->search,
        ]);
    }

    public function create()
    {
        return view('pmb.pmb_bibit.create', [
            'menuItems'     => $this->menuItems(),
            'varietasList'  => $this->getStandardVarietas(),
            'asalBenihList' => $this->getStandardAsalBenih(),
        ]);
    }

    public function store(Request $request)
    {
        $this->resolveCustomDropdownInputs($request);

        $data = $request->validate([
            'kode_bibit'    => ['required', 'string', 'max:50', Rule::unique('bibit', 'kode_bibit')],
            'nama_varietas' => ['required', 'string', 'max:100', Rule::notIn(['__custom__'])],
            'asal_benih'    => ['nullable', 'string', 'max:200', Rule::notIn(['__custom__'])],
            'jumlah'        => 'nullable|integer|min:1',
            'status'        => 'required|in:aktif,perawatan,siap_tanam,mati',
            'kondisi'       => 'required|in:sehat,kurang_sehat,kritis',
            'tanggal_semai' => 'nullable|date',
            'catatan'       => 'nullable|string',
            'foto_bibit'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'kode_bibit.unique'      => 'Kode bibit sudah digunakan. Gunakan kode tag bibit yang unik.',
            'nama_varietas.not_in'   => 'Silakan ketik nama varietas kustom Anda.',
        ]);

        if ($request->hasFile('foto_bibit')) {
            $data['foto_bibit'] = $request->file('foto_bibit')->store('bibit', 'public');
        }

        $data['jumlah'] = $data['jumlah'] ?? 1;
        $data['user_id'] = Auth::id();
        $bibit = Bibit::create($data);

        if ($bibit->status === 'siap_tanam') {
            NotificationService::sendToUser(
                userId: Auth::id(),
                judul: "Bibit Siap Tanam ({$bibit->kode_bibit})",
                pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) berstatus Siap Tanam dan siap dipindahkan ke lahan.",
                type: 'success',
                url: route('portal.pembibitan.bibit.index', ['status' => 'siap_tanam'], false)
            );
        }

        return redirect()->route('portal.pembibitan.bibit.index')
            ->with('success', 'Data bibit berhasil ditambahkan.');
    }

    public function edit(Bibit $bibit)
    {
        abort_if($bibit->user_id !== Auth::id(), 403);
        return view('pmb.pmb_bibit.edit', [
            'menuItems'     => $this->menuItems(),
            'bibit'         => $bibit,
            'varietasList'  => $this->getStandardVarietas(),
            'asalBenihList' => $this->getStandardAsalBenih(),
        ]);
    }

    public function update(Request $request, Bibit $bibit)
    {
        abort_if($bibit->user_id !== Auth::id(), 403);
        $this->resolveCustomDropdownInputs($request);

        $data = $request->validate([
            'kode_bibit'    => ['required', 'string', 'max:50', Rule::unique('bibit', 'kode_bibit')->ignore($bibit->id)],
            'nama_varietas' => ['required', 'string', 'max:100', Rule::notIn(['__custom__'])],
            'asal_benih'    => ['nullable', 'string', 'max:200', Rule::notIn(['__custom__'])],
            'jumlah'        => 'nullable|integer|min:1',
            'status'        => 'required|in:aktif,perawatan,siap_tanam,mati',
            'kondisi'       => 'required|in:sehat,kurang_sehat,kritis',
            'tanggal_semai' => 'nullable|date',
            'catatan'       => 'nullable|string',
            'foto_bibit'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'kode_bibit.unique'      => 'Kode bibit sudah digunakan oleh bibit lain.',
            'nama_varietas.not_in'   => 'Silakan ketik nama varietas kustom Anda.',
        ]);

        if ($request->hasFile('foto_bibit')) {
            if ($bibit->foto_bibit) {
                Storage::disk('public')->delete($bibit->foto_bibit);
            }
            $data['foto_bibit'] = $request->file('foto_bibit')->store('bibit', 'public');
        }

        $oldStatus = $bibit->status;
        $data['jumlah'] = $data['jumlah'] ?? $bibit->jumlah ?? 1;
        $bibit->update($data);

        if ($oldStatus !== 'siap_tanam' && $bibit->status === 'siap_tanam') {
            NotificationService::sendToUser(
                userId: Auth::id(),
                judul: "Bibit Siap Tanam ({$bibit->kode_bibit})",
                pesan: "Bibit {$bibit->kode_bibit} ({$bibit->nama_varietas}) kini berstatus Siap Tanam.",
                type: 'success',
                url: route('portal.pembibitan.bibit.index', ['status' => 'siap_tanam'], false)
            );
        }

        return redirect()->route('portal.pembibitan.bibit.index')
            ->with('success', 'Data bibit berhasil diperbarui.');
    }

    public function destroy(Bibit $bibit)
    {
        abort_if($bibit->user_id !== Auth::id(), 403);
        if ($bibit->foto_bibit) {
            Storage::disk('public')->delete($bibit->foto_bibit);
        }
        $bibit->delete();
        return back()->with('success', 'Data bibit dihapus.');
    }

    private function resolveCustomDropdownInputs(Request $request): void
    {
        if ($request->input('nama_varietas') === '__custom__') {
            $custom = trim((string) $request->input('nama_varietas_custom'));
            $request->merge(['nama_varietas' => $custom !== '' ? $custom : '__custom__']);
        }
        if ($request->input('asal_benih') === '__custom__') {
            $custom = trim((string) $request->input('asal_benih_custom'));
            $request->merge(['asal_benih' => $custom !== '' ? $custom : null]);
        }
    }

    public function tanamCreate(Bibit $bibit)
    {
        abort_if($bibit->user_id !== Auth::id(), 403);
        if ($bibit->status !== 'siap_tanam') {
            return redirect()->route('portal.pembibitan.bibit.index')
                ->withErrors(['Tanam' => 'Bibit belum berstatus Siap Tanam!']);
        }
        $lahanList = Lahan::where('user_id', Auth::id())->get();
        $menuItems = $this->menuItems();
        $pageTitle = 'Tanam Bibit ke Lahan';
        return view('pmb.pmb_bibit.tanam', compact('bibit', 'lahanList', 'menuItems', 'pageTitle'));
    }

    public function tanamStore(Request $request, Bibit $bibit)
    {
        abort_if($bibit->user_id !== Auth::id(), 403);

        $request->validate([
            'jumlah'   => 'required|integer|min:1|max:' . $bibit->jumlah,
            'lahan_id' => [
                'required',
                'integer',
                Rule::exists('lahan', 'id')->where(fn ($query) => $query->where('user_id', Auth::id())),
            ],
            'tanggal_tanam' => 'required|date',
            'lokasi'        => 'nullable|string|max:200',
            'catatan'       => 'nullable|string',
        ]);

        $bibit->decrement('jumlah', $request->jumlah);
        $bibit->refresh();
        if ($bibit->jumlah <= 0) {
            $bibit->update(['status' => 'ditanam']);
        }

        $lahan = Lahan::where('id', $request->lahan_id)->where('user_id', Auth::id())->firstOrFail();

        for ($i = 0; $i < $request->jumlah; $i++) {
            $count = PohonDurian::where('user_id', Auth::id())->count() + 1;
            PohonDurian::create([
                'user_id'       => Auth::id(),
                'kode_pohon'    => 'PD-' . str_pad($count, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $bibit->nama_varietas), 0, 3)),
                'nama_varietas' => $bibit->nama_varietas,
                'lahan_id'      => $lahan->id,
                'bibit_id'      => $bibit->id,
                'lokasi'        => $request->lokasi ?: ($lahan->nama_lahan . ($lahan->lokasi ? ' - ' . $lahan->lokasi : '')),
                'fase'          => 'bibit',
                'kondisi'       => $bibit->kondisi === 'kritis' ? 'bermasalah' : ($bibit->kondisi === 'kurang_sehat' ? 'perawatan' : 'sehat'),
                'tanggal_tanam' => $request->tanggal_tanam,
                'catatan'       => $request->catatan ?: ('Hasil tanam dari bibit: ' . $bibit->kode_bibit),
            ]);
        }

        $lahan->increment('jumlah_pohon', $request->jumlah);

        return redirect()->route('portal.pertumbuhan.pohon.index')
            ->with('success', $request->jumlah . ' bibit berhasil ditanam dan beralih menjadi pohon di Portal Pertumbuhan!');
    }
}
