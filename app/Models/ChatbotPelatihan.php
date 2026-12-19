<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotPelatihan extends Model
{
    protected $table = 'chatbot_pelatihan';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean', 'mulai_at' => 'datetime', 'selesai_at' => 'datetime'];

    public const STATUS_AKTIF = ['antre', 'berjalan'];

    public function sedangBerjalan(): bool
    {
        return in_array($this->status, self::STATUS_AKTIF, true);
    }

    public static function berjalan(): ?self
    {
        return static::whereIn('status', self::STATUS_AKTIF)->latest('id')->first();
    }
}
