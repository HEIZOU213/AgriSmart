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

    /** @throws RuntimeException bila konteks uji tidak tersedia/tidak valid */
    public function akunUji(): User
    {
        $id = config('chatbot.uji_user_id');
        if (! is_numeric($id) || (int) $id <= 0
            || ! Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
            throw new RuntimeException(self::PESAN_BELUM_SIAP);
        }
        $akun = User::query()->find((int) $id);
        if (! $akun || $akun->role !== 'pekebun' || ! $akun->is_akun_uji_chatbot) {
            throw new RuntimeException(self::PESAN_BELUM_SIAP);
        }

        return $akun;
    }

    /** Apakah pengguna ini akun uji terverifikasi (untuk endpoint data chatbot). */
    public static function adalahAkunUji(?User $user): bool
    {
        return $user !== null
            && $user->role === 'pekebun'
            && (bool) ($user->is_akun_uji_chatbot ?? false);
    }
}
