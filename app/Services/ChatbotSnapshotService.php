<?php
namespace App\Services;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotModelVersi;
use App\Models\ChatbotSnapshotDemo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Snapshot pra-demo & pemulihan selektif (Tahap 4B).
 *
 * Identitas baris stabil: snapshot menyimpan id_dataset/id_intent/id_kb,
 * bukan hanya teks_hash, sehingga tambah/ubah teks/ubah label/hapus
 * pertanyaan, tambah/hapus intent, ubah KB, dan status validasi dapat
 * dipulihkan ke baris yang sama.
 *
 * Pencatatan per sesi demo: membuat snapshot memulai sesi demo; observer
 * mencatat setiap tambah/ubah/hapus dataset/intent/KB ke
 * chatbot_perubahan_demo beserta pelaku. Perubahan oleh pembuat snapshot
 * dianggap perubahan demo dan di-undo; perubahan sah pelaku lain
 * dipertahankan. Bila pelaku lain mengubah baris yang sama, baris itu
 * TIDAK ditimpa otomatis — dilaporkan sebagai konflik.
 *
 * Baris snapshot yang berubah tanpa catatan jurnal (mis. diubah lewat
 * query builder yang melewati observer) tetap dipulihkan berdasarkan
 * identitas, kecuali jurnal menunjukkan pelaku lain menyentuh baris itu.
 * Baris tambahan tanpa catatan demo dipertahankan (tidak dapat dibedakan
 * dari perubahan sah).
 */
class ChatbotSnapshotService
{
    /** Selama pemulihan, observer tidak mencatat/menghitung perubahan. */
    public static bool $sedangPulihkan = false;

    public const PESAN_IDENTITAS_TIDAK_LENGKAP =
        'Cadangan belum dapat dipulihkan karena informasi model tidak lengkap. '
        .'Silakan hubungi pengelola sistem.';

    /** Hash model hanya dipercaya bila SHA-256 valid (64 heksadesimal). */
    public static function hashModelValid(mixed $hash): bool
    {
        return is_string($hash) && preg_match('/\A[0-9a-fA-F]{64}\z/', $hash) === 1;
    }

    /**
     * Identitas model sama hanya bila kedua hash aktual valid dan sama.
     * Dua nilai kosong/null TIDAK pernah dianggap model yang sama
     * (fail-closed), dan fallback konfigurasi Dev2 tidak dipakai sebagai
     * pengganti metadata yang hilang.
     */
    public static function identitasModelSama(mixed $hashSnapshot, mixed $hashAktif): bool
    {
        return self::hashModelValid($hashSnapshot) && self::hashModelValid($hashAktif)
            && hash_equals(strtolower($hashSnapshot), strtolower($hashAktif));
    }

    public function buat(string $nama, ?int $pelaku): ChatbotSnapshotDemo
    {
        $status = ChatbotModelStatus::ambil();
        $versi = Schema::hasTable('chatbot_model_versi') ? ChatbotModelVersi::aktif() : null;
        $isi = [
            'versi_isi' => 2,
            'dataset' => ChatbotDataset::with('intent:id_intent,nama_intent')->orderBy('id_dataset')->get()
                ->map(fn ($r) => ['id_dataset' => $r->id_dataset, 'id_intent' => $r->id_intent,
                    'intent' => $r->intent?->nama_intent, 'teks' => $r->teks_pertanyaan,
                    'sumber_modul' => $r->sumber_modul, 'status_validasi' => $r->status_validasi,
                    'kelompok' => $r->kelompok ?? null,
                    'teks_hash' => $r->teks_hash])->all(),
            'intent' => ChatbotIntent::orderBy('id_intent')
                ->get(['id_intent', 'nama_intent', 'deskripsi'])->toArray(),
            'kb' => ChatbotKnowledgeBase::with('intent:id_intent,nama_intent')->orderBy('id_kb')->get()
                ->map(fn ($r) => ['id_kb' => $r->id_kb, 'id_intent' => $r->id_intent,
                    'intent' => $r->intent?->nama_intent, 'jawaban' => $r->jawaban,
                    'sumber_referensi' => $r->sumber_referensi])->all(),
            'konfig' => ['latih_hanya_valid' => $status->latihHanyaValid(),
                'toleransi_f1' => $status->toleransiF1()],
            'status' => ['perubahan' => (int) $status->perubahan,
                'sidik_terlatih' => $status->sidik_terlatih,
                'f1_aktif' => $status->f1_aktif !== null ? (float) $status->f1_aktif : null,
                'hash_model_aktif' => $status->hash_model_aktif ?? null,
                'sumber_model' => $status->sumber_model ?? null,
                'kelas_aktif' => $status->kelas_aktif_json ?? null],
            'model_versi' => $versi ? ['id' => $versi->id, 'hash_model' => $versi->hash_model,
                'sumber' => $versi->sumber, 'run_id' => $versi->run_id] : null,
        ];
        return DB::transaction(function () use ($nama, $pelaku, $status, $isi) {
            // Satu sesi demo aktif: snapshot sebelumnya yang belum dipulihkan
            // tidak lagi mencatat perubahan (tetap bisa dipulihkan via identitas).
            if (Schema::hasColumn('chatbot_snapshot_demo', 'sesi_status')) {
                ChatbotSnapshotDemo::where('sesi_status', 'aktif')
                    ->update(['sesi_status' => 'selesai']);
            }
            $data = ['nama' => $nama, 'dibuat_oleh' => $pelaku,
                'sidik_dataset' => app(ChatbotPelatihanService::class)->sidikData(),
                'hash_model_aktif' => $status->hash_model_aktif ?? null, 'isi_json' => $isi];
            if (Schema::hasColumn('chatbot_snapshot_demo', 'sesi_status')) {
                $data['sesi_status'] = 'aktif';
            }
            return ChatbotSnapshotDemo::create($data);
        });
    }

