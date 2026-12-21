<?php

namespace App\Services;

use App\Models\ChatbotDataset;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use App\Support\SidikDataset;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

/**
 * Melatih ulang model chatbot dari data di database (dipanggil job antrean, bukan dari request web).
 *
 * Alur: ekspor data latih dari DB -> `train.py` ke folder kerja -> gerbang mutu (F1 uji tidak boleh turun jauh)
 * -> cadangkan model lama -> ganti model aktif secara atomik -> pastikan layanan Flask memuatnya.
 * Data validasi dan uji TIDAK diambil dari database: tetap berkas tetap di chatbot/ml/data, sehingga F1 antar pelatihan sebanding.
 */
class ChatbotPelatihanService
{
    private const OOD = 'out_of_domain';

    private const BERKAS_MODEL = ['threshold.json', 'metadata.json', 'chatbot_model.joblib'];   // joblib terakhir: Flask memantau berkas ini

    /** Pelatihan yang tertahan lebih lama dari ini dianggap macet (worker mati) dan tidak lagi memblokir tombol. */
    public const MENIT_KEDALUWARSA = 30;

    public static function tandaiKedaluwarsa(): void
    {
        ChatbotPelatihan::whereIn('status', ChatbotPelatihan::STATUS_AKTIF)
            ->where('created_at', '<', now()->subMinutes(self::MENIT_KEDALUWARSA))
            ->update(['status' => 'gagal', 'selesai_at' => now(),
                'pesan' => 'Pelatihan tidak selesai (worker antrean tidak berjalan atau berhenti). Jalankan "php artisan queue:work database --queue=chatbot" lalu coba lagi.']);
    }

    private function latihHanyaValid(): bool
    {
        try {
            return ChatbotModelStatus::ambil()->latihHanyaValid();
        } catch (\Throwable) {
            return (bool) config('chatbot.latih_hanya_valid');
        }
    }

    /** Sidik dataset standar v1 atas baris efektif (sama dengan Python layanan latih). */
    public function sidikData(): string
    {
        return SidikDataset::hitung($this->barisEfektif()['baris']);
    }

    /** Dataset evaluasi resmi: hanya berkas ini yang menyisihkan data latih (bukan referensi). */
    public function berkasEvaluasi(): array
    {
        return config('chatbot.berkas_evaluasi', ['validasi_threshold.csv', 'uji_akhir.csv',
            'uji_akhir_v2.csv', 'uji_akhir_v3.csv', 'uji_akhir_v4.csv']);
    }

    /**
     * Baris efektif pelatihan: seluruh dataset panel (dinamis CRUD) dikurangi
     * yang persis sama dengan dataset evaluasi resmi. Dataset referensi TIDAK
     * menyisihkan (perbaikan audit 533). Status validasi manual dipertahankan.
     * @return array{baris:array,total:int,tersisih:int,tersisih_per_berkas:array,distribusi:array,masalah:?string}
     */
    public function barisEfektif(): array
    {
        $sumber = rtrim(config('chatbot.dataset_dir'), '/\\');
        $tetap = []; $perBerkas = [];
        foreach ($this->berkasEvaluasi() as $nama) {
            $f = $sumber.'/'.$nama; $perBerkas[$nama] = 0;
            if (! is_file($f)) continue;
            foreach ($this->bacaCsv($f) as $r) {
                $tetap[ChatbotDataset::hashTeks($r['teks_pertanyaan'] ?? '')] = $nama;
            }
        }
        $kelompokAsli = $this->kelompokPenelitian();
        $q = ChatbotDataset::with('intent:id_intent,nama_intent')->orderBy('id_dataset')
            ->when($this->latihHanyaValid(), fn ($q) => $q->where('status_validasi', 'tervalidasi'));
        $baris = []; $total = 0; $tersisih = 0;
        foreach ($q->cursor() as $r) {
            $total++;
            if (isset($tetap[$r->teks_hash])) { $tersisih++; $perBerkas[$tetap[$r->teks_hash]]++; continue; }
            $baris[] = [$r->intent->nama_intent, $r->teks_pertanyaan, $r->sumber_modul, $r->status_validasi,
                $this->kelompokBaris($r, $kelompokAsli)];
        }
        $distribusi = array_count_values(array_column($baris, 0)); ksort($distribusi);
        $inDomain = array_diff_key($distribusi, [self::OOD => 0]);
        $min = (int) config('chatbot.latih_min_per_intent');
        $kurang = array_keys(array_filter($inDomain, fn ($n) => $n < $min));
        $masalah = null;
        if (count($inDomain) < 2) $masalah = 'Data latih belum cukup: dibutuhkan minimal 2 intent yang punya pertanyaan.';
        elseif ($kurang) $masalah = "Intent berikut punya kurang dari {$min} pertanyaan: ".implode(', ', $kurang).'. Tambahkan pertanyaan lalu latih lagi.';
        elseif (empty($distribusi[self::OOD])) $masalah = 'Contoh pertanyaan di luar domain (intent out_of_domain) belum ada.';
        return ['baris' => $baris, 'total' => $total, 'tersisih' => $tersisih,
            'jumlah_kelompok' => count(array_unique(array_column(
                array_filter($baris, fn ($b) => $b[0] !== self::OOD), 4))),
            'tersisih_per_berkas' => $perBerkas, 'distribusi' => $distribusi, 'masalah' => $masalah];
    }

