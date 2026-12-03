<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">Dataset Pertanyaan Chatbot</h2></x-slot>
    <div class="py-6 space-y-4">
        @if (session('success'))<div class="p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl">{{ session('success') }}</div>@endif
        <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap gap-3 items-end">
            <div><label class="block text-xs font-semibold mb-1" for="intent">Intent</label>
                <select id="intent" name="intent" class="rounded-lg border-slate-300 text-sm"><option value="">Semua</option>
                    @foreach ($intents as $i)<option value="{{ $i->id_intent }}" @selected(($f['intent'] ?? null) == $i->id_intent)>{{ $i->nama_intent }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-semibold mb-1" for="status">Status</label>
                <select id="status" name="status" class="rounded-lg border-slate-300 text-sm"><option value="">Semua</option>
                    <option value="belum" @selected(($f['status'] ?? '') === 'belum')>Belum divalidasi</option>
                    <option value="tervalidasi" @selected(($f['status'] ?? '') === 'tervalidasi')>Tervalidasi</option></select></div>
            <div><label class="block text-xs font-semibold mb-1" for="q">Cari teks</label>
                <input id="q" name="q" value="{{ $f['q'] ?? '' }}" maxlength="100" class="rounded-lg border-slate-300 text-sm"></div>
            <button class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold">Terapkan</button>
            <a href="{{ route('admin.chatbot.dataset.create') }}" class="ml-auto px-4 py-2 rounded-xl bg-green-600 text-white text-sm font-semibold hover:bg-green-700">+ Tambah Pertanyaan</a>
        </form>
        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-left"><tr><th class="px-4 py-3">Pertanyaan</th><th class="px-4 py-3">Intent</th><th class="px-4 py-3">Modul</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr>
                        <td class="px-4 py-2">{{ $r->teks_pertanyaan }}</td>
                        <td class="px-4 py-2 font-mono text-xs">{{ $r->intent->nama_intent ?? '-' }}</td>
                        <td class="px-4 py-2 text-xs">{{ $r->sumber_modul }}</td>
                        <td class="px-4 py-2 text-xs">{{ $r->status_validasi }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <a class="text-green-700 underline mr-3" href="{{ route('admin.chatbot.dataset.edit', $r->id_dataset) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.chatbot.dataset.destroy', $r->id_dataset) }}" class="inline" onsubmit="return confirm('Hapus pertanyaan ini?')">
                                @csrf @method('DELETE')<button class="text-red-600 underline">Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
        <a href="{{ route('admin.chatbot.index') }}" class="text-sm text-slate-600 underline">← Kembali</a>
    </div>
</x-admin-layout>
