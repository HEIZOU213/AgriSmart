<?php

namespace App\Observers;

use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Services\ChatbotSnapshotService;
use Illuminate\Database\Eloquent\Model;

/**
 * Menandai bahwa data latih chatbot berubah (dataset pertanyaan atau intent;
 * knowledge base tidak perlu pelatihan) dan mencatat perubahan ke jurnal
 * sesi demo snapshot bila sesi demo sedang aktif (Tahap 4B).
 */
class ChatbotDataObserver
{
    public function created(Model $m): void
    {
        if (! $m instanceof ChatbotKnowledgeBase && ! ChatbotSnapshotService::$sedangPulihkan) {
            ChatbotModelStatus::catatPerubahan();
        }
        $this->catat($m, 'tambah', null, $this->ringkas($m));
    }

    public function updated(Model $m): void
    {
        if ($m->wasChanged()) {
            if (! $m instanceof ChatbotKnowledgeBase && ! ChatbotSnapshotService::$sedangPulihkan) {
                ChatbotModelStatus::catatPerubahan();
            }
            $this->catat($m, 'ubah', $this->ringkas($m, $m->getOriginal()),
                $this->ringkas($m));
        }
    }

    public function deleted(Model $m): void
    {
        if (! $m instanceof ChatbotKnowledgeBase && ! ChatbotSnapshotService::$sedangPulihkan) {
            ChatbotModelStatus::catatPerubahan();
        }
        $this->catat($m, 'hapus', $this->ringkas($m, $m->getOriginal()), null);
    }

    private function catat(Model $m, string $aksi, ?array $sebelum, ?array $sesudah): void
    {
        try {
            [$tabel, $id] = match (true) {
                $m instanceof ChatbotDataset => ['dataset', (int) $m->id_dataset],
                $m instanceof ChatbotIntent => ['intent', (int) $m->id_intent],
                $m instanceof ChatbotKnowledgeBase => ['kb', (int) $m->id_kb],
                default => [null, null],
            };
            if ($tabel !== null) {
                ChatbotSnapshotService::catatPerubahanDemo($tabel, $id, $aksi, $sebelum, $sesudah);
            }
        } catch (\Throwable $e) {
            report($e); // jurnal demo tidak boleh menggagalkan penyimpanan data admin
        }
    }

    /** Hanya kolom relevan snapshot; tanpa kredensial/data pribadi. */
    private function ringkas(Model $m, ?array $atribut = null): array
    {
        $kolom = match (true) {
            $m instanceof ChatbotDataset => ['id_dataset', 'id_intent', 'teks_pertanyaan',
                'teks_hash', 'sumber_modul', 'status_validasi'],
            $m instanceof ChatbotIntent => ['id_intent', 'nama_intent', 'deskripsi'],
            default => ['id_kb', 'id_intent', 'jawaban', 'sumber_referensi'],
        };
        $sumber = $atribut ?? $m->getAttributes();

        return array_intersect_key($sumber, array_flip($kolom));
    }
}
