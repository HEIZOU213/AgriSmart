<?php
namespace App\Services;

use App\Models\ChatbotModelStatus;
use App\Models\ChatbotModelVersi;
use App\Models\ChatbotPelatihan;
use Illuminate\Support\Facades\Schema;

/**
 * Gerbang aktivasi kandidat (Tahap 4B):
 * - Pembanding F1 macro wajib tersedia; tidak tersedia = aktivasi ditolak
 *   (sebelumnya gerbang dilewati diam-diam).
 * - Baseline awal Dev2 (validasi pengembangan 309 baris, F1 macro 0,9083,
 *   11 kelas; hanya 4 desimal yang tersedia di laporan tahap 2/3) dipakai
 *   hanya bila model aktif adalah Dev2 / belum tercatat di panel.
 * - Toleransi penurunan maksimum config chatbot.latih_toleransi_f1 (0,02).
 * - Cakupan kelas kandidat harus sama persis dengan model aktif. Intent
 *   ditambah/dihapus: latih + uji kandidat tetap boleh, tetapi aktivasi
 *   berbasis F1 tidak sebanding sehingga dilarang sampai ada evaluasi
 *   tambahan yang sebanding untuk himpunan kelas baru.
 */
class ChatbotGerbangAktivasi
{
    /**
     * Pembanding model aktif.
     *
     * @return array{f1:float,kelas:string[]|null,sumber:string}|null
     *         null = pembanding F1 tidak tersedia.
     */
    public function pembanding(?ChatbotModelStatus $status = null): ?array
    {
        $status ??= ChatbotModelStatus::ambil();
        $kelas = $this->kelasAktif($status);
        if ($status->f1_aktif !== null) {
            return ['f1' => (float) $status->f1_aktif, 'kelas' => $kelas,
                'sumber' => 'model aktif tercatat di panel'];
        }
        if ($this->aktifAdalahDev2($status) && config('chatbot.dev2_f1_macro') !== null) {
            return ['f1' => (float) config('chatbot.dev2_f1_macro'),
                'kelas' => $kelas ?? $this->kelasDev2(),
                'sumber' => 'baseline Dev2 validasi pengembangan 309 baris'];
        }

        return null;
    }

    /** @return string[]|null himpunan kelas model aktif, terurut */
    public function kelasAktif(?ChatbotModelStatus $status = null): ?array
    {
        $status ??= ChatbotModelStatus::ambil();
        if (is_array($status->kelas_aktif_json) && $status->kelas_aktif_json !== []) {
            return $this->urut($status->kelas_aktif_json);
        }
        if (Schema::hasTable('chatbot_model_versi')) {
            $versi = ChatbotModelVersi::aktif();
            if ($versi) {
                if (is_array($versi->kelas_json) && $versi->kelas_json !== []) {
                    return $this->urut($versi->kelas_json);
                }
                $m = is_array($versi->metrik_json) ? $versi->metrik_json : [];
                if (! empty($m['kelas'])) {
                    return $this->urut($m['kelas']);
                }
                if (! empty($m['distribusi'])) {
                    return $this->urut(array_keys($m['distribusi']));
                }
            }
        }
        $aktif = ChatbotPelatihan::where('aktif', true)->latest('id')->first();
        if ($aktif && ($kelas = $aktif->kelasKandidat())) {
            return $kelas;
        }
        if ($this->aktifAdalahDev2($status)) {
            return $this->kelasDev2();
        }

        return null;
    }

    public function aktifAdalahDev2(ChatbotModelStatus $status): bool
    {
        $hash = $status->hash_model_aktif ?? null;
        $sumber = $status->sumber_model ?? null;

        return ($hash === null || $hash === config('chatbot.dev2_hash'))
            && ($sumber === null || $sumber === 'dev2-arsip'
                || $sumber === 'pulihan:dev2-arsip');
    }

    /** @return string[] */
    public function kelasDev2(): array
    {
        return $this->urut(config('chatbot.dev2_kelas', []));
    }

