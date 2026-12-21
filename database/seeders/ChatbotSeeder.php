<?php

namespace Database\Seeders;

use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotIntentApiMapping;
use App\Models\ChatbotKnowledgeBase;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use Illuminate\Database\Seeder;

/**
 * Isi awal modul chatbot. Aman dijalankan berulang (tidak menimpa data yang sudah diubah admin):
 *   php artisan db:seed --class=ChatbotSeeder
 * Dataset dibaca dari CSV latih (config chatbot.dataset_dir, bawaan base_path('chatbot/ml/data')):
 *   dataset_latih.csv -> intent in-domain;  ood_latih.csv -> intent out_of_domain.
 * Data validasi dan uji TIDAK dimasukkan: keduanya tetap berkas terpisah agar tidak tercampur dengan data latih.
 */
class ChatbotSeeder extends Seeder
{
    private const DESKRIPSI = [
        'stok_bibit' => 'Jumlah dan status stok bibit durian (modul pembibitan).',
        'status_pertumbuhan' => 'Kondisi, fase, dan monitoring pertumbuhan pohon (modul pertumbuhan).',
        'jadwal' => 'Jadwal perawatan dan kegiatan kebun (modul manajemen kebun).',
        'operasional' => 'Lahan, panen, biaya operasional, dan stok barang kebun (modul manajemen kebun).',
        'harga_produk' => 'Harga produk di marketplace.',
        'stok_produk' => 'Ketersediaan stok produk di marketplace.',
        'identifikasi_gejala' => 'Gejala hama/penyakit; diarahkan ke API modul hama dan penyakit (chatbot tidak mendiagnosis sendiri).',
        'panduan_umum_penyakit' => 'Informasi umum penyakit durian dari knowledge base (disusun dari referensi, belum divalidasi pakar).',
        'cara_memilih_bibit' => 'Pedoman memilih bibit durian (knowledge base pembibitan).',
        'panduan_perawatan' => 'Pedoman umum perawatan tanaman durian (knowledge base).',
        'out_of_domain' => 'Pertanyaan di luar domain perkebunan durian; dijawab dengan fallback.',
    ];

    private const MAPPING = [   // intent => [sumber_data, endpoint]
        'stok_bibit' => ['api_pembibitan', '/api/chatbot/bibit'],
        'status_pertumbuhan' => ['api_pertumbuhan', '/api/chatbot/pertumbuhan'],
        'jadwal' => ['api_manajemen_kebun', '/api/chatbot/jadwal'],
        'operasional' => ['api_manajemen_kebun', '/api/chatbot/operasional'],
        'harga_produk' => ['api_marketplace', '/api/chatbot/produk'],
        'stok_produk' => ['api_marketplace', '/api/chatbot/produk'],
        'identifikasi_gejala' => ['api_hama_penyakit', '/api/chatbot/hama-penyakit'],
    ];

    /** Referensi lama (isi awal versi sebelumnya): baris dengan referensi ini boleh diperbarui; baris yang sudah diedit admin tidak ditimpa. */
    private const REF_LAMA = [
        'Draf umum, perlu divalidasi tim/ahli budidaya',
        'Belum diisi; menunggu validasi pengembang modul hama dan penyakit',
    ];

    /**
     * Isi awal versi sebelumnya (gaya baku): diperbarui ke gaya santai HANYA bila teksnya masih persis sama
     * (dicek lewat hash), jadi hasil edit admin tidak pernah tertimpa walau kolom referensinya tidak diubah.
     */
    private const REF_GAYA_LAMA = 'Draf AI berdasarkan panduan Kementan/BSIP; perlu validasi ahli budidaya';
    private const HASH_GAYA_LAMA = [
        'cara_memilih_bibit' => '4072e8135575de52161316aed00ef01a8aa60deb7a170af27f7a0c1a4e043bfa',
        'panduan_perawatan' => 'f56ae911518c049e665e826e704f49301ed01995bd7a15e7d6a53ca1daf5259d',
        'panduan_umum_penyakit' => '81fd81da26f2ec3ac0a1e71ea697f551baf1512955f6d43b92215d9719dbf65a',
        'identifikasi_gejala' => 'b94e6f323a157ac1c46db5b5cf2fce1332c5eae938a2a771e0339fceef964062',
    ];

    /**
     * Isi awal versi "draf AI bahasa santai" (sebelum diganti isi dari Buku Lapang): sama seperti di atas, hanya diperbarui
     * bila teksnya masih persis sama (hash), sehingga hasil edit admin tidak tertimpa.
     */
    private const REF_DRAF_SANTAI = 'Draf AI (bahasa santai) dari panduan Kementan/BSIP; perlu validasi ahli budidaya';
    private const HASH_DRAF_SANTAI = [
        'cara_memilih_bibit' => 'eab1247e4969b2954d9e8916388215ed2c9a5e8265cf7e1447e322a2d2ff7e59',
        'panduan_perawatan' => '6d788563aa6287db0e848890d61e98a9d4d590e3889c6f506db2b9da49068ec6',
        'panduan_umum_penyakit' => '96ac85761d6990225214c486ecd6bd14ab4068db51e24f68d33673a872303e93',
        'identifikasi_gejala' => '0ea3ee537dbce8b3beff659600c0676cb44b6373588ba5fc8fb744b155ed0263',
    ];

