<?php
namespace App\Services;

use RuntimeException;

/**
 * Kegagalan komunikasi dengan layanan latih Tencent, dibedakan menurut
 * kepastian hasil di server:
 * - konfigurasi: permintaan tidak pernah dikirim (belum dikonfigurasi).
 * - ditolak: server menjawab HTTP error; hasil di server diketahui
 *   (lihat $statusServer, mis. gagal-rollback terverifikasi).
 * - komunikasi: koneksi putus/timeout; hasil di server TIDAK diketahui
 *   panel — aktivasi mungkin sudah terjadi. Jangan dicatat gagal-rollback;
 *   rekonsiliasi hash model aktif terlebih dahulu.
 */
class ChatbotLatihException extends RuntimeException
{
    public function __construct(
        string $pesan,
        public readonly string $jenis = 'komunikasi',
        public readonly ?int $httpStatus = null,
        public readonly ?string $statusServer = null,
        public readonly ?string $hashModel = null,
    ) {
        parent::__construct($pesan);
    }

    public function hasilTidakDiketahui(): bool
    {
        return $this->jenis === 'komunikasi';
    }
}
