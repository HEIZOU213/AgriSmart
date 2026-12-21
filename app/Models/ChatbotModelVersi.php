<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ChatbotModelVersi extends Model
{
    protected $table = 'chatbot_model_versi';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean', 'metrik_json' => 'array', 'kelas_json' => 'array', 'diaktifkan_at' => 'datetime'];
    public static function aktif(): ?self { return static::where('aktif', true)->latest('id')->first(); }
}
