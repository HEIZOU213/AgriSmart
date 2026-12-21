<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ChatbotSnapshotDemo extends Model
{
    protected $table = 'chatbot_snapshot_demo';
    protected $guarded = [];
    protected $casts = ['isi_json' => 'array', 'dipulihkan_at' => 'datetime'];
}
