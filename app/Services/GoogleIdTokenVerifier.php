<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Memverifikasi Google ID token di sisi server (login Google dari aplikasi mobile).
 *
 * Tanpa verifikasi ini, siapa pun yang tahu email pengguna dapat meminta token Sanctum atas nama
 * pengguna itu (termasuk admin). Verifikasi memakai endpoint resmi Google `tokeninfo`, lalu memeriksa:
 * audiens (aud) harus client ID milik kita, penerbit (iss) Google, belum kedaluwarsa, dan email sudah terverifikasi.
 */
class GoogleIdTokenVerifier
{
    public const BELUM_DIKONFIGURASI = 'belum_dikonfigurasi';

    /** @return list<string> client ID Google yang diterima sebagai audiens token. */
    public static function audiensDiizinkan(): array
    {
        $daftar = array_merge(
            [(string) config('services.google.client_id')],
            explode(',', (string) config('services.google.mobile_client_ids'))
        );

        return array_values(array_filter(array_map('trim', $daftar), fn ($v) => $v !== ''));
    }

    /**
     * @return array{sub:string,email:string,name:string,picture:?string}|string|null
     *                                                                                data klaim bila sah; null bila token tidak sah; BELUM_DIKONFIGURASI bila server belum diberi client ID.
     */
    public function verifikasi(string $idToken): array|string|null
    {
        $audiens = self::audiensDiizinkan();
        if ($audiens === []) {
            return self::BELUM_DIKONFIGURASI;   // gagal-tertutup: tanpa client ID, tidak ada token yang dipercaya
        }

        try {
            $res = Http::timeout(5)->acceptJson()->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        } catch (\Throwable) {
            return null;
        }
        if (! $res->ok()) {
            return null;
        }

        $k = $res->json();
        if (! is_array($k)) {
            return null;
        }

        $iss = (string) ($k['iss'] ?? '');
        $emailTerverifikasi = filter_var($k['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $email = (string) ($k['email'] ?? '');

        if (! in_array((string) ($k['aud'] ?? ''), $audiens, true)
            || ! in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)
            || (int) ($k['exp'] ?? 0) <= time()
            || ! $emailTerverifikasi
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || empty($k['sub'])) {
            return null;
        }

        return [
            'sub' => (string) $k['sub'],
            'email' => strtolower($email),
            'name' => (string) ($k['name'] ?? explode('@', $email)[0]),
            'picture' => isset($k['picture']) ? (string) $k['picture'] : null,
        ];
    }
}