    /**
     * Nilai kandidat terhadap gerbang.
     *
     * @return array{boleh:bool,status:?string,alasan:?string,
     *               pembanding:?array,kelas_kandidat:?array,
     *               kelas_tambah:string[],kelas_hilang:string[]}
     */
    public function nilai(ChatbotPelatihan $run, ?ChatbotModelStatus $status = null): array
    {
        $pembanding = $this->pembanding($status);
        $kelasKandidat = $run->kelasKandidat();
        $hasil = ['boleh' => false, 'status' => 'ditolak-gerbang', 'alasan' => null,
            'pembanding' => $pembanding, 'kelas_kandidat' => $kelasKandidat,
            'kelas_tambah' => [], 'kelas_hilang' => []];

        if ($run->f1_baru === null) {
            $hasil['alasan'] = 'Kandidat tidak mempunyai F1 macro validasi pengembangan, '
                .'sehingga mutu tidak dapat dibandingkan. Aktivasi ditolak; latih/uji ulang '
                .'dengan data validasi yang lengkap.';

            return $hasil;
        }
        if ($pembanding === null) {
            $hasil['alasan'] = 'F1 macro pembanding model aktif tidak tersedia, sehingga '
                .'penurunan mutu tidak dapat dinilai. Aktivasi ditolak (gerbang tidak '
                .'dilewati). Catat baseline model aktif terlebih dahulu.';

            return $hasil;
        }
        if ($kelasKandidat === null) {
            $hasil['status'] = 'ditolak-kelas-berbeda';
            $hasil['alasan'] = 'Himpunan kelas kandidat tidak tercatat, sehingga cakupan '
                .'kelas tidak dapat diverifikasi sebanding dengan model aktif. Aktivasi '
                .'ditolak; latih ulang agar kelas kandidat tercatat.';

            return $hasil;
        }
        if (($pembanding['kelas'] ?? null) === null) {
            $hasil['status'] = 'ditolak-kelas-berbeda';
            $hasil['alasan'] = 'Himpunan kelas model aktif tidak tercatat, sehingga '
                .'kesebandingan F1 tidak dapat diverifikasi. Aktivasi ditolak sampai '
                .'kelas model aktif dicatat.';

            return $hasil;
        }
        $tambah = array_values(array_diff($kelasKandidat, $pembanding['kelas']));
        $hilang = array_values(array_diff($pembanding['kelas'], $kelasKandidat));
        $hasil['kelas_tambah'] = $tambah;
        $hasil['kelas_hilang'] = $hilang;
        if ($tambah !== [] || $hilang !== []) {
            $hasil['status'] = 'ditolak-kelas-berbeda';
            $hasil['alasan'] = sprintf(
                'Himpunan kelas kandidat berbeda dari model aktif (%d kelas kandidat, %d kelas aktif%s%s). '
                .'F1 macro antar himpunan kelas berbeda tidak sebanding, jadi aktivasi berbasis '
                .'gerbang F1 dilarang. Latih dan uji kandidat tetap boleh; aktivasi memerlukan '
                .'evaluasi tambahan yang sebanding untuk himpunan kelas baru dan keputusan admin '
                .'di luar gerbang ini.',
                count($kelasKandidat), count($pembanding['kelas']),
                $tambah ? '; kelas baru: '.implode(', ', $tambah) : '',
                $hilang ? '; kelas hilang: '.implode(', ', $hilang) : '');

            return $hasil;
        }
        $toleransi = ($status ?? ChatbotModelStatus::ambil())->toleransiF1();
        // Epsilon kecil agar turun tepat sebesar toleransi tetap lolos
        // walau representasi float/decimal 4 desimal bergeser.
        if ((float) $run->f1_baru + $toleransi + 1e-9 < $pembanding['f1']) {
            $hasil['alasan'] = sprintf(
                'Kandidat ditolak gerbang mutu: F1 macro %.4f turun melebihi toleransi %.2f '
                .'dari pembanding %.4f (%s, cakupan %d kelas sama).',
                (float) $run->f1_baru, $toleransi, $pembanding['f1'],
                $pembanding['sumber'], count($kelasKandidat));

            return $hasil;
        }
        $hasil['boleh'] = true;
        $hasil['status'] = null;

        return $hasil;
    }

    /** @param array<int,mixed> $kelas @return string[] */
    private function urut(array $kelas): array
    {
        $kelas = array_values(array_unique(array_map('strval', $kelas)));
        sort($kelas);

        return $kelas;
    }
}
