<?php

namespace App\Console\Commands;

use App\Models\ChatbotDataset;
use App\Models\ChatbotPelatihan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class SinkronDatasetDev2 extends Command
{
    protected $signature = 'chatbot:sinkron-dev2 {--terapkan : Simpan setelah pemeriksaan dan pencadangan}';
    protected $description = 'Bandingkan dataset panel dengan Dev2 tanpa memanggil pelatihan atau inferensi';

    private const TABLE = 'chatbot_dataset_pertanyaan';
    private const MODEL = '7b48d622ad5869e8ed90e7cb9a353424ed6557194137346742daa01f9e9d468b';
    private const TARGET = '1cb52b8857db9159943cbfaf370e8436a13ba0e3d952719415da3eccaec64bbc';
    // Sidik seluruh baris yang tidak ada di Dev2, termasuk teks, label dan sumber.
    private const LEGACY = [
        '2e1643420c80d0d6103b18f749170020ee28c7004766a4314b1e1d9d3abc2b2f', // 32 baris b98f1db
        'b9a61059e353508cbd9042f46a05ff64a5d99dd900b0f7a349552ce64cbb8b7d', // 23 baris 3feaee2
    ];

    public function handle(): int
    {
        try {
            $target = $this->readTarget();
            $apply = (bool) $this->option('terapkan');
            $path = config('chatbot.model_dir').'/chatbot_model.joblib';
            $matched = is_file($path) && hash_file('sha256', $path) === self::MODEL;
            $this->info('Database: '.DB::connection()->getDatabaseName());
            if (!$matched) {
                $this->warn('Berkas model lokal berbeda atau tidak tersedia. Model Flask aktif belum terverifikasi. Jangan latih ulang.');
            } else {
                $this->info('Berkas model lokal cocok dengan Dev2.');
            }

            DB::transaction(function () use ($target, $apply, $matched) {
                if ($apply && DB::table('chatbot_pelatihan')->whereIn('status', ChatbotPelatihan::STATUS_AKTIF)->lockForUpdate()->first()) {
                    throw new RuntimeException('Ada pelatihan aktif atau mengantre.');
                }
                $intents = DB::table('chatbot_intent')->when($apply, fn ($q) => $q->lockForUpdate())
                    ->pluck('id_intent', 'nama_intent')->all();
                if (count($intents) !== 11 || array_diff(array_column($target, 1), array_keys($intents))) {
                    throw new RuntimeException('Diperlukan 11 intent bawaan. Periksa daftar intent terlebih dahulu.');
                }
                $rows = DB::table(self::TABLE)->orderBy('id_dataset')->when($apply, fn ($q) => $q->lockForUpdate())->get();
                $current = $this->panel($rows, array_flip($intents));
                $extra = array_diff_key($current, $target);
                $missing = array_diff_key($target, $current);
                $this->info(sprintf('Panel %d | Tambah %d | Di luar Dev2 %d | Target 3663', count($current), count($missing), count($extra)));
                foreach (array_intersect_key($current, $target) as $key => $row) {
                    if ($row !== $target[$key]) {
                        throw new RuntimeException('Teks, intent atau modul berubah pada hash '.$key.'. Periksa suntingan admin.');
                    }
                }
                if ($extra && !in_array($this->digest($extra), self::LEGACY, true)) {
                    throw new RuntimeException('Ada data di luar Dev2 yang tidak dikenali. Perlu tinjauan admin.');
                }
                $obsolete = $rows->filter(fn ($r) => isset($extra[$r->teks_hash]));
                if ($obsolete->contains(fn ($r) => $r->status_validasi !== 'belum')) {
                    throw new RuntimeException('Baris lama sudah divalidasi. Tidak dihapus.');
                }
                if (!$extra && !$missing) {
                    $this->info('Panel sudah sesuai Dev2. Tidak ada perubahan.');
                    return;
                }
                if (!$apply) {
                    $this->info('Pratinjau saja. Periksa jumlah sebelum memakai --terapkan.');
                    return;
                }
                $dir = storage_path('app/private/sinkron-dev2');
                File::ensureDirectoryExists($dir, 0700);
                $file = $dir.'/'.date('Ymd-His').'-'.bin2hex(random_bytes(6)).'.json';
                $json = json_encode(['intents' => $intents, 'rows' => $rows,
                    'status' => DB::table('chatbot_model_status')->where('id', 1)->lockForUpdate()->first()],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                if (file_put_contents($file, $json, LOCK_EX) !== strlen($json) || file_get_contents($file) !== $json) {
                    throw new RuntimeException('Pencadangan gagal.');
                }
                $this->line('Cadangan: '.$file);
                if ($extra) {
                    DB::table(self::TABLE)->whereIn('id_dataset', $obsolete->pluck('id_dataset'))->delete();
                }
                $now = now();
                foreach (array_chunk($missing, 100, true) as $batch) {
                    $insert = [];
                    foreach ($batch as $hash => [$text, $label, $module]) {
                        $insert[] = ['teks_hash' => $hash, 'teks_pertanyaan' => $text,
                            'id_intent' => $intents[$label], 'sumber_modul' => $module,
                            'status_validasi' => 'belum', 'created_at' => $now, 'updated_at' => $now];
                    }
                    DB::table(self::TABLE)->insert($insert);
                }
                $after = $this->panel(DB::table(self::TABLE)->lockForUpdate()->get(), array_flip($intents));
                if ($this->digest($after) !== self::TARGET) {
                    throw new RuntimeException('Hasil berbeda dari Dev2. Transaksi dibatalkan.');
                }
                // Jangan menghapus penanda perubahan lama atau mengaku telah melatih model.
                if (!$matched) {
                    DB::table('chatbot_model_status')->insertOrIgnore(['id' => 1, 'perubahan' => 0]);
                    DB::table('chatbot_model_status')->where('id', 1)
                        ->increment('perubahan', count($extra) + count($missing), ['perubahan_terakhir_at' => $now]);
                }
            });
            if ($apply) {
                $this->info('Terverifikasi: 2.407 dalam domain + 1.256 luar domain. Model tidak diubah.');
            }
            return self::SUCCESS;
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    private function readTarget(): array
    {
        $target = [];
        foreach (['dataset_latih.csv' => 2407, 'ood_latih.csv' => 1256] as $file => $expected) {
            $path = config('chatbot.dataset_dir').'/'.$file;
            if (!is_readable($path)) {
                throw new RuntimeException('Tidak dapat membaca '.$path);
            }
            $csv = new \SplFileObject($path, 'r');
            $csv->setCsvControl(',', '"', '');
            $head = $csv->fgetcsv();
            $head[0] = ltrim((string) $head[0], "\xEF\xBB\xBF");
            $count = 0;
            while (($fields = $csv->fgetcsv()) !== false) {
                if ($fields === [null]) {
                    continue;
                }
                if (count($fields) !== count($head)) {
                    throw new RuntimeException('Format CSV tidak sesuai: '.$file);
                }
                $row = array_combine($head, $fields);
                $text = trim($row['teks_pertanyaan']);
                $key = ChatbotDataset::hashTeks($text);
                if ($text === '' || isset($target[$key]) || $row['status_validasi'] !== 'belum'
                    || ($row['intent'] === 'out_of_domain') !== ($file === 'ood_latih.csv')) {
                    throw new RuntimeException('Baris duplikat atau tidak sesuai Dev2: '.$file);
                }
                $target[$key] = [$text, $row['intent'], $row['sumber_modul']];
                ++$count;
            }
            if ($count !== $expected) {
                throw new RuntimeException("Periksa CHATBOT_DATASET_DIR. $file berisi $count baris, seharusnya $expected.");
            }
        }
        if ($this->digest($target) !== self::TARGET) {
            throw new RuntimeException('Isi CSV tidak cocok dengan Dev2.');
        }
        return $target;
    }

    private function panel($rows, array $names): array
    {
        $data = [];
        foreach ($rows as $row) {
            $key = $row->teks_hash;
            if (!isset($names[$row->id_intent]) || isset($data[$key]) || ChatbotDataset::hashTeks($row->teks_pertanyaan) !== $key) {
                throw new RuntimeException('Periksa integritas baris panel #'.$row->id_dataset);
            }
            $data[$key] = [$row->teks_pertanyaan, $names[$row->id_intent], $row->sumber_modul];
        }
        return $data;
    }

    private function digest(array $data): string
    {
        ksort($data, SORT_STRING);
        $buffer = '';
        foreach ($data as $key => $row) {
            $buffer .= $key."\t".implode("\t", $row)."\n";
        }
        return hash('sha256', $buffer);
    }
}
