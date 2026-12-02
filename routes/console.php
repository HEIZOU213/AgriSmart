<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus riwayat chatbot yang melewati masa simpan (config chatbot.riwayat_hari). Perlu cron `php artisan schedule:run`.
Schedule::command('chatbot:bersihkan-riwayat')->dailyAt('02:30')->withoutOverlapping();
