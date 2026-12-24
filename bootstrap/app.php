<?php

use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureRole;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // FrontEnd-i dhe API-ja janë në të njëjtin domen, prandaj API-ja përdor
        // sesionin e login-it dhe mbrojtjen CSRF në vend të token-ave.
        $middleware->api(prepend: [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ValidateCsrfToken::class,
        ]);

        $middleware->alias(['role' => EnsureRole::class, 'active' => EnsureActive::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->role->homePage());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Gabimi më i shpeshtë te XAMPP: MySQL nuk është nisur
        $exceptions->render(function (QueryException $e, Request $request) {
            if (! str_contains($e->getMessage(), '[2002]')) {
                return null;
            }
            $message = 'Databaza nuk përgjigjet. Hap XAMPP Control Panel dhe nise MySQL, pastaj rifresko faqen.';

            return $request->is('api/*') ? response()->json(['message' => $message], 503) : response()->view('database-down', ['message' => $message], 503);
        });

        // Çdo gabim nga /api kthehet si JSON
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
