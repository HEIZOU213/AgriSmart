<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">Chatbot Asisten Virtual</h2></x-slot>
    <div class="py-6 space-y-6">
        @if (session('success'))<div class="p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5"><p class="text-sm text-slate-500">Intent</p><p class="text-3xl font-bold">{{ $stat['intent'] }}</p></div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5"><p class="text-sm text-slate-500">Pertanyaan dalam dataset</p><p class="text-3xl font-bold">{{ $stat['dataset'] }}</p></div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5"><p class="text-sm text-slate-500">Sudah divalidasi</p><p class="text-3xl font-bold">{{ $stat['tervalidasi'] }}</p></div>
        </div>

        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm">
            @if (config('chatbot.panel_latih'))
                Perubahan <strong>dataset/intent</strong> baru memengaruhi model setelah dilatih ulang: buka menu <a class="underline font-semibold" href="{{ route('admin.latih-model.index') }}">Latih Model</a> lalu tekan tombol latih.
            @else
                Perubahan <strong>dataset/intent</strong> baru memengaruhi model setelah dilatih ulang secara offline: ekspor kedua berkas CSV di bawah, latih dengan <code>chatbot/ml/train.py</code>, lalu unggah berkas model ke server.
            @endif
            Perubahan <strong>knowledge base</strong> langsung dipakai chatbot (±1 menit). Dataset awal adalah draf; validasi tim diperlukan sebelum dipakai untuk pengujian.
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.chatbot.dataset.index') }}" class="px-4 py-2 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700">Kelola Dataset Pertanyaan</a>
            <a href="{{ route('admin.chatbot.intent.create') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 font-semibold text-sm hover:bg-slate-50">+ Intent Baru</a>
            <a href="{{ route('admin.chatbot.export', 'latih') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 font-semibold text-sm hover:bg-slate-50">Ekspor dataset_latih.csv</a>
            <a href="{{ route('admin.chatbot.export', ['jenis' => 'latih', 'hanya_valid' => 1]) }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 font-semibold text-sm hover:bg-slate-50">Ekspor (hanya tervalidasi)</a>
            <a href="{{ route('admin.chatbot.export', 'ood') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 font-semibold text-sm hover:bg-slate-50">Ekspor ood_latih.csv</a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-left"><tr>
                    <th class="px-4 py-3">Intent</th><th class="px-4 py-3">Deskripsi</th><th class="px-4 py-3">Pertanyaan</th>
                    <th class="px-4 py-3">Sumber jawaban</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($intents as $i)
                    <tr>
                        <td class="px-4 py-3 font-mono">{{ $i->nama_intent }}</td>
                        <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $i->deskripsi }}</td>
                        <td class="px-4 py-3"><a class="text-green-700 underline" href="{{ route('admin.chatbot.dataset.index', ['intent' => $i->id_intent]) }}">{{ $i->dataset_count }}</a></td>
                        <td class="px-4 py-3">
                            @if ($i->mapping)
                                <span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full">API: {{ $i->mapping->endpoint }}</span>
                            @endif
                            @if ($i->knowledgeBase)
                                <span class="text-xs bg-green-50 text-green-700 px-2 py-0.5 rounded-full">Knowledge base</span>
                            @endif
                            @if ($i->nama_intent === 'out_of_domain')<span class="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">Fallback</span>@endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($i->nama_intent !== 'out_of_domain')
                                <a class="text-green-700 underline mr-3" href="{{ route('admin.chatbot.kb.edit', $i->id_intent) }}">Knowledge base</a>
                            @endif
                            <a class="text-slate-600 underline mr-3" href="{{ route('admin.chatbot.intent.edit', $i->id_intent) }}">Ubah</a>
                            @unless (in_array($i->nama_intent, $bawaan, true))
                                <form method="POST" action="{{ route('admin.chatbot.intent.destroy', $i->id_intent) }}" class="inline" data-confirm="Hapus intent ini?">
                                    @csrf @method('DELETE')<button class="text-red-600 underline">Hapus</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500">Pemetaan intent → endpoint hanya ditampilkan (baca saja): mengubahnya memerlukan perubahan kode pemformat jawaban.</p>
    </div>
</x-admin-layout>
