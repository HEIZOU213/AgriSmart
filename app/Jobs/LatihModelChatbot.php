<?php

namespace App\Jobs;

use App\Models\ChatbotPelatihan;
use App\Services\ChatbotPelatihanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Melatih ulang model chatbot di latar belakang. Dijalankan dengan:
 *   php artisan queue:work database --queue=chatbot --timeout=1000
 * Memakai koneksi/antrean khusus supaya QUEUE_CONNECTION aplikasi lain (mis. email) tidak berubah.
 */
class LatihModelChatbot implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1000;

    public int $tries = 1;

    public function __construct(public int $pelatihanId)
    {
        $this->onConnection('database')->onQueue('chatbot');
    }

    public function handle(ChatbotPelatihanService $service): void
    {
        $run = ChatbotPelatihan::find($this->pelatihanId);
        if ($run && $run->status === 'antre') {
            $service->jalankan($run);
        }
    }

    public function failed(\Throwable $e): void
    {
        ChatbotPelatihan::where('id', $this->pelatihanId)->whereIn('status', ChatbotPelatihan::STATUS_AKTIF)
            ->update(['status' => 'gagal', 'selesai_at' => now(), 'pesan' => 'Kesalahan tak terduga: '.mb_substr($e->getMessage(), 0, 300)]);
    }
}
