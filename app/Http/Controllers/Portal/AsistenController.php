<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ChatbotIntent;
use App\Models\ChatbotPercakapan;
use App\Models\ChatbotPesan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Asisten Virtual (widget chatbot di portal pekebun): proxy ke layanan Flask + riwayat percakapan.
 *
 * Alur: browser -> Laravel (sesi + CSRF) -> layanan Flask -> endpoint /api/chatbot/* (Laravel).
 * Token Sanctum hanya dibuat di server untuk SATU pertanyaan (berlaku 5 menit, dihapus sesudahnya)
 * dan TIDAK PERNAH dikirim ke browser.
 * Riwayat selalu dibatasi pada id_pengguna milik pengguna yang login; percakapan milik orang lain -> 403.
 */
class AsistenController extends Controller
{
    private const MAKS_RIWAYAT = 20;     // jumlah percakapan pada daftar
    private const MAKS_PESAN = 200;      // jumlah pesan yang ditampilkan per percakapan

    public function pesan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:300'],
            // Melanjutkan percakapan dari riwayat. Tanpa ini, pesan masuk ke percakapan aktif (atau percakapan baru).
            'percakapan_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user();

        $lanjut = null;
        if (!empty($data['percakapan_id'])) {
            $lanjut = ChatbotPercakapan::find($data['percakapan_id']);
            if (!$lanjut || (int) $lanjut->id_pengguna !== (int) $user->id) {   // bukan milik pengguna: tolak sebelum memanggil layanan
                return $this->galat('Percakapan tidak ditemukan atau bukan milik Anda.', 403);
            }
        }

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

        $intent = $resp->json('intent');
        $intent = is_string($intent) && preg_match('/^[a-z_]{1,50}$/', $intent) ? $intent : null;
        $conf = $resp->json('confidence');
        $conf = is_numeric($conf) ? max(0.0, min(1.0, (float) $conf)) : null;
        $sukses = $resp->status() === 200 && $resp->json('sumber') !== 'error';

        // Simpan pertukaran pesan ke riwayat (hanya jawaban yang benar-benar diberikan). Kegagalan simpan tidak boleh menggagalkan jawaban.
        $idPercakapan = null;
        if ($sukses) {
            try {
                $p = $lanjut ? $this->aktifkan($lanjut) : $this->percakapanAktif($user);
                ChatbotPesan::create([
                    'id_percakapan' => $p->id_percakapan,
                    'id_intent' => $intent ? ChatbotIntent::where('nama_intent', $intent)->value('id_intent') : null,
                    'teks_pertanyaan' => $data['pesan'],
                    'teks_jawaban' => $jawaban,
                    'confidence' => $conf,
                    'timestamp' => now(),
                ]);
                $idPercakapan = $p->id_percakapan;
            } catch (\Throwable $e) {
                Log::warning('Chatbot: gagal menyimpan riwayat', ['galat' => $e::class]);
            }
        }

