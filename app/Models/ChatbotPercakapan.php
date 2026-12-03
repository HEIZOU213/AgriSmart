<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotPercakapan extends Model
{
    public $timestamps = false;
    protected $table = 'chatbot_percakapan';
    protected $primaryKey = 'id_percakapan';
    protected $fillable = ['id_pengguna', 'waktu_mulai', 'status'];
    protected $casts = ['waktu_mulai' => 'datetime'];

    public function pesan() { return $this->hasMany(ChatbotPesan::class, 'id_percakapan', 'id_percakapan'); }
}