    /**
     * Peta kelompok asli penelitian: kunci "intent|teks_hash" -> kelompok
     * dari dataset_latih.csv (2.407 in-domain, 722 kelompok unik). Dataset
     * penelitian tidak diubah; peta ini hanya dibaca.
     */
    public function kelompokPenelitian(): array
    {
        $f = rtrim(config('chatbot.dataset_dir'), '/\\').'/dataset_latih.csv';
        $peta = [];
        if (! is_file($f)) return $peta;
        foreach ($this->bacaCsv($f) as $r) {
            $kel = trim((string) ($r['kelompok'] ?? ''));
            if ($kel !== '' && isset($r['teks_pertanyaan'], $r['intent'])) {
                $peta[$r['intent'].'|'.ChatbotDataset::hashTeks($r['teks_pertanyaan'])] = $kel;
            }
        }
        return $peta;
    }

    /**
     * Kelompok CV satu baris, dapat dijelaskan:
     * 1) kolom kelompok admin (variasi lama memakai kelompok yang sama);
     * 2) kelompok asli CSV penelitian untuk baris Dev2 yang cocok;
     * 3) pertanyaan baru berdiri sendiri: "baru-<16 hex hash teks ternormalisasi>"
     *    (teks yang sama sesudah normalisasi berbagi kelompok; bukan per-baris acak).
     */
    public function kelompokBaris(ChatbotDataset $r, ?array $kelompokAsli = null): string
    {
        if (! empty($r->kelompok)) return (string) $r->kelompok;
        $kelompokAsli ??= $this->kelompokPenelitian();
        $kunci = $r->intent->nama_intent.'|'.$r->teks_hash;
        if (isset($kelompokAsli[$kunci])) return $kelompokAsli[$kunci];
        return 'baru-'.substr($r->teks_hash, 0, 16);
    }

    /** Ringkasan pra-latih untuk panel: total, efektif, distribusi, sidik v1. */
    public function ringkasan(): array
    {
        $e = $this->barisEfektif();
        $ood = $e['distribusi'][self::OOD] ?? 0;
        return ['total' => $e['total'], 'efektif' => count($e['baris']),
            'in_domain' => count($e['baris']) - $ood, 'ood' => $ood,
            'tersisih' => $e['tersisih'], 'tersisih_per_berkas' => $e['tersisih_per_berkas'],
            'distribusi' => $e['distribusi'], 'masalah' => $e['masalah'],
            'jumlah_kelompok' => $e['jumlah_kelompok'] ?? 0,
            'sidik' => SidikDataset::hitung(array_map(fn ($b) => [$b[0], $b[1]], $e['baris']))];
    }

