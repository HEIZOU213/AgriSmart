<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">Latih Model Chatbot</h2></x-slot>
    <div class="py-6 space-y-6">
        @if (session('success'))<div class="p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        @if ($berjalan)
            <div class="p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl">
                <p class="font-semibold">{{ $berjalan->status === 'antre' ? 'Menunggu giliran di antrean…' : 'Model sedang dilatih…' }}</p>
                <p class="text-sm mt-1">Biasanya selesai dalam hitungan detik sampai beberapa menit, tergantung jumlah data. Halaman ini diperbarui otomatis.</p>
                @if ($berjalan->status === 'antre' && $berjalan->created_at->diffInSeconds(now()) > 60)
                    <p class="text-sm mt-1 text-amber-800">Belum diproses lebih dari 1 menit. Pastikan worker antrean berjalan: <code>php artisan queue:work database --queue=chatbot --timeout=1000</code></p>
                @endif
            </div>
        @elseif ($status->perubahan > 0)
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl">
                <p class="font-semibold">{{ $status->perubahan }} perubahan data belum dilatih ke model.</p>
                <p class="text-sm mt-1">Pertanyaan atau intent yang ditambah/diubah baru dikenali chatbot setelah model dilatih. Tekan tombol di bawah.</p>
            </div>
        @else
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-xl">
                <p class="font-semibold">Model sudah sesuai dengan data terbaru.</p>
                <p class="text-sm mt-1">Perubahan pada knowledge base tidak memerlukan pelatihan; langsung dipakai chatbot (±1 menit).</p>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-600 space-y-1">
                <p class="font-semibold text-slate-900">Model yang sedang dipakai</p>
                @if ($aktif)
                    <p>Dilatih {{ $aktif->selesai_at?->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                        · {{ $aktif->jumlah_latih }} pertanyaan latih + {{ $aktif->jumlah_ood }} contoh di luar domain
                        · F1 uji {{ number_format((float) $aktif->f1_baru, 4) }}</p>
                @else
                    <p>Model bawaan dari repositori (belum pernah dilatih dari panel ini).</p>
                @endif
                <p class="text-xs text-slate-500">Pelatihan memakai seluruh pertanyaan di dataset{{ config('chatbot.latih_hanya_valid') ? ' berstatus tervalidasi' : '' }}. Data validasi dan uji tetap, supaya hasil antar pelatihan dapat dibandingkan.</p>
            </div>
            <form method="POST" action="{{ route('admin.latih-model.store') }}"
                  data-confirm="Latih model sekarang? Model lama tetap dipakai sampai model baru lolos pemeriksaan mutu.">
                @csrf
                <button type="submit" @disabled($berjalan)
                        class="px-5 py-2.5 rounded-xl font-semibold text-sm text-white {{ $berjalan ? 'bg-slate-400 cursor-not-allowed' : ($status->perubahan > 0 ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700') }}">
                    {{ $berjalan ? 'Sedang diproses…' : 'Latih Model Sekarang' }}
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <p class="px-4 pt-4 font-semibold text-slate-900">Riwayat pelatihan</p>
            <table class="w-full text-sm mt-2">
                <thead class="bg-slate-50 text-slate-500 text-left"><tr>
                    <th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">F1 uji (baru / lama)</th><th class="px-4 py-3">Keterangan</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($riwayat as $r)
                    @php
                        $warna = ['selesai' => 'bg-green-50 text-green-700', 'ditolak' => 'bg-amber-50 text-amber-700', 'gagal' => 'bg-red-50 text-red-700'][$r->status] ?? 'bg-blue-50 text-blue-700';
                    @endphp
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full {{ $warna }}">{{ $r->status }}{{ $r->aktif ? ' · aktif' : '' }}</span></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->jumlah_latih ?? '–' }} + {{ $r->jumlah_ood ?? '–' }}{{ $r->jumlah_dilewati ? ' (−'.$r->jumlah_dilewati.' sama dgn data uji)' : '' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->f1_baru !== null ? number_format((float) $r->f1_baru, 4) : '–' }} / {{ $r->f1_lama !== null ? number_format((float) $r->f1_lama, 4) : '–' }}</td>
                        <td class="px-4 py-3 text-slate-600 max-w-md">{{ $r->pesan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada pelatihan dari panel ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($berjalan)
        <script nonce="{{ $cspNonce ?? '' }}">setTimeout(function () { location.reload(); }, 4000);</script>
    @endif
</x-admin-layout>
