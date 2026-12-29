<?php
namespace App\Services;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
/**
 * Klien HTTPS+HMAC ke layanan latih Tencent (5010 internal, diakses lewat
 * path HTTPS khusus Nginx) dan uji kandidat 5002 lewat endpoint layanan latih.
 * Rahasia hanya dari .env server; tidak pernah masuk repo/log.
 * Kegagalan dibedakan lewat ChatbotLatihException agar panel tidak
 * mengklaim rollback untuk hasil yang sebenarnya tidak diketahui.
 */
class ChatbotLatihClient
{
    public function latih(array $payload): array { return $this->kirim('POST', '/latih', $payload); }
    public function status(string $runId): array { return $this->kirim('GET', '/status/'.rawurlencode($runId)); }
    /** Uji kandidat terpilih by run_id; hash diverifikasi layanan latih vs Flask 5002 sebelum pertanyaan diproses. */
    public function ujiKandidat(string $runId, ?string $hashHarapan, string $pertanyaan, ?string $tokenPengguna = null): array
    {
        return $this->kirim('POST', '/kandidat/uji', array_filter([
            'run_id' => $runId, 'hash_harapan' => $hashHarapan,
            'pertanyaan' => $pertanyaan, 'token_pengguna' => $tokenPengguna,
        ], fn ($v) => $v !== null && $v !== ''));
    }
    /** Aktivasi idempoten: kunci yang sama tidak memasang model dua kali. */
    public function aktifkan(string $runId, ?string $kunciIdempotensi = null): array
    {
        return $this->kirim('POST', '/aktifkan', array_filter(
            ['run_id' => $runId, 'idempotency_key' => $kunciIdempotensi],
            fn ($v) => $v !== null && $v !== ''));
    }
    public function pulihkan(string $sumber, ?string $kunciIdempotensi = null): array
    {
        return $this->kirim('POST', '/pulihkan', array_filter(
            ['sumber' => $sumber, 'idempotency_key' => $kunciIdempotensi],
            fn ($v) => $v !== null && $v !== ''));
    }
    /** Status aktual model aktif di Tencent untuk rekonsiliasi. */
    public function modelAktif(): array { return $this->kirim('GET', '/model-aktif'); }

    private function kirim(string $method, string $path, array $payload = []): array
    {
        $base = rtrim((string) config('chatbot.latih_url'), '/');
        $token = (string) config('chatbot.latih_token');
        $secret = (string) config('chatbot.latih_hmac_secret');
        if ($base === '' || $token === '' || $secret === '') {
            throw new ChatbotLatihException(
                'Layanan pelatihan belum dikonfigurasi (CHATBOT_LATIH_URL/TOKEN/HMAC).',
                'konfigurasi');
        }
        $body = $method === 'GET' ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE);
        $ts = (string) time();
        $sig = hash_hmac('sha256', $ts.'.'.$body, $secret);
        $req = Http::timeout((int) config('chatbot.latih_http_timeout', 30))
            ->withHeaders(['X-Latih-Token' => $token, 'X-Latih-Timestamp' => $ts,
                'X-Latih-Signature' => $sig, 'Content-Type' => 'application/json']);
        try {
            $resp = $method === 'GET' ? $req->get($base.$path)
                : $req->withBody($body, 'application/json')->post($base.$path);
        } catch (ConnectionException $e) {
            throw new ChatbotLatihException(
                'Komunikasi dengan layanan pelatihan terputus: '.$e->getMessage(),
                'komunikasi');
        }
        if (! $resp->successful()) {
            throw new ChatbotLatihException(
                'Layanan pelatihan menolak permintaan (HTTP '.$resp->status().'): '
                .mb_substr((string) ($resp->json('error') ?? 'tanpa keterangan'), 0, 200),
                'ditolak', $resp->status(),
                $resp->json('aktivasi_status') ? (string) $resp->json('aktivasi_status') : null,
                $resp->json('hash_model') ? (string) $resp->json('hash_model') : null);
        }
        return $resp->json() ?? [];
    }
}
