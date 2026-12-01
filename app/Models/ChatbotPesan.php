<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotPesan extends Model
{
    public $timestamps = false;
    protected $table = 'chatbot_pesan';
    protected $primaryKey = 'id_pesan';
    protected $fillable = ['id_percakapan', 'id_intent', 'teks_pertanyaan', 'teks_jawaban', 'confidence', 'timestamp'];
    protected $casts = ['timestamp' => 'datetime', 'confidence' => 'float'];

    public function intent() { return $this->belongsTo(ChatbotIntent::class, 'id_intent', 'id_intent'); }
}