    /** Dipanggil observer: catat perubahan ke sesi demo yang sedang aktif. */
    public static function catatPerubahanDemo(string $tabel, int $barisId, string $aksi,
        ?array $sebelum, ?array $sesudah): void
    {
        if (self::$sedangPulihkan || ! Schema::hasTable('chatbot_perubahan_demo')
            || ! Schema::hasColumn('chatbot_snapshot_demo', 'sesi_status')) {
            return;
        }
        $snap = ChatbotSnapshotDemo::where('sesi_status', 'aktif')
            ->whereNull('dipulihkan_at')->latest('id')->first();
        if (! $snap) {
            return;
        }
        DB::table('chatbot_perubahan_demo')->insert([
            'snapshot_id' => $snap->id, 'tabel' => $tabel, 'baris_id' => $barisId,
            'aksi' => $aksi, 'pelaku' => auth()->id(),
            'sebelum_json' => $sebelum ? json_encode($sebelum) : null,
            'sesudah_json' => $sesudah ? json_encode($sesudah) : null,
            'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * @param bool $modelTerpulihkan true bila controller sudah memulihkan
     *        berkas model aktif di Tencent dan terverifikasi hash-nya.
     * @return array{dikembalikan:int,dipertahankan:int,dihapus_demo:int,
     *               konflik:string[],sidik_snapshot:?string,sidik_akhir:string,
     *               sidik_cocok:bool}
     */
    public function pulihkan(ChatbotSnapshotDemo $snap, bool $modelTerpulihkan = false): array
    {
        $isi = is_array($snap->isi_json) ? $snap->isi_json : [];
        // Fail-closed juga pada pemanggilan internal: identitas model
        // snapshot dan model aktif wajib hash SHA-256 valid. Kosong/null/
        // tidak valid ditolak sebelum dataset, metadata, atau sesi diubah.
        $hashSnapAwal = $isi['status']['hash_model_aktif'] ?? $snap->hash_model_aktif;
        if (! self::hashModelValid($hashSnapAwal)
            || ! self::hashModelValid(ChatbotModelStatus::ambil()->hash_model_aktif ?? null)) {
            throw new RuntimeException(self::PESAN_IDENTITAS_TIDAK_LENGKAP);
        }
        self::$sedangPulihkan = true;
        try {
            return DB::transaction(function () use ($snap, $isi, $modelTerpulihkan) {
                $jurnal = $this->analisisJurnal($snap);
                $konflik = [];
                $dikembalikan = 0;
                $dipertahankan = 0;
                $dihapusDemo = 0;
                $legacy = ! isset($isi['dataset'][0]['id_dataset'])
                    && ! empty($isi['dataset']);

                // 1) Hapus baris TAMBAHAN demo (dataset, KB, lalu intent).
                if (! $legacy) {
                    [$dihapusDemo, $dipertahankan, $konflik] = $this->hapusTambahanDemo(
                        $isi, $jurnal, $dihapusDemo, $dipertahankan, $konflik);
                }

                // 2) Pulihkan intent snapshot (tambah kembali/ubah nama/deskripsi).
                $petaIntent = []; // id_intent snapshot => id_intent sekarang
                foreach ($isi['intent'] ?? [] as $i) {
                    $idSnap = $i['id_intent'] ?? null;
                    $ada = $idSnap ? ChatbotIntent::find($idSnap)
                        : ChatbotIntent::where('nama_intent', $i['nama_intent'])->first();
                    if (! $ada) {
                        if ($idSnap && $this->disentuhLain($jurnal, 'intent', $idSnap)) {
                            $konflik[] = "Intent {$i['nama_intent']} dihapus/diubah pelaku lain; tidak dibuat ulang otomatis.";
                            $dipertahankan++;
                            continue;
                        }
                        $bentrok = ChatbotIntent::where('nama_intent', $i['nama_intent'])->first();
                        if ($bentrok) {
                            $konflik[] = "Nama intent {$i['nama_intent']} kini dipakai intent lain (id {$bentrok->id_intent}); tidak ditimpa.";
                            if ($idSnap) $petaIntent[$idSnap] = $bentrok->id_intent;
                            continue;
                        }
                        $baru = new ChatbotIntent(['nama_intent' => $i['nama_intent'],
                            'deskripsi' => $i['deskripsi'] ?? null]);
                        if ($idSnap) $baru->forceFill(['id_intent' => $idSnap]);
                        $baru->save();
                        $ada = $baru;
                        $dikembalikan++;
                    } elseif ($ada->nama_intent !== $i['nama_intent']
                        || ($ada->deskripsi ?? null) !== ($i['deskripsi'] ?? null)) {
                        if ($this->disentuhLain($jurnal, 'intent', $ada->id_intent)) {
                            $konflik[] = "Intent {$i['nama_intent']} diubah pelaku lain; perubahan sah dipertahankan.";
                            $dipertahankan++;
                        } elseif (ChatbotIntent::where('nama_intent', $i['nama_intent'])
                            ->where('id_intent', '!=', $ada->id_intent)->exists()) {
                            $konflik[] = "Nama intent {$i['nama_intent']} kini dipakai intent lain; tidak ditimpa.";
                        } else {
                            $ada->update(['nama_intent' => $i['nama_intent'],
                                'deskripsi' => $i['deskripsi'] ?? null]);
                            $dikembalikan++;
                        }
                    }
                    if ($idSnap) $petaIntent[$idSnap] = $ada->id_intent;
                }
                $intentByNama = ChatbotIntent::pluck('id_intent', 'nama_intent');

                // 3) Pulihkan dataset snapshot per identitas baris.
                foreach ($isi['dataset'] ?? [] as $d) {
                    $idIntent = ($d['id_intent'] ?? null) !== null
                        ? ($petaIntent[$d['id_intent']] ?? null)
                        : ($intentByNama[$d['intent']] ?? null);
                    if ($idIntent === null) {
                        $konflik[] = "Pertanyaan \"{$d['teks']}\" tidak dipulihkan: intent {$d['intent']} tidak tersedia.";
                        continue;
                    }
                    $ada = isset($d['id_dataset']) ? ChatbotDataset::find($d['id_dataset'])
                        : ChatbotDataset::where('teks_hash', $d['teks_hash'])->first();
                    if (! $ada) {
                        if (isset($d['id_dataset'])
                            && $this->disentuhLain($jurnal, 'dataset', $d['id_dataset'])) {
                            $konflik[] = "Pertanyaan \"{$d['teks']}\" dihapus pelaku lain; tidak dibuat ulang otomatis.";
                            $dipertahankan++;
                            continue;
                        }
                        if (ChatbotDataset::where('teks_hash', $d['teks_hash'])->exists()) {
                            $konflik[] = "Pertanyaan \"{$d['teks']}\" kini ada sebagai baris lain; tidak diduplikasi/ditimpa.";
                            continue;
                        }
                        $baru = new ChatbotDataset(['id_intent' => $idIntent,
                            'teks_pertanyaan' => $d['teks'], 'teks_hash' => $d['teks_hash'],
                            'sumber_modul' => $d['sumber_modul'] ?? null,
                            'status_validasi' => $d['status_validasi'] ?? 'belum',
                            'kelompok' => $d['kelompok'] ?? null]);
                        if (isset($d['id_dataset'])) {
                            $baru->forceFill(['id_dataset' => $d['id_dataset']]);
                        }
                        $baru->save();
                        $dikembalikan++;
                    } elseif ((int) $ada->id_intent !== (int) $idIntent
                        || $ada->teks_pertanyaan !== $d['teks']
                        || $ada->teks_hash !== $d['teks_hash']
                        || ($ada->sumber_modul ?? null) !== ($d['sumber_modul'] ?? null)
                        || $ada->status_validasi !== ($d['status_validasi'] ?? 'belum')
                        || ($ada->kelompok ?? null) !== ($d['kelompok'] ?? null)) {
                        if ($this->disentuhLain($jurnal, 'dataset', $ada->id_dataset)) {
                            $konflik[] = "Pertanyaan \"{$d['teks']}\" diubah pelaku lain; perubahan sah dipertahankan, tidak ditimpa.";
                            $dipertahankan++;
                            continue;
                        }
                        if (ChatbotDataset::where('teks_hash', $d['teks_hash'])
                            ->where('id_dataset', '!=', $ada->id_dataset)->exists()) {
                            $konflik[] = "Teks snapshot \"{$d['teks']}\" kini dipakai baris lain; tidak ditimpa.";
                            continue;
                        }
                        $ada->update(['id_intent' => $idIntent,
                            'teks_pertanyaan' => $d['teks'], 'teks_hash' => $d['teks_hash'],
                            'sumber_modul' => $d['sumber_modul'] ?? null,
                            'status_validasi' => $d['status_validasi'] ?? 'belum',
                            'kelompok' => $d['kelompok'] ?? null]);
                        $dikembalikan++;
                    }
                }
                if ($legacy) {
                    $hashSnap = collect($isi['dataset'] ?? [])->pluck('teks_hash')->flip();
                    foreach (ChatbotDataset::all() as $r) {
                        if (! $hashSnap->has($r->teks_hash)) $dipertahankan++;
                    }
                }

                // 4) Pulihkan KB snapshot per identitas baris.
                foreach ($isi['kb'] ?? [] as $kb) {
                    $idIntent = ($kb['id_intent'] ?? null) !== null
                        ? ($petaIntent[$kb['id_intent']] ?? null)
                        : ($intentByNama[$kb['intent']] ?? null);
                    if ($idIntent === null) {
                        $konflik[] = "KB intent {$kb['intent']} tidak dipulihkan: intent tidak tersedia.";
                        continue;
                    }
                    $ada = isset($kb['id_kb']) ? ChatbotKnowledgeBase::find($kb['id_kb'])
                        : ChatbotKnowledgeBase::where('id_intent', $idIntent)->first();
                    if (! $ada) {
                        $slot = ChatbotKnowledgeBase::where('id_intent', $idIntent)->first();
                        if ($slot) {
                            $konflik[] = "KB intent {$kb['intent']} kini diisi baris lain; tidak ditimpa.";
                            $dipertahankan++;
                            continue;
                        }
                        if (isset($kb['id_kb'])
                            && $this->disentuhLain($jurnal, 'kb', $kb['id_kb'])) {
                            $konflik[] = "KB intent {$kb['intent']} dihapus pelaku lain; tidak dibuat ulang otomatis.";
                            $dipertahankan++;
                            continue;
                        }
                        $baru = new ChatbotKnowledgeBase(['id_intent' => $idIntent,
                            'jawaban' => $kb['jawaban'],
                            'sumber_referensi' => $kb['sumber_referensi']]);
                        if (isset($kb['id_kb'])) $baru->forceFill(['id_kb' => $kb['id_kb']]);
                        $baru->save();
                        $dikembalikan++;
                    } elseif ((int) $ada->id_intent !== (int) $idIntent
                        || $ada->jawaban !== $kb['jawaban']
                        || $ada->sumber_referensi !== $kb['sumber_referensi']) {
                        if ($this->disentuhLain($jurnal, 'kb', $ada->id_kb)) {
                            $konflik[] = "KB intent {$kb['intent']} diubah pelaku lain; perubahan sah dipertahankan.";
                            $dipertahankan++;
                            continue;
                        }
                        $ada->update(['id_intent' => $idIntent, 'jawaban' => $kb['jawaban'],
                            'sumber_referensi' => $kb['sumber_referensi']]);
                        $dikembalikan++;
                    }
                }

                // 5) Konfigurasi latih efektif dipulihkan lewat override di
                // chatbot_model_status (nilai .env tidak disentuh).
                $konfigSnap = $isi['konfig'] ?? null;
                $ubahKonfig = [];
                if ($konfigSnap
                    && Schema::hasColumn('chatbot_model_status', 'konfig_toleransi_f1')) {
                    $ubahKonfig = [
                        'konfig_latih_hanya_valid' => (bool) $konfigSnap['latih_hanya_valid'],
                        'konfig_toleransi_f1' => (float) $konfigSnap['toleransi_f1']];
                } elseif ($konfigSnap) {
                    $konflik[] = 'Konfigurasi latih snapshot tidak dapat dipulihkan: '
                        .'kolom override belum termigrasi.';
                }

                // 6) Status perubahan + model aktif.
                $statusSnap = $isi['status'] ?? [];
                $status = ChatbotModelStatus::ambil();
                $hashSnap = $statusSnap['hash_model_aktif'] ?? $snap->hash_model_aktif;
                $modelSama = self::identitasModelSama($hashSnap, $status->hash_model_aktif ?? null);
                $ubahStatus = ['perubahan' => (int) ($statusSnap['perubahan'] ?? 0)
                    + $jurnal['sah_dataset_intent']] + $ubahKonfig;
                if ($modelSama || $modelTerpulihkan) {
                    $ubahStatus += ['sidik_terlatih' => $statusSnap['sidik_terlatih'] ?? null,
                        'f1_aktif' => $statusSnap['f1_aktif'] ?? null,
                        'hash_model_aktif' => $hashSnap,
                        'sumber_model' => $statusSnap['sumber_model'] ?? null];
                    if (Schema::hasColumn('chatbot_model_status', 'kelas_aktif_json')) {
                        $ubahStatus['kelas_aktif_json'] = $statusSnap['kelas_aktif'] ?? null;
                    }
                    if (Schema::hasTable('chatbot_model_versi')) {
                        ChatbotModelVersi::where('aktif', true)->update(['aktif' => false]);
                        $versiId = $isi['model_versi']['id'] ?? null;
                        if ($versiId) {
                            ChatbotModelVersi::where('id', $versiId)->update(['aktif' => true]);
                        }
                    }
                } else {
                    $konflik[] = 'Model aktif berubah sejak snapshot dan belum dipulihkan di Tencent; '
                        .'status model aktif di panel tidak dikembalikan agar tidak berbeda dari server.';
                }
                $status->update($ubahStatus);

                // 7) Verifikasi sidik v1 sesudah pulih.
                $sidikAkhir = app(ChatbotPelatihanService::class)->sidikData();
                $sidikCocok = $snap->sidik_dataset !== null
                    && hash_equals($snap->sidik_dataset, $sidikAkhir);
                if (! $sidikCocok && $konflik === [] && $dipertahankan === 0) {
                    throw new RuntimeException('Sidik dataset sesudah pemulihan snapshot tidak sama '
                        .'dengan sidik snapshot ('.$sidikAkhir.' vs '.$snap->sidik_dataset
                        .'); pemulihan dibatalkan.');
                }

                $data = ['dipulihkan_at' => now()];
                if (Schema::hasColumn('chatbot_snapshot_demo', 'sesi_status')) {
                    $data['sesi_status'] = 'selesai';
                }
                $snap->update($data);

                return ['dikembalikan' => $dikembalikan, 'dipertahankan' => $dipertahankan,
                    'dihapus_demo' => $dihapusDemo, 'konflik' => $konflik,
                    'sidik_snapshot' => $snap->sidik_dataset, 'sidik_akhir' => $sidikAkhir,
                    'sidik_cocok' => $sidikCocok];
            });
        } finally {
            self::$sedangPulihkan = false;
        }
    }

    /**
     * Jurnal sesi: baris yang ditambah demo, baris yang disentuh pelaku
     * lain, dan jumlah perubahan sah dataset/intent (untuk status perubahan).
     */
    private function analisisJurnal(ChatbotSnapshotDemo $snap): array
    {
        $hasil = ['tambah_demo' => [], 'sentuh_lain' => [], 'sah_dataset_intent' => 0,
            'intent_disentuh_lain' => []];
        if (! Schema::hasTable('chatbot_perubahan_demo')) {
            return $hasil;
        }
        foreach (DB::table('chatbot_perubahan_demo')->where('snapshot_id', $snap->id)
            ->orderBy('id')->get() as $e) {
            $demo = $e->pelaku === null
                || ($snap->dibuat_oleh !== null && (int) $e->pelaku === (int) $snap->dibuat_oleh);
            $kunci = $e->tabel.':'.$e->baris_id;
            if ($demo) {
                if ($e->aksi === 'tambah') $hasil['tambah_demo'][$kunci] = true;
            } else {
                $hasil['sentuh_lain'][$kunci] = true;
                if (in_array($e->tabel, ['dataset', 'intent'], true)) {
                    $hasil['sah_dataset_intent']++;
                }
                $sesudah = $e->sesudah_json ? json_decode($e->sesudah_json, true) : null;
                $sebelum = $e->sebelum_json ? json_decode($e->sebelum_json, true) : null;
                foreach ([$sesudah, $sebelum] as $isiBaris) {
                    if (isset($isiBaris['id_intent'])) {
                        $hasil['intent_disentuh_lain'][(int) $isiBaris['id_intent']] = true;
                    }
                }
                if ($e->tabel === 'intent') {
                    $hasil['intent_disentuh_lain'][(int) $e->baris_id] = true;
                }
            }
        }
        return $hasil;
    }

    private function disentuhLain(array $jurnal, string $tabel, int $id): bool
    {
        return isset($jurnal['sentuh_lain'][$tabel.':'.$id]);
    }

    /** Hapus dataset/KB/intent tambahan demo; pertahankan tambahan sah. */
    private function hapusTambahanDemo(array $isi, array $jurnal, int $dihapus,
        int $dipertahankan, array $konflik): array
    {
        $idDatasetSnap = collect($isi['dataset'] ?? [])->pluck('id_dataset')->flip();
        foreach (ChatbotDataset::all() as $r) {
            if ($idDatasetSnap->has($r->id_dataset)) continue;
            if (isset($jurnal['tambah_demo']['dataset:'.$r->id_dataset])
                && ! $this->disentuhLain($jurnal, 'dataset', $r->id_dataset)) {
                $r->delete();
                $dihapus++;
            } elseif (isset($jurnal['tambah_demo']['dataset:'.$r->id_dataset])) {
                $konflik[] = "Pertanyaan tambahan demo \"{$r->teks_pertanyaan}\" juga diubah pelaku lain; dipertahankan.";
                $dipertahankan++;
            } else {
                $dipertahankan++;
            }
        }
        $idKbSnap = collect($isi['kb'] ?? [])->pluck('id_kb')->flip();
        foreach (ChatbotKnowledgeBase::all() as $r) {
            if ($idKbSnap->has($r->id_kb)) continue;
            if (isset($jurnal['tambah_demo']['kb:'.$r->id_kb])
                && ! $this->disentuhLain($jurnal, 'kb', $r->id_kb)) {
                $r->delete();
                $dihapus++;
            } elseif (isset($jurnal['tambah_demo']['kb:'.$r->id_kb])) {
                $konflik[] = 'KB tambahan demo juga diubah pelaku lain; dipertahankan.';
                $dipertahankan++;
            } else {
                $dipertahankan++;
            }
        }
        $idIntentSnap = collect($isi['intent'] ?? [])->pluck('id_intent')->flip();
        foreach (ChatbotIntent::all() as $r) {
            if ($idIntentSnap->has($r->id_intent)) continue;
            $demoTambah = isset($jurnal['tambah_demo']['intent:'.$r->id_intent]);
            $disentuhLain = $this->disentuhLain($jurnal, 'intent', $r->id_intent)
                || isset($jurnal['intent_disentuh_lain'][$r->id_intent]);
            if ($demoTambah && ! $disentuhLain) {
                $r->delete(); // cascade dataset/KB demo di bawahnya
                $dihapus++;
            } elseif ($demoTambah) {
                $konflik[] = "Intent tambahan demo {$r->nama_intent} juga disentuh pelaku lain; dipertahankan.";
                $dipertahankan++;
            } else {
                $dipertahankan++;
            }
        }
        return [$dihapus, $dipertahankan, $konflik];
    }
}
