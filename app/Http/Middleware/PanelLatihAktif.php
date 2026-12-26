<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menutup seluruh menu Latih Model di panel admin bila config chatbot.panel_latih = false (pelatihan offline, proposal 3.3.5). */
class PanelLatihAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('chatbot.panel_latih'), 404);

        return $next($request);
    }
}