    /** Intent yang knowledge base-nya diisi dari chatbot/service/knowledge_id.json (satu sumber teks, format [umum] / [kata: ...]). */
    private const KB_INTENT = ['cara_memilih_bibit', 'panduan_perawatan', 'panduan_umum_penyakit', 'identifikasi_gejala'];

    private function kbAwal(): array
    {
        $path = base_path('chatbot/service/knowledge_id.json');
        $json = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $ref = is_array($json) && is_string($json['_sumber_referensi'] ?? null) ? $json['_sumber_referensi'] : 'Buku Lapang Budidaya Durian (Kementan, 2021); belum divalidasi pakar';
        $out = [];
        foreach (self::KB_INTENT as $intent) {
            $baris = is_array($json) ? ($json[$intent] ?? null) : null;
            if (is_array($baris) && $baris) {
                $out[$intent] = [mb_substr($ref, 0, 100), implode("\n", $baris)];
            }
        }
        return $out;
    }

    public function run(): void
    {
        // 1. Dataset dari CSV (sekaligus menentukan daftar intent)
        $dir = rtrim((string) config('chatbot.dataset_dir', base_path('chatbot/ml/data')), '/\\');
        $rows = [];
        foreach (['dataset_latih.csv', 'ood_latih.csv'] as $berkas) {
            $path = $dir . DIRECTORY_SEPARATOR . $berkas;
            if (!is_file($path)) {
                $this->command?->warn("Berkas tidak ditemukan, dilewati: $path");
                continue;
            }
            $fh = fopen($path, 'r');
            $head = fgetcsv($fh);
            $head[0] = ltrim((string) $head[0], "\xEF\xBB\xBF");       // buang BOM bila ada
            while (($r = fgetcsv($fh)) !== false) {
                if (count($r) === count($head)) {
                    $rows[] = array_combine($head, $r);
                }
            }
            fclose($fh);
        }

        // 2. Intent
        $names = array_unique(array_merge(array_keys(self::DESKRIPSI), array_column($rows, 'intent')));
        $intents = [];
        foreach ($names as $n) {
            $intents[$n] = ChatbotIntent::firstOrCreate(['nama_intent' => $n], ['deskripsi' => self::DESKRIPSI[$n] ?? null]);
        }

        // 3. Dataset (lewati duplikat)
        $baru = 0;
        foreach ($rows as $r) {
            $teks = trim($r['teks_pertanyaan']);
            $hash = ChatbotDataset::hashTeks($teks);
            if (ChatbotDataset::where('teks_hash', $hash)->exists() || !isset($intents[$r['intent']])) {
                continue;
            }
            $sumber = in_array($r['sumber_modul'] ?? '', ChatbotDataset::SUMBER_MODUL, true) ? $r['sumber_modul'] : 'umum';
            ChatbotDataset::create([
                'id_intent' => $intents[$r['intent']]->id_intent, 'teks_pertanyaan' => $teks, 'teks_hash' => $hash,
                'sumber_modul' => $sumber,
                'status_validasi' => ($r['status_validasi'] ?? 'belum') === 'tervalidasi' ? 'tervalidasi' : 'belum',
                'kelompok' => ($r['kelompok'] ?? '') !== '' ? $r['kelompok'] : null,
            ]);
            $baru++;
        }

        // 4. Pemetaan intent -> endpoint, dan knowledge base (tidak menimpa yang sudah ada)
        foreach (self::MAPPING as $intent => [$sumber, $endpoint]) {
            ChatbotIntentApiMapping::firstOrCreate(['id_intent' => $intents[$intent]->id_intent],
                ['sumber_data' => $sumber, 'endpoint' => $endpoint]);
        }
        foreach ($this->kbAwal() as $intent => [$ref, $jawaban]) {
            $kb = ChatbotKnowledgeBase::where('id_intent', $intents[$intent]->id_intent)->first();
            if (!$kb) {
                ChatbotKnowledgeBase::create(['id_intent' => $intents[$intent]->id_intent, 'jawaban' => $jawaban, 'sumber_referensi' => $ref]);
            } elseif (in_array($kb->sumber_referensi, self::REF_LAMA, true)
                || ($kb->sumber_referensi === self::REF_GAYA_LAMA
                    && hash('sha256', (string) $kb->jawaban) === (self::HASH_GAYA_LAMA[$intent] ?? null))
                || ($kb->sumber_referensi === self::REF_DRAF_SANTAI
                    && hash('sha256', (string) $kb->jawaban) === (self::HASH_DRAF_SANTAI[$intent] ?? null))) {   // masih isi awal lama -> perbarui; hasil edit admin dibiarkan
                $kb->update(['jawaban' => $jawaban, 'sumber_referensi' => $ref]);
            }
        }
        // Data awal = data model bawaan repositori, jadi bukan "perubahan belum dilatih" (selama belum pernah ada pelatihan dari panel).
        if (! ChatbotPelatihan::exists()) {
            ChatbotModelStatus::ambil()->update(['perubahan' => 0]);
        }
        $this->command?->info("Chatbot: " . count($intents) . " intent, $baru pertanyaan baru ditambahkan.");
    }
}
