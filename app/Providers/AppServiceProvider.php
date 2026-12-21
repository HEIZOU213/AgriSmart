<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use App\Models\Bibit;
use App\Models\BiayaOperasional;
use App\Models\HasilOkulasi;
use App\Models\HasilPanen;
use App\Models\InformasiCuaca;
use App\Models\JadwalKebun;
use App\Models\JadwalPerawatanBibit;
use App\Models\Keranjang;
use App\Models\Lahan;
use App\Models\MonitoringBibit;
use App\Models\StokBarang;
use App\Observers\ManajemenAuditObserver;
use App\Observers\PembibitanAuditObserver;
use App\Models\ChatbotDataset;
use App\Models\ChatbotIntent;
use App\Models\ChatbotKnowledgeBase;
use App\Observers\ChatbotDataObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // FORCE HTTPS IN PRODUCTION OR SECURE REQUESTS (Fix mixed content on cPanel)
        if (config('app.env') === 'production' || request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // Penanda "perlu latih ulang model" (menu Latih Model di panel admin)
        ChatbotDataset::observe(ChatbotDataObserver::class);
        ChatbotIntent::observe(ChatbotDataObserver::class);
        ChatbotKnowledgeBase::observe(ChatbotDataObserver::class); // jurnal sesi demo; KB tidak menaikkan penanda latih

        // PENCEGAHAN BRUTE FORCE LOGIN & OTP
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
        // RATE LIMITING CHATBOT: 30 permintaan per menit per pengguna (melebihi -> HTTP 429)
RateLimiter::for('chatbot', function (Request $request) {
    return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
});

        // PERUBAHAN DI SINI:
        // Gunakan 'components.navbar' karena file ada di folder components
        View::composer('*', function ($view) {
            $cartCount = 0;

            if (Auth::check() && Auth::user()->role !== 'admin_mnj') {
                $cartCount = Keranjang::where('user_id', Auth::id())->count();
            }

            $view->with('cartCount', $cartCount);
        });

        Bibit::observe(PembibitanAuditObserver::class);
        HasilOkulasi::observe(PembibitanAuditObserver::class);
        MonitoringBibit::observe(PembibitanAuditObserver::class);
        JadwalPerawatanBibit::observe(PembibitanAuditObserver::class);

        Lahan::observe(ManajemenAuditObserver::class);
        StokBarang::observe(ManajemenAuditObserver::class);
        HasilPanen::observe(ManajemenAuditObserver::class);
        JadwalKebun::observe(ManajemenAuditObserver::class);
        BiayaOperasional::observe(ManajemenAuditObserver::class);
        InformasiCuaca::observe(ManajemenAuditObserver::class);
    }
}