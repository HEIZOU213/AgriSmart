<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotIntentApiMapping extends Model
{
    protected $table = 'chatbot_intent_api_mapping';
    protected $primaryKey = 'id_mapping';
    protected $fillable = ['id_intent', 'sumber_data', 'endpoint'];

    public function intent() { return $this->belongsTo(ChatbotIntent::class, 'id_intent', 'id_intent'); }
}
