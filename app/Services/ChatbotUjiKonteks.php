<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Konteks akun pekebun khusus pengujian untuk Uji Chatbot admin.
 *
 * Akun uji HANYA berasal dari konfigurasi server
 * (CHATBOT_UJI_USER_ID di .env); browser tidak pernah memilihnya.
 * Verifikasi fail-closed sebelum token dibuat / HTTP dikirim:
 * konfigurasi terisi angka, akun ada, role tepat 'pekebun', dan
 * berpenanda is_akun_uji_chatbot. Akun pekebun asli (tanpa penanda),
 * admin, atau konfigurasi kosong/salah selalu ditolak dengan pesan
 * jelas — tidak ada fallback ke token admin atau pekebun lain.
 */
class ChatbotUjiKonteks
{
    public const PESAN_BELUM_SIAP = 'Akun pekebun khusus pengujian chatbot belum disiapkan di server '
        .'(konfigurasi CHATBOT_UJI_USER_ID belum terisi atau tidak valid). '
        .'Pengujian dibatalkan sebelum token dibuat; hubungi pengelola sistem untuk menyiapkan akun uji.';

    /**
     * ID akun uji dari konfigurasi server, hanya bilangan bulat positif
     * yang valid. String env wajib digit desimal murni tanpa tanda,
     * spasi, desimal, atau notasi ilmiah ("1.5"/"1e3"/"+5"/" 5"
     * ditolak); nilai lain (float/bool/array/kosong) juga ditolak.
     */
    public static function idTerkonfigurasi(): ?int
    {
        $id = config('chatbot.uji_user_id');
        if (is_int($id)) {
            return $id > 0 ? $id : null;
        }
        if (is_string($id) && preg_match('/^[1-9][0-9]*$/', $id) === 1) {
            // Tolak nilai di luar rentang integer PHP (overflow diam-diam).
            if (strlen($id) > strlen((string) PHP_INT_MAX)
                || (strlen($id) === strlen((string) PHP_INT_MAX)
                    && strcmp($id, (string) PHP_INT_MAX) > 0)) {
                return null;
            }

            return (int) $id;
        }

        return null;
    }

    /** @throws RuntimeException bila konteks uji tidak tersedia/tidak valid */
    public function akunUji(): User
    {
        $id = self::idTerkonfigurasi();
        if ($id === null || ! Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
            throw new RuntimeException(self::PESAN_BELUM_SIAP);
        }
        $akun = User::query()->find($id);
        if (! $akun || ! self::adalahAkunUji($akun)) {
            throw new RuntimeException(self::PESAN_BELUM_SIAP);
        }

        return $akun;
    }

    /**
     * Apakah pengguna ini akun uji TERKONFIGURASI yang terverifikasi:
     * ID persis CHATBOT_UJI_USER_ID + role pekebun + penanda. Akun
     * berpenanda uji dengan ID berbeda BUKAN konteks pengujian sah.
     * Dipakai konsisten controller panel, service, middleware token,
     * dan endpoint data chatbot; tidak ada fallback ke pengguna asli.
     */
    public static function adalahAkunUji(?User $user): bool
    {
        $id = self::idTerkonfigurasi();

        return $user !== null
            && $id !== null
            && (int) $user->id === $id
            && $user->role === 'pekebun'
            && (bool) ($user->is_akun_uji_chatbot ?? false);
    }

    /** Berpenanda uji tetapi bukan identitas terkonfigurasi (wajib ditolak). */
    public static function berpenandaTapiBukanTerkonfigurasi(?User $user): bool
    {
        return $user !== null
            && (bool) ($user->is_akun_uji_chatbot ?? false)
            && ! self::adalahAkunUji($user);
    }
}
