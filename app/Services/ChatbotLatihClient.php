<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
/**
 * Klien HTTPS+HMAC ke layanan latih Tencent (5010 internal, diakses lewat
 * path HTTPS khusus Nginx) dan uji kandidat 5002 lewat endpoint layanan latih.
 * Rahasia hanya dari .env server; tidak pernah masuk repo/log.
 */
class ChatbotLatihClient
{
    public function latih(array $payload): array { return $this->kirim('POST', '/latih', $payload); }
    public function status(string $runId): array { return $this->kirim('GET', '/status/'.rawurlencode($runId)); }
    public function ujiKandidat(string $pertanyaan, ?string $tokenPengguna = null): array
    {
        return $this->kirim('POST', '/kandidat/uji', array_filter([
            'pertanyaan' => $pertanyaan, 'token_pengguna' => $tokenPengguna,
        ], fn ($v) => $v !== null && $v !== ''));
    }
    public function aktifkan(string $runId): array { return $this->kirim('POST', '/aktifkan', ['run_id' => $runId]); }
    public function pulihkan(string $sumber): array { return $this->kirim('POST', '/pulihkan', ['sumber' => $sumber]); }

    private function kirim(string $method, string $path, array $payload = []): array
    {
        $base = rtrim((string) config('chatbot.latih_url'), '/');
        $token = (string) config('chatbot.latih_token');
        $secret = (string) config('chatbot.latih_hmac_secret');
        if ($base === '' || $token === '' || $secret === '') {
            throw new RuntimeException('Layanan pelatihan belum dikonfigurasi (CHATBOT_LATIH_URL/TOKEN/HMAC).');
        }
        $body = $method === 'GET' ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE);
        $ts = (string) time();
        $sig = hash_hmac('sha256', $ts.'.'.$body, $secret);
        $req = Http::timeout((int) config('chatbot.latih_http_timeout', 30))
            ->withHeaders(['X-Latih-Token' => $token, 'X-Latih-Timestamp' => $ts,
                'X-Latih-Signature' => $sig, 'Content-Type' => 'application/json']);
        $resp = $method === 'GET' ? $req->get($base.$path)
            : $req->withBody($body, 'application/json')->post($base.$path);
        if (! $resp->successful()) {
            throw new RuntimeException('Layanan pelatihan menolak permintaan (HTTP '.$resp->status().'): '
                .mb_substr((string) ($resp->json('error') ?? 'tanpa keterangan'), 0, 200));
        }
        return $resp->json() ?? [];
    }
}
