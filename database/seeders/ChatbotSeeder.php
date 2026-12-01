<?php

namespace Database\Seeders;

use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotIntentApiMapping;
use App\Models\ChatbotKnowledgeBase;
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
        'panduan_umum_penyakit' => 'Informasi umum penyakit durian dari knowledge base tervalidasi.',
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

    private const KB_DRAF = 'Draf umum, perlu divalidasi tim/ahli budidaya';

    private const KB = [
        'cara_memilih_bibit' => [self::KB_DRAF, "Pedoman memilih bibit durian:\n- Pilih varietas unggul yang jelas namanya dan cocok dengan ketinggian serta iklim lahan Anda.\n- Beli dari penangkar atau pembibitan terpercaya yang memberi label varietas; bibit sambung (okulasi/sambung pucuk) umumnya lebih cepat berbuah daripada bibit biji.\n- Pilih bibit sehat: daun hijau segar, batang lurus dan kokoh, tidak ada bercak, jamur, atau hama; sambungan menyatu dengan baik.\n- Hindari bibit yang layu, akarnya keluar berlebihan dari polibag, atau tumbuh tidak seragam.\nUntuk stok bibit di kebun Anda, tanyakan misalnya: \"berapa stok bibit siap tanam\"."],
        'panduan_perawatan' => [self::KB_DRAF, "Pedoman perawatan durian secara umum:\n- Penyiraman: jaga tanah lembap tetapi tidak tergenang, terutama pada bibit dan tanaman muda saat kemarau.\n- Pemupukan: berikan pupuk organik dan pupuk berimbang secara berkala sesuai umur tanaman; dosis mengikuti anjuran penyuluh atau hasil uji tanah.\n- Pemangkasan: buang cabang kering, sakit, atau saling menaungi agar cahaya dan sirkulasi udara baik.\n- Gulma dan sanitasi: bersihkan gulma di sekitar pohon dan sisa tanaman sakit.\n- Pantau rutin: periksa daun, batang, dan buah untuk gejala awal hama dan penyakit.\nUntuk jadwal perawatan di kebun Anda, tanyakan misalnya: \"jadwal pemupukan minggu ini\"."],
        'panduan_umum_penyakit' => ['Belum diisi; menunggu validasi pengembang modul hama dan penyakit', 'Informasi umum tentang penyakit durian belum tersedia di sistem ini.'],
    ];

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
            ]);
            $baru++;
        }

        // 4. Pemetaan intent -> endpoint, dan knowledge base (tidak menimpa yang sudah ada)
        foreach (self::MAPPING as $intent => [$sumber, $endpoint]) {
            ChatbotIntentApiMapping::firstOrCreate(['id_intent' => $intents[$intent]->id_intent],
                ['sumber_data' => $sumber, 'endpoint' => $endpoint]);
        }
        foreach (self::KB as $intent => [$ref, $jawaban]) {
            ChatbotKnowledgeBase::firstOrCreate(['id_intent' => $intents[$intent]->id_intent],
                ['jawaban' => $jawaban, 'sumber_referensi' => $ref]);
        }
        $this->command?->info("Chatbot: " . count($intents) . " intent, $baru pertanyaan baru ditambahkan.");
    }
}
