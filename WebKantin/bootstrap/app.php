<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Izinkan akses API tanpa CSRF token (untuk Android)
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);

        $middleware->appendToGroup('api', [
            \App\Http\Middleware\EnsureJsonUtf8::class,
        ]);

        // E2EE Tahap 2.3 — buka payload terenkripsi & enkripsi respons.
        $middleware->alias([
            'e2ee.decrypt' => \App\Http\Middleware\DecryptE2ERequest::class,
            'e2ee.encrypt' => \App\Http\Middleware\EncryptE2EResponse::class,
            // Fase 4.3 — panel pengaturan kantin hanya untuk admin platform.
            'admin.only' => \App\Http\Middleware\EnsureAdmin::class,
        ]);

        // Percayai semua proxy (untuk development dengan --host=0.0.0.0)
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();