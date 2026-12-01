<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">{{ $intent ? 'Ubah Intent' : 'Intent Baru' }}</h2></x-slot>
    <div class="py-6 max-w-xl">
        <form method="POST" action="{{ $intent ? route('admin.chatbot.intent.update', $intent->id_intent) : route('admin.chatbot.intent.store') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            @csrf @if ($intent) @method('PUT') @endif
            <div>
                <label class="block text-sm font-semibold mb-1" for="nama_intent">Nama intent</label>
                @if ($intent)
                    <input id="nama_intent" value="{{ $intent->nama_intent }}" disabled class="w-full rounded-lg border-slate-300 bg-slate-100 font-mono">
                    <p class="text-xs text-slate-500 mt-1">Nama tidak dapat diubah karena dirujuk oleh model dan layanan chatbot.</p>
                @else
                    <input id="nama_intent" name="nama_intent" value="{{ old('nama_intent') }}" required maxlength="50" pattern="[a-z][a-z_]{1,49}" class="w-full rounded-lg border-slate-300 font-mono" placeholder="contoh: info_cuaca">
                    @error('nama_intent')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                @endif
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1" for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="500" class="w-full rounded-lg border-slate-300">{{ old('deskripsi', $intent->deskripsi ?? '') }}</textarea>
                @error('deskripsi')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button class="px-4 py-2 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700">Simpan</button>
                <a href="{{ route('admin.chatbot.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
