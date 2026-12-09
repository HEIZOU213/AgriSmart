<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Impor middleware
use App\Http\Middleware\AuditContextMiddleware;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\UserActivity; 

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        
        // 1. Alias Route
        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        // 1.5 Global Security Middleware
        // Cookie XSRF-TOKEN dibuat HttpOnly (temuan ZAP "Cookie No HttpOnly Flag")
        $middleware->web(replace: [
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class => \App\Http\Middleware\ValidateCsrfTokenHttpOnly::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\XssSanitization::class);

        // 2. Middleware Aktivitas User (Last Seen)
        
        // A. Untuk Website (Browser)
        $middleware->appendToGroup('web', UserActivity::class);
        $middleware->appendToGroup('web', AuditContextMiddleware::class);

        // B. Untuk Mobile App (API) -- TAMBAHKAN BARIS INI
        $middleware->appendToGroup('api', UserActivity::class);

        // C. Token sementara chatbot hanya berlaku untuk /api/chatbot/* (hak akses minimum)
        $middleware->prependToGroup('api', \App\Http\Middleware\BatasiTokenChatbot::class);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();