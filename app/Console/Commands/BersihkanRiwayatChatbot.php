<?php

namespace App\Console\Commands;

use App\Models\ChatbotPercakapan;
use App\Models\ChatbotPesan;
use Illuminate\Console\Command;

/**
 * Menghapus riwayat percakapan chatbot yang sudah melewati masa simpan.
 * Percakapan dihapus bila AKTIVITAS TERAKHIR-nya (pesan terakhir, atau waktu mulai bila belum ada pesan) lebih lama dari N hari.
 * Pesan ikut terhapus lewat foreign key cascade. Dijadwalkan harian di routes/console.php.
 */
class BersihkanRiwayatChatbot extends Command
{
    protected $signature = 'chatbot:bersihkan-riwayat {--hari= : Masa simpan dalam hari (default config chatbot.riwayat_hari; 0 = nonaktif)} {--dry-run : Hanya hitung, jangan hapus}';
    protected $description = 'Hapus riwayat percakapan chatbot yang lebih lama dari masa simpan';

    public function handle(): int
    {
        $hari = $this->option('hari') !== null ? (int) $this->option('hari') : (int) config('chatbot.riwayat_hari', 90);
        if ($hari <= 0) {
            $this->info('Masa simpan 0 hari = pembersihan otomatis nonaktif. Tidak ada yang dihapus.');
            return self::SUCCESS;
        }
        $batas = now()->subDays($hari);

        $query = ChatbotPercakapan::query()
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('chatbot_pesan')
                ->whereColumn('chatbot_pesan.id_percakapan', 'chatbot_percakapan.id_percakapan')
                ->where('chatbot_pesan.timestamp', '>=', $batas))     // masih ada pesan yang lebih baru dari batas -> pertahankan
            ->where('waktu_mulai', '<', $batas);

        $jumlah = (clone $query)->count();
        if ($this->option('dry-run')) {
            $this->info("[dry-run] $jumlah percakapan lebih lama dari $hari hari akan dihapus.");
            return self::SUCCESS;
        }
        $ids = (clone $query)->pluck('id_percakapan');
        foreach ($ids->chunk(500) as $potong) {     // pesan dihapus eksplisit (tidak bergantung pada foreign key cascade, mis. SQLite tanpa PRAGMA)
            ChatbotPesan::whereIn('id_percakapan', $potong)->delete();
            ChatbotPercakapan::whereIn('id_percakapan', $potong)->delete();
        }
        $this->info("$jumlah percakapan lebih lama dari $hari hari dihapus.");

        return self::SUCCESS;
    }
}
