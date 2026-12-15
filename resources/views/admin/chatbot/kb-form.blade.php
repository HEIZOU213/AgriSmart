<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">Knowledge Base: <span class="font-mono">{{ $intent->nama_intent }}</span></h2></x-slot>
    <div class="py-6 max-w-3xl space-y-4">
        @if ($intent->mapping)
            <div class="p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-sm">
                Intent ini dijawab dari data sistem ({{ $intent->mapping->endpoint }}). Isi knowledge base dipakai sebagai teks cadangan bila data belum tersedia.
            </div>
        @endif
        <form method="POST" action="{{ route('admin.chatbot.kb.update', $intent->id_intent) }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-sm font-semibold mb-1" for="jawaban">Jawaban</label>
                <textarea id="jawaban" name="jawaban" rows="16" required minlength="5" maxlength="12000" class="w-full rounded-lg border-slate-300">{{ old('jawaban', $kb->jawaban ?? '') }}</textarea>
                <p class="text-xs text-slate-500 mt-1">Opsional, agar jawaban sesuai pertanyaan: tulis <code>[umum]</code> lalu teks umum, kemudian bagian khusus diawali baris <code>[kata: jarak tanam, jarak antar]</code>. Bagian yang kata kuncinya muncul pada pertanyaan pengguna akan ditampilkan; tanpa penanda, seluruh teks ditampilkan.</p>
                <p class="text-xs text-slate-500 mt-1">Agar mudah dibaca di chatbot, tulis dengan kalimat pendek dan santai. Format yang didukung: <code>- poin</code>, <code>1. langkah</code>, <code>## Subjudul</code>, dan <code>**tebal**</code>.</p>
                @error('jawaban')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1" for="sumber_referensi">Sumber referensi / validator</label>
                <input id="sumber_referensi" name="sumber_referensi" required maxlength="100" value="{{ old('sumber_referensi', $kb->sumber_referensi ?? '') }}" class="w-full rounded-lg border-slate-300">
                @error('sumber_referensi')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button class="px-4 py-2 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700">Simpan</button>
                <a href="{{ route('admin.chatbot.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold">Batal</a>
            </div>
        </form>
        @if ($kb)
            <form method="POST" action="{{ route('admin.chatbot.kb.destroy', $intent->id_intent) }}" data-confirm="Hapus knowledge base intent ini?">
                @csrf @method('DELETE')<button class="text-sm text-red-600 underline">Hapus knowledge base ini</button></form>
        @endif
    </div>
</x-admin-layout>
