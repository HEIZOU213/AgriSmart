<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Panel admin chatbot (Bab 3.3.5/3.3.6): kelola intent, dataset pertanyaan, dan knowledge base.
 * Pemetaan intent -> endpoint hanya ditampilkan (read-only): perubahan memerlukan perubahan kode pemformat jawaban.
 * Seluruh input divalidasi di server; keluaran lewat Blade {{ }} (escape otomatis); ekspor CSV menetralkan formula.
 */
class ChatbotController extends Controller
{
    /** Intent bawaan: dipakai langsung oleh layanan chatbot, tidak boleh dihapus/diganti namanya. */
    public const BAWAAN = ['stok_bibit', 'status_pertumbuhan', 'jadwal', 'operasional', 'harga_produk', 'stok_produk',
        'identifikasi_gejala', 'panduan_umum_penyakit', 'cara_memilih_bibit', 'panduan_perawatan', 'out_of_domain'];

    private const PER_HALAMAN = 25;

    // ---------------------------------------------------------------- ringkasan
    public function index()
    {
        $intents = ChatbotIntent::withCount('dataset')->with(['knowledgeBase', 'mapping'])->orderBy('nama_intent')->get();
        $stat = [
            'dataset' => ChatbotDataset::count(),
            'tervalidasi' => ChatbotDataset::where('status_validasi', 'tervalidasi')->count(),
            'intent' => $intents->count(),
        ];

        return view('admin.chatbot.index', ['intents' => $intents, 'stat' => $stat, 'bawaan' => self::BAWAAN]);
    }

    // ---------------------------------------------------------------- intent
    public function intentCreate()
    {
        return view('admin.chatbot.intent-form', ['intent' => null]);
    }