        // Ke browser hanya teks jawaban + metadata (intent, tingkat keyakinan); tidak ada token/ID internal selain id percakapan milik sendiri.
        return response()->json([
            'jawaban' => $jawaban,
            'intent' => $intent,
            'confidence' => $conf,
            'fallback' => (bool) $resp->json('fallback'),
            'percakapan_id' => $idPercakapan,
        ])->setStatusCode($resp->status() === 429 ? 429 : 200)->header('Cache-Control', 'no-store');
    }

    /** Daftar percakapan milik pengguna yang login (terbaru dulu). */
    public function riwayat(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $daftar = ChatbotPercakapan::where('id_pengguna', $uid)->withCount('pesan')->withMax('pesan', 'timestamp')
            ->orderByDesc('id_percakapan')->limit(self::MAKS_RIWAYAT)->get();
        $pertama = ChatbotPesan::whereIn('id_percakapan', $daftar->pluck('id_percakapan'))
            ->orderBy('id_pesan')->get(['id_percakapan', 'teks_pertanyaan'])->unique('id_percakapan')
            ->pluck('teks_pertanyaan', 'id_percakapan');
        $batas = now()->subMinutes((int) config('chatbot.sesi_menit', 60));

        return response()->json(['percakapan' => $daftar->filter(fn ($p) => $p->pesan_count > 0)->map(function ($p) use ($pertama, $batas) {
            $terakhir = Carbon::parse($p->pesan_max_timestamp ?? $p->waktu_mulai)->timezone(config('app.timezone'));

            return [
                'id' => $p->id_percakapan,
                'mulai' => $p->waktu_mulai->timezone(config('app.timezone'))->format('d M Y H:i'),
                'terakhir' => $terakhir->toIso8601String(),
                'jumlah' => $p->pesan_count,
                'cuplikan' => mb_substr((string) ($pertama[$p->id_percakapan] ?? ''), 0, 60),
                // percakapan yang masih "berjalan" (status aktif dan belum melewati batas tak aktif): widget memulihkannya saat dibuka
                'aktif' => $p->status === 'aktif' && $terakhir->gte($batas),
            ];
        })->values()])->header('Cache-Control', 'no-store');
    }

    /**
     * Isi satu percakapan. Bukan milik pengguna -> 403 (mis. IDOR dengan menebak ID).
     *
     * Endpoint ini dipanggil widget via AJAX (Accept: application/json) sehingga tetap
     * membalas JSON. Bila alamatnya dibuka langsung di peramban (minta HTML), balas dengan
     * halaman galat berdesain AgriSmart (abort) alih-alih JSON mentah. Kode status tetap
     * 403/404 agar perilaku keamanan tidak berubah.
     */
    public function riwayatDetail(Request $request, int $percakapan): JsonResponse
    {
        $p = ChatbotPercakapan::find($percakapan);
        if (!$p) {
            if (!$request->expectsJson()) {
                abort(404);
            }
            return response()->json(['jawaban' => 'Percakapan tidak ditemukan.'], 404)->header('Cache-Control', 'no-store');
        }
        if ((int) $p->id_pengguna !== (int) $request->user()->id) {
            if (!$request->expectsJson()) {
                abort(403);
            }
            return response()->json(['jawaban' => 'Anda tidak berhak mengakses percakapan ini.'], 403)->header('Cache-Control', 'no-store');
        }
        $pesan = $p->pesan()->with('intent:id_intent,nama_intent')->orderBy('id_pesan')->limit(self::MAKS_PESAN)->get();

        return response()->json(['id' => $p->id_percakapan, 'pesan' => $pesan->map(fn ($m) => [
            'pertanyaan' => $m->teks_pertanyaan,
            'jawaban' => $m->teks_jawaban,
            'intent' => $m->intent?->nama_intent,
            'confidence' => $m->confidence,
            'waktu' => $m->timestamp->timezone(config('app.timezone'))->format('H:i'),
        ])->values()])->header('Cache-Control', 'no-store');
    }

    /** Hapus SATU percakapan (beserta pesannya). Bukan milik pengguna -> 403; tidak ada -> 404. */
    public function hapusRiwayat(Request $request, int $percakapan): JsonResponse
    {
        $p = ChatbotPercakapan::find($percakapan);
        if (!$p) {
            return response()->json(['jawaban' => 'Percakapan tidak ditemukan.'], 404)->header('Cache-Control', 'no-store');
        }
        if ((int) $p->id_pengguna !== (int) $request->user()->id) {
            return response()->json(['jawaban' => 'Anda tidak berhak menghapus percakapan ini.'], 403)->header('Cache-Control', 'no-store');
        }
        $p->pesan()->delete();     // pesan dihapus eksplisit, lalu percakapannya (tidak bergantung pada cascade)
        $p->delete();

        return response()->json(['ok' => true])->header('Cache-Control', 'no-store');
    }

    /** Hapus SEMUA riwayat milik pengguna yang login (tidak menyentuh pengguna lain). */
    public function hapusSemuaRiwayat(Request $request): JsonResponse
    {
        $ids = ChatbotPercakapan::where('id_pengguna', $request->user()->id)->pluck('id_percakapan');
        foreach ($ids->chunk(500) as $potong) {
            ChatbotPesan::whereIn('id_percakapan', $potong)->delete();
        }
        $jumlah = ChatbotPercakapan::where('id_pengguna', $request->user()->id)->delete();

        return response()->json(['ok' => true, 'dihapus' => $jumlah])->header('Cache-Control', 'no-store');
    }

    /** Akhiri percakapan aktif; pertanyaan berikutnya memulai percakapan baru. */
    public function percakapanBaru(Request $request): JsonResponse
    {
        ChatbotPercakapan::where('id_pengguna', $request->user()->id)->where('status', 'aktif')->update(['status' => 'selesai']);

        return response()->json(['ok' => true])->header('Cache-Control', 'no-store');
    }

    /** Jadikan percakapan lama sebagai percakapan aktif (yang lain diakhiri), supaya pesan baru menyambung ke sana. */
    private function aktifkan(ChatbotPercakapan $p): ChatbotPercakapan
    {
        ChatbotPercakapan::where('id_pengguna', $p->id_pengguna)->where('id_percakapan', '!=', $p->id_percakapan)
            ->where('status', 'aktif')->update(['status' => 'selesai']);
        if ($p->status !== 'aktif') {
            $p->update(['status' => 'aktif']);
        }

        return $p;
    }

    private function percakapanAktif(User $user): ChatbotPercakapan
    {
        $p = ChatbotPercakapan::where('id_pengguna', $user->id)->where('status', 'aktif')->orderByDesc('id_percakapan')->first();
        if ($p) {
            $terakhir = $p->pesan()->max('timestamp') ?? $p->waktu_mulai;
            if (Carbon::parse($terakhir)->lt(now()->subMinutes((int) config('chatbot.sesi_menit', 60)))) {
                ChatbotPercakapan::where('id_pengguna', $user->id)->where('status', 'aktif')->update(['status' => 'selesai']);
                $p = null;
            }
        }

        return $p ?? ChatbotPercakapan::create(['id_pengguna' => $user->id, 'waktu_mulai' => now(), 'status' => 'aktif']);
    }

    private function galat(string $pesan, int $status): JsonResponse
    {
        return response()->json(['jawaban' => $pesan], $status)->header('Cache-Control', 'no-store');
    }
}
