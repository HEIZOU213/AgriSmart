<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotKnowledgeBase extends Model
{
    protected $table = 'chatbot_knowledge_base';
    protected $primaryKey = 'id_kb';
    protected $fillable = ['id_intent', 'jawaban', 'sumber_referensi'];

    public function intent() { return $this->belongsTo(ChatbotIntent::class, 'id_intent', 'id_intent'); }
}
