<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">{{ $row ? 'Ubah Pertanyaan' : 'Tambah Pertanyaan' }}</h2></x-slot>
    <div class="py-6 max-w-2xl">
        <form method="POST" action="{{ $row ? route('admin.chatbot.dataset.update', $row->id_dataset) : route('admin.chatbot.dataset.store') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            @csrf @if ($row) @method('PUT') @endif
            <div>
                <label class="block text-sm font-semibold mb-1" for="teks_pertanyaan">Teks pertanyaan</label>
                <textarea id="teks_pertanyaan" name="teks_pertanyaan" rows="3" required minlength="3" maxlength="300" class="w-full rounded-lg border-slate-300">{{ old('teks_pertanyaan', $row->teks_pertanyaan ?? '') }}</textarea>
                @error('teks_pertanyaan')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                <div><label class="block text-sm font-semibold mb-1" for="id_intent">Intent</label>
                    <select id="id_intent" name="id_intent" required class="w-full rounded-lg border-slate-300">
                        @foreach ($intents as $i)<option value="{{ $i->id_intent }}" @selected(old('id_intent', $row->id_intent ?? null) == $i->id_intent)>{{ $i->nama_intent }}</option>@endforeach
                    </select>@error('id_intent')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-semibold mb-1" for="sumber_modul">Modul sumber</label>
                    <select id="sumber_modul" name="sumber_modul" required class="w-full rounded-lg border-slate-300">
                        @foreach (\App\Models\ChatbotDataset::SUMBER_MODUL as $m)<option value="{{ $m }}" @selected(old('sumber_modul', $row->sumber_modul ?? 'umum') === $m)>{{ $m }}</option>@endforeach
                    </select>@error('sumber_modul')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-semibold mb-1" for="status_validasi">Status</label>
                    <select id="status_validasi" name="status_validasi" required class="w-full rounded-lg border-slate-300">
                        @foreach (\App\Models\ChatbotDataset::STATUS as $st)<option value="{{ $st }}" @selected(old('status_validasi', $row->status_validasi ?? 'belum') === $st)>{{ $st }}</option>@endforeach
                    </select>@error('status_validasi')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror</div>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1" for="kelompok">Kelompok variasi (CV berkelompok)</label>
                <input id="kelompok" name="kelompok" maxlength="64" pattern="[A-Za-z0-9._-]+"
                       value="{{ old('kelompok', $row->kelompok ?? '') }}" placeholder="mis. K023 — kosongkan bila pertanyaan baru berdiri sendiri"
                       class="w-full rounded-lg border-slate-300">
                <p class="text-xs text-slate-500 mt-1">Variasi dari pertanyaan lama: isi kelompok yang sama agar tidak bocor antar fold. Kosong = kelompok turunan hash teks.</p>
                @error('kelompok')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button class="px-4 py-2 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700">Simpan</button>
                <a href="{{ route('admin.chatbot.dataset.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
