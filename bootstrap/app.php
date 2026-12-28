<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Yeni tasarımın ayarlar bölümü ve yeni sunucu özellikleri (routes/redesign.php).
        then: function (): void {
            \Illuminate\Support\Facades\Route::middleware('web')->group(base_path('routes/redesign.php'));
        },
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth']])
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('web', \App\Http\Middleware\UpdateLastSeenAt::class);
        // Yeni tasarım: genel ara katman, hata sayfaları da kapsansın diye (config/redesign.php).
        $middleware->append(\App\Http\Middleware\UseRedesign::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Tek adres standardı: http:// ve www. → APP_URL (301). Bkz. config/seo.php
        $middleware->prepend(\App\Http\Middleware\CanonicalHost::class);
        $middleware->encryptCookies(except: ['ografi_tasarim', 'ografi_cookie_consent', '_ga']);
        // Guests get no CSRF token on the page, so ad impressions and reads are counted without one.
        $middleware->validateCsrfTokens(except: [
            'advertisements/*/impression',
            'reels/kart/*',
            'advertisements/*/read',
            // Okunma sayacı (yazar istatistikleri): misafir sayfasında CSRF jetonu yok.
            'posts/*/okundu',
            // Meta sunucudan sunucuya çağırır; signed_request imzası App Secret ile doğrulanır.
            'auth/facebook/deauthorize',
            'auth/facebook/data-deletion',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['verification_code', 'cf-turnstile-response']);
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $exception, \Illuminate\Http\Request $request) {
            return response()->view('errors.419', [], 419);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            $status = $exception->getStatusCode();

            if (in_array($status, [404, 502], true)) {
                return response()->view("errors.{$status}", [], $status);
            }

            return null;
        });
    })->create();
