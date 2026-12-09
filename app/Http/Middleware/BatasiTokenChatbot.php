<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prinsip hak akses minimum untuk token sementara chatbot.
 *
 * Token yang dibuat AsistenController hanya berkemampuan ['chatbot'] (bukan '*'). Token seperti itu
 * hanya boleh dipakai pada /api/chatbot/*; di endpoint API lain (profil, pesanan, keranjang, dst.)
 * ditolak 403, sehingga bocornya token (misalnya dari layanan Flask) tidak membuka seluruh API pemilik akun.
 * Token login biasa (abilities ['*']) dan sesi cookie tidak terpengaruh.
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

            if ($khususChatbot && !$request->is('api/chatbot/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token ini hanya berlaku untuk layanan chatbot.',
                ], 403);
            }
        }

        return $next($request);
    }
}
