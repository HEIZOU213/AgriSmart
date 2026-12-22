<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\ChatbotUjiKonteks;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prinsip hak akses minimum untuk token sementara chatbot.
 *
 * Token yang dibuat AsistenController/Uji Chatbot hanya berkemampuan
 * ['chatbot'] (bukan '*'). Pemeriksaan ability dilakukan di backend
 * ini, bukan sekadar pemberian ability saat token dibuat: token
 * berkemampuan chatbot hanya boleh GET /api/chatbot/* (baca-saja);
 * di endpoint API lain (profil, pesanan, keranjang, dst.) dan untuk
 * method tulis ditolak 403, sehingga bocornya token (misalnya dari
 * layanan Flask) tidak membuka seluruh API pemilik akun.
 * Token milik akun pekebun khusus pengujian chatbot dibatasi sama
 * ketatnya apa pun abilities-nya, agar konteks pengujian tidak pernah
 * dapat melakukan operasi tulis. Token login biasa pengguna asli
 * (abilities ['*']) dan sesi cookie tidak terpengaruh, sehingga
 * widget pekebun asli tetap berfungsi.
 */
class BatasiTokenChatbot
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if ($bearer) {
            $token = PersonalAccessToken::findToken($bearer);
            $abilities = $token?->abilities ?? [];
            $khususChatbot = in_array('chatbot', $abilities, true) && !in_array('*', $abilities, true);
            $pemilik = $token?->tokenable;
            $pemilikUser = $pemilik instanceof \App\Models\User ? $pemilik : null;
            // Identitas konsisten dengan service/endpoint: hanya akun uji
            // terkonfigurasi (ID+role+penanda) yang konteks pengujian sah.
            // Token akun berpenanda uji ber-ID lain (atau konfigurasi tidak
            // valid) ditolak di SEMUA endpoint API, termasuk chatbot:
            // tidak ada fallback membaca data pengguna asli.
            if (ChatbotUjiKonteks::berpenandaTapiBukanTerkonfigurasi($pemilikUser)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token akun pengujian tidak sesuai konfigurasi server.',
                ], 403);
            }
            $akunUji = ChatbotUjiKonteks::adalahAkunUji($pemilikUser);

            if (($khususChatbot || $akunUji)
                && !($request->isMethod('GET') && $request->is('api/chatbot/*'))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token ini hanya berlaku untuk layanan chatbot.',
                ], 403);
            }
        }

        return $next($request);
    }
}
