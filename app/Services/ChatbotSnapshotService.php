<?php
namespace App\Services;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotSnapshotDemo;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/**
 * Snapshot pra-demo & pemulihan selektif: hanya baris yang berubah sejak
 * snapshot yang dikembalikan; baris baru sah pengguna lain yang tidak ada
 * di snapshot DAN tidak diubah demo dipertahankan (deteksi via teks_hash).
 */
class ChatbotSnapshotService
{
    public function buat(string $nama, ?int $pelaku): ChatbotSnapshotDemo
    {
        $status = ChatbotModelStatus::ambil();
        $isi = [
            'dataset' => ChatbotDataset::with('intent:id_intent,nama_intent')->orderBy('id_dataset')->get()
                ->map(fn ($r) => ['intent' => $r->intent->nama_intent, 'teks' => $r->teks_pertanyaan,
                    'sumber_modul' => $r->sumber_modul, 'status_validasi' => $r->status_validasi,
                    'teks_hash' => $r->teks_hash])->all(),
            'intent' => ChatbotIntent::orderBy('id_intent')->get(['nama_intent', 'deskripsi'])->toArray(),
            'kb' => ChatbotKnowledgeBase::with('intent:id_intent,nama_intent')->get()
                ->map(fn ($r) => ['intent' => $r->intent->nama_intent, 'jawaban' => $r->jawaban,
                    'sumber_referensi' => $r->sumber_referensi])->all(),
            'konfig' => ['latih_hanya_valid' => (bool) config('chatbot.latih_hanya_valid'),
                'toleransi_f1' => (float) config('chatbot.latih_toleransi_f1')],
            'status' => ['perubahan' => $status->perubahan, 'sidik_terlatih' => $status->sidik_terlatih,
                'hash_model_aktif' => $status->hash_model_aktif ?? null],
        ];
        return ChatbotSnapshotDemo::create(['nama' => $nama, 'dibuat_oleh' => $pelaku,
            'sidik_dataset' => app(ChatbotPelatihanService::class)->sidikData(),
            'hash_model_aktif' => $status->hash_model_aktif ?? null, 'isi_json' => $isi]);
    }

    /** @return array{dikembalikan:int,dipertahankan:int} */
    public function pulihkan(ChatbotSnapshotDemo $snap): array
    {
        $isi = $snap->isi_json;
        return DB::transaction(function () use ($snap, $isi) {
            foreach ($isi['intent'] as $i) {
                ChatbotIntent::firstOrCreate(['nama_intent' => $i['nama_intent']],
                    ['deskripsi' => $i['deskripsi'] ?? null]);
            }
            $intentId = ChatbotIntent::pluck('id_intent', 'nama_intent');
            $hashSnap = collect($isi['dataset'])->pluck('teks_hash')->flip();
            $dipertahankan = 0;
            // Baris saat ini yang tidak ada di snapshot: pertahankan (perubahan sah
            // pengguna lain), kecuali ditandai demo lewat penghapusan eksplisit di UI.
            foreach (ChatbotDataset::all() as $r) {
                if (! $hashSnap->has($r->teks_hash)) $dipertahankan++;
            }
            $dikembalikan = 0;
            foreach ($isi['dataset'] as $d) {
                $ada = ChatbotDataset::where('teks_hash', $d['teks_hash'])->first();
                if (! $ada) {
                    ChatbotDataset::create(['id_intent' => $intentId[$d['intent']],
                        'teks_pertanyaan' => $d['teks'], 'teks_hash' => $d['teks_hash'],
                        'sumber_modul' => $d['sumber_modul'], 'status_validasi' => $d['status_validasi']]);
                    $dikembalikan++;
                } elseif ($ada->status_validasi !== $d['status_validasi']) {
                    $ada->update(['status_validasi' => $d['status_validasi']]); $dikembalikan++;
                }
            }
            foreach ($isi['kb'] as $kb) {
                ChatbotKnowledgeBase::updateOrCreate(['id_intent' => $intentId[$kb['intent']]],
                    ['jawaban' => $kb['jawaban'], 'sumber_referensi' => $kb['sumber_referensi']]);
            }
            $snap->update(['dipulihkan_at' => now()]);
            return ['dikembalikan' => $dikembalikan, 'dipertahankan' => $dipertahankan];
        });
    }
}
