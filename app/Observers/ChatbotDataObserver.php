<?php

namespace App\Observers;

use App\Models\ChatbotModelStatus;
use Illuminate\Database\Eloquent\Model;

/** Menandai bahwa data latih chatbot berubah (dataset pertanyaan atau intent). Knowledge base tidak perlu pelatihan. */
class ChatbotDataObserver
{
    public function created(Model $m): void
    {
        ChatbotModelStatus::catatPerubahan();
    }

    public function updated(Model $m): void
    {
        if ($m->wasChanged()) {
            ChatbotModelStatus::catatPerubahan();
        }
    }

    public function deleted(Model $m): void
    {
        ChatbotModelStatus::catatPerubahan();
    }
}