    public function intentStore(Request $request)
    {
        $d = $request->validate([
            'nama_intent' => ['required', 'string', 'regex:/^[a-z][a-z_]{1,49}$/', 'unique:chatbot_intent,nama_intent'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], ['nama_intent.regex' => 'Nama intent hanya huruf kecil dan garis bawah (2-50 karakter), diawali huruf.']);
        ChatbotIntent::create(['nama_intent' => $d['nama_intent'], 'deskripsi' => $d['deskripsi'] ?? null]);

        return redirect()->route('admin.chatbot.index')->with('success', 'Intent ditambahkan. Intent baru dikenali model setelah dilatih lewat menu Latih Model.');
    }

    public function intentEdit(int $id)
    {
        return view('admin.chatbot.intent-form', ['intent' => ChatbotIntent::findOrFail($id)]);
    }

    public function intentUpdate(Request $request, int $id)
    {
        $intent = ChatbotIntent::findOrFail($id);
        // nama_intent tidak dapat diubah: layanan dan model merujuk nama ini.
        $d = $request->validate(['deskripsi' => ['nullable', 'string', 'max:500']]);
        $intent->update(['deskripsi' => $d['deskripsi'] ?? null]);

        return redirect()->route('admin.chatbot.index')->with('success', 'Deskripsi intent diperbarui.');
    }

    public function intentDestroy(int $id)
    {
        $intent = ChatbotIntent::withCount('dataset')->with(['knowledgeBase', 'mapping'])->findOrFail($id);
        if (in_array($intent->nama_intent, self::BAWAAN, true)) {
            return back()->withErrors(['intent' => 'Intent bawaan tidak dapat dihapus.']);
        }
        if ($intent->dataset_count > 0 || $intent->knowledgeBase || $intent->mapping) {
            return back()->withErrors(['intent' => 'Intent masih memiliki dataset/knowledge base/pemetaan. Hapus isinya terlebih dahulu.']);
        }
        $intent->delete();

        return redirect()->route('admin.chatbot.index')->with('success', 'Intent dihapus.');
    }

    // ---------------------------------------------------------------- dataset
    public function datasetIndex(Request $request)
    {
        $f = $request->validate([
            'intent' => ['nullable', 'integer', 'exists:chatbot_intent,id_intent'],
            'status' => ['nullable', Rule::in(ChatbotDataset::STATUS)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $q = ChatbotDataset::with('intent:id_intent,nama_intent')->orderByDesc('id_dataset');
        if (!empty($f['intent'])) $q->where('id_intent', $f['intent']);
        if (!empty($f['status'])) $q->where('status_validasi', $f['status']);
        if (!empty($f['q'])) $q->where('teks_pertanyaan', 'like', '%' . addcslashes($f['q'], '%_\\') . '%');

        return view('admin.chatbot.dataset', [
            'rows' => $q->paginate(self::PER_HALAMAN)->withQueryString(),
            'intents' => ChatbotIntent::orderBy('nama_intent')->get(['id_intent', 'nama_intent']),
            'f' => $f,
        ]);
    }

    public function datasetCreate()
    {
        return view('admin.chatbot.dataset-form', ['row' => null, 'intents' => $this->daftarIntent()]);
    }

    public function datasetStore(Request $request)
    {
        $d = $this->validasiDataset($request);
        ChatbotDataset::create($d);

        return redirect()->route('admin.chatbot.dataset.index')->with('success', 'Pertanyaan ditambahkan.');
    }

    public function datasetEdit(int $id)
    {
        return view('admin.chatbot.dataset-form', ['row' => ChatbotDataset::findOrFail($id), 'intents' => $this->daftarIntent()]);
    }

    public function datasetUpdate(Request $request, int $id)
    {
        $row = ChatbotDataset::findOrFail($id);
        $row->update($this->validasiDataset($request, $row));

        return redirect()->route('admin.chatbot.dataset.index')->with('success', 'Pertanyaan diperbarui.');
    }

    public function datasetDestroy(int $id)
    {
        ChatbotDataset::findOrFail($id)->delete();

        return back()->with('success', 'Pertanyaan dihapus.');
    }

    // ---------------------------------------------------------------- knowledge base
    public function kbEdit(int $idIntent)
    {
        $intent = ChatbotIntent::with(['knowledgeBase', 'mapping'])->findOrFail($idIntent);
        if ($intent->nama_intent === 'out_of_domain') abort(404);

        return view('admin.chatbot.kb-form', ['intent' => $intent, 'kb' => $intent->knowledgeBase]);
    }

    public function kbUpdate(Request $request, int $idIntent)
    {
        $intent = ChatbotIntent::findOrFail($idIntent);
        if ($intent->nama_intent === 'out_of_domain') abort(404);
        $d = $request->validate([
            'jawaban' => ['required', 'string', 'min:5', 'max:12000'],
            'sumber_referensi' => ['required', 'string', 'max:100'],
        ]);
        ChatbotKnowledgeBase::updateOrCreate(['id_intent' => $intent->id_intent],
            ['jawaban' => str_replace("\r\n", "\n", $d['jawaban']), 'sumber_referensi' => $d['sumber_referensi']]);

        return redirect()->route('admin.chatbot.index')->with('success', 'Knowledge base disimpan (berlaku di chatbot dalam ±1 menit).');
    }

    public function kbDestroy(int $idIntent)
    {
        // Hapus per instance model (bukan query massal) agar observer
        // deleted mencatat jurnal sesi demo snapshot beserta pelaku;
        // penghapusan sah admin lain tidak boleh hilang dari jurnal lalu
        // dibuat ulang diam-diam saat snapshot dipulihkan (temuan v7).
        ChatbotKnowledgeBase::where('id_intent', $idIntent)->get()
            ->each(fn (ChatbotKnowledgeBase $kb) => $kb->delete());

        return back()->with('success', 'Knowledge base dihapus; chatbot memakai teks cadangan.');
    }

    // ---------------------------------------------------------------- ekspor untuk pelatihan offline
    public function export(Request $request, string $jenis)
    {
        abort_unless(in_array($jenis, ['latih', 'ood'], true), 404);
        $hanyaValid = $request->boolean('hanya_valid');
        $q = ChatbotDataset::with('intent:id_intent,nama_intent')->orderBy('id_dataset')
            ->whereHas('intent', fn ($i) => $jenis === 'ood' ? $i->where('nama_intent', 'out_of_domain') : $i->where('nama_intent', '!=', 'out_of_domain'));
        if ($hanyaValid) $q->where('status_validasi', 'tervalidasi');

        $nama = $jenis === 'ood' ? 'ood_latih.csv' : 'dataset_latih.csv';

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['teks_pertanyaan', 'intent', 'sumber_modul', 'status_validasi', 'kelompok']);
            foreach ($q->cursor() as $r) {
                fputcsv($out, [self::netralkan($r->teks_pertanyaan), $r->intent->nama_intent, $r->sumber_modul, $r->status_validasi, $r->kelompok ?? '']);
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    // ---------------------------------------------------------------- util
    private function daftarIntent()
    {
        return ChatbotIntent::orderBy('nama_intent')->get(['id_intent', 'nama_intent']);
    }

    private function validasiDataset(Request $request, ?ChatbotDataset $ada = null): array
    {
        $d = $request->validate([
            'id_intent' => ['required', 'integer', 'exists:chatbot_intent,id_intent'],
            // tidak boleh diawali = + - @ (injeksi formula saat CSV dibuka di spreadsheet) dan tanpa karakter kontrol
            'teks_pertanyaan' => ['required', 'string', 'min:3', 'max:300', 'not_regex:/^[=+\-@\t\r\n]/', 'regex:/^[^\x00-\x08\x0B\x0C\x0E-\x1F]+$/u'],
            'sumber_modul' => ['required', Rule::in(ChatbotDataset::SUMBER_MODUL)],
            'status_validasi' => ['required', Rule::in(ChatbotDataset::STATUS)],
            // Kelompok variasi untuk CV berkelompok; kosong = turunan hash teks saat ekspor.
            // Variasi pertanyaan lama: isi kelompok yang sama (mis. K023) agar tidak bocor antar fold.
            'kelompok' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
        ], [
            'teks_pertanyaan.not_regex' => 'Teks tidak boleh diawali karakter = + - atau @.',
            'teks_pertanyaan.regex' => 'Teks mengandung karakter kontrol yang tidak diizinkan.',
        ]);
        $d['teks_pertanyaan'] = trim(preg_replace('/\s+/u', ' ', $d['teks_pertanyaan']));
        $d['teks_hash'] = ChatbotDataset::hashTeks($d['teks_pertanyaan']);
        if ($d['teks_hash'] === ChatbotDataset::hashTeks('')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['teks_pertanyaan' => 'Teks harus memuat huruf atau angka.']);
        }
        $duplikat = ChatbotDataset::where('teks_hash', $d['teks_hash'])
            ->when($ada, fn ($q) => $q->where('id_dataset', '!=', $ada->id_dataset))->exists();
        if ($duplikat) {
            throw \Illuminate\Validation\ValidationException::withMessages(['teks_pertanyaan' => 'Pertanyaan yang sama sudah ada di dataset.']);
        }

        return $d;
    }

    /** Cegah injeksi formula bila CSV dibuka di Excel/Sheets. */
    private static function netralkan(string $s): string
    {
        return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
    }
}
