<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Halaman "Asisten Virtual" (chatbot).
 *
 * Alur: browser -> Laravel (sesi + CSRF) -> layanan Flask -> endpoint /api/chatbot/* (Laravel).
 * Token Sanctum hanya dibuat di server untuk SATU pertanyaan (berlaku 5 menit, dihapus sesudahnya)
 * dan TIDAK PERNAH dikirim ke browser.
 */
class AsistenController extends Controller
{
    public function index()
    {
        return view('portal.asisten.index', [
            'contoh' => [
                'Berapa stok bibit siap tanam?',
                'Jadwal pemupukan minggu ini',
                'Berapa biaya operasional bulan ini?',
                'Bagaimana pertumbuhan pohon saya?',
                'Berapa harga durian musang king?',
                'Bagaimana cara memilih bibit yang bagus?',
            ],
        ]);
    }

    public function pesan(Request $request): JsonResponse
    {
        $data = $request->validate(['pesan' => ['required', 'string', 'max:300']]);
        $user = $request->user();

        $token = $user->createToken('chatbot-sementara', ['chatbot'], now()->addMinutes(5));
        try {
            $resp = Http::timeout((int) config('chatbot.timeout', 15))
                ->acceptJson()
                ->withToken($token->plainTextToken)
                ->post(rtrim((string) config('chatbot.url'), '/') . '/chat', ['pesan' => $data['pesan']]);
        } catch (\Throwable $e) {
            Log::warning('Chatbot: layanan tidak terjangkau', ['galat' => $e::class]);

            return $this->galat('Asisten Virtual sedang tidak tersedia. Coba lagi nanti.', 503);
        } finally {
            $token->accessToken->delete();
        }

        $jawaban = $resp->json('jawaban');
        if (!is_string($jawaban) || $resp->serverError() || $resp->status() === 404) {
            Log::warning('Chatbot: respons tidak sesuai', ['status' => $resp->status()]);

            return $this->galat('Asisten Virtual sedang tidak tersedia. Coba lagi nanti.', 503);
        }

        // Hanya teks jawaban yang diteruskan ke browser.
        return response()->json(['jawaban' => $jawaban])
            ->setStatusCode($resp->status() === 429 ? 429 : 200)
            ->header('Cache-Control', 'no-store');
    }

    private function galat(string $pesan, int $status): JsonResponse
    {
        return response()->json(['jawaban' => $pesan], $status)->header('Cache-Control', 'no-store');
    }
}
