<?php

namespace App\Console\Commands;

use Database\Seeders\ChatbotAkunUjiSeeder;
use Illuminate\Console\Command;

/**
 * Menyiapkan akun pekebun khusus pengujian Uji Chatbot admin beserta
 * data contoh terisolasi, lalu mencetak id akun untuk diisi ke
 * CHATBOT_UJI_USER_ID di .env server. Idempoten.
 */
class SiapkanAkunUjiChatbot extends Command
{
    protected $signature = 'chatbot:siapkan-akun-uji
        {--izinkan-produksi : Wajib di lingkungan production (keputusan eksplisit pengelola)}';

    protected $description = 'Siapkan akun pekebun khusus pengujian chatbot + data contoh terisolasi';

    public function handle(ChatbotAkunUjiSeeder $seeder): int
    {
        if (app()->environment('production') && ! $this->option('izinkan-produksi')) {
            $this->error('Lingkungan production: tambahkan --izinkan-produksi hanya atas keputusan eksplisit pengelola sistem.');

            return self::FAILURE;
        }
        try {
            $akun = $seeder->run();
        } catch (\RuntimeException $e) {
            // Benturan identitas dengan data asli: seeder sudah rollback
            // utuh, tidak ada akun/data yang diubah.
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Akun uji chatbot siap: id={$akun->id} username={$akun->username} role={$akun->role}");
        $this->line("Isi di .env server: CHATBOT_UJI_USER_ID={$akun->id}");
        $this->line('Data contoh berpenanda is_data_uji: tersembunyi dari marketplace/dashboard/laporan/statistik/transaksi.');

        return self::SUCCESS;
    }
}