    /** Payload CSV untuk layanan latih Tencent (tanpa kredensial, tanpa data uji akhir). */
    public function payloadLatih(): array
    {
        $e = $this->barisEfektif();
        $latih = array_values(array_filter($e['baris'], fn ($b) => $b[0] !== self::OOD));
        $ood = array_values(array_filter($e['baris'], fn ($b) => $b[0] === self::OOD));
        $csv = function (array $rows): string {
            $out = "teks_pertanyaan,intent,sumber_modul,status_validasi,kelompok\n";
            foreach ($rows as $b) {
                $out .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"',
                    [$b[1], $b[0], $b[2] ?? '', $b[3] ?? 'belum', $b[4] ?? '']))."\n";
            }
            return $out;
        };
        $validasi = '';
        $vf = rtrim(config('chatbot.dataset_dir'), '/\\').'/validasi_threshold.csv';
        if (is_file($vf)) $validasi = file_get_contents($vf);
        return ['dataset_latih_csv' => $csv($latih), 'ood_latih_csv' => $csv($ood),
            'validasi_csv' => $validasi,
            'sidik_dataset' => SidikDataset::hitung(array_map(fn ($b) => [$b[0], $b[1]], $e['baris'])),
            'ringkasan' => $this->ringkasan()];
    }

    public function jalankan(ChatbotPelatihan $run): void
    {
        $run->update(['status' => 'berjalan', 'mulai_at' => now()]);
        $kerja = rtrim(config('chatbot.kerja_dir'), '/\\').DIRECTORY_SEPARATOR.$run->id;
        File::ensureDirectoryExists($kerja.'/data');
        File::ensureDirectoryExists($kerja.'/out');

        // 1. data
        $info = $this->siapkanData($kerja.'/data');
        $run->update(['jumlah_latih' => $info['latih'], 'jumlah_ood' => $info['ood'], 'jumlah_dilewati' => $info['dilewati'],
            'sidik_data' => $info['sidik']]);
        if ($info['masalah']) {
            $this->akhiri($run, 'ditolak', $info['masalah']);

            return;
        }

        // 2. pelatihan
        $hasil = Process::path(base_path('chatbot/ml'))->timeout((int) config('chatbot.latih_timeout'))
            ->env(['PYTHONIOENCODING' => 'utf-8', 'PYTHONUTF8' => '1'])
            ->run([config('chatbot.python'), 'train.py', '--data-dir', $kerja.'/data', '--out-dir', $kerja.'/out', '--no-plots']);
        $keluaran = trim($hasil->output()."\n".$hasil->errorOutput());
        $run->update(['log' => mb_substr($keluaran, -6000)]);
        if (! $hasil->successful()) {
            $baris = array_values(array_filter(array_map('trim', explode("\n", $keluaran))));
            $this->akhiri($run, 'gagal', 'Pelatihan gagal: '.($baris ? end($baris) : 'tidak ada keluaran dari train.py'));

            return;
        }

        // 3. gerbang mutu
        $f1Baru = self::f1Utama($kerja.'/out/results/uji_ringkasan.csv');
        if ($f1Baru === null || ! is_file($kerja.'/out/models/chatbot_model.joblib')) {
            $this->akhiri($run, 'gagal', 'Hasil pelatihan tidak lengkap (model atau ringkasan uji tidak ditemukan).');

            return;
        }
        $f1Lama = $this->f1Lama();
        $run->update(['f1_baru' => $f1Baru, 'f1_lama' => $f1Lama]);
        $toleransi = (float) config('chatbot.latih_toleransi_f1');
        if ($f1Lama !== null && $f1Baru + $toleransi < $f1Lama) {
            $this->akhiri($run, 'ditolak', sprintf('Model baru TIDAK diaktifkan: F1 uji turun dari %.4f menjadi %.4f (batas penurunan %.2f). '
                .'Periksa data yang baru ditambah/diubah, lalu latih lagi. Model lama tetap dipakai.', $f1Lama, $f1Baru, $toleransi));

            return;
        }

        // 4. aktifkan
        $this->aktifkan($kerja);
        $catatan = $this->pastikanDimuat($kerja.'/out/models/chatbot_model.joblib');

        $this->akhiri($run, 'selesai', sprintf('Model baru aktif (F1 uji %.4f%s). %s', $f1Baru, $f1Lama !== null ? sprintf(', sebelumnya %.4f', $f1Lama) : '', $catatan), aktif: true);
        $status = ChatbotModelStatus::ambil();
        $status->update([
            'perubahan' => max(0, $status->perubahan - $run->perubahan_saat_mulai),
            'sidik_terlatih' => $info['sidik'], 'f1_aktif' => $f1Baru, 'dilatih_at' => now(),
        ]);
        $this->bersihkan();
    }

    /** @return array{latih:int, ood:int, dilewati:int, sidik:string, masalah:?string} */
    public function siapkanData(string $dir): array
    {
        // Jalur lokal lama dipertahankan untuk reproduksi; penyaringan sama:
        // hanya dataset evaluasi resmi yang menyisihkan (referensi tidak).
        $sumber = rtrim(config('chatbot.dataset_dir'), '/\\');
        foreach ($this->berkasEvaluasi() as $nama) {
            if (is_file($sumber.'/'.$nama)) copy($sumber.'/'.$nama, $dir.'/'.$nama);
        }
        $e = $this->barisEfektif();
        $latih = $ood = [];
        foreach ($e['baris'] as $b) {
            $row = [$b[1], $b[0], $b[2], $b[3], $b[4] ?? ''];
            if ($b[0] === self::OOD) $ood[] = $row; else $latih[] = $row;
        }
        $this->tulisCsv($dir.'/dataset_latih.csv', $latih);
        $this->tulisCsv($dir.'/ood_latih.csv', $ood);
        return ['latih' => count($latih), 'ood' => count($ood), 'dilewati' => $e['tersisih'],
            'sidik' => SidikDataset::hitung(array_map(fn ($b) => [$b[0], $b[1]], $e['baris'])),
            'masalah' => $e['masalah']];
    }

    /** F1-macro skenario end-to-end pada uji utama (uji terakhir di berkas ringkasan). */
    public static function f1Utama(string $csv): ?float
    {
        if (! is_file($csv)) {
            return null;
        }
        $f = fopen($csv, 'r');
        $kepala = fgetcsv($f);
        $rows = [];
        while (($r = fgetcsv($f)) !== false) {
            if ($kepala && count($r) === count($kepala)) {
                $rows[] = array_combine($kepala, $r);
            }
        }
        fclose($f);
        $b = array_values(array_filter($rows, fn ($r) => str_starts_with($r['skenario'] ?? '', 'B.')));

        return $b ? round((float) end($b)['f1_macro'], 4) : null;
    }

    /** F1 model yang sedang aktif: dari pelatihan aktif terakhir; bila belum ada, dari hasil bawaan repositori. */
    private function f1Lama(): ?float
    {
        $aktif = ChatbotPelatihan::where('aktif', true)->latest('id')->value('f1_baru');
        if ($aktif !== null) {
            return round((float) $aktif, 4);
        }

        return self::f1Utama((string) config('chatbot.latih_baseline_csv'));
    }

    private function aktifkan(string $kerja): void
    {
        $tujuan = rtrim(config('chatbot.model_dir'), '/\\');
        File::ensureDirectoryExists($tujuan);
        $cadangan = $kerja.'/../riwayat-model/'.date('Ymd-His').'-run'.basename($kerja);
        File::ensureDirectoryExists($cadangan);
        foreach (self::BERKAS_MODEL as $nama) {
            if (is_file($tujuan.'/'.$nama)) {
                copy($tujuan.'/'.$nama, $cadangan.'/'.$nama);
            }
        }
        foreach (self::BERKAS_MODEL as $nama) {                   // salin ke nama sementara lalu rename: pembaca tidak pernah melihat berkas setengah jadi
            $tmp = $tujuan.'/.'.$nama.'.baru';
            copy($kerja.'/out/models/'.$nama, $tmp);
            rename($tmp, $tujuan.'/'.$nama);
        }
    }

    /** Layanan Flask memuat ulang sendiri saat berkas model berubah; di sini hanya memastikan lewat /health. */
    private function pastikanDimuat(string $joblib): string
    {
        $id = substr(hash_file('sha256', $joblib), 0, 16);
        $batas = now()->addSeconds((int) config('chatbot.latih_tunggu_muat'));
        $terjangkau = false;
        do {
            try {
                $r = Http::timeout(3)->get(rtrim(config('chatbot.url'), '/').'/health');
                $terjangkau = true;
                if ($r->ok() && ($r->json('model') === $id)) {
                    return 'Layanan chatbot sudah memuat model ini.';
                }
            } catch (\Throwable) {
            }
            if (now()->lt($batas)) {
                sleep(2);
            }
        } while (now()->lt($batas));

        return $terjangkau
            ? 'Model tersimpan; layanan chatbot belum memuatnya (coba lagi sebentar, atau restart layanan Flask).'
            : 'Model tersimpan. Layanan chatbot tidak terjangkau saat ini; model akan dimuat otomatis ketika layanan berjalan.';
    }

    private function akhiri(ChatbotPelatihan $run, string $status, string $pesan, bool $aktif = false): void
    {
        if ($aktif) {
            ChatbotPelatihan::where('aktif', true)->update(['aktif' => false]);
        }
        $run->update(['status' => $status, 'pesan' => $pesan, 'aktif' => $aktif, 'selesai_at' => now()]);
    }

    /** Simpan 10 folder pelatihan terakhir saja. */
    private function bersihkan(): void
    {
        $akar = rtrim(config('chatbot.kerja_dir'), '/\\');
        $ids = ChatbotPelatihan::orderByDesc('id')->pluck('id')->slice(10);
        foreach ($ids as $id) {
            File::deleteDirectory($akar.'/'.$id);
        }
    }

    private function bacaCsv(string $path): \Generator
    {
        $f = fopen($path, 'r');
        $kepala = fgetcsv($f);
        if ($kepala) $kepala[0] = ltrim((string) $kepala[0], "\xEF\xBB\xBF");
        while ($kepala && ($r = fgetcsv($f)) !== false) {
            if (count($r) === count($kepala)) {
                yield array_combine($kepala, $r);
            }
        }
        fclose($f);
    }

    private function tulisCsv(string $path, array $baris): void
    {
        $f = fopen($path, 'w');
        fputcsv($f, ['teks_pertanyaan', 'intent', 'sumber_modul', 'status_validasi', 'kelompok']);
        foreach ($baris as $b) {
            fputcsv($f, $b);
        }
        fclose($f);
    }
}
