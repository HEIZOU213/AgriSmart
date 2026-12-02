<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotIntent extends Model
{
    protected $table = 'chatbot_intent';
    protected $primaryKey = 'id_intent';
    protected $fillable = ['nama_intent', 'deskripsi'];

    public function dataset()   { return $this->hasMany(ChatbotDataset::class, 'id_intent', 'id_intent'); }
    public function knowledgeBase() { return $this->hasOne(ChatbotKnowledgeBase::class, 'id_intent', 'id_intent'); }
    public function mapping()   { return $this->hasOne(ChatbotIntentApiMapping::class, 'id_intent', 'id_intent'); }
}
